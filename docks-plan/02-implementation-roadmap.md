# Tawasol — Implementation Roadmap
## Phases, Milestones & Tickets

| | |
|---|---|
| **Version** | 1.2 — 2026-12-27 (full 15-sprint plan in §11 and the Phase 0 calibration in §11.1). 1.1 — owner's decisions: Blade stack, SQLite local / MySQL production, per-site language modes, professional pack, editable SEO, theme gallery |
| **Based on** | [01-platform-plan-v2.md](01-platform-plan-v2.md) (section references like "§5.8" point there) |
| **Planning style** | Rolling wave: Phases 0–4 are detailed down to tickets; Phases 5–6 stay at epic level and are planned in detail only after their gate |
| **Team assumption** | One full-time developer (AI-assisted) plus the founder on discovery and design (plan A2) |

---

## 1. How to use this roadmap

### 1.1 Ticket format

Each ticket has an **ID** (`P1-11`), a **size** and **"Done when…"** acceptance criteria. Copy tickets into GitHub Issues or Projects. The ID goes in the branch name (`feat/P1-11-form-intake`) and the PR title.

| Size | Effort | Used for estimates |
|---|---|---|
| **S** | ½–1 day | 0.75 day |
| **M** | 1–2 days | 1.5 days |
| **L** | 3–4 days | 3.5 days |
| XL | — | Not allowed. Split it. |

Estimates are **±30%** until calibrated. At the end of Phase 0, compare actual and estimated days and rescale the remaining phases.

### 1.2 Definition of Ready (before a ticket starts)

- Acceptance criteria written; dependencies done
- UI tickets have at least a low-fidelity sketch (Track V wireframes)
- Any new decision is captured as an ADR, or flagged

### 1.3 Definition of Done (every ticket)

- [ ] Feature tests pass; CI green (Pint, Larastan, Pest on MySQL)
- [ ] **Tenancy:** new workspace-owned models use `BelongsToWorkspace` and have a policy and isolation tests
- [ ] **i18n:** all strings in `lang/ar` and `lang/en`; no hard-coded UI text
- [ ] **RTL:** checked in Arabic; logical CSS utilities only
- [ ] **Mobile:** owner-facing screens usable at 375 px width
- [ ] No PII or secrets in logs; external calls run in jobs with timeouts
- [ ] Migrations reversible; list queries indexed
- [ ] Docs/ADR updated if a contract or decision changed
- [ ] Deployed to staging and smoke-tested

### 1.4 Workflow

Short-lived branch per ticket → PR → CI → squash-merge to `main` → automatic deploy to staging. Production releases are promoted manually, at least weekly once the alpha starts.

---

## 2. Timeline overview (solo developer)

| Weeks | Track V (founder) | Development | Milestone |
|---|---|---|---|
| 1–4 | Interviews, teardown, flows, wireframes | **Phase 0:** Foundation (≈20 dev-days) | **Gate A** at end of week 4 |
| 5–12 | Theme design; recruit alpha users | **Phase 1:** Core Loop (≈41 dev-days) | **Alpha** with 3–5 users (≈ week 13) |
| 13–20 | Recruit beta; onboarding and preset copy (ar/en) | **Phase 2:** Builder Depth & Onboarding (≈39 dev-days) | **Beta wave 1** opens (≈ week 21) |
| 21–25 | Recruit doctors, lawyers, accountants; weekly beta interviews | **Phase 3:** Professional Pack & CRM Depth (≈25 dev-days) | **Beta wave 2** (≈ week 22) · **Gate B** (≈ week 26) |
| 26–30 | Pricing tests, legal review, launch prep | **Phase 4:** Monetization & Launch (≈25 dev-days) | **Public paid launch** (≈ week 31) |
| 31+ | Measure | **Phase 5** (after Gate C) / **Phase 6** | — |

Total to paid launch: **≈150 dev-days ≈ 30 weeks**, so plan for **7–8 months** with buffer. With two developers, split after Phase 0 into a **Sites track** (builder, themes) and a **Business track** (CRM, appointments, notifications, billing), for ≈ 4.5–5 months.

---

