# Tawasol: where things stand and how to continue

**Updated:** 2026-12-30. **Branch state:** sprints 1–22 are built and merged into `master`, and pushed to GitHub.

This page is the starting point for the next work session.
- **For a person:** it gives the current state, what is still blocked and on whom, and how the work is done.
- **For a new Claude session:** it is the hand-off, because the long planning and build conversation that produced the code is not carried over.

---

## 1. The product in one paragraph

Tawasol lets professionals in Egypt build a bilingual (Arabic-first, plus English) personal website in minutes. They pick a theme, fill in sections, publish, and receive every enquiry in a small CRM. The target users are freelancers and consultants first, then doctors, lawyers and accountants. A site can work as a portfolio, a CV or a service page, and can offer "Book appointment". The full reasoning is in the plan documents (§6).

## 2. Decisions the founder made (do not re-open without asking)

| # | Decision |
|---|---|
| D1 | Segment: freelancers and consultants first; then doctors, lawyers, accountants |
| D2 | Languages: Arabic-first with English. Each site is `ar`, `en`, or both, and the owner chooses |
| D3 | Stack: Laravel 13 + Blade + Alpine.js only. No Livewire, Filament, Vue or React. Fortify for auth |
| D4 | Databases: SQLite locally, MySQL 8 in CI and production |
| D13 | SEO is editable for every site |
| D14 | Owners choose from the themes on offer |
| D15 | The look has four layers: theme → site style (colours, fonts, radius) → section variant → section tone. Sections are reordered with **up/down buttons** (SortableJS was declined) |
| D16 | Interactive form sections: contact, call-back, service request, consultation, WhatsApp, and Book appointment. Each form takes up to **5 custom questions** |
| D17 | **Original themes only.** ThemeForest themes were declined because their licences forbid website builders. `public/themes/techno` is a third-party template the founder keeps locally. Never copy from it and never commit it; it is listed in `.git/info/exclude` |
| — | The founder works alone (solo developer) |
| — | Packages approved after the initial set: `giggsey/libphonenumber-for-php`, and `pestphp/pest-plugin-browser` with Playwright. **Declined:** `league/flysystem-aws-s3-v3` (media stays on local disks for now) |
| — | Way of working: sprints run with agents without asking. Default answers are taken and real questions go to `open-questions.md`. Each sprint gets its commits, then a `--no-ff` merge into `master`, then a push of `master` and `sprint-N` |

## 3. What was built (S1–S28)

| Sprint | What it delivered | Branch |
|---|---|---|
| S1 | Repo, CI, module layout (`app/Modules/*`), i18n + RTL, UI kit | `sprint-1` |
| S2 | Sign-up/login (Fortify), workspaces and tenancy, plan entitlements, admin area | `sprint-2` |
| S3 | Professional profile, services catalog, section engine, websites + freelancer preset | `sprint-3` |
| S4 | Theme engine, 4 themes (Minimal, Modern, Executive, vCard), theme gallery, Tawasol landing page | `sprint-4` |
| S5 | Builder core: three-panel editor, media library, image/gallery fields, shared section views | `sprint-5` |
| S6 | Style panel, tones, variants, 8 new sections, the original **Tech** theme and its preset | `sprint-6` |
| S7 | Publishing and versions, public sites at `{site}.{SITES_DOMAIN}`, SEO v0, form intake, CRM core | `sprint-7` |
| S8 | Leads inbox, email alerts, form framework, the form sections, custom questions, WhatsApp | `sprint-8` |
| S9 | Telegram alerts, product events, admin v0, abuse reports and site suspension, browser (E2E) tests | `sprint-9` |
| S10 | Editor v1 (preview before save, undo), profile expansion, queued media, profile-bound sections | `sprint-10` |
| S11 | Pricing and custom content sections, theme v1, bilingual public sites, SEO pack, header/footer options | `sprint-11` |
| S12 | Presets, onboarding wizard, share kit + QR code, theme QA, beta access (invites/waitlist), CV download | `sprint-12` |
| S13 | Locations and opening hours, **Book appointment**, presets for doctors, lawyers and accountants, leads list and pipeline | `sprint-13` |
| S14 | Contact page and merging, notes, follow-ups, tags, manual leads, spam folder, auto-reply, delivery log | `sprint-14` |
| S15 | Cookieless site analytics, owner home, CSV/JSON export, account deletion, contact erasure | `sprint-15` |
| S16 | Plans and subscriptions, enforced limits, downgrade, billing pages, admin billing, website switcher | `sprint-16` |
| S17 | "Made with Tawasol" badge, legal drafts, pricing page, help center, security hardening, `/health`, backups, beta → paid migration | `sprint-17` |
| S18 | The founder's answers of 30 December: 50% launch discount, message to owners of suspended websites, retention of reports and payment records, agreeing to new terms, readable small text, cPanel hosting, draft founder documents | `sprint-18` |
| S19 | Professionals directory at `/explore` (owners opt in), public `/sitemap.xml` and `/robots.txt`, admin removal from the directory | `sprint-19` |
| S20 | Client reviews by private link from a won lead, published or hidden by the owner; closed to doctors and lawyers for now | `sprint-20` |
| S21 | Request a quote at `/explore/request`: the visitor picks up to three professionals of one field, each gets an ordinary lead; closed to medicine and to fields with fewer than three | `sprint-21` |
| S22 | Invite a colleague (`/invites`): 14 free days of Pro for both, kept when they cannot be used now; weekly summary on Sunday by email and Telegram | `sprint-22` |
| S23 | Audit and improvements plan; admin two-step verification back on; alerts for failed jobs | `sprint-23` |
| S24 | Lead sources, priority, a negotiation stage and ready lost reasons | `sprint-24` |
| S25 | Service packages: contents, delivery time, add-ons, an image, and the price kept with the lead | `sprint-25` |
| S26 | Form questions: numbers, several choices, up to 20, and conditions (paid plans) | `sprint-26` |
| S27 | Files in forms (paid plans), and the submissions of one form: filter and CSV | `sprint-27` |
| S28 | Creative trades: case studies, project categories and featured projects; ready-made questions (logo, photo session, video); presets for designers, photographers and video editors | `sprint-28` |

