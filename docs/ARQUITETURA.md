# EcoGestus GeoTrack — Proposta de Arquitetura (v0.1)

> Recolha inteligente de dados em campo.
> Documento de arquitetura antes do MVP (ponto 41 do caderno de requisitos).
> Data: 2026-09-28

---

## 0. Resumo executivo

| Decisão | Escolha |
|---|---|
| Mobile | **Flutter 3 + Dart**, Riverpod, **Drift (SQLite)**, go_router, dio |
| Backend | **Laravel 12 (PHP 8.2+)**, API REST versionada (`/api/v1`) |
| Admin | **Filament 4** no mesmo projeto Laravel (sem frontend separado) |
| Base de dados | **PostgreSQL 16** (+ **PostGIS** recomendado desde o início) |
| Ficheiros | **S3-compatible** (MinIO em dev, AWS S3 / Wasabi / Scaleway em produção) via `Storage::disk('s3')` |
| Autenticação | Laravel **Sanctum** (token por dispositivo no mobile, sessão no admin) |
| Filas | Laravel Queues (driver `database` no MVP → Redis quando necessário) |
| Exportação | **OpenSpout** (streaming, suporta 100k+ linhas sem esgotar memória) |
| Mapa | Leaflet (admin) / flutter_map (mobile), com clustering |
| Dev local | Docker Compose: Postgres+PostGIS (porta 5433), Mailpit; fotos em disco local |

Porquê **Filament e não um frontend separado**: o painel é interno, orientado a CRUD, tabelas, filtros e exportação — exatamente o que o Filament resolve. Um SPA separado duplicaria autenticação, validação e deploy sem ganho arquitetural. O mapa do admin é uma página Filament personalizada com Leaflet.

Três decisões de desenho que condicionam tudo o resto:

1. **O servidor é a fonte de verdade; o dispositivo é a fonte de captura.** O mobile nunca cria projetos, utilizadores ou formulários — apenas registos e fotografias. Isto elimina à partida o problema "sincronizar um registo cujo projeto não existe no servidor" (ponto 25).
2. **Identidade por UUID gerado no cliente.** Cada registo e cada foto nascem com UUID v7 no dispositivo. Todo o envio é idempotente (upsert por UUID) — reenviar 10 vezes produz o mesmo resultado.
3. **Formulários versionados.** Um registo guarda a versão do formulário com que foi preenchido. Alterar o formulário de um projeto nunca invalida registos antigos.

---

## 1. Análise do documento — pontos que exigem decisão

| # | Tema | Observação | Proposta |
|---|---|---|---|
| A | **Código do registo** (`SV-2026-000124`) | Um código sequencial não pode ser gerado offline por vários técnicos sem colisões. | O `uuid` é a identidade real. O `code` sequencial é atribuído **pelo servidor** na primeira sincronização (sequência por projeto). Até lá o mobile mostra um código provisório local (`SV-CN-0007` = prefixo + iniciais + contador do dispositivo) e "Pendente de sincronização". |
| B | **Código do contentor** vs código do registo | São coisas diferentes: o primeiro é a etiqueta física no contentor, o segundo é o ID do levantamento. | `code` = ID do registo; `codigo_contentor` = campo do formulário. |
| C | Formulário configurável está na Fase 2 | Mas o MVP já precisa do formulário São Vicente. Codificá-lo "à mão" obrigaria a reescrever depois. | **Motor de formulários dinâmico já no MVP**; o formulário São Vicente é um *seed*. Na Fase 2 acrescenta-se apenas o editor visual no admin. |
| D | `sync_status` na tabela `records` do servidor | No servidor todos os registos estão, por definição, sincronizados. | `sync_status` existe **só no cliente**. No servidor: `status` (rascunho/completo), `has_conflict`, `synced_at`. |
| E | Registos criados offline num projeto que entretanto foi arquivado | Técnico trabalha offline, admin arquiva o projeto, técnico sincroniza. | Aceitar se `client_created_at < archived_at`; rejeitar os posteriores com mensagem clara. |
| F | Técnico vê só os seus registos ou os de toda a equipa? | Ponto 24 diz "os seus registos"; o mapa beneficiaria de ver os da equipa (evita levantamentos duplicados). | Configuração por projeto: `technicians_see_all_records` (por omissão: **ver todos no mapa, editar só os seus**). |
| G | Dados pessoais HORECA (nome, telefone, email) e fotografias | RGPD: finalidade, retenção, acesso. | Controlo de acesso por projeto, logs de auditoria, política de retenção definida por projeto; nunca expor fotos por URL pública (URLs assinadas temporárias). |

