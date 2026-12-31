# CINEHAUS — Documentation Hub (Index)

Central entry point for the project documentation. **Language: English only.**
Last updated: 2026-12-29 (**docs-root reorg: ≤ 2 root `.md` + lifecycle folders** — see [`DOCS_REPORT.md`](reference/DOCS_REPORT.md)).

Project overview & quickstart: [`../README.md`](../README.md) ·
Agent cheat sheet: [`../AGENT.md`](../AGENT.md)

> **Single source of truth for active work:** [`project/topics/`](project_planning/topics).
> Older hubs were consolidated into the 9-domain structure; legacy folders live
> under [`archive/`](archive/README.md) — reference only.

---

## 0. Structure (updated 2026-12-29 — lifecycle folders + ≤ 2 root .md rule)

> **Root rule:** `docs/` root holds ≤ 2 `.md` files — `README.md` (this index) + `PROJECT_CHARTER.md` only.
> **Lifecycle:** active work lives in `planning/` · `features/` · `processes/` · `design/`;
> **finished features move to `completed/`** immediately (`AGENT.md` §13 · `AGENTS.md` §2i).

| Directory | Content |
|---|---|
| [`planning/`](planning/) | lifecycle (active) — upcoming work, wave registers, open topics (hub: `project/topics/`) |
| [`features/`](features/README.md) | lifecycle (active) — feature specifications in progress |
| [`processes/`](processes/README.md) | lifecycle (active) — `PIPELINE_SPEC.md` · `API_ROUTING_MATRIX.md` |
| [`design/`](design/README.md) | lifecycle (active) — design system, UI specs, `MOCKUP_AND_UI_DESIGN_PLAN.md` |
| [`completed/`](completed/README.md) | lifecycle (completed) — finished requirements (`requirements/` — 6 folders) |
| [`guides/`](guides/README.md) | all how-to guides — `setup/` · `operations/` (production, AI-free) · `03_guides/` |
| [`architecture/`](architecture/README.md) | updated architecture · coding guidelines · agent routing · `guidelines/` · `adr/` · `knowledge/` |
| [`project/`](project_planning/README.md) | active hub — `topics/` (9 domains + wave registers) · `requirements/` |
| [`reference/`](reference/README.md) | `status_history/` · `finops/` · `deepdrift_reports/` · `deepdrift_exports/` · `openapi/` · `workflows/` |
| [`templates/`](templates/00_README.md) | requirement-lifecycle templates (formerly `00_PROJECT_TEMPLATES/`) |
| [`toolbox/`](toolbox/README.md) | ENV_SETUP template + **free generators** (`generators/`) + **asset pipelines** (`pipelines/`) + **scripts** (`scripts/`) |
| [`toolbox/scripts/`](toolbox/scripts/README.md) | template copies of repo `scripts/` — Dev/Test one-command helpers · production preflight · Dolibarr gastroseeders · asset pipeline scripts |
| [`AUDIT/`](AUDIT/README.md) | reusable audit & screenshot playbook, deep-code checklist, report templates |
| [`archive/`](archive/README.md) | superseded — `legacy/` · `flach/` · `architecture_v2/` (reference only) |

**UI mockups:** `mockups/README.md` (not present in this snapshot) — inspect before any UI/frontend work
(naming, screen inventory, breakpoints, design-to-code mapping). Simulation budget (≤ 15 containers):
[`design/MOCKUP_AND_UI_DESIGN_PLAN.md`](design/MOCKUP_AND_UI_DESIGN_PLAN.md) §4.

**Highlights:** free generators → [`toolbox/generators/README.md`](toolbox/generators/README.md) ·
asset pipelines → [`toolbox/pipelines/README.md`](toolbox/pipelines/README.md) ·
audit & screenshot playbook → [`AUDIT/README.md`](AUDIT/README.md) ·
audit report → [`DOCS_REPORT.md`](reference/DOCS_REPORT.md) ·
updated architecture → [`architecture/high-level-architecture.md`](architecture/high-level-architecture.md).

---

## 1. Where to start

