# 06 — COST & WORKFLOW OPTIMIZATION (FinOps + QA)

> **Roles:** *FinOps & AI-Workflow Lead* + *QA & Release Lead*
> **Primary source:** `docs/reference/finops/ledger.md` (Single Source of Truth), read 2026-12-19.
> **Date:** 2026-12-19 · **HEAD:** `65809c2`

---

## 1. Ledger state

| Metric | Value | Source |
|---|---|---|
| **Period 1 cap** (15.11→15.12.2026) | **$20.00** | `docs/reference/finops/ledger.md:13-15` |
| **Period 1 actuals** | **$73.91 → 3.7× over cap** | `ledger.md:17` |
| Volume | 2,056 M tokens · 7,066 requests · 8 models | `ledger.md:17,56` |
| Frontier/escalation share | **78.7 % of spend** — Opus 5.5 $28.09 · Qwen 3.6 Plus $25.43 · Qwen4 Max $4.20 · Haiku $0.41 = $58.13 | `ledger.md:18-19` |
| **Period 2** (from 16.12.2026) | cap **$15.00 proposed — owner approval still pending**; spent **$0.00** recorded | `ledger.md:22-26` |
| Ledger reference paths | `ledger.md:20,100-103` point at `docs/_project-templates/finops/…` which does not exist (D-08) — real path `docs/templates/_project-templates/finops/…` | `01` D-08 |

---

## 2. Root-cause analysis of the token burn (measured, not guessed)

| Cause (Period 1) | Evidence |
|---|---|
| 1. **Model drift** — the routing table was an unfilled placeholder → agents fell back to frontier models | prior cycle §06 |
| 2. **Docs lied → re-exploration loops** — dead doc references forced re-greps every session | `01` D-01…D-20 (still open) |
| 3. **Whole-file reads** instead of grep → line ranges | AGENT.md §2 |
| 4. **Unverifiable "DONE"** — ~15 host gates never closed → the same ground re-audited wave after wave | DV-1 |
| 5. **Unstructured wave prompts** without acceptance commands → iterative probing | prior cycle |

### 2.1 Addendum for this cycle (2026-12-19) — three new causes

| Cause | Evidence |
|---|---|
| 6. **False-clean static gate.** `python3 dev_and_test/tools_dev/code_audit.py` exits **0** on a tree that contains B-01, B-02, B-03, S-01, S-02 — because `code_audit.py:34-54` audits 19 PHP files of which 4 are post-MVC stub delegators (`pages/admin_containers.php`, `pages/admin_nextcloud.php`, `pages/admin_employees.php`, `pages/login.php`). Every "gate green" of the previous cycle was vacuous for the real controllers/views. | ran here: exit 0 "clean"; `08` §2 |
| 7. **Docs drift was reported but never fixed** — D-1…D-12 from the prior cycle are all still present (renumbered D-01…D-20). Agents pay the discovery cost every session. | `01` §2 |
| 8. **Prior execution plan never started** — F1–F7 (prior `05`) had zero tasks completed; B-1/B-2 survived a full cycle untouched. | `00` §3 |

**Conclusion:** the dominant cost driver is **unverifiable work** (causes 4, 6, 8). Fixing the verification scope is therefore the highest-leverage FinOps action of this cycle.

---

## 3. Hard guardrails (embedded in `00_PROJECT_TEMPLATES`)

| # | Rule | Where enforced |
|---|---|---|
| C-1 | **Model routing (Rev. 52):** PLAN = `qwen/qwen3.6-plus` (0.325 / 1.95 / 0.0325 per M); escalation `qwen/qwen4-max` only with explicit approval (<5 % of plan tokens); ACT = `deepseek/deepseek-v4.1-flash-1214` (0.036 / 0.380 / ≈0.002); aux: `deepseek/deepseek-v4.1-flash`, `qwen/qwen3.6-flash`, `qwen/qwen4-35b-a3b`. **No auto-switch to any frontier model — stop and ask.** | `AGENTS.md`; `finops/model-routing-table.md`; `roles/_routing_matrix.md` |
| C-2 | **Token split:** Act 80–85 % · Plan 14–18 % · escalation 1–2 % | `finops/llm-token-optimization.md` |
| C-3 | **Context economy:** grep before read; line ranges (40–120); batch independent reads in ONE call; never re-read after edit; stop when the acceptance command is writable | `AGENT.md` §2 |
| C-4 | **2-failure stop:** any gate failing twice → stop, report line + cause, no retry loop | `AGENT.md` §7; `workflows/05` |
| C-5 | **Budget checkpoints** 50/80/100 % per phase; ledger updated at each checkpoint | `docs/reference/finops/ledger.md` |
| C-6 | **Fresh thread per task**; one task = one doc from the routing table | `TEMPLATE_INDEX.md` |
| C-7 (new) | **No "gate green" claim unless the gate's scope covers the changed files.** `code_audit.py` must be widened (P2-2) before it may be quoted as proof again. | `08` §2, §5 |