**Last full check (S17, on `master`):** 4159 tests on SQLite, 7 browser tests, Pint, PHPStan level 5 with 0 errors, and the whole suite on MySQL 8. CI on GitHub was green for every `master` push.

## 4. What is NOT done yet, and who it waits on

The code is ready for the paid launch with manual payments. What is left is mostly **founder setup**. The answers given on 30 December are at the top of [open-questions.md](open-questions.md).

| Item | Waits on | Where |
|---|---|---|
| Real payment gateway (S15-09), postponed: payments stay manual until a company is registered | **Q4** | `app/Modules/Billing` |
| Staging and production servers (S2-21, S9-11) | founder, who deploys to cPanel | [ops/cpanel.md](ops/cpanel.md) |
| Admin area and Telegram alerts: links, setup, what is sent (Arabic) | founder | [ops/admin-and-telegram.md](ops/admin-and-telegram.md) |
| Dogfood: your own site on staging with a real lead (S9-01) | staging | — |
| End date of the launch discount, and the final prices after the beta | **Q17** | `BILLING_LAUNCH_DISCOUNT_UNTIL`; `config/billing.php`, then `php artisan billing:sync-plans` |
| Lawyer review of the legal pages (S17-F1) | lawyer | `resources/content/legal/{ar,en}`; open points are marked `[[...]]` |
| External accounts: domains, mail (SPF/DKIM/DMARC), Telegram bots, Turnstile | **Q2**, **Q3** | `.env.example`, launch checklist |
| Beta waves (S12-F1, S13-F1) and the launch announcement (S17-F2) | founder | board |
| Review the drafts (interviews, competitors, beta invitations, launch posts), then hold the interviews | founder | [founder/](founder/) |
| Show Tawasol to marketers or clients (Arabic) | founder | [founder/about-tawasol.md](founder/about-tawasol.md) |
| Copy and theme review (S3-F3, S4-F1) | founder | board |
| Plan features not built yet, hidden from the plans pages: own domain, slot booking, team members, premium themes | after launch | `billing.unlisted_features` |

All the questions (Q1–Q18), each with the default the code runs on until it is answered, are in [open-questions.md](open-questions.md). The 30 pre-launch steps, each with an owner and a check, are in [ops/launch-checklist.md](ops/launch-checklist.md).

## 5. Run it locally

```bash
composer setup            # install, .env, key, migrate, storage link, npm build
php artisan db:seed       # plans + a local test owner (see database/seeders/DatabaseSeeder.php)
composer dev              # server :8000 + queue worker + Vite
```

- **Sign-up during the beta:** `.env` has `BETA_MODE=invite`. Locally, set `BETA_MODE=open`, or create invite codes at `/admin/invites`.
- **Admin area:** `php artisan staff:grant you@example.com`, then open `/admin`.
- **Public sites:** a published site opens at `http://localhost:8000/{site}` (`SITES_ADDRESS=path`). With `SITES_ADDRESS=subdomain` it opens at `http://{site}.localhost:8000`, the later step once there is a domain for the websites (ADR-004).
- **Telegram locally:** `php artisan telegram:poll`.
- **Main pages:** `/dashboard`, `/websites`, `/websites/{id}/sections` (the editor), `/leads`, `/contacts`, `/appointments`, `/billing`, `/pricing`, `/help`, `/legal/terms`.

