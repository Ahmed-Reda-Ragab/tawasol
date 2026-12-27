\---

name: maintain-ranking-scripts

description: Maintain and improve the scripts that auto-generate this repo's star-ranked "Awesome Claude Code" README. Use when editing helpers/fetch.py, helpers/render.py, or helpers/config.json — tuning scope/category rules, changing the repos.json schema or README layout — and when running the CLASSIFICATION AUDIT to curate helpers/filtered.json and fix scope\_filter false positives. Does NOT run the daily refresh (CI cron does that) and does NOT hand-curate an include list (discovery is an exhaustive sweep).

\---



\# maintain-ranking-scripts



Maintain the scripts behind this repo's auto-generated, star-ranked README of the

Claude Code / skills / agents / MCP ecosystem.



\## What this repo's pipeline does



1\. \*\*`helpers/fetch.py`\*\* (network only) does an \*\*exhaustive\*\* star-bucketed sweep

&#x20;  of every public repo at or above `min\_stars` (the Search API caps each query at

&#x20;  1,000 results, so the star range is split into adaptive buckets, then

&#x20;  concatenated). Because the sweep is exhaustive, \*\*discovery is complete by

&#x20;  construction\*\* — there are no scoped queries that could miss a popular repo. It

&#x20;  writes two files and nothing else:

&#x20;  - \*\*`helpers/repos.json`\*\* — the full universe (every repo ≥ `min\_stars`),

&#x20;    metadata only. The single source of truth for everything downstream.

&#x20;  - \*\*`helpers/out\_of\_scope.json`\*\* — AUTO classification: universe entries that

&#x20;    \*\*fail\*\* `scope\_filter` (not AI/Claude). Regenerated every run; never

&#x20;    hand-edited.

&#x20;  It does \*\*not\*\* categorize, write briefs, rank-to-top-N, fetch READMEs, or apply

&#x20;  any denylist.

2\. \*\*`helpers/render.py`\*\* (no network) selects the published set —

&#x20;  `repos.json` minus `out\_of\_scope.json` minus `helpers/filtered.json` minus

&#x20;  `helpers/non\_english.json` (which it derives itself, see below) minus

&#x20;  archived, top `render.render\_count` by stars — writes

&#x20;  \*\*`helpers/repos\_to\_render.json`\*\*, then \*\*categorizes\*\*, builds the short

&#x20;  \*\*briefs\*\* (from description / topics), and lays out \*\*`README.md`\*\*: a Table of

&#x20;  Contents, the \*\*Trending this week\*\* cut, the Top-N leaderboard, the long tail

&#x20;  split into per-category tables, and a footer of links. \*\*The README body is tables

&#x20;  only\*\* — the prose (scope, column definitions, disclaimer, licensing) lives in

&#x20;  hand-maintained docs, not in `render.py`; see "Where the static docs live" below.

3\. \*\*`helpers/trend.py`\*\* (no network, git only) supplies the \*\*momentum\*\* columns

&#x20;  (`Pos`, `+Stars`) and the Trending cut: it reads an \*older committed version of

&#x20;  `repos.json`\* straight out of git history — the newest snapshot at least

&#x20;  `render.trend.window\_days` old. \*\*One baseline feeds both columns\*\*, so they always

&#x20;  describe the same span. No extra API calls and no new state file; the daily commits

&#x20;  \*\*are\*\* the star history. Best-effort: no git, a depth-1 clone, or history shorter

&#x20;  than the window drops both columns and the Trending section, and the README still

&#x20;  renders.

4\. \*\*CI\*\* (`.github/workflows/`): `refresh-ranking.yml` runs the sweep+render daily

&#x20;  and commits the artifacts; `render-on-edit.yml` re-renders (no network) when a

&#x20;  human edits `filtered.json` (NOT `config.json` — scope/min\_stars are sweep-time,

&#x20;  so config edits wait for the next sweep). \*\*Both check out with `fetch-depth: 0`\*\*

&#x20;  — the default depth-1 clone would silently render without the momentum columns.



The ≥`min\_stars` universe partitions as `repos.json` ⊇ (`out\_of\_scope.json` ∪

`filtered.json` ∪ `non\_english.json`). See `reference.md` for the full file contracts and schema.



\## Where the static docs live



`render.py` holds \*\*no prose\*\* beyond the README's one-line header and the footer link

row. Everything explanatory is a hand-maintained file, edited directly (never

generated):



| file | holds |

|------|-------|

