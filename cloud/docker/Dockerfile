# Lumi Cloud image: one image for the web app, the queue worker and the scheduler (different commands).
# Base: serversideup/php (nginx + php-fpm, non-root www-data), plus intl and bcmath for Filament and Cashier.

FROM serversideup/php:8.4-fpm-nginx AS base
USER root
RUN install-php-extensions intl bcmath
COPY docker/nginx/security.conf /etc/nginx/server-opts.d/security.conf
USER www-data

# --- production build stages ---
FROM base AS vendor
WORKDIR /var/www/html
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

FROM node:26-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.ts tsconfig.json ./
COPY resources ./resources
RUN npm run build

FROM base AS production
WORKDIR /var/www/html
ENV PHP_OPCACHE_ENABLE=1 \
    AUTORUN_ENABLED=false \
    SSL_MODE=off
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build
# Autoloader and Filament assets now that the code is in place; the environment file comes from the server, never the image.
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && php artisan filament:assets \
    && rm -rf tests node_modules docker/postgres storage/logs/*.log