## 3. Track V — Discovery & Design (founder, parallel)

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| V-01 | ICP & interview script (Arabic) | S | A one-page ICP per wave (freelancers/consultants; doctors/lawyers/accountants); script covers the questions in §3.1 |
| V-02 | 12–16 customer interviews | ongoing W1–4 | Mix: ~8 freelancers/consultants plus ~2–3 each of doctors, lawyers and accountants. Notes logged in one sheet (segment, current tools, channels used, how appointments are booked today, pains, willingness to pay) |
| V-03 | Competitor teardown | S | 5–8 alternatives compared on presence, lead management, Arabic/RTL quality, price, payment methods |
| V-04 | Sitemap & 5 user flows | S | Flows: Registration → Workspace; Create → Template → Edit → Publish; Visitor → Form → Lead → Alert; Lead → Follow-up → Customer; Subscribe → Entitlements |
| V-05 | Low-fidelity wireframes | M | Owner dashboard, leads inbox (mobile), editor, onboarding, Telegram settings |
| V-06 | Visual design: template "Minimal" | M | Desktop + mobile, Arabic + English, 5 Phase-1 sections |
| V-07 | Waitlist & beta list | S | Simple waitlist page (a no-code tool is fine); ≥ 10 sign-ups by Gate A |
| V-08 | **Gate A review** | S | D7 and D12 confirmed or changed; wave-1 professions to market first chosen; sections and presets ranked; price range noted; Phase 2 re-planned |
| V-09 | Preset demo copy (ar/en) | M | Demo text for each preset (Freelancer, Consultant, Portfolio, CV, Doctor, Lawyer, Accountant), reviewed by a native speaker; doctor and lawyer copy checked against advertising rules |

### 3.1 Interview questions (core set)

1. How do clients find you today, and what do you send them to show your work?
2. Walk me through the last inquiry you received: where did it arrive, and what did you do next?
3. Where do you keep track of prospects and follow-ups (notebook, WhatsApp, Excel, nothing)?
4. When did you last lose a client because you forgot to reply or follow up?
5. Which apps are open on your phone all day? (Probe: WhatsApp, Telegram, email.)
6. Do you have a website now? Why or why not? What did it cost?
7. *(Show a demo site + inbox)* What would make you switch to this? What's missing?
8. What do you pay monthly for tools today? Would you pay *X* for this? How would you prefer to pay (card, wallet, kiosk)?
9. *(Doctors, lawyers, accountants)* How do clients or patients book an appointment with you today, and what goes wrong?

---

## 4. Phase 0 — Foundation (≈ 20 dev-days, weeks 1–4)

**Goal:** a safe base where every later feature is tenant-isolated, bilingual and tested by default.

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P0-01 | Version control | S | `git init`; GitHub repo; `main` protected (PR + CI required); PR template with the DoD checklist; `.env` confirmed ignored |
| P0-02 | ADRs for accepted decisions | S | `docks-plan/adr/` with ADR-001 languages & site language modes (D2), 002 UI stack: Blade + Fortify + Alpine (D3), 003 database: SQLite local / MySQL CI+prod (D4), 004 sites domain (D5), 005 hosting (D6), 006 module & view layout (§12.3) |
| P0-03 | Local environment | S | SQLite locally (current setup); `.env.example` updated (`APP_NAME=Tawasol`, `APP_LOCALE=ar`, `APP_FALLBACK_LOCALE=en`, Mailpit or log mailer) with commented MySQL settings for staging/prod; `composer setup` works on a clean clone |
| P0-04 | Quality tooling + Boost | S | Pint config; Larastan level 5; Pest arch preset; composer scripts `lint`, `analyse`, `test`; `php artisan boost:install` re-run so CLAUDE.md/AGENTS.md hold real project guidelines |
| P0-05 | CI pipeline | S | GitHub Actions on PR: Pint `--test`, Larastan, Pest against a MySQL service, `npm run build` |
| P0-06 | Module skeleton | M | `app/Modules/*` layout (§12.3); module service providers registered; one sample module; arch tests for boundaries (§12.4) and `strict_types` |
| P0-07 | Localization foundation | M | `lang/ar`, `lang/en`; locale resolution (user preference → browser → `ar`); `dir` helper; date/number/currency helper; CI grep check that fails on physical CSS utilities (`ml-`, `pr-`, `text-left`…) in views |
| P0-08 | Dashboard layouts & Blade UI kit | L | Layouts `app`, `guest`, `admin`, `preview`; partials (sidebar, topbar, flash, breadcrumbs); UI components (button, input, select, textarea, card, table, modal, tabs, badge, empty state, pagination, locale tabs); Alpine.js wired; Arabic default + RTL; Arabic/Latin font; brand colors; responsive sidebar; empty navigation: Dashboard, Websites, Leads, Profile, Services, Settings |
| P0-09 | Auth flows (Fortify + Blade) | M | Fortify installed; Blade views for register, login, logout, email verification, password reset; user settings (name, dashboard language, timezone); auth rate limits; registration creates a Workspace plus an owner membership |
| P0-10 | Workspace & tenancy core | L | `workspaces`, `workspace_members`; `CurrentWorkspace` + `SetCurrentWorkspace` middleware; `BelongsToWorkspace` trait (global scope, auto-fill, **throws without context**); `Context` propagation to queued jobs (restored by a `Context::hydrated` listener); `CurrentWorkspace::runAs()`; base policy. Recorded in ADR-007 |
| P0-11 | Isolation test kit | S | Helper that, for a given resource, asserts user B gets 403/404 on A's list/view/update/delete; arch test: every model with `workspace_id` uses the trait |
| P0-12 | Entitlements foundation | S | Config-defined plans (`free`, `pro` placeholders); `Entitlements::for()->allows/limit/remaining`; every workspace defaults to `free`; unit tests |
| P0-13 | Staging environment | M | Server provisioned (D6); HTTPS; automatic deploy from `main`; queue worker; scheduler; daily DB backup; error monitoring; wildcard DNS + TLS for `*.<sites-domain>` |
| P0-14 | Admin area skeleton | M | Blade area `/admin` using the `admin` layout; staff-only gate; **2FA required** (Fortify); read-only lists of users and workspaces |
| P0-15 | External accounts *(founder)* | S | Domains bought (D11); Telegram bots for staging and prod via BotFather; Turnstile keys; transactional email account with SPF/DKIM |

