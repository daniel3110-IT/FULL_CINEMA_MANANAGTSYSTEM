> **⚠️ MOVED (2026-12-28):** canonical router now at
> [`../02-architecture/agent-routing.md`](../agent-routing.md)
> (archived-folder references cleaned). Content below is a frozen copy — edit the new file.


# GUIDELINES.md — Agent documentation router

> Entry point for AI agents and humans: **which** doc to read for **which** task.
> Behaviour rules: [`../../AGENT.md`](../../../AGENT.md) · hard code rules: [`CODING_GUIDELINES.md`](CODING_GUIDELINES.md)
> · stack/flows: [`ARCHITECTURE.md`](ARCHITECTURE.md) · task cards: [`PROMPT_TEMPLATES.md`](PROMPT_TEMPLATES.md).
> Status: Rev. 39 · 14.12.2026. Language: English.

## 1. Precedence (highest first)

| Rank | Source | Binding for |
|:-:|---|---|
| 1 | [`../../AGENT.md`](../../../AGENT.md) | Agent behaviour, output contract, DoD |
| 2 | [`archive/architecture_v2/07_code_style_guide.md`](../../archive/architecture_v2/07_code_style_guide.md) | Code style (gate-enforced) |
| 3 | [`CODING_GUIDELINES.md`](CODING_GUIDELINES.md) | Condensed hard rules — subset of #2, never a contradiction |
| 4 | [`ARCHITECTURE.md`](ARCHITECTURE.md) | Stack, entry points, flows (as-built) |
| 5 | [`../project/topics/`](../../project/topics) | What a revision must deliver (active hub; `project/requirements/` retired) |
| 6 | [`flach/`](../../archive/flach), [`SYSTEM_INFRASTRUCTURE.md`](SYSTEM_INFRASTRUCTURE.md), [`DESIGN_SYSTEM.md`](DESIGN_SYSTEM.md) | Deep reference |
| 7 | [`legacy/`](../../archive/legacy), [`CODE_GUIDELINES.md`](CODE_GUIDELINES.md) | Historical / long-form, non-binding |

Conflict → the higher rank wins. If #2 and #3 disagree, fix #3 in the same change.

## 2. Doc routing (pick one row, read only that)

| Task | Read | Do not read |
|---|---|---|
| Bug in a page/route | `AGENT.md` §3 + the page file (line range) | `docs/` entirely |
| DB column/table change | `archive/architecture_v2/02_data_model.md` – target table only | full ER diagram |
| New client feature | `../project/topics/01_Vision_and_Concept/` + `_New_Topics.md` | `flach/` |
| API route change | `app/api/openapi.yaml` + `flach/API_SPECIFICATION.md` §1 | rest of flach |
| Auth / roles / permissions | `archive/architecture_v2/06_integration_decoupling_rev39.md` §3 | `CODE_GUIDELINES.md` |
| LDAP / Nextcloud | `archive/architecture_v2/06_integration_decoupling_rev39.md` §1, §5 | `flach/` |
| Docker dev stack | `flach/INSTALLATION_DOCKER_CONTAINERS.md` | root `README.md` |
| Production deploy | `03_guides/GUIDE_Production.md` | `GUIDE.md` |
| UI / CSS / tokens | `DESIGN_SYSTEM.md` §2–3 | `design_analysis.md` |
| Tests | header of the relevant `dev_and_test/tests/*` + `flach/TESTING_AND_QA.md` §3 | rest |
| Status / effort report | `reference/status_history/current_state.md` + effort doc ch. 10 | `flach/` |
| Style question | `CODING_GUIDELINES.md`, then style guide §1–3 | `CODE_GUIDELINES.md` |
| Legacy behaviour ("why is it like this?") | `reference/status_history/change_system.md` | `legacy/` |
| Reusable project setup | `blueprint/PROJECT_BLUEPRINT.md` | — |

## 3. Context budgets (enforce them)