---

## 2. Arquitetura geral

```text
┌──────────────────────── Dispositivo (Flutter) ────────────────────────┐
│  UI (features)  →  Repositórios  →  Drift/SQLite (fonte local)         │
│                                        │                              │
│  Câmara / GPS → ficheiros locais       ▼                              │
│                               Outbox (sync_queue)                      │
│                                        │  SyncEngine (foreground +     │
│                                        │  conectividade + WorkManager) │
└────────────────────────────────────────┼──────────────────────────────┘
                                         │ HTTPS REST (Sanctum token)
┌────────────────────────── Laravel 12 ──┼──────────────────────────────┐
│  /api/v1/auth   /api/v1/sync/pull   /api/v1/sync/push   /photos       │
│        │                 │                   │               │        │
│   Policies (acesso por projeto)  ·  SyncService  ·  FormValidator     │
│        │                                                     │        │
│   PostgreSQL + PostGIS  ◄─────────────────────────►   S3 (fotos)      │
│        │                                                              │
│   Filament Admin  ·  Jobs (miniaturas, exportações)  ·  audit_logs    │
└───────────────────────────────────────────────────────────────────────┘
```

---

## 3. Estrutura de pastas (monorepo)

```text
src/
├── backend/                         Laravel 12
│   ├── app/
│   │   ├── Enums/                   ProjectStatus, UserRole, ProjectRole, FieldType, RecordStatus
│   │   ├── Models/                  User, Project, ProjectUser, ProjectFormField,
│   │   │                            ProjectFormVersion, Record, RecordRevision, Photo, AuditLog
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/  AuthController, SyncController, PhotoController
│   │   │   ├── Requests/            SyncPushRequest, PhotoUploadRequest, ...
│   │   │   └── Resources/           ProjectResource, FormVersionResource, RecordResource
│   │   ├── Policies/                ProjectPolicy, RecordPolicy
│   │   ├── Services/
│   │   │   ├── Sync/                PullService, PushService, ConflictDetector, RecordCodeAllocator
│   │   │   ├── Forms/               FormPublisher, ConditionEvaluator, FormDataValidator
│   │   │   ├── Export/              ProjectExporter (xlsx/csv/geojson)
│   │   │   └── Audit/               AuditLogger
│   │   ├── Jobs/                    GeneratePhotoThumbnail, BuildExport
│   │   └── Filament/
│   │       ├── Resources/           ProjectResource, RecordResource, UserResource
│   │       ├── Pages/               Dashboard, ProjectMap
│   │       └── Widgets/             StatsOverview, ProjectsTable
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/                 AdminSeeder, SaoVicenteProjectSeeder (formulário)
│   ├── routes/api.php
│   └── tests/                       Feature/Sync, Feature/Auth, Unit/Forms
│
├── mobile/                          Flutter
│   └── lib/
│       ├── main.dart
│       ├── app/                     router.dart, theme.dart, providers.dart
│       ├── core/
│       │   ├── api/                 api_client.dart (dio), endpoints
│       │   ├── auth/                session_store.dart (flutter_secure_storage)
│       │   ├── db/                  app_database.dart (Drift), tables/, daos/
│       │   ├── sync/                sync_engine.dart, outbox.dart, photo_uploader.dart
│       │   ├── location/            gps_service.dart (geolocator)
│       │   ├── media/               camera_service.dart, photo_storage.dart (compressão)
│       │   └── forms/               form_schema.dart, condition_evaluator.dart, validators.dart
│       ├── features/
│       │   ├── auth/                login_screen
│       │   ├── projects/            my_projects_screen, project_home_screen
│       │   ├── capture/             capture_flow (fotos → GPS → formulário → guardar)
│       │   ├── records/             records_list_screen, record_detail_screen
│       │   ├── map/                 project_map_screen
│       │   └── sync/                sync_status_screen
│       └── shared/widgets/          BigButton, ProjectBanner, SyncBadge, fields/
│
├── docker/                          docker-compose.yml (postgres+postgis, minio, mailpit)
├── docs/                            ARQUITETURA.md, API.md, FORMULARIOS.md
└── README.md
```

