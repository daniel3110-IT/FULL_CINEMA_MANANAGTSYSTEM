# Chat Export — Deepdrift Audit 2026-12-24 (Rev. 85 Baseline)

> **Session export & changelog.** Two-mode session: PLAN (`qwen/qwen3.6-plus`) produced the
> audit + blueprint, approved by the user (ask_question, 2026-12-24: plan as-is, `fcms-sim-*`
> names, condense over-length active docs in place, archives exempt, measured counts).
> ACT (`deepseek/deepseek-v4.1-flash-1214`) executed the docs-only plan. Fresh-chat handoff, no
> mode hopping; **no code/compose/schema edits, zero deletions, no Git writes, no prod contact**.

## 1. Deliverables delivered (10 new `.md` + this export)

| Path | Content |
|---|---|
| `SYSTEM_OVERVIEW_AND_SITEMAP.md` (root) | modules, 96-route sitemap, feature status, workflows |
| `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` (root) | Test/Dev/Prod modes, data map, purge/reseed, prod-ready checklist |
| `DOCKER_AND_INFRASTRUCTURE.md` (root) | 63 targets, 38 sim services, 38→6 blueprint, ports/defects |
| `INTERFACES_AND_DEPRECATED_AUDIT.md` (root) | API/interface map, non-destructive legacy inventory, broken paths |
| `docs/reference/deepdrift_reports/01_Executive_Summary_Baseline_and_DocSync.md` | baseline vs measured, compliance, gap analysis |
| `docs/reference/deepdrift_reports/02_Architecture_and_TechStack_Evaluation.md` | architecture & stack verdicts |
| `docs/reference/deepdrift_reports/03_50_Simulation_Containers_Consolidation_Naming_and_Features.md` | full 1:1 mapping, `fcms-sim-*`, M0–M6 |
| `docs/reference/deepdrift_reports/04_Bugs_Errors_and_Performance_Optimization.md` | 12 bug/security findings + perf plan |
| `docs/reference/deepdrift_reports/05_Detailed_UI_UX_Pages_Simulations_and_Feature_Enhancements.md` | per-page UI/UX + Unified Sim Control Center spec |
| `docs/reference/deepdrift_reports/06_Testing_Granular_Timeline_and_Action_Plan.md` | QA plan + W/D/H/M/S timelines |
| `docs/reference/deepdrift_exports/Chat_Export_2026-12-24_Deepdrift_Audit_Rev85.md` | this file |

## 2. Key audit findings (measured 2026-12-24)

- **Baseline:** 96 enum routes · 89 tables · API v1 29 labels · v2 21+ routes · internal 12 GET ·
  38 CLI · 63 container targets · **38 simulation services** · 530 unittest green (smoke 47/49,
  2 known seat-data deviations = client decision).
- **Drift corrected:** routes 87→96, tables 77→89, API 23→29, dev stack 9→20 services, seed chain
  5→10, i18n "admin German"→bilingual, Rev. 85 handoff "pending"→landed.
- **Bugs (report 04):** B-01 pos-simulator build path broken (`compose.yml:439`); B-02 public
  app-mode allowlist gaps (`fanshop`, `api_rev85`, `sso`, `sso_callback`); B-03 dual registries
  (55 vs 63); B-04 a11y label mismatch; B-05 `mariadb:11` unpinned; B-06 dev-default ERP/IN
  secrets; B-11 S16 data gateway open (`CINEHAUS_DATA_MODE=direct`); B-12 `.pytest_cache`.
- **Dead/legacy inventory (no deletion):** `admin_containers` (deprecated), legacy GUI shim,
  `docs/archive/flach`, `docs/archive/legacy`, `02_architecture_and_design` (superseded), archive trees,
  superseded rev85 credential stubs — see `INTERFACES_AND_DEPRECATED_AUDIT.md` §2.

## 3. Simulation consolidation (38 → 6 `fcms-sim-*`)

