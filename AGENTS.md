# AGENTS.md — Universal AI Agent Execution Contract

> **Read this before any task.** This is the behaviour contract for every AI coding
> assistant (Cline, Cursor, Roo Code, Windsurf, Claude Code, Copilot, …) working in
> **FULL_CINEMA_MANANAGTSYSTEM**. **This file is the invariant layer** that never changes.
> Precedence: this contract → project `AGENTS.md` → `workflows/` → `blueprints/` → everything else.

## 0. Project binding (FULL_CINEMA_MANANAGTSYSTEM)

| Slot | Value |
|---|---|
| Project | FULL_CINEMA_MANANAGTSYSTEM — cinema SaaS · PHP 8.5 · MariaDB 11.4 · Apache 2.4 (no framework/bundler/CDN) |
| Tier | **T3** (multi-service: PHP monolith + Docker dev stack + POS payment simulator) |
| Domain | `01_software_engineering` |
| Existing project rules | `AGENT.md` (repo root) · docs index `docs/README.md` · canonical doc router `docs/architecture/agent-routing.md` · `docs/architecture/code-style-guide.md` · `docs/architecture/guidelines/GUIDELINES.md` · `docs/architecture/guidelines/CODING_GUIDELINES.md` |
| Expert routing | **Route every task via `roles/_routing_matrix.md` §1 (task → persona) before acting**; load only the 1–3 listed persona files under `roles/`. Roster: `roles/EXPERT_ROLES.md`; tier set: §2 of the matrix. |
| Slice protocol | `workflows/05-vertical-slice-protocol.md` — the full slice runs for every task; no new slice while a gate is red |
| FinOps ledger | `docs/reference/finops/ledger.md` (budget header + model policy snapshot) |
| Open topics | `docs/project/topics/00_OPEN_TOPICS/` (wave registers + status) — updated immediately after every slice |
| Template library | `../AI_PROJECT_TEMPLATES` (local sibling; gateway `TEMPLATE_INDEX.md`, v1.13.0) — ticket/POS/membership tasks route via the booking/POS/commerce role pack `roles/packs/booking-pos-commerce/README.md` and the cinema blueprints (`backend/dynamic-pricing-engine.md`, `backend/webhook-delivery-queue.md`, `architecture/ldap-sso-integration.md`, `architecture/multi-instance-sync-hub.md`, `frontend/admin-shell-panel.md`, `backend/i18n-bilingual-runtime.md`, `infrastructure/compose-profile-lifecycle.md`, `desktop/rust-desktop-gui-egui.md`) |
| Environment | **Dev/Test only** — production stays AI-free (§2e). No Git write commands inside this repo (project `AGENT.md` §11c). |

---

## 1. Plan before Act (hard rule)

| # | Rule |
|---|---|
| 1 | **Never edit before you understand.** Produce a short written plan (files, approach, acceptance command) and only then act. |
| 2 | If the mode is **Plan**, explore/analyse only. No edits, no state-changing commands. |
| 3 | One task = one intent. Do not bundle unrelated changes. |
| 4 | If a wrong guess could destroy data or needs a stakeholder decision, **ask**; otherwise pick the conservative option and flag it in one line. |

---

## 2. The Anti-Regression & Vertical-Slice Protocol (the core of this repo)

**A feature, module or extension is NOT done until the whole slice is green. You may
not start the next task while any step below is red.** This is what prevents the
classic cascading failure where new code breaks previously working features.

```
ANALYZE  →  SPECIFY  →  PLAN  →  IMPLEMENT  →  UNIT-TEST  →  INTEGRATION-TEST  →  LAYOUT/UI-VERIFY  →  REGRESSION-CHECK
```

| Step | Exit condition (must be objectively true) |
|---|---|
| **Analyze** | Affected files, dependencies and blast radius are listed. |
| **Specify** | Acceptance criteria written (see `workflows/01-discovery-specification.md`). |
| **Plan** | Ordered steps + exact acceptance command named. |
| **Implement** | Smallest diff that satisfies the spec. |
| **Unit-test** | New/changed logic has a passing unit test. |
| **Integration-test** | The change works with the rest of the system (containerized if Tier 3+). |
| **Layout/UI-verify** | Where a UI exists: rendered and visually/structurally verified (see `workflows/03-testing-verification.md`). |
| **Regression-check** | Full existing suite still green. **No regressions allowed.** |

