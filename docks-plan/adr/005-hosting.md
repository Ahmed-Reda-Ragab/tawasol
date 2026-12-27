# ADR-005: Forge-managed VPS with Cloudflare and S3-compatible storage

- **Status:** Proposed (confirm before P0-13, staging environment)
- **Date:** 2026-12-27
- **Plan ref:** D6, §14

## Context

The product needs queue workers, a scheduler, wildcard subdomains with TLS (ADR-004) and file storage, run by one developer. Shared hosting cannot run long-lived workers or wildcard certificates reliably.

## Decision

- **Compute:** one VPS managed by Laravel Forge (or Laravel Cloud if its pricing fits better when we provision). Staging and production are separate servers or sites.
- **Database:** MySQL 8 on the server at first, with daily backups to separate storage and 30-day retention (ADR-003).
- **DNS and TLS:** Cloudflare for both domains, including the wildcard record and certificate for `*.<sites-domain>`.
- **Storage:** S3-compatible object storage (for example Cloudflare R2) in staging and production; local disk in development.
- **Mail:** a transactional provider with SPF, DKIM and DMARC.
- **Deploys:** push to `main` → CI green → automatic deploy to staging; manual promotion to production; zero-downtime.

## Consequences

- Monthly cost stays low at MVP scale; scaling up means a bigger VPS first, then Redis/Horizon and a separate database.
- The developer owns server patching and backups (Forge automates most of it). A restore drill is required before launch.

## Alternatives considered

- **Shared hosting:** cheapest, but no reliable workers, scheduler or wildcard TLS.
- **Laravel Cloud:** less server work; compare price and wildcard-domain support when P0-13 starts.
- **Kubernetes or multi-server from day 1:** unnecessary operational load for the MVP.
