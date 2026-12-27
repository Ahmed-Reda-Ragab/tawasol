## Ticket

<!-- Roadmap ticket and sprint task, e.g. P1-03 / S2-04 -->

## What changed and why

<!-- One or two sentences. Link the ADR if this changes a decision. -->

## How it was tested

<!-- Tests added or changed, and anything checked by hand (browser, locale, screen width). -->

## Screenshots

<!-- UI changes only: Arabic (RTL) and English, desktop and 375 px. Delete if not UI. -->

## Definition of Done

Tick each item, or write "n/a" next to it with a reason.

- [ ] Feature tests pass; `composer check` is green locally and CI is green (Pint, Larastan, Pest on MySQL)
- [ ] **Tenancy:** new workspace-owned models use `BelongsToWorkspace` and have a policy and isolation tests
- [ ] **i18n:** all strings in `lang/ar` and `lang/en`; no hard-coded UI text
- [ ] **RTL:** checked in Arabic; logical CSS utilities only (`ms-`/`me-`, `ps-`/`pe-`, `text-start`)
- [ ] **Mobile:** owner-facing screens usable at 375 px width
- [ ] No PII or secrets in logs; external calls run in jobs with timeouts
- [ ] Migrations reversible; list queries indexed
- [ ] Docs/ADR updated if a contract or decision changed
- [ ] Deployed to staging and smoke-tested