| `docs/METHODOLOGY.md` | how the list is built; what every column means; where `Pos`/`+Stars` come from |

| `CONTRIBUTING.md` | which files are generated, and which lever to pull to change the output |

| `docs/DISCLAIMER.md` | no-endorsement, third-party links, trademarks, removals, and the licensing note |

| `LICENSE` | the CC0-1.0 text itself — the only place it lives; don't restate it in a doc |



Keep the README body noise-free: a new explanation belongs in `METHODOLOGY.md`, not in

a note under a table. Don't restate config values (`min\_stars`, `window\_days`) in these

docs — reference the key so `config.json` stays the single source of truth.



The scripts are \*\*stdlib-only\*\* (no pip installs) and must stay that way.



\## The three exclusion sets (orthogonal)



\- \*\*`out\_of\_scope.json` — AUTO, CI-owned.\*\* "Not AI/Claude." Derived from

&#x20; `repos.json` + `scope\_filter` every run. \*\*Never hand-edit it\*\* — if something is

&#x20; misclassified, fix the \*rules\* in `config.json` (single source of truth).

\- \*\*`non\_english.json` — AUTO, render-owned.\*\* "Description isn't English."

&#x20; Derived by `render.py` from `repos.json` every run: any otherwise-publishable

&#x20; repo whose GitHub description is ≥ `render.non\_english\_threshold` non-Latin

&#x20; letters, recorded with its measured share. \*\*Never hand-edit it\*\* — move the

&#x20; threshold in `config.json` instead. Sited at render because that is where a repo

&#x20; becomes \*visible\*; it needs no network, so it costs the offline half nothing.

\- \*\*`filtered.json` — MANUAL, human-owned.\*\* Repos that \*are\* AI/Claude-adjacent

&#x20; (they pass scope) but are excluded as \*\*redundant\*\*. Each entry is

&#x20; `{ "repo\_id": "owner/name", "reason": "..." }` (a bare string is also tolerated).

&#x20; This is the \*\*only\*\* editorial lever; there is \*\*no allowlist\*\*. Established

&#x20; categories:

&#x20; 1. \*\*Competing coding-agent CLIs / editors\*\* — single-vendor / non-Claude

&#x20;    (e.g. `google-gemini/gemini-cli`, `openai/codex`, `voideditor/void`).

&#x20; 2. \*\*API gateways / proxies / resellers\*\* (e.g. `songquanpeng/one-api`,

&#x20;    `BerriAI/litellm`, `QuantumNous/new-api`).

&#x20; 3. \*\*Generic AI apps / clients / platforms\*\* — chat UIs, low/no-code builders,

&#x20;    "AI second brain" apps (e.g. `danny-avila/LibreChat`, `khoj-ai/khoj`).

&#x20; 4. \*\*Leaked / rights-infringing content\*\* — republished proprietary system

&#x20;    prompts, credentials, closed-source material (e.g.

&#x20;    `asgeirtj/system\_prompts\_leaks`). Excluded on legal/editorial grounds.

&#x20; 5. \*\*Non-English README\*\* — the published list is English-language. The

&#x20;    \*description\* half of this rule is automatic (`non\_english.json` above); a

&#x20;    repo with an English description but a primarily non-English \*\*README\*\*

&#x20;    still belongs here, because reading a README needs the network and

&#x20;    `render.py` never networks. \*\*Bilingual is fine as long as the main one is

&#x20;    English\*\* — `farion1231/cc-switch` ships an English `README.md` with

&#x20;    translations beside it and stays. Nothing enforces this half, so it decays

&#x20;    silently — re-check it in every audit (step 5 below).



&#x20; (Generic \*\*non-AI\*\* repos that match only by keyword belong in neither file —

&#x20; they fail `scope\_filter` and land in `out\_of\_scope.json` automatically.)



\## Working on this



\- \*\*Adjust scope\*\* (what counts as in-ecosystem) — `scope\_filter` in `config.json`.

&#x20; This drives `out\_of\_scope.json`. Loosen a term to rescue a false positive; tighten

&#x20; to push a keyword-only match out. \*\*`scope\_filter` and `min\_stars` are applied by

&#x20; `fetch.py` during the sweep, not by render\*\* — editing them takes effect on the next

&#x20; daily sweep (or a manual `fetch.py` run / a `refresh-ranking` `workflow\_dispatch`).

&#x20; A push to `config.json` does NOT trigger the on-edit re-render (that would publish a

&#x20; README that ignores the change); only `filtered.json` edits re-render instantly.

