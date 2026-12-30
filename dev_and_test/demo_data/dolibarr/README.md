# demo_data/dolibarr — ERP / Inventory Test Data

> Dev/Test only. Orchestrated by `dev_and_test/tes_seed/orchestrator.py`.

| Need | Canonical path |
|---|---|
| Company/contact/record seeder | `dev_and_test/tes_seed/seed_dolibarr_records.py` |
| Gastronomy catalog seeder | `scripts/seed_dolibarr_gastro.php` |
| Invoice Ninja demo seeder | `dev_and_test/tes_seed/seed_invoiceninja.py` |
| Demo service env values | `dev_and_test/docker_containers/.env.example` (`DOLIBARR_*`) |

The deterministic REST API key used by the demo seeders is fictional and lives
only in the gitignored `.env` copies — never in this folder.
