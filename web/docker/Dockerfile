# syntax=docker/dockerfile:1

FROM composer:2 AS vendor
WORKDIR /app/web

COPY web/composer.json web/composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader

COPY web ./
RUN composer dump-autoload --optimize

FROM node:24-alpine AS assets
WORKDIR /app/web

COPY web/package.json web/package-lock.json ./
RUN npm ci

COPY web ./
RUN npm run build

FROM php:8.4-fpm-alpine AS runtime
WORKDIR /var/www

RUN apk add --no-cache \
        bash \
        curl \
        icu-libs \
        icu-dev \
        libzip \
        libzip-dev \
        nginx \
        oniguruma-dev \
        zip \
    && docker-php-ext-install \
        bcmath \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        zip \
    && apk del icu-dev libzip-dev oniguruma-dev \
    && rm -rf /var/cache/apk/*

COPY web/docker/nginx.conf /etc/nginx/http.d/default.conf
COPY web/docker/entrypoint.sh /usr/local/bin/pos-entrypoint
RUN chmod +x /usr/local/bin/pos-entrypoint

COPY web ./
COPY --from=vendor /app/web/vendor ./vendor
COPY --from=assets /app/web/public/build ./public/build
RUN mkdir -p /opt/pos-seed-storage \
    && if [ -d storage/app/private ]; then cp -a storage/app/private/. /opt/pos-seed-storage/; fi \
    && rm -rf storage/framework/cache/data/* storage/framework/sessions/* storage/framework/views/* storage/logs/* \
    && rm -f bootstrap/cache/*.php \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache public

EXPOSE 80

ENTRYPOINT ["pos-entrypoint"]
CMD ["sh", "-c", "php-fpm -D && nginx -g 'daemon off;'"]
