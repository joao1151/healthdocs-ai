# HealthDocs AI API: production image (used by Render and docker compose)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative

FROM php:8.3-cli-bookworm
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libzip-dev unzip \
 && docker-php-ext-install pdo_pgsql zip pcntl \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www
COPY --from=vendor /app /var/www
RUN chmod +x docker/start.sh \
 && mkdir -p storage/app/private/documents storage/framework/cache storage/framework/views storage/logs \
 && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=array \
    CACHE_STORE=file \
    QUEUE_CONNECTION=database \
    PHP_CLI_SERVER_WORKERS=4 \
    PORT=8080

USER www-data
EXPOSE 8080
CMD ["docker/start.sh"]
