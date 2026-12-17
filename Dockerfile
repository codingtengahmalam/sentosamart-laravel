# Production image of the Sentosa Mart monitoring app: one image for the web
# app (nginx + PHP-FPM), the queue worker and the scheduler
# (compose.production.yaml, docs/deploy.md). GitHub Actions builds it on every
# push to main and pushes it to GHCR (.github/workflows/docker-publish.yml).
# To build it by hand:
#
#   docker build -t ghcr.io/codingtengahmalam/sentosamart-laravel/app:latest .
#
# PHP_IMAGE and NODE_IMAGE can point at a mirror or at a base that trusts your
# network's CA.
ARG PHP_IMAGE=serversideup/php:8.3-fpm-nginx
ARG NODE_IMAGE=node:22-bookworm-slim

# --- PHP base: the image plus the extensions it lacks ------------------------
# The image already has pdo_pgsql (PostgreSQL), mbstring, zip, pcntl and
# opcache. PhpSpreadsheet (Excel exports) needs gd.
FROM ${PHP_IMAGE} AS php
USER root
RUN install-php-extensions gd
USER www-data

# --- PHP dependencies (no dev packages) -------------------------------------
# Built on the PHP base so Composer checks the extensions the app really has.
FROM php AS vendor
WORKDIR /var/www/html
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
        --no-scripts --no-autoloader
COPY --chown=www-data:www-data . .
RUN composer dump-autoload --no-dev --optimize --no-interaction \
 && composer check-platform-reqs --no-dev

# --- compiled assets (public/build) -------------------------------------------
# app.css imports Flux's CSS and scans Blade views under vendor, so the build
# needs the vendor folder.
FROM ${NODE_IMAGE} AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

# --- runtime -------------------------------------------------------------------
FROM php AS runtime
WORKDIR /var/www/html

# Production PHP settings (the image reads them at start), and the Laravel
# start-up automations, which only the app service switches on (AUTORUN_ENABLED
# in compose.production.yaml).
ENV PHP_OPCACHE_ENABLE=1 \
    PHP_MAX_EXECUTION_TIME=300 \
    AUTORUN_ENABLED=false

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data --from=vendor /var/www/html/bootstrap/cache ./bootstrap/cache
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# The image's non-root user (uid 33). nginx listens on 8080.
USER www-data
EXPOSE 8080