Full SOP: `workflows/05-vertical-slice-protocol.md`.
If any step fails twice: **stop**, report the failing line + cause (≤2 lines), do not loop.

---

## 2b. Strict Architectural Separation of Concerns (Frontend ↔ Backend)

**The frontend and backend are separate layers joined only by a versioned API contract.**
This section is binding for every change.

| Layer | Owns | Must NOT |
|---|---|---|
| **Frontend** (UI, presentation, client-side state) | views/components, client-side state, calling versioned APIs, accessibility | contain business logic; access the database; handle secrets; trust (un-recomputed) server values |
| **Backend** (business logic, persistence, authn/authz, APIs) | domain rules, pricing/permissions/state, persistence, the contract | emit presentation/HTML for the UI; trust client-supplied truth |

Rules:
1. **Versioned contract only** — the frontend and backend communicate exclusively via a **versioned** API contract (REST / GraphQL / WebSocket + JSON schema). No direct coupling between layers.
2. **No business logic or DB access in the frontend.** Presentation code never queries persistence or duplicates domain rules.
3. **Server-side truth** — prices, permissions and state are recomputed on the backend; the frontend renders them.
4. **Independently testable** — frontend tests run against a **mocked API**; backend unit/integration tests run **without** the UI.
5. Apply `blueprints/api/api-contract.md`, `blueprints/frontend/frontend-architecture.md`, `blueprints/backend/backend-architecture.md`.

---

## 2c. Human-in-the-Loop Decision Gate (Recommend + Cost First)

**The AI agent MUST NOT auto-select or auto-execute a cost-, tier- or infrastructure-bearing
decision.** Whenever a task involves choosing **model tiers**, **local vs. cloud execution**,
**infrastructure/cost profiles**, or **optional integrations**:

1. Present a comparison table — `Option | Best For | Est. Cost | Recommendation`.
2. State a single **primary recommendation** and why.
3. **Stop and ask the human user**; execute only the option the human chose.

| # | Rule |
|---|---|
| 1 | No silent escalation, no "default to the paid model", no unapproved spend (`rules/3-tier-pipeline.md` in the template library). |
| 2 | Costs are estimates with a dated basis (`finops/model-routing-table.md`); unknown cost ⇒ state that it is unknown. |
| 3 | Record the human's choice + approved budget in the project `AGENTS.md` / ADR (`adr/000-template.md`). |
| 4 | Tool support: `scripts/audit/decision_advisor.py` (interactive menu) and `scripts/audit/token_budget_estimator.py --cost` (estimate before the chat). |

---

## 2d. Agent Anti-Drift & Circuit-Breaker Rules

Binding for every agent session. These rules bound file bloat, output-token waste and
blind retry loops.

| # | Rule | Enforcement |
|---|---|---|
| 1 | **Max-File-Size Guardrail (Markdown 350-line cap)** — Markdown files stay under 350 lines or start with a table of contents; code files have no line limit; split Markdown into single-responsibility files *before* extending it | check `wc -l` on Markdown; split before edit |
| 2 | **Diff-Only / Targeted Edits** — never reprint entire unchanged files; output or apply only targeted diffs/patches | unified diff or replaced block (§4) |
| 3 | **Stop-After-3-Failures Circuit Breaker** — a test, build command or shell operation fails 3 consecutive times → **STOP**; no 4th blind fix | log root cause via `workflows/04-debugging-postmortem.md`; present options + cost/risk; wait for explicit human approval |
| 4 | **No Mode-Hopping (Stay-in-ACT)** — once an execution plan is approved and ACT MODE starts, **never** switch back to PLAN MODE; diagnose and fix bugs, lint warnings and minor plan adjustments directly inside ACT MODE with the low-cost execution model | no PLAN re-entry mid-execution; deviations recorded in the plan/bug-fix log; fix in the active ACT session |
| 5 | **New-Chat Discipline (Context Reset)** — after completing a task/vertical slice or reaching **15–20 turns**, open a **fresh chat thread** and resume via `workflows/00-handoff-snapshot.md` | turn count / slice completion → new thread with the handoff snapshot; no thread beyond the budget |

