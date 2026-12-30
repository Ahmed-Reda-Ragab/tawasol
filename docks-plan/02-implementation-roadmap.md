# Tawasol — Implementation Roadmap
## Phases, Milestones & Tickets

| | |
|---|---|
| **Version** | 1.3 — 2026-12-28 (builder re-cut: Phase 1 becomes "Builder & Core Loop" with tickets P1-25 … P1-45; 17-sprint plan in §11). 1.2 — 2026-12-27 (full 15-sprint plan in §11 and the Phase 0 calibration in §11.1). 1.1 — owner's decisions: Blade stack, SQLite local / MySQL production, per-site language modes, professional pack, editable SEO, theme gallery |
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
| 5–18 | Theme and editor reviews; recruit alpha users | **Phase 1:** Builder & Core Loop (≈72.5 dev-days, S3–S9) | **Alpha** with 3–5 users (≈ week 19) |
| 19–24 | Recruit beta; onboarding and preset copy (ar/en) | **Phase 2:** Builder Depth & Onboarding (≈29.5 dev-days, S10–S12) | **Beta wave 1** opens (≈ week 25) |
| 25–30 | Recruit doctors, lawyers, accountants; weekly beta interviews | **Phase 3:** Professional Pack & CRM Depth (≈25 dev-days, S13–S15) | **Beta wave 2** (≈ week 27) · **Gate B** (≈ week 31) |
| 29–34 | Pricing tests, legal review, launch prep | **Phase 4:** Monetization & Launch (≈21 dev-days, S15–S17) | **Public paid launch** (≈ week 35) |
| 35+ | Measure | **Phase 5** (after Gate C) / **Phase 6** | — |

Total to paid launch: **≈168 dev-days ≈ 34 weeks (17 sprints)**, so plan for **8–9 months** with buffer. The 2026-12-28 re-cut (§11) added the builder work: the Tech and vCard themes, 11 more section types and the interactive forms. With two developers, split after Phase 0 into a **Sites track** (builder, themes) and a **Business track** (CRM, appointments, notifications, billing), for ≈ 4.5–5 months.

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

## 5. Phase 1 — Builder & Core Loop (≈ 72.5 dev-days, weeks 5–18, S3–S9)

**Goal:** a builder owners can really shape (sections, images, look, interactive forms), then the whole promise end to end as a walking skeleton.

### Milestone 1.0 — Sites foundation (S3–S4, done)

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P1-01 | ✅ Professional Profile basics | M | One profile per workspace; translatable name, headline, bio, location; avatar upload; public email/phone; social links; any update increments `workspaces.content_version`  (S3) |
| P1-02 | ✅ Services catalog basics | M | Blade CRUD (list, create, edit, reorder): translatable name, summary, description; price type/amount/currency; active flag; ordering; tenancy and isolation tests  (S3) |
| P1-03 | ✅ Section framework | L | `SectionType` contract + registry (§5.7); field types (text, textarea, rich text, image, toggle, select, repeater) → generated editor form; per-locale validation; defaults per preset and locale; `schema_version`; renderer resolves `(template, type, variant)` → Blade component and skips unknown types safely  (S3) |
| P1-04 | ✅ Five section types | M | Hero, About (optionally bound to the bio), Services (bound to the catalog), Contact (form), Social Links/Footer; one variant each; rendering tests in ar + en  (S3) |
| P1-05 | ✅ Theme #1 "Minimal" | L | Manifest; own Vite/Tailwind entry; theme via CSS variables only (§5.6); RTL and LTR correct; responsive from 360 px; matches V-06 (S4, with Modern, Executive and vCard) |
| P1-06 | ✅ Website CRUD + Freelancer preset | M | Create a website from the Freelancer preset; the owner picks the site language (Arabic or English; "both" arrives in P2-09); demo content in that language; rename; delete (soft); list; the `websites.max` entitlement is checked through the service (S3; "both languages" was delivered early) |

