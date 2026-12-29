# syntax=docker/dockerfile:1

FROM php:8.4-fpm-alpine AS php-base
WORKDIR /var/www

RUN apk add --no-cache \
        bash \
        curl \
        libjpeg-turbo-dev libpng-dev libwebp-dev unzip \
        icu-libs \
        icu-dev \
        libzip \
        libzip-dev \
        nginx \
        oniguruma-dev \
        zip \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j2 gd \
        bcmath \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        zip \
    && apk del icu-dev libzip-dev oniguruma-dev \
    && rm -rf /var/cache/apk/*

FROM php-base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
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
RUN composer dump-autoload --no-dev --optimize

FROM node:24-alpine AS assets
WORKDIR /app/web

COPY web/package.json web/package-lock.json ./
RUN npm ci

COPY web ./
COPY --from=vendor /app/web/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

FROM php-base AS runtime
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
