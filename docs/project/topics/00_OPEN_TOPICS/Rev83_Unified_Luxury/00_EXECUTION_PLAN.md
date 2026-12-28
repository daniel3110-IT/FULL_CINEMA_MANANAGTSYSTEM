# Rev. 83 — Unified Luxury UI/UX · MariaDB Isolation · 5-Container Split (Execution Plan Index)

> **Baseline:** 2026-12-24 · **Wave:** Rev. 83 · **Language:** English · **Tier:** T3
> **Phase:** ACT — **VERIFIED 2026-12-24** (`verify_rev83.sh`: PASS=11 FAIL=0 · 56 tests OK · code_audit clean). Code done: S0–S2, S9, S11, S12, S18 + Automation + Docker-Deploy (Dev/Test + Live/Prod 5-Container); weiterhin WIP: S3–S8, S13–S15, S17, S19–S24; S16 BLOCKED · **`08_COMPLETION_STATUS.md`** · Offen (Umgebung): php -l, docker compose config, HTTP-Smokes
> **Slice gates:** `workflows/05-vertical-slice-protocol.md` · **Ledger:** `docs/reference/finops/ledger.md`
> **Predecessor:** `../00_EXECUTION_PLAN.md` (Rev. 71 — implemented)

## 1. Scope

Deep repository/database/auth audit → refactoring & microservice strategy (5 containers, **Option B**) →
100% unified **Boutique Cinema** UI/UX across every page, subpage, modal and interface →
MariaDB encapsulation behind the Core API → LDAP SSO domains → Dolibarr ERP sync →
Python **CinemaControlSystem** → bilingual sweep → docs truth-sync.

## 2. Locked decisions (details: `05_DECISIONS_ADR.md`)

| ID | Decision | Source |
|---|---|---|
| D1 / ADR-01 | **Option B**: one shared PHP codebase, 5 isolated container app-modes, internal REST only | Human choice (PLAN) |
| ADR-02 | Website-Admin section is exclusive to the dedicated local `cinewebadmin` account (no LDAP/SSO access) — **revised by Rev. 92: RBAC (`mgmt` / mapped permission; `cinewebadmin` optional)** | Human clarification |
| ADR-03 | The website's Admin/Management section migrates into the internal Admin/Management suite | Human clarification |
| ADR-04 | Dark luxury POS (overrides Rev. 69 light) · Shift Scheduling re-add (overrides Rev. 57 removal) · bilingual admin (overrides AGENT.md §9.3) | Human task + clarification |
| D2 | Open-Air weather: simulator-first; live Open-Meteo only after separate approval | Default (PLAN) |
| D3 | Display font: system editorial serif stack (no bundled font yet) | Default (PLAN) |
| D4 | Python remote control: Docker-context over SSH, Dev host only, flag OFF by default | Default (PLAN) |

## 3. Specification files

| # | File | Content |
|---|---|---|
| 1 | [`01_AUDIT_REPORT.md`](01_AUDIT_REPORT.md) | Phase 1 findings: routes (74), auth, containers, ERP, Python, design system, P0 defect, docs |
| 2 | [`02_DESIGN_SYSTEM_SPEC.md`](02_DESIGN_SYSTEM_SPEC.md) | Boutique Cinema tokens (dark/alabaster), typography, glass, icons, POS dark |
| 3 | [`03_TARGET_ARCHITECTURE.md`](03_TARGET_ARCHITECTURE.md) | 5 containers, networks, data gateway, internal REST, ERP, backup |
| 4 | [`04_SLICE_PLAN.md`](04_SLICE_PLAN.md) | S0–S24 vertical slices + statuses (register) |
| 5 | [`05_DECISIONS_ADR.md`](05_DECISIONS_ADR.md) | ADR-Rev83-01 … Rev83-06 |
| 6 | [`06_DATABASE_STRATEGY.md`](06_DATABASE_STRATEGY.md) | MariaDB confirmation, isolation, backup/restore, seeding, grants |
| 7 | [`07_AUTH_DOMAINS_SPEC.md`](07_AUTH_DOMAINS_SPEC.md) | Customers · LDAP-SSO staff · cinewebadmin; kiosk; credentials policy |

## 4. Gates

```bash
python3 dev_and_test/tools_dev/code_audit.py             # repo gate (exit 0)
python3 dev_and_test/tools_dev/php_lint_fallback.py app  # PHP structural lint
python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_*.py'
php -l <touched.php> · bash -n <script> · python3 -m py_compile <file>
```

Operator (Dev host, stack up): `mariadb < app/sql/cinehausdb.sql` ·
`bash dev_and_test/tests/smoke.sh http://localhost:8081` · `e2e_admin_shell.sh` · `e2e_rbac.sh` ·
browser layout check.

## 5. Verification reality (honesty rule)

- Shell outage on the AI workstation (every command fails) → all runtime gates are **UNVERIFIED**
  here; static verification is by inspection + `dev_and_test/tests/test_rev83_static.py`.
- No PHP CLI on host → PHP gate via `php_lint_fallback.py` or `docker exec cinehaus-web php -l`.
- Never claim a gate passed that was not run.

## 6. Guardrails

≤350-line files · diff-only edits · single schema file `app/sql/cinehausdb.sql` (guarded patterns) ·
no framework/Composer/npm/CDN · English code/docs, DE-primary UI · secrets only in `.env`
(fictional dev credentials in `dev_and_test/credentials/` + `test_credentials.md`) · no Git commands ·
Dev/Test only, production AI-free · stop after 3 failed attempts · FinOps PLAN→ACT no switch, 0 frontier.