**Suggested order:** 01 → 03 → 04 → 05 → 02 → 06 → 07 → 08 → 09 → 10 → 11 → 12 → 14 → 13.

**Exit:** a new user registers in Arabic or English, verifies their email and lands in their own workspace on **staging**. Isolation and arch tests are green in CI. ADRs are written.

---

## 5. Phase 1 — Core Loop (≈ 41 dev-days, weeks 5–12)

**Goal:** the whole promise, end to end, as a walking skeleton. Narrow, but real.

### Milestone 1.1 — "First real lead" (≈ 30 dev-days)

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P1-01 | Professional Profile basics | M | One profile per workspace; translatable name, headline, bio, location; avatar upload; public email/phone; social links; any update increments `workspaces.content_version` |
| P1-02 | Services catalog basics | M | Blade CRUD (list, create, edit, reorder): translatable name, summary, description; price type/amount/currency; active flag; ordering; tenancy and isolation tests |
| P1-03 | Section framework | L | `SectionType` contract + registry (§5.7); field types (text, textarea, rich text, image, toggle, select, repeater) → generated editor form; per-locale validation; defaults per preset and locale; `schema_version`; renderer resolves `(template, type, variant)` → Blade component and skips unknown types safely |
| P1-04 | Five section types | M | Hero, About (optionally bound to the bio), Services (bound to the catalog), Contact (form), Social Links/Footer; one variant each; rendering tests in ar + en |
| P1-05 | Theme #1 "Minimal" | L | Manifest; own Vite/Tailwind entry; theme via CSS variables only (§5.6); RTL and LTR correct; responsive from 360 px; matches V-06 |
| P1-06 | Website CRUD + Freelancer preset | M | Create a website from the Freelancer preset; the owner picks the site language (Arabic or English; "both" arrives in P2-09); demo content in that language; rename; delete (soft); list; the `websites.max` entitlement is checked through the service |
| P1-07 | Editor v0 | L | Blade page with Alpine; section list with drag-and-drop reorder (SortableJS) and hide/show; schema-generated settings panel; Save; preview iframe (authenticated, `noindex`) refreshes after save |
| P1-08 | Theme v0 | S | Choose primary color from presets or custom (with contrast warning) and light/dark; values validated before output |
| P1-09 | Publishing & versions | M | Slug rules + reserved list; pre-publish checks (§5.8); publish creates a `website_versions` snapshot and sets `published_version_id`; unpublish; editing the draft never changes the live site (test) |
| P1-10 | Public delivery | L | `{slug}.<sites-domain>` resolves to the website; renders the snapshot + live bindings; stateless route group (no session or cookies); SEO basics (title, description, OG, canonical); pages for unpublished/suspended/404; HTML cache keyed by version and `content_version`; works at `*.localhost` locally |
| P1-24 | SEO settings v0 | S | SEO defaults generated from the profile when a site is created (title, description, social image, JSON-LD `Person`); the owner can edit site title, description and social image per language and toggle indexing; values validated and escaped (§5.10) |
| P1-11 | Form intake endpoint | M | Stateless POST; honeypot; signed form token with minimum fill time; Turnstile; rate limits per IP hash and per site; payload validation; calls `Crm\Contracts\Intake`; localized thank-you message; **submission stored even if anything downstream fails** (test) |
| P1-12 | CRM core + Intake | M | `form_submissions`, `contacts`, `leads`, `crm_activities`; dedupe by normalized email or phone; spam verdict (spam creates no lead); `LeadCreated` implements `ShouldDispatchAfterCommit` |
| P1-13 | Leads inbox v0 | M | Blade list (newest first, paginated, status filter, website column), detail view (message, contact, source website/page/service, UTM), status change writing an activity; good at 375 px |
| P1-14 | Notifications core + email | M | Event catalog; `mail` channel auto-created for the owner; preferences default on; `notification_deliveries` with unique `idempotency_key`; queued job with backoff; localized new-lead email with a deep link |
| P1-15 | Dogfood on staging | S | The founder publishes their own site and a real lead arrives by email; bugs filed |

