FROM php:8.5-cli-alpine
RUN apk add --no-cache icu-dev icu-data-full libzip-dev git unzip linux-headers \
    && docker-php-ext-install -j2 pdo_mysql intl zip
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
COPY composer.json composer.lock symfony.lock ./
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer install --no-interaction --no-scripts --prefer-dist
COPY docker/php-upload.ini /usr/local/etc/php/conf.d/medialink-upload.ini
COPY . .
EXPOSE 8000
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "docker/router.php"]