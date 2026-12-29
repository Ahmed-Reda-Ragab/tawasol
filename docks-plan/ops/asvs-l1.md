# OWASP ASVS Level 1 review

This is the Sprint 17 review (S17-06, P4-13) of the code on branch `s17-launch`, done on 29 December 2026.

**Standard used.** [OWASP ASVS 4.0.3](https://github.com/OWASP/ASVS/tree/v4.0.3), Level 1. ASVS 5.0 came out in May 2025 and renumbered and reworded many requirements. 4.0.3 is still the version most checklists and scanners use. The note at the end covers what 5.0 changes for us.

**How to read it.**

- Each Level 1 requirement is listed with its 4.0.3 number, a short wording and a status.
- File paths are relative to the repository root. `Fortify` means `laravel/fortify`, configured in `app/Providers/FortifyServiceProvider.php` and `app/Actions/Fortify/`.
- V1 (architecture) has no Level 1 requirements in 4.0.3, so it is not listed.
- The review covers the dashboard and marketing app and the public websites on `{site}.{sites.domain}`.

**Statuses.**

| Status | Meaning |
|---|---|
| **Pass** | Met by the code as it is. |
| **Fixed** | Was not met and was fixed in S17, with a test. |
| **Deploy** | Met only when the server is set up as `launch-checklist.md` and `runbook.md` say. The code can't enforce it. |
| **Accepted** | Not met. Left as is on purpose, for the reason given. |
| **N/A** | The feature it is about does not exist. |

## Summary

| Status | Count |
|---|---|
| Pass | 85 |
| Fixed in S17 | 14 |
| Deploy | 10 |
| Accepted | 6 |
| N/A | 12 |
| **Total** | **127** |

### Fixed in S17

| Requirement | Change | Test |
|---|---|---|
| 2.1.2 Passwords of 64 characters allowed, over 128 refused | `Password::defaults()` max 128, was 255 (`app/Providers/AppServiceProvider.php`) | `tests/Feature/Auth/AccountSecurityTest.php` |
| 2.1.7 Breached passwords refused | `uncompromised()` through Have I Been Pwned's k-anonymity range API. On by default in production (`config/security.php`, `SECURITY_PASSWORD_BREACH_CHECK`). If the API can't be reached, the password is accepted. | `tests/Feature/Auth/RegistrationTest.php` |
| 2.1.12 Show password | Show and hide button on every password field (`resources/views/components/ui/input.blade.php`) | `AccountSecurityTest` |
| 2.2.1 Anti-automation (already met, extended) | New `account-security` limiter (password, email, two-step changes) and `public-pages` limiter | `tests/Feature/Auth/RateLimitTest.php` |
| 2.2.3, 2.5.5 Notice after a change to how the user signs in | `app/Notifications/AccountSecurityNotice.php`, sent from `UpdateUserPassword`, `ResetUserPassword`, `UpdateUserProfileInformation` (to the old address) and `app/Listeners/SendTwoFactorSecurityNotice.php`, in the user's language | `AccountSecurityTest` |
| 3.3.2 Remember-me ends after 30 days | `config/auth.php` `guards.web.remember` = 43,200 minutes (`AUTH_REMEMBER_MINUTES`). Before this it was five years. | `AccountSecurityTest` |
| 8.2.3 Browser data cleared after sign-out | `Clear-Site-Data: "cache", "storage"` on the sign-out response (`app/Http/Responses/LogoutResponse.php`) | `AccountSecurityTest` |
| 11.1.4 Anti-automation on public endpoints | `public-pages` limiter on the marketing, help, legal and pricing pages, the language switch and the abuse-report form | `RateLimitTest` |
| 14.3.3 No version headers | `X-Powered-By` removed (`app/Http/Middleware/SecurityHeaders.php`). Also set `expose_php = Off` and nginx `server_tokens off` (`runbook.md`). | `tests/Feature/Http/Middleware/SecurityHeadersTest.php` |
| 14.4.3 Content-Security-Policy | Sent on every app response (`SecurityHeaders`, `config/security.php`). Public sites keep their stricter policy. | `SecurityHeadersTest` |
| 14.4.4 `X-Content-Type-Options: nosniff` | `SecurityHeaders` | `SecurityHeadersTest` |
| 14.4.5 HSTS | Sent on HTTPS requests, one year | `SecurityHeadersTest` |
| 14.4.6 Referrer-Policy | `strict-origin-when-cross-origin` | `SecurityHeadersTest` |
| 14.4.7 Framing | `frame-ancestors 'self'` and `X-Frame-Options: SAMEORIGIN` on the app. The editor's preview is framed by the app itself. Public sites send `DENY` and `frame-ancestors 'none'`. | `SecurityHeadersTest` |

Two more things changed in S17:

- `TRUSTED_PROXIES` became configurable (`config/trustedproxy.php`). Behind a proxy, it makes HSTS, secure cookies and per-IP limits work.
- The `/health` endpoint needs a token.

### Accepted (not met)

| Requirement | Why | Follow-up |
|---|---|---|
| 2.1.1 At least 12 characters | The minimum stays 8, as sign-up says (`auth.password_hint`). Breached and common passwords are refused (2.1.7), sign-in is rate limited, and two-step verification is offered. ASVS 5.0 (V6.2.1) asks for 8. | None |
| 2.1.3 No truncation | bcrypt uses only the first 72 bytes. That is 72 Latin characters, or 36 Arabic letters. Longer passwords are accepted, but only their first 72 bytes count. | Move to argon2id: set `HASH_DRIVER=argon2id` and `HASH_VERIFY=false`, and rehash on the next sign-in. Laravel's `rehash_on_login` is on by default. Do it after launch, with a test. |
| 2.1.8 Password strength meter | Not built. The breach check catches the worst passwords. | Possible later; it needs a dictionary on the client. |
| 3.4.4 `__Host-` cookie prefix | Needs HTTPS with secure cookies, and the session domain left empty. Changing it signs everyone out, so do it once, before launch. | `launch-checklist.md`: `SESSION_COOKIE=__Host-tawasol-session`, `SESSION_SECURE_COOKIE=true` |
| 12.4.2 Antivirus scan of uploads | Owners upload only JPEG, PNG and WebP images and PDF CVs. The type is checked from the content. Images are decoded and re-encoded into conversions, and PDFs are served as downloads from a private disk. Visitors upload nothing. | ClamAV on upload if the hosting allows it (Q1) |
| 14.4.2 `Content-Disposition` on API responses | The app has no public API. Its JSON answers (`/health`, editor autosave, form results) carry `application/json` with `nosniff`. | None |

## V2 Authentication

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 2.1.1 | Passwords at least 12 characters | Accepted | Minimum 8, see above (`AppServiceProvider`, `Password::defaults`) |
| 2.1.2 | 64+ characters allowed, over 128 refused | Fixed | max 128 |
| 2.1.3 | No truncation | Accepted | bcrypt 72 bytes, see above |
| 2.1.4 | Any printable Unicode, including spaces and emoji | Pass | No character rules. Arabic passwords work. |
| 2.1.5 | Users can change their password | Pass | `settings/security`, Fortify `updatePasswords` |
| 2.1.6 | Change needs the current and new password | Pass | `app/Actions/Fortify/UpdateUserPassword.php` (`current_password`) |
| 2.1.7 | Breached passwords refused | Fixed | `uncompromised()`, production default |
| 2.1.8 | Strength meter | Accepted | See above |
| 2.1.9 | No composition rules | Pass | Length only |
| 2.1.10 | No forced rotation or password history | Pass | None exists |
| 2.1.11 | Paste and password managers work | Pass | Plain `<input type="password">` with `autocomplete="current-password"` / `"new-password"` (`resources/views/auth/*.blade.php`) |
| 2.1.12 | Show the typed password | Fixed | `ui/input` toggle |
| 2.2.1 | Anti-automation against guessing | Pass, extended | Fortify 5 per email + IP, `login-ip` 20 per IP, `two-factor`, `register`, `password-reset`, the new `account-security` (`rate-limits.md`) |
| 2.2.2 | Weak authenticators (SMS, email) only as secondary | N/A | No SMS or email codes. Email is used only for the reset link. |
| 2.2.3 | Notice after changes to sign-in details | Fixed | `AccountSecurityNotice` |
| 2.3.1 | System-generated first passwords are random and expire | N/A | Users choose their own. Invites carry a code, not a password. |
| 2.5.1 | Recovery doesn't send a password | Pass | Fortify reset link |
| 2.5.2 | No hints or security questions | Pass | None |
| 2.5.3 | Recovery doesn't reveal the current password | Pass | Fortify reset link |
| 2.5.4 | No shared or default accounts | Pass | No seeded admin in production. Staff are named users who pass the `access-admin` gate (`app/Http/Middleware/EnsureAdminAccess.php`). |
| 2.5.5 | Notice when an authentication factor changes | Fixed | Two-step on or off, password, email |
| 2.5.6 | Recovery uses a secure, time-limited token | Pass | `config/auth.php` `passwords.users.expire` 60 minutes, single use |
| 2.7.1–2.7.4 | Out-of-band verifiers (SMS, push) | N/A | None |
| 2.8.1 | One-time codes have a defined lifetime | Pass | Fortify TOTP, 30-second window. Recovery codes are single use. |

## V3 Session management

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 3.1.1 | No session tokens in URLs | Pass | Cookie only |
| 3.2.1 | New session token at sign-in | Pass | Fortify regenerates the session on sign-in, and on sign-up through `StatefulGuard::login` |
| 3.2.2 | At least 64 bits of entropy | Pass | 40-character random session id |
| 3.2.3 | Tokens stored in the browser only as secure cookies | Deploy | `HttpOnly` and `SameSite=Lax` by default. `Secure` needs `SESSION_SECURE_COOKIE=true` (`launch-checklist.md`). |
| 3.3.1 | Sign-out and expiry end the session | Pass | Fortify sign-out invalidates the session and regenerates the CSRF token. `SESSION_LIFETIME` is 120 minutes idle. |
| 3.3.2 | Remembered sessions end within 30 days | Fixed | `guards.web.remember` |
| 3.4.1 | `Secure` cookie attribute | Deploy | `SESSION_SECURE_COOKIE=true` |
| 3.4.2 | `HttpOnly` | Pass | `config/session.php` `http_only` true |
| 3.4.3 | `SameSite` | Pass | `lax` |
| 3.4.4 | `__Host-` prefix | Accepted | Deferred to launch, see above |
| 3.4.5 | Path attribute as narrow as possible | Pass | `/`. The app is alone on its host. `SESSION_DOMAIN` is empty, so the cookie is not sent to website subdomains, and public sites set no cookies. |
| 3.7.1 | Sensitive actions need a valid session or re-authentication | Pass | `password.confirm` on the admin area and two-step settings. The current password is asked again for password change, workspace deletion (`RequestWorkspaceDeletionRequest`) and contact erasure (`EraseContactRequest`). |

## V4 Access control

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 4.1.1 | Checks are enforced on the server | Pass | Policies (`app/Modules/*/Policies`), route middleware, `BelongsToWorkspace` global scope (`app/Support/Tenancy`) |
| 4.1.2 | Users can't change the attributes used for access | Pass | The workspace comes from the session (`WorkspaceResolver`), never from input. Models use `$fillable`. Writes use `validated()`. |
| 4.1.3 | Least privilege | Pass | Every owner route is in the workspace isolation kit (`tests/Support/WorkspaceIsolation.php`). Admin is a separate gate. |
| 4.1.5 | Access checks fail securely | Pass | 403 or 404 on a policy failure. Admin returns 404 to non-staff (`EnsureAdminAccess`). |
| 4.2.1 | Protection against direct object references (IDOR) | Pass | Workspace scope plus policies, tested per resource by the isolation kit. Public files use signed URLs. |
| 4.2.2 | CSRF protection | Pass | Laravel `ValidateCsrfToken` on the `web` group. Public site forms use one-time signed tokens (`app/Modules/Sites/Services/FormTokens.php`) and Turnstile. Webhooks have no cookies and check a signature or secret (`routes/webhooks.php`). |
| 4.3.1 | Admin interfaces use multi-factor authentication | Pass | `EnsureAdminAccess` requires two-step verification, plus `password.confirm` |
| 4.3.2 | No directory browsing or metadata files | Deploy | nginx `autoindex off` (the default) and deny dot files (`runbook.md`). The web root is `public/`. |

## V5 Validation, sanitization and encoding

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 5.1.1 | HTTP parameter pollution | Pass | Framework parsing. FormRequests validate types. |
| 5.1.2 | Mass assignment | Pass | `$fillable` on models, `validated()` input |
| 5.1.3 | Input validated with allow lists | Pass | FormRequests per module (`app/Modules/*/Http/Requests`). Site form fields are validated against the form's schema (`ReceiveSiteForm`). |
| 5.1.4 | Structured data is typed and validated | Pass | DTOs, enums, `Rule::in`, `Rule::enum` |
| 5.1.5 | Redirects only to allowed destinations | Pass | Named routes. `redirect()->intended()` stays on the app. The badge `?ref=` redirect drops the query on the same host. |
| 5.2.1 | Rich text is sanitized | Pass | `stevebauman/purify` on rich-text fields (`app/Modules/Sites/DTOs/Fields/RichTextField.php`, `CustomContentSection`) |
| 5.2.2 | Unstructured data sanitized | Pass | Plain text is escaped on output. Links are validated with `url:http,https` (`url:https` for social links). |
| 5.2.3 | Input sanitized before mail | Pass | Mailables with Blade escaping. No mail header is built from input; the visitor's details appear only in the escaped body of the owner's notice. |
| 5.2.4 | No `eval()` or dynamic code on user input | Pass | None in PHP. Alpine needs `unsafe-eval` in the CSP, but evaluates only our own `x-` attributes, and user text is escaped, so it can't add attributes. |
| 5.2.5 | Template injection | Pass | Templates are files. Help and legal Markdown is ours, with `html_input: strip`. |
| 5.2.6 | SSRF | Pass | Outbound HTTP goes only to fixed hosts: Telegram (`TelegramBot`), Turnstile, Have I Been Pwned. No user-given URL is fetched. |
| 5.2.7 | SVG sanitized | Pass | SVG uploads are refused (`Website::IMAGE_TYPES`, `File::image()->types(...)`) |
| 5.2.8 | Expression templates (Markdown, CSS) sanitized | Pass | Theme CSS comes from typed tokens (colors and fonts from lists), not free CSS |
| 5.3.1 | Output encoding fits the context | Pass | Blade `{{ }}`. `@json` and `Js::from` in scripts. |
| 5.3.2 | Encoding keeps the user's characters | Pass | UTF-8 throughout, `utf8mb4` |
| 5.3.3 | Context-aware escaping against XSS | Pass | Every `{!! !!}` was reviewed: Purify output, our own Markdown, theme CSS variables from typed tokens, JSON-LD through `json_encode` with `JSON_HEX_TAG`, the sign-up label built with `e()`, and vendor mail views |
| 5.3.4 | Parameterized queries | Pass | Eloquent and the query builder. The six `selectRaw` calls have no input. |
| 5.3.5 | Encoding where parameters can't be used | Pass | None needed |
| 5.3.6 | JSON injection | Pass | `json_encode` and `Js::from` only |
| 5.3.7 | LDAP injection | N/A | No LDAP |
| 5.3.8 | OS command injection | Pass | `Process::run` with argument arrays only (`app/Support/Operations/Backups.php`). Passwords go in the environment. |
| 5.3.9 | Local or remote file inclusion | Pass | No path from input |
| 5.3.10 | XPath and XML injection | N/A | No XML parsing. The sitemap is written, not read. |
| 5.5.2 | XML parsers refuse external entities | N/A | No XML parsing |
| 5.5.3 | Untrusted data is not deserialized | Pass | No `unserialize()` on input. Cookies are encrypted and signed. Queue payloads are written by the app. |
| 5.5.4 | `JSON.parse` in the browser, not eval | Pass | `resources/js` |

## V6 Stored cryptography

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 6.2.1 | Cryptographic modules fail securely | Pass | Laravel `Encrypter` (AES-256-CBC with a MAC) throws on a bad payload. Two-step secrets are encrypted (Fortify). Backup archives use AES-256 when `BACKUP_PASSWORD` is set. |

## V7 Errors and logging

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 7.1.1 | No credentials, payment data or session tokens in logs | Pass | Request bodies are never logged. `User` hides `password`, `remember_token` and the two-step fields. Payments go through the gateway, and no card data reaches the app. |
| 7.1.2 | No other sensitive data in logs | Pass | The three `Log::` calls log ids only (`WebhookProcessor`, `SectionRenderer`) |
| 7.4.1 | A generic message on unexpected errors | Deploy | `resources/views/errors/500.blade.php` and the other error pages in Arabic and English (`tests/Feature/Http/ErrorPagesTest.php`). Needs `APP_DEBUG=false`. |

## V8 Data protection

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 8.2.1 | Sensitive pages are not cached | Pass | Laravel sends `Cache-Control: no-cache, private` on app pages. Public pages are public by design. |
| 8.2.2 | No sensitive data in browser storage | Pass | `localStorage` holds only the editor's preview device choice (`resources/js/editor.js`) |
| 8.2.3 | Browser data cleared after sign-out | Fixed | `Clear-Site-Data` |
| 8.3.1 | Sensitive data in the body or headers, not the query string | Pass | Forms post. `/health` takes `Authorization: Bearer`. `?token=` is accepted only for monitors that can't send headers, so keep that token separate and rotatable (`runbook.md`). |
| 8.3.2 | Users can export and delete their data | Pass | S15: `settings/data/export`, workspace deletion, visitor contact erasure |
| 8.3.3 | Clear wording about personal data, with consent | Pass | Privacy policy and terms (`/legal/*`, drafts awaiting the lawyer). Agreement is recorded at sign-up (`users.terms_accepted_at`, `terms_version`). Every site form has a consent line linking the site's own `/privacy` notice. |
| 8.3.4 | Sensitive data identified, with a policy for it | Pass | `resources/content/legal/*/privacy.md` lists what is kept, why and for how long. Data processing terms are in `data-processing.md`. |

## V9 Communications

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 9.1.1 | TLS for all connections, no fallback to plain HTTP | Deploy | HTTPS everywhere at the edge, HSTS (`SecurityHeaders`), `TRUSTED_PROXIES` so the app knows the request was secure |
| 9.1.2 | Current cipher suites only | Deploy | Edge or nginx TLS settings (Mozilla "intermediate") |
| 9.1.3 | TLS 1.2 and 1.3 only | Deploy | Same |

## V10 Malicious code

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 10.3.1 | Updates over secure channels | N/A | The app has no auto-update |
| 10.3.2 | Integrity of loaded code | Pass | Every script, style and font is served from the app's own origin and built by Vite. No CDN. `script-src` allows only the app's asset origin. |
| 10.3.3 | Protection against subdomain takeover | Deploy | The wildcard `*.{sites.domain}` points to our own server. Unknown sites get a 404. Remove DNS records when a service is dropped (`launch-checklist.md`). |

## V11 Business logic

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 11.1.1 | Steps run in order | Pass | Onboarding, checkout and confirmation flows check state (`SubscriptionLifecycle`, `StartCheckout`) |
| 11.1.2 | Limits on how fast business actions run | Pass | `rate-limits.md` |
| 11.1.3 | Limits per action | Pass | Plan limits (`EffectivePlans`), form limits per website |
| 11.1.4 | Anti-automation against flooding | Fixed | `public-pages` and `account-security`. Public site pages rely on the edge. |
| 11.1.5 | Limits against likely business risks | Pass | Webhooks are idempotent and signature-checked (`WebhookProcessor`). Payments are confirmed once. The founder discount is given once per workspace (`billing:migrate-beta`). |

## V12 Files and resources

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 12.1.1 | No uploads large enough to fill storage | Pass | Size caps per request (`StoreWebsiteImageRequest`, `UploadProfileCvRequest`, `UpdateProfileRequest`, `SaveProjectRequest`), `website-media` limit, plan limits |
| 12.3.1 | Uploaded file names are not used on the file system | Pass | `spatie/laravel-medialibrary` stores each file in its own numbered folder with a sanitized name. Project images are renamed `file.{ext}`. |
| 12.3.2 | No path traversal | Pass | Same. The disks are fixed. |
| 12.3.3 | No remote file inclusion | Pass | No includes from input |
| 12.3.4 | No reflected file download | Pass | The CV is streamed as an attachment with a safe ASCII name (`PublicSiteCvController`) |
| 12.3.5 | File metadata not passed to commands | Pass | No shell calls on uploads |
| 12.4.1 | Untrusted files stored outside the web root | Pass | CVs are on the private disk. Images on the public disk are served only as re-encoded conversions of checked types. |
| 12.4.2 | Antivirus | Accepted | See above |
| 12.5.1 | The web server serves only expected file types | Deploy | nginx: deny dot files, `*.php` except `index.php`, `storage/*.php` (`runbook.md`) |
| 12.5.2 | Uploads are never run as HTML or scripts | Pass | Only images and PDFs are accepted, served with their real type and `nosniff` |
| 12.6.1 | SSRF allow list | Pass | See 5.2.6 |

## V13 API and web services

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 13.1.1 | Same encoding and parsers everywhere | Pass | One framework, JSON in UTF-8 |
| 13.1.3 | No secrets in API URLs | Pass | Webhook secrets travel in headers (`X-Telegram-Bot-Api-Secret-Token`, the gateway signature). `/health` prefers the header (see 8.3.1). |
| 13.2.1 | HTTP methods are checked | Pass | The router answers 405 |
| 13.2.2 | JSON input is validated | Pass | Each gateway parses its payload into a `GatewayEvent` DTO (`PaymentGateway::parseEvent`). Unknown payments are logged and ignored. |
| 13.2.3 | Cookie-based endpoints are protected from CSRF | Pass | See 4.2.2 |
| 13.3.1 | XML schema validation | N/A | No XML input |

## V14 Configuration

| # | Requirement | Status | Evidence |
|---|---|---|---|
| 14.2.1 | Components are up to date | Pass | `composer audit` found no advisories on 29 December 2026. Run `composer audit` and `npm audit` before each release (`runbook.md`). |
| 14.2.2 | Unneeded features and samples removed | Pass | `/ui-kit` answers 404 outside local and testing. Boost (`/_boost`) is a dev dependency only. |
| 14.2.3 | External assets use SRI | N/A | None. Everything is self-hosted. |
| 14.3.2 | Debug modes off in production | Deploy | `APP_DEBUG=false`, `LOG_LEVEL=warning` (`launch-checklist.md`) |
| 14.3.3 | No version information in headers | Fixed | `X-Powered-By` removed. `expose_php` and `server_tokens` are set on the server. |
| 14.4.1 | `Content-Type` with charset | Pass | `text/html; charset=UTF-8`, `application/json` |
| 14.4.2 | API responses carry `Content-Disposition` | Accepted | See above |
| 14.4.3 | Content-Security-Policy | Fixed | See the CSP section below |
| 14.4.4 | `nosniff` | Fixed | |
| 14.4.5 | HSTS | Fixed | `includeSubDomains` off by default. Turn it on once every subdomain serves HTTPS (`SECURITY_HSTS_SUBDOMAINS`). |
| 14.4.6 | Referrer-Policy | Fixed | |
| 14.4.7 | Framing | Fixed | |
| 14.5.1 | Only the HTTP methods in use are accepted | Pass | Router |
| 14.5.2 | The `Origin` header is not used for access control | Pass | Not used |
| 14.5.3 | CORS allows only trusted origins | Pass | No `config/cors.php`, so Laravel's default `HandleCors` paths (`api/*`, `sanctum/csrf-cookie`) don't exist in this app. No CORS headers are sent. |

## The content security policy

The app sends this policy (`app/Http/Middleware/SecurityHeaders.php`):

```
default-src 'self'; script-src {assets} 'unsafe-eval'; style-src {assets} 'unsafe-inline';
font-src {assets}; img-src {assets} {public disk} {media disk} data: blob:; connect-src 'self';
frame-src 'self'; form-action 'self' {SECURITY_CSP_FORM_ACTION}; base-uri 'self';
object-src 'none'; frame-ancestors 'self'
```

- **`'unsafe-eval'`** is there because Alpine's standard build evaluates its attribute expressions with `new Function`. Removing it needs `@alpinejs/csp` and every `x-data` rewritten as a registered component. That is a dependency change and a large rewrite, noted as a follow-up.
- There are no inline scripts, so `'unsafe-inline'` is not in `script-src`.
- **`'unsafe-inline'` in `style-src`** is there because of the `style` attributes from Alpine's `x-show` and the theme color variables.
- **Payment gateway (Q4).** If the gateway's hosted checkout receives a form post, add its origin to `SECURITY_CSP_FORM_ACTION`.
- **Launch week.** Turn on `SECURITY_CSP_REPORT_ONLY=true` if a page breaks, read the browser console, then turn it off.
- **Public websites.** They keep their own stricter policy (`ServePublicSite`): `default-src 'none'`, scripts only from the asset origin and Turnstile, `frame-ancestors 'none'`.

## ASVS 5.0

ASVS 5.0 (May 2025) renumbered the chapters. In 5.0, V6 is authentication and V7 is session management. For us:

- **Password length.** 5.0 V6.2.1 asks for at least 8 characters, so our minimum now passes. V6.2.9 asks that at least 64 characters be allowed, which also passes.
- **Composition rules and rotation.** They stay forbidden.
- **Breached passwords.** The check moved to Level 1 (V6.2.12), which we already meet.
- **Security headers.** 5.0 moves several of them to V3 (web front end) and adds `Cross-Origin-Opener-Policy` at Level 2. That is not needed for Level 1 and is a cheap follow-up.
- **Logging.** 5.0 V16 asks for an inventory of security events. The audit log (`admin_audit_logs`) covers billing and admin actions, not sign-ins. That is a Level 2 item, noted for later.
