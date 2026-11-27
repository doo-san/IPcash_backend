# Image de production : FrankenPHP (Caddy + PHP 8.4) sert l'application.
# Le même image tourne en deux rôles (voir docker/entrypoint.sh) :
# CONTAINER_ROLE=web (par défaut) ou CONTAINER_ROLE=scheduler.
FROM dunglas/frankenphp:1-php8.4

RUN install-php-extensions pdo_mysql pdo_pgsql intl zip gd bcmath exif opcache pcntl \
    && apt-get update \
    && apt-get install -y --no-install-recommends default-mysql-client postgresql-client \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && chmod +x docker/entrypoint.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

ENTRYPOINT ["docker/entrypoint.sh"]
