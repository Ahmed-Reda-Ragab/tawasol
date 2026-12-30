# ADR-004: Public websites on a separate registrable domain

- **Status:** Postponed on 2026-12-30; websites live under the app for now (below). Still the plan once there is a domain for them.
- **Date:** 2026-12-27
- **Plan ref:** D5, §5.9, §13

## For now (2026-12-30): one domain, `/{slug}`

The founder starts with a single domain, so a published website opens at `<app-domain>/{slug}`. The subdomain code stays and is tested in CI. `SITES_ADDRESS` chooses: `path` (default) or `subdomain`.

- **What we accept meanwhile:** the first two points under "Context" apply. One abusive website can get the whole domain flagged, and websites share the dashboard's origin. Website pages still have no session, set no cookies and keep their strict Content-Security-Policy.
- **Names:** websites share the root with the app's pages, so the app's pages win and their names are reserved (`sites.reserved_slugs`; a test fails when a new page is not on the list).
- **Moving later:** set `SITES_ADDRESS=subdomain` and `SITES_DOMAIN`, then run `php artisan optimize`. Links already shared under `/{slug}`, printed QR codes included, stop working unless redirects are added first (not built). Move before many customers share their links.
- `robots.txt` and `sitemap.xml` of a website sit under its path. Search engines read `robots.txt` at the root of a domain only, so they are not told about the sitemap by it.

## Context

Owners publish content we do not control. Website builders are a common phishing target: if one user hosts abusive content, browsers and blocklists may flag the whole domain. Sharing an origin with the dashboard would also expose dashboard cookies to user content.

## Decision

- Public websites live at `{slug}.<sites-domain>`. The dashboard lives at `<app-domain>`. The two are **different registrable domains** (for example `tawasol.app` and `tawasol.site`), not subdomains of one another.
- Slugs are lowercase ASCII `[a-z0-9-]`, 3–40 characters, unique, with a reserved list (`www`, `app`, `api`, `admin`, `mail`, `help`, `status`, brand terms…).
- The public route group is stateless: no session, no cookies, no CSRF middleware, so pages can be cached. Forms rely on honeypot, time trap, Turnstile and rate limits instead.
- The editor preview stays on `<app-domain>`, authenticated, `noindex`, in a sandboxed iframe.
- Locally, `http://{slug}.localhost:8000` works without editing the hosts file.

## Consequences

- Two domains to buy and renew; wildcard DNS and a wildcard TLS certificate for `*.<sites-domain>` (P0-13).
- Abuse on a user site does not take the dashboard down with it.
- Custom domains (Phase 6) plug in as another host for the same public route group.

## Alternatives considered

- **Path-based `<app-domain>/{slug}`:** one domain and no wildcard TLS, but user content shares the dashboard's origin and reputation, and SEO is weaker.
- **Subdomain of the app domain (`{slug}.sites.<app-domain>`):** same reputation risk as path-based.