---

## 4. Modelo de dados

Convenções: PK `id` bigint interno (joins rápidos) + `uuid` (UUID v7, único, exposto na API — nunca se expõem IDs sequenciais). `jsonb` no Postgres. Todas as tabelas sincronizáveis têm `sync_seq` (ver §6).

### 4.1 Tabelas

**users**
```text
id, uuid, name, email (unique), password, role (admin|technician),
phone, initials, is_active, last_seen_at, created_at, updated_at
```

**projects**
```text
id, uuid, name, description, client, country, municipality, location,
code_prefix (ex: "SV"), start_date, end_date,
status (draft|active|paused|completed), archived_at (null = não arquivado),
settings jsonb   -- technicians_see_all_records, gps_min_accuracy_m, max_photos, ...
current_form_version_id (fk), next_record_number (int),
duplicated_from_id (fk nullable), created_by (fk users),
sync_seq, created_at, updated_at
```
Arquivar é ortogonal ao estado: um projeto `completed` pode estar ou não arquivado.

**project_users**
```text
id, project_id, user_id, role (manager|technician|viewer), created_at
unique(project_id, user_id)
```

**project_form_fields** — rascunho editável da configuração
```text
id, project_id, field_key, label, type, required, options jsonb,
conditional_logic jsonb, section, help_text, order, active, created_at, updated_at
unique(project_id, field_key)
```

**project_form_versions** — snapshot imutável publicado (o que o mobile descarrega)
```text
id, uuid, project_id, version (int), schema jsonb, published_by, published_at
unique(project_id, version)
```

**records**
```text
id, uuid, project_id, user_id, code (nullable até sync; unique por projeto),
form_version_id,
latitude numeric(10,7), longitude numeric(10,7), gps_accuracy real, altitude real,
location_timestamp timestamptz, location_source (gps|manual),
geom geography(Point,4326)  -- coluna gerada a partir de lat/lng (PostGIS)
form_data jsonb,
status (draft|complete), version (int, incrementa a cada alteração aceite),
has_conflict bool, device_id,
client_created_at, client_updated_at, synced_at,
sync_seq, created_at, updated_at, deleted_at (soft delete)
índices: (project_id, sync_seq), (project_id, created_at), (project_id, user_id),
         GIST(geom), GIN(form_data jsonb_path_ops)
```

**record_revisions** — histórico e conflitos
```text
id, record_id, user_id, version, form_data jsonb, location jsonb,
kind (update|conflict), resolved_by, resolved_at, created_at
```

**photos**
```text
id, uuid, project_id, record_id, user_id,
storage_key   -- projects/{project_uuid}/records/{record_uuid}/{photo_uuid}.jpg
thumb_key, position (ordem), is_primary, field_key (nullable: foto de um campo específico),
latitude, longitude, captured_at, file_size, mime_type, width, height, sha256,
uploaded_at, sync_seq, created_at, deleted_at
```
`file_url` não é guardado: o URL é **assinado e temporário**, gerado na leitura.

**audit_logs**
```text
id, user_id, project_id (nullable), action (ex: record.created, project.exported),
subject_type, subject_id, changes jsonb, ip, device_id, created_at
índice: (project_id, created_at)
```

### 4.2 JSON vs colunas

Em colunas: tudo o que é filtrado, ordenado, indexado ou geográfico (projeto, técnico, GPS, datas, código, estado). Em `form_data`: o específico de cada projeto. Critério para promover um campo a coluna na Fase 2+: aparece em ≥3 projetos **e** é usado em filtros/estatísticas frequentes. Até lá, índices GIN / expression indexes resolvem.

### 4.3 Schema do formulário (snapshot publicado)

