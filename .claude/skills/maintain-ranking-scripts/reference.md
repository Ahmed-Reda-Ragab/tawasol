\# maintain-ranking-scripts — reference



Extended reference for the ranking pipeline: file contracts, the `repos.json`

schema, config keys, failure modes, and rationale. The top-level `SKILL.md` is the

quick map; this is the detail.



\## Pipeline data flow



```

config.json ─► fetch.py ─► repos.json ────────────┐                repos\_to\_render.json

(knobs)        (network)   out\_of\_scope.json (auto)│                README.md

&#x20;                                                  ├─► render.py ─► non\_english.json (auto)

&#x20;                          filtered.json ──────────┘   (offline)

&#x20;                          (manual editorial)          ▲

&#x20;                                                      │

&#x20;             git history of repos.json ─► trend.py ───┘

&#x20;             (past daily commits)         (git, offline)

```



\- \*\*`fetch.py`\*\* is the only networked component. It sweeps the full ≥ `min\_stars`

&#x20; universe, writes `repos.json`, classifies scope-fails into `out\_of\_scope.json`,

&#x20; then stops. No Markdown, no categorization, no top-N.

\- \*\*`render.py`\*\* is pure CPU: it reads `repos.json` + the two stored exclusion sets,

&#x20; derives a third (non-English by description) into `non\_english.json`, selects the

&#x20; published top-N into `repos\_to\_render.json`, and writes `README.md`.

&#x20; Re-runnable anytime, deterministic, no network.

\- \*\*`trend.py`\*\* is the only git-reading component, and the momentum columns' sole

&#x20; input. It pulls \*\*one\*\* older committed `repos.json` blob (`git log --before` +

&#x20; `git show`) — the newest at least `render.trend.window\_days` old — and does the delta

&#x20; math; `Pos` and `+Stars` both derive from that single baseline, so they can never

&#x20; describe different spans. It writes nothing and never networks, and returns `None`

&#x20; rather than raising, so an unavailable baseline costs the columns, not the run.

