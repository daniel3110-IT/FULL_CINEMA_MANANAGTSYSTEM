# 🎬 AI_CINEHAUS — Documentation Portal (`01_project_topics`)

> **Moved 2027-01-01:** `docs/features/topics/` → `docs/project/topics/` (path now
> matches the references in `AGENT.md` / `AGENTS.md`). Archives consolidated → see
> [`09_Testing_QA_and_Operations/archive/SUMMARY.md`](09_Testing_QA_and_Operations/archive/SUMMARY.md)
> and [`99_undievinet/SUMMARY.md`](99_undievinet/SUMMARY.md).
> **Last Updated:** 2026-12-24 (Rev. 85 — IAM/i18n/multi-instance hub; Deepdrift audit doc sync; docs base: 9-domain architecture; Rev. 87 remediation wave in [`00_OPEN_TOPICS/Rev87_Remediation/`](00_OPEN_TOPICS/Rev87_Remediation/00_EXECUTION_PLAN.md))
> **Project:** FULL_CINEMA_MANANAGTSYSTEM — PHP 8.5 · MariaDB 11.4 · Apache 2.4 · no framework/bundler/CDN
> **Status:** 🟢 Active — slices S1–S5 (Rev. 59–61) implemented in code; runtime gates UNVERIFIED (shell outage)

## Introduction

`01_project_topics` is the central documentation hub for the **CineHouse** cinema system of one
operator (single-tenant since Rev. 57). It holds the planning, architecture, domain, security
and verification artefacts for the whole project — from the cinema seat engine and the
standalone **Kassensystem** to hall control, displays and the AI/automation layer.
Documentation is written in English; German legal/domain terms (e.g. *Kassensystem*,
*Sitzsperre*, *FSK*, *DSGVO*) are kept where they are product language.

**Operating model (Rev. 52):** PLAN (`qwen/qwen3.6-plus`) produces specifications and
blueprints; ACT (`deepseek/deepseek-v4.1-flash-1214`) implements them. AI agents never run
Git commands; production stays AI-free; FinOps 85/12/3 routing applies.

---

## 📚 Table of Contents

### [01_Vision_and_Concept](01_Vision_and_Concept) — strategy, personas, roadmap
- [01_project_vision.md](01_Vision_and_Concept/01_project_vision.md) — product vision & principles
- [02_saas_business_model.md](01_Vision_and_Concept/02_saas_business_model.md) — historic SaaS tier and KPI notes (multi-tenancy removed in Rev. 57)
- [03_user_personas_and_roles.md](01_Vision_and_Concept/03_user_personas_and_roles.md) — personas, 8 RBAC roles
- [04_roadmap_and_milestones.md](01_Vision_and_Concept/04_roadmap_and_milestones.md) — revisions & S1–S5
- [05_topic_intake_queue.md](01_Vision_and_Concept/05_topic_intake_queue.md) — intake queue (`[NEW]` → requirement)
- [06_active_tasks_and_checklist.md](01_Vision_and_Concept/06_active_tasks_and_checklist.md) — T1.1–T5.7 tasks + progress logs