### Demo accounts

`php artisan db:seed --class=DemoSeeder` adds fifteen demo accounts and a staff account, in about two minutes. It only adds, and it runs once: it stops if `admin@tawasol.test` already exists. `php artisan demo:remove` deletes them again and nothing else. It refuses to run in production. Every account has the same password: `DEMO_PASSWORD` from `.env`, or a random one it prints at the end.

A demo made before those seven existed gets them, with the password its accounts already have, from `php artisan db:seed --class=DemoProfessionalsSeeder`; it also does what the next command does.

Demo accounts made before Sprint 19 are not in the directory: `php artisan db:seed --class=DemoDirectorySeeder` adds their published websites to `/explore` and changes nothing else. With `APP_ENV=production` the directory never shows demo websites.

| Account | Who | Plan | Theme | What it shows |
|---|---|---|---|---|
| `sara@tawasol.test` | Designer (freelancer) | Free (badge) | Minimal | Portfolio, pricing cards, testimonials carousel, two-step quote form with a custom question, floating WhatsApp, auto-reply |
| `karim@tawasol.test` | Growth consultant | Pro, 3 months | Modern | Cover hero, logos, numbers, experience, skills, case studies, consultation and call-back forms, boxed CTA |
| `laila@tawasol.test` | Photographer | Pro trial | Modern | Image slider instead of the hero, masonry and carousel galleries, quote form with a date question, WhatsApp band |
| `omar@tawasol.test` | Developer CV (English first) | Free | vCard | Every profile list, skill bars, CV download (PDF) |
| `nextstack@tawasol.test` | Software company | Business, 12 months, USD | Tech | Team, process, pricing table, two-column content; a second English-only site, and a third still in draft |
| `dr.mona@tawasol.test` | Dermatologist (Arabic only) | Pro, 12 months | Minimal | Appointments in every state, two clinics with opening hours, clinic gallery, health-site privacy |
| `youssef@tawasol.test` | Lawyer | Pro, 1 month | Executive | Team list, fees page, appointment and remote consultation cards |
| `nadia@tawasol.test` | Accountant | Free | Executive | Custom brand colours, call-back card, meeting requests |
| `hana@`, `tarek@`, `salma@`, `mostafa@`, `yara@`, `adham@`, `mai@tawasol.test` | Three designers, two developers, two photographers | Free | Minimal | Short profiles, so quotes can be requested in those three fields at `/explore/request` |
| `admin@tawasol.test` | Tawasol staff | — | — | The admin area (`/admin` asks for two-step verification first) |

- **Sites:** `http://localhost:8000/sara`, `karim`, `laila`, `omar`, `nextstack`, `nextstack-academy`, `dr-mona`, `demerdash`, `nadia`, `hana`, `tarek`, `salma`, `mostafa`, `yara`, `adham`, `mai`.
- **Together** they use every theme and every section type and variant; `tests/Feature/Database/DemoSeederTest.php` checks that.
- **Pictures:** drawn locally by `DemoImages`, so no downloads and no third-party photos.
- **Personas:** each account is one file in `database/seeders/Demo/Personas/`. Edit the file to change an account.

## 6. How the work is organized

- **Plan documents:**
  - [00-plan-evaluation.md](00-plan-evaluation.md): the plan's evaluation, before and after.
  - [01-platform-plan-v2.md](01-platform-plan-v2.md): the product plan, v2.2, decisions D1–D17.
  - [02-implementation-roadmap.md](02-implementation-roadmap.md): every ticket with its "Done when…", and §11 the sprints.
  - [adr/](adr/): architecture decisions 001–008.
  - [ops/](ops/): runbook, cPanel guide and deploy scripts, launch checklist, ASVS L1 review, rate limits, load-test script.