| Need | Read |
|---|---|
| Documentation audit report (2026-12-28) | [`DOCS_REPORT.md`](reference/DOCS_REPORT.md) |
| Free generator tools (15 tools index) | [`toolbox/generators/README.md`](toolbox/generators/README.md) |
| Asset pipelines (ComfyUI + fallbacks) | [`toolbox/pipelines/README.md`](toolbox/pipelines/README.md) |
| Media Studio module (Rev. 108 — presets, editing, inpaint, external tools) | [`toolbox/pipelines/media-studio.md`](toolbox/pipelines/media-studio.md) |
| AI Media Generation Toolbox (Rev. 112 — config popup, cinema presets, budget, status) | [`toolbox/ai_toolbox/README.md`](toolbox/ai_toolbox/README.md) · guide: [`toolbox/ai_toolbox/GUIDE.md`](toolbox/ai_toolbox/GUIDE.md) |
| Site & facility (master plan, rooms, LDAP, plans) — now under `docs/reference/` | [`site_and_facility/README.md`](reference/site_and_facility/README.md) |
| Media generation & asset sorting guide (AI toolbox workflow, naming, relocation rules) | [`reference/MEDIA_GENERATION_GUIDE.md`](reference/MEDIA_GENERATION_GUIDE.md) |
| Interactive map specification (Rev. 109–112 — architecture, 86-room coordinates on 10 floors, safety layers, display/kiosk UX, implemented vanilla code & DB structure, public transport sim container architecture) | [`interactive_map/01_architecture_and_ui_plan.md`](interactive_map/01_architecture_and_ui_plan.md) · [`interactive_map/05_code_and_database_structure.md`](interactive_map/05_code_and_database_structure.md) · [`interactive_map/06_bus_sim_container_architecture.md`](interactive_map/06_bus_sim_container_architecture.md) · originals: [`interactive_map/originals/README.md`](interactive_map/originals/README.md) · vanilla module notes: [`interactive_map/prototype/README.md`](interactive_map/prototype/README.md) |
| Audit & screenshot playbook (reusable) | [`AUDIT/README.md`](AUDIT/README.md) |
| Updated architecture (Rev. 97+) | [`architecture/high-level-architecture.md`](architecture/high-level-architecture.md) |
| Project overview, stack, quickstart | [`../README.md`](../README.md) |
| Feature catalogue (grouped: features · simulation fleet · Dev/Test · production) | [`../FEATURES.md`](../FEATURES.md) |
| Agent behaviour contract & rules | [`../AGENT.md`](../AGENT.md) |
| Active work hub (planning, slices, status) | [`project/topics/README.md`](project_planning/topics/README.md) |
| Implementation status tracker | [`project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md`](project_planning/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md) |
| Dev/Test setup (clean database) | [`guides/setup/quick_start.md`](guides/setup/quick_start.md) |
| Dev/Test setup (seed dataset) | [`guides/setup/seed_dev_test.md`](guides/setup/seed_dev_test.md) |
| Media & test assets: Production-clean vs. Dev/Test-seeded | [`guides/setup/media_assets.md`](guides/setup/media_assets.md) |
| Local admin & offline access (production without LDAP) | [`guides/setup/local_admin_offline_access.md`](guides/setup/local_admin_offline_access.md) |
| Latest audit & cleanup report (2026-12-21, `kino/`→`app/`, seeds, Docker) | [`project/topics/99_undievinet/AUDIT_AND_CLEANUP_REPORT.md`](project_planning/topics/99_undievinet/AUDIT_AND_CLEANUP_REPORT.md) |
| Asset separation & docs rename report (Rev. 66, 2026-12-21) | [`project/topics/99_undievinet/AUDIT_AND_ASSET_MIGRATION_REPORT.md`](project_planning/topics/99_undievinet/AUDIT_AND_ASSET_MIGRATION_REPORT.md) |
| Deepdrift audit 2026-12-24 (baseline Rev. 85, 6 reports) | [`reference/deepdrift_reports/`](reference/deepdrift_reports) · export: [`reference/deepdrift_exports/`](reference/deepdrift_exports) |
| Root system docs (Deepdrift 2026-12-24) | [`../SYSTEM_OVERVIEW_AND_SITEMAP.md`](reference/SYSTEM_OVERVIEW_AND_SITEMAP.md) · [`../DOCKER_AND_INFRASTRUCTURE.md`](../DOCKER_AND_INFRASTRUCTURE.md) · [`../SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`](guides/operations/SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md) · [`../INTERFACES_AND_DEPRECATED_AUDIT.md`](reference/INTERFACES_AND_DEPRECATED_AUDIT.md) |
| Production deployment (AI-free runbook) | [`guides/operations/production_runbook.md`](guides/operations/production_runbook.md) |
| Production 5-container Docker stack (Rev. 83, human-run) | [`guides/operations/prod_5container_deploy.md`](guides/operations/prod_5container_deploy.md) |
| Safe production updates | [`guides/operations/safe_updates.md`](guides/operations/safe_updates.md) |
| Backup & recovery | [`guides/operations/backup_recovery.md`](guides/operations/backup_recovery.md) |
| FinOps ledger & effort report | [`reference/finops/ledger.md`](reference/finops/ledger.md) · `effort_estimate_ai_vs_developers.md` (not present in this snapshot) |
| Management Center redesign & SSO audit (Rev. 92) | [`project/requirements/requirement_mgmt_center_redesign/`](project_planning/requirements/requirement_mgmt_center_redesign) |
| Website-Admin RBAC docs alignment + main test account seed (Rev. 93) | [`completed/requirements/requirement_webadmin_rbac_and_main_test_account/`](completed/requirements/requirement_webadmin_rbac_and_main_test_account) |
| Full-stack fix & UI overhaul: SSO, POS cash, 1-year schedule, accordion nav (Rev. 97) | [`completed/requirements/requirement_rev97_fullstack_pos_infra_schedule_ui/`](completed/requirements/requirement_rev97_fullstack_pos_infra_schedule_ui) |
| Cinema asset generation pipeline: ComfyUI / PhotoCraft / VectorCraft / PDFCraft (Rev. 99) | [`toolbox/pipelines/comfyui-asset-spec.md`](toolbox/pipelines/comfyui-asset-spec.md) |
| Asset generation routes, fallbacks & ComfyUI recovery (Rev. 99) | [`toolbox/pipelines/README.md`](toolbox/pipelines/README.md) |
| 2D vector floor plan & interactive seat-map blueprint spec (Rev. 104) | [`archive/architecture_v2/09_vector_floorplan_spec/README.md`](archive/architecture_v2/09_vector_floorplan_spec/README.md) |
| Gastronomie Management Control Center (Rev. 120, F-035 — module `restaurant`, KDS/inventory/POS handoff) | [`features/rev120-gastronomy-management/README.md`](features/rev120-gastronomy-management/README.md) |
| Gastronomie Management refinements + Dev/Test simulation (Rev. 121, F-036) | [`features/rev121-gastro-refinements/README.md`](features/rev121-gastro-refinements/README.md) |
| Dynamic Hall & Venue Management (Rev. F069, P1) + F-039/F-036 wiring | [`completed/requirements/requirement_rev123_hall_venue_management/completion_report.md`](completed/requirements/requirement_rev123_hall_venue_management/completion_report.md) |

