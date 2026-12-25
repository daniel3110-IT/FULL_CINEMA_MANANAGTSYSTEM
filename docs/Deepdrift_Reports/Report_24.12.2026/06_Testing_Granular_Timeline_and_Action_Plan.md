# 06 — Testing, QA Strategy & Granular Execution Timeline

> **Wave:** Deepdrift Audit · 2026-12-24 · Rev. 85 · English. Time format: **w d h m s**
> (weeks, days, hours, minutes, seconds). Estimates are for AI-assisted execution + human
> review; host-bound checks (php/docker/mariadb) are operator steps on the Dev host.

## 1. Existing test inventory (measured)

| Suite | Location | State |
|---|---|---|
| Unittest discovery (static + cc + stack + rev files) | `dev_and_test/tests/test_*.py` (~50 modules) | **530 tests green** (Rev. 85 CC report) |
| Static rev verifiers (bash) | `verify_rev59_61.sh`, `verify_rev63.sh`, `verify_rev64.sh`, `verify_rev83.sh`, `verify_rev84.sh` | runnable on host |
| E2E shell | `smoke.sh` (47/49 with DB client), `e2e_admin_shell.sh`, `e2e_core_only.sh`, `e2e_rbac.sh`, `e2e_rev16/23/32`, `e2e_booking_form.sh`, `e2e_g802_guards.sh` | host-bound |
| E2E pytest | `dev_and_test/e2e/test_all_services_auth.py` (776 ln), `conftest.py`, `ldap_proxy.php` | host-bound |
| API contract smokes | `api_smoke.php`, `api_probe.php`, `api_bruteforce_test.php` | host-bound |
| Quality gates | `quality_gate.sh` (php -l sweep, bash -n, py_compile, code_audit, phpstan L5), `code_audit.py`, `php_lint_fallback.py` | partial on this host (no php) |
| DB probes | `db_probe.py`, `db_diag.py`, `test_schema_completeness.py`, `test_sql_seeds.py` | python-runnable |
| POS/sim | `test_pos_payment_simulator.py`, `seed_simulatedata.py` | python-runnable |
| A11y | `a11y_audit.md` (archive) — **no automated a11y test** | gap |

## 2. Coverage assessment & gaps

| Area | Coverage | Gap → action |
|---|---|---|
| Static invariants (routes, RBAC, OpenAPI, seeds, SQL guard) | strong (dozens of static tests) | keep as regression backbone |
| PHP unit/business logic | indirect (static + phpstan) | **gap:** no PHP runtime unit harness — add CLI assertions (e.g. pure functions tested via `php -r` in an e2e script) if PHPUnit stays disallowed without Composer |
| Integration (multi-container) | partial (`e2e/` pytest, compose stacks) | **gap:** one `compose up` integration job that blesses the full dev stack |
| Load / parallel sims | none | **gap:** after consolidation, add `test_sim_load.py` (N parallel `/event` calls, assert `/metrics`) |
| Contract tests | OpenAPI↔route static checks | extend to internal API v1 contract + v2 |
| Browser/visual regression | manual checklist (`workflows/03` layout) | **gap:** scripted screenshot diff if/when allowed (no new deps — keep manual matrix 360/768/1280) |
| Sim contract parity (post-M3) | none | **gap:** parity script comparing legacy 38 vs consolidated 6 responses |
| A11y | manual | add static contrast token check + `contrast-stress` sim in CI-like gate |

## 3. QA plan (what to test on every slice)

1. **Unit/static:** `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` (must stay ≥530 green).
2. **Syntax gates:** `bash -n`, `php -l` (host), `py_compile`, `code_audit.py` rc 0.
3. **Integration:** quick stack up → `smoke.sh` (expect 47/49 baseline), `e2e_core_only.sh`,
   `e2e_rbac.sh`, `e2e_admin_shell.sh`; `verify_rev83.sh` + `verify_rev84.sh`.
4. **Contract:** `api_smoke.php "film&id=11"`, OpenAPI v2 yaml gate, internal API 200/401 probes.
5. **Simulation:** `docker compose … --profile sim config -q`; per-group `/metrics` parity;
   load test after M2/M4.
6. **UI/layout:** manual checklist (desktop/tablet/mobile, keyboard, DE/EN toggle) per touched route.
7. **Regression rule:** no slice is done until the whole set is green (workflows/05, 8 gates).

## 4. THIS audit's ACT execution timeline (docs-only, executed 2026-12-24)

