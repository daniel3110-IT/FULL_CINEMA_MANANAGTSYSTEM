# 01 — Executive Summary & Baseline Drift (Deepdrift Audit 2026-12-27)

> **Wave:** Deepdrift Audit · **Date:** 2026-12-27 · **Baseline:** Rev. 107 (measured) · **Tier:** T3 multi-service · **Language:** English.
> **Mode:** PLAN audit → ACT report writes only (docs only; zero code/compose/schema edits; zero deletions; no Git writes).
> **Auditor roles:** Lead Software Architect · Lead DevOps Architect · QA & Release Lead · Design & UI/UX Lead · FinOps Lead · Documentation Specialist (`roles/_routing_matrix.md` §4).
> **Cycle folder:** `docs/reference/deepdrift_reports/Report_27122026/` (scheme: `docs/reference/deepdrift_reports/README.md` §1).

## 1. Executive summary

1. The codebase is coherent for a zero-framework PHP 8.5 / MariaDB 11.4 T3 platform, but **the documentation baseline is stale by up to 16 routes and 2 tables**: 112 enum routes (docs say 96) and 91 schema tables (docs say 89) — measured 2026-12-27.
2. **The Rev. 86 claim of a native Rust ContainerControl GUI is not backed by any code in this repository** — 0 `.rs` files, 0 `Cargo.toml`; only the Python package `dev_and_test/cinema_containercontrol_py/` exists. `AGENT.md:59-60`, `PROJECT_PROFILE.yaml:109` and the Rev86 wave docs contradict the tree.
3. **AGENT.md still advertises a `db()` mysqli shim** (`AGENT.md:35`, `AGENT.md:123`); `app/db.php:6-10` states the shim was removed (Rev. 45) — the function no longer exists (0 matches).
4. **Dual container registries still diverge:** `dev_and_test/tools_dev/stack_registry.json` (54 services) vs `dev_and_test/cinema_containercontrol_py/container_registry.json` (60 services, rev 87, v2). Docs claim 63 (`AGENT.md:59`, `docs/README.md:168`).
5. **The 2026-12-24 P0 bugs are partially resolved:** `pos-simulator` build context is now valid (`dev_and_test/docker_containers/docker-compose.yml:491-492` → `../simulations/services/pos_payment_simulator`, directory exists) and the public app-mode allowlist now contains `fanshop`/`api_rev85`/`sso`/`sso_callback` (`app/includes/app_mode.php:48-57`). **Still open: `mariadb:11` unpinned in `docker-compose.yml:57`.**
6. **File-size debt grew:** 22 PHP files > 350 lines in `app/`; top offenders `app/views/admin_system.php` (853), `app/includes/auth.php` (820), `app/cli/seed_synthetic.php` (782) — full list in report 08.
7. **Test/seed scatter remains across 6 locations** (`app/cli/`, `database/seeds/dev_test/`, `dev_and_test/seeding/`, `dev_and_test/tools_dev/`, `dev_and_test/tests/`, `scripts/`) — full mapping and consolidation plan in report 08.
8. **The working tree is dirty** (~40 modified files incl. `app/index.php`, `app/sql/cinehausdb.sql`, `app/includes/auth.php`; 3 deleted SVGs under `app/media/gallery/`) — no Git writes were made by this audit (`AGENT.md` §11c).

## 2. Claimed vs measured baseline (2026-12-27)

