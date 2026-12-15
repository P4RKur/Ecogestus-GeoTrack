# Análise para a renovação do GeoTrack (dezembro 2026)

Ponto de partida: `main` em `c6b464a`. Proposta visual: pasta `figma/` (protótipo React estático, só o painel web).
Nada foi alterado no código. Este documento lista o que foi encontrado e o que se propõe, por prioridade.

Regra transversal: **nenhuma alteração pode modificar ou corromper dados de produção**. Por isso:
- migrações só aditivas (colunas novas nullable, índices `CONCURRENTLY`), nunca renomear/apagar colunas;
- backup (`geotrack:backup-db` + fotografias) antes de cada deploy com migrações;
- nenhum backfill em `records`/`photos` sem desligar o trigger `geotrack_touch_sync_seq` (senão todos os telemóveis voltam a descarregar tudo e o sync bloqueia);
- a API mantém-se compatível com a versão da app que já está instalada nos telemóveis.

---

## Decisões tomadas (7 dez 2026)

- Painel web: **manter Filament** e criar um tema próprio que siga o Figma (não reescrever em React).
- Elementos do Figma sem dados (meta/progresso, online, saúde, notificações, pesquisa global, fila de exportações):
  **não implementar agora**; aplicar só o layout com dados reais e decidir cada um mais tarde.
- App móvel: **herdar os tokens do Figma** (cores, tipografia, raios, badges) mantendo o fluxo atual.
- Ordem: **correções críticas primeiro** (fase 1), depois sync, depois design.
- Tokens da app: **90 dias**, renovados a cada sincronização; ao expirar pede login e mantém os dados por enviar.
- Migração Drift: corrigir para todas as versões (não se sabe se há instalações v1) e testar 1→3 e 2→3.
- `must_change_password`: a API **continua a aceitar o envio** do que já foi recolhido; a app obriga a mudar
  antes de continuar a recolher.
- Exportações: apóstrofo só em respostas de **texto livre** começadas por `= + - @`; números ficam números.

Fase 2 (9 dez 2026):
- Itens presos: ecrã **Problemas** na app com *Reenviar* e *Descartar*; descartar guarda antes uma cópia
  (JSON + fotos) numa pasta acessível do telemóvel.
- Fotos enviadas: o original fica **30 dias** no telemóvel e depois é apagado (passa a ver-se a do servidor).
- Técnico removido do projeto / passado a Observador: o servidor **aceita o que foi recolhido antes** da alteração.
- Registos fantasma: **ressincronização automática** do projeto quando muda a visibilidade, um papel ou se movem
  registos; versões antigas da app continuam a funcionar como hoje.

## 1. Proposta Figma vs. o que existe

O protótipo cobre as mesmas áreas do painel atual (Filament 4): Painel, Projetos (+ detalhe com separadores),
Registos, Percursos, Mapa, Galeria, Exportações, Equipa. A identidade muda:

| | Atual | Figma |
|---|---|---|
| Verde principal | `#1B6B4A` | `#0D806B` (escuro `#075F51`, claro `#E6F3EF`) |
| Barra lateral | clara (Filament) | escura `#102B26` |
| Tipografia | Instrument Sans / Roboto | DM Sans (texto) + Manrope (títulos) |
| Neutros | Slate | tons esverdeados (`#172521`, `#6D7B77`, `#DFE7E3`, `#F7F9F8`) |
| Logótipo | `geotrack-mark.svg` | novo pin + folha "ecogestus / GEOTRACK" |

Elementos do Figma **sem suporte nos dados atuais** (precisam de decisão — ver perguntas):
- **Progresso / Cobertura / Meta** do projeto (ex.: "78 %, Meta: 1 650") — não existe meta de registos.
- **Técnicos "online"** e "Online hoje" — só existe `users.last_seen_at`.
- **Estado da operação 96/100** e "Em direto" — não há métrica de saúde.
- **Notificações** (sino) — desativadas (`databaseNotifications(false)`).
- **Pesquisa global ⌘K**.
- **Exportações em fila** com histórico "Pronto / Descarregar" — hoje a exportação é síncrona no pedido.
- **Estado do registo "Rascunho / Completo / Conflito"** — existe (`status` + `has_conflict`), ok.
- **Cliente, município, datas, prefixo, responsável** — existem, ok.

