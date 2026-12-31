# Tawasol: current system audit

Phase 0 of [tawasol-roadmap.md](tawasol-roadmap.md). Read-only review of `master` at `f4c935c`, 31 December 2026. No application code or data was changed.

Companion documents: [feature-gap-analysis.md](feature-gap-analysis.md), [technical-roadmap.md](technical-roadmap.md), [implementation-backlog.md](implementation-backlog.md).

## 1. Summary

- Most of the shared core exists: website builder, CRM, appointment requests, directory, notifications, subscriptions. The roadmap should extend it, not rebuild it.
- Tenant isolation is strong: one global scope that fails closed, plus a reusable isolation test kit.
- There are **no role checks**. Every member of a workspace can do everything in it. This is harmless with one owner per workspace and becomes a real hole the day team members are added.
- There is no private file intake from visitors and no login for a visitor. Four roadmap features need one or both: file fields, client proofing, project delivery and the client portal.
- Two-step verification for the admin area is switched off in the code. This should be fixed first (§7, R1).

## 2. Stack

| Part | Version or choice |
|---|---|
| PHP / Laravel | 8.3.16 locally / 13.49.0 |
| Auth | Fortify 1.45: registration, email verification, password reset, two-factor. Passkeys are not enabled |
| Frontend | Blade and Alpine.js, Tailwind, Vite. No Livewire, Filament, Vue or React (founder decision D3) |
| Database | MySQL 8 in development, CI and production; SQLite for the fast tests. 62 tables |
| Packages | medialibrary, translatable, purify, libphonenumber |
| Queue, cache | Database driver. On cPanel the cron line works the queue once a minute |
| Quality | Pest 4, PHPStan level 5, Pint, GitHub Actions with MySQL 8.4 and browser tests |

## 3. Architecture

Domain code is in `app/Modules/*`: Analytics, Billing, Catalog, Content, Crm, Directory, Invitations, Media, Notifications, Platform, Profile, Reviews, Sites, Workspace. A module may use another module's `Contracts`, `DTOs` and `Events` only, and architecture tests enforce it (`tests/Arch/ModulesTest.php`). Use cases are single `Actions` classes, validation is in Form Requests, and cross-module reactions are events and listeners.

### Tenancy

- The tenant is the **workspace**. Models use `app/Support/Tenancy/BelongsToWorkspace.php`: every query is limited to the current workspace, throws without one, fills `workspace_id` on create and refuses to change it.
- Another workspace's record is a 404 through route model binding, and policies check it again.
- `withoutWorkspaceScope()` is used in about 30 files, for staff pages, scheduled commands and public pages. Each new use needs a review.
- `tests/Support/WorkspaceIsolation.php` proves isolation for a resource. New features should use it.

### Website builder

- A website has pages, and a page has sections. A section stores its content as JSON per language, with a schema version. There are 30 section types, five themes and starting points per profession.
- Publishing writes an immutable snapshot (`website_versions`). The public site and its forms read **only** the snapshot.
- Consequence: a new or renamed field must have a default, or already published websites break. Changing live data does not change a published form until the owner publishes again.

### Forms and lead intake

- Forms are sections: contact, call-back, service request, consultation, WhatsApp, appointment. A website can hold several.
- `ReceiveSiteForm` reads the schema from the snapshot, never from the request, then checks a signed token, honeypot, timing, rules and Turnstile. `Crm\Contracts\Intake` stores the submission first, then the contact and the lead.
- An owner can add up to five questions per form (short text, long text, choice, date, yes/no).
- Limits are 6 submissions a minute and 30 an hour per visitor, and 200 an hour per website.

### CRM and booking

- Lead statuses: `new`, `contacted`, `qualified`, `proposal_sent`, `won`, `lost`. Also a won value, a free-text lost reason, a follow-up time, tags, notes, activities, spam folder, merge and erasure.
- `origin` is only `form`, `appointment` or `manual`. UTM values and the referrer are saved on the submission and shown on the lead's page, but cannot be filtered or counted. QR codes and share links carry no marker, so their visits look like direct ones.
- Appointments are **requests**: a preferred day, checked against the weekdays the locations are open. The owner confirms, reschedules, proposes another time, declines or cancels. There are no slots, no overlap check, no reminders, and no doctor or branch on an appointment.

### Notifications

- Five owner events by email and Telegram: new lead, appointment request, follow-up due, weekly summary, failing channel. Each delivery has a unique idempotency key, retries, a log the owner can read and a manual retry. Owners can turn events off per channel.
- Emails to visitors (appointment confirmation, auto-reply) do **not** use this log. They are queued directly.