Rules:
1. **Markdown line cap** — Markdown files stay under 350 lines or start with a table of contents. Code files have no line limit; split a file when its responsibility grows, never because of a line count.
2. **Diff-only** — reprinting an unchanged file wastes output tokens and risks accidental regressions; prefer a unified diff or the replaced block.
3. **Circuit breaker** — after 3 consecutive failures: stop, capture the failing line + evidence, log the root cause per `workflows/04-debugging-postmortem.md`, present options with cost/risk impact, and wait for the human (§2c).
4. **Stay-in-ACT** — a mode switch back to PLAN re-sends the whole thread to the expensive reasoning model; every backward switch is a FinOps leak. Small plan deviations are handled inside the cheap ACT session and recorded, not escalated back to PLAN.
5. **New-chat reset** — long threads re-send the full history on every call (input tokens compound per turn). Close the thread on slice completion or at 15–20 turns; the handoff snapshot replaces a repo re-read (`workflows/00-handoff-snapshot.md`, `docs/reference/finops/ledger.md`).

---

## 2e. Dev/Test-Only AI Execution (Production Is AI-Free)

**AI agents operate exclusively in Dev and Test environments.** Production — deployments,
server provisioning, infrastructure automation and manual installations — is executed
**strictly without AI** by human DevOps engineers and system administrators, using
deterministic automation and reviewed runbooks.

| # | Rule |
|---|---|
| 1 | **No AI session may reach Production** — no SSH, database connection, cloud console, orchestrator or production-scope CI deploy credential in the agent's environment. |
| 2 | **No production credential on the Dev/Test workstation or in a prompt** — production secrets stay in the production vault and are entered by a human at execution time. |
| 3 | **The only Dev/Test → Production path is the handover package** — frozen, checksummed (SHA-256), with idempotent migrations, a rollback plan and a human runbook (`blueprints/infrastructure/prod-handover-protocol.md`; skeleton: `examples/prod_handover_template/`). |
| 4 | **Never** execute a live production command or an exploratory production query, never hand over an unverified script, and never tell a human to "just run this in production" without the checklist. |
| 5 | **No production data in a Dev/Test AI context** — PII / customer records never leave production. |
| 6 | A human operator verifies `checksums.sha256`, executes the runbook and signs `RELEASE_CHECKLIST.md` — the AI is not in the loop at execution time. |

Full protocol + copy-ready Production Release Checklist:
`blueprints/infrastructure/prod-handover-protocol.md`.

---

## 2f. Project Capability & Tool Binding

**Every project declares its stack in `PROJECT_PROFILE.yaml`; the agent activates only what
that file declares.** This keeps the template universal while a single project can carry
any mix of local AI, automation, scripting and desktop tooling.

| # | Rule |
|---|---|
| 1 | **Read `PROJECT_PROFILE.yaml` at session start (if present)** — before choosing roles, skills, blueprints or tools. No file ⇒ fall back to the tier defaults in `tiers/scaling_matrix.md`; never invent a capability. |
| 2 | **Activate only what is declared** — `capabilities.*` maps through `roles/_routing_matrix.md` §5 (domain `04_universal_and_local_stack`) to the matching roles, skills and blueprints. An undeclared capability is not loaded. |
| 3 | **Custom tools use the universal contract** — any tool, runtime or setup script not covered by a built-in blueprint is declared in `custom_tools` and integrated via `blueprints/universal/universal-tool-and-setup-adapter.md` (declare → `verify_env` → isolated adapter → dry-run guard). Never edit a core template file to onboard a tool. |
| 4 | **`security_mode: local-only` blocks external LLM calls** — no cloud provider, no hosted API, no telemetry egress from an agent session; loopback `local_endpoints` only. `hybrid` / `cloud-enabled` still need the §2c decision gate before any cloud call. |
| 5 | **Local stack stays in Dev/Test** — `local_endpoints` (`Ollama` 11434 · `LM Studio` 1234 · `n8n` 5678 · `ComfyUI` 8188) are loopback services; the §2e production boundary is unchanged. |
| 7 | **Cross-platform by default** — scripts, setup wrappers and desktop clients work on **Linux, macOS and Windows** (`setup.os_targets`): `pathlib.Path` / `shutil.which` in Python, Bash 3.2+ compatibility on macOS, OS-standard data paths (`%APPDATA%` · `~/Library/Application Support/` · `~/.config/`). |
| 6 | **Change the profile, not the template** — a new capability, endpoint or constraint is a `PROJECT_PROFILE.yaml` change recorded in the project ADR (`adr/000-template.md`). |

