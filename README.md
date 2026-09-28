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
php artisan serve                          # http://localhost:8000/admin
php artisan test
```

Utilizadores de teste (palavra-passe `password`): `admin@geotrack.test` (admin),
`carlos@geotrack.test`, `joao@geotrack.test`, `maria@geotrack.test` (técnicos do projeto São Vicente).
