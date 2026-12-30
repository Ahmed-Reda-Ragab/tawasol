# Installing Tawasol on cPanel shared hosting

Written on 30 December 2026, after the founder chose to host on cPanel and deploy it themselves (Q1). `runbook.md` still applies for monitoring, backups and incidents; this page replaces its §2 (deploying) and its queue worker.

**Not tried on a real cPanel server yet.** The first install, the build and the update script were rehearsed on the development machine (Windows, MySQL 8.4). Do the first install as staging, not in front of customers.

## 1. Ask the host before you pay

Shared plans differ, and a "no" to any of the first six means the plan will not run Tawasol.

| # | Question | Why |
|---|---|---|
| 1 | PHP 8.3 or newer, for the website and for the command line? | Required |
| 2 | Is `proc_open` allowed? | The scheduler and the backups start other commands with it |
| 3 | A cron job every minute? | Emails, Telegram alerts and images wait for it. Some plans allow only every 5 or 15 minutes |
| 4 | Terminal or SSH access? | The install and the updates run commands |
| 5 | Can I choose the document root of the domain? | It must be `tawasol/public` |
| 6 | MySQL 8? | Tawasol is tested on MySQL 8 only. Many cPanel servers run MariaDB, which has not been tested |
| 7 | Free SSL (AutoSSL) for the domain? | The whole site runs on HTTPS |
| 8 | `memory_limit` 256M and uploads of 12 MB? | Large photos |

Shared hosting also has limits on processes and CPU that a busy day can reach. When that happens, or if the answers above are poor, a small VPS runs the same code (`runbook.md` §2).

Only for later, when websites get their own subdomains (§6): a wildcard subdomain and a wildcard certificate.

## 2. Build the release on your machine

cPanel servers usually have no Node.js, so the release is built at home and uploaded as one zip:

```bash
bash docks-plan/ops/build-release.sh
```

The zip goes to `tawasol-releases` in your home folder. It holds the last commit only, with no `.env`.

## 3. First install

One domain is enough, such as `app-domain.com`. Customers' websites open at `app-domain.com/{name}`.

