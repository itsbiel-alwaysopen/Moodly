# Tahap 1: Build tampilan CSS & JS (Vite + Tailwind)
FROM node:20-alpine AS frontend-builder
WORKDIR /app
COPY package*.json vite.config.js ./
COPY resources/ resources/
COPY public/ public/
RUN npm install && npm run build

# Tahap 2: Siapkan server PHP 8.3 + Nginx + Composer
FROM serversideup/php:8.3-fpm-nginx AS base

USER root
RUN install-php-extensions pdo_pgsql pdo_mysql bcmath gd zip

WORKDIR /var/www/html

# Tahap 3: Masukkan kode project & install library PHP
FROM base AS app
COPY --chown=www-data:www-data . /var/www/html
COPY --chown=www-data:www-data --from=frontend-builder /app/public/build /var/www/html/public/build

USER www-data
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

ENV NGINX_HTTP_PORT=10000
EXPOSE 10000