### Milestone 1.1 — "Builder" (≈ 22 dev-days, S5–S6)

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P1-25 | Shared and translated fields | S | Each `Field` says whether it is translatable. Shared values (image, toggle, select, number, icon, link URL) are entered once and copied into every language on save. Repeater items keep the same count and order in every language and carry a stable id |
| P1-26 | Website media library | M | `library` collection on Website: jpeg, png and webp; originals private; webp conversions at 320, 960 and 1600 px on the public disk. Upload checks MIME sniffing, the 10 MB and pixel limits, the `storage.mb` entitlement and a rate limit. JSON list for the picker. Delete is refused while the image is used, and the response says where. An image field accepts only a uuid from **this** website's library. Isolation tests |
| P1-27 | Image rendering | S | One query loads every image of a page. `<x-sites.image>` prints srcset, sizes, width, height, lazy loading and alt. An empty image shows a placeholder in the preview and is skipped on public pages |
| P1-28 | Editor field components | M | Image picker (drag-and-drop upload or choose from the library, preview, alt per language). Gallery (bulk upload, items up/down, caption per language). Repeater items (add, remove, up/down, collapse). Number, Icon and Link fields; links allow only http(s), mailto, tel and #anchor |
| P1-29 | Shared section views | S | The renderer uses the theme's view, else the shared view in `sites/sections`. `<x-sites.section>` wrapper with unique anchors (`gallery-2`). The site menu is built from the sections marked "show in menu". Every type × variant resolves in every theme (test) |
| P1-30 | Section form | M | Shared fields shown once; translated fields in language tabs with missing-translation badges. Autosave after about 1.5 s, plus Save. 422 errors shown per field and language. Unsaved-changes guard. The preview reloads and scrolls to the edited section |
| P1-07 | Editor v0 (revised) | L | `/websites/{id}/sections`: three panels on desktop (sections, form, preview) and tabs on mobile, mirrored in RTL. Add (type → variant), duplicate, hide/show, move up/down (buttons and keyboard, announced to screen readers), delete with a modal; `sort_order` stays continuous. No SortableJS (D15). Isolation tests; editor screenshots in ar/en at 1280 and 375 px |
| P1-31 | Tones and variant picker | S | Each section picks a variant (wireframe thumbnails) and a tone (default, alt, inverted, brand). Tone variables derive from the validated tokens and work in all five themes |
| P1-08 | Style panel (revised) | M | 3–4 palettes per theme, or custom primary and accent colours with an AA contrast warning; a font pair from the bundled fonts; radius sharp, soft or round. Stored per theme in `websites.theme`; invalid values rejected before output (test) |
| P1-32 | Hero, About and Services extensions | S | Hero: image, eyebrow, second button; variants centered, split and cover. About: image, checklist, button; a variant with the image. Services: an icons variant |
| P1-33 | Features, Stats, CTA, FAQ | M | Four section types, two variants each (the FAQ accordion uses `<details>`; stat numbers are wrapped in `<bdi>`); ar/en demo defaults; rendering tests in every theme |
| P1-34 | Gallery and Portfolio | M | Gallery items: image, caption, alt; grid, masonry and carousel (Alpine and scroll-snap, arrows mirrored in RTL, keyboard, reduced motion) with a lightbox. Portfolio items: image, title, category, text, link; grid and list |
| P1-35 | Testimonials and Logos | S | Testimonials (quote, name, role, photo; cards and carousel). Logos (image, name, link; row and grid) |
| P1-36 | Theme "Tech" | L | Original design (D17): navy, blue and cyan tokens; top info bar, sticky header with a call-to-action, footer in columns. Own views for the split hero (stat badge, angled divider mirrored in RTL), features, stats band, portfolio with hover captions and CTA band; every other section through the shared views. No horizontal overflow at 375 px in ar and en |
| P1-37 | Tech preset | S | Preset `tech`: hero (split), features, about (image), services, stats, portfolio, testimonials, logos, FAQ, CTA, contact, social; ar/en demo copy; image placeholders instead of stock photos |
| P1-38 | Visual QA of the sections | S | Every section in 5 themes × ar/en × 1280/375 checked on screenshots; no horizontal overflow; fixes committed |