---

## 4. Model routing table (Rev. 52 — OpenRouter only)

| Tier | Model (OpenRouter ID) | Role | $/1M in | $/1M out | $/1M cache | Use |
|---|---|---|---:|---:|---:|---|
| **Plan (primary)** | Qwen 3.6 Plus (`qwen/qwen3.6-plus`) | Plan | 0.325 | 1.950 | 0.0325 | architecture, planning, breakdowns, multi-file context |
| Plan escalation (rare, <5 % of plan tokens) | Qwen4 Max (`qwen/qwen4-max`) | Plan/escalation | 1.425 | 4.275 | 0.07125 | deep structure analysis, root-cause debugging — **ask first** |
| **Act (primary)** | DeepSeek V4.1 Flash 1214 (`deepseek/deepseek-v4.1-flash-1214`) | Act | 0.036 | 0.380 | ≈0.002 | code edits, terminal commands, test generation, iterative fixes |
| Act (support) | `deepseek/deepseek-v4.1-flash`, `qwen/qwen3.6-flash`, `qwen/qwen4-35b-a3b` | Act/Aux | — | — | — | light diffs, fallback routing |

Routing goes **exclusively through OpenRouter** (one key, one bill, 5.5 % credit fee). Cost model: `docs/reference/status_history/effort_estimate_ai_vs_developers.md` ch. 7, 10.4, 14.

---

## 5. Lead-to-Specialist chain of command (PLAN → ACT)

| Phase | Roles (model) | Output |
|---|---|---|
| **PLAN** | Product & Delivery Lead · Lead Software Engineer & Architect · Security Architect · DevOps Architect · Design & UI/UX Lead · QE Lead · FinOps & AI-Workflow Lead — **`qwen/qwen3.6-plus`** (escalate `qwen/qwen4-max` explicitly only) | Deepdrift reports `00`–`09` + phase plan with acceptance commands |
| **ACT** | Senior Full-Stack & DevOps Implementer · UI/UX Craft Specialist · Documentation & Template Steward — **`deepseek/deepseek-v4.1-flash-1214`** | code/docs diffs strictly per `05` + Proof-of-Work log |

**Deepdrift_Reports standard:** ≤10 `.md` per cycle (currently **10**: `00`–`09`); role tags, comparison tables, exact `path:line`, checklists; saved under `docs/reference/deepdrift_reports/Report_<DDMMYYYY>/` (one folder per analysis day; currently `Report_19122026/`); **never more than 10 `.md` per folder; no blind deletion** (prior findings stay traceable in `00` §3).

---

## 6. Proof-of-Work (QA & Release Lead) — "no task closed without evidence"

| Gate | Proof |
|---|---|
| Syntax | `php -l` (touched files) / `bash -n` / `py_compile` output |
| Static | `code_audit.py` exit 0 **on the widened scope** + `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` |
| Build/runtime | `verify_all.sh` table — or explicit `SKIP (host gate: <command>)`; **"host gate open" ≠ DONE** |
| UI | `test_dom_render.php` DOM assertions + screenshot review; "looks fine" is not evidence |
| Scope | `git --no-pager diff --stat` limited to the task |
| Report | files changed + command results, ≤3 lines; never claim a command ran that did not run |

