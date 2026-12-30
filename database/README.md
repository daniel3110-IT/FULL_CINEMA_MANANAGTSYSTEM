# `database/` — Dev/Test seed layer

The application's single schema file lives in `app/sql/cinehausdb.sql`
(idempotent DDL + structural data; imported as root only).

This directory holds the **Dev/Test seed bundle** (Mode B — never production):

| Path | Purpose |
|---|---|
| `seeds/dev_test/README.md` | Overview: two-mode initialisation (clean vs. demo), seeder chain, SQL import order |
| `seeds/dev_test/sql/` | SQL-only seed files (accounts, bulk data, archive seeds, film expansion) |
| `seeds/dev_test/seed_manifest.json` | Machine-readable list of every seeder + fixed ID bands |
| `seeds/dev_test/run_dev_test_seeds.sh` | SQL-only runner (`mariadb`/`mysql` CLI, privileged import) |

Clean/production install (Mode A): `php dev_and_test/tes_seed/install_clean.php` — schema
without any demo/test rows plus the mandatory initial website admin account.

Quick Docker Dev/Test stack: `bash scripts/test_setup.sh [--clean|--with-demo]`
(see `docker-compose.dev.yml`, `scripts/README.md`, `docs/guides/setup/`).