### Milestone 1.2 — "First real lead" (≈ 19 dev-days, S7–S8)

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P1-09 | Publishing & versions | M | Slug rules + reserved list; pre-publish checks (§5.8); publish creates a `website_versions` snapshot and sets `published_version_id`; unpublish; editing the draft never changes the live site (test); the snapshot includes image references and form schemas |
| P1-10 | Public delivery | L | `{slug}.<sites-domain>` resolves to the website; renders the snapshot + live bindings; stateless route group (no session or cookies); SEO basics (title, description, OG, canonical); pages for unpublished/suspended/404; HTML cache keyed by version and `content_version`; works at `*.localhost` locally |
| P1-24 | SEO settings v0 | S | SEO defaults generated from the profile when a site is created (title, description, social image, JSON-LD `Person`); the owner can edit site title, description and social image per language and toggle indexing; values validated and escaped (§5.10) |
| P1-11 | Form intake endpoint | M | Stateless POST for **every form type**; validation built from the section's schema **in the published snapshot**, never from the request; honeypot; signed form token with minimum fill time; Turnstile; rate limits per IP hash and per site; payload size limit; calls `Crm\Contracts\Intake`; localized thank-you message; **submission stored even if anything downstream fails** (test) |
| P1-12 | CRM core + Intake | M | `form_submissions`, `contacts`, `leads`, `crm_activities`; dedupe by normalized email or phone; spam verdict (spam creates no lead); `LeadCreated` implements `ShouldDispatchAfterCommit`; `form_submissions` keeps the answers with a copy of each label as it was at submit time; leads carry `form_type` |
| P1-13 | Leads inbox v0 | M | Blade list (newest first, paginated, status filter, website column), detail view (message, contact, source website/page/service, UTM), status change writing an activity; good at 375 px; the detail shows a form-type badge, the answers with their labels, and quick call and WhatsApp actions |
| P1-14 | Notifications core + email | M | Event catalog; `mail` channel auto-created for the owner; preferences default on; `notification_deliveries` with unique `idempotency_key`; queued job with backoff; localized new-lead email with a deep link; the email lists the form type and the answers |
| P1-39 | Form framework | M | `FormSectionType` with the standard visitor fields (name, phone, email, message, company, consent, service, budget, timeline, preferred contact, preferred day and time window). In the editor the owner shows, hides and requires fields; name is always required, and phone or email must stay required. `<x-sites.form>` is used by every form in every theme: real labels, autocomplete, inputmode, phone input `dir="ltr"`, errors per field. Submit is disabled in the draft preview |
| P1-40 | Contact upgrade and Call-back | S | Contact moves onto the framework and gains a "form + details" variant. Call-back section: name, phone, time window; band and card variants |
| P1-41 | Service request | M | Service (from the catalog), details, budget ranges, timeline, contact fields. "Form" and "steps" variants: 2–3 steps with Alpine, one long form without JS |
| P1-42 | Consultation request | S | Topic or service, preferred contact method, preferred day and time window, short description; form and card variants |
| P1-43 | Custom questions | M | Up to 5 per form: short text, long text, choice (2–10 options), date, yes/no. Labels and options per language; a required toggle; stable ids; answers stored with the label as it was at submit time |
| P1-44 | WhatsApp section and button | S | Was P2-14. A band section and an optional floating button; the owner's number in E.164; a pre-filled message per language; clicks recorded as `contact_intent_events` |
| P1-45 | Request buttons and header action | S | "Request this service" on service cards opens the service request with that service selected. A site setting picks the header's main button: contact, service request, consultation, WhatsApp, and later booking |

