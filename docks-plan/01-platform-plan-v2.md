# Tawasol — Unified Professional Platform
## Product Blueprint & Development Plan — v2

**Product promise:** Create your professional presence. Manage your clients. Grow your business.
**Arabic promise (draft):** أنشئ حضورك المهني. أدِر عملاءك. نمِّ أعمالك.

| | |
|---|---|
| **Version** | 2.2 — 2026-12-28 (v2.1 + the builder re-cut: five original themes, a larger section library, look layers and interactive forms) |
| **Supersedes** | v1: [unified-professional-platform-plan.md](unified-professional-platform-plan.md) (kept unchanged for reference) |
| **Evaluation of v1 → v2** | [00-plan-evaluation.md](00-plan-evaluation.md) |
| **Execution detail (phases, tickets, estimates)** | [02-implementation-roadmap.md](02-implementation-roadmap.md) |
| **Architecture starting point** | Laravel 13 Modular Monolith (repo is a fresh Laravel 13 / PHP 8.3 / Pest 4 / Tailwind 4 skeleton) |
| **Primary product model** | Workspace → Multiple Websites → Shared Business Management |

> **What changed from v1, in one paragraph:** v1's product principles are kept. v2 fixes the roadmap so that Phase 1 delivers the full core loop (publish → lead → CRM → alert), which v1 itself named the most important milestone. It also adds Arabic-first/RTL support, makes email the default notification channel, replaces the Leads/Customers split with a Contact + Lead + Submission model, and adds draft/publish snapshots, spam and abuse protection, a concrete tenancy design, stack decisions, success metrics with go/no-go gates, and a ticket-level roadmap.
>
> **v2.1:** the owner confirmed the market (Egypt, Arabic-first), a per-website language choice (Arabic, English or both), the segment (freelancers & consultants, then doctors, lawyers and accountants), Laravel Blade as the UI stack, SQLite locally with MySQL in production, editable SEO for every website, and a theme gallery. Appointment requests ("Book appointment") were added in Phase 3.
>
> **v2.2:** after seeing the first themes, the owner asked for a builder clients can really shape. Each client:
>
> - picks a theme and the sections they want;
> - fills in text and images (single images, images with captions, galleries);
> - changes the look on four layers (D15);
> - gets interactive form sections: contact, call-back, service request, consultation, WhatsApp. Each form takes up to 5 custom questions, and appointment booking comes later on the same forms (D16).
>
> **Themes are original designs only (D17).**
>
> **What changes:**
>
> - **Five themes:** Minimal, Modern, Executive, vCard, and the new Tech.
> - **Section library:** grows from 5 to 16 types.
> - **Editor:** the three-panel editor moves into Phase 1.
> - **Calendar:**
>   - the alpha moves to about week 19
>   - the paid launch moves to about week 35 (17 sprints instead of 15)
>   - Phase 2 and Phase 4 get shorter, because part of their work is done earlier

---

## 0. Assumptions & Decisions

### 0.1 Working assumptions

| # | Assumption | Status | Notes |
|---|---|---|---|
| A1 | **Market:** Egypt first, then the wider Arabic-speaking region. Product is **Arabic-first, English fully supported**. Each website can be Arabic only, English only, or both. | **Confirmed** by the owner | §10 |
| A2 | **Team:** 1 full-time developer (AI-assisted) plus the founder doing product, design and interviews. | **Confirmed:** one developer | All estimates assume this. Two developers would mean a ≈ 35–40% shorter calendar |
| A3 | **Segment:** independent professionals selling services. Freelancers & consultants first; doctors, lawyers and accountants as the second wave. The site works as a portfolio, CV or professional site; "Book appointment" appears when the owner enables appointments. | **Confirmed** (broadened) | §2 |
| A4 | **Stack:** Laravel 13 + **Blade** (layouts, partials, components), Laravel Fortify for auth, Alpine.js for small interactions, Tailwind 4; **SQLite locally, MySQL 8 in CI/staging/production**; Pest 4. | **Confirmed** | §12.1 |

### 0.2 Decision log

Status values: **Proposed** (my recommendation, awaiting your confirmation), **Accepted**, **Rejected**. Accepted decisions get a short ADR in `docks-plan/adr/`.

