# Launch checklist

The paid launch (S17-08, P4-14). Written on 29 December 2026.

- **Owners.** Every item has an owner and a check. **Founder** is you. **Dev** is whoever deploys; that may also be you. An item is done only when its check passes.
- **Step-by-step instructions** are in `runbook.md`.
- **Open questions** (Q1, Q2, …) are in `../open-questions.md`. Board tasks are S17-F1 and S17-F2.

**Launch blockers:** items 1–24. Items 25–30 belong to launch week.

## A. Decisions that block everything else

| # | Item | Owner | Check | Done |
|---|---|---|---|---|
| 1 | Hosting: cPanel (Q1, decided). Ask the host the questions in `cpanel.md` §1 first | Founder | `php artisan app:check-server` on the server has no FAIL | ☐ |
| 2 | Domain for public websites, such as `tawasol.site` (Q3), and the app domain | Founder | Both are registered and on Cloudflare | ☐ |
| 3 | Payments (Q4): manual for now, decided. A gateway waits until a company is registered | Founder | The real InstaPay, bank and wallet details are ready for item 14 | ☐ |
| 4 | Prices (Q11): 50% launch discount on the list prices in `config/billing.php`, decided. Set its last day in `BILLING_LAUNCH_DISCOUNT_UNTIL` (Q17) | Founder decides, Dev sets | `/pricing` and `/billing/plans` show the real prices in both currencies. A test checkout charges the same amount. | ☐ |
| 5 | Founder offer (Q15, decided; the bigger of it and the launch discount applies): `BILLING_FOUNDER_PLAN`, `BILLING_FOUNDER_DISCOUNT_PERCENT`, `BILLING_FOUNDER_DISCOUNT_MONTHS`, `BILLING_FOUNDER_FIRST_PERIOD_DAYS`. The defaults: Pro, 30% off for 12 months, 30 free days. | Founder | `php artisan billing:migrate-beta` (dry run) prints the offer you decided | ☐ |

## B. Infrastructure