**Self-check protocol before ending a session:** (1) re-run changed gates, (2) update this cycle's report status, (3) update the requirement/completion report, (4) record cost in `ledger.md` if an API cycle finished, (5) confirm the cycle folder still holds exactly 10 `.md` files (`ls docs/reference/deepdrift_reports/Report_<DDMMYYYY>/*.md | wc -l`).

---

## 7. Session cost accounting — 2026-12-19 (this Deepdrift cycle)

> **Model assignment (per the governing prompt):** PLAN MODE = **Qwen4 Max** (`qwen/qwen4-max`) · ACT MODE = **DeepSeek V4.1 Flash 1214** (`deepseek/deepseek-v4.1-flash-1214`).
> **Status:** *planning estimate* — not an OpenRouter invoice; replace with the actual usage export at the next ledger checkpoint (`docs/reference/finops/ledger.md` §3). Full derivation: `docs/reference/deepdrift_exports/Chat_Export_2026-12-19_Plan_Act.md` §6.

### 7.1 Rate card used (from `docs/reference/finops/ledger.md` §2, Rev 52)

| Model | $/1M in | $/1M out | $/1M cache-read |
|---|---:|---:|---:|
| Qwen4 Max (`qwen/qwen4-max`) — PLAN | 1.425 | 4.275 | 0.07125 |
| DeepSeek V4.1 Flash 1214 (`deepseek/deepseek-v4.1-flash-1214`) — ACT | 0.036 | 0.380 | ≈ 0.002 |

Plus the 5.5 % OpenRouter credit fee.

### 7.2 Estimated volumes (this session)

| Phase | Model | API requests (≈ assistant turns with tool calls) | Fresh input | Cache-read input | Output |
|---|---|---:|---:|---:|---:|
| PLAN (read-only audit) | Qwen4 Max | ≈ 48 | ≈ 0.22 M | ≈ 4.78 M | ≈ 25 k |
| ACT (10 reports, 117,208 bytes) | DeepSeek V4.1 Flash 1214 | ≈ 36 | ≈ 0.26 M | ≈ 8.34 M | ≈ 45 k |

Basis: 980 files in the repo; ≈ 0.7 MB of text inspected in PLAN (≈ 175 k tokens at ≈ 4 chars/token); 117,208 bytes of Markdown written in ACT; the context grows with every turn and each request re-sends the transcript (mostly served from the prompt cache).

### 7.3 Estimated cost (USD)

| Phase | Fresh in | Cache in | Output | Subtotal | incl. 5.5 % fee |
|---|---:|---:|---:|---:|---:|
| PLAN — Qwen4 Max | 0.31 | 0.34 | 0.11 | 0.76 | **≈ 0.80** |
| ACT — DeepSeek V4.1 Flash 1214 | 0.01 | 0.02 | 0.02 | 0.04 | **≈ 0.05** |
| **Total** | | | | **≈ 0.80** | **≈ 0.85** |

> **Actual total (owner-provided usage export, 2026-12-19):** **$11.1299** — peak model Qwen4 Max. This official figure supersedes the planning estimate above; see `docs/reference/deepdrift_exports/Cost_Analysis_2026-12-19_Analysis_and_Plan.md`.

### 7.4 Scenario range

| Scenario | Total | Comment |
|---|---:|---|
| Low (≈ 90 % cache hit, fewer reads) | ≈ $0.55 | realistic floor with prompt caching |
| **Base** (table above) | **≈ $0.85** | recommended planning figure for 19.12.2026 |
| High (no cache / full transcript re-reads) | ≈ $8.50 | 5.0 M × $1.425 (PLAN) + 8.6 M × $0.036 (ACT) + outputs |
| Reference: PLAN on the Rev-52 default `qwen/qwen3.6-plus` instead of Qwen4 Max | ≈ $0.30 | optional saving ≈ $0.50 per cycle of this size |

**FinOps conclusion:** the analysis/plan of 2026-12-19 costs well under $1 (base ≈ $0.85 incl. fee) — two orders of magnitude below the Period-1 overspend ($73.91). Guardrails that keep it there: prompt caching on, Qwen4 Max only because the owner explicitly assigned it (Rev-52 default plan model is Qwen 3.6 Plus), context economy C-3, and the false-clean gate fix so audits are not repeated (C-7).

