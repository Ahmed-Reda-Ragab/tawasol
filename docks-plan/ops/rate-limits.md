# Rate limits

Review for Sprint 17 (S17-06, P4-13). This covers every named limiter (`RateLimiter::for`), every `throttle:` route middleware and every endpoint that has neither, on 29 December 2026 (branch `s17-launch`).

Limits are counted in the cache store (`CACHE_STORE`). A request over a limit gets `429 Too Many Requests` and a `Retry-After` header:

- dashboard and marketing pages show `resources/views/errors/429.blade.php`;
- public website endpoints answer through `PublicSitePage::refuse()`, which returns a localized message, or the status page when JavaScript is off.

> **Per-IP limits need the real client IP.** Behind Cloudflare or a load balancer, set `TRUSTED_PROXIES` (`config/trustedproxy.php`). Without it, every visitor has the proxy's IP and shares one bucket. See `launch-checklist.md`.

## Limiters

| Limiter | Defined in | Limit | Counted per | Used by |
|---|---|---|---|---|
| Fortify login lock | Fortify `LoginRateLimiter` (`config/fortify.php`) | 5 wrong passwords a minute | email + IP | `POST /login` |
| `login-ip` | `app/Providers/FortifyServiceProvider.php` | 20 / minute | IP | `POST /login` |
| `two-factor` | same | 5 / minute | pending login id (session) | `POST /two-factor-challenge` |
| `register` | same | 5 / minute | IP | `POST /register` |
| `password-reset` | same | 5 / minute | IP | `POST /forgot-password`, `POST /reset-password` |
| `account-security` **(new)** | same, `config/security.php` `rate_limits.account_security` | 10 / minute | user | `PUT /user/password`, `PUT /user/profile-information`, `POST`/`DELETE /user/two-factor-authentication`, `POST /user/confirmed-two-factor-authentication`, `POST /user/two-factor-recovery-codes` |
| `throttle:6,1` (inline) | Fortify and `routes/web.php` | 6 / minute | user, else IP | `POST /email/verification-notification`, `POST /user/confirm-password`, `POST /leads/{lead}/contact-erasure`, `POST /settings/workspace/deletion` |
| `public-pages` **(new)** | `app/Providers/AppServiceProvider.php`, `config/security.php` `rate_limits.public_pages` | 120 / minute | IP | `GET /`, `/pricing`, `/help`, `/help/{article}`, `/legal/{document}`, `GET /report/{site}`, `GET /waitlist`, `POST /locale` |
| `abuse-reports` | `app/Modules/Platform/Providers/PlatformServiceProvider.php` | 5 / hour | IP | `POST /report/{site}` |
| `waitlist` | same | 5 / minute | IP | `POST /waitlist` |
| `feedback` | same, `config/beta.php` | 10 / hour | user | `POST /feedback` |
| `billing-checkout` | `app/Modules/Billing/Providers/BillingServiceProvider.php` | 10 / minute | user | `POST /billing/checkout` |
| `billing-webhooks` | same, `config/billing.php` | 120 / minute | gateway + IP | `POST /billing/webhooks/{gateway}` |
| `telegram-webhook` | `app/Modules/Notifications/Providers/NotificationsServiceProvider.php` | 300 / minute | IP | `POST /telegram/webhook` |
| `telegram-link` | same | 10 / minute | user | `POST /settings/notifications/telegram` |
| `telegram-test` | same | 5 / minute | user | `POST /settings/notifications/telegram/{channel}/test` |
| `website-media` | `app/Modules/Sites/Providers/SitesServiceProvider.php` | 30 / minute | user | `POST /websites/{website}/media` |
| `workspace-exports` | `app/Modules/Workspace/Providers/WorkspaceServiceProvider.php` | 3 / hour | workspace | `POST /settings/data/export` |
| `site-forms` | `SitesServiceProvider`, `config/sites.php` `forms.limits` | 6 / minute and 30 / hour per visitor; 200 / hour per website | visitor (hash of the IP); website | `POST /forms` on a website's host |
| `site-clicks` | same, `config/sites.php` `clicks` | 20 / minute per visitor; 1,000 / hour per website | visitor; website | `POST /clicks` on a website's host |
| `site-downloads` | same | 20 / minute | visitor | `GET /cv/{locale}` on a website's host |

## Endpoints with no limit, and why

| Endpoint | Why it has no limiter |
|---|---|
| Public website pages: `GET /{locale?}`, `/privacy/{locale?}`, `/sitemap.xml`, `/robots.txt` and the fallback on `{site}.{sites.domain}` | The rendered page is kept in the cache (`PublicSitePage`) and sent with `Cache-Control: public, max-age=60` and an ETag (`robots.txt` and the sitemap with 300 seconds). A view therefore costs a cache read and one cookieless visit row (`SiteVisits`). A per-IP limit would also block real visitors who share one address behind carrier-grade NAT, which is common on Egyptian mobile networks. Flooding is for the edge to stop (Cloudflare rate limiting or "Under Attack" mode), see `runbook.md`. |
| `GET /up` | Laravel's liveness check, for the load balancer. It does no work. |
| `GET /health` | It needs a token, and returns 404 without one being configured. It is deliberately outside the web group and has no limiter, because a limiter uses the cache, and the cache is one of the things it checks. Its checks are cheap. |
| Signed-in dashboard pages and writes (`websites/*`, `profile/*`, `services/*`, `leads/*`, `onboarding/*`, `billing/*` except checkout) | They need a signed-in, verified owner, act only inside that owner's workspace, and plan limits cap what can be created. The editor saves a draft about every 1.5 seconds while the owner types (`resources/js/editor/autosave.js`) and refreshes its preview, so a tight limit would break it. Accepted. Revisit if abuse shows up. |
| Admin area (`/admin/*`) | Staff only, with two-step verification and a recent password confirmation (`EnsureAdminAccess`). |
| `GET /login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/two-factor-challenge` | Forms only. The `POST` that each one sends is limited. |
| `GET /storage/{path}`, `PUT /storage/{path}` | Laravel's local-disk routes. They only answer a valid temporary signed URL. |
| `GET /ui-kit` | Answers 404 outside `local` and `testing`. |

## What changed in S17

- **`account-security`, new.** It covers changing the password, the email and two-step verification. Before this, a stolen session could guess the current password on `PUT /user/password` without any limit.
- **`public-pages`, new.** Before this, the marketing pages, the help center (including its search), the legal pages, the language switch and the abuse-report form had no limit. The home page also records badge referrals, which are database writes.
- Both limits can be changed in the environment: `RATE_LIMIT_PUBLIC_PAGES` and `RATE_LIMIT_ACCOUNT_SECURITY`.
- Tests are in `tests/Feature/Auth/RateLimitTest.php`.

## Load test (S17-07)

The script is `docks-plan/ops/load-test.php`. The numbers are in `runbook.md`.

The script showed the `site-forms` limit working. With the default limits, 20 form posts from one IP gave 6 × `200` and 14 × `429`.
