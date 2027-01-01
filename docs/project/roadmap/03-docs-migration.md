# Documentation: Moves, Merges and Corrections

> **Detailed executable plan:** [`03-docs-migration-package-c-plan.md`](03-docs-migration-package-c-plan.md)
> (status: plan only — nothing moved or removed yet; 2027-01-01).

State of 2027-01-01: 464 Markdown files, 31 broken relative links. The folder structure of `docs/` was
renewed the same day and stays. `docs/templates/` is not changed.

## 1. Files that end or move

A move is done together with its references. Files are removed only after approval by a person.

| File | Action | References to change |
|---|---|---|
| `docs/project/topics/03_Database_and_DataModels/03_tenant_isolation_and_indexing.md` | Replaced by `03_indexing_and_schema_rules.md` | `topics/README.md` line 54, `02_core_schemas.md` line 88 |
| `docs/project/topics/01_Vision_and_Concept/02_saas_business_model.md` | Move to `docs/archive/superseded/` | `topics/README.md` line 30, `03_user_personas_and_roles.md` line 62 |
| `docs/reference/status_history/future_saas_cinema_website.md` | Move to `docs/archive/superseded/` | `test_phase6_features_static.py` line 107 |
| `docs/architecture/guidelines/CODING_GUIDELINES.md` | Remove, old copy of `coding-guidelines.md` | `README.md` 115, `AGENT.md` 5 and 132, `AGENTS.md` 172, `code-style-guide.md` 4, `SECURITY_AUDIT.md` 4, `TESTING_AND_QA.md` 4, `LANGUAGE_AND_RBAC_GOVERNANCE.md` 4, `CODE_GUIDELINES.md` 5 |
| `docs/architecture/guidelines/ARCHITECTURE.md` | Remove, old copy of `high-level-architecture.md` | `AGENT.md` 6, `AGENTS.md` 172, `09_Testing_QA_and_Operations/archive/SUMMARY.md` 14 |
| `docs/architecture/guidelines/GUIDELINES.md` | Move its section 4 to `agent-routing.md`, then remove | `AGENT.md` 4 and 25, `AGENTS.md` 15 and 172, `topics/README.md` 121, `current_state.md` 99, three files in `slice_blueprints/` |
| `docs/architecture/adr/00_INDEX.md` | Merge into `adr/README.md` | none found |
| Waves Rev84, Rev85 ContainerControl, Rev86, Rev88, Rev89 in `00_OPEN_TOPICS/` | Move to `docs/completed/waves/`; each has a completion report | `AGENT.md` 58 and 60, `topics/README.md` 149 to 166, `OPEN_TOPICS_STATUS.md` 23 to 34, `ADR-Rev86-01` 15, two files in `08_DevOps_Security_and_Deployment/`, `test_rev88_gastro_dolibarr.py` 210 |

`docs/archive/README.md` allows summaries only. Add one sentence that the two moved files are kept in full.
Rev83 stays active, because its slice plan still lists unfinished parts.

## 2. Text corrections

| File | Correction |
|---|---|
| `docs/project/topics/README.md` 13 to 16 | Describe the system of one cinema; remove SaaS and multi-tenant |
| `docs/project/topics/README.md` 65 | Remove tenant overrides |
| `docs/project/topics/README.md` 143 to 157 | Say that no Rust source is in the repository; the Python version is `dev_and_test/cinema_containercontrol_py` |
| `03_user_personas_and_roles.md` 17 | Remove tenants |
| `01_high_level_architecture.md` 46 and 65 | Session time is 4 hours; remove the multi-tenancy link |
| `03_tech_stack_and_adr.md` 34 | Remove per-tenant colours |
| `01_api_design_guidelines.md` 35 | Replace the tenant rule: never expose data of other customers |
| `03_endpoints_specification.md` 30 | Remove `admin_tenant`; check `admin_shifts`, which exists again |
| `03_design_system_and_theming.md` 8 | Remove tenant overrides |
| `coding-guidelines.md` 122 | `admin_shifts` exists again; remove it from the list of removed pages |
| `high-level-architecture.md` 19, 33 and 116 | Same Rust correction |
| `AGENT.md` 44, 60, 139 and 264; `01_infrastructure_and_containers.md` 29 to 39 | Same Rust correction |
| `docs/toolbox/pipelines/comfyui-asset-spec.md` 237 | Flux is not the fast default on this computer. The toolbox is frozen; needs approval |
| `02_app_accounts.md` in `dev_and_test/credentials/` | See TD-07 |

