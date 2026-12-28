# 07 — Documentation Drift Audit (docs/ vs codebase)

> **Wave:** Deepdrift Audit · **Date:** 2026-12-27 · **Baseline:** Rev. 107 (measured) · **Tier:** T3 · **Language:** English.
> **Scope:** compare the documentation set (`docs/`, 662 `.md` files) and root system docs against measured code. No doc edits in this cycle (findings only).
> **Method:** counts re-measured from source on 2026-12-27; only claims contradicted by code are registered; runtime figures stay UNVERIFIED (host gate).

## 1. Documentation corpus (measured)

| Metric | Value |
|---|---|
| `.md` files under `docs/` | **662** |
| Top-level doc folders | `00_PROJECT_TEMPLATES`, `01_project_requirements`, `01_project_topics`, `02_architecture_and_design`, `03_guides`, `04_status_and_history`, `05_openapi`, `adr`, `api_generation`, `archive`, `asset_generation`, `Deepdrift_Chat_Exports`, `Deepdrift_Reports`, `finops`, `flach`, `guidelines`, `legacy`, `operations`, `plans`, `PROJECT_KNOWLEDGE`, `setup`, `workflows` |
| Root system docs | `SYSTEM_OVERVIEW_AND_SITEMAP.md` (161 ln), `DOCKER_AND_INFRASTRUCTURE.md` (164), `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` (174), `INTERFACES_AND_DEPRECATED_AUDIT.md` (104), `FEATURES.md` (225), `README.md` (152), `AGENT.md` (266), `AGENTS.md` (219) |
| Guideline set | 12 files in `docs/architecture/guidelines/` (ARCHITECTURE 130 ln · GUIDELINES 116 · CODING_GUIDELINES 122 · SECURITY_AUDIT · TESTING_AND_QA · LANGUAGE_AND_RBAC_GOVERNANCE · …) |
| Docs > 350 lines | 7 files — all under archive paths (e.g. `docs/project/topics/09_Testing_QA_and_Operations/archive/…/01_PLANUNG_PHASE2_BUNDLE.md` 1,119 ln) → LOW |

## 2. Baseline metric drift (docs claim → measured 2026-12-27)

| Doc + line | Claim | Measured | Sev |
|---|---|---|---|
| `SYSTEM_OVERVIEW_AND_SITEMAP.md:24` | 96 enum routes / 482-line `index.php` | **112** routes / **601** lines | HIGH |
| `SYSTEM_OVERVIEW_AND_SITEMAP.md:25` | 89 tables / 3,616-line schema | **91** tables / **3,654** lines | MEDIUM |
| `SYSTEM_OVERVIEW_AND_SITEMAP.md:26` | API v1 29 labels | 29 ✅ | OK |
| `SYSTEM_OVERVIEW_AND_SITEMAP.md:29` | 38 CLI entries | **48** | MEDIUM |
| `SYSTEM_OVERVIEW_AND_SITEMAP.md:30` | 93 pages · ~85 controllers · ~80 views | **112 / 96 / 121** | MEDIUM |
| `SYSTEM_OVERVIEW_AND_SITEMAP.md:31` | 93 includes | **115** | MEDIUM |
| `SYSTEM_OVERVIEW_AND_SITEMAP.md:32` | 63 container targets | **60** services (`container_registry.json` rev 87) | HIGH |
| `SYSTEM_OVERVIEW_AND_SITEMAP.md:35` | 15 CSS · 15 JS | **31 CSS · 30 JS** | MEDIUM |
| `docs/README.md:4` | "Last updated 2026-12-21 (Rev. 65)" | appended sections run to Rev. 93 only; no Rev. 94–107 (signage/display/craft) | HIGH |
| `docs/README.md:165-168` | 96 routes · 89 tables · 38 sim services · 63 targets | 112 · 91 · (see report 01) · 60 | HIGH |
| `docs/architecture/guidelines/ARCHITECTURE.md:7` | 381 files / 48,851 ln · 117 PHP / 20,902 ln · 48 pages · 23 CLIs | stale (app PHP alone: 66,129 ln, 112 pages, 48 CLIs) | HIGH |
| `docs/architecture/guidelines/ARCHITECTURE.md:25-28` | 48 pages · 20 API routes · 23 CLIs | 112 · 29 v1 labels · 48 | HIGH |
| `docs/architecture/guidelines/ARCHITECTURE.md:72,113` | "41 tables, one file" · "41 tables · 52 routes" (Rev. 53) | 91 tables · 112 routes | HIGH |
| `AGENT.md:41` | schema = "33 tables" | 91 | HIGH |
| `AGENT.md:39` | "23 ops/seed CLIs" | 48 | MEDIUM |
| `AGENT.md:37` | "23 endpoints" (API v1) | 29 labels | MEDIUM |
| `AGENT.md:35,123` | `db()` mysqli shim exists | removed Rev. 45 (`app/db.php:6-10`) | HIGH |
| `AGENT.md:59` | Rev. 86 native **Rust** GUI `dev_and_test/cinema_containercontrol/` (63 services) | **no Rust code** (0 `.rs`, 0 `Cargo.toml`); Python `cinema_containercontrol_py/`; 60 services | CRITICAL |
| `AGENT.md:60` | Rev. 87 Python GUI removed, forwarder only | full Python package present (app.py, main.py, cli.py, …) | HIGH |
| `AGENT.md:58` | 38 simulation services | `docker-compose.sim.yml` 34 top-level keys; 4 mocks + pos_payment_simulator + sim_base dirs | LOW (UNVERIFIED) |
| `AGENT.md:53` (Rev. 53 history) | 52 routes · 41 tables | historic statement — out of date for current reading | LOW |
| `AGENT.md:69` | `test_credentials.md` committed | file **missing** at repo root | MEDIUM |
| `AGENT.md:54` | index `IDX_Reservierung_Status_GeaendertAm` | indexes are lowercase `idx_*` post-rename | LOW |
| `AGENT.md:184-225` (§11 lifecycle) | two-folder lifecycle `docs/00_future_project/` + `docs/project/requirements/` | `docs/00_future_project/` **removed** (archive README says removed before Rev. 65); only `01_project_requirements` exists | HIGH |
| `PROJECT_PROFILE.yaml:102` | inventory `docs/SYSTEM_INVENTORY.md` | file **missing** | MEDIUM |
| `PROJECT_PROFILE.yaml:109` | desktop_client `rust-egui` declared | no Rust code present | HIGH |
| `docs/reference/status_history/current_state.md:1` | "Rev. 85 baseline, 2026-12-24" header; latest row = Rev. 104 | code reaches Rev. 107 (display/signage/craft) | MEDIUM |
| `docs/project/topics/00_OPEN_TOPICS/` | wave folders up to `Rev103_Galerie_IAM_SSO` | Rev. 104/105/107 features have no wave folders | MEDIUM |

