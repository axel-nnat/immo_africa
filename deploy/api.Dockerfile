FROM composer:2 AS composer

FROM ubuntu:24.04
RUN apt-get update \
 && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
      ca-certificates unzip tzdata \
      php8.3-fpm php8.3-cli php8.3-mysql php8.3-redis php8.3-gd php8.3-mbstring \
      php8.3-xml php8.3-curl php8.3-zip php8.3-intl php8.3-bcmath \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/api

COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

COPY . .
RUN mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
      storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-interaction \
 && chown -R www-data:www-data storage bootstrap/cache

RUN printf '%s\n' \
      'upload_max_filesize=52M' 'post_max_size=60M' 'memory_limit=256M' \
      'expose_php=Off' 'display_errors=Off' 'opcache.validate_timestamps=0' \
      > /etc/php/8.3/fpm/conf.d/99-immoafrica.ini \
 && cp /etc/php/8.3/fpm/conf.d/99-immoafrica.ini /etc/php/8.3/cli/conf.d/ \
 && sed -i 's/^memory_limit=.*/memory_limit=512M/' /etc/php/8.3/cli/conf.d/99-immoafrica.ini \
 && printf '%s\n' \
      '[global]' 'daemonize=no' 'error_log=/proc/self/fd/2' 'log_limit=8192' \
      '[www]' 'listen=9000' 'pm=dynamic' 'pm.max_children=20' 'pm.start_servers=4' \
      'pm.min_spare_servers=2' 'pm.max_spare_servers=6' 'pm.max_requests=500' \
      'clear_env=no' 'catch_workers_output=yes' 'decorate_workers_output=no' \
      > /etc/php/8.3/fpm/php-fpm.conf

# L'environnement n'est connu qu'au démarrage : la configuration y est mise en cache.
RUN printf '%s\n' '#!/bin/sh' 'set -e' \
      'php artisan config:cache --quiet' 'php artisan route:cache --quiet' 'php artisan view:cache --quiet' \
      'exec "$@"' > /usr/local/bin/demarrage \
 && printf '%s\n' 'set -e' \
      'php artisan migrate --force' \
      'php artisan db:seed --class=FaqBotUserSeeder --force' \
      'php artisan db:seed --class=InspectionCriteriaSeeder --force' \
      'php artisan scout:sync-index-settings' > /usr/local/bin/preparation \
 && chmod +x /usr/local/bin/demarrage

USER www-data
ENTRYPOINT ["demarrage"]
CMD ["php-fpm8.3"]
