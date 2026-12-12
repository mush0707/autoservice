# The car service's application image (AS-025, D-AS-49): built on the client's machine by `docker compose build`, never
# on the development laptop. Node only builds the front (stage 1); the running image is PHP 8.3 with the extensions
# composer.lock asks for, serving through `php artisan serve` with several workers (stage 2).

# --- 1. the front: vue-tsc + vite build → public/build ---
FROM node:22-bookworm-slim AS front
WORKDIR /src
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

# --- 2. the application ---
FROM php:8.3-cli-bookworm AS app

# pdo_pgsql (PostgreSQL 17), zip and gd (phpoffice/phpspreadsheet), intl and bcmath (Laravel's helpers), opcache.
# The -dev packages build the extensions and leave; their runtime libraries stay (apt marks them manual below).
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libpq-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libicu-dev unzip \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql zip gd intl bcmath opcache \
 && apt-mark manual libpq5 libzip4 libpng16-16 libjpeg62-turbo libfreetype6 libicu72 \
 && apt-get purge -y --auto-remove libpq-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libicu-dev \
 && rm -rf /var/lib/apt/lists/* \
 && php -m | grep -qi pdo_pgsql && php -m | grep -qi '^gd$' && php -m | grep -qi '^zip$' && php -m | grep -qi '^intl$'

COPY docker/app/php.ini /usr/local/etc/php/conf.d/autoservice.ini
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
COPY --from=front /src/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev --no-interaction \
 && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions \
             storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache \
 && rm /usr/local/bin/composer

COPY docker/app/entrypoint.sh /usr/local/bin/autoservice-entrypoint
USER www-data
EXPOSE 8000
HEALTHCHECK --interval=10s --timeout=5s --start-period=30s --retries=6 \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8000/up") === false ? 1 : 0);'
# `sh` runs it: a checkout on Windows may carry no executable bit.
ENTRYPOINT ["sh", "/usr/local/bin/autoservice-entrypoint"]