\- \*\*Improve categorization\*\* — `category\_rules` (`topic\_map` / `keyword\_rules`) in

&#x20; `config.json`; `render.py` assigns the category and groups by it. If you add a new

&#x20; category, also add its heading to `render.category\_order` (must stay in sync, or it

&#x20; falls into "Other"). Rules are applied in this order, first hit wins:

&#x20; `match\_owner` → keyword rules flagged `"beats\_topics": true` → `topic\_map` →

&#x20; the remaining keyword rules (in file order) → `default\_category`. Reach for

&#x20; `beats\_topics` when the signal describes what a repo \*is\* and its topics

&#x20; describe something else — a course tags the subject it teaches (`mcp`,

&#x20; `agents`), so "Learning \& guides" must outrank `topic\_map` to catch it.

&#x20; Verify any rule change by diffing the assignment for the whole published set

&#x20; (categorize every repo before and after), not by spot-checking one repo.

\- \*\*Change how many are published\*\* — `render.render\_count` in `config.json`.

\- \*\*Re-tune the English-language cutoff\*\* — `render.non\_english\_threshold` in

&#x20; `config.json`; render applies it immediately, no sweep needed. Calibration: the

&#x20; five repos it removes score 0.56–0.78, while bilingual `farion1231/cc-switch`

&#x20; scores 0.001.

\- \*\*Change the momentum window / Trending size\*\* — `render.trend.window\_days` and

&#x20; `render.trend.trending\_size` in `config.json`. `window\_days` drives `Pos`, `+Stars`

&#x20; and the Trending cut alike (one baseline, one span).

\- \*\*Change the table layout / columns / Table of Contents\*\* — `helpers/render.py`.

&#x20; All tables are assembled from the shared `COL\_\*` specs and `table()`, so add or

&#x20; reorder a column there once instead of per table.

\- \*\*Exclude an AI-adjacent-but-redundant repo\*\* — add a `{ repo\_id, reason }` entry

&#x20; to `helpers/filtered.json`.

\- \*\*Audit classification\*\* — run the CLASSIFICATION AUDIT below.



\## Critical constraints



\- `helpers/fetch.py` — exhaustive sweep + auto scope classification; reads

&#x20; `helpers/config.json`, writes `helpers/repos.json` + `helpers/out\_of\_scope.json`.

&#x20; Networked. No categorize/brief/rank-to-N/README.

\- `helpers/render.py` — reads `repos.json` + `out\_of\_scope.json` + `filtered.json`,

&#x20; selects the top-N, writes `non\_english.json` + `repos\_to\_render.json` +

&#x20; `README.md`. \*\*Never networks.\*\*

\- `helpers/trend.py` — the \*\*only\*\* git-reading module, as `ghclient.py` is the only

&#x20; networking one. Keep git out of `render.py`; keep `trend.py` best-effort (it returns

&#x20; `None` instead of raising, so a missing baseline degrades a column rather than

&#x20; failing a run). It reads nothing but committed `repos.json` blobs and writes nothing.

\- Discovery stays \*\*algorithmic\*\* (an exhaustive sweep), never a hand-maintained

&#x20; allowlist. `filtered.json` is the only editorial lever.

\- Keep scripts \*\*stdlib-only\*\* — no third-party packages.

\- Preserve separation: `fetch.py` writes only `repos.json`/`out\_of\_scope.json`;

&#x20; `render.py` reads those + `filtered.json` and writes only

&#x20; `non\_english.json`/`repos\_to\_render.json`/`README.md`. Both CI workflows `git add`

&#x20; an explicit file list — a new generated file must be added there too, or it is

&#x20; regenerated every run and never committed.

\- Any `repos.json` schema change must update the `fetch.py` writer, the `render.py`

&#x20; reader, AND this doc + `reference.md` in lockstep.

\- The pipeline stays \*\*idempotent\*\* and \*\*deterministic\*\*: same inputs → identical

&#x20; outputs (modulo `generated\_at`).

\- `render.py` must remain safe to re-run anytime (no network, atomic write).

\- The big generated files (`repos.json`, `out\_of\_scope.json`) are committed and have

&#x20; a \*\*single writer\*\* (the daily job); don't add a second writer. Rate limits are

&#x20; real — `ghclient.py` paces calls; don't remove the throttling.



\## CLASSIFICATION AUDIT



The sweep is exhaustive, so there is nothing to "discover" — every repo ≥ `min\_stars`

is already in `repos.json`. Auditing means checking that each repo is in the \*right\*

