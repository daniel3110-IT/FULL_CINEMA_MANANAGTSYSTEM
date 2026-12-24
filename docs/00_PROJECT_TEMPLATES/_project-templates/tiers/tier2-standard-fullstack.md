# Tier 2 — Medium / Standard Full-Stack

> Structured API, authentication, database migrations, CI/CD and multiple feature
> modules. Optimize for **maintainable, testable, deployable increments**.

## 1. Scope criteria
- 3 user roles, 6–15 entities, 2 integrations, app + DB (+ optional worker).
- Dev + staging + prod; unit + contract tests; auth + secrets management.
- Team of 2–3; expected life 1–3 years.

## 2. Recommended topology
| Layer | Recommendation |
|---|---|
| Frontend | decoupled presentation layer (SSR/SPA) + client-side state management — no business logic/DB |
| Backend | domain logic, persistence, authn/authz; owns the versioned API contract |
| API | explicit **versioned** contract (REST/GraphQL + JSON schema) + single error envelope |
| DB | relational + **numbered forward migrations** (`blueprints/architecture/database-migrations.md`) |
| Auth | sessions + roles/RBAC (`blueprints/architecture/rbac-auth.md`) |
| CI/CD | gates: lint → unit → contract → build (`blueprints/cicd/`) |
| Config | `.env` + a settings table for admin-tunable values |

## 3. Active artifacts
- Workflows: all five.
- Blueprints: `decoupling-core-integrations`, `contract-first-design`, `database-migrations`, `rbac-auth`, `frontend/frontend-architecture`, `backend/backend-architecture`, `api/api-contract`, `security/*`, `testing/test-pyramid`, `testing/layout-regression`, `cicd/*`.
- FinOps: `llm-token-optimization`, `model-routing-table`, `cost-tracking-template`.
- Roles: Software Engineer, UI/UX Designer, Coordinator, Software Architect, Documentation Specialist, Research Specialist.
- Skills: `spec-writing`, `report-audit`, `refactor`, `testing`, `debugging`, `finops`.

## 4. Phase 0 checklist
- [ ] Tier recorded; `AGENTS.md` filled.
- [ ] Repo structure has a single public web root; private code is not web-reachable.
- [ ] `.gitignore` correct; `git check-ignore` confirms `.env` etc. ignored.
- [ ] Migration tooling in place (`schema_migrations` table).
- [ ] CI pipeline runs lint + unit + contract tests on every push and is blocking.
- [ ] Secret-scan (e.g. gitleaks) in pre-commit **and** CI.
- [ ] ADR `0001-<decision>` template available.

## 5. Typical risks & mitigations
| Risk | Mitigation |
|---|---|
| Core breaks when an integration is down | core/integration decoupling + core-only gate |
| Migration drift | numbered forward migrations + `schema_migrations` |
| Contract drift between API and clients | contract-first design + contract test |
| Weak secret handling | `secrets-and-crypto.md` (AEAD, no fallback) |
| Regressions merging silently | blocking CI + vertical-slice loop |

## 6. Definition of Done (Tier 2)
- [ ] Feature passes the vertical-slice loop end-to-end.
- [ ] Unit + API contract tests green; existing suite zero new failures.
- [ ] CI gates green (lint, tests, secret-scan, build).
- [ ] Migration forward + reversible, recorded in `schema_migrations`.
- [ ] API change reflected in the contract + changelog.
- [ ] Core-only mode verified (integrations OFF → no 5xx).