Historical reports keep their old wording.

## 3. Line limit

New text for the rule: "Markdown files stay under 350 lines or start with a table of contents. Code files
have no line limit."

| File | Lines |
|---|---|
| `AGENTS.md` | 107, 114, 205, 249 |
| `AGENT.md` | 320 |
| `docs/README.md` | 109 |
| `docs/design/pos-kiosk-ui-spec.md` | 76 |
| `docs/design/cinemacontrol-tms-ui-spec.md` | 73 |
| `docs/reference/audit/01_DEEP_CODE_AND_UI_CHECKLIST.md` | 15 |

The code checks are listed in [code improvements](code-improvements/01-code-improvements.md), section 7.

Three files are longer than 350 lines. `CINEHAUS_Frankfurt_Master_Specification_v7_EN.md` has a table of
contents. Check `GUIDE.md` (509) and `CHANGELOG.md` (443) in `docs/toolbox/ai_toolbox/`.

## 4. Broken links

| File | Count | New target |
|---|---|---|
| `guidelines/CODING_GUIDELINES.md`, `guidelines/GUIDELINES.md` | 2 | Ends with the files |
| `GUIDE_Test_Environment.md` | 1 | `../../../dev_and_test/credentials/02_app_accounts.md` |
| `guides/setup/media_assets.md` | 1 | `../../../dev_and_test/assets/dev_test_media/README.md` |
| `00_OPEN_TOPICS/00_EXECUTION_PLAN.md`, six `SPEC_` files | 6 | `../99_undievinet/SUMMARY.md` |
| `OPEN_TOPICS_STATUS_rev65_archive.md` | 1 | `../PLAN_POS_BOOKING_PDF_ACCOUNTING.md` |
| `OPEN_TOPICS_STATUS_rev65_archive_part2.md` | 2 | `../99_undievinet/SUMMARY.md` and `00_EXECUTION_PLAN.md` |
| `05_topic_intake_queue.md` | 1 | `../09_Testing_QA_and_Operations/archive/SUMMARY.md` |
| Links to `02_saas_multi_tenancy.md` | 4 | Remove |
| `docs/toolbox/` | 13 | Folder is frozen; correct only after approval |

## 5. Old paths in code and tests

Several tests and scripts name folders that no longer exist, for example `docs/03_guides`,
`docs/04_status_and_history`, `docs/01_project_topics` and `docs/05_openapi`. Check whether the tests fail
or map the paths, then use the current ones.

| File | Current path |
|---|---|
| `test_phase1_security_static.py`, `test_phase2_foundation_static.py` | `docs/guides/03_guides/`, `docs/reference/status_history/` |
| `test_rev88_gastro_dolibarr.py` | `docs/project/topics/07_Cinema_Domain_and_Features/`, `docs/completed/waves/` |
| `verify_rev83.sh`, `verify_rev84.sh` | `docs/reference/openapi/` |
| `scripts/generate_cinema_assets.py` | `docs/toolbox/pipelines/comfyui-asset-spec.md` |
| `README.md` 141, `PLAN.md` 6, `TASKS.md` 4 | `docs/completed/waves/`, this roadmap |

## 6. Order

1. Copy the new files.
2. Correct texts, line limit and links.
3. Move the waves and the two SaaS documents with their references.
4. Remove the old copies after approval.
5. Update `docs/README.md` and run the link check again. Goal: no broken link outside `docs/toolbox/`.
