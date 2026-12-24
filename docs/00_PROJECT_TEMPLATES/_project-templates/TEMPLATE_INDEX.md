# TEMPLATE_INDEX.md — One-screen navigation

> The map you keep open. **Task → which file to load.** Load one row, not the repo.
> Respect the context budgets. Enforced by `AGENTS.md` §3.

## 1. Task routing

| Task | Read (one) | Do NOT read |
|---|---|---|
| First contact / onboarding | `README.md` → `AGENTS.md` | everything else |
| Choose project complexity | `tiers/tier_selection_questionnaire.md` → `tiers/scaling_matrix.md` | tier detail docs |
| Plan a new feature | `workflows/01-discovery-specification.md` | blueprints |
| Draft / maintain a requirement | `requirement-lifecycle/template_requirement.md` + `docs/00_future_project/_New_Topics.md` | blueprints |
| Analyze & plan a requirement (PLAN MODE) | `requirement-lifecycle/template_analysis.md` | implementation first |
| Report a completed implementation (ACT MODE) | `requirement-lifecycle/template_completion_report.md` | – |
| Implement a feature slice | `workflows/05-vertical-slice-protocol.md` + matching `blueprints/` | workflows 01–04 |
| Architecture decision | `roles/architecture/*` + `blueprints/architecture/*` | design/ux, finops |
| Frontend (UI) work | `blueprints/frontend/frontend-architecture.md` | backend internals |
| Backend / business logic | `blueprints/backend/backend-architecture.md` | frontend/UI |
| Design/spec an API boundary | `blueprints/api/api-contract.md` | implementation first |
| Add a DB migration | `blueprints/architecture/database-migrations.md` | full schema |
| Add auth/RBAC | `blueprints/architecture/rbac-auth.md` | legacy docs |
| Handle secrets / crypto | `blueprints/security/secrets-and-crypto.md` | everything else |
| Add security headers | `blueprints/security/security-headers.md` | – |
| Write tests | `workflows/03-testing-verification.md` + `blueprints/testing/*` | – |
| Set up CI/CD | `blueprints/cicd/pipeline-and-gates.md` + `commit-conventions.md` | – |
| Debug a regression | `workflows/04-debugging-postmortem.md` | blueprints |
| Control token/API cost | `finops/llm-token-optimization.md` + `finops/model-routing-table.md` | infra cost doc |
| Control infra cost | `finops/infrastructure-cost-control.md` + `cost-tracking-template.md` | model routing |
| UI / layout regression check | `blueprints/testing/layout-regression.md` | – |
| Which expert do I need? | `roles/_routing_matrix.md` | individual roles until selected |
| Audit the codebase | `skills/report-audit/SKILL.md` + `roles/quality-docs/lead-senior-audit-specialist.md` | – |
| Stack-specific reference | `blueprints/language-stacks/*` + `blueprints/reference/php-templates/` | – |

## 2. Context budgets (enforce them)

| Task size | Input budget | Open | Output |
|---|---|---|---|
| Micro fix (typo, null check) | ≤ 3k tokens | 1 file, one range | diff ≤ 20 lines |
| Small change (1 function / route) | ≤ 8k tokens | 2 files | diff ≤ 80 lines |
| Feature slice | ≤ 20k tokens | 3–5 files | diff + 1 test |
| Review / audit | ≤ 30k tokens | 5–8 files | findings table |

Exceeding **2×** the budget → stop and request a narrower scope; do not read more.

## 3. Precedence on conflict (highest first)

1. `AGENTS.md` (this template's universal contract)
2. Project `AGENTS.md` (project-specific facts)
3. `workflows/`
4. `blueprints/`
5. `tiers/`, `roles/`, `skills/`, `finops/`
6. everything else

Lower-precedence documents must be fixed to match higher ones in the same change.

## 4. Tier → artifact activation (quick lookup)

The authoritative per-artifact table is `tiers/scaling_matrix.md`. Quick guide:

| Artifact family | T1 | T2 | T3 | T4 |
|---|---|---|---|---|
| `workflows/05-vertical-slice-protocol.md` | ✅ | ✅ | ✅ | ✅ |
| `workflows/01-discovery-specification.md` | ✅ | ✅ | ✅ | ✅ |
| `workflows/03-testing-verification.md` | ✅ (basic) | ✅ | ✅ | ✅ |
| `workflows/02-architecture-incremental.md` | – | ✅ | ✅ | ✅ |
| `workflows/04-debugging-postmortem.md` | ✅ | ✅ | ✅ | ✅ |
| `blueprints/architecture/*` | core only | ✅ | ✅ | ✅ |
| `blueprints/security/*` | secrets | ✅ | ✅ | ✅ |
| `blueprints/testing/*` | smoke | unit+contract | +integration | +staging parity |
| `blueprints/cicd/*` | minimal | ✅ | ✅ | ✅ |
| `finops/*` | token basics | +routing | +infra | full ledger |
| `roles/*` | 3–4 | 6–8 | 10–13 | all 21 |
