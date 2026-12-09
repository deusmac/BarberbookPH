# BarberBook PH Engineering Handoff

**Starting ref:** `origin/main` at `81c79e5e5c80ad7839241312e6926db0d28f9f30`, verified on 2026-12-09.

## Feature snapshot

`web/` is the Laravel 12 application. Guests can book with a mobile number and optional email, then use a private booking link to reschedule, cancel, or download a calendar entry. Signed-in customers manage appointments under My bookings. Owners manage queues, walk-ins, barbers, services, and reports. Admins can view bookings and customers and export bookings. The site-wide theme defaults to Brutal.

The baseline commit adds guest mobile normalization, rate limits booking lookup by reference, and caps email sends from guest bookings. `barberbook-demo.html` is the standalone prototype. Rebuild it from `demo-src/` with `sh demo-src/build.sh`.

## Run and test locally

Use PHP 8.3, Composer, and PDO SQLite. Follow the local setup in [docs/DEPLOY.md](DEPLOY.md) to install dependencies, generate an app key, seed a local SQLite database, and start the app. The example environment logs mail locally. Run `php artisan test` from `web/` using the repository’s in-memory SQLite and array mail configuration.

The prototype rebuilt byte-for-byte and its inline JavaScript passed `node --check`. The [changelog](../CHANGELOG.md) records 70 passing Laravel tests and browser checks of the guest and admin flows at 1280 px and 390 px before the baseline commit. This handoff did not rerun the browser checks or Laravel suite. PHP and Composer were unavailable in the cloud shell.

## Codex and Claude workflow

1. Start each new task from a clean checkout. Run `git switch main` and `git pull --ff-only origin main`, then create one branch for the task and record its starting commit. To continue an open task, fetch its existing branch and read the pull request.
2. Record the changes, exact test commands and results, unverified checks, and remaining work in this handoff. Commit the update in the same branch as the task.
3. Submit the branch as a pull request against `main`. Merge after review and any required checks pass. The next agent pulls the updated `main` before starting a new task.

## Next checks

Run the Laravel suite on the verified ref. With seeded sample data, check the owner pages at 390 px and review keyboard focus and contrast across all three themes. Verify MySQL compatibility against a disposable local database.
