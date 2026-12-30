# dev_and_test/demo_data — Centralized Dev/Test Demo Data

> Wave `refactor_media_data_separation` (2026-12-29).
> **Dev/Test ONLY — never copied into a production handover or image.**

This folder is the single index for every demo/test dataset in the repository.
Nothing here is loaded automatically by the production path; `APP_ENV=prod`
boots from `database/master_db.sql` (DDL + system lookups only).

## 1. Structure

| Folder | Content | Canonical source |
|---|---|---|
| `sql/` | Modular demo SQL seeds (`90_*` extracted from `cinehausdb.sql`, `91_modules_seed.sql`) | generated / hand-maintained |
| `openldap/` | Demo employee accounts, groups, mail configs | see `openldap/README.md` (points at `dev_and_test/docker_containers/ldap/` + `dev_and_test/tes_seed/seed_ldap_users.py`) |
| `nextcloud/` | Demo files and Nextcloud test data | see `nextcloud/README.md` (orchestrated by `dev_and_test/tes_seed/orchestrator.py`) |
| `dolibarr/` | ERP/inventory test data | see `dolibarr/README.md` (`dev_and_test/tes_seed/seed_dolibarr_records.py`) |
| `config/` | Demo config (`integrations.demo.json`) and test configs | copy of `docker_containers/integrations.example.json` |
| `assets/` | Demo assets + interactive-map test data | `assets/interactive-map/` skeleton |
| `media/` | Exact mirror of `app/media/` (images, videos, audio) | written by `dev_and_test/sync_demo_media.py` |
| `profiles/` | Environment presets (`minimal_cinema.env`, `standard_cinema.env`, `full_enterprise.env`) | hand-maintained |

`manifest.json` is the machine-readable index of this tree (folder → source).

## 2. How data gets loaded (Dev/Test)

| Tool | Purpose |
|---|---|
| `bash scripts/test_setup.sh --with-demo` | one-command quick-dev stack + PHP seed chain (`dev_and_test/tes_seed/seed_all.php`) |
| `python3 dev_and_test/seed_cli.py seed --module=static` | load `sql/90_schema_demo_seeds_partNNN.sql` (static demo rows extracted from the schema) |
| `python3 dev_and_test/seed_cli.py seed --module=modules` | load `sql/91_modules_seed.sql` |
| `python3 dev_and_test/seed_cli.py seed --profile=minimal_cinema` | profile-driven selection (see `profiles/`) |
| `python3 dev_and_test/sync_demo_media.py --watch` | mirror new/changed `app/media/` files into `media/` while developing |
| `dev_and_test/tes_seed/orchestrator.py` | LDAP / Nextcloud / Dolibarr / Invoice Ninja demo orchestration |

## 3. Safety rules

1. Never reference this folder from `app/`, the `Dockerfile` or a production compose file.
2. Seed credentials are fictional (`dev_and_test/credentials/`); never put real secrets here.
3. SQL seeds stay idempotent (`INSERT IGNORE` / guarded `UPDATE`) with documented ID bands.
4. `sql/90_*` parts are machine-generated (wave generator, see
   `docs/project_planning/refactor_media_data_separation/04_CLEAN_SCHEMA_AND_SEED_CLI.md`) —
   do not edit by hand; regenerate instead.
5. Production baseline: `database/master_db.sql` — zero demo rows.
