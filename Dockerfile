FROM composer:2.8 AS composer

FROM php:8.4-fpm-bookworm AS development
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 gd pdo_mysql zip exif bcmath intl pcntl opcache \
    && apt-get clean
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY docker/php/development.ini /usr/local/etc/php/conf.d/development.ini

FROM node:24-bookworm-slim AS assets
WORKDIR /var/www/html
EXPOSE 5173

FROM assets AS assets-build
COPY package.json package-lock.json vite.config.mjs ./
RUN npm ci --no-audit --no-fund
COPY scripts ./scripts
COPY resources ./resources
COPY public/theme-phiten ./public/theme-phiten
COPY public/manages ./public/manages
RUN npm run build

FROM development AS production
COPY . .
COPY --from=assets-build /var/www/html/public/build ./public/build
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache
ENV APP_ENV=production APP_DEBUG=false
USER www-data