- **Improvements plan (S23–S40):** [../docs/product/](../docs/product/), starting with `technical-roadmap.md`. S23–S28 are built; S29 onward waits for the founder's approval.
- **Board:** open [board/index.html](board/index.html) in a browser. Its data is in `board/board-data.js`. Notes are in Egyptian Arabic. Founder tasks have owner `you`. When a sprint closes, its unfinished tasks move to the next sprint.
- **Code layout:**
  - **Modules:** `app/Modules/{Analytics, Billing, Catalog, Content, Crm, Media, Notifications, Platform, Profile, Sites, Workspace}`. Read `app/Modules/README.md` first.
  - **Module rule:** other modules may use only a module's `Contracts`, `DTOs` and `Events`. Controllers expose resourceful methods only. `tests/Arch` enforces both.
  - **Tenancy:** models use `BelongsToWorkspace`, and every owner route is covered by the isolation kit in `tests/Support/WorkspaceIsolation.php`.
  - **RTL:** logical CSS only (`ms-`/`me-`/`ps-`/`pe-`, `start`/`end`); `tests/Arch/LogicalCssTest.php` checks it.
- **Git:**
  - One branch per sprint (`sprint-N`), merged into `master` with `--no-ff`.
  - Stage files by explicit path, never `git add -A`, because `public/themes/` must stay out.
  - Commit messages end with the Co-Authored-By line.

## 7. Tests and checks

| What | Command |
|---|---|
| Everything (style, PHPStan, tests) | `composer check` |
| Fast suite (parallel, SQLite) | `vendor/bin/pest --compact --parallel --processes=4 --testsuite=Unit,Feature,Arch` |
| Browser tests (Playwright) | `vendor/bin/pest --compact --testsuite=Browser` |
| One file | `vendor/bin/pest --compact tests/Feature/...Test.php` |
| Style fix | `vendor/bin/pint --dirty --format agent` |

**Gotchas learned the hard way:**
- **SQLite schema file:** SQLite tests load `database/schema/sqlite-schema.sql`. After any new migration, or after a merge that touches migrations, run `php artisan schema:sqlite` and commit the file.
- **Playwright version:** pinned to **1.65.2**, because 1.66 breaks the Pest browser plugin. Browser tests also need the `sockets` PHP extension; it was enabled in Laragon's `php.ini` (Q9).
- **MySQL in one process:** a single-process run of the whole suite on MySQL needs `php -d memory_limit=1G vendor/bin/pest ...`. At 512M it runs out of memory in the Arch tests and can hang. CI runs in parallel, so CI is fine.
- **Missing browser plugin after a merge:** if a merge changes `composer.lock`, run `composer install` before testing. Otherwise you get `Class "Pest\Browser\Configuration" not found`.
- **Duplicate board blocks:** when two branches each add the same sprint block to `board-data.js`, git can merge them into two copies with no conflict. Check with `grep -c 'id: "S17",' docks-plan/board/board-data.js`.
- **Hanging test runner:** use `vendor/bin/pest` directly. `php artisan test` piped into other commands has hung.

## 8. What to do next (suggested order)

1. **Choose the cPanel plan** with the questions in `ops/cpanel.md` §1, and buy the two domains.
2. **Set up staging** (S2-21): follow `ops/cpanel.md`, until `php artisan app:check-server` has no FAIL.
3. **Dogfood (S9-01):** publish your own site on staging and send yourself a real lead.
4. **Once a company is registered**, build the real payment gateway (S15-09) behind the existing `PaymentGateway` contract, with sandbox tests.
5. **Beta waves:** invite 10–20 freelancers (S12-F1), then the professionals (S13-F1). Collect feedback from the in-app button.
6. **Before the paid launch:**
   - lawyer review, then `LEGAL_REVIEWED=true`;
   - real prices, then `billing:sync-plans`;
   - `billing:migrate-beta` as a dry run, then with `--force`;
   - `BETA_MODE=open`;
   - the MySQL restore drill and the load test on the real server;
   - the rest of `ops/launch-checklist.md`.
7. **After launch:** Phase 5 in the roadmap (slot booking E5-3 and the rest of the backlog).

## 9. History of this conversation (short)

1. The founder shared `unified-professional-platform-plan.md` and asked for a review and an improved plan. The result is `00-plan-evaluation.md`, plan v2 and the roadmap.
2. Market and stack decided (D1–D4, D13–D14). Sprint 1 was split into tasks, and the local board was made to follow them.
3. S1–S3 were built and pushed. The founder found the first look weak and asked for several themes. ThemeForest was declined for licensing reasons, so original themes and a landing page were built in S4.
4. The founder asked for a real builder (sections with images and galleries, theme and look changes, RTL) and for interactive forms. The result was the re-plan to 17 sprints (D15–D17, plan v2.2, roadmap v1.3).
5. Standing instruction: run S5 → S12 with parallel agents, take default answers, write questions to a file, and after each sprint commit, merge into `master` and push. It was later extended to S13–S17.
6. All 17 sprints were built, checked on SQLite, MySQL and in the browser, merged and pushed. The open items are the founder questions and the setup work in §4.
