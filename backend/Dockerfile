# EcoGestus GeoTrack — imagem de produção (Coolify; ver docs/GUIA-PRODUCAO.md).
# PHP 8.3 + Nginx (serversideup/php, Debian), extensões do Laravel/Filament e cliente PostgreSQL 16 (cópias de segurança).
FROM serversideup/php:8.3-fpm-nginx AS app

USER root
RUN install-php-extensions intl gd bcmath exif \
    && apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl gnupg \
    && install -d /usr/share/postgresql-common/pgdg \
    && curl -fsSL -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc https://www.postgresql.org/media/keys/ACCC4CF8.asc \
    && . /etc/os-release \
    && echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt ${VERSION_CODENAME}-pgdg main" \
        > /etc/apt/sources.list.d/pgdg.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client-16 \
    && rm -rf /var/lib/apt/lists/*

# Ao arrancar: migrações, caches de configuração/rotas/vistas (só o serviço "app"; ver docker-compose.prod.yml).
ENV PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=20M \
    PHP_POST_MAX_SIZE=25M \
    PHP_MAX_EXECUTION_TIME=120 \
    PHP_MEMORY_LIMIT=512M

WORKDIR /var/www/html
USER www-data

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader --no-progress

COPY --chown=www-data:www-data . .
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && php artisan filament:assets

# Tema do painel (protótipo Figma): Vite + Tailwind. Precisa do CSS do Filament, que vem em vendor/ (etapa "app").
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY app/Filament ./app/Filament
COPY --from=app /var/www/html/vendor/filament ./vendor/filament
COPY --from=app /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

# Imagem final: a da etapa "app" com o CSS/fontes compilados em public/build.
FROM app
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
