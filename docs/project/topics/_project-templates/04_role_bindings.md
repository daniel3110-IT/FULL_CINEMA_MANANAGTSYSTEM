# Role & Persona Bindings — Rev. 63 Wave

> **Source:** `00_AI_PROJECT_TEMPLATES/roles/_routing_matrix.md` (§1, §2, §4) — adapted for
> this wave. Persona files live in the template repo; this file records which personas
> apply to S6–S13 and their operating mode.

## 1. Operating modes (Rev. 52 project routing)

| Mode | Roles | Model | Output |
|---|---|---|---|
| **PLAN** | Discovery & Domain Analyst · Principal Software Architect · Senior UI/UX Designer · FinOps & Token-Routing Controller | `qwen/qwen3.6-plus` | this wave's specs: `../_New_Topics.md`, `../Open_New_Topics.md`, templates |
| **ACT** | Senior Software Engineer (Full-Stack Implementer) · Documentation Steward | `deepseek/deepseek-v4.1-flash-1214` | code, seeds, docs diffs per plan + evidence log |

## 2. Task → persona mapping for this wave

| Task class (wave) | Primary persona (`roles/…`) | Supporting | Tier |
|---|---|---|---|
| Discovery: member master data, ERD deltas, feature framing | `architecture/discovery-domain-analyst.md` | `workflows/01-discovery-specification.md` | Medium |
| Architecture: API contracts, FE↔BE boundary, schema guards | `architecture/senior-principal-software-architect.md` | `blueprints/api/api-contract.md` | Medium |
| UI design: member area flows, wallet/pass/watchlist layouts | `design-ux/senior-ui-ux-designer.md` | `blueprints/testing/layout-regression.md` | Medium |
| DB migrations (guarded, idempotent) | `engineering/senior-software-engineer.md` | `blueprints/architecture/database-migrations.md` | Cheap |
| Backend helpers / API v2 / seeders | `engineering/senior-software-engineer.md` | `blueprints/backend/backend-architecture.md` | Cheap |
| Member area UI + archive/collections views | `engineering/senior-software-engineer.md` | design system `ch-*` (05_Frontend docs) | Cheap |
| Docs: `_New_Topics`, `Open_New_Topics`, status, credentials | `quality-docs/senior-documentation-specialist.md` | – | Cheap |
| Budget/escalation audit | `strategy-management/finops-controller.md` | `finops/model-routing-table.md` | Medium |
| Regression audit / gate review | `quality-docs/lead-senior-audit-specialist.md` | `workflows/03-testing-verification.md` | Medium |

## 3. Conflict resolution (inherited)

Precedence when personas disagree:
**Architect (quality gate) → Audit (compliance) → Engineer (feasibility) → PM (scope/time).**
PM may override only with an explicit, recorded trade-off (ADR).

## 4. Wave-specific authority rules

| Rule | Detail |
|---|---|
| No frontier escalation | `qwen/qwen4-max` may not be called without a written human Yes (`AGENTS.md` §2c) |
| Dev/Test only | Seeds and demo data stay in Dev/Test; production is AI-free (`AGENTS.md` §2e) |
| Server-side truth | Loyalty points, tiers, group-booking shares and prices are computed backend-side — frontend only renders (`AGENTS.md` §2b) |
| Language | Technical identifiers / schema / new templates English; existing docs keep their language (German where already German) |
| No Git | The AI agent performs no repository-changing Git commands |

## 5. Escalation route (only if a gate fails twice)

1. ACT agent stops (circuit breaker, `AGENTS.md` §2d).
2. PLAN (`qwen/qwen3.6-plus`) reviews evidence and proposes a fix or scope cut.
3. If (and only if) a frontier need is argued: present
   `Option | Best For | Est. Cost | Recommendation` and wait for the human.