### Milestone 1.3 — "Telegram & alpha-ready" (≈ 11.75 dev-days, S9)

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P1-15 | Dogfood on staging | S | The founder publishes their own site and a real lead arrives by email; bugs filed |
| P1-16 | Telegram connection | L | Token (32 random bytes, base64url, stored as a SHA-256 hash, 15-minute TTL, single use); deep link; webhook verified by secret header; `/start <token>` links the chat to the right workspace and user; status shown in settings; test message; disconnect; `/stop` and blocked-bot (403 / `my_chat_member`) disable the channel; `telegram:poll` command for local development |
| P1-17 | Telegram new-lead message | S | Concise, owner locale, HTML-escaped user text, "hide contact details" option, deep link to the lead; rate-limit aware |
| P1-18 | Notification settings v0 | S | Per event × channel on/off (`lead.created` for now); policies applied |
| P1-19 | Product events | S | `product_events` table; tracks `signed_up`, `website_created`, `website_published`, `lead_received`, `lead_status_changed`, `telegram_connected`, `editor_opened`, `share_kit_used` |
| P1-20 | Admin v0 | M | In the Blade admin area, staff can search users, workspaces and websites; suspend/unsuspend a website with a reason (audited); see the failed jobs count and notification failures |
| P1-21 | Abuse basics | S | Publishing requires a verified email; "Report this site" link in every public footer writes to `abuse_reports`; admin review list |
| P1-22 | End-to-end & resilience tests | M | Pest browser test: signup → create → publish → visitor submits → lead in inbox → Telegram API (faked) called once. Resilience: Telegram/mail returns 500 → submission still OK and delivery retried; no duplicate sends on retry |
| P1-23 | Production + alpha | M | Production environment (same setup as staging, real bots and keys); backups verified; 3–5 friendly alpha users onboarded by hand |

**Exit (Phase 1):** on production, a real user builds a site in the editor (images, a gallery, a form section) and publishes it; a real visitor's inquiry appears in the inbox within 5 s; email and Telegram alerts arrive in under 60 s; a simulated Telegram outage does not affect submissions; isolation tests are green.

**If Phase 1 slips more than 2 weeks, cut in this order:** the steps variant of P1-41, Logos (P1-35), custom questions (P1-43) → start of Phase 2; then move P1-16/17 to the start of Phase 2 and run an email-only alpha.

---

## 6. Phase 2 — Builder Depth & Onboarding (≈ 29.5 dev-days, weeks 19–24, S10–S12)

**Goal:** a new user gets a good-looking, bilingual-ready site in minutes. Re-plan after **Gate A**: section and preset priorities may change.

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P2-01 | Editor v1 | M | The rest of the editor after P1-07/P1-30: live preview before saving; device toggle (mobile, tablet, desktop); undo of the last change |
| P2-02 | Profile expansion | L | Experience, education, skills, projects (with media), certifications; ordering; translatable; every change bumps `content_version` |
| P2-03 | Media module | S | The rest after P1-26: conversions in queued jobs; S3/R2 disks in staging/prod; per-workspace storage usage shown in settings |
| P2-04 | Profile-bound sections | L | Experience, Education, Skills, Projects (grid + list), Certifications; editor lets the owner pick which items to show and a limit |
| P2-05 | Content & catalog sections | M | Pricing (catalog-bound) and Custom Content (allowlist-sanitized rich text). Testimonials, FAQ, Gallery and CTA moved to P1-33 … P1-35 |
| P2-06 | Variants | S | Projects grid and list once P2-04 lands; any variant the beta asks for. Hero, Services and Contact variants moved to P1-32 and P1-40 |
| P2-07 | ✅ Theme #2 "Modern" | L | Done in S4 (§11) |
| P2-08 | Theme v1 | S | The rest after P1-08: navigation and footer options, button style |
| P2-09 | Bilingual websites | L | Site language mode: Arabic only, English only, or both (switchable later without losing content); prefix routing for the second language; language switcher; `hreflang`; editor shows missing translations; pre-publish check per locale |
| P2-10 | SEO pack | L | Page-level title/description/social image overrides per language; Google result preview + social share preview; length counters; `sitemap.xml`; `robots.txt`; `hreflang`; JSON-LD typed by preset (`ProfessionalService`, `Physician`, `Attorney`, `AccountingService`); favicon; Search Console verification field (§5.10) |
| P2-11 | Presets | M | Consultant, Portfolio, CV/Resume and Blank presets, each with default sections and ar/en demo copy (V-09) |
| P2-12 | Onboarding wizard | L | Language → preset/profession → name, headline, services → theme → generated site → publish → share kit; tracked with product events |
| P2-13 | Share kit | S | Copy link; QR code (PNG + SVG); ready WhatsApp/Telegram share text |
| P2-14 | WhatsApp click-to-chat | S | Moved to P1-44 (S8) |
| P2-15 | Theme QA pass | M | Both themes × ar/en: Lighthouse mobile ≥ 90, LCP < 2.5 s, CLS < 0.1, AA contrast, keyboard navigation; RTL screenshot tests in Pest browser |
| P2-16 | Private beta ops | S | Invite codes or waitlist approval; beta workspaces get Pro entitlements until Phase 4; in-app feedback button; beta welcome email (ar/en) |
| P2-17 | ✅ Theme gallery | S | Done in S4 (§11) |
| P2-18 | Download CV | S | Upload a CV PDF per language in the profile (PDF only, size limit, private until published); "Download CV" button option on Hero/About |
| P2-19 | More content sections | M | Process (steps with icons), Team (photo, name, role, link) and a hero slider; two variants where useful; rendering tests in every theme |