1. **Upload** the zip to your home folder (not `public_html`) and unpack it into `~/tawasol`. Only `~/tawasol/public` may be reachable from the web: if the whole project sits in `public_html`, its settings and code can leak.
2. **Domains.** In cPanel → Domains, add the domain and give it the document root `tawasol/public`.
3. **Database.** In cPanel → MySQL Databases, create a database and a user with all privileges on it.
4. **PHP.** In MultiPHP Manager choose PHP 8.3 for the domains. In MultiPHP INI Editor set `memory_limit` 256M, `upload_max_filesize` 12M and `post_max_size` 13M. Turn on the extensions step 7 reports as missing.
5. **Settings.** Copy `.env.example` to `.env` and set at least:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://app-domain.com
   SITES_ADDRESS=path
   LOG_LEVEL=warning
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD="..."
   QUEUE_CONNECTION=database
   QUEUE_WORK_FROM_SCHEDULER=true
   SESSION_SECURE_COOKIE=true
   SESSION_COOKIE=__Host-tawasol-session
   MAIL_MAILER=smtp
   SUPPORT_EMAIL=...
   HEALTH_TOKEN=...
   BACKUP_PASSWORD=...
   ```

   The rest (Telegram, Turnstile, payment details, legal) is in `launch-checklist.md`.
6. **Install**, in cPanel → Terminal. Check `php -v` first: if it is not 8.3, use the full path, often `/opt/cpanel/ea-php83/root/usr/bin/php`, here and in the cron line.

   ```bash
   cd ~/tawasol
   php artisan key:generate --force     # once only: changing it later makes encrypted data unreadable
   php artisan migrate --force
   php artisan billing:sync-plans
   ln -sfn ../storage/app/public public/storage   # storage:link fails where the host turns off symlink() and exec()
   php artisan optimize
   ```

   Keep a copy of `.env` in your password manager. Without its `APP_KEY`, a backup's encrypted fields cannot be read.
7. **Check** the server. Fix every FAIL and read every WARN:

   ```bash
   php artisan app:check-server
   ```

8. **Cron.** In cPanel → Cron Jobs add one job for every minute (`* * * * *`). It runs the scheduled tasks and, with `QUEUE_WORK_FROM_SCHEDULER=true`, the queue:

   ```
   cd ~/tawasol && php artisan schedule:run >> /dev/null 2>&1
   ```

   An email can wait up to a minute before it goes out.
9. **SSL.** Run AutoSSL for the domain in cPanel → SSL/TLS Status, then turn on "Force HTTPS Redirect" in cPanel → Domains. Behind Cloudflare, set `TRUSTED_PROXIES` to its address ranges, or all visitors share one address and hit the rate limits together.
10. **Your admin account.** Sign up on the site (with `BETA_MODE=open` for that minute), then `php artisan staff:grant you@example.com`, and turn on two-step verification.

Test it: publish a site, open it at `/{name}` from a phone, send its form, and see the lead and the email arrive.

After any change to `.env`, run `php artisan optimize` again, or it is not read.

## 4. Every update

Upload the new zip and `cpanel-deploy.sh` to your home folder, then:

```bash
bash cpanel-deploy.sh tawasol-abc1234.zip
```

It backs up the database, shows the maintenance page, replaces the app, keeps `.env` and `storage/`, updates the database and opens the site again. The previous release stays in `~/tawasol-old` until the next update.

### If an update fails

The site stays in maintenance mode, so nothing is written meanwhile.

1. Look at which folder holds `storage/`: it must end up in `~/tawasol`. If it is still in `~/tawasol-old`, move it: `mv ~/tawasol-old/storage ~/tawasol/storage`.
2. If the cause is small (a missing extension, a setting), fix it, then run in `~/tawasol`: `ln -sfn ../storage/app/public public/storage`, `php artisan migrate --force`, `php artisan billing:sync-plans`, `php artisan optimize`, `php artisan up`.
3. To go back to the previous release:

   ```bash
   cd ~
   mv tawasol/storage tawasol-old/storage
   mv tawasol tawasol-failed
   mv tawasol-old tawasol
   cd tawasol && ln -sfn ../storage/app/public public/storage && php artisan optimize && php artisan up
   ```

   Migrations only add, so the previous release works with the newer database. Delete `tawasol-failed` once the site is fine.

### Updating with Git instead

`public/build` is committed, so a server that has the repository can also update without Node.js:

```bash
cd ~/tawasol
php artisan backup:run --no-files
php artisan down --retry=60
git pull --ff-only
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan billing:sync-plans
php artisan optimize
php artisan queue:restart
php artisan up
```

Whoever changes a view, CSS or JavaScript runs `npm run build` and commits `public/build` with it.

## 5. Backups

`backup:run` writes to the same server, in `storage/app/private/backups`. **A backup on the same server is lost with the server.** Until an off-site disk is set up, download the newest archive at least once a week, and turn on the host's own backups if the plan has them.

The backup and the restore need `mysqldump` and `mysql`. If they are not found, set their full paths in `BACKUP_MYSQLDUMP` and `BACKUP_MYSQL`.

## 6. Later: websites on their own subdomains

When there is a separate domain for the websites, such as `sites-domain.com` (ADR-004):

1. In cPanel → Domains add `sites-domain.com` and `*.sites-domain.com`, both with the document root `tawasol/public`.
2. The domain needs a wildcard certificate. Two ways:
   - The host's AutoSSL covers `*.sites-domain.com`. It usually can only when the domain uses the host's nameservers.
   - Or put the domain on Cloudflare (free plan): proxy the `@` and `*` records, create an Origin Certificate for both names, install it in cPanel → SSL/TLS, choose the mode "Full (strict)", and set `TRUSTED_PROXIES` to Cloudflare's address ranges.
3. In `.env` set `SITES_ADDRESS=subdomain` and `SITES_DOMAIN=sites-domain.com`, then run `php artisan optimize` and `php artisan app:check-server`.

The old `/{name}` links stop working then, so add redirects first if customers already share them.
