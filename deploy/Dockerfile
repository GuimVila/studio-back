FROM php:8.4-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libsqlite3-dev unzip \
    && docker-php-ext-install -j2 mbstring pdo_sqlite pcntl sockets opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && apt-get clean
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /srv/api
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-plugins --no-scripts --no-autoloader --prefer-dist --no-progress --no-interaction
COPY . .
RUN mkdir -p /data storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache /data \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-scripts --no-plugins
USER www-data
RUN php artisan package:discover
CMD ["php-fpm"]