**Exit (Phase 2):** median signup → publish ≤ 20 min with 5 observed test users; all five themes pass P2-15; **beta wave 1 opens with 10–20 freelancers and consultants**.

**If Phase 2 slips, cut in this order:** live preview before save (keep refresh-on-save), P2-19 more sections, P2-18 Download CV (moves to Phase 3). Bilingual sites (P2-09) and editable SEO (P2-10) are owner requirements and are not cut.

---

## 7. Phase 3 — Professional Pack & CRM Depth (≈ 25 dev-days, weeks 25–30, S13–S15, during the beta)

**Goal:** open the product to doctors, lawyers and accountants, then get owners actually managing and following up their leads. Beta feedback re-ranks Milestone 3.2 every week.

### Milestone 3.1 — Professional pack (≈ 6.5 dev-days) → beta wave 2

| ID | Ticket | Size | Done when… |
|---|---|---|---|
| P3-15 | Locations & working hours | M | Profile `locations` (address per language, map link, phone, working hours per day; several locations allowed); Location & Working Hours section with 2 variants |
| P3-16 | Appointment requests ("Book appointment") | L | Per-website appointments on/off; "Book appointment" button in the header + Book Appointment section; form: service, preferred day, time preference, name, phone (E.164), optional email and notes; closed days blocked using working hours; goes through Intake (`origin = appointment`) and creates an `appointments` row; `appointment.requested` notification; owner confirms (date/time, email with `.ics` or a pre-filled WhatsApp link), proposes another time, or declines; "Upcoming appointments" list; statuses through completed/no-show (§7.3); built on the form framework (P1-39), so field settings and custom questions work here too |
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

## 8. Phase 4 — Monetization & Public Launch (≈ 21 dev-days, weeks 29–34, S15–S17)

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
| P4-10 | ✅ Theme #3 "Executive" | L | Done in S4 (§11); still passes the P2-15 QA budget |
| P4-11 | Legal & trust *(founder + legal)* | M | Terms, Privacy Policy, Acceptable Use, data-processing terms (ar/en); consent line on public forms; cookie notice if needed; legal review done |
| P4-12 | Pricing & help | S | Landing page done in S4. Pricing page (local currency + USD) and 10–15 help articles in Arabic first |
| P4-13 | Production hardening | L | Decide on Redis + Horizon if queue volume needs it; restore drill passed; uptime monitors; rate-limit review; security review against an OWASP ASVS L1 checklist; load test on public pages and the form endpoint |
| P4-14 | Launch | S | Launch checklist complete; beta users migrated to plans (with a founder discount); announcement; on-call plan for launch week |