### Milestone 1.2 — "Telegram & alpha-ready" (≈ 11 dev-days)

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P1-16 | Telegram connection | L | Token (32 random bytes, base64url, stored as a SHA-256 hash, 15-minute TTL, single use); deep link; webhook verified by secret header; `/start <token>` links the chat to the right workspace and user; status shown in settings; test message; disconnect; `/stop` and blocked-bot (403 / `my_chat_member`) disable the channel; `telegram:poll` command for local development |
| P1-17 | Telegram new-lead message | S | Concise, owner locale, HTML-escaped user text, "hide contact details" option, deep link to the lead; rate-limit aware |
| P1-18 | Notification settings v0 | S | Per event × channel on/off (`lead.created` for now); policies applied |
| P1-19 | Product events | S | `product_events` table; tracks `signed_up`, `website_created`, `website_published`, `lead_received`, `lead_status_changed`, `telegram_connected`, `editor_opened`, `share_kit_used` |
| P1-20 | Admin v0 | M | In the Blade admin area, staff can search users, workspaces and websites; suspend/unsuspend a website with a reason (audited); see the failed jobs count and notification failures |
| P1-21 | Abuse basics | S | Publishing requires a verified email; "Report this site" link in every public footer writes to `abuse_reports`; admin review list |
| P1-22 | End-to-end & resilience tests | M | Pest browser test: signup → create → publish → visitor submits → lead in inbox → Telegram API (faked) called once. Resilience: Telegram/mail returns 500 → submission still OK and delivery retried; no duplicate sends on retry |
| P1-23 | Production + alpha | M | Production environment (same setup as staging, real bots and keys); backups verified; 3–5 friendly alpha users onboarded by hand |

**Exit (Phase 1):** on production, a real user publishes a site; a real visitor's inquiry appears in the inbox within 5 s; email and Telegram alerts arrive in under 60 s; a simulated Telegram outage does not affect submissions; isolation tests are green.

**If Phase 1 slips more than 2 weeks, cut:** P1-08 (fixed palette), then move P1-16/17 to the start of Phase 2 and run an email-only alpha.

---

## 6. Phase 2 — Builder Depth & Onboarding (≈ 39 dev-days, weeks 13–20)