| New container | Port | Absorbs |
|---|---|---|
| `fcms-sim-hardware-av` | :9101 | 6 hardware sims (control, masking, 3D rig, VIP, thermals, CCTV) |
| `fcms-sim-pos-payments` | :9102 (+9090, 8181–8183) | 5 POS devices + pos-simulator + paypal/stripe/credit_card mocks |
| `fcms-sim-gate-access` | :9103 | nfc-tap, gate-turnstile, wallet-pass |
| `fcms-sim-chaos-resilience` | :9104 | webhook-race, overflow-trigger, chaos-engine, split-brain |
| `fcms-sim-foyer-media` | :9105 | foyer 6 + a11y 3 (greta, screenreader, contrast) |
| `fcms-sim-data-finance` | :9106 (+8184, 2525) | sepa, datev, dsfinvk, ticket-bot, floor-staff, timelapse, mail |

Thread-per-sim worker pool + `SimRegistry`, path routing `/s/<name>/…`, `/metrics` endpoint,
compat ports during migration; est. −84 % containers, ≈ −73 % RAM. Migration M0–M6 (report 03 §6).

## 4. Feature / UI / data-reset summaries (pointers)

- **UI/UX + Unified Simulation Control Center spec:** report 05 (§3–§6); global UX items 1–15.
- **Dev/Test/Prod data map & prod-ready reset** (single-tenant; Customers/Halls/Seats/Movies/
  Groups in dependency order; purge procedures): `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`
  §2–§5.
- **Timeline totals:** ACT docs audit = 0w 0d 10h 40m 0s AI + 0w 0d 3h 40m 0s human;
  full P0–P5 programme = 7w 6d 14h 35m 0s cumulative (report 06 §6).

## 5. Existing files updated — changelog (targeted diffs, docs-only)

| # | File | Change |
|---|---|---|
| 1 | `README.md` | revision waves → Rev. 85; tree (20-service dev stack, sim fleet, ContainerControl); `roles/` row fixed; i18n bilingual row; `99_undievinet` link; root-doc + Deepdrift links; Rev. 84 count line updated; new Rev. 85 section |
| 2 | `AGENT.md` | tracker path fixed (`01_project_topics`); apps-compose path; new Rev. 85 measured facts; SYSTEM_INVENTORY pointer corrected |
| 3 | `docs/README.md` | `99_undievinet` links; new rows (Deepdrift + root docs); Rev. 85 additions |
| 4 | `docs/project/topics/README.md` | last-updated; multi-tenancy note replaces broken link; `99_undievinet`; Rev. 85 IAM register section |
| 5 | `docs/project/topics/OPEN_TOPICS_STATUS.md` | §2 status snapshot (Rev. 83–85 + Deepdrift) |
| 6 | `docs/project/topics/IMPLEMENTATION_STATUS.md` | §10 pointer appended |
| 7 | `…/Rev85_CineHaus_IAM_i18n_Integration/09_HANDOFF_CHECKLIST.md` | ACT status + docs-sync recorded |
| 8 | `…/08_DevOps…/01_infrastructure_and_containers.md` | db internal-only; sim fleet / apps / quickdev rows; pos-simulator defect note |
| 9 | `dev_and_test/README.md` | tree (20 services, sim_base, ContainerControl); sim-fleet + GUI commands; B-01 note |
| 10 | `database/seeds/dev_test/README.md` | §5 orchestrators (massive, rev85, sim_test_data) + docblock note |
| 11 | `docs/reference/deepdrift_reports/README.md` | §2b flat audit set (2026-12-24) |
| 12 | `docs/reference/finops/ledger.md` | Deepdrift ledger note |
| 13 | `docs/reference/status_history/current_state.md` | **rewritten 1076 → 78 lines** (Rev. 85 snapshot) |
| 14 | `docs/architecture/guidelines/SYSTEM_INFRASTRUCTURE.md` | condensed **638 → 281**; stale "32 tables" replaced |
| 15 | `docs/architecture/guidelines/DESIGN_SYSTEM.md` | condensed **500 → 335** |
| 16 | `docs/architecture/guidelines/CODE_GUIDELINES.md` | condensed **419 → 323** |
| 17 | `docs/guides/03_guides/GUIDE_Test_Environment.md` | condensed **608 → 180** |
| 18 | `docs/reference/status_history/development_history.md` | condensed **398 → 328** (+Rev. 85 entry) |
| 19 | `…/09_Testing…/04_implementation_status_tracker.md` | condensed **465 → 333** |
| 20 | `docs/project/topics/_New_Topics.md` | condensed **361 → 348** |
| 21 | `…/01_Vision…/05_topic_intake_queue.md` | condensed **373 → 272** |
| 22 | `docs/archive/architecture_v2/02_data_model.md` | condensed **413 → 198** (+89-tables note) |
| 23 | `docs/reference/deepdrift_reports/01_Executive_Summary_Baseline_and_DocSync.md` | export filename reference aligned |