## 3. Governance & routing contradictions

| # | Contradiction | Doc A | Doc B | Sev |
|---|---|---|---|---|
| D-01 | Binding-code-style location | `docs/architecture/guidelines/GUIDELINES.md:13-18` ranks `archive/architecture_v2/07_code_style_guide.md` as precedence #2 (binding) and routes to `archive/architecture_v2/…`, `flach/…` throughout §2 | `docs/README.md:10-12` and `docs/archive/README.md:113-127` mark `archive/architecture_v2/`, `flach/`, `legacy/` as **archived/superseded** | HIGH |
| D-02 | File-size ceiling | `AGENTS.md:106,111` — 350-line cap (hard anti-drift rule), also user task rule | `docs/architecture/guidelines/CODING_GUIDELINES.md:61-69` — "page ≤ 600 lines, include ≤ 700 lines" soft limit | MEDIUM |
| D-03 | Requirement lifecycle folders | `AGENT.md:184-225` (§11 two-folder lifecycle) instructs to use `docs/00_future_project/` and `docs/project/requirements/` | `docs/archive/README.md:124-127` — both were removed before Rev. 65; only `project/requirements/` exists today | HIGH |
| D-04 | Data-model pointers | `docs/architecture/guidelines/GUIDELINES.md:27` "DB column/table change → `archive/architecture_v2/02_data_model.md`" | `docs/archive/README.md:137-138` — current ERD moved to `project/topics/03_Database_and_DataModels/01_er_diagram_and_overview.md` | MEDIUM |
| D-05 | Domain count in active hub | `docs/README.md:48` "9 domains" | `docs/project/topics/` actually contains 10 domain folders (`…10_cinemagsys_schema_migration`) plus `00_OPEN_TOPICS`, `99_undievinet` | LOW |
| D-06 | Python tooling version | `docs/architecture/guidelines/ARCHITECTURE.md:17` "Python 3.11+" | CI pins 3.12 (`.github/workflows/ci.yml:45`); venv is 3.14-flavoured (`dev_and_test/cinema_containercontrol_py/.venv/lib/python3.14/…`) | LOW |
| D-07 | Archive links to renamed path | `docs/archive/README.md:135` `kino/api/openapi.yaml` | `kino/` was renamed to `app/` (documented `docs/README.md:28`); current path `app/api/openapi.yaml` | LOW |

## 4. Broken links & missing referenced files (measured)