O Figma **não tem ecrãs da app móvel**: a app terá de herdar só os tokens (cores, tipografia, raios, badges).

## 2. Segurança e autenticação

| Sev. | Problema | Onde | Proposta |
|---|---|---|---|
| Alta | Tokens Sanctum nunca expiram; mudar a própria palavra-passe, reset por email ou desativar o utilizador não revoga os outros tokens | `config/sanctum.php:53`, `AuthController.php:65`, `EditPassword.php`, `EnsureUserIsActive.php:15` | Expiração (ex. 90 dias, renovada no sync) e revogar todos os tokens em qualquer mudança de palavra-passe/desativação |
| Média | `trustProxies(at: '*')` aceita `X-Forwarded-Host/For` do cliente → contornar `RestrictPanelHost`, falsificar IP do throttle e da auditoria | `bootstrap/app.php:17` | Confiar só no IP/rede do proxy (Traefik) |
| Média | Injeção de fórmulas em CSV/XLSX (respostas livres começadas por `= + - @`) | `RecordsExporter.php:169` | Prefixar com `'` |
| Média | Sem rate limit em `/sync/push`, upload de fotos (15 MB) e percursos (50 000 pontos validados regra a regra) | `routes/api.php`, `TrackController.php:21` | Throttle por utilizador; validação dos pontos em ciclo simples |
| Média | Fotos em produção só em disco local, sem backup próprio (só snapshot de 7 dias) | `docker-compose.prod.yml:36` | Cópia off-site ou S3/B2 |
| Baixa-Média | Throttle de login por email+IP, sem bloqueio; timing revela emails existentes | `AuthController.php:27` | Limite por email global + hash fictício |
| Baixa-Média | `must_change_password` só é imposto no painel; a API continua a sincronizar | `RequirePasswordChange.php` | Bloquear rotas de sync enquanto a flag estiver ativa (com cuidado para não prender dados por enviar — ver perguntas) |
| Baixa-Média | Fotos sem limite de píxeis (bomba de descompressão no GD); foto já enviada pode ser substituída sem auditoria | `PhotoThumbnails.php:31`, `PhotoController.php:41` | Limite de megapíxeis; recusar/auditar substituição |
| Baixa | Palavra-passe mínima 8; `create-admin` pede 12 | vários | `Password::min(10)->uncompromised()` |
| Baixa | Email com maiúsculas no `create-admin` impede login na app | `routes/console.php:56` | Normalizar para minúsculas + índice único `lower(email)` (verificar duplicados antes) |
| Baixa | Admin pode desativar-se a si próprio / ao último admin | `UserResource` | Guardas |
| Baixa | Viewer vê todas as fotos do projeto mesmo com `technicians_see_all_records=false` | `PhotoController.php:72` | Mesma regra do pull |
| Baixa | `deploy/teste-alojamento.php` tem um token fixo no repositório | `deploy/teste-alojamento.php:20` | Apagar do repo e do alojamento; rodar o token |
| Baixa | XSS potencial: nome de utilizador passado como HTML ao tooltip do mapa | `resources/js/geotrack/track-ends.js:38` | Passar nó DOM |
| Baixa | Sem cabeçalhos de segurança (CSP, HSTS, X-Frame-Options) | app | Middleware ou Traefik (confirmar) |
| Baixa | Lacunas na auditoria: logins falhados, criação/alteração de utilizadores e papéis, uploads de fotos | — | Acrescentar eventos |

**App móvel**

