# EcoGestus GeoTrack

Recolha inteligente de dados em campo — plataforma interna da EcoGestus para levantamentos
georreferenciados, organizada por **projetos** (São Vicente, Aveiro, Faro, …).

- Arquitetura e decisões: [docs/ARQUITETURA.md](docs/ARQUITETURA.md)
- API de sincronização: [docs/API.md](docs/API.md)

```
backend/   Laravel 12 + Filament 4 (API REST + painel admin)
mobile/    Flutter (app offline-first)            — M3
docker/    Postgres 16 + PostGIS (porta 5433), Mailpit
docs/      Arquitetura, API, fixtures partilhadas PHP/Dart
```

## Arrancar em desenvolvimento (Windows / XAMPP)

Pré-requisitos: PHP 8.2+ com `pdo_pgsql`, `intl`, `gd`; Composer; Node; Docker Desktop.

```bash
cd docker && docker compose up -d          # Postgres :5433, Mailpit :8025
cd ../backend
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm ci && npm run build                    # tema do painel (CSS + fontes em public/build)
php artisan serve                          # http://localhost:8000/admin
php artisan queue:work                     # noutro terminal: exportações e avisos do sino
php artisan test
```

O tema do painel (`resources/css/filament/admin/theme.css`, cores em `app/Filament/Support/GeoColors.php`) segue o
protótipo Figma. Depois de alterar o CSS ou as vistas do painel, volte a correr `npm run build`. Se o Windows
bloquear os binários do Vite (Smart App Control), compile em Docker:

```bash
docker run --rm -v "%cd%:/app" -v geotrack-backend-node:/app/node_modules -w /app node:22-bookworm-slim sh -c "npm ci && npx vite build"
```

## Painel administrativo

`http://localhost:8000/admin` (só perfis de administrador).

- **Painel** — projetos ativos, registos, fotografias, técnicos, conflitos
- **Projetos** — separadores Ativos / Rascunho / Concluídos / Arquivados; *Novo projeto* abre o assistente
  (dados → base do formulário → equipa). Na página do projeto: separadores **Formulário** (editor de perguntas),
  **Equipa** e **Registos**; ações Ativar, Pausar, Concluir, Arquivar, Duplicar, Desbloquear formulário /
  Publicar nova versão (só o responsável), Transferir responsável
- **Registos** — todos os projetos, filtros por projeto/técnico/data/conflito; detalhe com fotografias, mapa,
  respostas, histórico; *Editar respostas* e *Resolver conflito*
- **Possíveis duplicados** — pares de registos do mesmo projeto a menos de X metros (definição do projeto,
  10 m por omissão, 0 desliga); abrir os dois ou marcar *Não é duplicado*. A app também avisa ao guardar
- **Percursos** — percursos dos técnicos (mapa, tempo, distância, velocidade média, paragens com horas);
  ver [docs/PERCURSOS.md](docs/PERCURSOS.md)
- **Mapa** — primeiro um cartão por projeto (como na Galeria), com a capa a mostrar a zona com mais registos
  (quadrícula de ~1 km mais cheia) ou a marca GeoTrack se ainda não houver registos com localização. Ao abrir:
  pontos do projeto, agrupados, filtro por técnico e datas, interruptor *Mostrar percursos*;
  botão **Exportar mapa** em GPX, KML, KMZ ou GeoJSON com o que o mapa mostra (projeto e técnico escolhidos,
  percursos e paragens opcionais). Cada percurso também se exporta sozinho na sua página
- **Exportações** — Excel (folhas Registos, Fotografias, Perguntas), CSV (";", abre no Excel PT) e GeoJSON;
  um, vários ou todos os projetos (com `project_id`/`project_name`); filtros por período e técnico; respostas em
  texto legível ou em códigos internos. Também no botão *Exportar* da página do projeto. O ficheiro é preparado
  em segundo plano (fila) e fica em *Exportações recentes* com **Descarregar** durante 7 dias
- **Galeria** — primeiro um cartão por projeto (menos rascunhos; capa = fotografia mais recente, ou a marca
  GeoTrack se ainda não tiver fotos); ao abrir, as fotografias do projeto com filtros por técnico, código e datas
  e botão para descarregar todas num ZIP (de um projeto ou de todos; com a folha `fotografias.csv`)
- **Equipa** — utilizadores e perfis; "ativos hoje" = quem sincronizou hoje
- Todas as listas: 10, 20, 50 ou 100 por página. O filtro **Respostas** só aparece com um projeto escolhido e
  mostra as perguntas desse projeto
- **Topo do painel** — pesquisa global (Ctrl+K / ⌘K: registos por código ou resposta, projetos, equipa) e sino
  com avisos (exportação pronta ou falhada, conflitos novos para rever)

Regras do formulário: [docs/FORMULARIOS.md](docs/FORMULARIOS.md).

## App móvel (Flutter)

Ambiente desta máquina: Flutter em `C:\mobile\flutter`, Android SDK em `C:\mobile\Android\Sdk`
(caminhos sem espaços — obrigatório), JDK do Android Studio (`flutter config --jdk-dir`).

```bash
cd mobile
flutter pub get
dart run build_runner build          # gera o código Drift (app_database.g.dart)
flutter test
```

Correr no telemóvel ligado por USB, com o backend local (`php artisan serve` na porta 8000):

```bash
adb reverse tcp:8000 tcp:8000        # o "localhost:8000" do telemóvel passa a ser o do PC, pelo cabo
flutter run --dart-define=API_URL=http://127.0.0.1:8000
```

Problemas conhecidos no Windows:
- `Unable to establish loopback connection` no Gradle → definir
  `JAVA_TOOL_OPTIONS=-Djdk.net.unixdomain.tmpdir=C:\mobile\tmp` (a pasta TEMP do utilizador tem espaços).
- As cmdline-tools recentes substituíram o `sdkmanager` por `android sdk install "<pacote>"`.

Utilizadores de teste (palavra-passe `password`): `admin@geotrack.test` (admin),
`carlos@geotrack.test`, `joao@geotrack.test`, `maria@geotrack.test` (técnicos do projeto São Vicente).