**Goal:** a new user gets a good-looking, bilingual-ready site in minutes. Re-plan after **Gate A**: section and preset priorities may change.

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P2-01 | Editor v1 | L | Three panels; debounced live preview; device toggle; add, duplicate, remove; variant switcher; autosave draft; unsaved-changes guard; per-locale content tabs |
| P2-02 | Profile expansion | L | Experience, education, skills, projects (with media), certifications; ordering; translatable; every change bumps `content_version` |
| P2-03 | Media module | M | Uploads with MIME sniffing and size limits; WebP + responsive conversions in jobs; S3/R2 disks in staging/prod; per-workspace storage usage feeds `storage.mb` |
| P2-04 | Profile-bound sections | L | Experience, Education, Skills, Projects (grid + list), Certifications; editor lets the owner pick which items to show and a limit |
| P2-05 | Content & catalog sections | L | Testimonials, FAQ, Gallery, Pricing (catalog-bound), CTA, Custom Content (allowlist-sanitized rich text) |
| P2-06 | Variants | M | ≥ 2 variants each for Hero (split / centered), Services (cards / list), Projects (grid / list), Contact (form only / form + details) |
| P2-07 | Theme #2 "Modern" | L | Same section coverage as Minimal; switching theme keeps all content (test) |
| P2-08 | Theme v1 | M | Curated palettes + custom colors with AA contrast check; 3–5 Arabic+Latin font pairs; radius, spacing, button style; nav and footer options |
| P2-09 | Bilingual websites | L | Site language mode: Arabic only, English only, or both (switchable later without losing content); prefix routing for the second language; language switcher; `hreflang`; editor shows missing translations; pre-publish check per locale |
| P2-10 | SEO pack | L | Page-level title/description/social image overrides per language; Google result preview + social share preview; length counters; `sitemap.xml`; `robots.txt`; `hreflang`; JSON-LD typed by preset (`ProfessionalService`, `Physician`, `Attorney`, `AccountingService`); favicon; Search Console verification field (§5.10) |
| P2-11 | Presets | M | Consultant, Portfolio, CV/Resume and Blank presets, each with default sections and ar/en demo copy (V-09) |
| P2-12 | Onboarding wizard | L | Language → preset/profession → name, headline, services → theme → generated site → publish → share kit; tracked with product events |
| P2-13 | Share kit | S | Copy link; QR code (PNG + SVG); ready WhatsApp/Telegram share text |
| P2-14 | WhatsApp click-to-chat | S | Floating button and/or Contact-section option; owner's number in E.164; clicks recorded as `contact_intent_events` |
| P2-15 | Theme QA pass | M | Both themes × ar/en: Lighthouse mobile ≥ 90, LCP < 2.5 s, CLS < 0.1, AA contrast, keyboard navigation; RTL screenshot tests in Pest browser |
| P2-16 | Private beta ops | S | Invite codes or waitlist approval; beta workspaces get Pro entitlements until Phase 4; in-app feedback button; beta welcome email (ar/en) |
| P2-17 | Theme gallery | S | Gallery of available themes; preview each with the owner's own content; apply in one click; premium themes marked (`templates.premium`) |
| P2-18 | Download CV | S | Upload a CV PDF per language in the profile (PDF only, size limit, private until published); "Download CV" button option on Hero/About |

**Exit (Phase 2):** median signup → publish ≤ 20 min with 5 observed test users; both themes pass P2-15; **beta wave 1 opens with 10–20 freelancers and consultants**.

**If Phase 2 slips, cut in this order:** live preview (keep refresh-on-save), P2-07 theme #2 (moves to Phase 4), P2-18 Download CV (moves to Phase 3). Bilingual sites (P2-09) and editable SEO (P2-10) are owner requirements and are not cut.

---

## 7. Phase 3 — Professional Pack & CRM Depth (≈ 25 dev-days, weeks 21–25, during the beta)

**Goal:** open the product to doctors, lawyers and accountants, then get owners actually managing and following up their leads. Beta feedback re-ranks Milestone 3.2 every week.

### Milestone 3.1 — Professional pack (≈ 6.5 dev-days) → beta wave 2

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P3-15 | Locations & working hours | M | Profile `locations` (address per language, map link, phone, working hours per day; several locations allowed); Location & Working Hours section with 2 variants |
| P3-16 | Appointment requests ("Book appointment") | L | Per-website appointments on/off; "Book appointment" button in the header + Book Appointment section; form: service, preferred day, time preference, name, phone (E.164), optional email and notes; closed days blocked using working hours; goes through Intake (`origin = appointment`) and creates an `appointments` row; `appointment.requested` notification; owner confirms (date/time, email with `.ics` or a pre-filled WhatsApp link), proposes another time, or declines; "Upcoming appointments" list; statuses through completed/no-show (§7.3) |
| P3-17 | Professional presets | M | Doctor/Clinic, Lawyer and Accountant presets with conservative defaults (no testimonials or price claims), demo copy from V-09; the Doctor preset applies the medical safeguards (no symptoms field, minimal notifications, encrypted notes) |