| Sev. | Problema | Onde | Proposta |
|---|---|---|---|
| Alta | `API_URL` por omissão é `http://10.0.2.2:8000`; um build de release sem `--dart-define` aponta para http | `mobile/lib/core/config.dart:6` | Falhar o build de release sem URL https |
| Média | Release assina com a chave de debug se faltar `key.properties` | `android/app/build.gradle.kts:54` | Falhar o build |
| Média | `allowBackup` ativo: base de dados e fotos vão para o backup do Google | `AndroidManifest.xml:14` | `allowBackup="false"` |
| Média | Logout/troca de utilizador apaga a BD mas deixa as fotografias no disco | `providers.dart:108`, `photo_storage.dart:20` | Apagar a pasta `photos/` |
| Baixa | `must_change_password` só lido no login (sem `/me` periódico) | `router.dart:35` | Ler `/me` no sync |
| Baixa | Permissão de notificações (Android 13+) nunca pedida → notificação do percurso pode ficar invisível | — | Pedir em runtime |

## 3. Lógica e integridade de dados

**Backend**

| Sev. | Problema | Onde | Proposta |
|---|---|---|---|
| **Alta** | *Editar respostas* no painel usa o registo carregado ao abrir o modal: se o técnico sincronizar entretanto, a versão dele é perdida sem revisão | `RecordEditor.php:22-43` | `lockForUpdate`, reler e abortar se `version` mudou |
| Média | Mudar `technicians_see_all_records` ou o papel de alguém não reenvia registos antigos (pull por cursor), nem remove dos telemóveis os que deixaram de ser visíveis | `PullService.php:65-79` | "Época" por projeto que obriga a app a reiniciar o cursor; tombstones |
| Média | `geotrack:move-records` deixa "registos fantasma" nos telemóveis do projeto de origem | `MoveRecords.php:91` | Tombstone / ressincronização |
| Média | Remover um membro ou passá-lo a Observador bloqueia de imediato os registos que ainda tem por enviar (o texto do painel diz o contrário) | `PushService.php:41`, `MembersRelationManager.php:90` | Aceitar itens criados antes da alteração, ou avisar/impedir |
| Média | Dois envios simultâneos do mesmo UUID novo → erro 500 que rejeita o lote inteiro | `PushService.php:46`, `TrackUploadService.php:37` | Apanhar violação de unicidade por item → `unchanged` |
| Média | Upload de foto de registo apagado (soft delete) dá 500 e a app repete para sempre | `PhotoController.php:48,82` | `withTrashed` → 410 |
| Média (perf.) | Mapa carrega até 200 percursos e lê os pontos 3× cada; exportações síncronas; faltam índices (`has_conflict` parcial, `audit_logs.action`) | `ProjectMap.php:421` | Uma leitura, fila para exportações, índices `CONCURRENTLY` |
| Baixa-Média | Conflitos: o caminho de conflito aplica mesmo assim fotos apagadas; aceitar conflito não atualiza `form_version_id`; push com `deleted=false` restaura registo apagado; revisões guardam o dono e não o editor | `PushService.php:141,150,170`, `RecordEditor.php:57` | Corrigir cada caso |
| Baixa | Validador: sem limite de texto; `"1e400"` → INF → 500; datas não validadas; `max_photos` não imposto no servidor | `FormDataValidator` | Regras em falta |
| Baixa | Analisador de percursos: sem filtro de saltos/velocidade máxima; pontos sem precisão passam sempre | `TrackAnalyzer.php:105` | Filtros (só para percursos novos ou recálculo opcional — ver perguntas) |
| Baixa | Filtros "hoje"/datas e exportações usam UTC, não Europe/Lisbon (nem Cabo Verde) | `RecordsTable.php:77`, `StatsOverview.php:22`, `RecordsExporter.php:179` | Fuso por projeto ou fixo |
| Baixa | Import de bundle sem verificação MIME, ficheiros escritos dentro da transação, bloqueia todo o sync durante o import | `ImportFieldworkBundle.php` | Corrigir |

**App móvel**