---

## 2. Documentation tree

### 2.1 Active hub — `project/topics/` (English, 9 domains)

| Domain | Content |
|---|---|
| [`01_Vision_and_Concept/`](project_planning/topics/01_Vision_and_Concept) | vision, business model, personas, roadmap, intake queue, active tasks |
| [`02_Architecture_and_SystemDesign/`](project_planning/topics/02_Architecture_and_SystemDesign) | C4 overview, tech stack & ADRs, slice blueprints |
| [`03_Database_and_DataModels/`](project_planning/topics/03_Database_and_DataModels) | ERD, core schemas, tenant isolation & indexing |
| [`04_Backend_and_API/`](project_planning/topics/04_Backend_and_API) | API guidelines, auth & RBAC, endpoint specs, webhooks |
| [`05_Frontend_and_UI_UX/`](project_planning/topics/05_Frontend_and_UI_UX) | UI architecture, wireframes, design system & theming |
| [`06_AI_and_Automation/`](project_planning/topics/06_AI_and_Automation) | AI use cases, dynamic pricing, assistant prompts |
| [`07_Cinema_Domain_and_Features/`](project_planning/topics/07_Cinema_Domain_and_Features) | ticketing & seat engine, screening programming, POS & concessions, hardware |
| [`08_DevOps_Security_and_Deployment/`](project_planning/topics/08_DevOps_Security_and_Deployment) | infrastructure, CI/CD, security & GDPR |
| [`09_Testing_QA_and_Operations/`](project_planning/topics/09_Testing_QA_and_Operations) | testing strategy, QA checklist, runbooks, implementation tracker |

