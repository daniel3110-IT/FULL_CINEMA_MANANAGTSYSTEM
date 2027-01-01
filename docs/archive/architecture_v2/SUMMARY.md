# SUMMARY — `archive/architecture_v2/` (consolidated 2027-01-01)

> **Status: archived summary.** The Rev. 39-era architecture reference set
> (~20 documents + the 09_vector_floorplan_spec subset) was consolidated into
> this summary during the 2027-01-01 docs restructure. Originals removed —
> active equivalents live in the 9-domain hub and `docs/architecture/`.

## What this folder used to hold

| Original doc | Topic | Active successor |
|---|---|---|
| `01_system_overview.md` | C4-style system overview (Rev. 39) | [`architecture/high-level-architecture.md`](../../architecture/high-level-architecture.md) |
| `02_data_model.md` | ER diagram & table notes | [`project/topics/03_Database_and_DataModels/`](../../project/topics/03_Database_and_DataModels) + `app/sql/cinehausdb.sql` |
| `03_booking_admin_flows.md` | booking + admin flow description | [`project/topics/07_Cinema_Domain_and_Features/`](../../project/topics/07_Cinema_Domain_and_Features) |
| `04_design_system.md` | pre-Rev. 83 design system | [`design/corporate-design-system.md`](../../design/corporate-design-system.md) + `docs/architecture/guidelines/DESIGN_SYSTEM.md` |
| `05_api_documentation.md` | old REST API notes | `app/api/openapi.yaml` + [`reference/openapi/`](../../reference/openapi) |
| `06_integration_decoupling_rev39.md` | integration flags, IAM/RBAC, network plan | [`architecture/coding-guidelines.md`](../../architecture/coding-guidelines.md) + [`project/topics/04_Backend_and_API/`](../../project/topics/04_Backend_and_API) |
| `07_code_style_guide.md` | **promoted** — single source of truth for code style | [`architecture/code-style-guide.md`](../../architecture/code-style-guide.md) (moved, not deleted) |
| `08_control_center_protocol.md` | Control Center protocol notes | [`project/topics/07_Cinema_Domain_and_Features/`](../../project/topics/07_Cinema_Domain_and_Features) |
| `08_rbac_cross_system_matrix.md` | RBAC cross-system matrix | [`architecture/guidelines/`](../../architecture/guidelines) (security + RBAC governance) |
| `09_archive_feature.md` | archive module notes | superseded by the Rev. 83+ wave registers |
| `09_vector_floorplan_spec/` (7 files) | Rev. 104 vector floor-plan & seat-map blueprint spec | [`interactive_map/`](../../interactive_map) (current map specification) |
| `10_frontend_backend_contract.md` | FE/BE contract notes | `AGENTS.md` §2b + [`architecture/high-level-architecture.md`](../../architecture/high-level-architecture.md) |
| `ADR-001-mail-stack.md` | historic mail-stack ADR | [`architecture/adr/`](../../architecture/adr) |
| `design_analysis.md`, `admin_panel_planning.md`, `IMPLEMENTATION_PLAN_ADMIN_PANEL.md`, `improvement_architecture_security.md` | Rev. 39-era planning drafts | wave registers under [`project/topics/00_OPEN_TOPICS/`](../../project/topics/00_OPEN_TOPICS) |
| `ki_chat_instructions_admins.md` / `ki_chat_instructions_employees.md` | KI chat instruction drafts | AI-assistant prompts in [`project/topics/06_AI_and_Automation/`](../../project/topics/06_AI_and_Automation) |

## Key facts retained

- This set was the pre-Rev. 65 English architecture baseline; most content is
  now covered by the 9-domain hub (`project/topics/`).
- `07_code_style_guide.md` was **moved** (not summarised) to
  `docs/architecture/code-style-guide.md` — it stays gate-enforced
  (`dev_and_test/tools_dev/code_audit.py`, `.editorconfig`, `phpcs.xml.dist`).
- Rule: archive content is reference only — never add new content here.