| Step | Deliverable/update | AI execution | Human review |
|---|---|---|---|
| D1 | `SYSTEM_OVERVIEW_AND_SITEMAP.md` | 0w 0d 0h 45m 0s | 0w 0d 0h 15m 0s |
| D2 | `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` | 0w 0d 0h 55m 0s | 0w 0d 0h 20m 0s |
| D3 | `DOCKER_AND_INFRASTRUCTURE.md` | 0w 0d 0h 50m 0s | 0w 0d 0h 15m 0s |
| D4 | `INTERFACES_AND_DEPRECATED_AUDIT.md` | 0w 0d 0h 50m 0s | 0w 0d 0h 15m 0s |
| D5 | Report 01 executive/baseline/doc-sync | 0w 0d 0h 35m 0s | 0w 0d 0h 10m 0s |
| D6 | Report 02 architecture/tech-stack | 0w 0d 0h 40m 0s | 0w 0d 0h 15m 0s |
| D7 | Report 03 simulation consolidation | 0w 0d 0h 1h 10m 0s | 0w 0d 0h 25m 0s |
| D8 | Report 04 bugs/performance | 0w 0d 0h 45m 0s | 0w 0d 0h 15m 0s |
| D9 | Report 05 UI/UX & features | 0w 0d 0h 50m 0s | 0w 0d 0h 20m 0s |
| D10 | Report 06 testing/timeline | 0w 0d 0h 40m 0s | 0w 0d 0h 15m 0s |
| D11 | Chat export/changelog | 0w 0d 0h 30m 0s | 0w 0d 0h 10m 0s |
| D12 | Tier-1 existing docs (≈35 targeted diffs, ⓘ including condensing 10 over-length active docs) | 0w 0d 2h 30m 0s | 0w 0d 1h 0m 0s |
| D13 | Verification pass (deletions=0, 11 new files, wc -l <350, links, code_audit) | 0w 0d 0h 30m 0s | 0w 0d 0h 10m 0s |
| **Subtotal ACT (docs)** | | **0w 0d 10h 40m 0s** | **0w 0d 3h 40m 0s** |
| **Cumulative** | | **0w 0d 14h 20m 0s** | |

(Measured reality: the delivery used multiple AI turns; the estimate above is the nominal
human-equivalent effort baseline for planning.)

## 5. Future implementation roadmap — granular phases (W/D/H/M/S)

### P0 — Bug fixes & config pins (report 04) — **total 0w 0d 4h 15m 0s** (+ human 1h)
| Task | AI | Human |
|---|---|---|
| B-01 pos-simulator build path fix + compose config check | 0w 0d 0h 20m 0s | 0w 0d 0h 10m 0s |
| B-02 `app_mode.php` allowlists + static test + public-web curl probe | 0w 0d 0h 1m 0s → 0w 0d 0h 1h 0m 0s | 0w 0d 0h 20m 0s |
| B-05 pin `mariadb:11.4` root compose | 0w 0d 0h 10m 0s | 0w 0d 0h 5m 0s |
| Full unittest + lint + audit regression | 0w 0d 0h 45m 0s | 0w 0d 0h 15m 0s |
| Gate close-out + report | 0w 0d 0h 20m 0s | 0w 0d 0h 10m 0s |

### P1 — Registry unification & label hygiene — **total 0w 1d 4h 0m 0s** (+ human 3h)
Registry-v2 consumer flip (Sim Deck) `0w 0d 3h 30m 0s` · a11y label alignment `0w 0d 1h 0m 0s` ·
`seed_all.php` docblock + German-string cleanup `0w 0d 2h 0m 0s` · static tests update `0w 0d 3h 0m 0s` ·
regression sweep `0w 0d 2h 0m 0s` · operator host verification `0w 0d 4h 0m 0s` (human) ·
buffer `0w 0d 1h 30m 0s`.

### P2 — S16 data-gateway rollout (Rev. 83) — **total 1w 3d 0h 0m 0s** (+ human 2d)
Gateway module audit `0w 0d 6h 0m 0s` · flip read modules per slice (8 slices × `0w 0d 4h 0m 0s`
= `0w 2d 8h 0m 0s`) · write-gateway design slice `0w 0d 8h 0m 0s` · e2e + rbac re-proof
`0w 1d 0h 0m 0s` · SOP + doc sync `0w 0d 4h 0m 0s` · human integration testing `0w 2d 0h 0m 0s`.

