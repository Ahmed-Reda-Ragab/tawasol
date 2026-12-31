# Tawasol: implementation backlog

Ordered by sprint. Complexity: S, M, L, XL. IDs match the board. Work that already exists is marked done on the board and is not repeated here.

| ID | Feature | Priority | Business value | Complexity | Depends on | Acceptance criteria |
|---|---|---|---|---|---|---|
| N0-02 | Safety fixes | P0 | Protects every customer's data | S | — | Staff without two-step verification cannot open `/admin`; the full test suite passes; both package advisories are gone; failed jobs raise an alert |
| N1-01 | Lead sources | P0 | Owners see what brings customers | M | N0-02 | Every new lead has one source; QR, directory and campaign leads are told apart; old leads are back-filled; filter by source |
| N1-02 | Pipeline upgrade | P0 | Fewer forgotten deals | M | N0-02 | Negotiation stage; priority; standard lost reasons; old leads, exports and Telegram alerts unchanged |
| N1-03 | Service packages | P0 | Visitors understand the offer and ask for a specific package | M | N0-02 | Features, delivery time, add-ons, images; the lead shows the package chosen with its price that day; old pricing sections look the same |
| N1-04 | Smart forms: questions | P0 | Better qualified requests | M | N0-02 | Number and multiple-choice questions; the new question limit; conditions checked on the server; old published forms still work |
| N1-05 | Smart forms: files | P0 | Briefs with references, less back and forth | L | N1-04 | Wrong type or size refused; another workspace gets a 404; files count as storage; a full quota never loses the lead |
| N1-06 | Submissions per form | P0 | Find requests by form | S | N1-04 | Filter and export by form |
| N1-07 | Portfolio and case studies | P0 | Sells the first target industry | M | N1-03 | Problem, solution, tools, result, gallery; categories; featured projects |
| N1-08 | Ready briefs | P0 | Useful form in one click | S | N1-04 | Logo and photo-session briefs in Arabic and English; each creates a lead |
| N1-09 | Templates per industry | P0 | Shorter time to first website | M | N1-07, N1-08 | Designer, photographer and video editor starting points pass theme QA in both directions |
| N1-10 | Client proofing | P1 | Replaces approvals on WhatsApp | L | N1-05 | Private link with password; comment, approve, reject; attempts are limited; link can be revoked |
| N1-11 | Project delivery | P1 | Professional hand-over | M | N1-10 | Expiring downloads; status and history |
| N2-01 | Automation rules | P1 | Less manual follow-up | M | N1-01 | Each rule can be switched off; a repeated event sends once; runs are logged |
| N2-02 | Appointment reminders | P1 | Fewer missed appointments | M | N2-01 | Sent once; moving or cancelling is respected; workspace time zone |
| N2-03 | Lead reports | P1 | Shows Tawasol is worth paying for | L | N1-01, N1-02 | By source and service; conversion; date filter; comparison; totals match the leads list |
| N3-01 | Project request wizard | P1 | Qualified leads for agencies | M | N1-05 | Six steps; works without JavaScript; creates one lead |
| N3-02 | GitHub, stack badges, estimator, maintenance packages | P2 | Credibility for developers | M | N1-03 | Public data only; the page still opens when GitHub is down |
| N3-03 | Availability and slot booking | P1 | Strongest reason to pay | XL | N1-03 | Two visitors at the same second: only one gets the slot; time zones and holidays respected |
| N3-04 | Consultation packages, pre-forms, meeting links, recurring sessions | P1 | Repeat revenue for consultants | L | N3-03 | Sessions left are counted; the link goes only to the confirmed client |
| N4-01 | Team and permissions | P2 | Opens the Business plan to clinics and offices | XL | N1-02 | Every route checked per role on the server; access ends at once when revoked; a downgrade keeps the data |
| N3-05 | Medical | P2 | High-value segment | XL | N3-03, N4-01, lawyer | Appointment per doctor and branch; waiting list; audit log; no medical records |
| N4-02 | Client portal | P2 | Fewer "where is my request" messages | XL | N1-05, N4-01 | A client sees only their own requests, documents and appointments |
| N3-06 | Legal and accounting | P2 | High-value segment | L | N4-02, lawyer | Document requests on private storage; confidentiality text approved |
| N4-03 | Custom domain | P2 | Promised for Business | L | Hosting | Automatic certificate; one canonical address; the old address redirects |
| N5-01 | Payment gateway | P1 once possible | Automatic renewals | L | Registered company (Q4) | Signed webhooks; repeated events charge once; sandbox tested |
| N5-02 | WhatsApp, Google Calendar, video meetings | P3 | Convenience | XL | N3-03, accounts | Consent stored; cost shown; sync never double-books |
| N5-03 | AI assistants | P3 | Faster writing | L | Proven demand | Drafts only; nothing is sent without approval; clear data notice |

## Recommended first three

Do the safety fixes (N0-02) first. They are small and are not counted here.

### 1. Lead sources and pipeline (S24)
- **Why first:** most of the data is already captured, so it is the quickest visible gain, and reports later need the history to start now. Every week of delay is a week of leads without a reliable source.
- **Complexity:** M. **Depends on:** nothing new.
- **Accept when:** N1-01 and N1-02 pass.

### 2. Service packages (S25)
- **Why:** helps every industry, turns "how much?" into a request for a named package, and prepares booking and consultant packages.
- **Complexity:** M. **Depends on:** nothing new; extends `services`.
- **Accept when:** N1-03 passes.

### 3. Smart forms: question types and conditions (S26)
- **Why:** it is the base of the creative briefs, the agency wizard and the consultant pre-form. File uploads are left to S27 on purpose, because they carry the most security work.
- **Complexity:** M. **Depends on:** the founder's answer on the question limit (C1).
- **Accept when:** N1-04 passes.

## Decisions needed

1. Turn admin two-step verification back on? Recommended: yes.
2. Raise the question limit from 5 to 20? Recommended: yes.
3. Show `qualified` as "Interested"? Recommended: yes, label only.
4. Which new features are paid? Recommended: basic packages and sources free; file uploads, advanced reports and conditions in Professional.
