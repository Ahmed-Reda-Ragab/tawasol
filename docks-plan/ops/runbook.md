# Runbook

How to run Tawasol in production: deploys, monitoring, backups and restores, maintenance, incidents and capacity. Written for S17-07 on 29 December 2026.

The founder chose cPanel shared hosting (Q1): `cpanel.md` replaces §2 and the queue worker there. This runbook assumes one Linux server with nginx, PHP-FPM 8.3, MySQL 8 and a domain behind Cloudflare. Where a managed platform (Laravel Cloud, Forge) does a step for you, that is noted.

## 1. The moving parts

| Part | What it runs | Notes |
|---|---|---|
| Web | nginx + PHP-FPM serving `public/index.php` | App host: `APP_URL`. Every website: `{APP_URL}/{site}`; or `*.{SITES_DOMAIN}`, through a wildcard DNS record and certificate, with `SITES_ADDRESS=subdomain` (ADR-004). |
| Database | MySQL 8 (`utf8mb4`) | Sessions, cache, queue and rate-limit counters all live here at launch (section 8). |
| Queue worker | `php artisan queue:work --queue=default,media` | Mail, Telegram, analytics roll-ups, image conversions (`media`), exports. One process is enough at launch. |
| Scheduler | cron: `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1` | Tasks below |
| Files | `storage/app/private` (`local` disk: CVs, exports), `storage/app/public` (`public` disk: images) | Both are backed up |

Scheduled tasks (`php artisan schedule:list`, times in UTC):

| When | Command | What it does |
|---|---|---|
| hourly | `media:regenerate-missing` | Queues image conversions that are missing, on the `media` queue |
| 00:00 | `workspaces:prune-exports` | Deletes data export zips whose download links have expired |
| 02:00 | `billing:advance` | Renewals, grace periods, reminders and downgrades |
| 02:30 | `backup:run` | Daily backup (section 4) |
| 03:00 | `workspaces:purge` | Deletes workspaces whose deletion waiting period is over (their paid payments stay in `payment_records`, without personal data) |
| 03:30 | `abuse-reports:anonymize` | Clears the reporter's data from reports closed more than 6 months ago |

## 2. Deploying

First install, and every release:

```bash
git fetch && git checkout <release-tag>
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan optimize            # config, routes, views and events cached
php artisan queue:restart       # workers pick up the new code after their current job
sudo systemctl reload php8.3-fpm  # clears OPcache
```

Then check:

- `/up` answers 200;
- `/health` answers `"status":"ok"` (section 3);
- sign in, open the editor and publish a test site.

If a step fails, run `php artisan down` (section 6), fix it or check out the previous tag, run the same steps again, then run `php artisan up`. Migrations are written to be additive. A release that drops a column says so in its notes.

### Server settings

| Setting | Value | Why |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | No stack traces for visitors. Also turns on the breached-password check (ASVS 14.3.2, 2.1.7). |
| `LOG_LEVEL` | `warning` | |
| OPcache | `opcache.enable=1`, `opcache.validate_timestamps=0`, `opcache.memory_consumption=256` | Ten times the throughput (section 9). Reload PHP-FPM on deploy. |
| `expose_php` | `Off` in `php.ini` | No PHP version in headers (ASVS 14.3.3). The app also removes `X-Powered-By`. |
| nginx | `server_tokens off;` | Same, for nginx |
| nginx | deny dot files: `location ~ /\.(?!well-known) { deny all; }` | `.env` and `.git` are never served (ASVS 12.5.1) |
| nginx | only `index.php` runs PHP: `location ~ \.php$ { try_files $uri =404; ... }` with `index.php` the only PHP file in `public/` | |
| nginx | `client_max_body_size 12m;` | Above the largest upload (images and CVs) |
| `TRUSTED_PROXIES` | Cloudflare's IP ranges, or the load balancer's address | Without it, every visitor has the proxy's IP. Per-IP rate limits then hit everyone at once, and the app doesn't see HTTPS, so it sends no HSTS and makes wrong URLs. |
| `SESSION_SECURE_COOKIE` | `true` | ASVS 3.4.1 |
| `SESSION_COOKIE` | `__Host-tawasol-session` | ASVS 3.4.4. Set it once, before launch: changing it signs everyone out. |
| `SESSION_DOMAIN` | empty | The session cookie must never reach website subdomains |