| Sev. | Problema | Onde | Proposta |
|---|---|---|---|
| **Crítica** (se houver alguma instalação com BD v1) | Migração v1→v3 cria `tracks` já com as colunas v3 e depois tenta adicioná-las → "duplicate column" → app não abre | `mobile/lib/core/db/app_database.dart:26-39` | Só adicionar as colunas v3 quando `from == 2`; snapshots do Drift e testes de migração |
| Alta | Caminho das fotos guardado como absoluto: no iOS muda após atualização → foto nunca enviada, logout bloqueado | `photo_storage.dart:51`, `push_service.dart:271` | Guardar caminho relativo (com migração que converte os existentes) |
| Alta | Registos/fotos/percursos em erro ou conflito bloqueiam logout para sempre e não há forma de os resolver na app | `app_database.dart:126-141` | Ecrã "Problemas" (descartar, reenviar, exportar) |
| Alta | Perguntas do tipo **foto** e **gps** não são mostradas nem validadas (obrigatórias não são impostas) | `form_schema.dart:87,222`, `dynamic_form.dart:40` | Implementar (confirmar se são usadas em produção) |
| Média | Rejeitados reenviados em ciclo a cada 5 min (contra o `API.md`) | `providers.dart:200,290` | Só após edição ou "Sincronizar agora" |
| Média | Pull sobrescreve edições locais em estado `error` | `pull_service.dart:89,97` | Proteger também `error` |
| Média | Fotos nunca apagadas após envio → armazenamento cresce sem limite | `photo_storage.dart:18` | Apagar após 200 (ver pergunta) |
| Média | Um lote com 422/500 interrompe todo o ciclo (fotos e percursos não seguem) | `push_service.dart:80` | Continuar com os seguintes |
| Média | `checksumMismatch` e `forbidden` repetidos para sempre | `push_service.dart:273` | Reler ficheiro / marcar definitivo |
| Média | Se o sistema matar a app, o percurso para até ser reaberta; erros do GPS ignorados em silêncio | `tracking_controller.dart:104,160` | Aviso ao utilizador, pedir isenção de otimização de bateria |
| Média | Mapas sem tiles offline; uso de tiles OSM públicos não é permitido em produção pela política OSM | `config.dart:12` | Fornecedor de tiles + cache offline (ver pergunta) |
| Média | Erros ao guardar não tratados (botão fica preso) | `capture_screen.dart:129,340`, `record_edit_screen.dart:40` | try/catch + mensagem |
| Baixa | Vários: providers sem autoDispose, `DateTime.parse` sem proteção, spinner infinito se o projeto desaparece, `_TextInput` ignora mudanças externas, falha numa escrita de ponto pára o percurso | vários | Corrigir |

## 4. Riscos de migração de esquema

- Trigger `geotrack_touch_sync_seq` dispara em cada UPDATE de `records`/`photos` (ver regra transversal).
- `records.geom` é coluna gerada com índice GIST: não alterar `latitude/longitude`.
- Migrações correm automaticamente no arranque do contentor (`AUTORUN_ENABLED`) sem backup prévio.
- `down()` de `2026_10_22` falha/apaga dados de percursos: nunca fazer rollback em produção.
- Nunca apagar versões de formulário (`form_version_id` passa a NULL).

## Fase 1 — feito (9 dez 2026)

Backend (176 testes a passar, 9 novos):
- *Editar respostas* recusa gravar se o registo mudou desde que o modal abriu (`RecordEditor`, `ViewRecord`).
- Tokens: expiram após `TOKEN_IDLE_DAYS` (90) dias **sem uso**, renovados em cada pedido; revogados ao mudar a
  palavra-passe (qualquer via; na app mantém-se o próprio telemóvel) e ao desativar a conta (`User::booted`).
- Proxies: só redes internas (`TRUSTED_PROXIES`), sem `X-Forwarded-Host` → `PANEL_HOSTS` já não se contorna.
- Login: limite extra de 30/hora por email, hash fictício (sem fuga de emails), tentativas falhadas na auditoria.
- Exportações: XLSX escreve sempre texto como texto; CSV põe apóstrofo em texto livre começado por `= + - @`.
- Push e percursos: o mesmo item enviado duas vezes em simultâneo já não dá 500 ao lote.
- Upload de foto de registo apagado no painel: guarda o ficheiro em vez de 500 em ciclo.