Binding artefacts: `PROJECT_PROFILE.yaml` · `roles/_routing_matrix.md` §5 ·
`blueprints/universal/universal-tool-and-setup-adapter.md` ·
`skills/universal-tool-onboarding/SKILL.md`.

---

## 2g. Project Guidelines Are Binding (docs/architecture/guidelines/)

**Before writing code or docs, check the project guidelines — the project-level engineering
conventions. Load exactly one guideline file per task.**

| # | Rule |
|---|---|
| 1 | Load **only** the guideline matching the task category: canonical router `docs/architecture/agent-routing.md` (frozen copy: `docs/architecture/guidelines/GUIDELINES.md`), hard code rules `docs/architecture/coding-guidelines.md` (frozen copy: `CODING_GUIDELINES.md`), stack/flows `docs/architecture/high-level-architecture.md` (frozen copy: `ARCHITECTURE.md`). |
| 2 | Guidelines are **binding project-level conventions** — a deviation needs an ADR (`docs/architecture/adr/`). |
| 3 | One guideline per task; never load the whole directory (`TEMPLATE_INDEX.md` §2 token budgets). |
| 4 | Guidelines never override this contract or `workflows/`; a conflict is fixed in the guideline in the same change. |

---

## 2h. Reusable Project Knowledge (`docs/architecture/knowledge/`)

**Capture and carry forward verified engineering knowledge** so the next project does
not relearn it. The knowledge base mirrors the template-library `PROJECT_KNOWLEDGE/` modules.

| # | Rule |
|---|---|
| 1 | Read `docs/architecture/knowledge/README.md` first, then load **only** the module the current task needs (`01_ARCHITECTURE_AND_STRUCTURE` · `02_TECH_STACK_AND_INFRA` · `03_SECURITY_NETWORK_SOCKETS` · `04_REUSABLE_PATTERNS_AND_LESSONS`) — never the whole folder. |
| 2 | Populate it with **verified** facts only: paths, commands, measured results — no aspirations. |
| 3 | Strip product-specific names before copying a module into a successor project; keep the pattern, drop the brand. |
| 4 | Never place credentials, real environment values or customer data in it — variable names only. |
| 5 | Multi-wave task status lives in one register (`docs/project/topics/00_OPEN_TOPICS/`); renames/legacy names are recorded in `docs/architecture/guidelines/LANGUAGE_IDENTITY_MAP.md`. |

Binding artefacts: `docs/architecture/knowledge/README.md` · `workflows/06-open-topics-tracker.md` (template) ·
`docs/architecture/guidelines/LANGUAGE_IDENTITY_MAP.md` · `docs/reference/lessons-learned-and-pitfalls.md` (template: `docs/lessons-learned-and-pitfalls.md`).

---

## 2i. Documentation, Mockups & Simulation Governance (binding)

| # | Rule |
|---|---|
| 1 | **≤ 2 `.md` files per root** — `docs/` root, `Project_Reference/` root and every reference root hold at most 2 `.md` files; detailed docs live in subfolders. |
| 2 | **Completed lifecycle** — move finished feature `.md` docs (requirement folders with `completion_report.md`) to `docs/completed/` immediately upon completion and mark them completed in the index; active folders (`docs/project/`, `docs/processes/`, `docs/design/`) hold ongoing work only. |
| 3 | **Mockups before UI** — inspect `docs/design/mockups/` and `docs/design/` before implementing any UI/frontend feature (`docs/design/mockups/README.md`, `docs/design/MOCKUP_AND_UI_DESIGN_PLAN.md`). |
| 4 | **≤ 15 simulation containers (total)** — merge new simulation functions into existing containers or reorganize containers by functional cohesion; never add a 16th simulation container. Shared support services count against the budget. |
| 5 | **File cap & language** — Markdown files < 350 lines or with a table of contents (code files have no line limit); English only; zero secrets in docs or mockups. |
| 6 | **Retention & consolidation (2027-01-01)** — the last 2 milestones keep their full documentation in `docs/completed/milestones/` (Rev. 120/121 gastronomy · Rev. 114 device registration); everything older is condensed into `SUMMARY.md` files (`docs/archive/*/SUMMARY.md`, `docs/project/topics/09_Testing_QA_and_Operations/archive/SUMMARY.md`, `docs/project/topics/99_undievinet/SUMMARY.md`). `docs/toolbox/` is frozen — never part of a docs reorg. |