```json
{
  "version": 3,
  "sections": [
    { "key": "vidro", "label": "Vidro", "fields": [
      { "key": "separa_vidro", "label": "Separa vidro?", "type": "boolean", "required": true },
      { "key": "forma_armazenamento", "label": "Forma de armazenamento",
        "type": "single_select", "required": true,
        "options": [{"value":"contentor","label":"Contentor"},{"value":"caixas","label":"Caixas"}],
        "show_if": { "all": [ { "field": "separa_vidro", "op": "eq", "value": true } ] } }
    ]}
  ]
}
```
Tipos: `text, long_text, integer, decimal, boolean, single_select, multi_select, date, time, photo, gps`.
Operadores de lógica condicional: `eq, neq, in, not_in, gt, lt, filled, empty`, combináveis com `all`/`any`.
**O mesmo avaliador existe em Dart e PHP**, testado com os mesmos casos (fixture JSON partilhada) — o servidor revalida tudo; campos ocultos por condição são descartados/ignorados na validação.

---

## 5. Estratégia offline

- **Drift/SQLite é a fonte de dados da UI**, sempre. A UI nunca espera pela rede; lê da base local e reage (streams) quando a sincronização a atualiza.
- Tabelas locais (Drift): `projects`, `form_versions`, `records`, `photos`, `sync_cursors` (cursor por projeto), `key_values`. A sessão (token) fica no armazenamento seguro do sistema (Keystore/Keychain), não na base de dados.
- **Fila de saída sem tabela própria:** `records.sync_state` (`synced | pending | error | conflict`) e `photos.uploaded` indicam o que falta enviar. Um registo alterado volta a `pending`; o pull nunca substitui um registo `pending`.
- **Guardar um registo** = transação local única: grava `records` (com `sync_state = pending`) + `photos`. Nenhuma chamada de rede no caminho crítico.
- **Fotos**: capturadas para a pasta de documentos da app (não galeria/cache → não são limpas pelo SO), comprimidas para ~1920 px / JPEG 80 % (~400 KB), com EXIF GPS. O original nunca é apagado antes de o servidor confirmar o upload (`sha256` coincide).
- **GPS**: o `geolocator` arranca ao abrir o fluxo de captura (aquecimento), e a posição é fixada na primeira foto. Aguarda até N segundos a melhor precisão; mostra a precisão ao técnico (verde ≤10 m, amarelo ≤25 m, vermelho >25 m) e permite ajustar manualmente no mapa (`location_source = manual`). Funciona sem Internet (GNSS não precisa de rede; só o A-GPS fica mais lento).
- **Mapas offline**: no MVP, o mapa mostra os pontos mesmo sem tiles (fundo neutro). Tiles offline (MBTiles pré-gerado por projeto) ficam para a Fase 2 — a política da OpenStreetMap proíbe descarregamento em massa dos seus servidores, por isso será preciso um fornecedor que o permita ou tiles próprios.
- **Proteção contra perda de dados**: o logout é bloqueado (com aviso explícito) se houver dados por sincronizar; token expirado nunca apaga dados locais — pede novo login e retoma.

---

## 6. Estratégia de sincronização

### 6.1 Cursor monotónico em vez de timestamps

Cada alteração no servidor recebe `sync_seq = nextval('global_sync_seq')`. O cliente guarda o último `sync_seq` recebido e pede "tudo o que mudou depois de X". Evita problemas de relógios de dispositivos desacertados e de transações concorrentes com o mesmo timestamp.

### 6.2 Ciclo (sempre nesta ordem)

```text
1. PUSH registos   POST /api/v1/sync/push      (lote ≤ 50, idempotente por uuid)
2. PUSH fotos      POST /api/v1/photos         (uma a uma, multipart, idempotente por uuid)
3. PULL            GET  /api/v1/sync/pull?cursor=N
                   → projetos atribuídos, membros, versões de formulário,
                     registos alterados (próprios / equipa conforme settings),
                     códigos atribuídos, conflitos, projetos removidos/arquivados
```
Projetos e formulários só vêm do servidor (pull), portanto a ordem do ponto 25 é garantida por construção. Uma foto só é enviada depois de o seu registo ter sido aceite (o servidor rejeita fotos de registos desconhecidos com `409`, e o cliente reagenda).

