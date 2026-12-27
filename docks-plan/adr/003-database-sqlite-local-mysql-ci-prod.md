# ADR-003: SQLite locally, MySQL 8 in CI, staging and production

- **Status:** Accepted
- **Date:** 2026-12-27
- **Plan ref:** D4, §12.1

## Context

The owner develops on Laragon and wants zero local database setup. Production needs MySQL for concurrency, backups and managed hosting. Running two engines risks bugs that only appear in production.

## Decision

- Local development uses SQLite (`database/database.sqlite`, created by `composer setup`).
- The test suite runs on in-memory SQLite locally (`phpunit.xml`) and on **MySQL 8.4 in CI** (`.github/workflows/ci.yml` overrides the connection through job environment variables).
- Staging and production use MySQL 8.
- Compatibility rules:
  - use the query builder and its JSON helpers; no raw engine-specific SQL;
  - no full-text indexes in the MVP; search with `LIKE`;
  - keep foreign keys enabled on SQLite (Laravel's default);
  - tests that depend on row locks (booking) run only on MySQL.

## Consequences

- Every PR proves the code works on MySQL before merge.
- Engine-specific features (generated columns, full-text search) need an ADR before use.
- A local MySQL run is possible at any time by switching the commented MySQL block in `.env`.

## Alternatives considered

- **MySQL locally too:** removes engine drift, but adds setup for every clone. Revisit if SQLite/MySQL differences start causing bugs.
- **SQLite in production:** simpler hosting, but weak for concurrent writes and queue workers on one VPS.
