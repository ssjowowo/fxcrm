# syntax=docker/dockerfile:1.7

# ---------- Stage 1: composer deps ----------
FROM composer:2 AS composer-deps
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

# ---------- Stage 2: node + vite build ----------
FROM node:22-alpine AS frontend-build
WORKDIR /app
COPY package.json package-lock.json vite.config.js postcss.config.* tailwind.config.* ./
RUN npm ci
COPY resources ./resources
COPY public ./public
RUN npm run build

# ---------- Stage 3: production runtime ----------
FROM php:8.4-fpm-alpine AS production

RUN apk add --no-cache \
        bash \
        curl \
        nginx \
        supervisor \
        mysql-client \
        redis \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        $PHPIZE_DEPS \
 && docker-php-ext-install pdo_mysql opcache pcntl bcmath intl zip \
 && pecl install redis \
 && docker-php-ext-enable redis \
 && apk del $PHPIZE_DEPS

WORKDIR /var/www/html

COPY --from=composer-deps /app/vendor ./vendor
COPY --from=frontend-build /app/public/build ./public/build
COPY . .

RUN composer dump-autoload --optimize --no-dev \
 && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["/usr/local/bin/entrypoint"]