Top-level documents: [`_New_Topics.md`](project_planning/topics/_New_Topics.md) (wave spec) ·
[`Open_New_Topics.md`](project_planning/topics/Open_New_Topics.md) (task checklist) ·
[`IMPLEMENTATION_STATUS.md`](project_planning/topics/IMPLEMENTATION_STATUS.md) (wave status) ·
[`_project-templates/`](project_planning/topics/_project-templates) (wave templates).
Rev. 71 planning specs: [`00_OPEN_TOPICS/00_EXECUTION_PLAN.md`](project_planning/topics/00_OPEN_TOPICS/00_EXECUTION_PLAN.md)
— Cinema Control Center, RBAC/LDAP, massive seed engine, simulator mesh, Nextcloud/ERP, Control GUI
(open-topics index, specs pending Act Mode).
**Rev. 83 wave (unified luxury UI/UX · MariaDB isolation · 5-container split):**
[`00_OPEN_TOPICS/Rev83_Unified_Luxury/00_EXECUTION_PLAN.md`](project_planning/topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/00_EXECUTION_PLAN.md)
— audit report · design-system spec · target architecture · slice plan · ADRs · database strategy · auth domains.
**Rev. 87 wave (stack · auth · routing · ContainerControl remediation):**
[`00_OPEN_TOPICS/Rev87_Remediation/00_EXECUTION_PLAN.md`](project_planning/topics/00_OPEN_TOPICS/Rev87_Remediation/00_EXECUTION_PLAN.md)
— .env/compose fix · Authentik startup fix · LDAP-only staff · unified login (no SSO button) · split-stack :8081/:8098/:8099/:8100 · Rust GUI scale & legacy cleanup.
**Rev. 91 wave (cinemagsys rename · English schema · `members` table):**
[`10_cinemagsys_schema_migration/01_cinemagsys_database_and_container_setup.md`](project_planning/topics/10_cinemagsys_schema_migration/01_cinemagsys_database_and_container_setup.md)
— database `cinemagsys` (was `cinodamenDB`), `cinemagsys-*` containers/volumes/network, `Benutzer`→`members` · full old→new mapping:
[`10_cinemagsys_schema_migration/02_schema_mapping_german_to_english.md`](project_planning/topics/10_cinemagsys_schema_migration/02_schema_mapping_german_to_english.md).

### 2.2 Guides — `guides/` (setup & operations)

| Folder | Content |
|---|---|
| [`guides/setup/`](guides/setup) | Dev/Test environment: clean setup, seed dataset, media assets (Rev. 66), troubleshooting |
| [`guides/operations/`](guides/operations) | Production: deployment runbook, initial configuration, safe updates, backup & recovery |
| [`guides/03_guides/`](guides/03_guides) | legacy platform guides: test environ, production, LDAP auth, Stalwart mail, system deps |

### 2.3 Reference & governance

| Path | Content |
|---|---|
| [`architecture/guidelines/`](architecture/guidelines) | agent routing, coding rules, architecture, prompt templates, design system, infrastructure, language & RBAC governance, security audit, testing & QA |
| [`guides/03_guides/`](guides/03_guides) | test-environment guide, production guide, LDAP auth, Stalwart mail, system dependencies |
| [`reference/status_history/`](reference/status_history) | current state, development history, change system, effort estimate, SaaS outlook |
| [`reference/openapi/`](reference/openapi) | `cinehaus-api-v2.yaml` (OpenAPI 3.1.0, target structure) |
| [`reference/finops/`](reference/finops) | `ledger.md` — single budget source (caps, model routing, usage ledger) |
| [`templates/_project-templates/`](templates/_project-templates) | template suite for new projects (AGENTS.md, blueprints, roles, skills, workflows) |
| [`templates/`](templates) | global requirement-lifecycle templates |

### 2.4 Archive (superseded — kept for reference)

