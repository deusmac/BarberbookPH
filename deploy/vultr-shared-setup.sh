#!/usr/bin/env bash
# BarberBook PH on a server that ALREADY runs Caddy (and other apps such as n8n/Athena in Docker).
# Does not touch Docker, nginx or MySQL. Adds PHP-FPM, the app (SQLite) and one Caddy site block.
#   GITHUB_TOKEN=<read-only token> OWNER_EMAIL=you@example.com bash vultr-shared-setup.sh
# Optional: DOMAIN (default barberbook.<ip-with-dashes>.sslip.io, free, gets HTTPS from Caddy),
#           RESEND_API_KEY, MAIL_FROM, BRANCH (default main), CADDYFILE (default /etc/caddy/Caddyfile)
set -euo pipefail
: "${GITHUB_TOKEN:?set GITHUB_TOKEN (fine-grained, read-only, repo deusmac/BarberbookPH)}"
: "${OWNER_EMAIL:?set OWNER_EMAIL}"
RESEND_API_KEY="${RESEND_API_KEY:-}"; MAIL_FROM="${MAIL_FROM:-onboarding@resend.dev}"
BRANCH="${BRANCH:-main}"; CADDYFILE="${CADDYFILE:-/etc/caddy/Caddyfile}"
APP=/var/www/barberbook
IP="$(curl -4fsS https://ifconfig.me || hostname -I | awk '{print $1}')"
DOMAIN="${DOMAIN:-barberbook.${IP//./-}.sslip.io}"
OWNERPASS="$(openssl rand -base64 12 | tr -d '/+=')"
[ -f "$CADDYFILE" ] || { echo "Caddyfile not found at $CADDYFILE (set CADDYFILE=)"; exit 1; }
CADDYUSER="$(ps -o user= -p "$(pgrep -x caddy | head -1)" | tr -d ' ')"; : "${CADDYUSER:=caddy}"
grep -q "$DOMAIN" "$CADDYFILE" && ALREADY=1 || ALREADY=0

export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y git unzip curl sqlite3 composer \
  php8.3-fpm php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl

# Small PHP-FPM pool: starts workers only on demand, at most 3, so RAM stays low. Socket belongs to Caddy's user.
cat > /etc/php/8.3/fpm/pool.d/zz-barberbook.conf <<POOL
[www]
pm = ondemand
pm.max_children = 3
pm.process_idle_timeout = 20s
pm.max_requests = 300
listen.owner = ${CADDYUSER}
listen.group = ${CADDYUSER}
listen.mode = 0660
POOL
systemctl restart php8.3-fpm

if [ -d "$APP/.git" ]; then git -C "$APP" pull --ff-only
else git clone --branch "$BRANCH" "https://x-access-token:${GITHUB_TOKEN}@github.com/deusmac/BarberbookPH.git" "$APP"
fi
git -C "$APP" remote set-url origin https://github.com/deusmac/BarberbookPH.git   # no token left on disk
cd "$APP/web"
COMPOSER_MEMORY_LIMIT=-1 nice composer install --no-dev --optimize-autoloader --no-interaction

if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --force
  sed -i \
    -e "s|^APP_ENV=.*|APP_ENV=production|" -e "s|^APP_DEBUG=.*|APP_DEBUG=false|" \
    -e "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" \
    -e "s|^OWNER_EMAIL=.*|OWNER_EMAIL=${OWNER_EMAIL}|" -e "s|^OWNER_PASSWORD=.*|OWNER_PASSWORD=${OWNERPASS}|" \
    -e "s|^MAIL_FROM_ADDRESS=.*|MAIL_FROM_ADDRESS=\"${MAIL_FROM}\"|" .env
  echo "SESSION_SECURE_COOKIE=true" >> .env
  if [ -n "$RESEND_API_KEY" ]; then
    sed -i -e "s|^MAIL_MAILER=.*|MAIL_MAILER=smtp|" -e "s|^MAIL_SCHEME=.*|MAIL_SCHEME=smtps|" \
      -e "s|^MAIL_HOST=.*|MAIL_HOST=smtp.resend.com|" -e "s|^MAIL_PORT=.*|MAIL_PORT=465|" \
      -e "s|^MAIL_USERNAME=.*|MAIL_USERNAME=resend|" -e "s|^MAIL_PASSWORD=.*|MAIL_PASSWORD=${RESEND_API_KEY}|" .env
  fi
  FIRST=1
fi
chmod 640 .env
[ -f database/database.sqlite ] || touch database/database.sqlite
chown -R www-data:www-data database storage bootstrap/cache; chgrp www-data .env

runuser -u www-data -- php artisan migrate --force
[ "${FIRST:-}" = 1 ] && runuser -u www-data -- php artisan db:seed --force
php artisan storage:link || true   # as root: www-data cannot write into public/
runuser -u www-data -- sh -c 'php artisan config:cache && php artisan route:cache && php artisan view:cache'

# Add one Caddy site block. Validate first; restore the old file if the new one is invalid. Reload is graceful.
if [ "$ALREADY" = 0 ]; then
  cp "$CADDYFILE" "${CADDYFILE}.bak-barberbook"
  cat >> "$CADDYFILE" <<CADDY

${DOMAIN} {
    root * ${APP}/web/public
    encode gzip
    php_fastcgi unix//run/php/php8.3-fpm.sock
    file_server
}
CADDY
  if caddy validate --config "$CADDYFILE" --adapter caddyfile >/dev/null 2>&1; then
    systemctl reload caddy
  else
    cp "${CADDYFILE}.bak-barberbook" "$CADDYFILE"
    echo "New Caddy block was invalid; original Caddyfile restored. Add the block by hand."; exit 1
  fi
fi

install -d -m 700 /var/backups/barberbook
echo "* * * * * www-data cd ${APP}/web && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/barberbook
echo "17 3 * * * root umask 077; sqlite3 ${APP}/web/database/database.sqlite \".backup '/var/backups/barberbook/db-\$(date +\\%F).sqlite'\" && find /var/backups/barberbook -name 'db-*.sqlite' -mtime +14 -delete" >> /etc/cron.d/barberbook

echo; echo "Done. Site: https://${DOMAIN}"
[ "${FIRST:-}" = 1 ] && echo "Owner login: ${OWNER_EMAIL} / ${OWNERPASS}   (change it after first login)"
