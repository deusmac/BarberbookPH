# Running and deploying BarberBook PH

## Local (SQLite, no setup)
```
cd web
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
php artisan serve
```
Open http://localhost:8000. The owner account comes from `OWNER_EMAIL` / `OWNER_PASSWORD` in `.env` (change them first). Optional demo data: `php artisan db:seed --class=DemoSeeder` (demo customer `juan@example.com` / `password`; local use only).
Tests: `php artisan test`.

## Vultr (Ubuntu 24.04), one script
Create a Vultr Cloud Compute server (Ubuntu 24.04, 1 GB RAM is enough, Singapore region is closest). Optionally point a domain's A record at its IP first. SSH in as root and run `deploy/vultr-setup.sh` (variables are listed at the top of the file). It installs nginx, PHP 8.3, MySQL, runs migrations and seeders, sets up cron, nightly DB backups (root-only, kept 14 days, in /var/backups/barberbook) and HTTPS (when `DOMAIN` is set), and prints the owner login. Re-run it to update (it pulls and migrates, keeps `.env`).

### Server that already runs Caddy, n8n or Athena (JC's Vultr box)
Use `deploy/vultr-shared-setup.sh` instead. It adds PHP-FPM (3 workers max), the app on SQLite (MySQL would not fit in 1 GB beside the Docker apps) and one Caddy site block (validated, old Caddyfile saved as `Caddyfile.bak-barberbook`). Default address is `https://barberbook.<ip-with-dashes>.sslip.io`, free, HTTPS from Caddy. It does not touch Docker, n8n or Athena. SQLite is fine for one shop; move to MySQL when the box gets more RAM.

## Production checklist
1. **Server**: PHP 8.3+, MySQL 8 (or MariaDB 10.6+), a web server pointing at `web/public`. Shared hosting with PHP 8.3 works.
2. **Environment** (`web/.env`): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, `APP_TIMEZONE=Asia/Manila`.
3. **MySQL**: set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, then `php artisan migrate --force` and `php artisan db:seed --force` once.
4. **Email (Resend over SMTP)**: create a Resend account and an API key, then set `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.resend.com`, `MAIL_PORT=465`, `MAIL_USERNAME=resend`, `MAIL_PASSWORD=<Resend API key>`, `MAIL_FROM_ADDRESS=<address on a domain verified in Resend>`. Until a domain is verified, Resend only delivers to the account owner's own email, using `onboarding@resend.dev` as the sender. No code change is needed. Never commit the API key.
5. **Reminders**: add one cron line so the scheduler runs every minute (it sends the 1 hour reminder emails):
   `* * * * * cd /path/to/web && php artisan schedule:run >> /dev/null 2>&1`
6. **Files**: `php artisan storage:link`; make `storage/` and `bootstrap/cache/` writable by the web user.
7. **Optimize**: `composer install --no-dev --optimize-autoloader`, then `php artisan config:cache route:cache view:cache`.
8. **HTTPS** is required (sessions and passwords). Set `SESSION_SECURE_COOKIE=true`.
9. **Backups**: schedule a nightly database dump and keep `storage/app/public/references` backed up.
10. **Change the seeded owner password** after first login and never commit `.env`.

## Data privacy (RA 10173)
Customers consent at sign up. Details are used only for their bookings and notifications. Do not export or share customer data outside the shop. Add the school or shop's privacy contact to the footer before going live.

## Known limits (by design, from the thesis scope)
No online payment (pay at the shop), no AI or AR hairstyle preview, no native mobile app (the site is mobile-first and works in any phone browser).