### 6.3 Disparadores

- ao abrir a app / voltar ao primeiro plano;
- ao recuperar conectividade (`connectivity_plus` + ping real ao `/api/v1/ping`);
- logo após guardar um registo (se houver rede);
- a cada 5 minutos com a app aberta, enquanto houver pendentes (implementado no M5);
- em segundo plano com a app fechada (`workmanager`, Android ~15 min; iOS é oportunista e **não fiável**) — **adiado para depois do piloto (M8)**: o primeiro plano é o mecanismo principal e cobre o uso normal;
- botão manual "Sincronizar agora".

Backoff exponencial por item; um item com erro permanente (ex: validação) não bloqueia a fila — fica marcado e visível no ecrã de sincronização.

### 6.4 Conflitos

Controlo otimista por versão:

```text
cliente envia: { uuid, base_version: 2, form_data, ... }
servidor:
  registo não existe            → cria (version=1), atribui code
  base_version == version       → aplica, version++ , guarda revisão anterior
  base_version <  version       → NÃO sobrescreve:
                                  guarda a proposta em record_revisions (kind=conflict),
                                  marca has_conflict=true, responde "conflict"
```
O cliente passa a mostrar a versão do servidor e um aviso "Alteração em revisão pelo administrador". O admin vê no Filament a lista de conflitos, compara lado a lado e escolhe (ou combina campo a campo). Nada é perdido: toda a alteração aceite gera revisão.

Como os técnicos editam por omissão apenas os seus próprios registos, os conflitos reais serão raros (o caso típico é o mesmo técnico com dois dispositivos, ou admin a editar enquanto o técnico está offline).

### 6.5 Resposta do push (por item)

```json
{ "results": [
  { "uuid": "0192…", "status": "created",  "code": "SV-2026-000124", "version": 1 },
  { "uuid": "0193…", "status": "conflict", "server_version": 4 },
  { "uuid": "0194…", "status": "rejected", "errors": { "estado": ["obrigatório"] } }
]}
```

---

## 7. Fluxo de autenticação

```text
Login (online, obrigatório na 1.ª vez)
  POST /api/v1/auth/login { email, password, device_name, device_id }
  ← { token, user, projects_summary }
  token → flutter_secure_storage (Keystore / Keychain)
  → pull completo inicial (projetos + formulários)

Aberturas seguintes (online ou offline)
  token existe → entra diretamente, dados locais
  (opcional Fase 2: PIN/biometria para desbloqueio local)

Token revogado/expirado (401 durante sync)
  → mantém todos os dados locais e a fila
  → pede novo login; após sucesso a sincronização continua

Admin (Filament)
  sessão web Laravel + password; 2FA na Fase 2
```
- Tokens Sanctum por dispositivo, com `abilities` (ex: `sync`), revogáveis no admin ("Terminar sessão neste dispositivo").
- Papéis: `users.role` global (`admin`, `technician`) + `project_users.role` por projeto (`manager`, `technician`, `viewer`). Autorização sempre por **Policies** (ex: `RecordPolicy::update` = admin, ou manager do projeto, ou autor do registo num projeto ativo). Adicionar papéis futuros = novo valor de enum + regras na policy.
- Rate limiting no login; utilizador desativado perde acesso na próxima sincronização.

---

## 8. Arquitetura de projetos

- **Projeto = espaço de trabalho isolado.** Todas as queries da API e do admin passam por um *scope* de projeto; o técnico só recebe no pull os projetos em que é membro.
- **Contexto ativo no mobile**: o `currentProjectId` vive no estado da app (Riverpod) e na rota (`/projects/:uuid/...`). O registo recebe `project_id` automaticamente. O nome do projeto aparece **sempre** numa faixa fixa no topo, com a cor do projeto, em todos os ecrãs de captura.
- **Arquivo**: `archived_at` preenchido → sai da lista principal e do mobile (o pull envia "removido do dispositivo" **apenas depois** de todos os registos locais desse projeto estarem sincronizados), continua consultável e exportável no admin, não aceita novos registos.
- **Duplicar**: copia dados do projeto (nome sugerido com ano+1), `settings`, `project_form_fields` e publica versão 1 do formulário; opcionalmente copia a equipa. **Não** copia registos nem fotos. `duplicated_from_id` guarda a origem.
- **Estados**: `draft` (invisível para técnicos) → `active` → `paused` (visível, só leitura) → `completed`.