| Referenced file | Referenced by | Status |
|---|---|---|
| `test_credentials.md` (repo root) | `docs/README.md:131`, `AGENT.md:69`, `docs/README.md:118` | **missing** (an archived 599-line copy exists: `docs/archive/superseded/rev85/credential_stubs/test_credentials.md`) |
| `docs/SYSTEM_INVENTORY.md` | `PROJECT_PROFILE.yaml:102`; `AGENT.md:236` (itself notes the symlink is absent) | **missing** |
| `docs/00_future_project/` | `AGENT.md:190-204` (intake workflow `_New_Topics.md`) | **folder missing** |
| `kino/api/openapi.yaml` | `docs/archive/README.md:135` | stale path (renamed to `app/`) |
| Deepdrift link `reference/deepdrift_reports/01…06` | `docs/reference/status_history/current_state.md:6` | valid for the 2026-12-24 flat set; this cycle adds `Report_27122026/` |

## 5. Documentation sync slice (recommended order)

1. **Tier A (HIGH/CRITICAL, one doc-only slice):** fix Rust-GUI claims (`AGENT.md:59-60`, `PROJECT_PROFILE.yaml:109`, Rev86 wave register), `db()` shim rows (`AGENT.md:35,123`), lifecycle §11 (`AGENT.md:184-225`), `GUIDELINES.md` precedence rows (§3 D-01), baseline counts in `SYSTEM_OVERVIEW_AND_SITEMAP.md:24-35` and `docs/architecture/guidelines/ARCHITECTURE.md:7,25-28,72,113`.
2. **Tier B (MEDIUM):** `docs/README.md` header date + Rev 94–107 rows; `current_state.md` header + Rev 105/107 rows; restore `test_credentials.md` (fictional pointer); add `docs/SYSTEM_INVENTORY.md` or drop the `PROJECT_PROFILE.yaml:102` reference; reconcile size limits (`CODING_GUIDELINES.md:61-69` vs `AGENTS.md:106`).
3. **Tier C (LOW):** archive-path fix (`archive/README.md:135`), domain count note (`docs/README.md:48`), Python version note (`ARCHITECTURE.md:17`), `IDX_…` reference (`AGENT.md:54`).
4. **Guard:** add a `verify_docs_counts` static test (grep route `case` count, table count, API label count) so metric drift fails CI like the existing static suites; run `python3 dev_and_test/tools_dev/code_audit.py` after edits (`docs/architecture/guidelines/GUIDELINES.md:94`).

## 6. Findings register

| ID | Sev | Finding | Evidence | Fix |
|---|---|---|---|---|
| DOC-01 | CRITICAL | Rust GUI documented, no Rust code | `AGENT.md:59-60`; `PROJECT_PROFILE.yaml:109` | sync to as-built or land crate |
| DOC-02 | HIGH | Route/table/CLI/page metric drift across 3 docs | §2 rows (`SYSTEM_OVERVIEW…:24-35`, `ARCHITECTURE.md:7,25-28,72,113`, `docs/README.md:165-168`) | Tier-A sync |
| DOC-03 | HIGH | `db()` shim documented after removal | `AGENT.md:35,123` vs `app/db.php:6-10` | remove mentions |
| DOC-04 | HIGH | GUIDELINES routing table → archived folders | `GUIDELINES.md:13-39` vs `docs/archive/README.md:113-127` | repoint rows |
| DOC-05 | HIGH | §11 lifecycle folder missing | `AGENT.md:184-225`; no `docs/00_future_project/` | rewrite §11 to current single-folder flow |
| DOC-06 | MEDIUM | Missing `test_credentials.md` | `docs/README.md:131`; `AGENT.md:69` | restore pointer file |
| DOC-07 | MEDIUM | Missing `docs/SYSTEM_INVENTORY.md` | `PROJECT_PROFILE.yaml:102` | create or drop reference |
| DOC-08 | MEDIUM | Size-limit conflict 350 vs 600/700 | `AGENTS.md:106,111` vs `CODING_GUIDELINES.md:61-69` | align limits |
| DOC-09 | MEDIUM | `docs/README.md` frozen at Rev. 65 header; missing Rev 94–107 | `docs/README.md:4,152-199` | append sections |
| DOC-10 | MEDIUM | `current_state.md`/open-topics lag Rev 105/107 | `current_state.md:1`; `00_OPEN_TOPICS/` listing | add rows/folders |
| DOC-11 | LOW | Archive stale path `kino/api/openapi.yaml` | `archive/README.md:135` | fix path |
| DOC-12 | LOW | Docs >350 lines (7 files, all archive) | §1 | leave (historical) |
