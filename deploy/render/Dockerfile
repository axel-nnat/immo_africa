# Démo gratuite sur Render : site, API et recherche dans un seul conteneur de 512 Mo.
# Contexte de construction : la racine du dépôt.
FROM node:22-bookworm-slim AS web
WORKDIR /app
ENV NEXT_TELEMETRY_DISABLED=1
COPY web/package.json web/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY web/ ./
# L'adresse publique n'est connue qu'au démarrage : demarrer.sh remplace ce repère.
ENV NEXT_PUBLIC_API_BASE_URL=https://adresse-du-site.invalid
# Numéro WhatsApp de l'équipe, remplacé lui aussi au démarrage (CONTACT_WHATSAPP ou ADMIN_PHONE).
ENV NEXT_PUBLIC_CONTACT_WHATSAPP=whatsapp-a-configurer
RUN npm run build && npm prune --omit=dev --no-audit --no-fund && rm -rf .next/cache

FROM composer:2 AS composer
FROM caddy:2-alpine AS caddy
FROM getmeili/meilisearch:v1.60.2 AS meilisearch

FROM ubuntu:24.04
RUN apt-get update \
 && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
      ca-certificates curl unzip tzdata \
      php8.3-fpm php8.3-cli php8.3-pgsql php8.3-gd php8.3-mbstring php8.3-xml \
      php8.3-curl php8.3-zip php8.3-intl php8.3-bcmath \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=caddy /usr/bin/caddy /usr/local/bin/caddy
# Meilisearch est lié à musl (Alpine) : il lui faut son propre chargeur et sa libgcc.
COPY --from=meilisearch /bin/meilisearch /usr/local/bin/meilisearch
COPY --from=meilisearch /lib/ld-musl-*.so.1 /lib/
COPY --from=meilisearch /usr/lib/libgcc_s.so.1 /usr/local/lib/musl/
RUN mkdir -p /etc && for a in x86_64 aarch64; do echo /usr/local/lib/musl > /etc/ld-musl-$a.path; done
COPY --from=web /usr/local/bin/node /usr/local/bin/node

WORKDIR /srv/api
COPY api/composer.json api/composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress
COPY api/ ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-interaction \
 && chown -R www-data:www-data storage bootstrap/cache

COPY --from=web --chown=www-data:www-data /app /srv/web
COPY deploy/render/php.ini /etc/php/8.3/fpm/conf.d/99-immoafrica.ini
COPY deploy/render/php.ini /etc/php/8.3/cli/conf.d/99-immoafrica.ini
COPY deploy/render/php-fpm.conf deploy/render/Caddyfile deploy/render/demarrer.sh deploy/render/preparer.php /srv/
RUN mkdir -p /srv/recherche && chown www-data:www-data /srv/recherche
USER www-data
ENV HOME=/tmp
CMD ["bash", "/srv/demarrer.sh"]