---

## 9. Wireframes

### 9.1 Mobile

```text
┌───────────────────────────┐  ┌───────────────────────────┐  ┌───────────────────────────┐
│      EcoGestus GeoTrack    │  │ Os meus projetos      ☁ ✓ │  │▌São Vicente — Cont. 2026  │
│ Recolha inteligente de     │  │                           │  │ ◀ Projetos        ☁ 3 ⟳   │
│ dados em campo             │  │ ┌───────────────────────┐ │  ├───────────────────────────┤
│                            │  │ │📁 São Vicente         │ │  │                           │
│  Email                     │  │ │Contentores 2026       │ │  │ ┌───────────────────────┐ │
│  [_______________________] │  │ │🟢 Ativo · 46 meus     │ │  │ │                       │ │
│  Palavra-passe             │  │ └───────────────────────┘ │  │ │   + NOVO REGISTO      │ │
│  [_______________________] │  │ ┌───────────────────────┐ │  │ │                       │ │
│                            │  │ │📁 Faro                │ │  │ └───────────────────────┘ │
│  [        ENTRAR         ] │  │ │HORECA 2026            │ │  │                           │
│                            │  │ │🟡 Em pausa            │ │  │ Hoje: 12 registos         │
│                            │  │ └───────────────────────┘ │  │ Por sincronizar: 3        │
│                            │  │                           │  │                           │
│                            │  │                           │  ├───────────────────────────┤
│                            │  │                           │  │ Início │ Mapa │ Registos  │
└───────────────────────────┘  └───────────────────────────┘  └───────────────────────────┘
        Login                         Seleção de projeto              Início do projeto

┌───────────────────────────┐  ┌───────────────────────────┐  ┌───────────────────────────┐
│▌São Vicente    Passo 1/3  │  │▌São Vicente    Passo 2/3  │  │▌São Vicente    Passo 3/3  │
├───────────────────────────┤  ├───────────────────────────┤  ├───────────────────────────┤
│ ┌───────────────────────┐ │  │ ┌───────────────────────┐ │  │ Identificação       ▾     │
│ │                       │ │  │ │   [ mapa + ponto ]    │ │  │  Código contentor [____]  │
│ │     📷 visor câmara   │ │  │ │         📍            │ │  │  Tipo de local   [▾   ]   │
│ │                       │ │  │ └───────────────────────┘ │  │ Vidro               ▾     │
│ └───────────────────────┘ │  │ 16.8864, -24.9885         │  │  Separa vidro?  (Sim)(Não)│
│ [🖼][🖼][🖼]  3 fotos     │  │ Precisão: 🟢 4 m          │  │  Armazenamento  [▾   ]    │
│ 📍 GPS: 🟢 4 m            │  │ Altitude: 32 m            │  │ Contentor           ▸     │
│                           │  │                           │  │ Observações         ▸     │
│      ( ◉ FOTOGRAFAR )     │  │ [ AJUSTAR NO MAPA ]       │  │                           │
│                           │  │                           │  │                           │
│ [   CONTINUAR  →   ]      │  │ [ CONFIRMAR LOCALIZAÇÃO ] │  │ [      GUARDAR  ✓     ]   │
└───────────────────────────┘  └───────────────────────────┘  └───────────────────────────┘
   Fotografar (GPS fixado          Confirmar localização           Formulário dinâmico
   na 1.ª foto)                                                    (secções colapsáveis)

┌───────────────────────────┐  ┌───────────────────────────┐
│▌São Vicente               │  │▌São Vicente               │
│ Registos        🔍  ⏷     │  │ Sincronização             │
├───────────────────────────┤  ├───────────────────────────┤
│ SV-2026-000124   ☁ ✓      │  │ ☁ Sincronizando...        │
│ Restaurante Mar · 10:42   │  │ 23 registos               │
│ SV-CN-0007       ⏳        │  │ 48 fotografias            │
│ Bar Central · 11:05       │  │ ████████████░░░░  72 %    │
│ SV-CN-0008       ⚠        │  │                           │
│ Erro: campo obrigatório   │  │ Última: hoje 09:12  ✓     │
├───────────────────────────┤  │ [ SINCRONIZAR AGORA ]     │
│ Início │ Mapa │ Registos  │  └───────────────────────────┘
└───────────────────────────┘
```