| # | Decision | Recommendation | Alternatives | Needed by | Status |
|---|---|---|---|---|---|
| D1 | Initial customer segment | **Wave 1:** freelancers & independent consultants selling services. **Wave 2:** doctors, lawyers and accountants. The website works as a portfolio, CV or professional site, plus CRM | Marketing still targets 1–2 professions at a time | Done | **Accepted** |
| D2 | Languages | Arabic-first + English, RTL from day 1. **Each website: Arabic only, English only, or both** (owner's choice). The dashboard language is set separately per user | — | Done | **Accepted** |
| D3 | UI stack | **Laravel Blade for now:** shared layouts (dashboard, auth, admin, public sites), partials and Blade components; Laravel Fortify for auth; **Alpine.js** for small interactions (tabs, live preview, modals). The editor reorders sections with up/down buttons (D15); SortableJS is added only if the P3-02 pipeline board keeps drag-and-drop, with approval at that point | Livewire or Filament can be added later if needed | Done | **Accepted** |
| D4 | Database | **SQLite locally; MySQL 8 in CI, staging and production.** CI runs the tests on MySQL to catch engine differences (§12.1) | MySQL locally too (Laragon), if differences start causing bugs | Done | **Accepted** (modified) |
| D5 | Public website addresses | `{slug}.<sites-domain>` on a **separate registrable domain** from the dashboard `<app-domain>` | Path-based `<app-domain>/{slug}` (simpler, weaker isolation and SEO) | Phase 0 (buy domains) | Proposed |
| D6 | Hosting | Laravel Forge + one VPS (or Laravel Cloud), Cloudflare DNS + wildcard TLS, S3-compatible storage (e.g., Cloudflare R2), transactional email provider | Shared hosting (not suitable for queues/wildcards) | Phase 0 | Proposed |
| D7 | Notification channels for MVP | **Email (default, always available) + Telegram (optional)**; WhatsApp only if interviews show strong demand | Telegram only (v1) | Gate A | Proposed |
| D8 | Payment gateway | Decided by the legal entity's country. Egypt entity → a local gateway (e.g., Paymob, Kashier, Fawry). Foreign entity → Paddle or Stripe. Always behind a `PaymentGateway` interface | — | Before Phase 4 | Open |
| D9 | Website structure in MVP | **One-page websites** with anchor navigation; data model supports multi-page from day 1 | Multi-page in MVP (larger editor scope) | Phase 1 | Proposed |
| D10 | Profile data on live sites | **Live-bound:** profile & service changes appear on all websites without republishing; layout/text changes require Publish | Snapshot everything (consistent but users must republish every site) | Phase 1 | Proposed |
| D11 | Product name & domains | Keep "Tawasol"; check domain + trademark availability before buying | — | Phase 0 | Open |
| D12 | Appointments ("Book appointment") | Two steps: **appointment requests** in Phase 3 (visitor picks a service and a preferred day/time; owner confirms), then **slot-based booking** with availability in Phase 5. The button and section appear only when the owner enables appointments | Full booking in the MVP (+4–5 weeks) | Phase 3 | Proposed |
| D13 | SEO | Every website gets SEO generated automatically from the profile; the owner can edit all of it per page and per language (§5.10) | — | Done | **Accepted** |
| D14 | Themes | The owner picks a design from a gallery of available **Themes** and customizes colors and fonts (§5.2, §5.6) | — | Done | **Accepted** |
| D15 | Look layers | Four layers: **theme** (per site), **style** (palette or custom colours with an AA check, font pair, radius; per site, kept per theme), **variant** (layout of one section), **tone** (section background: default, alt, inverted, brand). Content never depends on the theme. Sections are reordered with up/down buttons | Free design controls per section (Elementor-style) | Done | **Accepted** |
| D16 | Interactive forms | One form framework for every form section. **S8:** Contact, Call-back, Service request, Consultation and WhatsApp. **Phase 3:** Book Appointment. The owner shows or hides the standard fields and adds **up to 5 custom questions** per form. Every request goes through Intake to the leads inbox (§6.2) | Fixed fields only | Done | **Accepted** |
| D17 | Theme sources | Themes are **original designs**, built on the theme engine. No paid or third-party templates (ThemeForest licences forbid use in a site builder) and no copies of their markup, CSS or images. A template may inspire a genre, never a copy | Licensing templates with builder rights | Done | **Accepted** |

---

## 1. Product Vision

Build one platform that lets professionals create and manage one or more professional websites, and manage the business activity those websites generate (inquiries, clients, follow-ups, later bookings) from a single dashboard.

The platform can eventually serve developers, designers, freelancers, consultants, trainers/coaches, job seekers, small professional businesses and content creators — **but it launches for one segment (§2)** and expands through presets once the core loop is proven.

### 1.1 Positioning (hypothesis)

> For **independent professionals in Egypt and the Arab region who sell their services**, Tawasol is the fastest way to **publish a credible professional website and turn every inquiry into a tracked client**: in Arabic, from your phone, with instant alerts. General website builders treat CRM as secondary, and generic CRMs give you no web presence. Tawasol connects **presence → inquiry → follow-up** in one flow.

### 1.2 Differentiation hypotheses — to be validated, not assumed

1. **One profile, many websites:** update your experience once and every site reflects it.
2. **Inquiry-to-client loop built in:** every form submission lands in a simple pipeline with follow-up reminders.
3. **Arabic-native templates:** RTL-correct typography and layouts, not mirrored afterthoughts.
4. **Alerts where users already are:** Telegram now; WhatsApp if validated.
5. **Local pricing and payment methods** (local currency, wallets, kiosk payments where the gateway supports them).

Caution: established builders already offer Arabic/RTL and basic contact management. The differentiation has to come from **focus and the quality of the loop**, not from a feature list. Validate with a competitor teardown (roadmap Track V).

### 1.3 North Star Metric

**Active Lead Workspaces:** workspaces that received **and acted on** (status change, note or follow-up) at least one lead in the last 30 days.

This captures the whole promise: a published site, real inquiries, and the owner managing them.

---

## 2. Target Customer

### 2.1 Initial segment (D1 — accepted)

**Independent professionals who sell services, Egypt first, in two waves:**
- **Wave 1 (alpha and first beta):** freelancers and consultants, such as designers, developers, marketers, translators, trainers and coaches.
- **Wave 2 (from Phase 3):** licensed professionals: **doctors, lawyers and accountants**. They need a location, working hours and "Book appointment" from day one, so they join once appointment requests ship (§7.3).

Depending on the preset, the website works as a **portfolio, a CV/resume or a professional site**. When the owner enables appointments, a **"Book appointment" (احجز موعدك)** button and section appear.

Why service sellers first:
- The product's distinctive value is **lead → client**. Service sellers feel that pain every week. Job seekers mostly need a CV page and rarely a CRM, and the CV preset still serves them.
- Service sellers can tie the product to revenue, so they are more likely to pay.

Focus advice: the product supports all these professions through presets, but **marketing, interviews and launch messaging should still target 1–2 professions at a time**. A message written for everyone resonates with no one.

### 2.2 Jobs to be done

1. *When a prospect asks about my work,* I want to send one link that looks professional *so I win their trust quickly.*
2. *When inquiries arrive from my site, WhatsApp and social media,* I want them in one list *so none is forgotten.*
3. *When I'm away from my laptop,* I want to know immediately about a new inquiry *so I reply before a competitor does.*
4. *When a prospect goes quiet,* I want to be reminded to follow up *so I don't lose the deal.*
5. *When a client or patient wants to book,* I want them to request an appointment from my site *so I don't spend the day on calls arranging times.*

### 2.3 Other segments (enabled by presets, not by new architecture)

- Job seekers / employees → "Professional CV" preset (Phase 2, available from the beta)
- Trainers & coaches → appointment requests (Phase 3), then slot booking (Phase 5)
- Clinics and small professional firms → Team members (Phase 6)
- Content creators → "Link-in-bio" preset (Phase 6)

---

## 3. Core Product Principles

Kept from v1:

1. **Workspace is not a Website.** A Workspace owns business data and can contain multiple independent Websites, according to the subscription.
2. **Professional Profile is not a Website.** Professional information is stored independently from its presentation and reused across Websites.
3. **CRM is a core feature.** Every professional can collect and manage leads without using bookings.
4. **Booking is optional.** The "Book appointment" button appears on a website only when the owner enables appointments.
5. **Telegram is an optional notification channel.**
6. **The Website Builder is schema-driven.** No arbitrary user HTML, JavaScript or CSS is ever executed.
7. **Start with a Modular Monolith.** No microservices or Kubernetes before usage justifies them.

New in v2:

8. **Arabic-first, bilingual by design.** Every screen, template, email and message works in RTL Arabic and LTR English from the first commit. Retrofitting RTL and translatable content later costs far more than building them in now.
9. **Never lose a lead.** A visitor's submission is stored before anything else happens. Notification failures, spam checks, plan limits and expired subscriptions never block or delete a lead.
10. **Draft is not Live.** Editing never changes the public website until the owner presses Publish. Every publish creates a restorable version.
11. **One intake path.** Contact forms, service inquiries, booking requests and manual entries all go through the same CRM intake action, so attribution, deduplication, spam handling and notifications behave the same everywhere.
12. **Owner experience is mobile-first.** Owners manage inquiries from their phones; the leads inbox must work well on a small screen.
13. **Build in vertical slices.** Each phase delivers a usable end-to-end path, not a finished layer.
14. **Fail closed on tenancy.** If the current Workspace is unknown, queries return nothing or throw; they never fall back to "all data".

---

## 4. Product Structure

### 4.1 Workspace

The main business container owned by a user. It holds:
- Settings: name, **default locale, timezone** (default `Africa/Cairo`), **country**, currency
- Members: owner only in MVP; the `workspace_members` table exists from day 1 so teams can be added later without a migration of ownership logic
- Websites (count limited by plan)
- Shared CRM: Contacts, Leads, Notes, Activities, Tags
- Services catalog
- Follow-ups and appointment requests (MVP); Calendar, Tasks and slot-based Booking (later)
- Notification channels: Email (default), Telegram (optional)
- Plan, subscription and usage

### 4.2 Websites

A Workspace can contain multiple Websites (the data model supports many from day 1; the plan limits how many). Each Website has its own:
- Name and slug (subdomain)
- Preset, template and theme
- **Language mode**, chosen by the owner: Arabic only, English only, or Arabic + English (one language from Phase 1, both from Phase 2)
- Pages and sections (MVP: one page with anchor navigation, D9)
- Navigation and footer
- SEO and social-sharing settings
- Contact and lead-capture settings (form fields, auto-reply, WhatsApp button)
- Appointments on/off: when on, a "Book appointment" button and section appear (Phase 3)
- Status lifecycle: `draft → published ⇄ unpublished`, plus `suspended` (set by platform admin only)
- Published version history

Every lead and booking keeps its source Website, page, section, service and campaign parameters when available.

### 4.3 Shared Professional Profile

- **One profile per Workspace in MVP** (multiple profiles for agencies come later).
- Translatable fields per locale: name, headline, biography, location.
- Collections: experience, education, skills, projects (with media), certifications, social links.
- Websites **choose which items to show and how to arrange them** through section bindings (§5.7).
- Profile changes are **live** on published sites (D10): "update once, every site updates".

### 4.4 Business Management (Workspace-level modules)

CRM (contacts, leads, pipeline, notes, activities, tags) · Follow-ups · Services catalog · Notifications · Site analytics (basic) · later: Calendar, Tasks, Booking, advanced analytics.

### 4.5 Platform back-office (new)

An internal admin panel for platform staff, separate from customer dashboards:
- Look up users, workspaces and websites
- **Suspend or unsuspend websites** (abuse), review abuse reports
- View failed jobs and notification failures
- Manage plans and manually grant or extend subscriptions (needed for offline or manual payments)

---

## 5. Website Builder

### 5.1 Presets

A preset is a starting configuration: default sections and order, demo copy in Arabic and English, a suggested template, and suggested services.

| Preset | Phase |
|---|---|
| Freelancer Website | 1 |
| Tech / IT services (Tech theme: features, stats, portfolio, testimonials, logos, FAQ, CTA) | 1 (S6) |
| Consultant Website | 2 |
| Personal Portfolio | 2 |
| Professional CV / Resume (with "Download CV") | 2 |
| Custom (blank) | 2 |
| Doctor / Clinic | 3 |
| Lawyer / Law office | 3 |
| Accountant | 3 |
| Trainer / Coach | 3 (appointment requests), 5 (slots) |
| Business Profile | 6 |
| Link-in-bio page | 6 |

### 5.2 Templates

A template is **not** a fixed HTML page and is **not** stored in the database. Templates are **defined in code** as a registry entry plus Blade components, version-controlled and tested. Each template defines:
- A manifest: key, name, supported sections, supported variants per section, and the default page structure per preset
- Default theme tokens (colors, font pair, radius, spacing)
- Blade components per section type and variant
- One compiled CSS bundle (Tailwind) that reads theme values from CSS custom properties

Themes (v2.2):

| Theme | Style | For | Status |
|---|---|---|---|
| **Minimal** | calm, clean | any profession | done (S4) |
| **Modern** | dark, bold, gradients | designers, developers, creators | done (S4) |
| **Executive** | navy and gold, serif headings | consultants, lawyers, accountants, doctors | done (S4) |
| **vCard** | personal card, tabs | CV and portfolio | done (S4) |
| **Tech** | navy, blue and cyan; split hero; counters; portfolio | IT services, agencies, developers | S6 |

Every theme covers every section. Sections that a theme does not restyle use the shared section views, styled by the theme's tokens (§5.6). All themes are original designs (D17).

**In the product UI, templates are called "Themes" (الثيمات)** (D14). The owner opens a **theme gallery**, previews each theme with their own content, and applies it with one click. Switching themes never loses content. The owner then customizes colors, fonts and other options on top (§5.6). Some themes can be marked premium (`templates.premium`).

Template code must stay **backward compatible** with stored section content. A breaking change goes through a content migrator keyed by `schema_version` (§5.7).

### 5.3 Section Library

Sections fall into four **binding categories**, which decide where their data comes from:

| Category | Data source | Sections |
|---|---|---|
| Content | Text and media stored on the section itself | Hero, About, Features, Stats, Gallery, Portfolio, Testimonials, Logos, FAQ, CTA, Custom Content, Process, Team |
| Profile-bound | Professional Profile (live) | Experience, Education, Skills, Projects, Certifications, Social Links, Location & Working Hours |
| Catalog-bound | Services catalog (live) | Services, Pricing |
| Form | Writes into CRM intake (§6.2) | Contact, Call-back, Service request, Consultation, WhatsApp (click-to-chat, no form), Book Appointment |

Release plan (v2.2):

| When | Sections |
|---|---|
| Phase 1, S3 (done) | Hero, About, Services, Contact, Social Links/Footer (one variant each) |
| Phase 1, S6 | Features, Stats, Gallery (grid, masonry, carousel), Portfolio, Testimonials, Logos, FAQ, CTA; second variants for Hero (split, cover), About (with image) and Services (icons) |
| Phase 1, S8 | Contact (form + details), Call-back, Service request (with a steps variant), Consultation, WhatsApp section and floating button, custom questions |
| Phase 2 | Experience, Education, Skills, Projects, Certifications, Pricing, Custom Content, Process, Team, hero slider; "Download CV" button option on Hero/About |
| Phase 3 | Location & Working Hours (address, map link, hours; several locations allowed), Book Appointment (requests, on the form framework) |
| Phase 5 | Book Appointment upgraded to live available slots |

"About" may optionally bind to the profile biography.

### 5.4 Section Controls (unchanged from v1)

Add, remove, duplicate, hide/show, reorder (up/down buttons), edit content, choose a layout **variant**, choose a background **tone** (default, alt, inverted, brand), and choose whether the section appears in the site menu (D15). Spacing and alignment options come later, only if users ask for them.

Examples of variants: Projects (Grid, Masonry, List) · Services (Cards, Pricing, List) · Hero (Split, Centered, Image Background).

### 5.5 Editor Experience

The layout from v1 is kept: **left panel** for sections and ordering, **center** for a live responsive preview, **right panel** for the selected section or theme settings.

Delivered in two steps (v2.2):

**Editor v0 (Phase 1, S5–S6).** On mobile the three panels become tabs.
- **Section list:** add (pick a type, then a variant), duplicate, remove, hide/show, and move up/down.
- **Settings panel:** generated from the section schema. Shared fields appear once and translated fields sit in language tabs.
- **Images:** an image picker with drag-and-drop upload and the website's media library; galleries take bulk uploads and a caption per language.
- **Look:** a variant and tone picker.
- **Saving:** autosave plus a Save button, errors shown per field, and an unsaved-changes guard.
- **Preview:** reloads and scrolls to the edited section after each save.

**Editor v1 (Phase 2).**
- A live preview before saving.
- A device toggle (mobile, tablet, desktop).
- Undo of the last change.

Keep the editor predictable: no free positioning and no unrestricted CSS controls in the first releases.

### 5.6 Theme System

Per website, as **validated tokens only**:
- Color palette: curated palettes plus custom colors, with a WCAG AA **contrast check** that warns on low contrast
- Font pair from a curated list that **supports both Arabic and Latin** (for example IBM Plex Sans Arabic + IBM Plex Sans, Cairo, Tajawal, Noto Kufi Arabic), self-hosted WOFF2
- Corner radius, spacing scale, button style
- Navigation and footer options
- Light/dark mode where the template supports it

**Technical constraint:** Tailwind compiles CSS at build time, so user-chosen values cannot become Tailwind classes at runtime. Templates are compiled once and themed through CSS custom properties:

```css
/* resources/css/sites/minimal.css — one Vite entry per template */
@import "tailwindcss";
@theme inline {
  --color-primary: var(--site-primary);
  --color-surface: var(--site-surface);
  --font-sans: var(--site-font-body);
}
```

The renderer prints `:root { --site-primary: #0F766E; ... }` from **validated** theme values only: hex colors, known font keys, enumerated sizes. Nothing the user types is ever printed into CSS raw, which prevents CSS injection.

**v2.2 additions:**
- **Style overrides:** the owner's overrides are stored in `websites.theme`, **keyed by theme**, so switching back to a theme restores its style. They pass the same validation as the theme's own tokens.
- **Tones:** a section's tone re-maps the theme's CSS variables on that section's wrapper:
  - alt: the surface colour;
  - inverted: the ink colour as background, with page-coloured text;
  - brand: the primary colour with on-primary text.
  
  Tone values come from the validated tokens, so every section view works in every tone without extra classes.
- **Shared section views:** shared views live in `resources/views/sites/sections/{type}/{variant}` and use only tokens. A theme overrides a section by adding `sites/themes/{theme}/sections/{type}/{variant}`. The renderer tries the theme's view first, then the shared one, so a new section type works in every theme on day one.

### 5.7 Technical Approach — schema-driven sections

Each section type is a PHP class implementing one contract. That class drives validation, the editor form, defaults and rendering:

```php
interface SectionType
{
    public function key(): string;                    // 'services'
    public function category(): SectionCategory;      // Content | ProfileBound | CatalogBound | Form
    public function schemaVersion(): int;             // bump on breaking content changes
    /** @return array<string, Field> editable fields; generates the editor panel */
    public function fields(): array;
    /** @return array<string, mixed> Laravel validation rules for one locale's content */
    public function rules(): array;
    /** @return list<string> e.g. ['cards', 'list'] */
    public function variants(): array;
    public function defaults(string $locale, string $presetKey): array;
}
```

Each stored section record has `type`, `variant`, `schema_version`, `content` (per locale), `binding`, `settings`, `is_visible` and `sort_order`:

```json
{
  "type": "services",
  "variant": "cards",
  "schema_version": 1,
  "is_visible": true,
  "sort_order": 30,
  "content": {
    "ar": { "title": "خدماتي", "subtitle": "حلول مصممة لاحتياجك" },
    "en": { "title": "My services", "subtitle": "Solutions tailored to you" }
  },
  "binding": { "source": "catalog.services", "ids": ["01JH6Z..."], "limit": 6 },
  "settings": { "tone": "alt", "in_menu": true }
}
```

Rules:
- The renderer maps `(template, type, variant)` to a **trusted Blade component**. Unknown types or variants are skipped and logged, never rendered raw.
- Rich text (Custom Content, About) is sanitized against an **allowlist** (HTML Purifier or equivalent) on save **and** escaped on output.
- Professional content stays separate from presentation: a project record never contains layout rules (v1 rule, kept).
- **Shared and translated fields (v2.2):** text, captions and alt text are stored per language. Images, toggles, numbers, icons and link URLs are shared: entered once, then copied into every language on save.
- **Repeaters:** items keep the same count and order in every language, and each item has a stable id.
- **Image fields** store the uuid of an image in **this website's** media library. Validation rejects any other uuid, and the renderer loads all of a page's images in one query.

### 5.8 Draft, Publish & Versions (new)

- The editor always edits the **draft** (rows in `website_pages` / `page_sections`).
- **Publish** runs pre-publish checks (required fields present for each enabled locale, a contact method configured, slug valid, owner email verified), then writes a **snapshot**: one JSON document of theme, settings, pages and sections, stored in `website_versions`. The website's `published_version_id` then points to it.
- The public site renders **only** the published snapshot plus live profile and catalog bindings (D10).
- **Unpublish** keeps everything and simply stops serving the site.
- **Restore a previous version** (later) copies a snapshot back into the draft.

### 5.9 Public Delivery (new)

- **Addresses:** `{slug}.<sites-domain>` (D5). Slugs are lowercase ASCII `[a-z0-9-]`, 3–40 characters, unique, with a **reserved list** (`www`, `app`, `api`, `admin`, `mail`, `help`, `status`, brand terms…).
- **Why a separate domain:** user content never shares cookies or origin with the dashboard, and if a user hosts abusive content, the dashboard domain's reputation isn't blocklisted with it.
- **Stateless:** the public route group has no sessions, no cookies and no CSRF middleware, so pages can be fully cached. Forms are protected differently (§6.2).
- **Caching:** rendered HTML is cached per `(website, published_version, locale, page, workspace_content_version)`. `workspace_content_version` increments whenever profile or catalog data changes, which keeps live bindings correct without manual purges. A CDN can be added later.
- **Preview:** the editor preview is served on `<app-domain>`, authenticated, `noindex`, inside a sandboxed iframe.
- **Local development:** browsers resolve `*.localhost` to 127.0.0.1, so `http://ahmed.localhost:8000` works with `php artisan serve` without editing the hosts file.
- **Custom domains** come in Phase 6 (e.g., Cloudflare for SaaS or Caddy on-demand TLS).

### 5.10 SEO (D13: ready by default, editable by the owner)

Every website is SEO-ready as soon as it is created, and the owner can change everything.

**Generated automatically (per language):**
- Site title: `{name} — {headline}`; description from the first ~155 characters of the bio
- Open Graph / social share image: the owner's uploaded image, or a theme-colored default
- Favicon from the avatar or initials
- Structured data (JSON-LD) built from the profile and typed by preset: `Person` + `ProfessionalService` by default, `Physician` for doctors, `Attorney` for lawyers, `AccountingService` for accountants
- `sitemap.xml`, `robots.txt`, canonical URLs, `hreflang` when the site uses both languages, `noindex` for unpublished sites and previews

**Editable by the owner:**
- Site level: title, description, social image, favicon, an "allow search engines to index this site" toggle, and the Google Search Console verification code (a validated meta-tag value)
- Page level: overrides for title, description and social image
- Every field per language, with length counters and warnings
- A **Google result preview** and a **social share preview** while editing

**Release:** Phase 1 ships the auto defaults plus editing of the site title, description, social image and indexing toggle. Phase 2 adds page-level overrides, the previews, sitemap, robots, hreflang, typed JSON-LD and the Search Console field.

**Technical note:** GD and Imagick don't shape Arabic text (the letters render disconnected), so social images with generated Arabic text need a shaping library or a headless-browser renderer. Until then, the default image contains no text.

### 5.11 Accessibility & Performance Budgets

- Templates: semantic HTML, keyboard navigable, alt-text fields for every image, WCAG AA contrast.
- Budgets per template on mobile: **Lighthouse Performance ≥ 90, LCP < 2.5 s, CLS < 0.1, ≤ 150 KB CSS+JS** (excluding images).
- Images: resized and converted (WebP), lazy-loaded below the fold, explicit dimensions.

### 5.12 Getting traffic to user sites (new)

A website without visitors produces no leads, and then the core loop fails even though the product works. Cheap mitigations:
- **Share kit:** copy link, **QR code** (for business cards and events), ready-made WhatsApp/Telegram share text
- **WhatsApp click-to-chat button** (floating or in the Contact section), with clicks tracked as "contact intent" events
- Good default OG images, so links look professional when shared on social media
- Basic SEO (§5.10)

---

## 6. CRM

CRM is a core Workspace feature, not a Booking dependency (v1, kept).

### 6.1 Data model: Submission → Contact → Lead (changed)

v1 had separate `customers` and `leads` tables. That forces data copying on conversion and makes deduplication hard. v2 uses:

- **Form Submission:** the raw, immutable record of what a visitor sent: payload, source, spam verdict. Always stored first ("Never lose a lead").
- **Contact:** the *person*, deduplicated per Workspace by normalized email or E.164 phone. `lifecycle_stage`: `lead` or `customer`.
- **Lead:** an *inquiry or opportunity* from a contact, with pipeline status, source attribution, value and follow-up date. One contact can have many leads over time.

When a lead is marked **Won**, its contact becomes a `customer`. Nothing is copied.

```
Visitor form ─► form_submissions ─(clean)─► contacts (find or create) ─► leads ─► LeadCreated
                      │                                                      │
                      └─(spam)─► Spam folder (no notification)               └─► Notifications, Activities
```

### 6.2 Intake pipeline

1. A visitor posts the form to `<sites-domain>` (stateless endpoint).
2. **Anti-spam gate:** honeypot field, minimum fill time (signed form token with issue time), Cloudflare Turnstile, rate limits per IP hash and per website, payload size limit.
3. Validate against the form's schema and normalize email and phone (E.164, default region from the workspace country).
4. In one short DB transaction: store `form_submissions`, compute the spam verdict, and if clean, find or create the contact, create the lead and record an activity.
5. `LeadCreated` is dispatched **after commit** (`ShouldDispatchAfterCommit`), so listeners never see uncommitted data.
6. Return a localized thank-you message. Optional auto-reply email to the visitor (Phase 3).

The **Sites** module owns the public endpoint and form schemas. It hands a DTO to the CRM module's public `Intake` contract. Appointment requests (Phase 3), slot booking (Phase 5) and manual creation use the same contract (Principle 11).

**Form sections (v2.2, D16).** Every form section declares a `form_type`: `contact`, `callback`, `service_request`, `consultation`, and later `appointment`.

**Standard visitor fields:**
- name, phone, email, message, company, consent;
- service (from the catalog), budget ranges, timeline, preferred contact method, preferred day with a time window.

**What the owner can change:**
- Show or hide each standard field, and make it required. Name is always required, and phone or email must stay required.
- Add up to **5 custom questions**: short text, long text, choice, date or yes/no. Labels and options are set per language, and each question has a stable id.

**How a submission is handled:**
- The endpoint builds its validation from the section's schema **in the published snapshot**, never from the request.
- `form_submissions` keeps the answers together with **a copy of each label as it was at submit time**, so the inbox stays readable after the owner edits the form.
- The lead carries `form_type`. The inbox and the alerts show it as a badge, with quick call and WhatsApp actions.

### 6.3 Lead sources & attribution

Kept from v1: `website_id`, `page_id`, `service_id`, `campaign_source`, `campaign_medium`, `campaign_name`.
Added: `section_id`, `origin` (`form`, `manual`, `appointment`, `booking`, `import`), `referrer`, `locale`.

### 6.4 Pipeline

`New → Contacted → Qualified → Proposal Sent → Won / Lost` (kept from v1).
- Moving to **Lost** asks for an optional lost reason; moving to **Won** asks for an optional value.
- Every status change writes an activity. `status_changed_at` supports the "acted on within 48h" metric.
- Custom pipelines come later, only if users ask for them.

### 6.5 Capabilities by phase

| Phase | Capabilities |
|---|---|
| 1 | Contacts and leads from forms, deduplication, leads inbox (list, detail, status change), mobile-friendly |
| 3 | Pipeline board, filters and search, contact page with timeline, notes, **follow-up dates with reminders**, manual creation, tags, spam folder, lost reasons and won value, CSV export |
| 5 | Full tasks, calendar, customer files (private storage, signed URLs) |

Follow-ups start as a single `next_follow_up_at` on a lead with reminders. This delivers the "follow up" step of the core loop without building a full Tasks module early.

### 6.6 Data ownership (kept from v1)

CRM records belong to the Workspace, never to a single Website. Do not create a separate CRM per Website.

---

## 7. Services, Follow-ups, Calendar & Booking

### 7.1 Services catalog (moved earlier: Phase 1)

v1 placed Services in Phase 4, but the Services section and the `service_id` lead attribution are needed from Phase 1. The basic catalog therefore ships in Phase 1: name, summary, description (translatable), price type (`fixed`, `starting_at`, `hourly`, `on_request`, `hidden`), amount, currency, active flag and order. `duration_minutes` and `bookable` are added in Phase 5.

### 7.2 Follow-ups → Tasks → Calendar

Phase 3: follow-up dates on leads plus "Today / Overdue" lists and reminders. Phase 5: full tasks (due dates, reminders, linked to contacts and leads) and a calendar view. Timestamps are stored in UTC, with the relevant timezone kept for display and scheduling (v1, kept).

### 7.3 Appointment requests: "Book appointment" (Phase 3, D12)

The owner switches appointments on per website. A **"Book appointment" (احجز موعدك)** button then appears in the header, and the Book Appointment section becomes available. The section is built on the same form framework as the other form sections (§6.2, D16), so custom questions and field settings work here too. There is no availability engine yet:

1. The visitor picks a service (optional), a preferred day and a time preference (morning / afternoon / evening, or a specific time), and enters a name, a phone number (required) and an email (optional).
2. The request goes through the **same Intake contract**. It creates or links a contact, creates a lead with `origin = appointment`, and creates an `appointments` row with status `requested`.
3. The owner is notified (`appointment.requested`).
4. The owner **confirms** with a final date and time (status `confirmed`), proposes another time, or declines. The confirmation can go by email (with an `.ics` file) or through a **pre-filled WhatsApp link** to the visitor's number, which is free and needs no API.
5. The dashboard shows an **Upcoming appointments** list. Later statuses are `completed`, `no_show` and `cancelled`.

The owner sets working hours on their Location (§5.3), and the form uses them to block days when the owner is closed.

**Medical safeguards:** in the Doctor preset, the form has no free-text "symptoms" field by default, the notes field asks visitors not to include medical details, and Telegram messages show only the name and the requested time (§13).

### 7.4 Slot-based Booking (Phase 5, gated by Gate C)

This upgrades appointment requests to real availability. The workflow is unchanged from v1: select service → select an available slot → submit details → booking request → CRM contact/lead via the same Intake contract → owner approves or rejects (or auto-confirm) → confirmed booking becomes a calendar event → notifications.

Concurrency, made specific:
- Re-check availability on the server **inside a transaction** with `SELECT … FOR UPDATE` on the owner's schedule row, and add a **unique constraint** on `(workspace_id, resource, starts_at)` for confirmed or held bookings as a backstop.
- Short **slot holds** (for example 10 minutes) while the visitor completes the form.
- Row locks need MySQL. SQLite ignores `lockForUpdate`, so the booking concurrency tests run only on MySQL in CI (D4).
- Slots are generated in the owner's timezone and shown to the visitor in theirs.
- Confirmation emails include an `.ics` attachment.

---

## 8. Notifications

### 8.1 Channels

| Channel | Role | Phase |
|---|---|---|
| **Email** | **Default and always available.** Every owner has a verified email, so it is the guaranteed fallback. | 1 |
| **Telegram** | Optional instant alerts. Bot API messaging has no per-message fee. | 1 |
| WhatsApp | Highest regional usage, but business-initiated messages need paid, pre-approved templates and Meta Business verification. Build only if Gate A shows strong demand. | 6 (or earlier if validated) |
| Web push / PWA | Possible low-cost alternative to WhatsApp for mobile alerts. | 6 |

**Free alternative now:** the WhatsApp click-to-chat button (§5.12) lets *visitors* reach the owner on WhatsApp at no cost.

### 8.2 Event catalog

v1 listed "new lead", "new contact form submission" and "new service inquiry" as separate events. Under the single intake path they are **one event**, `lead.created`, with an `origin` and `form_type`.

| Event key | Trigger | Email default | Telegram default | Phase |
|---|---|---|---|---|
| `lead.created` | A clean lead from any website form | On | On | 1 |
| `followup.due` | A follow-up date is reached or overdue | On | On | 3 |
| `appointment.requested` | A visitor requests an appointment | On | On | 3 |
| `channel.failing` | Telegram delivery keeps failing (sent by email) | On (not optional) | — | 3 |
| `billing.renewal_due` | A prepaid period is about to end | On | On | 4 |
| `billing.payment_failed` | A recurring charge failed | On (not optional) | Off | 4 |
| `booking.requested` / `.confirmed` / `.cancelled` | Slot-booking lifecycle | On | On | 5 |
| `summary.daily` / `.weekly` | Digest of activity | Off | Off | 6 |

### 8.3 Message rules

- Concise, in the **owner's locale**, with a deep link to the record. Example (Arabic):

  > **عميل محتمل جديد — موقع Portfolio**
  > الاسم: أحمد
  > المصدر: نموذج التواصل
  > الوقت: 10:42 ص
  > [فتح العميل في لوحة التحكم]

- Never send uploaded files, passwords, payment data or full message bodies longer than a short preview.
- Per-channel privacy option: "hide contact details in Telegram".
- Escape all user-provided text for Telegram (use HTML parse mode and escape `<`, `>`, `&`), so visitor input can't inject formatting or links.

### 8.4 Telegram connection flow (kept from v1, with constraints added)

1. Owner opens **Settings → Notifications → Telegram**.
2. The platform creates a short-lived (**15 minutes**), single-use token. Only its **SHA-256 hash** is stored.
3. The dashboard shows `https://t.me/<Bot>?start=<token>`. The Telegram start parameter allows **at most 64 characters of `A–Z a–z 0–9 _ -`**, so use 32 random bytes, base64url-encoded (43 characters).
4. Owner opens the bot and presses **Start**.
5. Telegram sends an update with the chat and the `/start <token>` payload.
6. The backend validates the token (hash match, not expired, not consumed), links `chat_id` to the Workspace and user that generated it, and consumes the token.
7. The dashboard shows "Connected" (the settings page polls the status for a short time).
8. Owner chooses event types, sends a test message, and can disconnect or reconnect.

Additional handling:
- `/stop` sent to the bot → disable the channel.
- `my_chat_member` update showing the user blocked the bot, or a **403** from `sendMessage` → mark the channel `disabled` with a reason, stop sending, and tell the owner by email.
- MVP supports **private chats only** (ignore group chats).
- Use **separate bots for staging and production**.
- Local development uses a `getUpdates` polling command instead of a webhook, because webhooks need a public HTTPS URL.

Reminder (v1): a bot cannot start a private conversation; the owner must press Start first.

### 8.5 Architecture

`Domain event (after commit) → Notifications listener → check preferences → create delivery rows (idempotency key) → queued job per delivery → channel driver (Mail / Telegram)`

- Do not call Telegram or the mail provider inside the visitor's request (v1 rule, kept).
- `notification_deliveries.idempotency_key = sha256(event_id + channel_id)`, with a **unique index**, so retries and duplicate events never double-send.
- Retries with exponential backoff (for example 1 min, 5 min, 30 min, 2 h), then mark `failed`. Respect Telegram rate limits (about 1 message per second per chat, about 30 per second overall).
- The CRM module emits `LeadCreated` and knows nothing about Telegram (v1, kept).

### 8.6 Tables (revised)

**`notification_channels`:** `id`, `workspace_id`, `user_id` (who connected it), `type` (`mail`, `telegram`), `status` (`pending`, `connected`, `disabled`, `failed`), `external_chat_id` (**encrypted cast**, nullable), `settings` (JSON, e.g. `hide_contact_details`), `disabled_reason`, `connected_at`, `last_failure_at`, timestamps.

**`notification_preferences`:** `id`, `workspace_id`, `channel_id`, `event_type`, `is_enabled`, timestamps. Unique `(channel_id, event_type)`.

**`notification_connection_tokens`:** `id`, `workspace_id`, `user_id`, `token_hash` (unique), `expires_at`, `consumed_at`, `created_at`.

**`notification_deliveries`:** `id`, `workspace_id`, `channel_id`, `event_type`, `notifiable_type`, `notifiable_id`, `idempotency_key` (unique), `status` (`queued`, `sent`, `failed`, `skipped`), `attempts`, `provider_message_id`, `last_error` (sanitized), `sent_at`, timestamps. **Retention:** delete after 90 days.

### 8.7 Security & reliability

Kept from v1: bot token in env or secrets only; webhook verified through the `secret_token` header (`X-Telegram-Bot-Api-Secret-Token`); HTTPS only; tokens hashed, expiring and single-use; queues with retries and failure logging; sanitized errors; no bot tokens or customer data in logs; owner can disconnect; Workspace policies on all settings.

Added: encrypted `chat_id`; idempotency keys; blocked-bot handling; output escaping; separate bots per environment; failing-channel email alert.

### 8.8 Scope by release

- **MVP (Phase 1):** email new-lead alerts; connect one Telegram private chat; test message; Telegram new-lead alert; per-event on/off; disconnect; queued delivery with retries and a failure log.
- **Phase 3:** follow-up reminders; delivery log UI with manual retry; failing-channel alert.
- **Later:** multiple recipients and team chats, per-Website routing, daily/weekly summaries, quiet hours, inline actions ("Mark as contacted"), WhatsApp, web push.

The platform must work normally if the owner never connects Telegram (v1, kept).

---

## 9. Subscription, Entitlements & Billing

### 9.1 Entitlements service

One central service (v1 principle, kept), used by policies and never by scattered `if ($plan == ...)` checks in controllers or Blade:

```php
Entitlements::for($workspace)->allows('branding.remove');      // bool
Entitlements::for($workspace)->limit('websites.max');           // int|null (null = unlimited)
Entitlements::for($workspace)->remaining('websites.published.max');
```

- **Phase 0:** plans are defined in config and the service API exists. Every limit check goes through it from the first feature.
- **Phase 4:** plans move to `plans` / `plan_features` tables, with subscriptions and real enforcement UI.

### 9.2 Entitlement keys (hypotheses; validate before pricing)

| Key | Type | Free | Pro | Business |
|---|---|---|---|---|
| `websites.max` | limit | 1 | 3 | 10 |
| `websites.published.max` | limit | 1 | 3 | 10 |
| `storage.mb` | limit | 200 | 2,048 | 10,240 |
| `templates.premium` | flag | — | ✓ | ✓ |
| `locales.multiple` (Arabic + English on one site) | flag | ✓ | ✓ | ✓ |
| `branding.remove` ("Made with Tawasol" badge) | flag | — | ✓ | ✓ |
| `notifications.telegram` | flag | ✓ | ✓ | ✓ |
| `crm.export` | flag | — | ✓ | ✓ |
| `forms.conditions` (questions asked after a certain answer, S26) | flag | — | ✓ | ✓ |
| `forms.files` (questions that take photos or PDFs, S27) | flag | — | ✓ | ✓ |
| `appointments.requests` | flag | ✓ | ✓ | ✓ |
| `booking.slots` (slot-based booking) | flag | — | ✓ | ✓ |
| `custom_domain` | flag | — | — | ✓ |
| `team.members.max` | limit | 1 | 1 | 3 |

Telegram stays in Free on purpose: alerts drive the habit loop, and they cost almost nothing to run. Bilingual sites and appointment requests are also proposed for every plan, because the owner treats them as basic choices. Revisit this only if pricing tests say otherwise.

### 9.3 Rules

- **Never limit lead capture or lead storage** (Principle 9). Limit features instead (export, templates, branding, extra websites).
- **Downgrade or expiry:** a grace period (for example 7 days), then websites over the limit are **unpublished** (the owner chooses which ones stay live). Nothing is deleted, and existing data stays readable.
- Show usage meters and upgrade prompts at the moment a limit is hit.

### 9.4 Billing models & gateways (D8)

- Gateway availability depends on where the company is registered. For example, Stripe has not historically onboarded Egypt-based businesses; verify at decision time.
- Local wallet and kiosk payments are usually **one-time, not recurring**. Billing must therefore support both:
  - **Recurring:** a tokenized card charged every period.
  - **Prepaid period:** the customer pays for 1, 3 or 12 months, the subscription runs until `current_period_end`, and renewal reminders are sent before it ends.
- Every gateway sits behind a `PaymentGateway` interface (`createCheckout`, `verifyWebhook`, `parseEvent`, `cancel`). Webhooks are verified and processed **idempotently** (unique `gateway_event_id`).
- Check tax and e-invoicing/e-receipt obligations with an accountant before charging.

### 9.5 Pricing hypotheses

Prices are not final (v1, kept). Test in interviews: local-currency pricing for Egypt, USD for international customers, an annual discount, and a free plan with the "Made with Tawasol" badge as a growth loop.

---

## 10. Localization & Market Adaptation (new)

| Area | Decision |
|---|---|
| Dashboard languages | Arabic (default) and English, switchable per user |
| Direction | `dir="rtl"`/`"ltr"` from locale. **Tailwind logical utilities only** (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`, `text-start`); a CI check rejects `ml-`, `mr-`, `pl-`, `pr-`, `left-`, `right-`, `text-left`, `text-right` in views |
| Fonts | Curated Arabic+Latin pairs, self-hosted |
| Translatable content | JSON columns per locale (e.g., `spatie/laravel-translatable`) for profile, services and section content; fallback locale; "missing translation" indicators in the editor |
| Website languages | The owner chooses per site: **Arabic only, English only, or both** (D2). Phase 1: one language. Phase 2: both, with a `/en/...` (or `/ar/...`) prefix for the second language, a language switcher and `hreflang`. The dashboard language is independent of the website language |
| Numbers & dates | Locale-aware formatting through one helper; Western digits by default (a per-site option can come later); Carbon locale for dates |
| Timezone | Stored in UTC; workspace timezone (default `Africa/Cairo`) for display and scheduling |
| Phone numbers | E.164 normalization (e.g., `propaganistas/laravel-phone`), default region from the workspace country |
| Currency | Service prices in the workspace currency (EGP by default; USD and others allowed) |
| Emails & Telegram | Localized templates, RTL emails |
| Slugs | ASCII subdomains (IDN later, if ever) |
| Support content | Help center and onboarding copy in Arabic first |

---

## 11. Data Model

### 11.1 Conventions

- Workspace-owned tables: `workspace_id` (indexed, foreign key) plus the `BelongsToWorkspace` trait (§12.5). Never trust a client-submitted `workspace_id`.
- **ULID primary keys** (`HasUlids`) on workspace-owned and public-facing tables, so IDs in URLs can't be enumerated.
- `softDeletes` on user-facing records (websites, contacts, leads, services).
- JSON columns for translatable fields and section content; columns used in queries stay relational.
- Money: integer minor units plus `currency`.
- Encrypted casts for sensitive values (Telegram `chat_id`, submission payloads).

### 11.2 Domain inventory (phase introduced)

| Domain | Tables | Phase |
|---|---|---|
| Identity & Workspace | `users` (+ `locale`, `timezone`, `current_workspace_id`), `workspaces`, `workspace_members` | 0 |
| Entitlements | config-backed in Phase 0; `plans`, `plan_features` | 0 / 4 |
| Profile | `professional_profiles`, `profile_social_links` (or JSON), `experiences`, `educations`, `skills`, `projects`, `certifications`, `locations` (address, map link, working hours) | 1 / 2 / 3 |
| Catalog | `services` | 1 |
| Sites | `websites`, `website_pages`, `page_sections`, `website_versions` | 1 |
| Sites (later) | `website_domains` | 6 |
| CRM | `form_submissions`, `contacts`, `leads`, `crm_activities` | 1 |
| CRM (depth) | `crm_notes`, `tags`, `taggables`, `contact_files` | 3 / 5 |
| Notifications | `notification_channels`, `notification_preferences`, `notification_connection_tokens`, `notification_deliveries` | 1 |
| Media | `media` (e.g., `spatie/laravel-medialibrary`) | 1 (avatar) / 2 |
| Analytics | `product_events`, `site_daily_stats`, `contact_intent_events` | 1 / 3 |
| Platform | `audit_logs`, `abuse_reports` | 1 |
| Billing | `subscriptions`, `payments`, `billing_webhook_events` | 4 |
| Planner | `tasks`, `task_reminders`, `calendar_events` | 5 |
| Booking (requests) | `appointments` | 3 |
| Booking (slots) | `booking_settings`, `availability_schedules`, `availability_exceptions`, `bookings`, `booking_holds` | 5 |

Removed from v1: `templates` and `template_sections` tables (templates live in code, §5.2), `customers` (replaced by `contacts.lifecycle_stage`), `customer_*` (renamed to `crm_*`), `calendars` (one calendar per workspace until teams exist).

### 11.3 Core tables for Phase 1

**`workspaces`:** `id` (ulid), `owner_id`, `name`, `default_locale`, `timezone`, `country`, `currency`, `settings` (json), `content_version` (int, for cache keys), timestamps, `deleted_at`.

**`workspace_members`:** `id`, `workspace_id`, `user_id`, `role` (`owner` in MVP), timestamps. Unique `(workspace_id, user_id)`.

**`websites`:** `id` (ulid), `workspace_id`, `name`, `slug` (unique), `preset_key`, `template_key`, `default_locale`, `locales` (json), `status` (`draft`, `published`, `unpublished`, `suspended`), `theme` (json), `settings` (json: contact, WhatsApp, auto-reply), `seo` (json), `published_version_id` (nullable), `published_at`, `suspended_reason`, timestamps, `deleted_at`.

**`website_pages`:** `id` (ulid), `workspace_id`, `website_id`, `key` (`home`…), `slug` (json per locale), `title` (json), `seo` (json), `sort_order`, `is_visible`, timestamps.

**`page_sections`:** `id` (ulid), `workspace_id`, `website_id`, `page_id`, `type`, `variant`, `schema_version`, `content` (json per locale), `binding` (json, nullable), `settings` (json), `is_visible`, `sort_order`, timestamps.

**`website_versions`:** `id` (ulid), `workspace_id`, `website_id`, `number`, `snapshot` (json), `published_by`, `published_at`. Unique `(website_id, number)`.

**`form_submissions`:** `id` (ulid), `workspace_id`, `website_id`, `page_id`, `section_id`, `form_type` (`contact`, `service_inquiry`, `appointment`, `booking`), `service_id`, `payload` (encrypted json), `locale`, `utm_source`, `utm_medium`, `utm_campaign`, `referrer`, `ip_hash` (salted, rotating), `user_agent`, `spam_status` (`clean`, `suspected`, `spam`), `spam_score`, `spam_reasons` (json), `lead_id` (nullable), `processed_at`, `created_at`.

**`contacts`:** `id` (ulid), `workspace_id`, `name`, `email`, `email_normalized` (index), `phone_e164` (index), `company`, `lifecycle_stage` (`lead`, `customer`), `source_website_id`, `locale`, `first_seen_at`, `last_activity_at`, `consent_at`, timestamps, `deleted_at`.

**`leads`:** `id` (ulid), `workspace_id`, `contact_id`, `origin` (`form`, `manual`, `appointment`, `booking`, `import`), `website_id`, `page_id`, `section_id`, `service_id`, `submission_id`, `status`, `message`, `value_amount`, `currency`, `lost_reason`, `next_follow_up_at` (index), `campaign_source`, `campaign_medium`, `campaign_name`, `referrer`, `status_changed_at`, `closed_at`, timestamps, `deleted_at`. Index `(workspace_id, status, created_at)`.

**`crm_activities`:** `id` (ulid), `workspace_id`, `contact_id`, `lead_id`, `type` (`submission_received`, `status_changed`, `note_added`, `follow_up_set`…), `actor_type`, `actor_id`, `properties` (json), `occurred_at`.

**`product_events`:** `id`, `workspace_id`, `user_id`, `name`, `properties` (json), `occurred_at`. Internal analytics for the metrics in §16.

**`audit_logs`:** `id`, `workspace_id`, `user_id`, `action` (`website.published`, `channel.connected`, `workspace.exported`…), `subject_type`, `subject_id`, `properties`, `ip_hash`, `created_at`.

**`appointments`** (Phase 3): `id` (ulid), `workspace_id`, `website_id`, `contact_id`, `lead_id`, `service_id`, `location_id`, `requested_date`, `requested_time_preference`, `scheduled_at` (nullable, UTC), `status` (`requested`, `confirmed`, `declined`, `cancelled`, `completed`, `no_show`), `notes` (encrypted), `confirmed_at`, timestamps. Index `(workspace_id, status, scheduled_at)`.

---

## 12. Laravel Architecture

### 12.1 Stack (D3, D4, D6)

| Layer | Choice |
|---|---|
| Framework | Laravel 13, PHP 8.3+ (already installed) |
| Owner dashboard | **Blade:** a `layouts/app` shell, partials (sidebar, topbar, flash) and a reusable UI kit of Blade components; controllers + Form Requests + Policies; Arabic by default, RTL |
| Auth | Laravel Fortify (headless backend) + our own Blade views: register, login, email verification, password reset, 2FA |
| Interactions | Alpine.js for tabs, modals, carousels, the live preview and up/down reordering (SortableJS only if the P3-02 pipeline board needs drag-and-drop) |
| Platform admin | Blade area at `/admin` with its own layout, staff only, 2FA required |
| Website editor | Blade page with Alpine: section list, schema-generated settings form, preview iframe |
| Public websites | Blade themes + Tailwind 4 (one compiled bundle per theme), stateless route group |
| Database | **SQLite locally; MySQL 8 in CI, staging and production** (D4) |
| Queue / cache | Database driver in MVP; Redis + Horizon when volume requires it |
| Storage | Local in development; S3-compatible (e.g., R2) in staging/production |
| Mail | Mailpit or log locally; a transactional provider in production (with SPF/DKIM/DMARC) |
| Tests | Pest 4 (feature, arch and browser tests), Larastan, Pint |
| Monitoring | Laravel Nightwatch or Sentry; uptime monitor |

**Keeping SQLite (local) and MySQL (production) compatible:**
- Use the query builder and its JSON helpers. No raw, engine-specific SQL.
- No full-text indexes in the MVP; search with `LIKE`.
- Keep foreign keys enabled on SQLite (Laravel's default).
- CI and staging run on MySQL, so differences surface before production.
- Tests that need row locks (booking) run only on MySQL.

### 12.2 Modules

v1 listed 18 modules up front. v2 merges them into the modules the MVP actually needs and adds the rest when their phase starts.

| Module | Responsibility | Phase | v1 modules merged |
|---|---|---|---|
| `Support` (not a module) | Tenancy, localization, ULIDs, shared value objects | 0 | — |
| `Identity` | Users, authentication, user settings | 0 | Identity |
| `Workspace` | Workspaces, members, settings, current-workspace context | 0 | Workspace |
| `Billing` | Entitlements (P0), plans, subscriptions, payments (P4) | 0 / 4 | Subscription, Payments |
| `Profile` | Professional profile and portfolio | 1 | ProfessionalProfile, Portfolio |
| `Catalog` | Services offered | 1 | Services |
| `Sites` | Websites, pages, sections, templates, themes, publishing, rendering, public forms | 1 | WebsiteManagement, WebsiteBuilder, TemplateEngine, ThemeEngine |
| `Crm` | Intake, contacts, leads, activities, notes, tags, follow-ups | 1 | CRM (+ follow-ups from Tasks) |
| `Notifications` | Channels, preferences, deliveries, Mail and Telegram drivers | 1 | Notifications |
| `Media` | Uploads, conversions, quotas | 1 / 2 | Media |
| `Analytics` | Product events, site stats | 1 / 3 | Analytics |
| `Platform` | Admin back-office, abuse reports, audit log | 1 | new |
| `Planner` | Tasks, calendar, reminders | 5 | Calendar, Tasks |
| `Booking` | Appointment requests (P3); availability, holds, bookings (P5) | 3 / 5 | Booking |

The name `Catalog` avoids confusion with the `Services/` layer folder used inside every module.

### 12.3 Structure

PHP domain code lives in modules. Migrations, views, translations and tests stay in Laravel's standard locations, grouped by module. That way `make:*` commands, Boost, IDE tooling and package discovery all work without custom configuration.

```text
app/
  Support/                      # Tenancy, Localization, shared value objects
  Modules/
    Crm/
      Actions/                  # use cases (CreateLeadFromSubmission, ChangeLeadStatus…)
      Contracts/                # PUBLIC: interfaces other modules may call (Intake)
      DTOs/                     # PUBLIC: data contracts
      Events/                   # PUBLIC: LeadCreated, LeadStatusChanged
      Http/Controllers|Requests/
      Jobs/  Listeners/  Models/  Policies/  Services/
      Providers/CrmServiceProvider.php
database/migrations/            # standard location; filenames prefixed by module where useful
resources/views/
  layouts/         app · guest · admin · preview        # shared layouts
  partials/app/    sidebar · topbar · flash · breadcrumbs
  components/ui/   button · input · select · textarea · card · table · modal · tabs · badge · empty-state
  components/form/ locale-tabs · image-upload · repeater · seo-fields
  auth/ dashboard/ websites/ editor/ leads/ contacts/ profile/ services/ settings/ admin/
  sites/
    layouts/site.blade.php                              # <head>: SEO, theme CSS variables, hreflang, JSON-LD
    themes/{minimal,modern,executive}/layout.blade.php
    themes/{theme}/sections/{type}/{variant}.blade.php
lang/{ar,en}/crm.php
tests/Feature/Crm/…  tests/Arch/ModulesTest.php  tests/Browser/…
```

### 12.4 Module boundaries

- A module may use another module's **`Contracts`, `DTOs` and `Events` only**. Never its `Models`, `Actions` internals or tables directly.
- Cross-module reactions go through events. For example, CRM emits `LeadCreated` and Notifications listens.
- Enforced in CI with Pest architecture tests:

```php
arch('crm internals are private')
    ->expect('App\Modules\Crm\Models')
    ->toOnlyBeUsedIn(['App\Modules\Crm', 'Database\Factories', 'Database\Seeders', 'Tests']);
```

Reading another module's data for display (for example, the leads inbox showing a website name) goes through a small query contract exposed by the owning module.

### 12.5 Tenancy implementation (new)

Built in Sprint 2 and recorded in [ADR-007](adr/007-workspace-tenancy.md), which is the reference when the two differ.

- **Single database, `workspace_id` column.** No database-per-tenant.
- `CurrentWorkspace` holds the active workspace for the request. It is set by:
  - **Dashboard:** `SetCurrentWorkspace` middleware, which reads the user's current workspace and **verifies membership**.
  - **Public sites:** host → website → workspace.
  - **Queued jobs:** Laravel's `Context` facade, whose values are captured on dispatch and restored when the job runs; a `Context::hydrated` listener re-establishes `CurrentWorkspace` for every job, with no opt-in (ADR-007).
  - **Console/admin:** an explicit `CurrentWorkspace::runAs($workspace, fn () => …)`.
- The `BelongsToWorkspace` trait adds a global scope (`where workspace_id = current`) and fills `workspace_id` on create. **With no current workspace it throws** (Principle 14). Admin code uses an explicit, audited `withoutWorkspaceScope()`.
- The trait is the security boundary: controllers never filter by `workspace_id` by hand and never accept it from the request.
- Route model binding goes through the scoped query, so another workspace's ID returns 404.
- Every model has a policy. An **isolation test kit** asserts that user B cannot list, view, update or delete user A's records for every resource. An arch test asserts that every model with a `workspace_id` column uses the trait.

### 12.6 Engineering rules

Kept from v1: thin controllers; Form Requests for validation; policies for authorization; Actions for use cases; Services for domain operations; Events and Listeners for cross-module reactions; Jobs for slow or external work; DTOs for contracts; API Resources when an API exists.

Added:
- `declare(strict_types=1)`
- Events that touch other modules implement `ShouldDispatchAfterCommit`
- Every external call (Telegram, mail, gateway, Turnstile) has a timeout and runs in a job, except the Turnstile check, which runs inline with a short timeout and fails toward "suspected", never toward dropping the submission
- No PII in logs; reversible migrations; every query used in a list has an index

### 12.7 Package candidates (evaluate when the phase starts)

`laravel/fortify`, `spatie/laravel-translatable`, `spatie/laravel-medialibrary`, `spatie/laravel-backup`, `propaganistas/laravel-phone`, an HTML sanitizer (e.g., `stevebauman/purify`), `larastan/larastan`, a QR code library (e.g., `bacon/bacon-qr-code`), `laravel/horizon` (when Redis is introduced); npm: `alpinejs`, `sortablejs`.

---

## 13. Security, Privacy, Abuse & Compliance

**Security** (v1 list kept and extended)
- Workspace isolation (§12.5) plus automated isolation tests
- Policies on every model and action
- Rate limiting on authentication, public forms and the Telegram webhook
- **Public forms:** honeypot, time trap, Turnstile, per-IP-hash and per-website limits, size limits
- CSRF on the dashboard. Public sites are stateless and cookieless, so they rely on the form protections above instead
- File uploads: MIME sniffing, size limits, private disk for non-public files, signed URLs, no SVG uploads unless sanitized
- Webhook verification (Telegram secret token, gateway signatures) with idempotent processing
- Secrets only in env or Forge; never committed (`.env` is already git-ignored; verify on the first commit)
- Audit log for important actions (publish, channel connect/disconnect, export, deletion, plan changes)
- Security headers on the dashboard (CSP, frame-ancestors) and on public sites
- Two-factor authentication for platform admins from day 1, and for owners later

**Abuse & moderation** (new; website builders are a common phishing target)
- A verified email is required before publishing
- A "Report this site" link in every public site footer, feeding an admin review queue
- Admins can suspend a site; it then shows a neutral "unavailable" page
- Sites are served on the separate `<sites-domain>` (§5.9)
- Watch for suspicious patterns (login-form-like content, brand names in slugs) once volume grows

**Privacy & compliance** (new)
- Tawasol acts as a **processor** for the visitor data that owners collect, and as a **controller** for owners' own account data. Reflect this in the Terms, Privacy Policy and data-processing terms.
- Check obligations under Egypt's Personal Data Protection Law (Law 151 of 2020) and its executive regulations, and GDPR if serving EU visitors. **Get a legal review before the paid launch.**
- Public forms carry a consent/notice line linking to the owner's privacy notice; `consent_at` is stored.
- Data export (CSV/JSON) and deletion: account and workspace deletion with a grace period; contact erasure by anonymization.
- Retention: notification deliveries 90 days, spam submissions 30 days, raw IP is never stored (salted hash only).
- **Health data (Doctor preset):** health information counts as sensitive personal data under Egypt's PDPL. Collect as little as possible (no symptoms field by default), never put it in Telegram or email notifications, and encrypt appointment notes.
- **Licensed professions:** doctors and lawyers may be bound by their syndicates' advertising rules. Check those rules before marketing to these professions. Their presets start conservative, with no testimonials or price claims by default.

---

## 14. Operations

| Area | MVP practice |
|---|---|
| Environments | `local` (Laragon, SQLite) → `staging` (MySQL, production-like, test Telegram bot, test gateway) → `production` (MySQL) |
| Deploy | Push to `main` → CI green → automatic deploy to staging; manual promotion to production; zero-downtime deploys |
| Workers | Queue worker under Supervisor (or the platform equivalent); scheduler (`schedule:run`) for reminders, cleanup and stats |
| Backups | Daily DB backups to separate storage, 30-day retention; a **restore drill** before launch and quarterly after |
| Monitoring | Error tracking, slow requests and queries, queue depth and failed jobs, uptime checks on dashboard, sites and webhook |
| Health | `/up` (Laravel default) plus checks for queue lag and the last scheduler run |
| Performance | Cache rendered public pages (§5.9); image conversions in jobs; a CDN in front of public sites when traffic justifies it |

---

## 15. Quality Strategy

- **Feature tests (Pest)** for every Action and endpoint, the happy path and the main failure paths.
- **Isolation tests** for every workspace-owned resource (§12.5).
- **Architecture tests:** module boundaries, the tenancy trait on models, `strict_types`, no `dd`/`dump`, naming conventions.
- **Rendering tests:** every section type × variant renders in `ar` (RTL) and `en` with default content, without errors.
- **Browser tests (Pest 4):** signup → publish; visitor submits a form → lead in inbox; editor reorder; Telegram connect with a faked API.
- **Resilience tests:** Telegram/mail API returns 500 or times out → the submission still succeeds and the delivery is retried.
- **Static analysis:** Larastan (start at level 5, raise over time) and Pint in CI.
- **CI:** GitHub Actions on every PR runs Pint `--test`, Larastan, and Pest against a MySQL service. Locally, Pest runs on SQLite in-memory for speed. Tests that need MySQL behavior (row locks) are grouped and run in CI only.
- **Definition of Done:** see the roadmap §1.3.

---

## 16. Metrics & Validation Gates (new)

### 16.1 Product metrics (initial targets are hypotheses; revisit at each gate)

| Metric | Definition | Initial target |
|---|---|---|
| Activation | % of new signups who publish a website within 24 h | ≥ 40% |
| Time to publish | Median minutes from signup to first publish | ≤ 20 min |
| Lead loop | % of published sites receiving ≥ 1 real (non-spam) lead within 30 days | ≥ 30% |
| Follow-up | % of leads whose status changes within 48 h | ≥ 50% |
| Telegram adoption | % of activated workspaces connecting Telegram | ≥ 30% (below 15% → reconsider the channel) |
| Retention | Activated workspaces active in week 4 | ≥ 35% |
| Conversion | Free → paid within 60 days of the paid launch | ≥ 3–5% |
| **North Star** | Active Lead Workspaces (§1.3) | Grow month over month |

### 16.2 Reliability targets

Lead capture success ≥ 99.9% · notification delivery p95 < 60 s · cached public page TTFB < 300 ms · zero cross-tenant data incidents.

### 16.3 Gates

| Gate | When | Go criteria | If not met |
|---|---|---|---|
| **A: Discovery** | End of week 4 | 10–15 interviews done; segment confirmed (or switched); notification channel priority known; top sections and presets ranked; price range hypothesis; ≥ 10 beta sign-ups | Adjust segment, presets and channels before Phase 2 |
| **B: Beta** | End of Phase 3 (≥ 4 weeks of private beta) | Activation, follow-up and retention targets close to §16.1; ≥ 5 beta users say they would pay the proposed price | Iterate on onboarding and the loop; **do not** start paid launch |
| **C: Expansion** | 8–12 weeks after the paid launch | Appointment requests are used by ≥ 30% of active workspaces, or owners name manual confirmation as a top pain | Keep appointment requests as they are; prioritize Phase 6 items by demand instead of slot booking |

---

## 17. Roadmap Overview

Full tickets, sizes and acceptance criteria: [02-implementation-roadmap.md](02-implementation-roadmap.md). Estimates assume A2 (one developer) and are ±30% until calibrated at the end of Phase 0.

| Phase | Goal | Est. | Exit criteria |
|---|---|---|---|
| **Track V** (parallel) | Customer discovery & design | Weeks 1–4, then ongoing | Gate A |
| **0: Foundation** | Repo, CI, stack, auth, Workspace tenancy, i18n/RTL, Blade UI kit, staging | ~4 weeks | A user registers (ar/en), verifies email and lands in an isolated workspace on staging; CI green |
| **1: Builder & Core Loop** | The builder (editor, media, 16 section types, five themes, interactive forms), then the walking skeleton of the whole promise | ~14 weeks (S3–S9) | A real user publishes a site; a real visitor's inquiry appears in the inbox; email + Telegram alerts arrive < 60 s; a Telegram outage does not affect submissions. **Alpha with 3–5 friendly users.** |
| **2: Builder Depth & Onboarding** | Good-looking sites in minutes; editable SEO; bilingual public sites; onboarding | ~6 weeks (S10–S12) | Median signup → publish ≤ 20 min with test users; 2 themes × ar/en pass the QA budget; **beta wave 1 opens (10–20 freelancers & consultants)** |
| **3: Professional Pack & CRM Depth** | Appointment requests and doctor/lawyer/accountant presets, then pipeline and follow-ups | ~5 weeks (S13–S15, during beta) | **Beta wave 2** (doctors, lawyers, accountants) onboarded; pipeline, follow-ups and reminders in use; **Gate B** |
| **4: Monetization & Launch** | Paid plans and public launch | ~4 weeks (S15–S17) | Customers subscribe and pay; limits and downgrades behave; legal pages live; **public launch** |
| **5: Business Workspace** | Planner & slot-based Booking | ~6–8 weeks, after **Gate C** | A service professional manages inquiries, appointments and follow-ups in one workspace |
| **6: Growth** | Prioritized by data | Ongoing | — |

**Approximate calendar (solo, v2.2):** alpha ≈ week 19 · beta wave 1 ≈ week 25 · beta wave 2 ≈ week 27 · paid public launch ≈ week 35 (17 two-week sprints, ≈168 dev-days; 8–9 months with buffer). Compared with v2.1 this adds about 4 weeks: the Tech and vCard themes, 11 more section types and the interactive forms, partly paid back by work pulled forward from Phases 2 and 4.

---

## 18. MVP Scope (first commercial release = end of Phase 4)

The release must prove this loop (v1, kept): **create → publish → visitor inquiry → lead in CRM → alert → follow-up and status change.**

**In scope**
- Workspace and account basics, ar/en, RTL
- Websites within plan limits (Free: 1)
- Five original themes in a theme gallery, schema-driven builder with image library, variants, tones and site style, one-page sites, per-site language choice (Arabic, English or both)
- Professional Profile and Services catalog with live bindings
- Publishing with versions, auto-generated and owner-editable SEO, share kit, WhatsApp click-to-chat button
- Presets: Freelancer, Consultant, Portfolio, CV/Resume (with Download CV), Doctor, Lawyer, Accountant
- Appointment requests ("Book appointment") confirmed by the owner, with locations and working hours
- Interactive forms with anti-spam: contact, call-back, service request, consultation, WhatsApp click-to-chat; up to 5 custom questions per form
- Core CRM: inbox, pipeline, contact timeline, notes, follow-ups, tags, export
- Email and Telegram notifications (new lead, follow-up due)
- Basic site visit stats
- Plans, entitlements, payments, downgrade rules
- Admin back-office, abuse reporting, legal pages

**Deferred until validated** (v1 list kept, plus additions)
Slot-based booking · calendar sync · custom domains · teams · AI features · advanced analytics · multiple or complex Telegram routing · WhatsApp notifications · multi-page sites · customer files · custom pipelines · daily summaries.

---

## 19. Key Risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Builder becomes too complex | High | High | Schema-driven sections, editor v0 → v1, no free-form design, one-page MVP |
| Product targets everyone, resonates with no one | Medium | High | One segment (D1), Gate A, presets for later segments |
| Cross-tenant data leakage | Low | Critical | Fail-closed scope, policies, isolation tests and arch tests in CI |
| Telegram outage blocks lead capture | Low | High | Store submission first; async delivery; resilience tests |
| Users' sites get no traffic, so no leads and the loop fails | **High** | High | Share kit, QR, WhatsApp button, OG images, SEO; show visit stats so owners see progress |
| Telegram is not the channel the segment uses | Medium | Medium | Email baseline; measure Telegram adoption; WhatsApp evaluation |
| Spam floods CRM and alerts | High | Medium | Honeypot, time trap, Turnstile, rate limits; spam never notifies |
| Platform abused for phishing | Medium | High | Verified email to publish, separate sites domain, report link, suspension |
| Local payment constraints (no recurring, gateway availability) | Medium | High | Prepaid periods + recurring; gateway interface; D8 decided early |
| RTL/Arabic quality poor | Medium | High | Arabic-first from day 1, logical CSS check, RTL screenshot tests, native-speaker review |
| Subscription logic scattered | Medium | Medium | Central Entitlements service from Phase 0 |
| Solo developer bottleneck, burnout or slip | High | High | Rolling-wave plan, gates, scope cuts listed per phase, a reusable Blade UI kit built once in Phase 0 |
| Too much infrastructure too early | Low | Medium | Modular monolith, database queue, one VPS; scale when metrics demand |
| Legal/privacy exposure | Medium | Medium | Processor/controller terms, consent line, export/erasure, legal review before paid launch |
| Broader segment (freelancers + doctors + lawyers + accountants) dilutes focus | Medium | High | Two waves; presets instead of profession-specific features; marketing targets 1–2 professions at a time |
| Sensitive health data from doctors' visitors | Medium | High | Minimal form fields, no medical details in notifications, encrypted notes, legal review |
| SQLite (local) and MySQL (production) behave differently | Medium | Medium | No engine-specific SQL; CI and staging on MySQL |

---

## 20. Immediate Next Steps

1. Remaining open items (§0): D8 (company country, which decides the payment gateway) is needed before Phase 4. The proposed decisions D5–D7 and D9–D12 stand as defaults unless the owner changes them.
2. Start **Track V** (interviews, competitor teardown, sitemap, user flows and low-fidelity wireframes) in parallel with Phase 0.
3. Execute **Phase 0** tickets P0-01 … P0-14 from the roadmap, beginning with version control.
4. Write ADRs for each accepted decision.
5. Re-plan Phase 2 after Gate A, using interview findings.

**The most important first milestone (unchanged from v1):** publish a website, receive a real lead, see it in the CRM, and get a Telegram alert. In v2 this is the **exit of Phase 1**, not the end of Phase 2.
