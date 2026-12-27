# CINEHAUS — Documentation Hub (Index)

Central entry point for the project documentation. **Language: English only.**
Last updated: 2026-12-21 (Rev. 65 — documentation overhaul).

Project overview & quickstart: [`../README.md`](../README.md) ·
Agent cheat sheet: [`../AGENT.md`](../AGENT.md)

> **Single source of truth for active work:** [`01_project_topics/`](01_project_topics/).
> Older hubs were consolidated into the 9-domain structure; the remaining legacy
> folders (`02_architecture_and_design/`, `flach/`, `legacy/`) are archived —
> see [`archive/`](archive/README.md).

---

## 1. Where to start

| Need | Read |
|---|---|
| Project overview, stack, quickstart | [`../README.md`](../README.md) |
| Feature catalogue (grouped: features · simulation fleet · Dev/Test · production) | [`../FEATURES.md`](../FEATURES.md) |
| Agent behaviour contract & rules | [`../AGENT.md`](../AGENT.md) |
| Active work hub (planning, slices, status) | [`01_project_topics/README.md`](01_project_topics/README.md) |
| Implementation status tracker | [`01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md`](01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md) |
| Dev/Test setup (clean database) | [`setup/quick_start.md`](setup/quick_start.md) |
| Dev/Test setup (seed dataset) | [`setup/seed_dev_test.md`](setup/seed_dev_test.md) |
| Media & test assets: Production-clean vs. Dev/Test-seeded | [`setup/media_assets.md`](setup/media_assets.md) |
| Latest audit & cleanup report (2026-12-21, `kino/`→`app/`, seeds, Docker) | [`01_project_topics/99_undievinet/AUDIT_AND_CLEANUP_REPORT.md`](01_project_topics/99_undievinet/AUDIT_AND_CLEANUP_REPORT.md) |
| Asset separation & docs rename report (Rev. 66, 2026-12-21) | [`01_project_topics/99_undievinet/AUDIT_AND_ASSET_MIGRATION_REPORT.md`](01_project_topics/99_undievinet/AUDIT_AND_ASSET_MIGRATION_REPORT.md) |
| Deepdrift audit 2026-12-24 (baseline Rev. 85, 6 reports) | [`Deepdrift_Reports/`](Deepdrift_Reports/) · export: [`Deepdrift_Chat_Exports/`](Deepdrift_Chat_Exports/) |
| Root system docs (Deepdrift 2026-12-24) | [`../SYSTEM_OVERVIEW_AND_SITEMAP.md`](../SYSTEM_OVERVIEW_AND_SITEMAP.md) · [`../DOCKER_AND_INFRASTRUCTURE.md`](../DOCKER_AND_INFRASTRUCTURE.md) · [`../SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`](../SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md) · [`../INTERFACES_AND_DEPRECATED_AUDIT.md`](../INTERFACES_AND_DEPRECATED_AUDIT.md) |
| Production deployment (AI-free runbook) | [`operations/production_runbook.md`](operations/production_runbook.md) |
| Production 5-container Docker stack (Rev. 83, human-run) | [`operations/prod_5container_deploy.md`](operations/prod_5container_deploy.md) |
| Safe production updates | [`operations/safe_updates.md`](operations/safe_updates.md) |
| Backup & recovery | [`operations/backup_recovery.md`](operations/backup_recovery.md) |
| FinOps ledger & effort report | [`finops/ledger.md`](finops/ledger.md) · [`04_status_and_history/effort_estimate_ai_vs_developers.md`](04_status_and_history/effort_estimate_ai_vs_developers.md) |
| Management Center redesign & SSO audit (Rev. 92) | [`01_project_requirements/requirement_mgmt_center_redesign/`](01_project_requirements/requirement_mgmt_center_redesign/) |
| Website-Admin RBAC docs alignment + main test account seed (Rev. 93) | [`01_project_requirements/requirement_webadmin_rbac_and_main_test_account/`](01_project_requirements/requirement_webadmin_rbac_and_main_test_account/) |
| Full-stack fix & UI overhaul: SSO, POS cash, 1-year schedule, accordion nav (Rev. 97) | [`01_project_requirements/requirement_rev97_fullstack_pos_infra_schedule_ui/`](01_project_requirements/requirement_rev97_fullstack_pos_infra_schedule_ui/) |
| Cinema asset generation pipeline: ComfyUI / PhotoCraft / VectorCraft / PDFCraft (Rev. 99) | [`comfyui-asset-spec.md`](comfyui-asset-spec.md) |
| Asset generation routes, fallbacks & ComfyUI recovery (Rev. 99) | [`asset_generation/README.md`](asset_generation/README.md) |
| 2D vector floor plan & interactive seat-map blueprint spec (Rev. 104) | [`02_architecture_and_design/09_vector_floorplan_spec/README.md`](02_architecture_and_design/09_vector_floorplan_spec/README.md) |

