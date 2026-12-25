# archive/ — Archived & Delivered Work

> **Sorting strategy:** every group folder carries a date + topic prefix —
> `YYYY-MM_<topic>/`. Files inside are ordered `NN_...` where a programme has a
> natural order (audit-fix programme) and otherwise keep their original names,
> because active documents reference them by name.
>
> **Rule:** nothing in here is active. To revive a document, copy it out (do
> not move it back) and record the decision in a new requirement.

## Index

| Sub-folder | Period | Content |
|---|---|---|
| [`2026-12_audit-fix-rev39/`](#2026-12_audit-fix-rev39) | Dec 2026 | Enterprise audit-fix programme (Rev. 39) — audit, cost calculation, project management plan |
| [`2026-12_system-blueprints-rev42/`](#2026-12_system-blueprints-rev42) | 14 Dec 2026 | Rev. 42 target architecture blueprints 00–09 + original dev-stack problem note |
| [`2026-12_requirements-rev21-38/`](#2026-12_requirements-rev21-38) | Dec 2026 | Delivered requirements rev 21–38 + client order + i18n/news |
| [`rcode_capture-code-implementer/`](#rcode_capture-code-implementer) | 15–16 Dec 2026 | Planning & implementation workspace (audit, plan, doku, batches, phases) |
| [`legacy_notes/`](#legacy_notes) | — | Superseded standalone documents |

## 2026-12_audit-fix-rev39/

| File | Original name | Purpose |
|---|---|---|
| `01_audit_fix_plan.md` | `AUDIT_FIX_PLAN.md` | Enterprise audit (Dec 2026): 22 findings + 10 doc drifts, target topology, decoupling contract, IAM strategy |
| `02_cost_calculation.md` | `COST_CALCULATION.md` | Phase-2 token budget: scenarios, model routing, efficiency levers |
| `03_project_management_plan.md` | `PROJECT_MANAGEMENT_PLAN.md` | Execution plan: milestones M0–M8, 92 task cards, risk matrix, execution report (Rev. 39) |

## 2026-12_system-blueprints-rev42/

Rev. 42 target architecture blueprints (dated 14.12.2026) plus the raw problem
note. Original file names kept — other documents reference them by name.

| File | Scope |
|---|---|
| `00_MASTER_SYSTEM_ARCHITECTURE.md` | Target-state specification + findings register |
| `01_FIX_DOCKER_CONTAINERS_STACK_EXECUTION.md` | P0 dev-stack fix (SQL errors, LDAP, credential sync) |
| `02_EXECUTION_PLAN_INFRASTRUCTURE_PROD_HOST.md` | Infrastructure / prod host execution plan |
| `03_EXECUTION_PLAN_BACKEND_CORE_ROUTING.md` | Backend core & routing execution plan |
| `04_EXECUTION_PLAN_API_CONTRACTS.md` | API contracts execution plan |
| `05_EXECUTION_PLAN_FRONTEND_ARCHITECTURE.md` | Frontend architecture execution plan |
| `06_EXECUTION_PLAN_UI_UX_LAYOUT_RESTORATION.md` | UI/UX layout restoration execution plan |
| `07_EXECUTION_PLAN_INTEGRATION_TESTING.md` | Integration testing execution plan |
| `08_IMPLEMENTATION_SEQUENCE_AND_VERIFICATION_PROTOCOL.md` | Implementation sequence & verification protocol |
| `09_DOCS_AUDIT_REORGANIZATION_ARCHIVING.md` | Docs audit, AGENT.md diffs, requirements archiving |
| `FIx_Docker-dev-setck.md` | Original problem statement (raw note, referenced by `01_FIX_DOCKER_CONTAINERS_STACK_EXECUTION.md`) |

## 2026-12_requirements-rev21-38/

Delivered requirements (original names kept — status/history docs reference them):

| File | Topic |
|---|---|
| `requirement_client.md` | Client order A1–A8 with status + phase plan W1–W6 |
| `requirement_i18n_news.md` | i18n + news module |
| `requirement_rev21.md` | Events, archive view, big statistics, news + RSS, trailer button |
| `requirement_rev24_payment_email_pdf.md` | Payments (PayPal/Stripe/card + simulators), e-mail layer, PDF invoices |
| `requirement_rev25_client_order.md` | Client package «Neu_Kunde» (opening hours, profile fields, season badges, knowledge importer, admin panel) |
| `requirement_rev26_bar_lounge_location.md` | Location rebuild, bar/lounge assortment (31 articles), PDF preview |
| `requirement_rev27_membership.md` | Membership programme (monthly/yearly), checkout discount |
| `requirement_rev28_images_performance_i18n.md` | Local images, compression/performance, code standard & EN conversion |
| `requirement_rev29_security_icons.md` | Security hardening, icon generator, API extension |
| `requirement_rev30_employees_management_pos.md` | Employee management, SQL consolidation, POS configuration |
| `requirement_rev31_nextcloud_api_view.md` | Nextcloud integration page + live API view |
| `requirement_rev37_standalone_control_gui_socket.md` | Standalone control GUI + socket test environment |
| `requirement_rev38_admin_panel_consolidation_and_docker_status.md` | Admin panel consolidation & docker status |

## rcode_capture-code-implementer/

12/2026 planning workspace, kept intact:

| Sub-folder | Content |
|---|---|
| `audit_Planung_dodu/` | Audit & planning documents 01–08 |
| `analyse_implementierung/` | Analysis & implementation 01–04 |
| `doku/` | Working results, gates, chat exports |
| `exdente/` | Batch documentation (batch 0–G) |
| `finel_prozese_plaung/` | Phase plan 00–05 + chat handoff snapshots |
| `_project_projekt_manahmet tempalet/` | Template snapshot (roles, blueprints, tiers, workflows, finops) |

## legacy_notes/

| File | Original | Note |
|---|---|---|
| `00_future_project_README.md` | `../README(1).md` | Former `docs/00_future_project/` README (backlog & drafting hub) — superseded by the merged `../README.md` |
