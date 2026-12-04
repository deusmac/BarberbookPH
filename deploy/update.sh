#!/usr/bin/env bash
# Update BarberBook PH on the server after new code is pushed. Run as root:  bash /var/www/barberbook/deploy/update.sh
# One-time setup so git can read the private repo without a personal token (a read-only deploy key):
#   ssh-keygen -t ed25519 -N "" -f /root/.ssh/barberbook_deploy && cat /root/.ssh/barberbook_deploy.pub
#   -> GitHub repo Settings > Deploy keys > Add (leave "Allow write access" OFF)
#   git -C /var/www/barberbook remote set-url origin git@github.com:deusmac/BarberbookPH.git
set -euo pipefail
APP=/var/www/barberbook
export GIT_SSH_COMMAND='ssh -i /root/.ssh/barberbook_deploy -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new'
git -C "$APP" pull --ff-only
cd "$APP/web"
COMPOSER_MEMORY_LIMIT=-1 nice composer install --no-dev --optimize-autoloader --no-interaction
runuser -u www-data -- php artisan migrate --force
runuser -u www-data -- sh -c 'php artisan config:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache'
systemctl reload php8.3-fpm
echo "Updated to $(git -C "$APP" rev-parse --short HEAD)"
