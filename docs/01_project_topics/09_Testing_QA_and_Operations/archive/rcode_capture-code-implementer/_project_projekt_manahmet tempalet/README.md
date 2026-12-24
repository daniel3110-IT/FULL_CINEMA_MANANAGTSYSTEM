# Enterprise AI Project Template — POINTER (moved/superseded)

> **Status (16.12.2026, Phase 04):** this folder is the older **v1.0.0** copy of the
> template suite. The **canonical, newer v1.1.0 suite** lives at
> [`docs/_project-templates/`](../../../../02_Architecture_and_SystemDesign/slice_blueprints/README.md) and is exported
> standalone to `KI_PROJECT_TEMPLATES/` (outside the repo).
>
> This copy is kept **only** for the project-role registry used by the planning
> process: `roles/` (21 personas + `_routing_matrix.md`) — referenced by
> `finel_prozese_plaung/` phase files. Nothing in `roles/` is deleted; other files
> here are frozen at v1.0.0 and must not be edited.
>
> Superseding difference (v1.1.0): `blueprints/api|frontend|backend`,
> FE↔BE boundary rules, FinOps optimization report.

---

*Original v1.0.0 description follows (frozen, superseded):*

# Enterprise AI Project Template

> A **universal, cost-optimized, AI-driven software engineering blueprint** for new
> projects — from a Tier 1 weekend MVP to a Tier 4 distributed enterprise system.
> Built from the hard-won lessons of `KI_CINEHAUS` (Rev. 11→44), generalized so no
> project relearns them. **Language: English only.** Version 1.0.0.

This is a **GitHub template repository**, not a runnable app. It is the operating
system a human + AI team boots **before** the first line of product code: rules,
roles, tiers, workflows, cost controls and reusable architecture modules.

---

## 1. What problem this solves

AI assistants are fast but drift: they read too much, burn tokens, invent paths,
and — worst — **break working features while adding new ones**. This template
turns those failure modes into enforceable contracts.

| Failure mode | Guardrail |
|---|---|
| New module silently breaks an existing feature | `AGENTS.md` + `workflows/05-vertical-slice-protocol.md` |
| Token budget blown on over-reading | Context budgets + `finops/llm-token-optimization.md` |
| Wrong experts activated (or all of them) | `roles/_routing_matrix.md` |
| Over-engineering a simple app | `tiers/` matrix + questionnaire |
| Core breaks when LDAP/mail/AI is down | `blueprints/architecture/decoupling-core-integrations.md` |
| Secrets leaked into git | `blueprints/security/secrets-and-crypto.md` |
| No verification before "done" | `workflows/03-testing-verification.md` |

---

## 2. How to use this repository

**Option A — Start a new project (recommended).**
1. On GitHub: **“Use this template” → “Create a new repository”**, then clone.
2. Pick your tier via `tiers/tier_selection_questionnaire.md`.
3. Copy `AGENTS.md` to the project root; fill only the `«…»` project slots.
4. Copy the blueprints/skills/roles your tier activates (`tiers/scaling_matrix.md`).
5. Run the Phase 0 checklist in your tier file.

**Option B — Reference library.** Keep it as a submodule/sibling; `TEMPLATE_INDEX.md`
is the one-screen *task → file* map.

**Option C — Absorb into an existing project.** Start with `AGENTS.md` and
`workflows/05-vertical-slice-protocol.md` — they alone cut regressions. Add
`finops/` next if token cost matters.

---

## 3. Directory map

| Path | Purpose |
|---|---|
| `AGENTS.md` | Universal AI-agent contract (anti-regression, vertical-slice, context hygiene, Plan-before-Act) |
| `EXPERT_ROLES.md` | Roster of 21 expert personas + dynamic routing |
| `TEMPLATE_INDEX.md` | One-screen task → file map |
| `roles/` | One file per expert (responsibilities, mental model, decision framework, quality gates, activation triggers) |
| `tiers/` | Tiers 1–4, selection questionnaire, scaling matrix |
| `workflows/` | Lifecycle SOPs: discovery, architecture, testing, debugging, vertical-slice |
| `finops/` | Token optimization, model routing, infra cost control, cost ledger |
| `blueprints/` | Reusable architecture modules (contract-first, decoupling, migrations, RBAC, security, testing, CI/CD, stacks) |
| `skills/` | Self-contained operator skills (spec, audit, refactor, testing, debugging, finops) |

---

## 4. Reading order (new team / new agent)

1. `AGENTS.md` — rules of engagement.
2. `tiers/tier_selection_questionnaire.md` — pick your tier.
3. `tiers/scaling_matrix.md` — which artifacts your tier activates.
4. `workflows/01-discovery-specification.md` — idea → spec.
5. `workflows/05-vertical-slice-protocol.md` — the loop for *every* feature.
6. Your tier's active artifacts only.

Do **not** read the whole repo. Load only what the current task and tier require —
that is the point of the routing design.

---

## 5. Tiers at a glance

| Tier | Scope | Gate |
|---|---|---|
| **1 — Simple / MVP** | 1 app, 1 DB, few screens | lint + smoke |
| **2 — Standard full-stack** | API, auth, migrations, CI | unit + API contract |
| **3 — Multi-service** | services, workers, cache, SLAs | + containerized integration + layout regression |
| **4 — Enterprise / distributed** | microservices, orchestration, observability, zero-downtime | + staging parity + canary + rollback |

Details: `tiers/tier1-simple-mvp.md` … `tiers/tier4-enterprise-distributed.md`.

---

## 6. Principles carried over from KI_CINEHAUS

1. **Core first, integrations optional** — app + DB always run alone; the rest behind a flag, default OFF.
2. **Vertical slices only** — analyze → spec → plan → implement → unit → integration → layout-verify, then next slice.
3. **Server-side truth** — prices, permissions, state recomputed server-side.
4. **One language** — English identifiers/comments/commits from line one.
5. **No framework dogma** — but never forbid dev-only tooling (tests, static analysis).
6. **Secrets only from env or an encrypted store** — proven by an automated scan.
7. **Cost is a first-class NFR** — model routing + budget ledgers are part of design.

---

## 7. Provenance & license

Derived from `KI_CINEHAUS` (`docs/`, `AGENT.md`, Rev. 39/41/42/44 after-action
reports) and the OpenRouter analyses under `finops/reference/`. Released for
reuse as a project template — see `LICENSE`.