App (análise estática sem erros; **testes por correr** — ver abaixo):
- Migração v1→v3 da base de dados local corrigida + `test/db_migration_test.dart` (v1→v3 e v2→v3).
- Release: só arranca com `API_URL` https; compilação de release falha sem `key.properties`;
  `allowBackup=false` e regras de extração (nada vai para o backup Google).

Testes da app corridos em Docker (Flutter 3.47.9, o `flutter test` local é bloqueado pelo Smart App Control): 63 a passar.

## Fase 2 — feito (9 dez 2026)

Servidor (181 testes a passar, 5 novos em `MemberChangesTest`; migração só aditiva, nada existente é alterado):
- Técnico removido do projeto ou passado a Leitor: o servidor aceita os registos e percursos **recolhidos antes**
  da mudança (`project_member_departures`); os recolhidos depois continuam recusados.
- `projects.sync_epoch` sobe quando muda o que cada um pode ver (papel na equipa, "técnicos veem tudo",
  `geotrack:move-records`) e vai em `/sync/pull` → a app ressincroniza sozinha. Apps antigas ignoram o campo.

App (base de dados local v4; 74 testes a passar, 10 novos em `test/sync_problems_test.dart`):
- **Precisam de atenção** (ecrã Sincronização): registos recusados/em conflito, fotografias recusadas ou perdidas
  e percursos recusados, com *Tentar de novo* e *Descartar*. Descartar guarda primeiro uma cópia (JSON + fotos)
  em `Android/data/com.ecogestus.geotrack/files/descartados`.
- Fotografias guardadas com caminho relativo (os caminhos absolutos antigos continuam a funcionar); o original
  é apagado do telemóvel 30 dias depois de o servidor o confirmar e passa a mostrar-se a versão do servidor.
  Fotos já enviadas antes desta versão começam a contar os 30 dias a partir da atualização.
- Foto recusada pelo servidor (sem permissão / ficheiro alterado) deixa de ser reenviada em ciclo: fica marcada
  e só volta a ir ao *Tentar de novo* ou *Sincronizar agora*.
- Um lote de registos que falhe já não impede os outros lotes, as fotos e os percursos; resultados associados
  pelo `uuid`.
- Ressincronização por `sync_epoch`: apaga só registos já sincronizados e sem fotos por enviar, e volta a pedi-los;
  o que está por enviar, recusado ou em conflito nunca é tocado.

## Fase 3 — feito (9 dez 2026)

Só apresentação: nenhuma migração, nenhum dado alterado. 185 testes a passar (4 novos em `DashboardTest`).

- **Tema do painel** (`resources/css/filament/admin/theme.css`, Vite + Tailwind): cores do Figma
  (`app/Filament/Support/GeoColors.php`, verde `#0D806B`), barra lateral escura com o novo logótipo, cabeçalhos
  com "sobretítulo", cartões, tabelas e etiquetas do protótipo. Modo escuro mantido com as mesmas cores.
  Fontes DM Sans e Manrope alojadas no próprio servidor (sem Google Fonts).
- **Painel**: saudação, 4 indicadores com tendência semanal, gráfico de atividade (7/30 dias), "Estado da operação"
  (conflitos, rascunhos, fotografias por receber há mais de 1 dia, técnicos sem sincronizar há mais de 3 dias) e
  projetos em curso. Tudo com dados reais; o que o Figma mostra sem dados (metas, presença online, etc.) ficou de fora.
- **Correção**: as contagens "hoje / últimos 7 dias" usam a data de recolha (`client_created_at`) e não a de chegada
  ao servidor, que dava números errados depois de sincronizações atrasadas.
- **Registos**: uma só etiqueta de estado (Eliminado › Conflito › Rascunho › Completo). Antes, a coluna Conflito
  mostrava a etiqueta em todas as linhas. Técnico com iniciais; já não é preciso deslocar a tabela na horizontal.
