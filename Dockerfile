FROM php:8.4-fpm-alpine

RUN apk add --no-cache git unzip icu-dev libzip-dev linux-headers $PHPIZE_DEPS \
    && docker-php-ext-install intl pdo_mysql pcntl posix zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install --no-interaction --prefer-dist \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/testing storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache
CMD ["php-fpm"]