### [02_Architecture_and_SystemDesign](02_Architecture_and_SystemDesign) — system design & blueprints
- [01_high_level_architecture.md](02_Architecture_and_SystemDesign/01_high_level_architecture.md) — C4-style overview, request lifecycle
- [site_and_facility/](../../reference/site_and_facility/README.md) — site & facility (master plan, rooms, LDAP, plans; interactive map, visitor/employee view)
- *Multi-tenancy removed in Rev. 57* (single-tenant since then; `Mandant` is gone). B2B customers use `Organization` (Rev. 85). The former `02_saas_multi_tenancy.md` no longer exists.
- [03_tech_stack_and_adr.md](02_Architecture_and_SystemDesign/03_tech_stack_and_adr.md) — stack matrix, ADR-001…008
- [04_integration_architecture.md](02_Architecture_and_SystemDesign/04_integration_architecture.md) — flags, links, simulator, webhooks
- **slice_blueprints/** — [index](02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md) · [README](02_Architecture_and_SystemDesign/slice_blueprints/README.md)
  - [01_ui_navigation_stats_receipts.md](02_Architecture_and_SystemDesign/slice_blueprints/01_ui_navigation_stats_receipts.md) — S1 / Rev. 59
  - [02_kassensystem_pos_and_seat_booking.md](02_Architecture_and_SystemDesign/slice_blueprints/02_kassensystem_pos_and_seat_booking.md) — S2 / Rev. 60A
  - [02b_pos_payment_simulator_container.md](02_Architecture_and_SystemDesign/slice_blueprints/02b_pos_payment_simulator_container.md) — S5 / Rev. 61
  - [03_external_saas_links_and_ldap.md](02_Architecture_and_SystemDesign/slice_blueprints/03_external_saas_links_and_ldap.md) — S3 / Rev. 60B
  - [04_dev_test_credentials_and_control_gui.md](02_Architecture_and_SystemDesign/slice_blueprints/04_dev_test_credentials_and_control_gui.md) — S4 / Rev. 60C
  - [05_act_mode_prompt_deepseek.md](02_Architecture_and_SystemDesign/slice_blueprints/05_act_mode_prompt_deepseek.md) — ACT handover prompt
  - Templates: [template_requirement.md](02_Architecture_and_SystemDesign/slice_blueprints/template_requirement.md) · [template_analysis.md](02_Architecture_and_SystemDesign/slice_blueprints/template_analysis.md) · [template_completion_report.md](02_Architecture_and_SystemDesign/slice_blueprints/template_completion_report.md) · [template_project_readme.md](02_Architecture_and_SystemDesign/slice_blueprints/template_project_readme.md)

### [03_Database_and_DataModels](03_Database_and_DataModels) — schema & isolation
- [01_er_diagram_and_overview.md](03_Database_and_DataModels/01_er_diagram_and_overview.md) — ERD, domain groups, conventions
- [02_core_schemas.md](03_Database_and_DataModels/02_core_schemas.md) — booking, POS, link tables DDL
- [03_indexing_and_schema_rules.md](03_Database_and_DataModels/03_indexing_and_schema_rules.md) — hot-path indexes, schema rules, storage (2027-01-01; replaces the tenant isolation note)

### [04_Backend_and_API](04_Backend_and_API) — API, auth, events
- [01_api_design_guidelines.md](04_Backend_and_API/01_api_design_guidelines.md) — REST conventions, envelopes, errors
- [02_auth_and_rbac.md](04_Backend_and_API/02_auth_and_rbac.md) — sessions, LDAP, RBAC, permission seeds
- [03_endpoints_specification.md](04_Backend_and_API/03_endpoints_specification.md) — routes & POS simulator contract
- [04_webhooks_and_events.md](04_Backend_and_API/04_webhooks_and_events.md) — queue, HMAC signing, retries

### [05_Frontend_and_UI_UX](05_Frontend_and_UI_UX) — UI architecture & design system
- [01_ui_architecture.md](05_Frontend_and_UI_UX/01_ui_architecture.md) — shells, `<aside>` sidebar, components
- [02_user_flows_and_wireframes.md](05_Frontend_and_UI_UX/02_user_flows_and_wireframes.md) — booking/POS flows, wireframes
- [03_design_system_and_theming.md](05_Frontend_and_UI_UX/03_design_system_and_theming.md) — tokens, `--ch-pos-*`, theme switch

### [06_AI_and_Automation](06_AI_and_Automation) — AI use cases & prompts
- [01_ai_use_cases_overview.md](06_AI_and_Automation/01_ai_use_cases_overview.md) — chat/RAG, forecasting, bridge
- [02_dynamic_pricing_and_scheduling.md](06_AI_and_Automation/02_dynamic_pricing_and_scheduling.md) — price chain, `Preisregel`, KPI
- [03_ai_assistant_and_prompts.md](06_AI_and_Automation/03_ai_assistant_and_prompts.md) — config keys, prompt templates, evals

### [07_Cinema_Domain_and_Features](07_Cinema_Domain_and_Features) — core cinema logic
- [01_ticketing_and_seat_engine.md](07_Cinema_Domain_and_Features/01_ticketing_and_seat_engine.md) — `Sitzsperre`, checkout transaction
- [02_screening_and_programming.md](07_Cinema_Domain_and_Features/02_screening_and_programming.md) — `Auffuehrung`, Kinoplan/Zeitplan
- [03_pos_and_concessions.md](07_Cinema_Domain_and_Features/03_pos_and_concessions.md) — Kassensystem modules, Bar/Karte
- [04_cinema_hardware_and_dcp.md](07_Cinema_Domain_and_Features/04_cinema_hardware_and_dcp.md) — terminal/DCP/KDM boundaries

### [08_DevOps_Security_and_Deployment](08_DevOps_Security_and_Deployment) — infra, CI, security
- [01_infrastructure_and_containers.md](08_DevOps_Security_and_Deployment/01_infrastructure_and_containers.md) — compose profiles, Control Center, env vars
- [02_cicd_pipeline.md](08_DevOps_Security_and_Deployment/02_cicd_pipeline.md) — gate runner, host-gate honesty
- [03_security_and_gdpr_compliance.md](08_DevOps_Security_and_Deployment/03_security_and_gdpr_compliance.md) — controls, DSGVO mapping, findings

### [09_Testing_QA_and_Operations](09_Testing_QA_and_Operations) — QA, operations, analysis
- [01_testing_strategy.md](09_Testing_QA_and_Operations/01_testing_strategy.md) — test pyramid, suites, commands
- [02_qa_release_checklist.md](09_Testing_QA_and_Operations/02_qa_release_checklist.md) — release gates & sign-off template
- [03_runbooks_and_monitoring.md](09_Testing_QA_and_Operations/03_runbooks_and_monitoring.md) — runbooks, incidents, SLA
- [04_implementation_status_tracker.md](09_Testing_QA_and_Operations/04_implementation_status_tracker.md) — Rev. 53–61 tracker (§14–16)
- **external_analysis_2026-12-20_rev59-61/** — [README](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/README.md)
  - [00_EXTERNAL_ANALYSIS_HANDOFF.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/00_EXTERNAL_ANALYSIS_HANDOFF.md)
  - [01_FEATURE_MATRIX_REV59-61.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/01_FEATURE_MATRIX_REV59-61.md) · [02_ARCHITECTURE_DELTA_REV59-61.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/02_ARCHITECTURE_DELTA_REV59-61.md) · [03_SECURITY_POSTURE_REV61.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/03_SECURITY_POSTURE_REV61.md)
  - [04_VERIFICATION_EVIDENCE_REV59-61.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/04_VERIFICATION_EVIDENCE_REV59-61.md) · [05_OPEN_ITEMS_AND_RISKS.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/05_OPEN_ITEMS_AND_RISKS.md) · [06_POS_SIMULATOR_CONTRACT.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/06_POS_SIMULATOR_CONTRACT.md)
  - [07_CHAT_EXPORT_REV59-61.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/07_CHAT_EXPORT_REV59-61.md) · [08_CODE_METRICS_REV61.md](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/08_CODE_METRICS_REV61.md)
- **archive/** — consolidated 2027-01-01 → [`archive/SUMMARY.md`](09_Testing_QA_and_Operations/archive/SUMMARY.md) (historical deliveries & audits, Rev. ≤ 61)

---

## 📌 Rev. 63 Wave — Member Area Expansion & Catalog/Data (top-level hand-off docs)

| Document | Content |
|---|---|
| [`_New_Topics.md`](_New_Topics.md) | Wave specification: extended member master data, 4 member features (CineClub wallet, CinePass/watchlist, group booking/split-pay, journal & recommendations), 150+ member seed, 20+ movie catalog, archive/classics/collections — ERD deltas, API contracts, UI flows, acceptance criteria |
| [`Open_New_Topics.md`](Open_New_Topics.md) | Prioritised ACT checklist S6–S13, dependency matrix, recorded decisions, open questions |
| [`IMPLEMENTATION_STATUS.md`](IMPLEMENTATION_STATUS.md) | Wave baseline + slice tracking (code-in-place vs gates UNVERIFIED) |
| [`_project-templates/`](_project-templates/_INDEX.md) | 7 wave templates: model routing table, vertical-slice checklist, FinOps ledger, role bindings, ACT prompt, schema & seed reference |

**Canonical 9-domain homes:** intake row 7 in [`05_topic_intake_queue.md`](01_Vision_and_Concept/05_topic_intake_queue.md) ·
checklist note in [`06_active_tasks_and_checklist.md`](01_Vision_and_Concept/06_active_tasks_and_checklist.md) ·
tracker §18 in [`04_implementation_status_tracker.md`](09_Testing_QA_and_Operations/04_implementation_status_tracker.md).
**Model routing:** PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214`
(85/12/3 envelope, 0 frontier). **Code:** Rev. 63 block in `app/sql/cinehausdb.sql`,
`app/includes/member_center.php`, seeders `seed_members_expanded.php` /
`seed_movies_2026.php` / `seed_archive_collections.php` (chained in `seed_all.php`).

---

## 🚀 Quick Start for Developers & AI Agents

1. **Onboarding (human):** read [Vision](01_Vision_and_Concept/01_project_vision.md) →
   [High-level architecture](02_Architecture_and_SystemDesign/01_high_level_architecture.md) →
   [Tech stack & ADR](02_Architecture_and_SystemDesign/03_tech_stack_and_adr.md).
2. **AI agent rulebook (in order):** repo `AGENT.md` → `docs/architecture/guidelines/GUIDELINES.md` →
   [Active tasks](01_Vision_and_Concept/06_active_tasks_and_checklist.md) → the matching
   slice blueprint in [`slice_blueprints/_INDEX.md`](02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md).
3. **Current state:** [implementation tracker](09_Testing_QA_and_Operations/04_implementation_status_tracker.md)
   §14–16 · [external analysis package](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/README.md).
4. **Verify:** from the repo root run `bash dev_and_test/tests/verify_rev59_61.sh`
   (switches: `SKIP_DOCKER=1`, `SKIP_DB=1`). Until then all gates are **UNVERIFIED**.
5. **Workflow:** new idea → [topic intake](01_Vision_and_Concept/05_topic_intake_queue.md) →
   requirement → PLAN analysis → ACT implementation → completion report → docs truth-sync.
6. **Hard rules:** no Git commands by AI · production AI-free & simulator-free ·
   English docs (German UI labels retained) · never claim a gate passed without evidence.

> **Rev. 65 docs:** setup guides → [`../setup/`](../../guides/setup) (clean + seeded Dev/Test) ·
> production runbooks → [`../operations/`](../../guides/operations) (AI-free handover, updates,
> backup) · hub → [`../README.md`](../../README.md).
> Rev. 65 wave: see [`Open_New_Topics.md`](Open_New_Topics.md) §Rev. 65 and
> [`IMPLEMENTATION_STATUS.md`](IMPLEMENTATION_STATUS.md) §9.
>
> **Rev. 66 docs:** media & test-asset separation → [`../setup/media_assets.md`](../../guides/setup/media_assets.md) ·
> audit & migration report → [`99_undievinet/SUMMARY.md`](99_undievinet/SUMMARY.md)
> (folder `99_undievinet/` — consolidated 2027-01-01; formerly referenced as `99_Unsort/`).

---

## 📌 Rev. 86 Wave — Cinema ContainerControl native Rust GUI (open-topic register)

> **Note 2027-01-01:** the current working tree holds no Rust source and no
> `dev_and_test/cinema_containercontrol/` folder; the control application present is
> `dev_and_test/cinema_containercontrol_py/` (Python, `customtkinter`). See
> `docs/project/roadmap/bugfixes/01-audit-reconciliation.md` N-11. The register below keeps
> the Rev. 86 plan as written then.

| Document | Content |
|---|---|
| [`00_OPEN_TOPICS/Rev86_ContainerControl_Rust/README.md`](00_OPEN_TOPICS/Rev86_ContainerControl_Rust/README.md) | wave register: Python/CustomTkinter → native Rust (eframe/egui + tokio) rewrite, feature parity, performance evidence |
| [`…/01_analysis_and_plan.md`](00_OPEN_TOPICS/Rev86_ContainerControl_Rust/01_analysis_and_plan.md) | feature map, toolkit selection (eframe/egui vs iced vs slint), target architecture, slices |
| [`…/02_completion_report.md`](00_OPEN_TOPICS/Rev86_ContainerControl_Rust/02_completion_report.md) | slice report, gates, verification evidence, open items |

**Code (current tree, 2027-01-01):** `dev_and_test/cinema_containercontrol_py/` — Python
package (`customtkinter`). The Rev. 86 Rust package `dev_and_test/cinema_containercontrol/`
(`Cargo.toml` + `src/`) is not present in the tree ·
shared `container_registry.json` (v2, 63 services) · ADR `docs/architecture/adr/ADR-Rev86-01-*`.
**Documented build for the Rust package:** `cd dev_and_test/cinema_containercontrol && cargo run --release` ·
gates `cargo check` · `cargo clippy` · `cargo test`.

## 📌 Rev. 85 Wave — Cinema ContainerControl standalone (open-topic register)

| Document | Content |
|---|---|
| [`00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/README.md`](00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/README.md) | wave register: objective, stacked PRs (slices 0–7), bugs fixed (POS/SSO double-prefix path, `sso` flag overwrite), deviations |
| [`…/01_analysis_and_plan.md`](00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/01_analysis_and_plan.md) | deep-dive analysis, activated roles, target architecture, acceptance commands |
| [`…/02_container_mapping.md`](00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/02_container_mapping.md) | complete 63-target group/subgroup mapping (Core 17 · Management 10 · Simulation 36 + `Unassigned / New`) |
| [`…/03_completion_report.md`](00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/03_completion_report.md) | slice report, gates, verification evidence |

**Code:** `dev_and_test/cinema_containercontrol/` (entry `cinema_containercontrol_gui.py` inside
the package dir) · tests `dev_and_test/tests/test_cc_*.py` · compose label overlays
`dev_and_test/docker_containers/docker-compose.labels.yml` + `docker-compose.sim.labels.yml` ·
legacy shim `dev_and_test/tools_dev/cinehaus_control_gui.py` · ADR `docs/architecture/adr/ADR-Rev85-01-*`.

## 📌 Rev. 85 IAM & i18n wave (wave register)

| Document | Content |
|---|---|
| [`00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/00_EXECUTION_PLAN.md`](00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/00_EXECUTION_PLAN.md) | plan set 00–09: decisions D-85-01…10, slices S0–S15 |
| [`…/01_AUDIT_AND_GAP.md`](00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/01_AUDIT_AND_GAP.md) | audit & gap analysis |
| [`…/09_HANDOFF_CHECKLIST.md`](00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/09_HANDOFF_CHECKLIST.md) | status updated 2026-12-24 (code landed, docs synced) |

**Code (verified 2026-12-24):** permission union (`Department`/`DepartmentRecht` + `auth.php`),
`dev_and_test/tes_seed/seed_rev85.php` (+7 modules), `includes/integration_orchestrator.php` + `includes/sync/`,
paths `admin_iam`, `admin_services`, `admin_fanshop`, `admin_templates`, `admin_halltech`,
`admin_imdb`, `admin_organizations`, `fanshop`, `api_rev85`; schema 89 tables, 96 routes.
**Deepdrift audit 2026-12-24:** `docs/reference/deepdrift_reports/01…06` + root system docs
(`SYSTEM_OVERVIEW_AND_SITEMAP.md`, `DOCKER_AND_INFRASTRUCTURE.md`,
`SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`, `INTERFACES_AND_DEPRECATED_AUDIT.md`).
