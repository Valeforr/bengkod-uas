FROM docker.io/library/php:8.5-fpm-bookworm AS php-base
WORKDIR /var/www/html
RUN apt-get update && apt-get install -y --no-install-recommends \
        libfcgi-bin libfreetype6-dev libjpeg62-turbo-dev libpng-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 gd pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php=Off\nopcache.validate_timestamps=0\n' > "$PHP_INI_DIR/conf.d/production.ini" \
    && printf '[www]\nping.path = /ping\n' > /usr/local/etc/php-fpm.d/zz-ping.conf

FROM php-base AS dependencies
COPY --from=docker.io/library/composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader
COPY app app
COPY database/migrations database/migrations
RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && composer check-platform-reqs --no-dev

FROM docker.io/library/node:22 AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources resources
COPY public public
COPY --from=dependencies /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build && test -s public/build/manifest.json

FROM php-base AS app
COPY --from=dependencies /var/www/html/ ./
COPY artisan ./
COPY bootstrap bootstrap
COPY config config
COPY routes routes
COPY resources resources
COPY --from=assets /build/public public
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/fonts \
        storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data bootstrap/cache storage
USER www-data
RUN php artisan package:discover --ansi
CMD ["php-fpm"]

FROM docker.io/library/nginx:1.28-alpine AS web
ENV NGINX_ENTRYPOINT_LOCAL_RESOLVERS=1
COPY docker/nginx/default.conf /etc/nginx/templates/default.conf.template
COPY --from=assets /build/public /var/www/html/public