| # | Item | Owner | Check | Done |
|---|---|---|---|---|
| 6 | **DNS.** The app domain to the server. A **wildcard** `*.{SITES_DOMAIN}` record to the same server. CAA allows the certificate issuer. No leftover records pointing at old services (subdomain takeover). | Dev | `dig +short app-domain` and `dig +short anything.{SITES_DOMAIN}` give the server or Cloudflare. `https://does-not-exist.{SITES_DOMAIN}/` shows Tawasol's "site not found" page. | ☐ |
| 7 | **TLS.** Certificates for the app domain and the wildcard (DNS-01 challenge). Cloudflare SSL mode "Full (strict)". TLS 1.2 and 1.3 only. | Dev | An SSL Labs test of the app domain gives grade A. A website's certificate is valid. | ☐ |
| 8 | **Server settings** from `runbook.md` §2: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `SITES_DOMAIN`, `LOG_LEVEL=warning`, OPcache, `expose_php=Off`, `server_tokens off`, nginx rules for dot files | Dev | `curl -sI https://app-domain/login` shows `Strict-Transport-Security` and `Content-Security-Policy`, and no `X-Powered-By` or `Server` version. `https://app-domain/.env` gives 403 or 404. A wrong URL shows the Arabic or English 404 page with no stack trace. | ☐ |
| 9 | **Proxies and cookies:** `TRUSTED_PROXIES` (Cloudflare's ranges), `SESSION_SECURE_COOKIE=true`, `SESSION_COOKIE=__Host-tawasol-session`, `SESSION_DOMAIN` empty | Dev | After signing in, the browser shows the cookie `__Host-tawasol-session` as Secure, HttpOnly, SameSite=Lax. From one phone, fail to sign in 20 times with made-up emails until it answers 429, then sign in from a phone on another network: it works. If `TRUSTED_PROXIES` were wrong, both would share one address and the second phone would be refused too. | ☐ |
| 10 | **Scheduler** (cron every minute), which also works the queue on cPanel (`QUEUE_WORK_FROM_SCHEDULER=true`) | Dev | `/health` reports `queue: ok`. `php artisan schedule:list` shows `queue:work` and the daily tasks. A password reset email arrives, which proves the worker runs. | ☐ |
| 11 | **Mail:** provider (Q2), `MAIL_*`, `MAIL_FROM_ADDRESS` on the app domain, SPF, DKIM and DMARC (`p=quarantine`) | Founder sets up the account, Dev sets the env | mail-tester.com scores 9/10 or better. A password reset in Arabic and one in English arrive in a Gmail inbox, not spam. | ☐ |
| 12 | **Telegram:** `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET`, then `php artisan telegram:set-webhook` | Founder creates the bot, Dev sets it up | Link a test account in Settings, then Notifications. "Send a test" arrives. A form on a test site alerts in Telegram. | ☐ |
| 13 | **Turnstile:** `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, with the sites domain (and its subdomains) allowed in the Cloudflare widget | Founder creates it, Dev sets it | A contact form on a live site sends. Posting it with `curl` and no Turnstile answer is refused. | ☐ |
| 14 | **Gateway:** `BILLING_GATEWAY` (not `fake`, not `manual` unless that is the choice), its keys, and the webhook URL `https://app-domain/billing/webhooks/{gateway}` registered with the gateway. If the hosted checkout receives a form post, add its origin to `SECURITY_CSP_FORM_ACTION`. Manual payment details: `BILLING_BANK_TRANSFER_*`, `BILLING_INSTAPAY_*`, `BILLING_WALLET_*`. | Dev | A real payment of the smallest plan goes through end to end and the subscription starts. The webhook shows as delivered in the gateway's dashboard. Refund it. | ☐ |
| 15 | **Backups:** `BACKUP_DISK` off-site, such as a bucket in another region with its own credentials. `BACKUP_PASSWORD` set and stored in the password manager. | Dev sets it up, Founder keeps the password | `php artisan backup:run` puts an archive in the bucket, and `php artisan backup:restore --dry-run` passes every check | ☐ |
| 16 | **Restore drill on MySQL** (`runbook.md` §4). It has only been done on SQLite. | Dev | A new row in the drill table in `runbook.md`, with matching counts | ☐ |
| 17 | **Monitors:** `HEALTH_TOKEN` set. Uptime checks on `/up`, on `/health` with the bearer token, on a demo website, and on certificate expiry. Alerts go to the founder's phone. | Dev sets them up, Founder receives | Set `HEALTH_DISK_MIN_FREE_MB` very high for a minute. `/health` answers 503 and the alert arrives. Put it back. | ☐ |
| 18 | **Load test on the production server** (`runbook.md` §9), before the announcement | Dev | Numbers recorded in `runbook.md` §9: about 50 page views a second with p90 under 1 s at concurrency 10 is plenty for launch | ☐ |
| 19 | `composer audit` and `npm audit` | Dev | No high or critical advisories | ☐ |

## C. Legal and content

| # | Item | Owner | Check | Done |
|---|---|---|---|---|
| 20 | **Lawyer review (S17-F1)** of the four drafts, in Arabic and English: terms, privacy, acceptable use, data processing (`resources/content/legal/`). Every `[[…]]` placeholder answered. The struck-through list price beside the launch price is confirmed. The cookie decision (no banner, strictly necessary cookies only) confirmed. | Founder | The lawyer signs off in writing. No highlighted placeholders are left on `/legal/*`. | ☐ |
| 21 | Legal settings: `LEGAL_COMPANY_NAME_AR/EN`, `LEGAL_COMPANY_ADDRESS_AR/EN`, `LEGAL_CONTACT_EMAIL`, `LEGAL_GOVERNING_LAW_AR/EN`, `LEGAL_COURTS_AR/EN`, `LEGAL_SUBPROCESSOR_*`, `LEGAL_VERSION` (such as `2027-02`), `LEGAL_EFFECTIVE_DATE`, then `LEGAL_REVIEWED=true` | Dev, with the founder's values | The "draft, pending legal review" note is gone from `/legal/*`. The company name and contact show in both languages. New sign-ups store the new version (`users.terms_version`). | ☐ |
| 22 | Help center read through once by the founder, in Arabic first. The articles on appointments, the CRM and spam describe Sprints 13 and 14, so check them after those merge. | Founder | No wrong screen names or steps | ☐ |

## D. Opening up

| # | Item | Owner | Check | Done |
|---|---|---|---|---|
| 23 | **Beta migration:** set `BETA_PRO_UNTIL` to the last beta day and tell beta users the date. Then run `php artisan billing:migrate-beta` (a dry run), read the table, and run `php artisan billing:migrate-beta --force`. | Founder sets the date and approves the table, Dev runs it | Every beta workspace is in the table. After `--force`, each owner has the email in their language. `/billing` shows the founder price. `/admin/billing` and the audit log show `subscription.founder_started` or `subscription.founder_discount`. Running it again changes nothing. | ☐ |
| 24 | **Sign-up:** `BETA_MODE=open` (Q10). Staff accounts in `/admin` have two-step verification. Test accounts and demo data removed, except one demo site for the monitor. | Founder decides, Dev sets | A new email can sign up without a code. The terms checkbox is required. | ☐ |
| 25 | **Announcement (S17-F2):** posts, and an email to the waitlist | Founder | Published. Links go to `/` and `/pricing`, with `?lang=en` for English readers. | ☐ |

## E. Launch week

| # | Item | Owner | Check | Done |
|---|---|---|---|---|
| 26 | **On-call (S17-F2):** who answers alerts and support for the first 7 days, their hours, and a backup person. Both have access to the server, Cloudflare, the gateway, the mail provider and `/admin`, and have read `runbook.md`. | Founder | Names and hours written here: ________ | ☐ |
| 27 | If a page misbehaves because of the CSP: set `SECURITY_CSP_REPORT_ONLY=true`, collect the console errors, fix, then set it back | Dev | `SECURITY_CSP_REPORT_ONLY` is back to `false` by the end of the week | ☐ |
| 28 | Daily: logs, `queue:failed`, stuck payments in `/admin/billing`, abuse reports, waitlist | On-call | A short note in the launch channel each day | ☐ |
| 29 | Rate limits against real traffic: count the 429s in the logs or Cloudflare. Change `RATE_LIMIT_PUBLIC_PAGES` and the `SITES_FORM_*` limits if real users hit them. | Dev | `rate-limits.md` updated if anything changed | ☐ |
| 30 | After a week: turn on `SECURITY_HSTS_SUBDOMAINS=true` if every subdomain serves HTTPS. Plan the follow-ups: argon2id, the Alpine CSP build, Redis when the triggers in `runbook.md` §8 are reached. | Dev | Tickets exist | ☐ |

## Notes

- **Changing the terms later.** Raise `LEGAL_VERSION`. Users who signed up under an older version keep that version in `users.terms_version`. Once `LEGAL_REVIEWED=true`, they are asked to agree to the new one on their next dashboard visit. A material change may also need an email to users: ask the lawyer.
- **The order of items 23 and 24 matters.** Workspaces created after `BETA_MODE=open` are not beta workspaces and don't get the founder offer.