### Subscriptions

- Plans are in `config/plans.php`, synced to tables, and read only through `Billing\Contracts\Entitlements`. Lead capture is never limited.
- The lifecycle covers trial, active, past due, grace and expired. A downgrade unpublishes extra websites and deletes nothing.
- Payments are manual and confirmed by staff. The gateway contract exists without a real gateway.

### Analytics

- Cookieless daily counts per website, page and language, with bots filtered. The dashboard shows a week and a website page shows 30 days of visits and leads.
- Unique visitors are unique **per day**. Adding days together does not give monthly unique visitors, so reports must say "daily visitors" or change the method.

### Files

- Uploaded originals are on the private disk and resized images on the public one. Storage is counted against the plan. Only owners can upload.

## 4. Main relationships

```text
users ──< workspace_members >── workspaces ──< subscriptions ──< payments
workspaces ──< websites ──< website_pages ──< page_sections
                websites ──< website_versions   (published snapshot)
workspaces ──< services, locations, projects, skills, experiences …
workspaces ──< contacts ──< leads ──1 appointments
websites   ──< form_submissions ──1 leads
leads      ──< crm_activities, crm_notes;  leads/contacts >──< tags
leads      ──1 reviews
websites   ──< site_daily_stats, contact_intent_events;  websites ──1 directory_listings
workspaces ──< notification_channels ──< notification_deliveries
```

Every tenant table has a `workspace_id` foreign key. Leads have composite indexes that begin with it.

## 5. Checks run for this audit

| Check | Result |
|---|---|
| PHPStan level 5 | Passed, 0 errors |
| Unit, feature and architecture tests (SQLite, parallel) | 4,318 of 4,319 passed. The one failure is `DashboardControllerTest`, caused by R1 |
| Browser tests, full suite on MySQL | Not run in this audit |
| `npm audit` (production) | 0 vulnerabilities |
| `composer audit` | 2 medium advisories: `giggsey/locale` 2.10.0 and `spomky-labs/cbor-php` 3.5.1 |
| Local database | 3 migrations pending (directory, reviews, invitations) |

The production server was not inspected.

## 6. Technical debt

| # | Item | Effect |
|---|---|---|
| T1 | No error monitoring service; `/health` covers database, cache, queue age and disk, not failed jobs | Failures on the live site can go unseen |
| T2 | Visitor emails bypass the delivery log | No retry button, and no record that a confirmation was sent |
| T3 | Package features are guessed from the lines of a service's description (`PricingSection::features()`) | Fragile base for service packages |
| T4 | Portfolio exists twice: section items, and `projects` in the profile | Case studies must pick one source: `projects` |
| T5 | `SITES_ADDRESS=tawasol` in the local `.env` is not a documented value (`path` or `subdomain`); it falls back to `path` | Confusing, no harm |

## 7. Risks

| # | Risk | Level | What to do |
|---|---|---|---|
| R1 | Admin two-step verification is commented out in `app/Http/Middleware/EnsureAdminAccess.php` (commit `58ae57a`). Staff pages rely on the password alone | **High** | Turn it back on before real customers; its test already exists and fails today |
| R2 | No roles: all policies allow any member, and billing, export and account deletion have no policy | **High once teams exist** | Permission layer before the first invitation |
| R3 | Visitor file uploads: malware, storage abuse, private data leaks | High | Private disk, type and size limits, signed access, own quota, never block the lead itself |
| R4 | Shared hosting: queue works once a minute, process limits, wildcard TLS uncertain | Medium | Fine for alerts; check before heavy files, custom domains or slot booking under load |
| R5 | Backups stay on the same server unless copied | High | Off-site copy before launch |
| R6 | Health and legal data: privacy law and advertising rules not reviewed by a lawyer | High for Medical and Legal | Keep those modules after the review (open questions Q12, Q19) |
| R7 | Published snapshots are read by new code | Medium | Defaults for every new field, plus a test with an old snapshot |

## 8. Backward-compatibility rules

1. Migrations only add. New columns are nullable or have a default. Back-fills are separate and repeatable.
2. Never rename a stored status. `qualified` stays in the database even if its label becomes "Interested"; 47 files refer to lead statuses.
3. Never rename section keys, field keys or directory category keys. They are in snapshots and public addresses.
4. New limits never hide or delete what an owner already has. Anything free today stays free.
5. Alerts keep their event names and idempotency keys, so owners' settings survive and nothing is sent twice.