---

## 2. Documentation tree

### 2.1 Active hub — `01_project_topics/` (English, 9 domains)

| Domain | Content |
|---|---|
| [`01_Vision_and_Concept/`](01_project_topics/01_Vision_and_Concept/) | vision, business model, personas, roadmap, intake queue, active tasks |
| [`02_Architecture_and_SystemDesign/`](01_project_topics/02_Architecture_and_SystemDesign/) | C4 overview, tech stack & ADRs, slice blueprints |
| [`03_Database_and_DataModels/`](01_project_topics/03_Database_and_DataModels/) | ERD, core schemas, tenant isolation & indexing |
| [`04_Backend_and_API/`](01_project_topics/04_Backend_and_API/) | API guidelines, auth & RBAC, endpoint specs, webhooks |
| [`05_Frontend_and_UI_UX/`](01_project_topics/05_Frontend_and_UI_UX/) | UI architecture, wireframes, design system & theming |
| [`06_AI_and_Automation/`](01_project_topics/06_AI_and_Automation/) | AI use cases, dynamic pricing, assistant prompts |
| [`07_Cinema_Domain_and_Features/`](01_project_topics/07_Cinema_Domain_and_Features/) | ticketing & seat engine, screening programming, POS & concessions, hardware |
| [`08_DevOps_Security_and_Deployment/`](01_project_topics/08_DevOps_Security_and_Deployment/) | infrastructure, CI/CD, security & GDPR |
| [`09_Testing_QA_and_Operations/`](01_project_topics/09_Testing_QA_and_Operations/) | testing strategy, QA checklist, runbooks, implementation tracker |

Top-level documents: [`_New_Topics.md`](01_project_topics/_New_Topics.md) (wave spec) ·
[`Open_New_Topics.md`](01_project_topics/Open_New_Topics.md) (task checklist) ·
[`IMPLEMENTATION_STATUS.md`](01_project_topics/IMPLEMENTATION_STATUS.md) (wave status) ·
[`_project-templates/`](01_project_topics/_project-templates/) (wave templates).
Rev. 71 planning specs: [`00_OPEN_TOPICS/00_EXECUTION_PLAN.md`](01_project_topics/00_OPEN_TOPICS/00_EXECUTION_PLAN.md)
— Cinema Control Center, RBAC/LDAP, massive seed engine, simulator mesh, Nextcloud/ERP, Control GUI
(open-topics index, specs pending Act Mode).
**Rev. 83 wave (unified luxury UI/UX · MariaDB isolation · 5-container split):**
[`00_OPEN_TOPICS/Rev83_Unified_Luxury/00_EXECUTION_PLAN.md`](01_project_topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/00_EXECUTION_PLAN.md)
— audit report · design-system spec · target architecture · slice plan · ADRs · database strategy · auth domains.
**Rev. 87 wave (stack · auth · routing · ContainerControl remediation):**
[`00_OPEN_TOPICS/Rev87_Remediation/00_EXECUTION_PLAN.md`](01_project_topics/00_OPEN_TOPICS/Rev87_Remediation/00_EXECUTION_PLAN.md)
— .env/compose fix · Authentik startup fix · LDAP-only staff · unified login (no SSO button) · split-stack :8081/:8098/:8099/:8100 · Rust GUI scale & legacy cleanup.
**Rev. 91 wave (cinemagsys rename · English schema · `members` table):**
[`10_cinemagsys_schema_migration/01_cinemagsys_database_and_container_setup.md`](01_project_topics/10_cinemagsys_schema_migration/01_cinemagsys_database_and_container_setup.md)
— database `cinemagsys` (was `cinodamenDB`), `cinemagsys-*` containers/volumes/network, `Benutzer`→`members` · full old→new mapping:
[`10_cinemagsys_schema_migration/02_schema_mapping_german_to_english.md`](01_project_topics/10_cinemagsys_schema_migration/02_schema_mapping_german_to_english.md).