bucket. \*\*`grep` the large files; don't read them whole.\*\* Note that

`out\_of\_scope.json` and `repos\_to\_render.json` hold only repo references (`repo\_id` /

`full\_name`); their stars/description/topics live in `repos.json` — join on the name

(`grep` the id in `repos.json`) when you need the metadata to judge a repo.



1\. \*\*Scope false positives\*\* (ecosystem repos wrongly auto-excluded): scan

&#x20;  `out\_of\_scope.json` for repo names that look genuinely Claude/agent/MCP-related,

&#x20;  then check their description/topics in `repos.json`. Fix by loosening/adding a

&#x20;  `scope\_filter` term in `config.json` (never hand-edit `out\_of\_scope.json`).

2\. \*\*Scope false negatives\*\* (off-topic repos that slipped into the published set):

&#x20;  inspect `repos\_to\_render.json` (join `repos.json` for metadata); if a keyword-only

&#x20;  match shouldn't be in scope, tighten `scope\_filter`.

3\. \*\*Editorial redundancy\*\* (AI-adjacent but not worth listing): add the repo to

&#x20;  `helpers/filtered.json` with a `reason`.

4\. \*\*Renamed filtered repos\*\* — the one check that needs the network, and the one that

&#x20;  silently breaks the denylist. `render.py` prints a `note:` counting the

&#x20;  `filtered.json` entries outside the universe. Most are \*\*dormant\*\*, not dead: an

&#x20;  excluded repo that slipped under `min\_stars` left `repos.json` but keeps its

&#x20;  exclusion for when it climbs back — \*\*don't delete those.\*\* A \*renamed\* repo hides

&#x20;  in the same bucket, and its old id now filters nothing, so it gets published against

&#x20;  an explicit decision. Separate the two by asking GitHub, which follows renames:

&#x20;  ```sh

&#x20;  python3 -c "

&#x20;  import json

&#x20;  u={r\['full\_name'].lower() for r in json.load(open('helpers/repos.json'))\['repos']}

&#x20;  f=json.load(open('helpers/filtered.json'))\['filtered']

&#x20;  print('\\n'.join(e\['repo\_id'] for e in f if e\['repo\_id'].lower() not in u))" |

&#x20;  while read -r id; do

&#x20;    printf '%s\\t%s\\n' "$id" "$(gh api "repos/$id" --jq '\[.full\_name,.stargazers\_count]|@tsv' 2>/dev/null || echo 404)"

&#x20;  done

&#x20;  ```

&#x20;  A returned `full\_name` that differs from the requested id is a rename: repoint the

&#x20;  entry (keep the `reason`, append `(renamed from <old>)`). A `404` is genuinely gone —

&#x20;  drop it. Everything else is dormant — leave it alone.

&#x20;  Expect dropping a `404` to shift `Pos` by one for every repo below it: the column

&#x20;  re-ranks the baseline snapshot with \*today's\* exclusions, and the deleted repo is

&#x20;  still in that older `repos.json`. It self-heals once the baseline rolls past the

&#x20;  repo's disappearance — don't chase it.

5\. \*\*Non-English READMEs\*\* in the published set (exclusion category 5 above) —

&#x20;  descriptions are now gated automatically in `render.py`, so this audit covers

&#x20;  the half that still can't be: a repo with an English description whose primary

&#x20;  README is not English. It needs the network (`gh api`), which is why it is a

&#x20;  skill-local script and not a pipeline stage:

&#x20;  ```sh

&#x20;  python3 .claude/skills/maintain-ranking-scripts/audit\_language.py

&#x20;  ```

&#x20;  It prints a per-repo `desc`/`readme` ratio to stderr and the hits (either over

&#x20;  `render.non\_english\_threshold`) as JSON on stdout. A `desc` hit means the gate

&#x20;  regressed — fix `render.py`, don't hand-file it. A `readme`-only hit goes to

&#x20;  `filtered.json` with the reason `non-English README`.

6\. Never hand-edit `README.md`, `repos.json`, `out\_of\_scope.json`,

&#x20;  `non\_english.json`, or `repos\_to\_render.json`, and never add an allowlist.



\## Notes



\- The repo intentionally has \*\*no Python deps\*\*; don't add a `requirements.txt`.

\- If you change the `repos.json` schema, bump `schema\_version` and the docs.

\- `render.py` has a min-repo floor on the \*\*published set\*\*; respect it. It also

&#x20; warns (non-fatal) when "Other" reaches `render.other\_max` — refine

&#x20; `category\_rules` / `category\_order`.

