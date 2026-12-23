# syntax=docker/dockerfile:1
# Sneaky DZ: one container. Apache serves the built store and runs the Laravel API on the same address.

# ---- 1. Build the store ----
FROM node:22-alpine AS frontend
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
RUN npm run build

# ---- 2. Install PHP packages ----
FROM composer:2 AS vendor
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
# The PHP version is checked in the runtime stage, not against this image.
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist --ignore-platform-req=php
COPY backend/ ./
RUN composer dump-autoload --no-dev --optimize --no-scripts --ignore-platform-req=php

# ---- 3. Runtime ----
FROM php:8.4-apache-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2dissite 000-default \
    && a2enmod headers
COPY docker/apache.conf /etc/apache2/conf-enabled/zz-sneaky-dz.conf
COPY docker/ports.conf /etc/apache2/ports.conf
COPY docker/entrypoint.sh /usr/local/bin/sneaky-entrypoint

WORKDIR /var/www/app
COPY --chown=www-data:www-data --from=vendor /app ./
COPY --from=frontend /app/dist ./public
RUN chmod +x /usr/local/bin/sneaky-entrypoint && php artisan --version

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr \
    DB_CONNECTION=pgsql CACHE_STORE=file SESSION_DRIVER=file QUEUE_CONNECTION=sync \
    PORT=8080
USER www-data
EXPOSE 8080
# Render sets PORT itself; the check follows whatever PORT is in effect.
HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
  CMD curl -fsS "http://127.0.0.1:${PORT}/up" >/dev/null || exit 1
ENTRYPOINT ["sneaky-entrypoint"]
CMD ["apache2-foreground"]
