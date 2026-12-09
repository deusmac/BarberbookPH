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

## December 9, 2026 cloud checks

- At `81c79e5`, `php artisan test` from `web/` passed 70 tests and 707 assertions using SQLite and local mail capture. Guest booking passed at 390 × 844 with sample data. The owner queue’s List control was blocked by the mobile navigation; retest the List and Open controls at 390 px after correcting the layout.
- The authorized Namecheap A record for `barberbookph.com` and CNAME for `www` were saved. The domain cutover is complete. The existing Caddy site serves `https://barberbookph.com` and `https://www.barberbookph.com`; the legacy URL still responds. Caddy was backed up, validated, and reloaded. BarberBook’s application URL now points to the apex hostname; the existing SMTP greeting hostname was explicitly preserved. Verified the homepage and booking page over HTTPS, and the rendered booking page no longer references the legacy host. No real booking or mail was sent during verification. The steps below are retained as a recovery runbook.

### Add `barberbookph.com` to the existing shared Caddy deployment

Use an existing authorized server login with permission to edit and reload Caddy. This is a hostname change for the running BarberBook site. See the [project deployment guide](https://github.com/deusmac/BarberbookPH/blob/main/docs/DEPLOY.md).

1. **Verify DNS and baseline HTTPS.** The Namecheap records have been saved. Confirm public DNS returns `45.32.115.106` for `barberbookph.com` and that `www.barberbookph.com` resolves through its CNAME to the same address. Check for conflicting IPv6 records. Confirm the [legacy BarberBook URL](https://barberbook.45-32-115-106.sslip.io/) responds over HTTPS and record the existing co-hosted services’ usual health-check results.

2. **Back up and edit the BarberBook site block.** Confirm the active Caddy config path and locate the file defining the existing BarberBook site. Check that the new hostnames are available. Back up the file you will edit to a root-only directory outside any Caddy import glob. Keep the existing site directives and add the apex as a second address on the same block.

   ```caddyfile
   barberbook.45-32-115-106.sslip.io, barberbookph.com {
       # Keep the existing BarberBook directives here.
   }
   ```

   If `www` resolves correctly and has no existing route, add a separate temporary redirect that preserves the path and query string.

   ```caddyfile
   www.barberbookph.com {
       redir https://barberbookph.com{uri} 307
   }
   ```

3. **Validate, reload, and verify.** Use the active config path if it differs from `/etc/caddy/Caddyfile`.

   ```sh
   sudo caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile &&
     sudo systemctl reload caddy
   ```

   After certificate issuance, verify the apex home page and `/book` over HTTPS. Check that `www` redirects to the same path and query on the apex, that the legacy URL still serves BarberBook, and that the shared services’ health checks match the baseline.

4. **Check whether Laravel needs `APP_URL` updated.** Inspect the destination hosts on a rendered booking form and internal links. BarberBook uses its configured `APP_URL` for production URL generation. If the deployed app sends visitors back to the legacy hostname and the apex must be primary, verify apex HTTPS first. Back up BarberBook’s `.env` in a root-only location, change only `APP_URL` to `https://barberbookph.com`, and rebuild the application’s config cache as its normal runtime user. If SMTP derives its EHLO hostname from `APP_URL`, coordinate that dependency before editing. Recheck generated URLs and legacy access using read-only requests.

5. **Roll back if verification fails.** If Caddy validation fails, restore the edited file before reloading. If routing regresses after reload, restore the Caddy backup, validate the restored configuration, reload, and recheck the legacy URL and shared services. If the `APP_URL` change causes a regression, restore the `.env` backup and rebuild the same config cache.
