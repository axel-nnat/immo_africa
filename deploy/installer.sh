#!/usr/bin/env bash
# Installe ImmoAfrica sur un serveur Ubuntu neuf, ARM ou x86.
# Usage : ./installer.sh monsite.duckdns.org
# Peut être relancé sans risque : les mots de passe et les données sont gardés.
set -euo pipefail
cd "$(dirname "$0")"
stop() { echo "ERREUR : $*" >&2; exit 1; }

domaine="${1:-}"
[ -n "$domaine" ] || stop "indique l'adresse du site, par exemple : ./installer.sh monsite.duckdns.org"
[[ "$domaine" =~ ^[a-z0-9.-]+$ ]] || stop "écris l'adresse en minuscules, sans https:// ni / : monsite.duckdns.org"
[ "$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)" -ge 3500 ] || stop "il faut au moins 4 Go de mémoire (12 Go conseillés)."

if [ "$domaine" != localhost ]; then
  ip_serveur="$(curl -4fsS --max-time 10 https://api.ipify.org || true)"
  ip_domaine="$(getent ahostsv4 "$domaine" | awk 'NR==1 {print $1}' || true)"
  [ -n "$ip_domaine" ] || stop "$domaine n'existe pas encore. Vérifie l'adresse créée sur DuckDNS."
  if [ -n "$ip_serveur" ] && [ "$ip_serveur" != "$ip_domaine" ]; then
    stop "$domaine mène à $ip_domaine, mais ce serveur est $ip_serveur. Corrige l'IP sur DuckDNS, attends une minute et relance."
  fi
fi

if ! sudo docker compose version >/dev/null 2>&1; then
  echo "== Installation de Docker"
  sudo apt-get update -q
  sudo DEBIAN_FRONTEND=noninteractive apt-get install -yq docker.io docker-compose-v2 docker-buildx cron
fi

if [ ! -f .env ]; then
  echo "== Création des mots de passe"
  (
    umask 077
    cat > .env <<ENV
SITE_DOMAIN=$domaine
# APP_KEY chiffre les numéros de CNI : sans elle, ils sont perdus.
APP_KEY=base64:$(openssl rand -base64 32)
BOOKING_QR_KEY=$(openssl rand -hex 32)
DB_PASSWORD=$(openssl rand -hex 24)
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 24)
REDIS_PASSWORD=$(openssl rand -hex 24)
MEILISEARCH_KEY=$(openssl rand -hex 24)
# Compte de l'assistant automatique, créé en premier dans une base neuve.
FAQ_BOT_USER_ID=1
ENV
  )
else
  sed -i "s/^SITE_DOMAIN=.*/SITE_DOMAIN=$domaine/" .env
fi

echo "== Construction et démarrage (environ 10 à 20 minutes la première fois)"
sudo docker compose up -d --build --remove-orphans

echo "== Sauvegarde automatique chaque nuit"
echo "15 2 * * * root $(pwd)/immo sauvegarder >/var/log/immoafrica-sauvegarde.log 2>&1" | sudo tee /etc/cron.d/immoafrica >/dev/null

./immo verifier
