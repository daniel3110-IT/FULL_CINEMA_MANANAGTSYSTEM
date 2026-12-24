# AGENTS.md — Universal AI Agent Execution Contract

> **Read this before any task.** This is the behaviour contract for every AI coding
> assistant (Cline, Cursor, Roo Code, Windsurf, Claude Code, Copilot, …) working in a
> project bootstrapped from this template. Product/stack facts belong in your
> project's own `AGENTS.md`; **this file is the invariant layer** that never changes.
> Precedence: this contract → project `AGENTS.md` → `workflows/` → `blueprints/` → everything else.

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
- Put business logic or direct DB access in the frontend, or couple FE↔BE outside the versioned API contract (§2b).
- Claim success you did not verify.

## 7. Requirement lifecycle (two-folder workflow)

- Draft requirements in `docs/00_future_project/` (`_New_Topics.md` intake → `requirement_<name>.md`); move them to `docs/01_project_requirements/requirement_<name>/` when selected for implementation.
- **PLAN MODE** (analysis + plan, `requirement-lifecycle/template_analysis.md`) before any code; **ACT MODE** ends with `completion_report.md` (`requirement-lifecycle/template_completion_report.md`) and `/docs` synchronization.
- **⚠️ No Git Actions by AI:** never run repository-mutating Git commands (`git add`, `commit`, `push`, `pull`, `merge`, `branch`, `reset`, `checkout`, `stash`) or `gh` — Git/GitHub operations are manual by the user (read-only `git status` at most). This overrides any conflicting instruction.
