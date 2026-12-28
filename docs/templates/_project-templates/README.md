# Enterprise AI Project Template — v1.1.0

> A **universal, cost-optimized, AI-driven software engineering blueprint** for new
> projects — from a Tier 1 weekend MVP to a Tier 4 distributed enterprise system.
> Built from the hard-won lessons of `AI_CINEHAUS_Cinemasystem` (Rev. 11→45), generalized so no
> project relearns them. **License: MIT · Language: English only.**

This is a **GitHub template repository**, not a runnable app. It is the operating
system a human + AI team boots **before** the first line of product code: rules,
roles, tiers, workflows, cost controls and reusable architecture modules.

## 1. What problem this solves

AI assistants are fast but drift: they read too much, burn tokens, invent paths,
and — worst — **break working features while adding new ones**. This template
turns those failure modes into enforceable contracts.

| Failure mode | Guardrail |
|---|---|
| New module silently breaks an existing feature | `AGENTS.md` + `workflows/05-vertical-slice-protocol.md` |
| Frontend code grows business logic / backend emits HTML | `AGENTS.md` §2b + `blueprints/frontend|backend/api` |
| Token budget blown on over-reading | Context budgets + `finops/llm-token-optimization.md` |
| 78 % of spend lands on 8 % of tokens (escalation sprawl) | `finops/FINOPS_MODEL_OPTIMIZATION_REPORT.md` + `model-routing-table.md` |
| Wrong experts activated (or all of them) | `roles/_routing_matrix.md` |
| Over-engineering a simple app | `tiers/` matrix + questionnaire |
| Core breaks when LDAP/mail/AI is down | `blueprints/architecture/decoupling-core-integrations.md` |
| Secrets leaked into git | `blueprints/security/secrets-and-crypto.md` |
| No verification before "done" | `workflows/03-testing-verification.md` |

## 2. Installation

**Option A — GitHub template (recommended).**
1. On GitHub: **"Use this template" → "Create a new repository"**, then `git clone`.
2. Pick your tier: `tiers/tier_selection_questionnaire.md` → `tiers/scaling_matrix.md`.
3. Copy `AGENTS.md` to your project root; fill only the `«…»` project slots.
4. Copy the `blueprints/`, `skills/`, `roles/` your tier activates (`scaling_matrix.md`).
5. Copy `finops/cost-tracking-template.md` to `docs/reference/finops/ledger.md` and fill the budget header.
6. Run the Phase 0 checklist in your tier file (`tiers/tier1…tier4`).

**Option B — Sibling reference library.**
```bash
git clone <this-repo-url> ../KI_PROJECT_TEMPLATES
# load files on demand via TEMPLATE_INDEX.md — never the whole tree
```

**Option C — Absorb into an existing project.** Start with `AGENTS.md` +
`workflows/05-vertical-slice-protocol.md` (they alone cut regressions), then `finops/`.

## 3. Folder structure

