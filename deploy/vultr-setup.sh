#!/usr/bin/env bash
# BarberBook PH: one-shot setup for a fresh Ubuntu 24.04 Vultr server. Run as root.
#   GITHUB_TOKEN=<read-only token> DOMAIN=book.example.com RESEND_API_KEY=re_xxx \
#   MAIL_FROM=hello@example.com OWNER_EMAIL=you@example.com bash vultr-setup.sh
# DOMAIN is optional (without it the site runs on http://<server-ip>, no HTTPS).
# RESEND_API_KEY is optional (without it emails are written to the log).
set -euo pipefail
: "${GITHUB_TOKEN:?set GITHUB_TOKEN (fine-grained, read-only, repo deusmac/BarberbookPH)}"
: "${OWNER_EMAIL:?set OWNER_EMAIL}"
DOMAIN="${DOMAIN:-}"; RESEND_API_KEY="${RESEND_API_KEY:-}"; MAIL_FROM="${MAIL_FROM:-onboarding@resend.dev}"
BRANCH="${BRANCH:-main}"
APP=/var/www/barberbook
IP="$(curl -4fsS https://ifconfig.me || hostname -I | awk '{print $1}')"
URL="http://${IP}"; [ -n "$DOMAIN" ] && URL="https://${DOMAIN}"
DBPASS="$(openssl rand -hex 16)"; OWNERPASS="$(openssl rand -base64 12 | tr -d '/+=')"

# 1 GB servers: add swap so MySQL is not killed when memory runs short.
if ! swapon --show | grep -q .; then
  fallocate -l 1G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y nginx mysql-server git unzip curl composer \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl
[ -n "$DOMAIN" ] && apt-get install -y certbot python3-certbot-nginx

mysql -e "CREATE DATABASE IF NOT EXISTS barberbook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'barberbook'@'localhost' IDENTIFIED BY '${DBPASS}';
ALTER USER 'barberbook'@'localhost' IDENTIFIED BY '${DBPASS}';
GRANT ALL ON barberbook.* TO 'barberbook'@'localhost';"

if [ -d "$APP/.git" ]; then git -C "$APP" pull --ff-only
else git clone --branch "$BRANCH" "https://x-access-token:${GITHUB_TOKEN}@github.com/deusmac/BarberbookPH.git" "$APP"
fi
git -C "$APP" remote set-url origin https://github.com/deusmac/BarberbookPH.git   # do not keep the token on disk
cd "$APP/web"
composer install --no-dev --optimize-autoloader --no-interaction

if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --force
  sed -i \
    -e "s|^APP_ENV=.*|APP_ENV=production|" -e "s|^APP_DEBUG=.*|APP_DEBUG=false|" \
    -e "s|^APP_URL=.*|APP_URL=${URL}|" \
    -e "s|^DB_CONNECTION=.*|DB_CONNECTION=mysql|" \
    -e "s|^# DB_HOST=.*|DB_HOST=127.0.0.1|" -e "s|^# DB_PORT=.*|DB_PORT=3306|" \
    -e "s|^# DB_DATABASE=.*|DB_DATABASE=barberbook|" -e "s|^# DB_USERNAME=.*|DB_USERNAME=barberbook|" \
    -e "s|^# DB_PASSWORD=.*|DB_PASSWORD=${DBPASS}|" \
    -e "s|^OWNER_EMAIL=.*|OWNER_EMAIL=${OWNER_EMAIL}|" -e "s|^OWNER_PASSWORD=.*|OWNER_PASSWORD=${OWNERPASS}|" \
    -e "s|^MAIL_FROM_ADDRESS=.*|MAIL_FROM_ADDRESS=\"${MAIL_FROM}\"|" .env
  [ -n "$DOMAIN" ] && echo "SESSION_SECURE_COOKIE=true" >> .env
  if [ -n "$RESEND_API_KEY" ]; then
    sed -i -e "s|^MAIL_MAILER=.*|MAIL_MAILER=smtp|" -e "s|^MAIL_SCHEME=.*|MAIL_SCHEME=smtps|" \
      -e "s|^MAIL_HOST=.*|MAIL_HOST=smtp.resend.com|" -e "s|^MAIL_PORT=.*|MAIL_PORT=465|" \
      -e "s|^MAIL_USERNAME=.*|MAIL_USERNAME=resend|" -e "s|^MAIL_PASSWORD=.*|MAIL_PASSWORD=${RESEND_API_KEY}|" .env
  fi
  FIRST=1
fi
chmod 640 .env

php artisan migrate --force
[ "${FIRST:-}" = 1 ] && php artisan db:seed --force
php artisan storage:link || true
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data "$APP/web/storage" "$APP/web/bootstrap/cache"; chgrp www-data .env

cat > /etc/nginx/sites-available/barberbook <<NGINX
server {
    listen 80 default_server;
    server_name ${DOMAIN:-_};
    root ${APP}/web/public;
    index index.php;
    client_max_body_size 8M;
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php\$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location ~ /\.(?!well-known) { deny all; }
}
NGINX
ln -sf /etc/nginx/sites-available/barberbook /etc/nginx/sites-enabled/barberbook
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
[ -n "$DOMAIN" ] && certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos -m "$OWNER_EMAIL" --redirect

echo "* * * * * www-data cd ${APP}/web && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/barberbook
install -d -m 700 /var/backups/barberbook
# Older script versions wrote world-readable dumps straight into /var/backups: lock them down.
find /var/backups -maxdepth 1 -name 'barberbook-*.sql.gz' -exec mv -t /var/backups/barberbook {} + 2>/dev/null || true
chmod 600 /var/backups/barberbook/* 2>/dev/null || true
echo "17 3 * * * root umask 077; mysqldump barberbook | gzip > /var/backups/barberbook/db-\$(date +\\%F).sql.gz && find /var/backups/barberbook -name 'db-*.sql.gz' -mtime +14 -delete" >> /etc/cron.d/barberbook

echo; echo "Done. Site: ${URL}"
[ "${FIRST:-}" = 1 ] && echo "Owner login: ${OWNER_EMAIL} / ${OWNERPASS}   (change it after first login)"
