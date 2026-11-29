FROM dunglas/frankenphp:1-php8.3 AS builder

RUN install-php-extensions \
        pdo_mysql \
        zip \
        pcntl \
        mbstring \
        sodium \
        redis \
        opcache

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
COPY . .

RUN composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader

FROM dunglas/frankenphp:1-php8.3 AS runtime

RUN install-php-extensions \
        pdo_mysql \
        zip \
        pcntl \
        mbstring \
        sodium \
        redis \
        opcache

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY --from=builder --chown=www-data:www-data /app .

RUN chmod -R 775 storage bootstrap/cache

RUN printf '%s\n' \
        'opcache.enable=1' \
        'opcache.enable_cli=1' \
        'opcache.validate_timestamps=0' \
        'realpath_cache_size=4096K' \
        'realpath_cache_ttl=600' \
    > /usr/local/etc/php/conf.d/php-prod.ini

USER www-data

EXPOSE 8000

CMD ["php", "artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000", "--max-requests=500"]