### Queue worker (supervisor)

```ini
[program:tawasol-worker]
command=php /path/artisan queue:work --queue=default,media --sleep=3 --tries=3 --max-time=3600
numprocs=1
autostart=true
autorestart=true
stopwaitsecs=120
user=www-data
```

`--max-time` restarts the worker every hour, so memory leaks can't build up. Failed jobs go to `failed_jobs`:

- `php artisan queue:failed` lists them;
- `php artisan queue:retry all` runs them again after a fix.

## 3. Monitoring

| Check | URL | Expect | Alert when |
|---|---|---|---|
| Liveness | `GET /up` | 200 | 2 failures in a row, checked every minute |
| Health | `GET /health` with `Authorization: Bearer $HEALTH_TOKEN` | 200, `"status":"ok"` | Any 503, or no answer, 2 in a row, checked every 5 minutes |
| A live website | `GET {APP_URL}/<demo-site>` | 200 | 2 failures in a row |
| Certificates | the app host and the wildcard | valid more than 14 days | Fewer than 14 days left |

`/health` answers 404 until `HEALTH_TOKEN` is set, and 403 to a wrong token. It checks:

| Check | Fails when | Setting |
|---|---|---|
| `database` | `select 1` fails | |
| `cache` | a write, read and delete fails | |
| `queue` | the oldest waiting job on `default` or `media` is older than 10 minutes, which means the worker is down or stuck | `HEALTH_QUEUES`, `HEALTH_QUEUE_MAX_AGE` (seconds) |
| `failed_jobs` | a job ran out of tries in the last hour. See `php artisan queue:failed`; `queue:retry <id>` runs it again | `HEALTH_FAILED_JOBS_MAX` (default 0) |
| `disk` | less than 1 GB free on the storage disk | `HEALTH_DISK_PATH`, `HEALTH_DISK_MIN_FREE_MB` |

When a job fails for good, Tawasol also emails `SUPPORT_EMAIL`, at most once an hour for each kind of job.

For monitors that can't send headers, `?token=` also works. Use a different token from anything else, and rotate it if the URL leaks.

Logs are in `storage/logs/laravel.log`, or wherever `LOG_CHANNEL` sends them. Read them after each deploy and once a day in launch week.

## 4. Backups

`backup:run` runs every day at 02:30 UTC (`BACKUP_DAILY_AT`) and writes one zip archive. The archive holds:

- `database.sqlite` or `database.sql`;
- the files of the `local` and `public` disks (`BACKUP_FILE_DISKS`), except data exports, which are temporary;
- `manifest.json`, with the SHA-256 of the dump and the file count of each disk.

| Setting | Default | Production |
|---|---|---|
| `BACKUP_DISK` | `local` | An off-site disk, such as an S3-compatible bucket in another region with its own credentials. A backup on the same server is lost with the server. |
| `BACKUP_PASSWORD` | empty | Set it. The archive is then AES-256 encrypted. Keep the password in the password manager, not only on the server. |
| `BACKUP_KEEP_DAYS` | 30 | Archives older than this are deleted after each run. The newest archive is never deleted. |
| `BACKUP_MYSQLDUMP`, `BACKUP_MYSQL` | `mysqldump`, `mysql` | Full paths if they are not on `PATH` |

Commands:

```bash
php artisan backup:run                 # now, with files
php artisan backup:run --no-files      # database only, before a risky migration
php artisan backup:restore --dry-run   # checks the newest archive and changes nothing
php artisan backup:restore tawasol-backup-2026-12-29-170400.zip --dry-run
php artisan backup:restore <archive> --force   # restores, without asking
```

A dry run checks the manifest, the password, the checksum and the dump:

- SQLite: `integrity_check` and the row counts.
- MySQL: the dump's header and its "Dump completed" footer.

It also checks the number of files of each disk. A restore does the same checks first and refuses a damaged archive. It then:

- replaces the database. SQLite: the database file is swapped. MySQL: the dump is piped into `mysql`.
- writes the files back. Files that are not in the archive are left alone.

### Restore drill

Do it once before launch, then on the first Monday of each month, on a copy and never on production:

1. Make a scratch copy of the app with its own `.env`: its own database, `BACKUP_DISK` pointing at the production backups (read-only credentials), and the same `BACKUP_PASSWORD`.
2. Note the counts. `php artisan backup:restore --dry-run` shows the users, workspaces, websites, leads and subscriptions in the archive.
3. Run `php artisan backup:restore --force`, and time it.
4. Check:
   - the row counts match the dry run;
   - you can sign in as a test owner;
   - a website renders with its images;
   - a CV downloads.
5. Write the date, archive, duration and result in the table below. If anything failed, it is a launch blocker, or an incident after launch.

| Date | Where | Archive | Size | Backup took | Restore took | Result |
|---|---|---|---|---|---|---|
| 2026-12-29 | Dev machine (Windows, SQLite) | `tawasol-backup-2026-12-29-170400.zip` | 7.6 MB (0.3 MB with `--no-files`) | 1.6 s | 1.95 s | All counts identical, and the SHA-1 of the users table identical before and after |

Details of the 29 December drill:

- **Data.** 41 users, 41 workspaces, 1,040 websites, 1,000 leads, 3 plans, 56 migrations. 40 private files (5.7 MB) and 40 public files (1.5 MB).
- **Disaster.** The database file and some files were deleted.
- **Dry run.** Every check passed.
- **Restore.** The database and 40 + 40 files came back.
- **Still to do.** The drill has not been run on MySQL. Do the first MySQL drill on the production server before launch (`launch-checklist.md`).

## 5. Restoring production for real

1. `php artisan down --retry=60` (section 6).
2. Stop the queue worker, so no job writes during the restore: `supervisorctl stop tawasol-worker`.
3. `php artisan backup:restore --dry-run` and pick the archive. The newest is the default, so pass a name for an older one.
4. `php artisan backup:restore <archive> --force`.
5. `php artisan migrate --force`, in case the archive is older than the code.
6. `php artisan optimize:clear && php artisan optimize`.
7. `supervisorctl start tawasol-worker`, then `php artisan up`.
8. Write down what was lost: everything between the archive's time and the failure. Tell the affected owners.

## 6. Maintenance mode

```bash
php artisan down --retry=60 --secret="<random-string>"
php artisan up
```

- Visitors see the 503 page (`resources/views/errors/503.blade.php`) in their browser's language, with a retry button.
- `/up` keeps answering, so the load balancer doesn't drop the server.
- Open `https://app/<random-string>` once to get a cookie and use the app during maintenance.
- Don't pass `--render`. A pre-rendered page would have only one language.
- Public websites go down too, because they are served by the same app.

## 7. Incidents

| Symptom | First steps |
|---|---|
| `/health` reports `queue` failing | `supervisorctl status`. Restart the worker. Look for a job that keeps failing (`queue:failed`). |
| `/health` reports `disk` failing | `du -sh storage/app/*`. Old backups on a local disk? Data exports? `php artisan workspaces:prune-exports`. |
| A website is flooded, or abusive | Cloudflare: "Under Attack" mode or a rate-limit rule for its host. Suspend the website from `/admin/websites` if it is abusive. A suspended site answers 410. |
| Owners say they can't sign in or are rate limited | Check `TRUSTED_PROXIES`. All traffic with one IP is the usual cause. |
| A payment is stuck | `/admin/billing`. Confirm by hand after checking the gateway's dashboard. |
| A leaked secret | Rotate it: `APP_KEY` with `APP_PREVIOUS_KEYS`, the gateway, Telegram (`telegram:set-webhook` again), Turnstile, `HEALTH_TOKEN`, `BACKUP_PASSWORD`. |
| A security report | Acknowledge within 2 days. Fix, then tell affected users if their data was exposed. Egypt's data protection law has notification duties, so ask the lawyer. |

## 8. Queue and cache: database now, Redis and Horizon later

**Decision: launch on the database driver for the queue, cache, sessions and rate limits. Do not add Redis or Horizon yet.**

Why:

- **One less service to run, secure and back up.** The database is already backed up, so queued jobs and sessions survive a restore.
- **Measured headroom.** The load test drained the 106 jobs it queued, mostly from the 100 form posts, with one worker in 26.4 seconds, about 4 jobs a second. Expected launch traffic is far below that.
- **Public site pages are cached once rendered.** A view costs a cache read and one visit row.

