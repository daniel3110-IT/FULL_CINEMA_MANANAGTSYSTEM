# CINEHAUS — Documentation Hub (Index)

Central entry point for the project documentation. **Language: English only.**
Restructured: 2027-01-01 — lifecycle-aligned hierarchy, compact index, archives
consolidated into `SUMMARY.md` files (see §4).

Project overview & quickstart: [`../README.md`](../README.md) ·
agent operator rules: [`../AGENT.md`](../AGENT.md) ·
universal agent contract: [`../AGENTS.md`](../AGENTS.md)

> **Root rule:** `docs/` root holds ≤ 2 `.md` files — this `README.md` and
> [`PROJECT_CHARTER.md`](PROJECT_CHARTER.md). Detailed docs live in subfolders.

---

## 1. Structure (restructured 2027-01-01)

| Directory | Purpose |
|---|---|
| [`project/`](project/README.md) | **Single active hub** — `topics/` (9-domain hub + wave registers in `topics/00_OPEN_TOPICS/` + intake) · `features/` (active feature waves) · `requirements/` (2 active requirement folders) · `roadmap/` |
| [`design/`](design/README.md) | Design system, UI specs (`MOCKUP_AND_UI_DESIGN_PLAN.md`), `mockups/` library |
| [`processes/`](processes/README.md) | `PIPELINE_SPEC.md` · `API_ROUTING_MATRIX.md` |
| [`completed/`](completed/README.md) | **Completed lifecycle** — `milestones/` (**full detail: Rev. 120/121 + Rev. 114**) · `requirements/` (8 completed) · `plans/` · handoff archive |
| [`guides/`](guides/README.md) | Setup (`setup/`) · operations (`operations/`, production AI-free) · legacy platform guides (`03_guides/`) |
| [`architecture/`](architecture/README.md) | `code-style-guide.md` · `coding-guidelines.md` · `agent-routing.md` · `high-level-architecture.md` · `guidelines/` · `adr/` · `knowledge/` |
| [`reference/`](reference/README.md) | `status_history/` · `finops/` · `deepdrift_reports/` · `deepdrift_exports/` · `openapi/` · `site_and_facility/` · `workflows/` · `audit/` + root reports |
| [`interactive_map/`](interactive_map/01_architecture_and_ui_plan.md) | Interactive map specification (architecture, coordinates, safety layers, kiosk UX, code & DB structure, bus-sim container) |
| [`templates/`](templates/00_README.md) | Requirement-lifecycle templates (+ `_project-templates/`) |
| [`toolbox/`](toolbox/README.md) | Dev/Test toolbox — ENV_SETUP template, generators, pipelines, `ai_toolbox/`, script templates. **Frozen — structure untouched by the 2027-01-01 reorg.** |
| [`archive/`](archive/README.md) | Superseded documentation — **summaries only** (`SUMMARY.md` per subfolder) |

**Lifecycle folders:** active work lives in `project/` · `processes/` ·
`design/`; finished work moves to `completed/` (`AGENT.md` §13 · `AGENTS.md` §2i).

---

## 2. Where to start