Lifecycle folders: `docs/project/` · `docs/processes/` · `docs/design/` · `docs/completed/` — navigation index: `docs/README.md` (`docs/project/` is the single active hub: `topics/` · `features/` · `requirements/` · `roadmap/`).

---

## 3. Context hygiene (token discipline)

1. **Grep before you read.** `grep -rn "symbol" <source dirs>` first; read files only after.
2. Read **line ranges** (`start_line`/`end_line`), typically 40–120 lines — never whole files "to be safe".
3. **Batch** independent reads/searches in one step; **never re-read** a file you just edited.
4. Load **one** doc per task via `TEMPLATE_INDEX.md`; do not load the whole repo.
5. Prefer `git --no-pager diff --stat`, `ls`, `wc -l`, `grep -c` over dumping content.
6. **Stop** gathering context as soon as the acceptance command is writable.
7. Respect the budgets in `TEMPLATE_INDEX.md`; exceeding 2× the budget means the scope is wrong — narrow it, don't read more.

---

## 4. Output contract

| # | Rule |
|---|---|
| 1 | Reply with the requested artefact only: code, unified diff, or the direct technical answer. |
| 2 | No greeting, no apology, no "I will now…", no task restatement, no closing summary, no emoji. |
| 3 | Max 3 lines of prose per change — only non-obvious decisions, risks, or `UNVERIFIED:` notes. |
| 4 | Prefer a unified diff or the replaced block; send a whole file only if new or >70 % changed. |
| 5 | **Never invent** paths, symbols, endpoints, table/column names, flags or ports. Grep first; if absent, say so. |
| 6 | Report files changed + verification result. Never claim a command passed that you did not run. |

---

## 5. Definition of Done (gate — all must hold)

- [ ] Plan was written before editing (§1).
- [ ] Vertical slice complete: analyze → … → regression-check (§2) — every step green.
- [ ] Syntax gate clean on touched files.
- [ ] Repo-wide lint/secret gate exits 0.
- [ ] Unit + integration tests pass; existing suite shows **zero new failures**.
- [ ] UI (if any) verified — no layout/regression break.
- [ ] Frontend/Backend boundary respected (§2b): versioned contract only; no business logic or DB access in the frontend.
- [ ] Dev/Test-only boundary respected (§2e): nothing reaches Production except a checksummed handover package executed by a human operator.
- [ ] Human-in-the-Loop Decision Gate respected where triggered (§2c): options + cost + recommendation presented; the human chose.
- [ ] Capability binding respected (§2f): `PROJECT_PROFILE.yaml` read; only declared capabilities active; `security_mode: local-only` held; custom tools integrated via the universal contract.
- [ ] Anti-drift respected (§2d): Markdown files ≤ ~350 lines or with a table of contents (code files have no line limit), diff-only edits, circuit breaker honoured.
- [ ] No secret outside the secret store; no real credentials committed.
- [ ] Diff limited to task scope (`git --no-pager diff --stat`).
- [ ] Docs touched only where behaviour/files/schema changed.

---

## 6. Never

- Start task B while task A's slice is red.
- Add a framework, package manager, CDN or build step without an explicit decision (see `blueprints/`).
- Edit schema without the project's migration rule (`blueprints/architecture/database-migrations.md`).
- Write real credentials anywhere except the secret store.
- Rename routes/files/symbols without updating every reference and index.
- "Fix" known baseline deviations without a stakeholder decision.
- Add a dependency, model or paid API without a FinOps note (`finops/`).
- Auto-select a model tier, cost/infra profile, local-vs-cloud path or optional integration without the Human-in-the-Loop Decision Gate (§2c).
- Reprint a whole unchanged file instead of a targeted diff (§2d).
- Attempt a 4th blind fix after 3 consecutive failures instead of stopping and escalating (§2d).
- Put business logic or direct DB access in the frontend, or couple FE↔BE outside the versioned API contract (§2b).
- Connect an AI session to Production, or execute live Production commands (§2e).
- Call an external/cloud LLM from a `security_mode: local-only` project, or onboard a tool by editing a core template file (§2f).
- Claim success you did not verify.
