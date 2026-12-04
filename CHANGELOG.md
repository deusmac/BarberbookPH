# Changelog

## 2026-12-05
- Deployed to JC's Vultr box (Caddy + PHP-FPM + SQLite) at barberbook.45-32-115-106.sslip.io via `deploy/vultr-shared-setup.sh`; Athena and n8n untouched.
- Website redesign: landing page (hero, how it works, popular styles, owners), top navigation and footer, responsive grids, phone tabs kept. `public/css/site.css`.
- Default theme Brutal; theme now a site-wide setting (owner settings + new admin role and `/admin/settings`); theme switch removed from public pages. `user:make-admin` command. 61 tests.
- Style gallery supports real photos (`public/img/styles/<art>.jpg`). Added JC's 12 ChatGPT-made portraits (resized 640x800, ~37 KB each, matched to styles by eye because ChatGPT shuffled the order).
- Added `deploy/update.sh`.
- Open: owner pages at 390px, real shop data, Resend key, merge to `main`.

## 2026-12-04
- Fresh-clone fix: added `web/tests/Unit/.gitkeep` (PHPUnit aborted without the directory). Suite verified green.
- Added password reset (`/forgot-password`, throttled, same answer for unknown emails), email verification (sent at registration, required only to confirm a booking, banner + resend), throttles on booking start/confirm/reschedule/cancel/slots. 6 new tests (54 total).
- Email provider switched from Gmail to Resend (SMTP, `.env` only). Docs updated.
- Security review fixes: production pins the URL root to `APP_URL` (no Host-header poisoning of emailed links); password reset deletes the user's database sessions; `auth.session` middleware on authenticated routes. 55 tests.
- Added `deploy/vultr-setup.sh` (one-shot Ubuntu 24.04 server setup) and a Vultr section in `docs/DEPLOY.md`. Script syntax-checked only, not run on a real server.
- Added `deploy/vultr-shared-setup.sh` for JC's existing Vultr box (Caddy on 80/443, n8n and Athena in Docker, 1 GB RAM): PHP-FPM + SQLite + one Caddy block, no nginx/MySQL. Not yet run on the server.
- Open: Resend API key + test send, MySQL run, deploy (host to be confirmed by JC), owner pages at 390px, real shop data, Chapter 3.

## 2026-10-09 (session 1, continued)
- Real system built in `web/` (Laravel 12): schema, models, AvailabilityService, BookingService, email notifications, auth + roles, customer area, owner area, DemoSeeder, 48 passing tests, browser E2E on SQLite.
- Security review finding fixed: SMS log driver leaked numbers and bodies; then SMS and Semaphore removed entirely on JC's instruction (email only).
- Themes: added Clay (2026-10-08), then Claude beige + orange (default) after JC rejected blue/yellow. Three themes selectable in demo and real app.
- Docs: `docs/PRODUCTION_PLAN.md`, `docs/AGENT_CONTRACT.md`, `docs/DEPLOY.md`, this changelog, `CLAUDE.md`.
- Open: deploy, real Gmail send, MySQL run, owner pages at 390px, Chapter 3.

## 2026-10-07 to 2026-10-08
- Imported the thesis handoff into `deusmac/BarberbookPH` (JC created the repo; the integration cannot).
- Built the single-file demo from the spec with two Haiku agents (customer + owner screens) plus the shell, router, tour and split-screen sync; Playwright-verified; published as a private artifact.
- Added Clay theme and a theme switch to the demo; wrote spec section 3.7.

## 2026-12-05 (guest booking and admin panel)
- Done: guest-first booking wizard (shop, details, style, barber, time, review), private booking links with cancel/reschedule/.ics, find-my-booking lookup, guest email/mobile stored on bookings (migration `2026_12_05_000001`), reminders and notifications use the booking's contact email, styles tab removed, guest-aware header and phone tabs, admin dashboard + bookings + customers + CSV export, named throttles.
- Files: `routes/booking.php`, `Customer/WizardController.php`, `Customer/GuestBookingController.php`, `Admin/DashboardController.php`, `Support/Ics.php`, `Services/BookingService.php`, `Services/NotificationService.php`, views under `customer/book`, `guest`, `admin`, `tests/Feature/GuestAndAdminTest.php`.
- Tests: 70 passing. Browser check (Playwright) of the guest flow and admin pages at 1280 and 390 px.
- Open: deploy with `bash /var/www/barberbook/deploy/update.sh` (runs the new migration); real shop data; Resend key; owner pages at 390px; owner CSV could include contact columns.