Princípios: botões ≥ 56 px, alto contraste (uso ao sol), cor verde EcoGestus só como acento, um passo por ecrã, nenhum termo técnico visível ("Por sincronizar" em vez de "outbox", nunca UUIDs).

### 9.2 Admin (Filament)

```text
┌──────────────┬─────────────────────────────────────────────────────────────┐
│ GeoTrack     │ Dashboard                                                   │
│              │ ┌──────────┐┌──────────┐┌──────────┐┌──────────┐            │
│ ▸ Dashboard  │ │Projetos 4││Registos  ││Fotos     ││Técnicos  │            │
│ ▸ Projetos   │ │ ativos   ││ 3.842    ││ 7.431    ││ 12 ativos│            │
│   Ativos     │ └──────────┘└──────────┘└──────────┘└──────────┘            │
│   Concluídos │ Projeto          Registos  Fotos  Técnicos  Últ. sync       │
│   Arquivados │ São Vicente      1.284     2.631  6         há 5 min        │
│ ▸ Registos   │ Aveiro             842     1.502  4         há 2 h          │
│ ▸ Mapa       │ Faro               513       977  3         ontem           │
│ ▸ Equipa     │                                                             │
│ ▸ Conflitos ②│                                                             │
│ ▸ Exportações│                                                             │
│ ▸ Auditoria  │                                                             │
│ ▸ Definições │                                                             │
└──────────────┴─────────────────────────────────────────────────────────────┘

Projeto (página de detalhe com separadores):
[ Resumo ] [ Mapa ] [ Registos ] [ Estatísticas ] [ Equipa ] [ Formulário ] [ Exportar ]
```

---

## 10. Problemas técnicos previsíveis

| Risco | Impacto | Mitigação |
|---|---|---|
| Códigos sequenciais offline | Colisões | UUID + código atribuído no servidor (§1-A) |
| Precisão GPS (edifícios, ruas estreitas, 1.º fix lento) | Pontos errados | Aquecimento do GPS, indicador de precisão, ajuste manual marcado como `manual`, limiar configurável por projeto |
| Sistema operativo mata sincronização em background (sobretudo iOS e Android de fabricantes como Xiaomi/Huawei) | Dados ficam no telemóvel | Sincronização em primeiro plano como mecanismo principal; contador "por sincronizar" sempre visível; aviso no fim do dia |
| Perda/avaria do telemóvel antes de sincronizar | Perda de dados | Sincronizar assim que há rede; bloquear logout com pendentes; alerta no admin para técnicos com dados antigos por sincronizar (último `last_seen_at`) |
| Largura de banda fraca (Cabo Verde, Moçambique) | Uploads falham a meio | Compressão no dispositivo, uploads por foto com retry idempotente; Fase 2: upload direto para S3 com URL pré-assinado e retoma |
| Espaço no dispositivo | Falha de captura | Limpeza de fotos só após confirmação do servidor; aviso de espaço baixo |
| Alterações ao formulário a meio da campanha | Registos inconsistentes | Versões imutáveis; registo guarda `form_version_id`; exportação usa a união dos campos |
| Divergência da lógica condicional Dart vs PHP | Registos rejeitados | Fixture de testes partilhada executada nos dois lados |
| Mapa com 100k+ pontos | Admin lento | Clustering + endpoint por bounding box (PostGIS `ST_MakeEnvelope`) |
| Exportações grandes | Timeout / memória | OpenSpout em streaming; >5k linhas → job em fila + notificação com link |
| Relógios dos dispositivos errados | Datas incoerentes | Guardar `client_created_at` e `created_at` do servidor; cursor por `sync_seq` |
| RGPD (dados pessoais HORECA, pessoas em fotos) | Legal | Acesso por projeto, URLs assinadas, auditoria, retenção configurável |
| Tiles de mapa offline | Mapa vazio no terreno | MVP sem tiles offline (pontos continuam visíveis); Fase 2 MBTiles |
| Build iOS exige macOS | Distribuição iOS | Começar por Android (dispositivos de campo); iOS via CI (Codemagic/GitHub Actions macOS) |
| Ambiente atual: Flutter e PostgreSQL não instalados | Bloqueia arranque | Postgres/MinIO via Docker (já instalado); instalar Flutter SDK + Android Studio |