| Path | Purpose |
|---|---|
| `AGENTS.md` | Universal AI-agent contract (anti-regression, vertical-slice, context hygiene, Plan-before-Act, FE/BE boundary) |
| `EXPERT_ROLES.md` | Roster of 21 expert personas + dynamic routing |
| `TEMPLATE_INDEX.md` | One-screen task → file map (keep open) |
| `roles/` | One file per expert + `_routing_matrix.md` (task→persona, tier→persona, conflict order) |
| `tiers/` | Tier 1–4 files, selection questionnaire, scaling matrix |
| `workflows/` | 01 discovery · 02 architecture-incremental · 03 testing-verification · 04 debugging-postmortem · 05 vertical-slice-protocol |
| `finops/` | `llm-token-optimization.md` · `model-routing-table.md` · `infrastructure-cost-control.md` · `cost-tracking-template.md` · `FINOPS_MODEL_OPTIMIZATION_REPORT.md` · `openrouter_*.md` · `reference/` |
| `blueprints/` | architecture/ (rbac-auth, database-migrations, contract-first, decoupling) · **api/** (api-contract) · **frontend/** · **backend/** · testing/ (pyramid, layout-regression, integration-environments) · security/ (headers, secrets-and-crypto) · cicd/ · language-stacks/ · reference/php-templates (19 copy-ready files incl. `core/` skeleton) |
| `skills/` | `SKILL.md` operator skills: spec-writing, report-audit, refactor, testing, debugging, finops |
| `requirement-lifecycle/` | Requirement lifecycle templates (`template_requirement.md`, `template_project_readme.md`, `template_analysis.md`, `template_completion_report.md`) — two-folder workflow (`00_future_project` → `project/requirements/requirement_<name>/`), **PLAN MODE → ACT MODE**, No-Git-actions rule (canonical: `docs/templates/`) |
| `LICENSE` | MIT |

## 4. How to use the roles

1. **Route, don't activate all:** `roles/_routing_matrix.md` §1 maps task type → primary
   persona (+ supporting personas to load only when the task touches their area).
2. **Tier default set:** `roles/_routing_matrix.md` §2 shows which personas are active per
   tier (T1: 3–4 · T2: 6–8 · T3: 10–13 · T4: all 21).
3. **Every persona file** defines responsibilities, mental model, decision framework,
   quality gates and activation triggers — read its file, don't guess.
4. **Conflicts:** Architect (quality gate) → Audit (compliance) → Engineer (feasibility)
   → PM (scope/time); PM overrides only via a recorded ADR.

## 5. FinOps guidelines (cost is a first-class NFR)

- **85 / 12 / 3 distribution:** ~85 % of work on cheap/fast models, ≤12 % on medium/reasoning,
  ≤3 % on frontier — and only with a written Yes/No justification per task
  (`finops/model-routing-table.md`, `FINOPS_MODEL_OPTIMIZATION_REPORT.md` §5 decision matrix).
- **No automatic escalation:** stop and ask before switching upward.
- **Prompt caching on + prefix-stable prompts; line-range reads; grep first; fresh thread per task.**
- **Budget ledger:** copy `finops/cost-tracking-template.md` → `docs/reference/finops/ledger.md`;
  cap + alert thresholds 50/80/100 % + per-phase checkpoints; record actuals after every phase.
- **Empirical warning (AI_CINEHAUS_Cinemasystem, Dec 2026):** $73.91 actual vs $16.88 counterfactual when
  the cheap tier had done the escalation-tier tokens → up to **77 % savings** by strict routing
  (`FINOPS_MODEL_OPTIMIZATION_REPORT.md` §4).
- **Infra:** explicit CPU/RAM limits on every container + worst-case sum check
  (`infrastructure-cost-control.md`).

## 6. Reading order (new team / new agent)

1. `AGENTS.md` — rules of engagement.
2. `tiers/tier_selection_questionnaire.md` — pick your tier.
3. `tiers/scaling_matrix.md` — which artifacts your tier activates.
4. `workflows/01-discovery-specification.md` — idea → spec.
5. `workflows/05-vertical-slice-protocol.md` — the loop for *every* feature.
6. Your tier's active artifacts only.

Do **not** read the whole repo. Load only what the current task and tier require —
that is the point of the routing design (`TEMPLATE_INDEX.md` §2 context budgets).

## 7. Tiers at a glance

| Tier | Scope | Gate |
|---|---|---|
| **1 — Simple / MVP** | 1 app, 1 DB, few screens | lint + smoke |
| **2 — Standard full-stack** | API, auth, migrations, CI | unit + API contract |
| **3 — Multi-service** | services, workers, cache, SLAs | + containerized integration + layout regression |
| **4 — Enterprise / distributed** | microservices, orchestration, observability, zero-downtime | + staging parity + canary + rollback |

Details: `tiers/tier1-simple-mvp.md` … `tiers/tier4-enterprise-distributed.md`.

## 8. Principles carried over from AI_CINEHAUS_Cinemasystem

1. **Core first, integrations optional** — app + DB always run alone; the rest behind a flag, default OFF.
2. **Vertical slices only** — analyze → spec → plan → implement → unit → integration → layout-verify, then next slice.
3. **Server-side truth** — prices, permissions, state recomputed server-side.
4. **One language** — English identifiers/comments/commits from line one.
5. **No framework dogma** — but never forbid dev-only tooling (tests, static analysis).
6. **Secrets only from env or an encrypted store** — proven by an automated scan.
7. **Cost is a first-class NFR** — model routing + budget ledgers are part of design.
8. **FE ↔ BE boundary** — contract-first API; frontend never holds business logic, backend never emits presentation.

## 9. Provenance, versions & license

- **v1.1.0** (16.12.2026): + `blueprints/api`, `blueprints/frontend`, `blueprints/backend`
  (FE↔BE separation), FE/BE boundary in `AGENTS.md` §2b + engineer role, FinOps optimization
  report + OpenRouter analyses, `TEMPLATE_INDEX.md` updates.
- **v1.0.0** (Dec 2026): initial suite derived from `AI_CINEHAUS_Cinemasystem` Rev. 39–44
  (`docs/`, `AGENT.md`, after-action reports).
- **License:** MIT (see `LICENSE`). Reuse freely; keep the copyright notice.