### Milestone 3.2 — CRM depth (≈ 18.5 dev-days)

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P3-01 | Leads list v1 | M | Filters: status, website, service, tag, date range; search by name, email or phone; sensible defaults on mobile |
| P3-02 | Pipeline board | M | Kanban by status with drag-and-drop (SortableJS); Lost asks for a reason, Won asks for a value; each move writes an activity |
| P3-03 | Contact page | L | Details, all leads, unified timeline (submissions, status changes, notes, follow-ups); edit; merge two duplicate contacts |
| P3-04 | Notes | S | Notes on a contact or lead; shown in the timeline; author and time |
| P3-05 | Follow-ups & reminders | M | Set `next_follow_up_at` (quick picks: tomorrow, 3 days, next week); "Today / Overdue" lists; scheduled `followup.due` notification via email/Telegram |
| P3-06 | Manual creation | S | Create a contact + lead manually (`origin = manual`); quick-add form that works on mobile; goes through the Intake contract |
| P3-07 | Tags | S | Workspace-scoped tags on contacts and leads; filter by tag |
| P3-08 | Spam folder | S | List of spam/suspected submissions; "Not spam" creates the lead (and notifies); block an email or IP hash; spam purged after 30 days |
| P3-09 | Visitor auto-reply | S | Optional per website; localized; owner-editable text; sent through a queue |
| P3-10 | Notification preferences v1 & delivery log | M | All Phase-3 events × channels; delivery log (status, attempts, sanitized error) with manual retry; `channel.failing` email alert |
| P3-11 | Site analytics v0 | M | Server-side, cookieless daily visit counts per site/page (bots filtered); `site_daily_stats`; "visits & leads this week" per website |
| P3-12 | Owner dashboard home | M | New leads, follow-ups due, visits, and an onboarding checklist (publish, share, connect Telegram, add services) |
| P3-13 | Data portability & deletion | M | CSV export of contacts and leads (entitlement `crm.export`); workspace JSON export; account/workspace deletion with a 14-day grace period; contact erasure by anonymization; all audited |
| P3-14 | Beta learning loop *(founder + dev)* | S, weekly | Weekly metrics review (§16.1 queries over `product_events`); 2–3 user calls; backlog re-ranked; changelog sent to beta users |

**Exit:** beta wave 2 (doctors, lawyers, accountants) onboarded; **Gate B** (plan §16.3) is reviewed after at least 4 weeks of beta. If it isn't met, iterate on onboarding and the core loop before starting Phase 4.

**If Phase 3 slips, cut:** merge duplicates (P3-03 part), P3-09 auto-reply, P3-11 analytics (moves to Phase 4).

---

## 8. Phase 4 — Monetization & Public Launch (≈ 25 dev-days, weeks 26–30)

**Goal:** customers pay; limits and downgrades behave fairly; the product is ready for the public.

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P4-01 | Gateway decision (D8) | S | ADR covering: legal entity country, gateway, recurring vs. prepaid support, fees, payout; `PaymentGateway` interface defined |
| P4-02 | Gateway integration | L | Hosted checkout; webhook endpoint with signature verification; `billing_webhook_events` with unique event ID (idempotent); sandbox end-to-end test |
| P4-03 | Plans & subscription lifecycle | L | Config plans migrated to `plans`/`plan_features`; `subscriptions` with states `trialing → active → past_due → grace → canceled/expired`; recurring **and** prepaid-period renewal; renewal-due reminders |
| P4-04 | Entitlement enforcement & usage meters | M | Policies enforce websites, published websites, storage, premium themes, slot booking, branding and export; usage meters in settings; upgrade prompts at the limit |
| P4-05 | Downgrade & expiry | M | Grace period; owner picks which sites stay published when over the limit; the others are unpublished, nothing deleted; **lead capture never blocked** (test) |
| P4-06 | Billing UI | M | Plan comparison; checkout; current plan and usage; payment history and receipts; cancel |
| P4-07 | Admin billing tools | S | Manually grant or extend a plan (for offline payments), audited; subscription and payment lookup |
| P4-08 | Multi-website enablement | S | Website switcher; "create another website" within limits; profile reuse demonstrated in onboarding copy |
| P4-09 | "Made with Tawasol" badge | S | Shown on free-plan sites, linking to the marketing site with a referral parameter; hidden when `branding.remove` |
| P4-10 | Theme #3 "Executive" | L | Full section coverage; passes the P2-15 QA budget |
| P4-11 | Legal & trust *(founder + legal)* | M | Terms, Privacy Policy, Acceptable Use, data-processing terms (ar/en); consent line on public forms; cookie notice if needed; legal review done |
| P4-12 | Marketing site, pricing & help | M | Landing page, pricing page (local currency + USD), 10–15 help articles in Arabic first |
| P4-13 | Production hardening | L | Decide on Redis + Horizon if queue volume needs it; restore drill passed; uptime monitors; rate-limit review; security review against an OWASP ASVS L1 checklist; load test on public pages and the form endpoint |
| P4-14 | Launch | S | Launch checklist complete; beta users migrated to plans (with a founder discount); announcement; on-call plan for launch week |