Move to Redis (with Horizon for the queue) when any of these is true:

- `/health` reports the queue older than `HEALTH_QUEUE_MAX_AGE` more than once a week, and a second worker doesn't fix it.
- More than about 2 to 3 jobs a second, sustained over an hour, or about 10,000 jobs a day.
- More than one web server. They then need a shared cache, sessions and rate-limit counters. The database works, but its `cache_locks` and `cache` tables become hot.
- The database's CPU is above 60% at peak and the slow query log points at the `cache`, `sessions` or `jobs` tables.

Moving is a configuration change:

1. Install `predis` or the `phpredis` extension. That is a dependency change, so agree it first.
2. Set `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis` and `SESSION_DRIVER=redis`.
3. Run `php artisan horizon` in place of `queue:work`.

When you switch, add Redis to `/health` and to the backups. Sessions in Redis are not worth backing up; signing in again is acceptable.

## 9. Capacity: load test

Script: `docks-plan/ops/load-test.php`. It is plain PHP with `curl_multi`. It hits one website's page, and with `--forms=N` it fills and posts its contact form the way the page's JavaScript does. Run it only against your own server:

```bash
php docks-plan/ops/load-test.php --host=<site>.<sites-domain> --port=443 --https --requests=500 --concurrency=10
php docks-plan/ops/load-test.php --host=<site>.<sites-domain> --port=443 --https --requests=50 --concurrency=5 --forms=100
```

Results on 29 December 2026. The setup was a dev machine (Windows 11, PHP 8.3.16), PHP's built-in server with **one worker process**, SQLite, the database cache and queue, `APP_DEBUG=false`, and no config cache. The website had seven sections in Arabic and English.

| Run | Throughput | Latency p50 / p90 / p99 | Statuses |
|---|---|---|---|
| `GET /`, 100 requests, 1 at a time, OPcache on | 20.7 req/s | 42 / 67 / 116 ms | 200 × 100 |
| `GET /`, 500 requests, 10 at a time, OPcache on | 21.1 req/s | 368 / 584 / 1,263 ms | 200 × 500 |
| `GET /en`, 200 requests, 25 at a time, OPcache on | 21.3 req/s | 1,029 / 1,462 / 1,663 ms | 200 × 200 |
| `POST /forms`, 100 posts, 10 at a time, form limits raised | 4.8 req/s (about 200 ms of work each) | 2,013 / 2,227 / 2,642 ms | 200 × 100 |
| `GET /`, 200 requests, 10 at a time, **OPcache off** | 2.3 req/s | 3,978 / 5,172 / 5,913 ms | 200 × 200 |
| `POST /forms`, 20 posts from one IP, default limits | | | 200 × 6, 429 × 14: the per-visitor limit works |

Queue: the 106 jobs those runs queued were drained by one `queue:work --stop-when-empty` in 26.4 s, with 0 failed.

How to read it:

- **Latency.** One worker serves one request at a time. At 10 or 25 at once, the extra latency is queueing in front of that one worker, not slower pages. A page takes about 45 ms of work, and a form post about 200 ms (validation, the lead, the notifications queued, the analytics).
- **Estimate for production.** PHP-FPM with 8 workers on 2 to 4 vCPUs and MySQL gives roughly 100 to 150 page views a second, and 20 to 40 form posts a second. That is far more than launch traffic. **This is an estimate. Re-run the script on the production server before launch** and write the numbers here (`launch-checklist.md`).
- **OPcache is not optional.** Without it, throughput was 10 times lower.
- **More headroom if needed.** Let Cloudflare cache public pages for their 60-second `max-age` with a cache rule on `*.{SITES_DOMAIN}`. Page views then mostly stop reaching PHP. The cost: site visit counts would only include requests that reach the server.

## 10. Routine

| How often | What |
|---|---|
| Every release | `composer audit` and `npm audit`, then the deploy checks (section 2) |
| Daily, in launch week | Logs, `queue:failed`, `/admin/billing` for stuck payments, abuse reports |
| Weekly | Backups exist off-site and the newest passes `backup:restore --dry-run` |
| Monthly | Restore drill (section 4). Check `TRUSTED_PROXIES` against Cloudflare's published ranges. |
| Each quarter | Rotate `HEALTH_TOKEN`. Review `rate-limits.md` against real 429 counts. |
