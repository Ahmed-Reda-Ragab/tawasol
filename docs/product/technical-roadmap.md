# Tawasol: technical roadmap

How the roadmap is split into sprints S23–S40, and the design each step should follow. Status is on the board (`docks-plan/board/index.html`). **Nothing after the audit starts without the founder's approval.**

## 1. Sprints

| Sprint | Roadmap phase | Delivers | Needs |
|---|---|---|---|
| S23 | 0 | This audit, then safety fixes | — |
| S24 | 1 | Lead sources, pipeline and conversion basics | S23 |
| S25 | 1 | Service packages | S23 |
| S26 | 1 | Smart forms 1: question types, more questions, conditions | S23 |
| S27 | 1 | Smart forms 2: private file uploads, submissions per form | S26 |
| S28 | 1 | Creative: case studies, portfolio, ready briefs, templates | S25, S26 |
| S29 | 2 | Automation: rules page, appointment reminders | S24 |
| S30 | 2 | Analytics: reports, conversion, comparison | S24 |
| S31 | 1 | Creative: proofing and project delivery | S27, S28 |
| S32 | 3 | Developers and agencies | S25–S28 |
| S33 | 3 | Consultants: availability and slot booking | S25, S29 |
| S34 | 4 | Team and permissions | S24 |
| S35 | 3 | Medical | S33, S34, legal review |
| S36 | 4 | Client portal | S27, S34 |
| S37 | 3 | Legal and accounting | S27, S36, legal review |
| S38 | 4, 5 | Custom domain and payment gateway | Hosting, registered company |
| S39 | 5 | WhatsApp Business, Google Calendar, video meetings | S33, external accounts |
| S40 | 5 | AI assistants | Proven demand |

Three changes from the roadmap's order: teams come before Medical (receptionist access), the portal comes before Legal (secure documents), and proofing comes after file uploads.

**Checkpoint after S28.** Compare with the roadmap's targets (30 conversations, 10 trials, 7 published websites, 5 paying customers) and let real use order S29 onwards.

## 2. Design notes

### S24: lead sources and pipeline
- Add `leads.source` (`website`, `qr`, `direct`, `directory`, `manual`, `referral`, `campaign`), indexed with the workspace and date. `origin` stays as it is.
- Set it in the intake: UTM means campaign, a directory quote means directory, a marker on the QR and share links means QR or direct link. Back-fill old leads from what is stored; the rest are `website`.
- Add the status `negotiation`, and a `priority` column. Add a `lost_reason_code` beside the existing free text.
- Conversion rate = won ÷ (won + lost) for leads received in the period. State the definition on the page.

### S25: service packages
- Extend `services`; do not add a second catalog. New: included features (per language), delivery days, images, and a `service_addons` table.
- When a service has no features yet, keep reading its description lines, so published pricing sections do not change.
- A lead keeps a copy of the chosen package name, add-ons and price, because prices change later.

### S26 and S27: smart forms
- Extend `FormSectionType`, `QuestionsField` and `FormFieldType`. Do not start a separate forms engine: today's path already has the snapshot, tokens, spam checks and language handling.
- Conditions are "show this question when that answer is X", one level, checked on the server too. A hidden question is never required.
- Files: private disk, content-based type check, image and PDF only at first, a size and count limit, random names, download only through an authorised controller. If the storage is full, the lead is still saved without the file and the owner is told.

### S29: automation
- Fixed rules with an on/off switch, not a visual builder. Reuse `notification_deliveries` as the log, and extend it to visitor emails.
- Appointment reminders: a scheduled command with an idempotency key made of the appointment, its start time and the reminder kind, so moving an appointment does not repeat or lose a reminder.

### S30: analytics
- Read from leads and `site_daily_stats`; no new tracking or cookies. Say "daily visitors", because days cannot be added into unique people.

### S33: slot booking
- Availability per workspace, exceptions, buffers. Book in one transaction with a lock and a unique constraint, tested on MySQL with parallel requests. Requests without slots stay available.

### S34: team
- Roles become permissions in one place, and every policy asks for a permission. Add policies to billing, export and deletion, which have none.
- Until that is complete, invitations stay off. A test must list every owner route and the roles allowed on it.

### S36: client portal
- Clients are not `users`. They sign in with a one-time email link, in their own guard, scoped to one contact in one workspace.

## 3. Rules for every sprint

- The backward-compatibility rules in the audit, §8.
- One branch per sprint. Migrations add only and are reversible; refresh the SQLite schema file.
- Every new tenant table: `BelongsToWorkspace`, a policy, the isolation kit, workspace export and erasure.
- New paid features go through `Entitlements`, with a downgrade test.
- Arabic and English, right-to-left and left-to-right, phone width and keyboard.
- No new packages without the founder's approval.
