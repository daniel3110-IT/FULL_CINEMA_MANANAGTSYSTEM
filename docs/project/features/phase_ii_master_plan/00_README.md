# Phase II Master Execution Plan — F-137 … F-166

> Status: ACTIVE · Created 2027-01-01 · Language: English only
> Scope: Phase II Architecture, Platform, Frontend, API, Data, Security & Ops
> Features: F-137 … F-166 — **excluding F-138** (obsolete 350-line debt note)
> and **excluding multi-tenancy runtime** (F-162 … F-165 prohibited, Rev. 57
> single-tenant stands). F-166 (single-tenant guard) IS in scope.
> Source plan: PLAN MODE session 2027-01-01 (approved → ACT MODE).

## 1. Non-negotiable constraints

| # | Constraint | Enforcement |
|---|---|---|
| 1 | **No multi-tenancy runtime code** — Rev. 57 single-tenant stands | F-166 guard script in `quality_gate.sh` |
| 2 | **F-138 ignored** — no file splits based on a 350-line rule | Plan/docs only; `code_audit.py` keeps its pre-existing baseline gate untouched |
| 3 | **Complete English schema** — `app/sql/cinehausdb.sql` converted 100% | F-147 (Wave 2) |
| 4 | **English everywhere** — code, docs, comments, plan | AGENT.md §9 |
| 5 | No framework / Composer / CDN / build step | AGENT.md §10 |
| 6 | No Git write commands by AI | AGENT.md §11c |
| 7 | Every slice green before the next starts | `workflows/05-vertical-slice-protocol.md` |

## 2. Wave map

| Wave | Focus | Features | Detailed plan |
|---|---|---|---|
| 1 | Governance, security gates, core folder architecture | F-137, F-166, F-153, F-158 | `01_wave1_foundation.md` |
| 2 | Database standardization & migration governance | F-147, F-146, F-161 | `02_wave2_data.md` |
| 3 | Routing, API governance & error handling | F-140, F-143, F-157, F-144, F-145, F-160 | `03_wave3_routing_api.md` |
| 4 | Frontend UI kit, design tokens & accessibility | F-141, F-142, F-149 | `04_wave4_frontend.md` |
| 5 | Runtime platform, caching, i18n & quality ramps | F-139, F-159, F-148, F-151, F-150, F-154 | `05_wave5_runtime.md` |
| 6 | Security hardening & operations | F-152, F-155, F-156 | `06_wave6_security_ops.md` |

Live status per feature: `STATUS.md` (single register, updated after every slice).

## 3. Activated roles & skills (TEMPLATE LIBRARY v1.14.0)

Roles loaded via `roles/_routing_matrix.md` §1:

| Role | File (template library) | Waves |
|---|---|---|
| Principal Architect | `roles/architecture/principal-software-architect.md` | all |
| Backend Engineer | `roles/engineering/backend-engineer.md` | 1, 2, 3, 5, 6 |
| Frontend Engineer | `roles/engineering/frontend-engineer.md` | 4 |
| DevOps/SRE | `roles/engineering/devops-sre-engineer.md` | 1, 5, 6 |
| Security Specialist | `roles/security/application-security-specialist.md` | 1, 6 |
| Database Engineer | `roles/engineering/database-engineer.md` | 2 |
| QA/Test Engineer | `roles/engineering/qa-test-engineer.md` | all |

Skills: `skills/spec-writing/`, `skills/database-migration-coordination/`,
`skills/debugging/` (on demand), `skills/testing/`.

Blueprints consulted: `blueprints/architecture/pluggable-module-architecture.md`
(F-137/F-139), `blueprints/architecture/app-mode-isolation.md` (F-137),
`blueprints/backend/i18n-bilingual-runtime.md` (F-148),
`blueprints/frontend/admin-shell-panel.md` (F-141).

## 4. Verified baseline (2027-01-01)

Facts confirmed in the repository before planning:

- `app/core/` exists: `router/` (`seite_enum.php` with 180+ `Seite` cases,
  `route_metadata.php`, `dispatch.php`), `auth/` (`session.php`, `identity.php`,
  `rbac_map.php`, `route_guard.php`), `http/` (`json_envelope.php`,
  `error_boundary.php` with `correlation_id()`), `ui/` (`ch_table.php`,
  `ch_form.php`, `ch_modal.php`, `ch_toast.php`, `ch_skeleton.php`,
  `page_anatomy.php`, `shell/`), `i18n/i18n.php`, `security/security.php`,
  `db.php` (`pdo()`, `e()`, CSRF, `konfiguration()`, `seite()`).
- `app/modules/` already hosts the extension-module registry
  (`module_registry.php`, `route_map.php`, `*/module.json`).
- `app/views/` hosts flat page-view files; `app/controllers/` + `app/pages/`
  exist; `app/includes/` keeps compat shims + shared logic.
- `app/api/index.php` = REST API v1 (token auth, lockout, 300 req/min/IP,
  dual error envelope `{error:{code,message}}` + legacy `{fehler,code}`).
- `app/sql/cinehausdb.sql` — idempotent, guarded ALTERs, mixed DE/EN names.
- `app/assets/css/tokens.css` — `--ch-*` design tokens (single hex source).
- `dev_and_test/tests/quality_gate.sh` — php -l sweep, bash -n, py_compile,
  `code_audit.py`, credential-drift, contract-static, manifest-integrity,
  PHPStan level 5.
- `.env.example` + each service `.env.example` exist; `.env` is gitignored.

## 5. Verification gates (every slice)

```bash
php -l <touched files>
bash dev_and_test/tests/quality_gate.sh          # must exit 0
python3 dev_and_test/tools_dev/code_audit.py     # clean / baseline-tolerant
curl -s "http://localhost:8081/?seite=home" | head -5    # smoke
bash dev_and_test/tests/smoke.sh http://localhost:8081   # when stack is up
```

- Circuit breaker: after 3 consecutive failures → stop, log root cause
  (AGENTS.md §2d), report.
- Slice report appended to `STATUS.md` (≤5 lines per slice).

## 6. Execution order & critical path

```
F-137 (structure) → F-147 (English schema) → F-146 (migration runner)
F-166 / F-153 / F-158 independent (Wave 1, parallel-safe)
Waves 3–6 branch off the Wave 1 foundation; per-feature order in each file.
```

## 7. File index (this folder)

| File | Content |
|---|---|
| `00_README.md` | this overview (scope, roles, gates) |
| `01_wave1_foundation.md` | F-137, F-166, F-153, F-158 atomic steps |
| `02_wave2_data.md` | F-147, F-146, F-161 atomic steps |
| `03_wave3_routing_api.md` | F-140, F-143, F-157, F-144, F-145, F-160 |
| `04_wave4_frontend.md` | F-141, F-142, F-149 |
| `05_wave5_runtime.md` | F-139, F-159, F-148, F-151, F-150, F-154 |
| `06_wave6_security_ops.md` | F-152, F-155, F-156 |
| `STATUS.md` | slice register (done / next / blocked) |