**Exit:** real customers subscribe and pay; webhooks are idempotent; downgrade paths are tested; legal pages are live; **public launch**.

**If Phase 4 slips, cut:** theme #3 (post-launch), and either recurring or prepaid billing (ship whichever the gateway supports best first).

---

## 9. Phase 5 — Business Workspace (epics; starts only after Gate C)

| Epic | Scope | Rough size |
|---|---|---|
| E5-1 Planner | Full tasks (from follow-ups), due dates, reminders; calendar view of tasks, follow-ups and events | 2–3 weeks |
| E5-2 Services upgrade | `duration_minutes`, `bookable`, buffer times, booking price display | 0.5 week |
| E5-3 Slot-based booking | Upgrades appointment requests (P3-16): availability schedules and exceptions; slot generation with timezones; slot holds; transactional booking with row lock + unique constraint (§7.4, MySQL); auto-confirm or approval; ICS emails; `booking.*` notifications | 4–5 weeks |
| E5-4 Customer files | Private storage, signed URLs, per-contact files, storage quota | 1 week |

---

## 10. Phase 6 — Growth backlog (prioritize by data)

- Custom domains (Cloudflare for SaaS or Caddy on-demand TLS) with canonical handling
- More templates and presets (Business Profile, Link-in-bio)
- Team members & roles (the `workspace_members` table already exists)
- Google Calendar sync
- WhatsApp notifications (if validated) or web push / PWA
- Telegram: daily/weekly summaries, per-website routing, inline actions, quiet hours
- Testimonial requests: send a link to a won customer, and their testimonial feeds the Testimonials section
- Advanced analytics (sources, conversion by website or service)
- Restore previous website version; multi-page websites; custom pipelines
- AI-assisted content (Arabic bio and service copy): only after demand is validated

---

## 11. Sprint plan (two-week sprints)

Fifteen sprints to the paid launch, about 10 dev-days each (≈150 dev-days, 30 weeks). Sprint N covers weeks 2N−1 and 2N. The task-level breakdown and live status are on the local board: [board/index.html](board/index.html) (data in `board/board-data.js`, same plan under `sprintPlan`). Only the current sprint is broken into tasks; later sprints are re-cut at each sprint start and at every gate (§12).

| Sprint | Weeks | Phase | Focus | Tickets | Dev-days | Ends with |
|---|---|---|---|---|---|---|
| S1 | 1–2 | P0 | Version control, CI, modules, localization, UI kit | P0-01 … P0-08 | 10 | ✅ Done |
| S2 | 3–4 | P0 | Auth, workspace tenancy, entitlements, admin, staging | P0-09 … P0-14 | 10 | **Gate A** · 🟡 staging (P0-13) open |
| S3 | 5–6 | P1 | Profile, services, section framework, website + freelancer preset | P1-01, P1-02, P1-03, P1-04, P1-06 | 9.5 | ✅ Done |
| S4 | 7–8 | P1 | **Re-cut (founder request):** theme engine, four themes, theme gallery, landing page | P1-05, P2-07, P4-10, new vCard theme, P2-17, P4-12 (home page only) | ≈10 | 🟢 Themes and landing done |
| S5 | 9–10 | P1 | Editor v0, theme v0, publishing & versions (moved from S4), then public delivery | P1-07, P1-08, P1-09, P1-10 | ≈10 | |
| S6 | 11–12 | P1 | Dogfood, Telegram, events, admin v0, abuse, E2E, production | P1-15 … P1-23 | 11.75 | **Alpha** (3–5 users) |
| S7 | 13–14 | P2 | Editor v1, profile expansion, media, variants | P2-01, P2-02, P2-03, P2-06 | 10 | |
| S8 | 15–16 | P2 | Profile-bound and content sections, theme #2 | P2-04, P2-05, P2-07 | 10.5 | |
| S9 | 17–18 | P2 | Theme v1, bilingual websites, SEO pack, presets | P2-08 … P2-11 | 10 | |
| S10 | 19–20 | P2 | Onboarding, share kit, WhatsApp, theme QA and gallery, CV download | P2-12 … P2-18 | 8.75 | **Beta wave 1** |
| S11 | 21–22 | P3 | Professional pack (locations, hours, "Book appointment"), leads list, pipeline | P3-15, P3-16, P3-17, P3-01, P3-02 | 9.5 | **Beta wave 2** |
| S12 | 23–24 | P3 | Contact page, notes, follow-ups, tags, spam, auto-reply, delivery log | P3-03 … P3-10 | 10.25 | |
| S13 | 25–26 | P3→P4 | Site analytics, owner home, data export & deletion; gateway decision and integration | P3-11 … P3-14, P4-01, P4-02 | 9.5 | **Gate B** |
| S14 | 27–28 | P4 | Subscriptions, enforced limits, downgrade, billing UI, admin billing | P4-03 … P4-08 | 9.5 | |
| S15 | 29–30 | P4 | Badge, theme #3, legal, marketing site, hardening, launch | P4-09 … P4-14 | 11.5 | **Paid launch** (≈ week 31) |

