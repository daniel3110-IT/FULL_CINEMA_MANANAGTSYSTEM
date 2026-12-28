# 01 — Executive Summary, Baseline Compliance & Documentation Sync

> **Wave:** Deepdrift Audit · **Date:** 2026-12-24 · **Baseline:** Rev. 85 · **Tier:** T3 ·
> **Mode:** PLAN audit → ACT docs sync (docs only, zero code/compose/schema edits, zero deletions).
> **Auditor roles:** Lead Software Architect · Lead DevOps Architect · QA & Release Lead ·
> Design/UI-UX Lead · FinOps Lead · Documentation Specialist (`roles/_routing_matrix.md` §4).

## 1. Executive summary

1. The system is **substantially implemented and coherent**: 96 routes, 89 tables, three API
   surfaces (v1/v2/internal), 63 registered container targets, 38 simulation services, 530
   unittest cases green (Rev. 85 CC report).
2. **Rev. 85 IAM/i18n wave code has landed** (permission union `auth.php:419`, 12 new tables,
   9 new routes, `seed_rev85/` 7 modules, `integration_orchestrator.php` + `includes/sync/`,
   6 local service instances seeded) — but the wave docs still say "ACT pending": the largest
   documentation drift found.
3. **Documentation drift is broad but mechanical**: routes 87→96, tables 77→89, API v1 23→29
   case labels, dev stack "9"→20 services, seed chain "5"→10, i18n "admin stays German"→bilingual,
   broken links (`99_Unsort`→`99_undievinet`, `01_project_open_topics`→`01_project_topics`,
   missing `docs/SYSTEM_INVENTORY.md`, missing root `roles/`, missing `02_saas_multi_tenancy.md`).
4. **One real infrastructure defect:** `dev_and_test/docker_containers/docker-compose.yml:439`
   builds `pos-simulator` from a non-existent path → `--profile sim up` fails to build.
5. **Public-mode allowlist gaps:** `app_mode.php` public list lacks `fanshop`, `api_rev85`,
   `sso`, `sso_callback` — the 5-container split cannot serve the fan-shop/search APIs.
6. **The simulation fleet is 38 services, not ~50** (33 `sim_base` fleet + pos-simulator +
   4 host mocks) — all 33 fleet containers are identical generic counters without domain
   behaviour. Consolidation blueprint: **38 → 6 `fcms-sim-*` containers** (−84 % containers,
   ≈ −73 % RAM) with worker/feature/UI upgrade spec.
7. **Production readiness** requires the clean-install path (`install_clean.php`), secret
   rotation (dev defaults exist) and the human-only handover boundary.
8. **No files were deleted**; legacy/archive candidates are inventoried for manual review.

## 2. Baseline — claimed vs measured (2026-12-24)

| Fact | Claimed in docs | Measured | Status |
|---|---|---|---|
| Enum routes | 87 (Rev. 84) | **96** | docs corrected |
| DB tables | 77 | **89** | docs corrected |
| REST API v1 endpoints | 23 | **29 case labels** | docs corrected |
| Dev stack services | 9 | **20** (+5 apps, +33 sims, +3 quick) | docs corrected |
| `seed_all.php` chain | 5 | **10 seeders** (+synthetic) | docs corrected |
| Container targets | 63 | 63 | ✅ |
| Simulation services | "~50" (prompt) / 32 (Rev. 71) | **38** | measured truth recorded |
| Tests | 530 green | 530 (CC report) + smoke 47/49 | ✅ (2 known seat-data deviations) |
| Multi-tenancy | several docs | removed Rev. 57 (single-tenant) | docs reframed |

## 3. Wave / baseline compliance

| Wave | Evidence in repo | Verdict |
|---|---|---|
| Rev. 83 (luxury UI, DB isolation, 5-container split) | compose.apps, app_mode, data_gateway, ADRs, slice plan | ✅ implemented; S16 lockdown transitional |
| Rev. 84 (CineHouse expansion: gastronomy/bar/payroll/modes) | routes, tables, `09_COMPLETION_REPORT.md` | ✅ implemented |
| Rev. 85 ContainerControl standalone | `cinema_containercontrol/` (26 files), `03_completion_report.md`, 530 tests green | ✅ completed |
| Rev. 85 IAM/i18n/multi-instance hub | tables, routes, `seed_rev85/`, union engine, orchestrator | 🟡 **code landed; docs/handoff stale** |
| Open topics OT-001…005 (Rev. 65) | `OPEN_TOPICS_STATUS.md` | ✅ all DONE |
| Two-mode init (Rev. 70) | `install_clean.php`, `database/seeds/dev_test/` | ✅ implemented |

## 4. Open-topics gap analysis

| Gap | Evidence | Impact | Where addressed |
|---|---|---|---|
| Rev. 85 docs not synced | handoff checklist unchecked, README says Rev. 84 | planning depends on false status | Docs (this audit) |
| S16 data-gateway lockdown | `CINEHAUS_DATA_MODE=direct` in all compose files | UI containers hold DB creds in prod (transitional) | Report 02/04 |
| Dual registries | 55 legacy vs 63 registry v2 | wrong Sim Deck telemetry | Report 03/04 |
| Sim consolidation not started | 33 identical generic sims | ~770 MB idle RAM, port sprawl | Report 03 |
| Public-mode allowlist gaps | `app_mode.php` lists | fanshop/API unreachable in public container | Report 04 |
| Over-length files | 17 md ≥350 ln, ~24 code files | anti-drift cap violated | Report 04 + this audit |
| pos-simulator build path | compose:439 | sim profile build fails | Report 04 |

## 5. Documentation sync performed in this audit

- **New deliverables (10 + 1 export):** 4 root docs, 6 reports (this folder), 1 chat export.
- **Updated existing docs (Tier 1):** per-file changelog in
  `docs/reference/deepdrift_exports/Chat_Export_2026-12-24_Deepdrift_Audit_Rev85.md` (facts corrected, broken
  links repaired, over-length active docs condensed <350 lines; archives exempt, untouched).
- **No deletions, no code edits, no Git writes** (project `AGENT.md` §11c).

## 6. Risk register (top)

| # | Risk | Sev | Mitigation |
|---|---|---|---|
| R1 | Prod deploy with dev-default ERP/IN secrets | High | rotate in `.env.prod` (ops guide §5) |
| R2 | UI containers keep DB creds (S16 open) | Med | finish gateway wave; compose note until then |
| R3 | Sim fleet resource cost + no domain behaviour | Med | consolidation report 03 |
| R4 | Doc drift recurs (570 archive files, large stale docs) | Med | archive-exempt policy + link check in gates |
| R5 | Dual registry misleads ops | Med | unify on `container_registry.json` |
| R6 | 2 smoke seat-data deviations | Low | client decision (do not "fix") |

## 7. Recommended next actions (ordered)

1. Fix pos-simulator build path + public allowlist (report 04, P0; ~4 h).
2. Unify registries; wire web Sim Deck to registry v2 (report 04, P1).
3. Execute migration M0–M6 for `fcms-sim-*` consolidation (report 03).
4. Run Rev. 85 docs/ADR sync (doc side done in this audit; code tests remain).
5. Continue S16 data-gateway rollout; prod handover with rotated secrets.

