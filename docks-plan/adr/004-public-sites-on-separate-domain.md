# ADR-004: Public websites on a separate registrable domain

- **Status:** Proposed (confirm when the domains are bought, S1-F6 / P0-15)
- **Date:** 2026-12-27
- **Plan ref:** D5, §5.9, §13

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
