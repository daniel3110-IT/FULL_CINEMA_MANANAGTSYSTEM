# Agent Routing — Which Doc to Read for Which Task

> Entry point for AI agents and humans: **which** doc to read for **which** task.
> Behaviour rules: [`../../AGENT.md`](../../AGENT.md) · hard code rules:
> [`coding-guidelines.md`](coding-guidelines.md) · stack/flows:
> [`high-level-architecture.md`](high-level-architecture.md).
> **Cleaned 2026-12-28** — archived folder references (`flach/`, `archive/architecture_v2/`)
> removed from active routing (audit finding C-03). Language: English.

## 1. Precedence (highest first)

| Rank | Source | Binding for |
|:-:|---|---|
| 1 | [`../../AGENT.md`](../../AGENT.md) | Agent behaviour, output contract, DoD |
| 2 | `archive/architecture_v2/07_code_style_guide.md` | Code style (gate-enforced, archived copy) |
| 3 | [`coding-guidelines.md`](coding-guidelines.md) | Condensed hard rules — subset of #2, never a contradiction |
| 4 | [`high-level-architecture.md`](high-level-architecture.md) | Stack, entry points, flows (as-built) |
| 5 | [`../project/topics/`](../project/topics) | What a revision must deliver (active hub) |
| 6 | `../guidelines/` deep docs | Deep reference (infrastructure, design system) |
| 7 | `../archive/` | Historical — reference only, never active routing |

Conflict → the higher rank wins. If #2 and #3 disagree, fix #3 in the same change.

## 2. Doc routing (pick one row, read only that)

| Task | Read | Do not read |
|---|---|---|
| Bug in a page/route | `AGENT.md` §3 + the page file (line range) | `docs/` entirely |
| DB column/table change | `project/topics/03_Database_and_DataModels/` | full ER diagram |
| New client feature | `project/topics/01_Vision_and_Concept/` + `_New_Topics.md` | archive |
| API route change | `app/api/openapi.yaml` + `05_openapi/` spec | rest of docs |
| Auth / roles / permissions | `project/topics/04_Backend_and_API/` (auth & RBAC) | `CODE_GUIDELINES.md` |
| LDAP / Nextcloud | `project/topics/02_Architecture_and_SystemDesign/04_integration_architecture.md` | archive |
| Docker dev stack | `../01-guides/prod-5container-deploy.md` + `project/topics/08_DevOps_Security_and_Deployment/` | root `README.md` |
| Production deploy | `../operations/production_runbook.md` | `../03_guides/GUIDE.md` |
| UI / CSS / tokens | `../guidelines/DESIGN_SYSTEM.md` §2–3 | `design_analysis.md` |
| Tests | header of the relevant `dev_and_test/tests/*` + `../guidelines/TESTING_AND_QA.md` §3 | rest |
| Status / effort report | `../reference/status_history/current_state.md` + effort doc | archive |
| Style question | `coding-guidelines.md`, then style guide §1–3 | `CODE_GUIDELINES.md` |
| Legacy behaviour ("why is it like this?") | `../reference/status_history/change_system.md` | `../legacy/` |
| Assets / generators / mascots | [`../toolbox/generators/README.md`](../toolbox/generators/README.md) | — |
| Asset storage & naming | `app/assets/` (runtime CSS/JS/img) · `app/media/` (posters, ads) | — |
| Audit & screenshot playbook (Rev. 115) | [`../AUDIT/README.md`](../AUDIT/README.md) | — |

## 3. Context budgets (enforce them)

| Task size | Input budget | Open | Output |
|---|---|---|---|
| Micro fix (typo, missing null check) | ≤ 3 k tokens | 1 file, one range | diff ≤ 20 lines |
| Small change (1 function / 1 route) | ≤ 8 k tokens | 2 files | diff ≤ 80 lines |
| Feature slice | ≤ 20 k tokens | 3–5 files | diff + 1 test/verification |
| Review / audit | ≤ 30 k tokens | 5–8 files | findings table |

Exceeding 2× the budget → stop and request a narrower scope instead of reading more.

## 4. Folder routing for new documents

| Content | Folder | Naming |
|---|---|---|
| Requirement not yet implemented | `project/topics/00_OPEN_TOPICS/` | `<rev>/…` |
| Setup / operating instructions | `../guides/` (`setup/`, `operations/`) | kebab-case |
| Architecture, data model, API, design | `../02-architecture/` or `project/topics/02–05 domains` | kebab-case |
| Status, history, estimates | `../reference/status_history/` | kebab-case |
| Machine-readable spec | `../05_openapi/` | `<api>.yaml` |
| Free generators / asset pipelines | `../toolbox/` | kebab-case |
| Generated visual assets | `../assets/<type>/` | `<type>-<seq>-<desc>` |
| Superseded content | `../archive/` | unchanged name |

Lowercase kebab-case, English, revision prefix when it belongs to one revision.

## 5. Update obligations per change

| Trigger | Must update |
|---|---|
| Behaviour, route, page, schema changed | `../reference/status_history/current_state.md` |
| New / renamed / deleted doc file | `../README.md` (master index) |
| Style rule changed | style guide **and** `coding-guidelines.md` |
| New integration or flag | `project/topics/02_Architecture_and_SystemDesign/04_integration_architecture.md` + [`high-level-architecture.md`](high-level-architecture.md) §4 |

## 6. Documentation gates

- Every relative link resolves (verify before commit; broken links are a defect).
- English only — German allowed solely inside quoted UI labels, DB values and seeded data.
- No secrets outside `.env`; `test_credentials.md` stays strictly fictional.
- Counts/LOC carry a measurement date; no unsourced numbers.
- `python3 dev_and_test/tools_dev/code_audit.py` exits 0 (also scans docs for secret patterns).

## 7. Anti-patterns

- Second document for the same topic (link instead).
- Wall-of-text sections without a table, list or heading every ~10 lines.
- Undated metrics, "TODO" without an owner, screenshots of text.
- Documenting flags, routes or tables that do not exist in the code.
- Pasting whole source files into docs — quote ≤ 10 lines and point to the path.
