# Plan Evaluation — Before & After

| | |
|---|---|
| **Before (v1)** | [unified-professional-platform-plan.md](unified-professional-platform-plan.md) |
| **After (v2)** | [01-platform-plan-v2.md](01-platform-plan-v2.md) + [02-implementation-roadmap.md](02-implementation-roadmap.md) |
| **Date** | 2026-12-27 |
| **Reviewer** | Claude (AI review). The "after" scores are a self-assessment of my own revision, so have a second person review them too. |

---

## 1. Summary

| | v1 (before) | v2 (after) |
|---|---|---|
| **Overall score** | **50 / 100** | **84 / 100** |
| **Verdict** | Strong product thinking; not yet executable | Executable for Phases 0–4; still needs customer evidence and your decisions |

**v2.1 (after your decisions, §8):** still **84/100**. Market fit went up, scope discipline went down slightly, and the stack is now locked, so Phase 0 can start.

**v1's strengths:** sound principles (Workspace ≠ Website, Profile ≠ Website, schema-driven builder, Modular Monolith), a carefully designed and secure Telegram flow, and a well-chosen MVP loop.

**v1's main problems:**
1. Its roadmap contradicts its own advice to build a vertical slice first.
2. It ignores the Arabic/RTL market that the product name and team point to.
3. It can't be turned into tickets yet: no stack decisions, estimates, acceptance criteria or success metrics.

v2 keeps every strength of v1, fixes those three problems, and adds the missing execution layer.

---

## 2. Method

- **12 criteria**, each scored **1–10**, equally weighted. Overall = average × 10.
- **Scale:** 1–3 missing or wrong · 4–6 partial · 7–8 solid · 9–10 excellent and directly actionable.
- **Context checked in the repo:** a fresh Laravel 13.17 skeleton (PHP 8.3.16, Pest 4, Tailwind 4, Vite 8, Boost 2.2), SQLite database, database queue, log mailer, `APP_NAME=Laravel`. The project is **not a git repository yet**, and CLAUDE.md/AGENTS.md still contain Boost's bootstrap text rather than generated guidelines.
- **Criterion 8** assumes the target market is Arabic-speaking (assumption A1). If it isn't, v1 would score about 5 there and about 52/100 overall.

---

## 3. Scorecard

| # | Criterion | Before | After | Main reason for the change |
|---|---|:---:|:---:|---|
| 1 | Vision & value proposition | 8 | 9 | v1 was already clear. v2 adds a positioning statement, differentiation hypotheses (with a caution about competitors) and a North Star metric |
| 2 | Target segment & customer | 4 | 8 | v1: "serve everyone", segment undecided between two options. v2: recommended segment with reasoning, jobs-to-be-done, and Gate A to confirm it. Not 9+ until interviews happen |
| 3 | MVP scope discipline | 7 | 9 | v1 had good in/out lists but was ambiguous on Booking, Services and multi-website. v2 resolves these, adds one-page sites and follow-up dates instead of a full Tasks module, and pre-agreed scope cuts per phase |
| 4 | Roadmap sequencing & consistency | 4 | 9 | v1's phases are horizontal layers. v2's Phase 1 delivers the full core loop; onboarding, analytics and Services move earlier; alpha and beta are placed on the timeline |
| 5 | Architecture & technical design | 7 | 9 | v2 adds stack decisions, a concrete tenancy design, a `SectionType` contract, draft/publish snapshots, stateless cached public sites, CSS-variable theming, events after commit and arch-tested module boundaries |
| 6 | Data model | 6 | 8 | Leads/Customers split replaced by Submission → Contact → Lead; snapshots, consent, attribution, ULIDs and indexes added; core tables specified. Booking and billing tables remain at inventory level |
| 7 | Security, privacy & abuse | 6 | 9 | v2 adds form anti-spam, a separate sites domain, phishing/abuse moderation, encrypted fields, retention rules, a processor/controller position and a data protection law check |
| 8 | Localization & market fit | 2 | 8 | v1 had nothing on Arabic/RTL, local payments or regional messaging habits. v2 makes Arabic-first a principle, adds a full localization section and payment-model constraints |
| 9 | Implementation readiness | 3 | 8 | v1: no tickets, sizes, acceptance criteria or Definition of Done. v2: about 90 tickets with "Done when…", sizes, sprint 1, DoD/DoR. Estimates are still unvalidated (±30%) |
| 10 | Measurability & validation gates | 3 | 8 | v1 says "measure" but sets no targets. v2 defines activation, follow-up, retention and conversion targets, reliability SLOs, and Gates A/B/C with go/no-go rules |
| 11 | Operations, quality & DevOps | 4 | 8 | v1 listed monitoring items only. v2 adds environments, deploy flow, backups with restore drills, a test strategy (isolation, arch, browser, resilience) and CI |
| 12 | Risk management | 6 | 8 | v1 had 7 risks without likelihood or impact. v2 has 14, with likelihood and impact, including no traffic, spam, phishing, payment constraints, RTL quality and solo-developer risk |
| | **Average × 10** | **50** | **84** | |

