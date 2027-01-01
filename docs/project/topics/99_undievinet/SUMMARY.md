# SUMMARY — `99_undievinet/` (Rev. 65–71 planning wave, consolidated 2027-01-01)

> **Status: archived summary.** The Rev. 65–71-era specification bundle
> (11 SPEC_* files, POS/accounting drafts, SSO plan, audit reports) was
> consolidated into this summary during the 2027-01-01 docs restructure.
> Originals removed. Everything listed here has since been implemented in
> Rev. 83–121+.

## What this folder used to hold

| Original doc | Topic | Delivered by / successor |
|---|---|---|
| `SPEC_cinema_control_center.md` | Cinema Control Center spec | `dev_and_test/cinema_containercontrol/` (Rust GUI, Rev. 86) |
| `SPEC_control_gui_upgrade.md` | Control GUI upgrade | same (Rev. 86/87) |
| `SPEC_dev_containers_and_simulators.md` | dev containers + simulator mesh | `dev_and_test/docker_containers/` · `dev_and_test/simulations/` |
| `SPEC_erp_bidirectional_integration.md` · `SPEC_nextcloud_and_erp_integration.md` | Nextcloud/ERP sync | `integration_orchestrator.php` + `includes/sync/` (Rev. 85+) |
| `SPEC_event_lifecycle_state_machine.md` | event lifecycle | reservation state machine (`project/topics/07_Cinema_Domain_and_Features/`) |
| `SPEC_massive_seed_data_engine.md` · `SPEC_test_data_blueprint_2000.md` | seed data engine | `dev_and_test/tes_seed/` + `database/seeds/dev_test/` |
| `SPEC_nc_group_folder_provisioning.md` · `SPEC_nc_planning_calendar_deck.md` | Nextcloud provisioning | `includes/nextcloud_client.php` |
| `SPEC_rbac_roles_and_ldap.md` | RBAC + LDAP spec | `app/includes/auth.php` + Rev. 92 LDAP role consolidation |
| `SSO_AUTHENTIK_INTEGRATION_PLAN.md` | Authentik SSO plan | Authentik stack (Rev. 87+, `--profile sso`) |
| `01_POS_Kassensystem_Redesign.md` · `02_Rechnungswesen_Kassenauswertung.md` | POS redesign + accounting | POS routes (Rev. 112+) + accounting export |
| `03_Admin_KI_Cleanup.md` | admin AI cleanup | done via Rev. 83–87 waves |
| `UI_UX_REDESIGN_KINOPLAN_POS_AND_SIMULATIONS.md` | UI/UX redesign plan | [`docs/design/`](../../../design/README.md) |
| `AUDIT_AND_CLEANUP_REPORT.md` · `AUDIT_AND_ASSET_MIGRATION_REPORT.md` | 2026-12-21 audit & `kino/`→`app/` + asset migration reports | [`docs/reference/status_history/current_state.md`](../../../reference/status_history/current_state.md) |
| `exdet_fecher.md` | scratch notes | — (dropped) |

## Key facts retained

- Wave registers for later waves live in
  [`../00_OPEN_TOPICS/`](../00_OPEN_TOPICS) — this folder predates them.
- Rule: archive content is reference only — never add new content here.