**Exit:** real customers subscribe and pay; webhooks are idempotent; downgrade paths are tested; legal pages are live; **public launch**.

**If Phase 4 slips, cut:** help articles beyond the first 5 (post-launch), and either recurring or prepaid billing (ship whichever the gateway supports best first).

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

**Status 2026-12-30:** S1–S18 are built (S18 carries out the founder's answers, see the board) and merged into `master`; what remains is founder setup and decisions (see [README.md](README.md) §4). Seventeen sprints to the paid launch, about 10 dev-days each (≈168 dev-days, 34 weeks). Sprint N covers weeks 2N−1 and 2N. The task-level breakdown and live status are on the local board: [board/index.html](board/index.html) (data in `board/board-data.js`, same plan under `sprintPlan`). Only the current sprint is broken into tasks; later sprints are re-cut at each sprint start and at every gate (§12).

| Sprint | Weeks | Phase | Focus | Tickets | Dev-days | Ends with |
|---|---|---|---|---|---|---|
| S1 | 1–2 | P0 | Version control, CI, modules, localization, UI kit | P0-01 … P0-08 | 10 | ✅ Done |
| S2 | 3–4 | P0 | Auth, workspace tenancy, entitlements, admin, staging | P0-09 … P0-14 | 10 | **Gate A** · 🟡 staging (P0-13) open |
| S3 | 5–6 | P1 | Profile, services, section framework, website + freelancer preset | P1-01, P1-02, P1-03, P1-04, P1-06 | 9.5 | ✅ Done |
| S4 | 7–8 | P1 | **Re-cut (founder request):** theme engine, four themes, theme gallery, landing page | P1-05, P2-07, P4-10, new vCard theme, P2-17, P4-12 (home page only) | ≈10 | ✅ Done |
| S5 | 9–10 | P1 | **Builder core:** editor v0, media library, image and gallery fields, shared section views | P1-07, P1-25 … P1-30 | 10.25 | Owners edit their content · ✅ Built |
| S6 | 11–12 | P1 | **Look and sections:** tones, variants, style panel, 8 new sections, Tech theme and preset | P1-08, P1-31 … P1-38 | 11.75 | Tech theme · ✅ Built |
| S7 | 13–14 | P1 | **Publishing:** versions, public delivery, SEO v0, intake endpoint, CRM core | P1-09, P1-10, P1-24, P1-11, P1-12 | 8.75 | Site online · ✅ Built |
| S8 | 15–16 | P1 | **Leads and interactive forms:** inbox, email alerts, form framework, contact, call-back, service request, consultation, custom questions, WhatsApp | P1-13, P1-14, P1-39 … P1-45 | 10.5 | **First real lead** · ✅ Built |
| S9 | 17–18 | P1 | Dogfood, Telegram, events, admin v0, abuse, E2E, production | P1-15 … P1-23 | 11.75 | **Alpha** (3–5 users) · ✅ Built (dogfood and production wait on hosting, Q1) |
| S10 | 19–20 | P2 | Editor v1, profile expansion, media (queues, S3), profile-bound sections, variants | P2-01, P2-02, P2-03, P2-04, P2-06 | 10 | ✅ Built |
| S11 | 21–22 | P2 | Pricing and custom content, theme v1, bilingual public sites, SEO pack, more sections | P2-05, P2-08, P2-09, P2-10, P2-19 | 10.75 | ✅ Built |
| S12 | 23–24 | P2 | Presets, onboarding, share kit, theme QA, beta ops, CV download | P2-11, P2-12, P2-13, P2-15, P2-16, P2-18 | 8.75 | **Beta wave 1** · ✅ Built |
| S13 | 25–26 | P3 | Professional pack (locations, hours, "Book appointment"), leads list, pipeline | P3-15, P3-16, P3-17, P3-01, P3-02 | 9.5 | **Beta wave 2** · ✅ Built |
| S14 | 27–28 | P3 | Contact page, notes, follow-ups, tags, spam, auto-reply, delivery log | P3-03 … P3-10 | 10.25 | ✅ Built |
| S15 | 29–30 | P3→P4 | Site analytics, owner home, data export & deletion; gateway decision and integration | P3-11 … P3-14, P4-01, P4-02 | 9.5 | **Gate B** · ✅ Built (payment gateway waits on Q4) |
| S16 | 31–32 | P4 | Subscriptions, enforced limits, downgrade, billing UI, admin billing | P4-03 … P4-08 | 9.5 | ✅ Built |
| S17 | 33–34 | P4 | Badge, legal, pricing page and help, hardening, launch | P4-09, P4-11 … P4-14 | 7.25 | **Paid launch** (≈ week 35) · ✅ Built |
| S18 | — | P4 | The founder's answers of 30 December: launch discount, retention, new terms, cPanel | — | — | ✅ Built |
| S19 | — | Growth | Professionals directory at `/explore`, public sitemap and robots | — | — | ✅ Built |
| S20 | — | Growth | Client reviews by invitation after a won lead | — | — | ✅ Built |
| S21 | — | Growth | Request a quote from up to three professionals | — | — | ✅ Built |
| S22 | — | Growth | Invite a colleague, weekly summary | — | — | ✅ Built |

**S4 re-cut (2026-12, founder request).** The founder judged the Minimal-only look too weak to show anyone and asked for several themes plus Tawasol's own landing page. S4 therefore built the theme engine (§5.6), Minimal, Modern, Executive and a new vCard theme, the theme gallery (P2-17) and the home page from P4-12. Editor v0, theme v0 and publishing (P1-07 … P1-09) move to S5, and S5's intake and CRM work (P1-24, P1-11 … P1-14) moves to S6, so **the first real lead slips one sprint**. Later sprints lose P2-07, P2-17, P4-10 and part of P4-12, which pays most of it back; the only net addition is the vCard theme. Rows S6 … S15 are re-cut at Gate A.

**Builder re-cut (2026-12-28, founder request).** After seeing the themes, the founder asked for a builder that owners can really shape, plus interactive form sections. Decisions D15–D17 in the plan.

- **The look:** four layers: theme, site style, section variant, section tone. Sections are reordered with up/down buttons.
- **Content:** images, captions and galleries, through a per-website media library.
- **Sections and themes:** 11 more section types, and an original **Tech** theme with its preset.
- **Interactive forms:** contact, call-back, service request, consultation and WhatsApp, with up to 5 custom questions per form. Book Appointment stays in Phase 3 (S13), on the same form framework.

**What moved:**
- The builder takes S5–S6 (P1-25 … P1-38).
- Publishing and intake move to S7, the inbox and the forms to S8 (P1-39 … P1-45), and the alpha work to S9.
- Phase 2 and Phase 4 get shorter, because P2-01, P2-03, P2-05, P2-06, P2-08 and P2-14 were partly or fully pulled into Phase 1, and P2-07, P2-17, P4-10 and P4-12 were done in S4.

**Net effect:**
- 15 → 17 sprints.
- Alpha ≈ week 13 → 19.
- Beta wave 1 ≈ week 21 → 25.
- Paid launch ≈ week 31 → 35.

Phase totals match §2: P0 20, P1 ≈72.5, P2 ≈29.5, P3 ≈25, P4 ≈21 dev-days (≈168 in all). Remaining after S4: 13 sprints, 85 tickets, ≈129 dev-days. S15 straddles two phases on purpose: the gateway work (P4-02, L) starts before Gate B so that its external approval lead time does not block S16.

**Founder work per sprint** (Track V, §3) runs in parallel and is listed on the board in the "waiting for you" column. The items that block development are: hosting decision before S2 can close (ADR-005 → P0-13), external accounts before S7 (P0-15: domains, Telegram bots, Turnstile, email provider), the gateway decision before S15 (D8 → P4-01), and the legal review before S17 (P4-11).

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