| Task size | Input budget | Open | Output |
|---|---|---|---|
| Micro fix (typo, missing null check) | ≤ 3 k tokens | 1 file, one range | diff ≤ 20 lines |
| Small change (1 function / 1 route) | ≤ 8 k tokens | 2 files | diff ≤ 80 lines |
| Feature slice | ≤ 20 k tokens | 3–5 files | diff + 1 test/verification |
| Review / audit | ≤ 30 k tokens | 5–8 files | findings table |

Exceeding 2× the budget → stop and request a narrower scope instead of reading more.

## 4. Document structure template

```
# <Title> (Rev. N)
> **Status:** implemented|planned · **Source of truth for:** <scope> · <date>
## 1. <Topic>     ← tables and bullets, not prose
```

Rules: one `H1` · paragraphs ≤ 3 lines · a table beats prose · one topic = one file (link the rest) · every number is dated (`measured 14.12.2026`) · no changelog inside a reference doc.

## 5. Folder routing for new documents

| Content | Folder | Naming |
|---|---|---|
| Requirement not yet implemented | `00_future_project/` | `requirement_<topic>.md` |
| Requirement delivered in Rev. N | `project/requirements/` | `requirement_revN_<topic>.md` |
| Architecture, data model, API, design, style | `archive/architecture_v2/` | `NN_<topic>.md` |
| Operating instructions | `03_guides/` | `GUIDE_<topic>.md` |
| Status, history, estimates | `reference/status_history/` | `<topic>.md` |
| Machine-readable spec | `05_openapi/` | `<api>.yaml` |
| Reusable project template | `blueprint/` | `PROJECT_BLUEPRINT.md` + `templates/` |
| Superseded content | `legacy/` | unchanged name |

Lowercase snake_case, English, revision prefix when it belongs to one revision.

## 6. Update obligations per change

| Trigger | Must update |
|---|---|
| Behaviour, route, page, schema changed | `reference/status_history/current_state.md` chapter 3x |
| New / renamed / deleted doc file | `README.md` (this index) |
| Requirement implemented | move file `00_future_project/` → `project/requirements/`, rename with `revN_` |
| Client-visible feature | root `README.md` feature highlight (Rev. N) |
| Style rule changed | `archive/architecture_v2/07_code_style_guide.md` **and** `CODING_GUIDELINES.md` |
| New integration or flag | `archive/architecture_v2/06_integration_decoupling_rev39.md` + `ARCHITECTURE.md` §5 |

## 7. Documentation gates

- Every relative link resolves (verify before commit; broken links are a defect).
- English only — German is allowed solely inside quoted UI labels, DB values and seeded data.
- No secrets outside `.env`; `../test_credentials.md` stays strictly fictional.
- Counts/LOC carry a measurement date; no unsourced numbers.
- `python3 dev_and_test/tools_dev/code_audit.py` exits 0 (also scans docs for secret patterns).

## 8. Anti-patterns

- Second document for the same topic (link instead, per §1).
- Wall-of-text sections without a table, list or heading every ~10 lines.
- Undated metrics, "TODO" without an owner, screenshots of text.
- Documenting flags, routes or tables that do not exist in the code.
- Pasting whole source files into docs — quote ≤ 10 lines and point to the path.

## 9. Rev. 53 routing quick reference

| Task | Read / touch |
|---|---|
| Seat holds / booking race | `app/includes/seats_lock.php`, `app/controllers/seats.php`, `project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` §4 |
| Dynamic pricing | `app/includes/pricing_rules.php`, `app/controllers/admin_pricing_rules.php` |
| Loyalty points | `app/includes/loyalty.php`, `app/controllers/admin_loyalty.php` |
| QR e-ticket payload | `app/includes/qr_ticket.php` |
| QR ticket scan | `app/controllers/admin_scan.php`, `app/views/admin_scan.php` |
| Loyalty redemption | `app/controllers/seats.php` (`loyalty_redeem`), `app/includes/loyalty.php` |
| Webhook queue UI | `app/controllers/admin_webhooks.php`, `app/includes/webhooks.php` |
| Rev. 53 status / audit | `project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` |