### 2.2 Setup & operations (new, Rev. 65)

| Folder | Content |
|---|---|
| [`setup/`](setup/) | Dev/Test environment: clean setup, seed dataset, media assets (Rev. 66), troubleshooting |
| [`operations/`](operations/) | Production: deployment runbook, initial configuration, safe updates, backup & recovery |

### 2.3 Reference & governance

| Path | Content |
|---|---|
| [`guidelines/`](guidelines/) | agent routing, coding rules, architecture, prompt templates, design system, infrastructure, language & RBAC governance, security audit, testing & QA |
| [`03_guides/`](03_guides/) | test-environment guide, production guide, LDAP auth, Stalwart mail, system dependencies |
| [`04_status_and_history/`](04_status_and_history/) | current state, development history, change system, effort estimate, SaaS outlook |
| [`05_openapi/`](05_openapi/) | `cinehaus-api-v2.yaml` (OpenAPI 3.1.0, target structure) |
| [`finops/`](finops/) | `ledger.md` — single budget source (caps, model routing, usage ledger) |
| [`00_PROJECT_TEMPLATES/_project-templates/`](00_PROJECT_TEMPLATES/_project-templates/) | template suite for new projects (AGENTS.md, blueprints, roles, skills, workflows) |
| [`00_PROJECT_TEMPLATES/`](00_PROJECT_TEMPLATES/) | global requirement-lifecycle templates |

### 2.4 Archive (superseded — kept for reference)

| Path | Content |
|---|---|
| [`archive/`](archive/README.md) | archive index: old architecture docs, old requirements/backlog, Rev. 32 flat suite, audit-fix programme |
| [`flach/`](flach/) | Rev. 32 standardisation suite (English, 12 files) — historical reference |
| [`legacy/`](legacy/) | old school project docs (`PLAN.md`, `LOADSHEET.md`, `UI_MODERNIZATION.md`), intentionally unmaintained |
| `02_architecture_and_design/` | superseded architecture docs — see [`archive/README.md`](archive/README.md) |

---

## 3. Documentation rules (single source of truth)

- **One topic, one home:** on duplicates the newer, consolidated document wins.
  `01_project_topics/` is the active hub; older folders are archived.
- **No copies** in subfolders — on rename/move update all references.
- **English only** — German is allowed solely inside quoted UI labels, DB values and seeded data.
- **Dated metrics** — every count/LOC carries a measurement date.
- **Link integrity** — every relative link must resolve; broken links are a defect.
- **Secrets** — never in docs; `../test_credentials.md` is fictional-only by design.
- **Production is AI-free** — deployment runbooks are deterministic, human-executed
  (`operations/`; template: `00_AI_PROJECT_TEMPLATES/blueprints/infrastructure/prod-handover-protocol.md`).

---

## 4. Related root-level files

| File | Content |
|---|---|
| [`../README.md`](../README.md) | English entry point: overview, stack, quickstart |
| [`../FEATURES.md`](../FEATURES.md) | permanent grouped feature catalogue (features · simulation fleet · Dev/Test · production) |
| [`../AGENT.md`](../AGENT.md) | operating rules for AI coding agents |
| [`../test_credentials.md`](../test_credentials.md) | fictional demo/test credentials (pointer to `dev_and_test/credentials/`) |
| [`../.env.example`](../.env.example) | local secrets template (real `.env` is gitignored) |
| [`../dev_and_test/`](../dev_and_test/) | centralized dev/test assets (stack, tests, simulators, tooling) |
| [`../LICENSE`](../LICENSE) | MIT |

