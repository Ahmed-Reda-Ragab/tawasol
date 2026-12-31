# Tawasol: feature gap analysis

What each roadmap item needs, compared with the code at `f4c935c`. See [current-system-audit.md](current-system-audit.md) for how the system works.

**Done** = works today. **Partial** = a usable base exists. **Missing** = nothing to build on beyond the platform.

## Shared core

| Module | Status | Exists | Missing |
|---|---|---|---|
| A. Smart forms | Partial | Several forms per website, name/email/phone/service/budget/date fields, five custom questions, required flags, two languages, server validation, spam protection, link to website, contact and lead | Number and multiple-choice questions, more than five questions, conditional questions, file uploads, submissions listed per form |
| B. Service packages | Partial | Title, description, price types, currency, active flag, order, pricing section, choice in forms | Included features as data, delivery time, add-ons, images |
| C. Lead management | Partial | Timeline, notes, reminders, tags, board, won value, free-text lost reason, manual leads | Source as a field, Negotiation stage, priority, standard lost reasons, assignment (needs teams) |
| D. Automation | Partial | Owner alerts with retry, no duplicates, log and on/off; auto-reply; follow-up alert; activity on every lead | One place to see and switch rules, appointment reminders, visitor emails in the log |
| E. Lead analytics | Partial | Visits, daily visitors, leads per day and per website, weekly summary | Reports by source and service, conversion, won and lost, date filter, comparison |
| F. Team and permissions | Missing | `workspace_members` table, `owner` role, plan limit of 3 on Business | Invitations, roles, permission checks, assignment, activity log |
| G. Client portal | Missing | Private one-time links (reviews) as a pattern | Client sign-in, request status, documents, proposals |

## Industries

| Industry | Done | Partial | Missing |
|---|---|---|---|
| Creative | Image galleries, portfolio section, project images, ordering | Project categories, brief (service request form), templates | Featured projects, case-study fields, proofing, delivery |
| Developers and agencies | Team profiles, CV download, skills as badges, software company template | Project wizard (a fixed multi-step request form exists), case studies | Step branching, attachments, estimator, GitHub, maintenance packages |
| Consultants | Consultation form, testimonials and real reviews, client notes, follow-ups | Pre-consultation form, session packages | Availability slots, meeting links, recurring sessions, digital resources |
| Medical | Locations, working hours, appointment requests, confirm, propose, reschedule and cancel by the owner, encrypted notes, minimal alerts | Doctor profiles (as team members on the page) | Appointment per doctor and branch, appointment types, reminders, waiting list, receptionist, cancel by the patient, audit log |
| Legal and accounting | Practice areas as services, consultation requests, office locations, team, follow-ups, fees page | Intake form | Document requests, secure portal |

## Business features and integrations

| Item | Status | Note |
|---|---|---|
| Multiple websites, plan limits, storage limits, safe downgrade | Done | Central entitlements |
| Telegram, email | Done | |
| InstaPay and manual payment | Done | Confirmed by staff |
| Automatic payment gateway | Missing | Waits for the company to be registered (Q4) |
| Custom domain | Missing | Sold as a flag, hidden from the plans page |
| WhatsApp Business API | Missing | Only links that open a chat, which are free |
| Google Calendar | Missing | A calendar file is attached to the confirmation email |
| Meet, Zoom, GitHub, AI | Missing | |

## Conflicts with earlier decisions

These need the founder's word before the sprint that touches them.

| # | Roadmap says | Today | Suggested answer |
|---|---|---|---|
| C1 | Many custom fields | Decision D16: up to five questions | Raise to 20 |
| C2 | "Interested" stage | `qualified` exists | Keep the stored value, rename the label |
| C3 | Advanced forms, packages, analytics and basic automation in paid plans | Everything in forms, services and alerts is free | Keep what is free today; charge only for new parts |
| C4 | Receptionist in Medical (Phase 3), portal in Legal (Phase 3) | Both depend on Phase 4 | Build teams before Medical, and the portal before Legal |
| C5 | Client proofing as P0 | Needs private files and client access | After forms uploads, once creatives ask for it |