| Need | Read |
|---|---|
| Agent rules / contracts | [`../AGENT.md`](../AGENT.md) · [`../AGENTS.md`](../AGENTS.md) |
| **Roadmap — plan, findings, 1,080 features** | [`project/roadmap/README.md`](project/roadmap/README.md) |
| Active work hub (planning, slices, status) | [`project/topics/README.md`](project/topics/README.md) |
| **Phase II master plan (F-137…F-166, active)** | [`project/features/phase_ii_master_plan/00_README.md`](project/features/phase_ii_master_plan/00_README.md) · status: [`STATUS.md`](project/features/phase_ii_master_plan/STATUS.md) |
| Implementation status tracker | [`project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md`](project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md) |
| **Latest milestone — Rev. 121 gastronomy refinements (full detail)** | [`completed/milestones/rev121-gastro-refinements/README.md`](completed/milestones/rev121-gastro-refinements/README.md) |
| **Latest milestone — Rev. 120 gastronomy management (full detail)** | [`completed/milestones/rev120-gastronomy-management/README.md`](completed/milestones/rev120-gastronomy-management/README.md) |
| **Milestone — Rev. 114 device registration & display config (full detail)** | [`completed/milestones/rev114-device-registration-display-config/overview.md`](completed/milestones/rev114-device-registration-display-config/overview.md) |
| Architecture as built | [`architecture/high-level-architecture.md`](architecture/high-level-architecture.md) |
| Code style (single source of truth) | [`architecture/code-style-guide.md`](architecture/code-style-guide.md) |
| Doc router — which doc for which task | [`architecture/agent-routing.md`](architecture/agent-routing.md) |
| Setup — clean database | [`guides/setup/quick_start.md`](guides/setup/quick_start.md) |
| Setup — seed dataset | [`guides/setup/seed_dev_test.md`](guides/setup/seed_dev_test.md) |
| Production runbook (AI-free, human-run) | [`guides/operations/production_runbook.md`](guides/operations/production_runbook.md) |
| FinOps ledger | [`reference/finops/ledger.md`](reference/finops/ledger.md) |
| Audit & screenshot playbook | [`reference/audit/README.md`](reference/audit/README.md) |
| UI mockups before any UI work | [`design/mockups/README.md`](design/mockups/README.md) · [`design/MOCKUP_AND_UI_DESIGN_PLAN.md`](design/MOCKUP_AND_UI_DESIGN_PLAN.md) |
| Interactive map specification | [`interactive_map/01_architecture_and_ui_plan.md`](interactive_map/01_architecture_and_ui_plan.md) |
| AI media toolbox (Rev. 112) | [`toolbox/ai_toolbox/README.md`](toolbox/ai_toolbox/README.md) |
| Requirement templates | [`templates/00_README.md`](templates/00_README.md) |
| Feature catalogue / stack overview (repo root) | [`../FEATURES.md`](../FEATURES.md) · [`../README.md`](../README.md) · [`../DOCKER_AND_INFRASTRUCTURE.md`](../DOCKER_AND_INFRASTRUCTURE.md) |

---

## 3. Active hub — `project/topics/` (9 domains)

| Domain | Content |
|---|---|
| [`01_Vision_and_Concept/`](project/topics/01_Vision_and_Concept) | vision, business model, personas, roadmap, intake queue, active tasks |
| [`02_Architecture_and_SystemDesign/`](project/topics/02_Architecture_and_SystemDesign) | C4 overview, tech stack & ADRs, slice blueprints |
| [`03_Database_and_DataModels/`](project/topics/03_Database_and_DataModels) | ERD, core schemas, indexing |
| [`04_Backend_and_API/`](project/topics/04_Backend_and_API) | API guidelines, auth & RBAC, endpoint specs, webhooks |
| [`05_Frontend_and_UI_UX/`](project/topics/05_Frontend_and_UI_UX) | UI architecture, wireframes, design system & theming |
| [`06_AI_and_Automation/`](project/topics/06_AI_and_Automation) | AI use cases, dynamic pricing, assistant prompts |
| [`07_Cinema_Domain_and_Features/`](project/topics/07_Cinema_Domain_and_Features) | ticketing & seat engine, screening programming, POS & concessions |
| [`08_DevOps_Security_and_Deployment/`](project/topics/08_DevOps_Security_and_Deployment) | infrastructure, CI/CD, security & GDPR |
| [`09_Testing_QA_and_Operations/`](project/topics/09_Testing_QA_and_Operations) | testing strategy, QA checklist, runbooks, implementation tracker |