| Path | Content |
|---|---|
| [`archive/`](archive/README.md) | archive index: old architecture docs, old requirements/backlog, audit-fix programme |
| [`archive/flach/`](archive/flach) | Rev. 32 standardisation suite (English, 12 files) — historical reference |
| [`archive/legacy/`](archive/legacy) | old school project docs (`PLAN.md`, `LOADSHEET.md`, `UI_MODERNIZATION.md`), intentionally unmaintained |
| [`archive/architecture_v2/`](archive/architecture_v2) | superseded architecture docs (formerly `archive/architecture_v2/`) |

### 2.5 Toolbox & assets (former environments/, 2026-12-28)

| Path | Content |
|---|---|
| [`toolbox/`](toolbox/README.md) | ENV_SETUP template + **free generator tools hub** ([`generators/README.md`](toolbox/generators/README.md)) + ComfyUI asset pipelines |
| [`toolbox/generators/avatars-realistic.md`](toolbox/generators/avatars-realistic.md) | realistic staff/customer portraits (ThisPersonDoesNotExist) |
| [`toolbox/generators/characters-stylized.md`](toolbox/generators/characters-stylized.md) | stylized characters & cinema mascots (Perchance) |
| [`toolbox/generators/icons-favicons.md`](toolbox/generators/icons-favicons.md) | icons & favicons (Favicon.io · Flaticon · Noun Project) |
| [`toolbox/generators/typography-fonts.md`](toolbox/generators/typography-fonts.md) | web fonts (Font Squirrel) |
| [`toolbox/generators/photography-stock.md`](toolbox/generators/photography-stock.md) | stock photos (Unsplash DE) |
| [`toolbox/generators/fake-identities.md`](toolbox/generators/fake-identities.md) | fake identities & German documents (Dev/Test) |
| [`toolbox/generators/employment-certificates.md`](toolbox/generators/employment-certificates.md) | employment certificates (Dev/Test) |
| [`toolbox/generators/legal-pages.md`](toolbox/generators/legal-pages.md) | Impressum generator |
| [`toolbox/generators/placeholder-text.md`](toolbox/generators/placeholder-text.md) | Lorem Ipsum DE |
| [`toolbox/generators/public-apis.md`](toolbox/generators/public-apis.md) | public API discovery |
| [`toolbox/generators/nextcloud-test-data.md`](toolbox/generators/nextcloud-test-data.md) | Nextcloud test-data simulation — Word/Excel/PPT/EML company scenario (recipe + scripts) |
| [`toolbox/generators/universal-simulation.md`](toolbox/generators/universal-simulation.md) | universal simulation architecture — 1 data core (`simulation_welt.json`) + adapters (CSV · Nextcloud · Dolibarr REST) |
| [`toolbox/generators/universal-all-in-one.md`](toolbox/generators/universal-all-in-one.md) | all-in-one simulation — project profiles · SQLite/SQL/NoSQL · PNG icons · PDF + XRechnung XML · Word/Excel/EML · FastAPI `--serve` |
| [`toolbox/pipelines/README.md`](toolbox/pipelines/README.md) | asset routes A–E, decision tree (Rev. 99) |
| [`toolbox/pipelines/comfyui-asset-spec.md`](toolbox/pipelines/comfyui-asset-spec.md) | full ComfyUI asset generation spec (Rev. 99, 242 lines) |
| [`toolbox/pipelines/comfyui-pipeline.md`](toolbox/pipelines/comfyui-pipeline.md) | condensed agent-facing ComfyUI pipeline summary |
| [`toolbox/pipelines/fallback-routes.md`](toolbox/pipelines/fallback-routes.md) | PhotoCraft / VectorCraft / PDFCraft / Tier-1 generators |
| [`toolbox/pipelines/comfyui-recovery.md`](toolbox/pipelines/comfyui-recovery.md) | ComfyUI abort, recovery & fast settings |
| [`AUDIT/`](AUDIT/README.md) | reusable audit suite — screenshot playbook, deep-code checklist, report templates (Rev. 115) |

---

## 3. Documentation rules (single source of truth)

- **One topic, one home:** on duplicates the newer, consolidated document wins.
  `project/topics/` is the active hub; older folders are archived.
