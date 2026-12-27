# Architecture Decision Records

Each ADR records one decision: the context, what was decided and what it costs. ADRs are not rewritten when a decision changes. A new ADR supersedes the old one, and the old one's status becomes `Superseded by ADR-00N`.

Copy [000-template.md](000-template.md) to start a new record. Number records in order and never reuse a number.

| ADR | Decision | Status | Plan ref |
|---|---|---|---|
| [001](001-languages-and-site-language-modes.md) | Arabic-first, English second; each website is Arabic, English or both | Accepted | D2 |
| [002](002-ui-stack-blade-fortify-alpine.md) | Blade + Fortify + Alpine.js; no Livewire or Filament | Accepted | D3 |
| [003](003-database-sqlite-local-mysql-ci-prod.md) | SQLite locally; MySQL 8 in CI, staging and production | Accepted | D4 |
| [004](004-public-sites-on-separate-domain.md) | Public websites on `{slug}.<sites-domain>`, separate from the dashboard | Proposed | D5 |
| [005](005-hosting.md) | Forge + one VPS, Cloudflare, S3-compatible storage | Proposed | D6 |
| [006](006-module-and-view-layout.md) | Modules under `app/Modules`; views, lang and tests in standard locations | Accepted | §12.3 |
| [007](007-workspace-tenancy.md) | One database, `workspace_id` on every owned row, enforced by the `BelongsToWorkspace` trait | Accepted | §12.5 |
| [008](008-content-packages-translations-media-rich-text.md) | spatie/laravel-translatable, spatie/laravel-medialibrary (workspace-scoped) and stevebauman/purify | Accepted | §10, §12.7 |

**Statuses:** `Proposed` (default we build toward; can still change cheaply), `Accepted` (confirmed by the owner), `Superseded`, `Deprecated`.