---

## 4. What v1 does well (kept in v2)

1. **The core separations are right:** Workspace ≠ Website and Profile ≠ Website. They make multi-website support and profile reuse possible without rework.
2. **Schema-driven builder with trusted Blade components.** This is safe, testable and avoids the "arbitrary HTML" trap.
3. **Modular Monolith first,** with clear engineering rules (thin controllers, Actions, Policies, Events).
4. **The Telegram design is unusually thorough:** hashed single-use tokens, webhook secret, async delivery, a delivery log, and "never block the form".
5. **A clear MVP loop** (§13) and a sharp first milestone (§16).
6. **A central Entitlements service** instead of plan checks scattered through the code.
7. **Honest validation mindset:** "Do not assume that Telegram notifications alone are a differentiator."

---

## 5. Findings on v1

### 5.1 Critical (these block successful execution)

| ID | Finding | Evidence in v1 | Fix in v2 |
|---|---|---|---|
| C1 | **The roadmap contradicts the vertical-slice advice.** Phase 1 = builder, Phase 2 = CRM + Telegram, so the "most important first milestone" (publish → lead → CRM → Telegram) is reached only at the end of Phase 2. Phase 1's exit says "receive a lead", but the leads UI and notifications are only built in Phase 2. | §12 vs §16 step 7 and §16 last line | Phase 1 is now the "Core Loop" walking skeleton, ending in an alpha with real users (plan §17, roadmap §5) |
| C2 | **No Arabic/RTL/localization at all.** For an Arabic-market product this touches every template, the editor, emails, Telegram messages, fonts and the data model (translatable fields). Retrofitting is expensive. | Absent from the whole document | Principle 8, §10, translatable JSON content, RTL CI check, RTL screenshot tests |
| C3 | **Target segment undecided.** Presets, templates, section priorities and messaging all depend on it. | §1 ("can serve all"), §16 step 1 | D1 recommendation with reasoning (§2), Gate A to confirm it |
| C4 | **Not executable:** no stack choice, estimates, ticket breakdown, acceptance criteria or Definition of Done. | §12 lists features only | Decision log (§0.2) and the full roadmap file |

### 5.2 Major

| ID | Finding | Fix in v2 |
|---|---|---|
| M1 | Separate `leads` and `customers` tables mean data is copied on conversion, deduplication is hard, and there is no raw submission record | Submission → Contact → Lead model (§6.1) |
| M2 | No draft vs. live separation: edits would change the public site immediately, with no rollback | Principle 10, snapshots in `website_versions` (§5.8) |
| M3 | Email is not defined as the baseline notification channel; Telegram was chosen for cost without checking regional usage (WhatsApp dominates in the region) | Email default (§8.1), Telegram adoption metric, WhatsApp evaluation, free click-to-chat button |
| M4 | No spam or bot protection beyond rate limiting. Spam would flood both the CRM and Telegram | Honeypot, time trap, Turnstile, spam folder; spam never notifies (§6.2) |
| M5 | No stack or database decisions; the repo uses SQLite, which ignores `lockForUpdate`, a problem for booking concurrency | D3/D4: Filament + Livewire, MySQL 8 everywhere (§12.1) |
| M6 | Tenancy *mechanism* unspecified: how the current workspace is resolved, how jobs carry it, what happens with no context | §12.5: `CurrentWorkspace`, fail-closed trait, `Context` propagation, isolation test kit |
| M7 | No success metrics or go/no-go gates. §14 says "measure" without targets | §16 metrics, SLOs, Gates A/B/C |
| M8 | No abuse/phishing moderation, no domain isolation for user sites, no internal admin panel | §4.5 back-office, §5.9 separate sites domain, §13 abuse controls |
| M9 | Payment constraints ignored: gateway availability depends on company country; local wallet and kiosk payments are usually one-time, not recurring | §9.4: gateway interface, prepaid and recurring models, D8 |
| M10 | Onboarding and product analytics planned in Phase 3, too late to measure activation during the beta | Product events in Phase 1, onboarding wizard in Phase 2 |
| M11 | Theming gap: Tailwind can't compile user-chosen values at runtime; templates-in-database vs. in-code unspecified; no content schema versioning | CSS-variable theming (§5.6), templates in code (§5.2), `schema_version` + migrators (§5.7) |

### 5.3 Minor