- **Projetos** em cartões (pesquisa e ordenação mantidas); **Percursos** e **Equipa** simplificados.
- Favicon (SVG, PNG, ICO, ícone Apple) com o novo logótipo. O ícone da app fica para a fase 4.
- **Produção**: o `Dockerfile` tem uma etapa Node que compila o tema; não é preciso Node no servidor.

## Fase 4 — feito (9 dez 2026)

Só apresentação: a base de dados local, a sincronização e a navegação não mudam. 74 testes da app a passar;
`flutter analyze` sem avisos. Versão **1.1.0+2** (instala por cima da 1.0.0 sem perder dados).

O protótipo Figma não tem ecrãs da app: aplicaram-se os tokens e componentes do painel.
- **Tema** (`mobile/lib/app/theme.dart`): cores do Figma (verde `#0D806B`, tinta `#172521`, linhas `#DFE7E3`),
  fontes DM Sans e Manrope incluídas na app (`assets/fonts`, licença OFL; funcionam sem rede). Modo claro e
  escuro seguem o telemóvel; o escuro usa as cores do painel escuro.
- **Componentes**: `GeoBadge` (etiqueta com ponto, como no painel, com texto escurecido/clareado para ler ao sol),
  `GeoEyebrow` (sobretítulo) e `ProjectMonogram` (prefixo do projeto, ex.: "SV").
- **Ecrãs**: Os meus projetos com saudação e cartões com monograma; Início do projeto com cabeçalho verde-escuro
  e indicadores; Registos com etiquetas de estado (Rascunho, Sincronizado, Por sincronizar, Erro, Em revisão);
  Percursos e ficha do registo alinhados; login com a marca nova.
- **Ícone** novo (pino com folha, fundo `#0D806B`), normal e adaptativo, gerado de `assets/branding/*.svg` com
  `dart run flutter_launcher_icons`.

## Fase 5 — feito (9 dez 2026)

Aprovado: "Ativos hoje", exportações em fila, pesquisa global e notificações. Recusado: meta/progresso do projeto
e pontuação 0–100 da operação. 189 testes a passar (5 novos). Migrações só aditivas (`data_exports`,
`notifications`); nenhum dado existente é alterado. A app não muda.

- **Exportações em fila**: o botão *Exportar* (página Exportações e página do projeto) cria um pedido que o
  **worker** prepara em segundo plano. Em *Exportações recentes* aparece Na fila → A preparar → **Pronto ·
  Descarregar** (ou Falhou, com o motivo), e a página atualiza-se sozinha. Os ficheiros ficam no volume
  `storage` durante 7 dias e depois são apagados (`geotrack:prune-exports`, 03:45 UTC); a linha fica como
  "Expirado". Só administradores com sessão descarregam, e cada download fica na auditoria (`export.downloaded`).
  As exportações de mapa (GPX/KML/KMZ) e de percurso continuam imediatas (são pequenas).
- **Notificações (sino)**: "Exportação pronta" / "A exportação falhou" para quem pediu; "N novos conflitos para
  rever" para os administradores ativos — um aviso por projeto e por envio da app, com ligação para o registo ou
  para a lista filtrada. Um aviso que falhe nunca faz falhar a sincronização.
- **Pesquisa global** (Ctrl+K / ⌘K): registos por código ou por qualquer resposta (só valores, qualquer
  formulário), projetos por nome/prefixo/cliente/município, equipa por nome/email. A pesquisa da tabela Registos
  passou a usar a mesma regra.
- **"Ativos hoje"** = sincronizou hoje (hora de Lisboa), a partir de `last_seen_at`; não é presença "online".
  Na Equipa (subtítulo e coluna "Hoje, 10:12" em verde), no separador Equipa do projeto e no painel.

## Depois da fase 5 — código de cada fotografia (10 dez 2026)