| Fact | Claimed in docs | Measured | Status |
|---|---|---|---|
| Enum routes `app/index.php` | 96 (`SYSTEM_OVERVIEW_AND_SITEMAP.md:24`) | **112** case labels | HIGH drift |
| Legacy alias map | — | **47** entries (`app/index.php:342-382`) | recorded |
| Admin shell routes | — | **53** entries (`app/index.php:535-581`) | recorded |
| DB tables | 89 (`SYSTEM_OVERVIEW_AND_SITEMAP.md:25`, `docs/README.md:167`) | **91** `CREATE TABLE` statements (94 grep hits − 3 comment lines) | MED drift |
| Schema file size | 3,616 lines (`SYSTEM_OVERVIEW_AND_SITEMAP.md:25`) | **3,654** lines (`app/sql/cinehausdb.sql`) | MED drift |
| Pages / controllers / views | 93 / ~85 / ~80 (`SYSTEM_OVERVIEW_AND_SITEMAP.md:30`) | **112 / 96 / 121** | MED drift |
| Includes | 93 (`SYSTEM_OVERVIEW_AND_SITEMAP.md:31`) | **115** entries | MED drift |
| CLI scripts | 38 (`SYSTEM_OVERVIEW_AND_SITEMAP.md:29`) | **48** entries | MED drift |
| REST API v1 case labels | 29 (`docs/README.md:167`) | **29** (`app/api/index.php`, 683 lines) | OK |
| API v2 | "21+ routes" | `app/api/v2.php` 253 lines, session+CSRF | recorded |
| Internal API | 12 GET | `app/api/internal.php` 311 lines, `X-Service-Token` | recorded |
| JS / CSS files | 15 / 15 (`SYSTEM_OVERVIEW_AND_SITEMAP.md:35`) | **30 / 31** | MED drift |
| Container targets | 63 (`AGENT.md:59`, `docs/README.md:168`) | **60** in `container_registry.json` (rev 87) · **54** in `stack_registry.json` | HIGH drift |
| Simulation services | 38 (`AGENT.md:58`) | 4 mock dirs (credit_card/mail/paypal/stripe) + `pos_payment_simulator` + `sim_base`; `docker-compose.sim.yml` 34 top-level keys | UNVERIFIED (host gate) |
| Rust ContainerControl GUI | native Rust at `dev_and_test/cinema_containercontrol/` (`AGENT.md:59`) | **0 `.rs` files, 0 Cargo.toml**; only `cinema_containercontrol_py/` (Python) | CRITICAL drift |
| `db()` mysqli shim | `db()` shim legacy (`AGENT.md:35,123`) | removed (Rev. 45; `app/db.php:6-10`) | HIGH drift |
| unittest 530 green | 530 | not executed in this audit | UNVERIFIED (host gate) |
| docs `.md` total | — | **662** | recorded |
| >350-line PHP files in `app/` | — | **22** (report 08 §2) | HIGH debt |

## 3. Top findings register (cross-report)

