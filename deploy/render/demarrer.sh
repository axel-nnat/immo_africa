#!/usr/bin/env bash
# Démarre la démo. Variables à saisir dans Render : DB_URL, APP_SECRET,
# AWS_ACCESS_KEY_ID et AWS_SECRET_ACCESS_KEY. Tout le reste est déduit ici.
set -euo pipefail
stop() { echo "ERREUR DE CONFIGURATION : $*" >&2; exit 1; }

for v in DB_URL APP_SECRET AWS_ACCESS_KEY_ID AWS_SECRET_ACCESS_KEY; do
  [ -n "${!v:-}" ] || stop "la variable $v manque dans Render (onglet Environment)."
done
[[ "$DB_URL" != *"[YOUR-PASSWORD]"* ]] || stop "remplace [YOUR-PASSWORD] par le mot de passe de la base dans DB_URL."
[[ "$DB_URL" =~ ^postgres(ql)?://postgres\.([a-z0-9]+):.+@aws-[0-9]+-([a-z0-9-]+)\.pooler\.supabase\.com:5432/ ]] \
  || [ -n "${SUPABASE_REF:-}" ] || stop "DB_URL doit être l'adresse « Session pooler » de Supabase (port 5432)."
ref="${SUPABASE_REF:-${BASH_REMATCH[2]:-}}"
if [ -n "${ADMIN_PASSWORD:-}" ] && [ "${#ADMIN_PASSWORD}" -lt 12 ]; then
  stop "ADMIN_PASSWORD doit contenir au moins 12 caractères."
fi
cle() { printf '%s' "$1:$APP_SECRET" | openssl dgst -sha256 -binary | base64; }

export PORT="${PORT:-10000}"
# Adresse publique : celle du relais Cloudflare quand il existe (PUBLIC_SITE_URL),
# car des opérateurs bloquent les adresses de Render.
export APP_URL="${PUBLIC_SITE_URL:-${RENDER_EXTERNAL_URL:-http://localhost:$PORT}}"
APP_URL="${APP_URL%/}"
# « staging » : relecture manuelle des CNI, mais réservations simulées autorisées.
export APP_NAME=ImmoAfrica APP_ENV=staging APP_DEBUG=false APP_TIMEZONE=Africa/Douala
export APP_LOCALE=fr APP_FALLBACK_LOCALE=fr CORS_ALLOWED_ORIGINS="$APP_URL${RENDER_EXTERNAL_URL:+,$RENDER_EXTERNAL_URL}"
APP_KEY="base64:$(cle app)"; BOOKING_QR_KEY="$(cle qr)"; MEILISEARCH_KEY="$(cle recherche)"
export APP_KEY BOOKING_QR_KEY MEILISEARCH_KEY
export LOG_CHANNEL=stderr LOG_LEVEL=info
# Schéma séparé : l'API publique de Supabase n'expose que « public ».
export DB_CONNECTION=pgsql DB_SCHEMA=immoafrica DB_SSLMODE="${DB_SSLMODE:-require}"
export CACHE_STORE=file OTP_CACHE_STORE=file SESSION_DRIVER=file QUEUE_CONNECTION=database
export BROADCAST_CONNECTION=null FILESYSTEM_DISK=local
export SCOUT_DRIVER=meilisearch SCOUT_QUEUE=false SCOUT_PREFIX=immoafrica_ MEILISEARCH_HOST=http://127.0.0.1:7700
export MEDIA_STORAGE_DRIVER=s3 AWS_BUCKET=photos AWS_USE_PATH_STYLE_ENDPOINT=true
export AWS_DEFAULT_REGION="${AWS_DEFAULT_REGION:-${BASH_REMATCH[3]:-}}"
export AWS_ENDPOINT="${AWS_ENDPOINT:-https://$ref.storage.supabase.co/storage/v1/s3}"
export AWS_URL="${AWS_URL:-https://$ref.supabase.co/storage/v1/object/public/photos}"
# Les sommes de contrôle récentes d'AWS ne sont pas acceptées partout.
export AWS_REQUEST_CHECKSUM_CALCULATION=when_required AWS_RESPONSE_CHECKSUM_VALIDATION=when_required
export FAQ_BOT_USER_ID=1

echo "Démarrage de la recherche, du site et de l'API…"
(cd /srv/recherche && MEILI_MASTER_KEY="$MEILISEARCH_KEY" exec meilisearch --env production --no-analytics \
  --log-level WARN --http-addr 127.0.0.1:7700 --max-indexing-memory 64Mb --max-indexing-threads 1) &

# Rien à remplacer si le conteneur redémarre : ce n'est pas une erreur.
{ grep -rlF https://adresse-du-site.invalid /srv/web/.next || true; } | xargs -r sed -i "s|https://adresse-du-site.invalid|$APP_URL|g"
# Bouton « Écrire sur WhatsApp » : CONTACT_WHATSAPP, sinon le numéro de l'administrateur.
contact_whatsapp="${CONTACT_WHATSAPP:-${ADMIN_PHONE:-}}"
if [[ "$contact_whatsapp" =~ ^\+?[0-9]{9,15}$ ]]; then
  { grep -rlF whatsapp-a-configurer /srv/web/.next || true; } | xargs -r sed -i "s|whatsapp-a-configurer|$contact_whatsapp|g"
else
  echo "Aucun numéro WhatsApp valide (CONTACT_WHATSAPP ou ADMIN_PHONE) : le bouton WhatsApp sera masqué." >&2
fi
(cd /srv/web && API_BASE_URL=http://127.0.0.1:8081 NODE_ENV=production NEXT_TELEMETRY_DISABLED=1 \
  exec node --max-old-space-size=160 node_modules/next/dist/bin/next start -H 127.0.0.1 -p 3000) &

cd /srv/api
curl -s --retry 120 --retry-delay 1 --retry-connrefused -o /dev/null http://127.0.0.1:7700/health
php /srv/preparer.php
php-fpm8.3 -y /srv/php-fpm.conf &

# Photos et notifications.
(while true; do php artisan queue:work --sleep=5 --tries=3 --timeout=80 --memory=160 --max-time=3600; done) &
# Tâches planifiées, lancées toutes les cinq minutes quand le site est éveillé.
(while sleep "$((300 - $(date +%s) % 300))"; do php artisan schedule:run --quiet || true; done) &

# Caddy ouvre le port en dernier : Render fait patienter le visiteur jusque-là.
curl -s --retry 120 --retry-delay 1 --retry-connrefused -o /dev/null http://127.0.0.1:3000/manifest.webmanifest
echo "ImmoAfrica est prêt : $APP_URL"
caddy run --config /srv/Caddyfile --adapter caddyfile &

# Si un service s'arrête, le conteneur aussi, et Render le relance.
wait -n
echo "Un service s'est arrêté, redémarrage." >&2
exit 1