### P3 — Simulation consolidation M0–M6 (report 03) — **total 2w 1d 6h 0m 0s** (+ human 1w)
| Step | AI | Human |
|---|---|---|
| M0 baseline capture | 0w 0d 1h 0m 0s | 0w 0d 0h 30m 0s |
| M1 multi_server + unit tests | 0w 1d 4h 0m 0s | 0w 0d 2h 0m 0s |
| M2 consolidated compose override | 0w 0d 6h 0m 0s | 0w 1d 0h 0m 0s |
| M3 shadow parity run | 0w 2d 0h 0m 0s | 0w 2d 0h 0m 0s |
| M4 consumer flip + tests | 0w 1d 0h 0m 0s | 0w 1d 0h 0m 0s |
| M5 legacy profile retirement | 0w 0d 4h 0m 0s | 0w 1d 0h 0m 0s |
| M6 docs + full regression | 0w 0d 8h 0m 0s | 0w 0d 4h 0m 0s |
| Portfolio buffer | 0w 0d 7h 0m 0s | — |

### P4 — Unified Simulation Control Center & UI upgrades (report 05) — **total 1w 2d 0h 0m 0s** (+ human 4d)
§5 control center web (`0w 2d 4h 0m 0s`) · scenario presets F2 (`0w 0d 6h 0m 0s`) ·
GUI parity (`0w 1d 0h 0m 0s`) · admin telemetry revival F3 (`0w 0d 3h 0m 0s`) ·
global UX pass items 1–15 (`0w 2d 0h 0m 0s`) · layout/a11y verification (`0w 0d 9h 0m 0s`) ·
human visual review (`0w 4d 0h 0m 0s`).

### P5 — Prod hardening & handover — **total 0w 3d 0h 0m 0s** (+ human 2d)
Preflight hardening (reject dev defaults) `0w 0d 6h 0m 0s` · prod compose doc pass
`0w 0d 4h 0m 0s` · backup drill script review `0w 0d 4h 0m 0s` · checksum/RELEASE checklist
`0w 0d 4h 0m 0s` · human staging run `0w 2d 0h 0m 0s` · buffer `0w 0d 6h 0m 0s`.

## 6. Cumulative totals

| Scope | AI execution | Human review | Cumulative |
|---|---|---|---|
| ACT docs audit (this session) | 0w 0d 10h 40m 0s | 0w 0d 3h 40m 0s | 0w 0d 14h 20m 0s |
| + P0 | 0w 0d 14h 55m 0s | 0w 0d 4h 40m 0s | 0w 0d 19h 35m 0s |
| + P1 | 0w 2d 0h 55m 0s | 0w 0d 7h 40m 0s | 0w 2d 8h 35m 0s |
| + P2 | 1w 5d 0h 55m 0s | 0w 2d 7h 40m 0s | 2w 0d 8h 35m 0s |
| + P3 | 4w 0d 6h 55m 0s | 1w 2d 7h 40m 0s | 5w 2d 14h 35m 0s |
| + P4 | 5w 2d 6h 55m 0s | 1w 6d 7h 40m 0s | 7w 1d 14h 35m 0s |
| + P5 (full programme) | 5w 5d 6h 55m 0s | 2w 1d 7h 40m 0s | **7w 6d 14h 35m 0s** |

## 7. Execution rules & FinOps note

- Every slice runs the 8-gate loop; **stop after 3 consecutive failures** (AGENTS §2d),
  log cause in `BUG_FIX_LOG.md`, escalate — no 4th blind fix.
- No mode hopping; ACT in fresh chat from the handoff; PLAN model `qwen/qwen3.6-plus`,
  ACT `deepseek/deepseek-v4.1-flash-1214` (85/12/3 envelope, no frontier escalation).
- Host-bound gates (php/docker/mariadb) are human operator steps; estimates above already
  separate AI vs human time.
- All future work is **code/config** — exclusively Dev/Test; production handover stays human-run.

## 8. Addendum tasks (requested 2026-12-24)

| Task | Est. AI | Est. human |
|---|---|---|
| T-A Web group controls: `cinema_control` bridge + whitelist + CSRF + audit + tests (report 04 B-14) | 0w 0d 8h 0m 0s | 0w 0d 3h 0m 0s |
| T-B GUI docker stack manager (start/stop/restart/delete, all projects; report 04 B-15) | 0w 1d 0h 0m 0s | 0w 0d 3h 0m 0s |
| T-C GUI + operator overlay: clone service definition | 0w 0d 5h 0m 0s | 0w 0d 2h 0m 0s |
| T-D Schema rename slice (`cinehausdb.sql` → `cinehaus_schema.sql`) + reference sweep (B-13) | 0w 0d 4h 0m 0s | 0w 0d 2h 0m 0s |
| **Addendum total** | **0w 1d 17h 0m 0s** | **0w 0d 10h 0m 0s** |

