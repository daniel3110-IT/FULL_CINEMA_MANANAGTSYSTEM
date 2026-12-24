# Scaling Matrix — Artifact Activation per Tier

> **Authoritative table.** `✅` active · `–` not needed · `opt` load only if the task
> touches that area. Loading an inactive artifact is a token-waste defect.

## 1. Workflows

| Artifact | T1 | T2 | T3 | T4 |
|---|:--:|:--:|:--:|:--:|
| `workflows/01-discovery-specification.md` | ✅ | ✅ | ✅ | ✅ |
| `workflows/02-architecture-incremental.md` | – | ✅ | ✅ | ✅ |
| `workflows/03-testing-verification.md` | ✅ (basic) | ✅ | ✅ | ✅ (full) |
| `workflows/04-debugging-postmortem.md` | ✅ | ✅ | ✅ | ✅ |
| `workflows/05-vertical-slice-protocol.md` | ✅ | ✅ | ✅ | ✅ |

## 2. Blueprints

| Artifact | T1 | T2 | T3 | T4 |
|---|:--:|:--:|:--:|:--:|
| `blueprints/architecture/decoupling-core-integrations.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/architecture/contract-first-design.md` | – | ✅ | ✅ | ✅ |
| `blueprints/architecture/database-migrations.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/architecture/rbac-auth.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/frontend/frontend-architecture.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/backend/backend-architecture.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/api/api-contract.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/security/secrets-and-crypto.md` | ✅ | ✅ | ✅ | ✅ |
| `blueprints/security/security-headers.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/testing/test-pyramid.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/testing/integration-environments.md` | – | – | ✅ | ✅ |
| `blueprints/testing/layout-regression.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/cicd/pipeline-and-gates.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/cicd/commit-conventions.md` | opt | ✅ | ✅ | ✅ |
| `blueprints/language-stacks/*` | as needed | as needed | as needed | as needed |

## 3. FinOps

| Artifact | T1 | T2 | T3 | T4 |
|---|:--:|:--:|:--:|:--:|
| `finops/llm-token-optimization.md` | ✅ | ✅ | ✅ | ✅ |
| `finops/model-routing-table.md` | opt | ✅ | ✅ | ✅ |
| `finops/infrastructure-cost-control.md` | opt | opt | ✅ | ✅ |
| `finops/cost-tracking-template.md` | opt | ✅ | ✅ | ✅ |

## 4. Skills

| Artifact | T1 | T2 | T3 | T4 |
|---|:--:|:--:|:--:|:--:|
| `skills/spec-writing/` | ✅ | ✅ | ✅ | ✅ |
| `skills/report-audit/` | opt | ✅ | ✅ | ✅ |
| `skills/refactor/` | opt | ✅ | ✅ | ✅ |
| `skills/testing/` | opt | ✅ | ✅ | ✅ |
| `skills/debugging/` | ✅ | ✅ | ✅ | ✅ |
| `skills/finops/` | opt | ✅ | ✅ | ✅ |

## 5. Roles

See `roles/_routing_matrix.md` §2 for the per-tier persona activation table.

## 6. Escalation triggers — move up a tier when…

| Signal | From → To |
|---|---|
| A second deployable service/worker appears | T2 → T3 |
| A p95/SLA is contractually required | T2 → T3 |
| Container orchestration / multiple hosts needed | T3 → T4 |
| 24/7 zero-downtime or DR required | T3 → T4 |
| Compliance regime (e.g. regulated data) applies | → apply T4 security gates |
| Audit surface >1 team | T3 → T4 |

Escalation is recorded in the project `AGENTS.md` + an ADR. Never downgrade silently.