Cada foto passa a ter código próprio: código do registo + número pela ordem em que foi tirada
(`SV-2026-000040-1`, `-2`…). Decidido: **gravado e fixo**, visível no painel, nas exportações, no nome do
ficheiro descarregado e na app.

- Migração `add_number_to_photos`: só acrescenta `photos.number` e numera as fotos existentes pela hora da
  fotografia (sem hora: a de chegada ao servidor; empate: posição). Nenhum outro valor muda (o `sync_seq` de cada
  foto sobe, é o contador de sincronização). Sobe o `sync_epoch` dos projetos com fotos, para as apps voltarem a
  descarregar os registos já com os números.
- Fotos novas: o servidor numera-as ao recebê-las, a seguir ao maior número do registo. Apagar uma foto não
  renumera as outras. Guarda-se só o número: se o código do registo mudar (`geotrack:move-records`), o das fotos
  acompanha.
- Painel: código por baixo de cada foto (Galeria e página do registo) e botão **Descarregar** → ficheiro
  `SV-2026-000040-1.jpg`. A pesquisa da Galeria aceita o código da foto.
- Exportações: coluna "Código da fotografia" na folha Fotografias; "Códigos das fotografias" no CSV/GeoJSON.
- App (base de dados v5): mostra o código sobre cada foto e no título da foto ampliada; antes de o servidor
  confirmar, "Foto N · por sincronizar".

## Depois da fase 5 — ZIP das fotografias, duplicados e revisão final (15 dez 2026)

Migração só aditiva (`duplicate_dismissals`); nenhum dado existente é alterado.

- **ZIP das fotografias** (Galeria, só administradores): de um projeto ou de todos, todas na mesma pasta com o
  código (`SV-2026-000040-1.jpg`) e a folha `fotografias.csv` (registo, projeto, técnico, data, coordenadas).
  Preparado na fila como as outras exportações (7 dias). A fila passou a `retry_after` de 3700 s e o trabalho a
  1 h de limite, para um ZIP grande não ser repetido a meio.
- **Possíveis duplicados**: `settings.duplicate_radius_m` por projeto (10 m por omissão; 0 desliga). 10 m ≈
  precisão do GPS em 95% dos registos de produção. A app avisa ao guardar um registo novo ("Guardar na mesma" /
  "Voltar"; nunca impede). Página do painel *Possíveis duplicados* com os pares e "Não é duplicado" (auditado).
  Nada é apagado nem juntado automaticamente. Em projetos com vários contentores por ponto (Vendas Novas) pôr 0.
- **Revisão final**:
  - limites por utilizador: 120/min em `/sync/pull`, `/sync/push` e `/tracks`; 300/min nas fotografias (429 →
    a app tenta na sincronização seguinte);
  - o URL de uma foto segue a regra do `/sync/pull`: com "técnicos veem tudo" desligado, técnicos e leitores só
    veem as fotos dos seus registos;
  - Equipa: ninguém altera o perfil nem desativa a própria conta, nem a do último administrador ativo;
  - `deploy/teste-alojamento.php` (token fixo) apagado do repositório; se ainda estiver no alojamento antigo,
    apagá-lo lá e rodar o token;
  - app: erro ao guardar um registo (novo ou editado) mostra uma mensagem e deixa tentar de novo.
- **Por decidir**: cópia das fotografias fora do servidor; fornecedor de mapas com chave e mapas offline na app.

## 5. Plano proposto (por fases, cada uma entregável sozinha)

1. **Correções críticas sem mudança visual**: migração Drift, lost update do painel, tokens, trustProxies, injeção em exportações, 500s do push/fotos, release da app (URL/assinatura/backup).
2. **Integridade do sync**: ecrã de problemas na app, caminhos relativos, retries, proteção de edições, tombstones/época.
3. **Novo design do painel** (tema Filament com os tokens Figma, barra lateral escura, componentes, páginas).
4. **Novo design da app** (tokens Figma aplicados ao tema Flutter + ecrãs).
5. **Funcionalidades novas do Figma** que forem aprovadas (meta/progresso, exportações em fila, etc.).