| ID | Finding | Fix in v2 |
|---|---|---|
| m1 | 18 modules defined up front is heavy for a solo MVP | Merged into ~10, added when their phase starts (§12.2) |
| m2 | `Modules/` at the project root needs custom autoloading; boundaries are stated but not enforced | `app/Modules` + Pest arch tests (§12.3–12.4) |
| m3 | SEO limited to "settings" | Sitemap, JSON-LD, hreflang, OG, canonical (§5.10) |
| m4 | Compliance mentioned only as "export and deletion workflows" | Processor/controller roles, data protection law check, consent line, retention (§13) |
| m5 | No answer to "what if users' sites get no traffic?" | Share kit, QR, WhatsApp button, OG images (§5.12); risk added |
| m6 | No accessibility or performance budgets | Lighthouse, LCP, CLS and contrast budgets (§5.11) |
| m7 | Telegram gaps: start-parameter limits (64 characters, `A-Za-z0-9_-`), blocked-bot handling, output escaping, local development without a webhook, separate bots per environment | §8.4–8.7 |
| m8 | "New lead", "new contact form submission" and "new service inquiry" listed as separate events, although they are the same thing | Single `lead.created` event with an origin (§8.2) |
| m9 | No downgrade behavior; "Number of CRM records" listed as a limit, which risks losing leads | Principle 9, no lead-storage limits, downgrade rules (§9.3) |
| m10 | Sequential IDs in URLs could be enumerated; audit log contents unspecified | ULIDs (§11.1), audit actions listed (§11.3) |
| m11 | No marketing site or waitlist, and no mobile focus for the owner experience | V-07, P4-12, Principle 12 |
| m12 | No competitor analysis | Positioning caution (§1.2), V-03 teardown |

### 5.4 Internal contradictions and ambiguities in v1

| Where | Problem | Resolution in v2 |
|---|---|---|
| §12 vs §16 step 7 | Horizontal phases vs. "one complete vertical slice first" | Vertical Phase 1 |
| §12 Phase 1 exit vs Phase 2 | "Receive a lead" before the leads UI exists | Leads inbox + notifications in Phase 1 |
| §6.2 / §12 Phase 4 vs §4.3 / §5.1 | Services built in Phase 4, but the Services section and `service_id` attribution are needed earlier | Services catalog in Phase 1 |
| §7.7 vs §12 | Booking notification in "MVP if Booking is included", while Booking is Phase 4 | Booking explicitly Phase 5, gated |
| §3.1 vs §13 | "Multiple websites" vs. "one website" in the MVP | Data model supports many from day 1; plan limits how many |
| §9 vs §4.2 | `template_sections` table vs. "a template is not a fixed page" | Templates live in code; tables removed |
| §11 | "CSRF where applicable" with cached public pages is unclear | Stateless public sites + form protections; CSRF on the dashboard |

---

## 6. Why v2 is not 10/10 (remaining gaps)

1. **No customer evidence yet.** Segment, channel and pricing are still hypotheses until Track V and Gate A. This caps criteria 2, 8 and 10.
2. **Estimates are unvalidated.** About 136 dev-days to paid launch is a careful estimate, but only Phase 0's actual velocity will calibrate it.
3. **Your decisions are pending:** assumptions A1–A4 and decisions D1–D11 are "Proposed".
4. **Payment gateway (D8) is open.** It depends on where the company is registered.
5. **Legal review not done.** The compliance section lists obligations to check; it is not legal advice.
6. **Phases 5–6 are intentionally at epic level** (rolling wave), and will be detailed after Gate C.
7. **No visual design yet.** Wireframes and template design are Track V tasks.

**Fastest way to raise the score:** confirm the decision log, run the 10–15 interviews, and finish Phase 0 to calibrate the estimates.

---

## 7. Decisions needed from you (answered in §8, except A2 and D8)

| # | Question | My recommendation |
|---|---|---|
| A1/D2 | Is the first market Egypt/Arabic-speaking, Arabic-first? | Yes, Arabic-first with English |
| A2 | How many developers, and full-time? | Plan assumes 1 full-time developer |
| D1 | First segment? | Freelancers & independent consultants selling services |
| D3 | Dashboard stack? | Filament (owner + admin) + custom Livewire editor + Blade public sites |
| D4 | Database? | MySQL 8 everywhere (stop using SQLite) |
| D5 | Public site address? | `{slug}.<sites-domain>` on a separate domain |
| D8 | Where is (or will be) the company registered? | Decides the payment gateway |

---

## 8. Update after the owner's decisions (v2.1, 2026-12-27)

