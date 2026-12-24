# Tier 1 — Simple / Lightweight (MVP)

> One app, one database, a handful of screens, single deploy. Optimize for **speed to
> a working product** — but never skip secrets hygiene, the vertical-slice loop, or a
> smoke test.

## 1. Scope criteria
- 1–2 user roles, ≤ 5 entities, 0–1 external integration.
- Best-effort availability; single environment (dev) or dev + prod.
- Team of 1 (often part-time). Expected life < 1 year or throwaway.

## 2. Recommended topology
| Layer | Recommendation |
|---|---|
| App | single process (SSR or SPA + thin API) |
| DB | one relational DB (SQLite/Postgres/MySQL) |
| Deploy | single host or one container |
| Config | `.env` (12-factor) |
| Auth | minimal sessions or a managed auth if needed |

Prefer a proven stack over novelty. No framework is *required*; pick what you can maintain.

## 3. Active artifacts (from the matrix)
- Workflows: `01`, `03` (basic), `04`, `05`.
- Blueprints: `security/secrets-and-crypto.md` (always); `architecture/decoupling-core-integrations.md` and `database-migrations.md` if you touch a DB.
- FinOps: `llm-token-optimization.md` (always); `model-routing-table.md` if you use an LLM.
- Roles: Senior Software Engineer, Senior UI/UX Designer, Senior Coordinator.
- Skills: `spec-writing`, `debugging`.

## 4. Phase 0 checklist
- [ ] Tier recorded in project `AGENTS.md` (score + override).
- [ ] `AGENTS.md` copied and project slots filled.
- [ ] `.env` from `.env.example`, **no real secrets committed**.
- [ ] `git init`; `.gitignore` ignores `.env`; verified with `git check-ignore`.
- [ ] One smoke test exists (start app → one request → 200).
- [ ] Vertical-slice protocol acknowledged (`workflows/05`).

## 5. Typical risks & mitigations
| Risk | Mitigation |
|---|---|
| Secrets in git | `.gitignore` + a secret-scan check (`security/secrets-and-crypto.md`) |
| No tests → silent breakage | one smoke test + unit test per feature |
| Over-building for "future scale" | hold to Tier 1; escalate only on a real trigger |
| Single host → no backup | a simple `pg_dump`/file backup on a cron |

## 6. Definition of Done (Tier 1)
- [ ] Feature passes the vertical-slice loop (analyze → … → regression-check).
- [ ] Smoke test green; unit test for new logic.
- [ ] No secret outside `.env`; `.env` not in git.
- [ ] App boots from a clean checkout in one step.
- [ ] README says how to run and where the tier is recorded.