---

*Updated: Rev. 65 (2026-12-21) — English index rewrite, setup/operations structure,
archive consolidation.*












## Rev. 84 additions (2026-12-24)

- Decision records: `docs/adr/` (index + ADR-Rev84-01 … 08).
- Reusable knowledge: `docs/PROJECT_KNOWLEDGE/` (README + modules 01–04).
- Wave register + completion report: `docs/01_project_topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/`.
- New domain doc: `docs/01_project_topics/07_Cinema_Domain_and_Features/05_gastronomy_bar_lounge.md`.
- Gates: `bash dev_and_test/tests/verify_rev84.sh` (one-command Rev. 84 sweep, mirrors verify_rev83.sh).

## Rev. 85 additions (2026-12-24)

- Wave registers: `01_project_topics/00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/` (10 docs) ·
  `01_project_topics/00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/` (4 docs).
- ADRs: `adr/ADR-Rev85-01-containercontrol-desktop-capability.md` · `adr/ADR-Rev85-decisions.md`.
- Deepdrift audit 2026-12-24: `Deepdrift_Reports/01…06` (flat set, 6 files) + session export in
  `Deepdrift_Chat_Exports/`; root system docs referenced in §1.
- Measured facts (2026-12-24): 96 enum routes · 89 tables · API v1 29 labels · 38 simulation
  services · 63 container targets · 530 unittest green.

## Rev. 88 additions (2026-12-24)

- Dolibarr gastronomy integration:
  [`01_project_topics/07_Cinema_Domain_and_Features/06_dolibarr_gastro_integration.md`](01_project_topics/07_Cinema_Domain_and_Features/06_dolibarr_gastro_integration.md)
  — REST client + 5-min JSON cache, POS product schema, 500-product seeder, UI/UX status.
- Wave register + completion report:
  [`01_project_topics/00_OPEN_TOPICS/Rev88_Gastronomy_Dolibarr/`](01_project_topics/00_OPEN_TOPICS/Rev88_Gastronomy_Dolibarr/00_EXECUTION_PLAN.md).
- Unified catalog UI: shared accordion partial `app/views/gastro_catalog.php` +
  `app/assets/js/gastronomie.js` on Restaurant / Bar & Lounge / Snacks & Getränke;
  top-level "Gastronomie" header dropdown with active states (header + footer).

## Rev. 92 additions (2026-12-25)

- LDAP role consolidation 60 → 16 roles across the 6 departments; legacy `ou=groups`
  tier (10 groups) removed; QA seed bug fixed.
- Wave register + full old→new mapping & permission matrix:
  [`01_project_topics/00_OPEN_TOPICS/Rev92_LDAP_Role_Consolidation/`](01_project_topics/00_OPEN_TOPICS/Rev92_LDAP_Role_Consolidation/00_EXECUTION_PLAN.md)
  (`00_EXECUTION_PLAN.md` · `01_role_mapping_and_permission_matrix.md`).
- Updated credentials: [`../dev_and_test/credentials/01_ldap_accounts.md`](../dev_and_test/credentials/01_ldap_accounts.md).

## Rev. 93 additions (2026-12-25)

- Website-Admin section: the Rev. 92 RBAC rule is now reflected in the docs — ADR-Rev83-02
  revised (`mgmt` / mapped permission; `cinewebadmin` optional, no longer required),
  credentials updated: [`../dev_and_test/credentials/02_app_accounts.md`](../dev_and_test/credentials/02_app_accounts.md)
  + [`credentials.json`](../dev_and_test/credentials/credentials.json).
- Main test account seed: `Test` / `test@example.org` is an active CineClub member —
  year, Platinum, 999999 loyalty points (`app/cli/seed_test_data.php`).
- Requirement + completion report:
  [`01_project_requirements/requirement_webadmin_rbac_and_main_test_account/`](01_project_requirements/requirement_webadmin_rbac_and_main_test_account/).