| Question | Owner's answer | Effect on the plan |
|---|---|---|
| Market & languages | Egypt first; Arabic-first with English; each website can be Arabic, English or both | D2 accepted; per-site language mode; bilingual sites proposed for every plan; bilingual removed from the scope-cut list |
| Segment | Freelancers & consultants, possibly also doctors, lawyers, accountants; the site works as a portfolio/CV; "Book appointment" shows when the owner enables it | D1 accepted in two waves; new presets; appointment requests (D12) and Location & Working Hours in Phase 3; health-data and advertising-rule safeguards |
| Stack | Laravel Blade for now, with split layouts | D3 accepted: Blade layouts + UI kit, Fortify, Alpine.js (proposed); Filament/Livewire removed |
| Database | MySQL, with SQLite locally | D4 accepted (modified): CI and staging on MySQL to catch engine differences |
| SEO | Ready for every user, and editable | D13: auto-generated, and fully editable per page and per language |
| Themes | Choose from the available themes | D14: theme gallery plus color and font customization |
| Team (A2) | Not answered yet | Estimates still assume one developer |
| Company country (D8) | Not answered yet | Payment gateway still open |

**Effect on the estimate:** ≈136 → ≈150 dev-days, so the paid launch moves from ≈ week 28 to ≈ week 31.

| Cause | Added dev-days |
|---|---|
| Blade UI kit, admin area and CRUD screens without Filament | ≈ 3.5 |
| Editable SEO | ≈ 2.75 |
| Professional pack (locations, appointment requests, presets) | ≈ 6.5 |
| Theme gallery and Download CV | ≈ 1.5 |

**Score changes:**

| # | Criterion | v2.0 | v2.1 | Why |
|---|---|:---:|:---:|---|
| 3 | MVP scope discipline | 9 | 8 | The broader segment and new features add ~14 dev-days. Mitigated by the two waves and by appointment requests instead of full booking |
| 8 | Localization & market fit | 8 | 9 | Market and per-site language modes confirmed by the owner; professional presets and appointments match local demand |
| | **Overall** | **84** | **84** | |

## 9. Update after the builder re-cut (v2.2, 2026-12-28)

**What the owner asked for:**
- After seeing the first themes, the owner asked for a builder that clients can really shape:
  - pick a theme and sections;
  - add images, captions and galleries;
  - change the look.
- Plus interactive sections: contact, call-back, service request, consultation, WhatsApp, and later booking.
- The owner also proposed building on a downloaded commercial template. That was declined:
  - its ThemeForest licence forbids use in a site builder;
  - the copy on disk came from a site that distributes unlicensed copies.
  
  The Tech theme is an original design in the same genre instead (D17).

| Decision | Effect on the plan |
|---|---|
| D15 look layers (theme, site style, section variant, section tone; up/down reordering) | Editor v0 grows into the three-panel editor; style panel and tones move into Phase 1; no SortableJS |
| Images and galleries | A per-website media library (part of P2-03) moves into Phase 1 |
| 11 more section types and the Tech theme (D17) | P1-31 … P1-38; Testimonials, FAQ, Gallery and CTA leave P2-05 |
| D16 interactive forms with up to 5 custom questions | Form framework and five form sections in S8 (P1-39 … P1-45); intake reads the form schema from the published snapshot; Book Appointment stays in Phase 3 on the same framework |

**Effect on the estimate:** ≈150 → ≈168 dev-days.
- 15 → 17 sprints.
- Alpha ≈ week 13 → 19.
- Paid launch ≈ week 31 → 35.
- Phase 1 grows by about 31 dev-days. Phases 2 and 4 shrink by about 13.5, because their themes, gallery, media, variants and WhatsApp work moved earlier.

**New risks:**
- **The alpha is six weeks later.** Real users and the first real lead come later, so Gate B evidence also comes later. Mitigation:
  - S7 publishes real sites;
  - S8 delivers the first real lead;
  - the founder's own site can be dogfooded from S8.
- **Scope creep in the builder.** Mitigations:
  - no free positioning and no per-section spacing or fonts (D15);
  - the Phase 1 cut list now starts with builder extras (the steps variant, Logos, custom questions).
- **Five themes to maintain.** Mitigations:
  - shared section views keep every theme working by default;
  - themes only override their signature sections;
  - the P2-15 QA budget now covers all five.

**Score changes:**

| # | Criterion | v2.1 | v2.2 | Why |
|---|---|:---:|:---:|---|
| 3 | MVP scope discipline | 8 | 7 | About 18 more dev-days before the alpha; the new cut list protects the core loop |
| | **Overall** | **84** | **83** | |

The other criteria do not change. The builder work (shared section views, schema-driven forms, intake reading the published schema) stays inside the architecture of §5.7 and §6.2, so it keeps its score. The gain is in product fit for the first users, which this scorecard does not measure until Gate A interviews confirm it.