| ID | Sev | Finding | Evidence | Fix | Report |
|---|---|---|---|---|---|
| F-01 | CRITICAL | Rust GUI claimed, no Rust code exists | `AGENT.md:59-60`; `PROJECT_PROFILE.yaml:109`; no `Cargo.toml`/`*.rs` | sync AGENT.md/PROJECT_PROFILE/wave docs to as-built (Python) or land the Rust crate | 02, 07 |
| F-02 | HIGH | Route/table/API baseline drift | §2 table above | doc sync slice on `SYSTEM_OVERVIEW_AND_SITEMAP.md:24-35`, `docs/README.md:165-168` | 07 |
| F-03 | HIGH | `db()` shim documented but removed | `AGENT.md:35,123` vs `app/db.php:6-10` | delete the `db()` mentions in AGENT.md | 07 |
| F-04 | HIGH | 22 PHP files over the 350-line cap | report 08 §2 | split by responsibility during next touch | 08 |
| F-05 | HIGH | `auth.php` 820 lines owns auth+RBAC+permission union | `app/includes/auth.php:472-482,496,605` | split into `includes/auth/{rbac,guards}.php` | 04, 06, 08 |
| F-06 | HIGH | Doc routing tables point to archived folders | `docs/architecture/guidelines/GUIDELINES.md:13-39` vs `docs/archive/README.md:113-127` | repoint GUIDELINES precedence + routing rows | 07 |
| F-07 | HIGH | Container registries diverge 54 vs 60 vs docs 63 | `dev_and_test/tools_dev/stack_registry.json`; `dev_and_test/cinema_containercontrol_py/container_registry.json` | make registry v2 the single source; generate legacy view | 02 |
| F-08 | MEDIUM | CSP/HSTS default OFF with inline JS/CSS | `app/includes/security.php:59-68` | nonce-based CSP rollout; HSTS in prod checklist | 06 |
| F-09 | MEDIUM | Single unscoped API v1 token | `app/api/index.php:140-161` | per-consumer tokens + rotation | 06 |
| F-10 | MEDIUM | Dirty working tree at audit time | `git status --short`: ~40 M + 3 D | verify/commit via human Git workflow (§11c) | 01, 06 |
| F-11 | MEDIUM | Size-limit rule conflict (350 vs 600/700) | `AGENTS.md:106,111` vs `docs/architecture/guidelines/CODING_GUIDELINES.md:61-69` | reconcile in CODING_GUIDELINES | 07 |
| F-12 | MEDIUM | `mariadb:11` unpinned in root compose | `docker-compose.yml:57` (dev stacks use 11.4) | pin `mariadb:11.4` | 02 |
| F-13 | MEDIUM | Test/seed scatter across 6 locations | report 08 §4 | consolidate into `dev_and_test/seeding/` + manifest | 08 |
| F-14 | LOW | `test_credentials.md` linked, file missing | `docs/README.md:131`, `AGENT.md:69` | restore pointer file or fix links | 07 |
| F-15 | LOW | Empty stray root dirs `output_test/`, `planning/` | repo root listing | remove or document | 08 |

## 4. Resolved since the 2026-12-24 audit

| Prior P0 | Status 2026-12-27 | Evidence |
|---|---|---|
| pos-simulator build context | ✅ fixed | `dev_and_test/docker_containers/docker-compose.yml:491-492` → `../simulations/services/pos_payment_simulator` (dir exists) |
| Public app-mode allowlist gaps | ✅ fixed | `app/includes/app_mode.php:48-57` (`fanshop`, `api_rev85`, `sso`, `sso_callback`) |
| `mariadb:11` unpinned (root prod compose) | ❌ open | `docker-compose.yml:57` |

## 5. Verification posture (honest)

- All counts measured on 2026-12-27 from the repository tree; no runtime commands (PHP/Docker/MariaDB) executed — those remain **UNVERIFIED (host gate)**.
- The audit workstation's terminal shell integration drops command output; scans ran via `> /tmp/*` redirection and were read back; cited paths/line numbers verified by direct file reads.
- This cycle is docs-only: no code, compose, or schema changes; no deletions; no Git writes.

## 6. Report index (this cycle, 8 files)

| # | File | Dimension |
|---|---|---|
| 01 | `01_Executive_Summary_and_Baseline_Drift.md` | summary + baseline |
| 02 | `02_Architecture_and_TechStack_Audit.md` | architecture, stack, CI, services |
| 03 | `03_Database_and_Persistence_Audit.md` | schema, FKs, indexes, migrations |
| 04 | `04_Backend_APIs_and_Domain_Logic_Audit.md` | routes, APIs, middleware, domain logic |
| 05 | `05_Frontend_UI_Integration_Audit.md` | views, assets, AJAX, payloads |
| 06 | `06_Security_Auth_and_Configuration_Audit.md` | authn/authz, env, headers |
| 07 | `07_Documentation_Drift_Audit.md` | docs vs code |
| 08 | `08_Dead_Code_File_Limits_and_Test_Data_Scatter.md` | dead code, >350 lines, seeds |

## 7. Severity legend

| Sev | Meaning |
|---|---|
| CRITICAL | actively misleading claim or security-exposing gap |
| HIGH | major drift/debt that blocks onboarding or causes incidents |
| MEDIUM | correctness/robustness gap with workaround |
| LOW | hygiene, cosmetic, or documentation nit |
