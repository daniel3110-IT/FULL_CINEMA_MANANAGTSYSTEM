# `scripts/` — Operational one-command helpers (Dev/Test)

| Script | Purpose |
|---|---|
| `test_setup.sh [--clean \| --with-demo]` | Start the quick Docker stack (`docker-compose.dev.yml`), wait for the DB, then either run the **clean install** (`dev_and_test/tes_seed/install_clean.php` — schema + initial website admin only) or seed the **full Dev/Test demo dataset** (`dev_and_test/tes_seed/seed_all.php`), then verify the homepage answers HTTP 200. |
| `test_reset.sh [--clean \| --with-demo]` | Tear down the quick stack **including volumes** and re-create a fresh environment with the same mode. Destructive. |
| `seed_dev.sh [--synthetic]` | Re-run the Dev/Test demo seed chain against the already running stack (idempotent). |

Related:

- `docker-compose.dev.yml` — quick stack: web (:8081) + MariaDB 11.4 (+ phpMyAdmin via `--profile tools`, :8082). Project name `cinehaus-quickdev`.
- `database/seeds/dev_test/` — the Dev/Test seed bundle (PHP chain + SQL files + manifest).
- `dev_and_test/` — full dev stack (LDAP, Nextcloud, Stalwart, simulators, tests, Control Center).
- Guides: `docs/guides/setup/quick_start.md` (clean baseline), `docs/guides/setup/seed_dev_test.md` (seeded dataset).

```bash
# quick start
bash scripts/test_setup.sh --clean
bash scripts/test_setup.sh --with-demo
bash scripts/test_reset.sh --with-demo
```
