FROM node:22-bookworm-slim AS frontend
WORKDIR /build
COPY FE_K24/package.json FE_K24/package-lock.json ./
RUN npm ci
COPY FE_K24/ .
ARG VITE_GOOGLE_CLIENT_ID=""
RUN VITE_API_BASE_URL=/api VITE_GOOGLE_CLIENT_ID="$VITE_GOOGLE_CLIENT_ID" npm run build

FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git libzip-dev supervisor unzip \
    && docker-php-ext-install pdo_mysql zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY BE_K24/ .

RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && mkdir -p public/uploads \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads \
    && install -m 644 deploy/render/apache.conf /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/^Listen 80$/Listen 10000/' /etc/apache2/ports.conf

COPY --from=frontend /build/dist/ public/

EXPOSE 10000
CMD ["sh", "deploy/render/start.sh"]