- **No copies** in subfolders — on rename/move update all references.
- **English only** — German is allowed solely inside quoted UI labels, DB values and seeded data.
- **Dated metrics** — every count/LOC carries a measurement date.
- **Link integrity** — every relative link must resolve; broken links are a defect.
- **Secrets** — never in docs; `../test_credentials.md` is fictional-only by design.
- **Production is AI-free** — deployment runbooks are deterministic, human-executed
  (`guides/operations/`; template: `00_AI_PROJECT_TEMPLATES/blueprints/infrastructure/prod-handover-protocol.md`).

---

## 4. Related root-level files

| File | Content |
|---|---|
| [`../README.md`](../README.md) | English entry point: overview, stack, quickstart |
| [`../FEATURES.md`](../FEATURES.md) | permanent grouped feature catalogue (features · simulation fleet · Dev/Test · production) |
| [`../AGENT.md`](../AGENT.md) | operating rules for AI coding agents |
| `test_credentials.md` (not in repo) | fictional demo/test credentials (pointer to `dev_and_test/credentials/`) |
| [`../.env.example`](../.env.example) | local secrets template (real `.env` is gitignored) |
| [`../dev_and_test/`](../dev_and_test) | centralized dev/test assets (stack, tests, simulators, tooling) |
| [`../LICENSE`](../LICENSE) | MIT |

---

*Updated: 2026-12-28 — documentation audit & restructure: simplified to 8 top-level
directories (guides · architecture · project · reference · templates · toolbox ·
assets · archive), toolbox/ (renamed from environments/) grouped into generators/ +
pipelines/ + scripts/ collections, assets/ tree, ADR index, §5 integrated.
Prior: Rev. 65 (2026-12-21) — English index rewrite, setup/operations structure,
archive consolidation.*












## 5. Revision additions (Rev. 84–93, integrated 2026-12-28)

| Rev. | Key additions (paths relative to `docs/`) |
|---|---|
| 84 | ADR records `adr/` (ADR-Rev84-01…08) · reusable knowledge `PROJECT_KNOWLEDGE/` (modules 01–04) · wave register `project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/` · gastronomy doc `project/topics/07_Cinema_Domain_and_Features/05_gastronomy_bar_lounge.md` · gate `bash dev_and_test/tests/verify_rev84.sh` |
| 85 | wave registers `Rev85_CineHaus_IAM_i18n_Integration/` (10 docs) + `Rev85_ContainerControl_Standalone/` (4 docs) · ADRs `adr/ADR-Rev85-*` · Deepdrift audit 2026-12-24 (`reference/deepdrift_reports/` 6 files + `reference/deepdrift_exports/`) · **measured 2026-12-24: 96 enum routes · 89 tables · 38 simulation services · 63 container targets · 530 unittest green** |
| 88 | Dolibarr gastronomy integration `project/topics/07_Cinema_Domain_and_Features/06_dolibarr_gastro_integration.md` · wave register `Rev88_Gastronomy_Dolibarr/` · unified gastro catalog UI (`app/views/gastro_catalog.php`, `gastronomie.js`) + "Gastronomie" header dropdown |
| 92 | LDAP role consolidation 60 → 16 roles across 6 departments (`ou=groups` removed) · `Rev92_LDAP_Role_Consolidation/` mapping + permission matrix · `../dev_and_test/credentials/01_ldap_accounts.md` |
| 93 | Website-Admin RBAC reflected in docs (ADR-Rev83-02 revised) · main test account seed `Test`/`test@example.org` (Platinum, 999999 points, `dev_and_test/tes_seed/seed_test_data.php`) · `completed/requirements/requirement_webadmin_rbac_and_main_test_account/` |
| 114 | **Device Registration + Display Configurator** — 4 tables (`device_counters`, `devices`, `master_configs`, `display_configs`), public device API (`?seite=api_device_public`), routes `pos` / `api_device_public` / `admin_device_registration` / `admin_display_config`, pairing gate on `/pos` + `/display`, 15 s heartbeat, launcher Sections 1+2: [`features/rev114-device-registration-display-config/overview.md`](features/rev114-device-registration-display-config/overview.md) · [schema](features/rev114-device-registration-display-config/schema.md) · [api](features/rev114-device-registration-display-config/api.md) · [admin guide](features/rev114-device-registration-display-config/admin-guide.md) |