Top-level topic files: [`_New_Topics.md`](project/topics/_New_Topics.md) ·
[`Open_New_Topics.md`](project/topics/Open_New_Topics.md) ·
[`IMPLEMENTATION_STATUS.md`](project/topics/IMPLEMENTATION_STATUS.md) ·
[`OPEN_TOPICS_STATUS.md`](project/topics/OPEN_TOPICS_STATUS.md) ·
wave registers [`00_OPEN_TOPICS/`](project/topics/00_OPEN_TOPICS/) ·
wave templates [`_project-templates/`](project/topics/_project-templates/).

---

## 4. Retention rule — full detail vs. summarized (2027-01-01)

| Scope | Where |
|---|---|
| **The 2 most recent milestones — full detail** | [`completed/milestones/rev120-gastronomy-management/`](completed/milestones/rev120-gastronomy-management/README.md) · [`rev121-gastro-refinements/`](completed/milestones/rev121-gastro-refinements/README.md) · [`rev114-device-registration-display-config/`](completed/milestones/rev114-device-registration-display-config/overview.md) |
| Completed requirement folders (all have `completion_report.md`) | [`completed/requirements/`](completed/README.md) |
| Older documentation — **summarized** (originals removed) | [`archive/architecture_v2/SUMMARY.md`](archive/architecture_v2/SUMMARY.md) · [`archive/flach/SUMMARY.md`](archive/flach/SUMMARY.md) · [`archive/legacy/SUMMARY.md`](archive/legacy/SUMMARY.md) · [`archive/superseded/SUMMARY.md`](archive/superseded/SUMMARY.md) |
| Older topic waves — **summarized** | [`project/topics/09_Testing_QA_and_Operations/archive/SUMMARY.md`](project/topics/09_Testing_QA_and_Operations/archive/SUMMARY.md) · [`project/topics/99_undievinet/SUMMARY.md`](project/topics/99_undievinet/SUMMARY.md) |
| Frozen toolbox (not part of the reorg) | [`toolbox/README.md`](toolbox/README.md) |

---

## 5. Documentation rules (single source of truth)

- **One topic, one home:** on duplicates the newer, consolidated document wins.
- **No copies** in subfolders — on rename/move update all references.
- **English only** — German is allowed solely inside quoted UI labels, DB values and seeded data.
- **Dated metrics** — every count/LOC carries a measurement date.
- **Link integrity** — every relative link must resolve; broken links are a defect.
- **Secrets** — never in docs; `test_credentials.md` is fictional-only by design.
- **Production is AI-free** — deployment runbooks are deterministic, human-executed
  (`guides/operations/`).
- **File cap** — Markdown files stay under 350 lines or start with a table of contents; code files have no line limit (`AGENTS.md` §2d).

---

## 6. Related root-level files

| File | Content |
|---|---|
| [`../README.md`](../README.md) | English entry point: overview, stack, quickstart |
| [`../FEATURES.md`](../FEATURES.md) | permanent grouped feature catalogue |
| [`../AGENT.md`](../AGENT.md) | operating rules for AI coding agents |
| [`../AGENTS.md`](../AGENTS.md) | universal AI agent execution contract |
| [`../DOCKER_AND_INFRASTRUCTURE.md`](../DOCKER_AND_INFRASTRUCTURE.md) | Docker & infrastructure overview |
| [`../PROJECT_PROFILE.yaml`](../PROJECT_PROFILE.yaml) | machine-readable capability binding |
| [`../.env.example`](../.env.example) | local secrets template (real `.env` is gitignored) |
| [`../dev_and_test/`](../dev_and_test) | centralized dev/test assets (stack, tests, simulators, tooling) |
| [`../LICENSE`](../LICENSE) | MIT |

---

*2027-01-01 — docs restructure: lifecycle-aligned hierarchy (`project/` active hub,
`completed/` lifecycle incl. full-detail milestones for Rev. 114 + Rev. 120/121),
`AUDIT/` -> `reference/audit/`, `mockups/` -> `design/mockups/`, archives consolidated
into `SUMMARY.md` files, code-style guide promoted to `architecture/code-style-guide.md`.*