---

## 11. Plano de implementação

Cada marco termina com algo demonstrável.

| Marco | Conteúdo | Critério de "feito" |
|---|---|---|
| **M0 — Fundações** | Monorepo, Docker Compose (Postgres+PostGIS, MinIO), Laravel 12 + Filament 4 + Sanctum, esqueleto Flutter, README | `docker compose up` + `php artisan serve` + app Flutter abre |
| **M1 — Backend + BD** | Migrações de todas as tabelas do §4, enums, models, policies, seeders (admin + projeto São Vicente com formulário) | Testes de modelos e policies verdes |
| **M2 — API** | Auth (login/logout/me), `sync/pull`, `sync/push`, upload de fotos, validação de `form_data` pelo schema, atribuição de códigos, conflitos | Testes feature cobrindo idempotência, conflito, acesso negado a projeto não atribuído, projeto arquivado |
| **M3 — Mobile offline** | Drift schema, login, sessão segura, lista de projetos, contexto de projeto, lista de registos | Com modo avião: abre app, vê projetos, navega |
| **M4 — GPS + Câmara + Formulário** | Fluxo de captura em 3 passos, motor de formulário dinâmico + lógica condicional, guardar local | Registo completo criado em modo avião |
| **M5 — Sincronização** | SyncEngine, outbox, upload de fotos, pull incremental, ecrã de sincronização, gatilhos | Cenário do ponto 37 funciona ponta-a-ponta |
| **M6 — Admin** | Filament: projetos (criar/editar/ativar/arquivar/equipa), tabela de registos com filtros, detalhe com galeria, mapa Leaflet, dashboard | Admin vê registo, fotos, coordenadas, técnico, data, ponto no mapa |
| **M7 — Exportação** | Excel + CSV por projeto e multi-projeto (`project_id`, `project_name`), colunas dinâmicas por formulário, links das fotos | Excel descarregado com os dados do projeto |
| **M8 — Testes de campo** | APK de teste, piloto com 2-3 técnicos em São Vicente, correções de UX | Feedback do piloto incorporado |
| **Fase 2+** | Editor visual de formulários, duplicação, estatísticas, auditoria completa na UI, GeoJSON, tiles offline, 2FA/PIN | — |

**Incluído já no MVP por custar pouco agora e muito depois**: motor de formulário dinâmico, versões de formulário, `audit_logs` (escrita básica), `record_revisions`, PostGIS, UUIDs.

---

## 12. Pré-requisitos do ambiente (estado em 2026-09-28)

| Ferramenta | Estado | Ação |
|---|---|---|
| PHP 8.2.12 / Composer 2.9 | ✅ | — (Laravel 12 e Filament 4 suportam PHP 8.2) |
| Node 24 | ✅ | Assets do Filament |
| Docker | ✅ | Postgres+PostGIS e Mailpit em contentores |
| Git | ✅ | Repositório inicializado |
| PostgreSQL | ✅ via Docker, porta **5433** (a 5432 está ocupada por outro projeto) | — |
| Extensões PHP `pdo_pgsql`, `intl`, `gd`, `sodium` | ✅ ativadas | backup em `C:\xampp\php\php.ini.bak-geotrack` |
| S3 local (MinIO) | ⚠️ a imagem `minio/minio` deixou de estar disponível no Docker Hub | dev usa disco local (`PHOTOS_DISK=local`); escolher o S3 de produção antes do M5 |
| Flutter SDK / Android SDK | ❌ | Instalar Flutter + Android Studio (necessário para M3+) |
