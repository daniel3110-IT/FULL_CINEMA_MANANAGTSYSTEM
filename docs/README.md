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
| Agent behaviour contract & rules | [`../AGENT.md`](../AGENT.md) |
| Active work hub (planning, slices, status) | [`01_project_topics/README.md`](01_project_topics/README.md) |
| Implementation status tracker | [`01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md`](01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md) |
| Dev/Test setup (clean database) | [`setup/quick_start.md`](setup/quick_start.md) |
| Dev/Test setup (seed dataset) | [`setup/seed_dev_test.md`](setup/seed_dev_test.md) |
| Media & test assets: Production-clean vs. Dev/Test-seeded | [`setup/media_assets.md`](setup/media_assets.md) |
| Latest audit & cleanup report (2026-12-21, `kino/`→`app/`, seeds, Docker) | [`01_project_topics/99_Unsort/AUDIT_AND_CLEANUP_REPORT.md`](01_project_topics/99_Unsort/AUDIT_AND_CLEANUP_REPORT.md) |
| Asset separation & docs rename report (Rev. 66, 2026-12-21) | [`01_project_topics/99_Unsort/AUDIT_AND_ASSET_MIGRATION_REPORT.md`](01_project_topics/99_Unsort/AUDIT_AND_ASSET_MIGRATION_REPORT.md) |
| Production deployment (AI-free runbook) | [`operations/production_runbook.md`](operations/production_runbook.md) |
| Production 5-container Docker stack (Rev. 83, human-run) | [`operations/prod_5container_deploy.md`](operations/prod_5container_deploy.md) |
| Safe production updates | [`operations/safe_updates.md`](operations/safe_updates.md) |
| Backup & recovery | [`operations/backup_recovery.md`](operations/backup_recovery.md) |
| FinOps ledger & effort report | [`finops/ledger.md`](finops/ledger.md) · [`04_status_and_history/effort_estimate_ai_vs_developers.md`](04_status_and_history/effort_estimate_ai_vs_developers.md) |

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