\- \*\*The static docs\*\* (`docs/METHODOLOGY.md`, `CONTRIBUTING.md`,

&#x20; `docs/DISCLAIMER.md`, plus the root `LICENSE`) are outside the pipeline entirely:

&#x20; hand-maintained, never generated, linked from the README footer. `render.py` emits

&#x20; tables plus that footer and nothing else. The licensing note lives as a bullet in

&#x20; `DISCLAIMER.md`; `LICENSE` holds the CC0 text and is never paraphrased into a doc.

\- \*\*`config.json`\*\* holds every knob. Changing scope/categories/count is a config

&#x20; edit, not a code edit.



\## The five data files



| file | writer | role |

|------|--------|------|

| `repos.json` | `fetch.py` (daily) | the full universe: every repo ≥ `min\_stars`, metadata only |

| `out\_of\_scope.json` | `fetch.py` (daily) | AUTO: universe entries that fail `scope\_filter` (not AI/Claude) |

| `filtered.json` | human | MANUAL: AI-adjacent but redundant editorial exclusions |

| `non\_english.json` | `render.py` | AUTO: otherwise-publishable repos whose description is ≥ `render.non\_english\_threshold` non-Latin |

| `repos\_to\_render.json` | `render.py` | DERIVED: the published top-N (universe − out\_of\_scope − filtered − non\_english − archived) |



Universe partition: `repos.json` ⊇ (`out\_of\_scope.json` ∪ `filtered.json` ∪

`non\_english.json`), and `non\_english.json` is disjoint from the other two — it

records only repos that would otherwise have been publishable.

\*\*Single source of truth for "in scope" is `config.json`'s `scope\_filter`\*\* —

`out\_of\_scope.json` is a materialized cache of it, regenerated every run.



\## repos.json schema (`schema\_version: 3`)



Top-level keys: `generated\_at`, `generator`, `schema\_version`, `min\_stars`,

`count`, `repos\[]`. Entries are stars-sorted (desc).



| field | type | notes |

|-------|------|-------|

| `full\_name` | str | `owner/name` |

| `stars` | int | stargazers at sweep time |

| `description` | str | upstream description (may be empty) |

| `topics` | list | GitHub topics |

| `archived` | bool | kept in the universe; excluded at render |



(No `rank`/`url`/`sources`/`redirected\_from`/`readme\_raw` — render derives `url`

from `full\_name` and assigns display rank within the published set.)



`out\_of\_scope.json`: `{ description, generated\_at, min\_stars, count, out\_of\_scope:

\[repo\_id, ...] }` — repo references only (full\_name strings); stars/description/

topics live in repos.json, never duplicated here (join on full\_name to audit).

`filtered.json`: `{ description, filtered: \[{ repo\_id, reason }] }` (only

`repo\_id` affects filtering; `reason` is human-only; a bare string is tolerated;

stars/description/tags are NOT stored — they live in `repos.json`). Entries matching

nothing in the universe are \*\*normal\*\*, not rot: an excluded repo that slips under

`min\_stars` keeps its exclusion for when it returns. Only a \*renamed\* id is dead, and

telling the two apart needs GitHub — see the CLASSIFICATION AUDIT in `SKILL.md`.

`repos\_to\_render.json`: `{ generated\_at, generator, count, repos: \[full\_name, ...] }`

— repo references only, in rank (stars-descending) order; metadata lives in

`repos.json` (join on `full\_name`), never duplicated here.



\## config.json keys



| key | meaning |

|-----|---------|

| `top\_table\_size` | size of the leaderboard table in the README |

| `min\_stars` | floor for inclusion (sweep lower bound) |

| `fetch.floor\_fraction` | min sweep coverage (swept / live total) before fetch will overwrite |

| `render.render\_count` | size of the published set written to `repos\_to\_render.json` |

| `render.trend.window\_days` | lookback for the single momentum baseline — drives `Pos`, `+Stars` and the Trending cut |

| `render.trend.trending\_size` | rows in the "Trending this week" table |

| `render.category\_order` | ordered category headings in the README |

| `render.other\_category\_label` | label for the catch-all bucket |

| `render.other\_max` | warn threshold for the catch-all size |

| `brief.max\_chars` | truncation for the description brief |

| `scope\_filter` | relevance classifier (`require\_match` + `any` terms) → drives `out\_of\_scope.json` |

| `category\_rules` | `topic\_map` + `keyword\_rules` + `default\_category`; applied `match\_owner` → `beats\_topics` keyword rules → `topic\_map` → remaining keyword rules → default |

| `http.user\_agent` | UA string for API calls |



\## Failure modes \& guarantees



\- \*\*Rate limits.\*\* `ghclient.py` paces each API class and backs off on 403/429 +

&#x20; `Retry-After`. A run that still exhausts retries raises and the workflow fails

&#x20; \*\*without\*\* overwriting `repos.json` (stale data beats wrong data).

\- \*\*Low coverage.\*\* If the sweep returns < `floor\_fraction` of the live ≥

&#x20; `min\_stars` total, `fetch.py` aborts rather than publish a half-empty universe.

\- \*\*Min-repo floor.\*\* `render.py` refuses to write a README if the \*published set\*

&#x20; drops below its floor (guards a bad `filtered.json` / scope regression).

\- \*\*Missing momentum baseline.\*\* `trend.py` needs an older `repos.json` commit. A

&#x20; depth-1 clone, a missing `git`, or a repo younger than `window\_days` yields no

&#x20; baseline: `render.py` logs a WARNING, drops the `Pos`/`+Stars` columns and the

&#x20; Trending section, and still writes a valid README with exit 0. This is why \*\*both

&#x20; workflows check out with `fetch-depth: 0`\*\* — the failure is silent in the output,

&#x20; visible only in the log, so CI must never rely on noticing it.

\- \*\*Determinism.\*\* Same inputs → identical outputs (modulo `generated\_at`).

&#x20; `render.py` is a pure function of its inputs — including the git history it reads,

&#x20; which is append-only in practice. Both baselines are anchored to `repos.json`'s own

&#x20; `generated\_at`, never to wall-clock time, so re-rendering the same commit tomorrow

&#x20; reproduces today's numbers.

\- \*\*Atomic writes.\*\* Every file is written to a temp path and `os.replace`d, so a

&#x20; crash never leaves a partial file.

\- \*\*No conflicts by construction.\*\* Each big file has one writer (the daily job);

&#x20; both workflows share the `refresh-ranking` concurrency group, and the commit step

&#x20; rebases before push to absorb any race.



\## Rationale notes



\- \*\*Why an exhaustive sweep?\*\* Scoped queries can silently miss a popular ecosystem

&#x20; repo. Sweeping every repo ≥ `min\_stars` makes coverage complete by construction;

&#x20; classification (not discovery) becomes the only thing to tune.

\- \*\*Why no allowlist?\*\* A hand-maintained include list rots and biases. Keeping the

&#x20; universe algorithmic means the ranking reflects real ecosystem signal.

\- \*\*Why two exclusion files?\*\* They're orthogonal axes: topical relevance (auto,

&#x20; rule-driven) vs editorial redundancy (manual). Separating them keeps CI and humans

&#x20; off each other's files — no merge conflicts.

\- \*\*Why keep filtered repos in `repos.json`?\*\* So the full set stays locally

&#x20; analyzable; exclusion happens only at render.

\- \*\*Why split fetch/render?\*\* Network and formatting have different failure modes

&#x20; and cadences. Re-rendering after an editorial edit shouldn't require re-sweeping.

\- \*\*Why read star history from git instead of a `stars\_history.json`?\*\* The daily job

&#x20; already commits a full `repos.json`, so the series exists whether or not we

&#x20; duplicate it. A dedicated history file would add a second writer to the artifact set

&#x20; (the thing the single-writer rule exists to prevent), another schema to migrate, and

&#x20; a file that can drift out of sync with the snapshots it summarizes. The cost of

&#x20; reading git instead is one dependency — the clone must have history, hence

&#x20; `fetch-depth: 0` — which is a one-line CI setting against \~1 MB of packed history.

\- \*\*Why is `Pos` computed with \*today's\* exclusion sets?\*\* Ranking a historical

&#x20; universe with today's `filtered.json` / `out\_of\_scope.json` keeps the column a

&#x20; measure of star movement. Using each snapshot's own exclusions would make every

&#x20; editorial edit look like a mass rank shift.

\- \*\*Why one baseline instead of two?\*\* An earlier cut had `Pos` day-over-day and

&#x20; `+Stars` weekly. Two adjacent columns over different spans is a readability trap

&#x20; that no amount of footnoting fixes, and it doubled the git reads and the failure

&#x20; modes. One snapshot, one span, no note needed.

