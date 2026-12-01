# syntax=docker/dockerfile:1

FROM docker.io/serversideup/php:8.5-fpm-nginx AS base
USER root
RUN install-php-extensions pdo_pgsql \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html

FROM docker.io/library/composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-req=ext-pdo_pgsql

# The frontend build runs PHP (Wayfinder reads the routes), so it happens on the PHP image.
# Only public/build leaves this stage.
FROM base AS assets
COPY --from=docker.io/library/node:22-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=docker.io/library/node:22-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/corepack/dist/corepack.js /usr/local/bin/corepack \
    && corepack enable
COPY --from=vendor /app/vendor ./vendor
COPY package.json pnpm-lock.yaml pnpm-workspace.yaml .npmrc ./
RUN pnpm install --frozen-lockfile
COPY . .
RUN composer dump-autoload --no-dev --no-scripts && cp .env.example .env && php artisan key:generate --force && pnpm run build

FROM base AS production
ENV PHP_OPCACHE_ENABLE=1
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /var/www/html/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative
USER www-data