**S4 re-cut (2027-01, founder request).** The founder judged the Minimal-only look too weak to show anyone and asked for several themes plus Tawasol's own landing page. S4 therefore built the theme engine (§5.6), Minimal, Modern, Executive and a new vCard theme, the theme gallery (P2-17) and the home page from P4-12. Editor v0, theme v0 and publishing (P1-07 … P1-09) move to S5, and S5's intake and CRM work (P1-24, P1-11 … P1-14) moves to S6, so **the first real lead slips one sprint**. Later sprints lose P2-07, P2-17, P4-10 and part of P4-12, which pays most of it back; the only net addition is the vCard theme. Rows S6 … S15 are re-cut at Gate A.

Phase totals match §2: P0 20, P1 ≈41, P2 ≈39, P3 ≈25, P4 ≈25 dev-days. S13 straddles two phases on purpose: the gateway work (P4-02, L) starts before Gate B so that its external approval lead time does not block S14.

**Founder work per sprint** (Track V, §3) runs in parallel and is listed on the board in the "waiting for you" column. The items that block development are: hosting decision before S2 can close (ADR-005 → P0-13), external accounts before S5 (P0-15: domains, Telegram bots, Turnstile, email provider), the gateway decision before S13 (D8 → P4-01), and the legal review before S15 (P4-11).

### 11.1 Phase 0 calibration (end of Sprint 2)

§12 asks for actual ÷ estimated at the end of Phase 0. Recorded here instead of guessed:

- **Scope delivered:** all Phase 0 dev tickets except P0-13 staging (blocked on the hosting decision): 47 of 48 dev tasks across S1 and S2; 281 tests; PHPStan level 5 clean.
- **Work the estimates missed, now done:** localized auth emails with RTL layout; a two-step verification settings screen (P0-14 only said "2FA required"); per-IP rate limits and a localized 429 page; a usage-meter hook in Entitlements (needed by P4-04).
- **No usable velocity number yet.** Both sprints were implemented by an AI agent in hours of wall-clock time, so actual ÷ estimated says nothing about a human sprint. The real constraints so far were founder decisions and external setup, not coding.
- **Not yet proven:** CI has never run on GitHub, and the code has never run on MySQL (ADR-003). Both happen on the first PR. P0-13 staging is the Phase 0 exit criterion and is still open.
- **Decision:** keep the dev-day estimates unchanged (factor 1.0). Measure **calendar days per sprint, including review and blocked time**, from S3 on. Re-scale Phases 1–4 at the end of S4 if the S3–S4 average differs from two weeks by more than 30%.

## 12. Re-planning rules

- **End of Phase 0:** calibrate estimates (actual ÷ estimated) and rescale Phases 1–4. Done in §11.1: no change yet; re-checked at the end of S4 on calendar days.
- **Gate A:** re-plan Phase 2 (sections, presets, templates, channel).
- **Each phase end:** review metrics, cut or add scope, update the plan's decision log and this roadmap's version.
- **Scope-cut lists** (end of each phase section) are pre-agreed, so cutting is a quick decision rather than a debate.