**Tier 2:** remaining active docs scanned via stale-string grep — hits only in archives / wave
registers where old numbers are historical; no further edits required. **Archives/templates
(~570 files) untouched by design.**

## 6. Proposed code / infra fixes (NOT executed — future ACT slices)

- **P0 (≈0w 0d 4h 15m 0s):** B-01 compose:439 build path · B-02 `app_mode.php` allowlists +
  static test · B-05 pin `mariadb:11.4`.
- **P1 (≈0w 1d 4h):** B-03 registry unification (Sim Deck → registry v2) · B-04 labels ·
  B-08 `seed_all.php` docblock.
- **P2 (per-module slices):** B-11 S16 data gateway · S-01 preflight hardening · performance
  table (report 04 §4).
- **P3 (≈2w 1d 6h):** simulation consolidation M0–M6 (report 03 §6).
- **P4 (≈1w 2d):** Unified Simulation Control Center + UX pass (report 05).
- **P5 (≈0w 3d):** prod hardening & checksummed handover.
- Full weeks/days/hours/minutes/seconds breakdown: report 06 §5–§6.

## 7. Verification of this session

- New deliverables: **10 `.md` + 1 export** (cap respected); every created/updated `.md`
  **< 350 lines** (max 348).
- **Zero deletions** — only M/?? entries in `git status`; no code/compose/schema edits;
  no Git writes.
- Condensations executed via guard-checked Python range replacements (all 9 guards passed).
- Terminal note: VS Code shell integration was unreliable → all command output captured via
  `/tmp` logs; runtime/host gates (php/docker/mariadb) remain operator steps.

## 8. Handoff — recommended next chat (PLAN, fresh thread)

1. Read `AGENT.md` + `AGENTS.md`, then `docs/reference/deepdrift_reports/04` (P0 fixes) and `06` (§5).
2. Plan the **P0 bug-fix slice** (4 small edits + tests) — or start **P3 M1** (multi-sim server).
3. Keep: Dev/Test only · no Git writes · secrets only `.env` · 8-gate slice loop.

## 9. Addendum (2026-12-24, same session): management-control specs documented

- `DOCKER_AND_INFRASTRUCTURE.md` §8: web admin start/stop per simulation group (dev-only bridge,
  whitelist, CSRF, audit), GUI docker-stack start/stop/restart/delete + clone for all compose
  projects, schema rename plan (`cinehausdb.sql` → `cinehaus_schema.sql`, decision open).
- `docs/reference/deepdrift_reports/05` §10: UI spec for group controls, launcher tiles, stack manager, clone.
- `docs/reference/deepdrift_reports/04` §7: planned refactors B-13 (schema rename), B-14 (web group
  start/stop), B-15 (GUI stack delete/clone).
- `docs/reference/deepdrift_reports/06` §8: addendum tasks T-A…T-D — total **0w 1d 17h 0m 0s AI** +
  **0w 0d 10h 0m 0s human**.
- Still docs-only: no compose/code/schema renames, no deletions; the rename and the two control
  features remain explicit future ACT slices.
- **Observed during addendum (2026-12-24):** `cinema_containercontrol_gui.py` threw a Tkinter
  callback exception in `customtkinter`'s `scaling_tracker.check_dpi_scaling`
  (`window.state()` on a destroyed window) on this workstation (Python 3.14) — recorded as
  report 04 **B-16** with fix strategy.

