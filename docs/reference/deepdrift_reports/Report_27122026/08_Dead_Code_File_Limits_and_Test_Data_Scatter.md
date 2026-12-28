# 08 — Dead Code, File Limits & Test Data Scatter

> **Wave:** Deepdrift Audit · **Date:** 2026-12-27 · **Baseline:** Rev. 107 (measured) · **Tier:** T3 · **Language:** English.
> **Scope:** dead files, duplicated logic, files exceeding the 350-line limit, and a complete inventory of test datasets, mock JSON, fixtures and seed scripts for consolidation into `dev_and_test/`. No deletions performed.

## 1. Method

- Line counts via `find … -exec wc -l {} +` over `app/`, `docs/`, `dev_and_test/`, `scripts/`.
- Cap references: `AGENTS.md:106,111` (350-line anti-drift rule) — see report 07 DOC-08 for the conflicting soft limits in `docs/architecture/guidelines/CODING_GUIDELINES.md:61-69`.
- Seed/test-data inventory via `find` name scan + JSON scan (`*.json` outside `.venv`), plus composition files.

## 2. Files exceeding the 350-line cap

### 2.1 PHP under `app/` — 22 files (66,129 PHP lines total in `app/`)

| # | Lines | File | Sev | Suggested split |
|---:|---:|---|---|---|
| 1 | 853 | `app/views/admin_system.php` | HIGH | partials under `views/admin_system/` (sections: security, mail, simulators) |
| 2 | 820 | `app/includes/auth.php` | HIGH | `includes/auth/{session,roles,rbac_map,guards}.php` |
| 3 | 782 | `app/cli/seed_synthetic.php` | MEDIUM | per-module generators (mirror `app/cli/seed_massive/` package style) |
| 4 | 683 | `app/api/index.php` | MEDIUM | per-domain handler includes (report 04 BE-05) |
| 5 | 633 | `app/includes/ldap_client.php` | MEDIUM | split connection/query/provisioning |
| 6 | 601 | `app/index.php` | LOW | enum + alias map extract to `includes/routes.php` |
| 7 | 570 | `app/views/admin_ai.php` | MEDIUM | partials |
| 8 | 521 | `app/controllers/admin_films.php` | MEDIUM | CRUD vs media handling |
| 9 | 491 | `app/includes/header.php` | MEDIUM | nav/megamenu partials |
| 10 | 478 | `app/tools/fetch_posters.php` | LOW | tool-internal helper file |
| 11 | 465 | `app/controllers/seats.php` | MEDIUM | seat lock/price/loyalty steps already separate includes — thin controller |
| 12 | 461 | `app/cli/seed_test_data.php` | LOW | data arrays to `seed_data/` include |
| 13 | 456 | `app/includes/ai.php` | MEDIUM | provider/config split |
| 14 | 443 | `app/cli/seed_members_expanded.php` | LOW | data vs runner |
| 15 | 435 | `app/controllers/admin_system.php` | MEDIUM | settings groups |
| 16 | 431 | `app/includes/image_bridge.php` | MEDIUM | provider adapters |
| 17 | 409 | `app/controllers/admin_accounting.php` | MEDIUM | export handlers |
| 18 | 388 | `app/cli/seed_bulk.php` | LOW | data vs runner |
| 19 | 375 | `app/includes/mail.php` | LOW | transport vs template |
| 20 | 365 | `app/controllers/admin_schedule.php` | LOW | grid vs CSV ops |
| 21 | 352 | `app/views/admin_nextcloud.php` | LOW | partials |
| 22 | 352 | `app/includes/gastro_catalog.php` | LOW | shared catalog partial |

### 2.2 CSS / JS

| Lines | File | Sev | Fix |
|---:|---|---|---|
| 1,124 | `app/assets/css/components.css` | HIGH | split into `components/*.css` (report 05 FE-01) |
| 400 | `app/assets/css/pos_workspace.css` | MEDIUM | split POS sections (FE-02) |

### 2.3 Markdown

7 docs > 350 lines — **all under archive paths** (largest 1,119 lines: `docs/project/topics/09_Testing_QA_and_Operations/archive/rcode_capture-code-implementer/doku/chat/01_PLANUNG_PHASE2_BUNDLE.md`) → LOW, leave historical (report 07 DOC-12).
Root docs are within budget: `AGENT.md` 266, `FEATURES.md` 225, `AGENTS.md` 219.

## 3. Dead code, duplicates & stray artifacts

| Finding | Sev | Evidence |
|---|---|---|
| `admin_containers` route + page kept (deprecated Rev. 58, read-only, no nav) | LOW | `app/index.php:99`; `app/pages/admin_containers.php`; `SYSTEM_OVERVIEW_AND_SITEMAP.md:108` |
| Near-duplicate seed trio for gastronomy | MEDIUM | `app/cli/seed_gastro_demo.php`, `seed_gastro_demo_data.php`, `seed_gastro_demo_data2.php` |
| Shop-product seeder triple | MEDIUM | `app/cli/seed_shop_products.php`, `seed_shop_products_data.php`, `seed_shop_products_dolibarr.php` |
| 3 duplicated JSON envelope helper pairs | MEDIUM | `app/api/index.php:31-65`; `app/api/v2.php:32-43`; `app/api/internal.php:26-37` |
| Brand CSS duplication `cinehaus.css` + `cinehouse.css` | LOW | `app/assets/css/` (31 files) |
| `__pycache__` dirs inside the tree | LOW | `app/tools/__pycache__/`, `dev_and_test/seeding/__pycache__/`, `dev_and_test/tools_dev/__pycache__/`, `scripts/__pycache__/` |
| `.venv` 17 MB on disk (untracked, regenerable) | LOW | `dev_and_test/cinema_containercontrol_py/.venv`; `git ls-files …/.venv` = 0 |
| Empty stray root dirs | LOW | `output_test/`, `planning/` |
| 3 deleted gallery SVGs in working tree | LOW | `git status`: `D app/media/gallery/Cinehaus_Abend_003.svg`, `…Foyer_002.svg`, `…Saal_001.svg` |
| 47-entry legacy alias map (intentional; bookmark safety) | INFO | `app/index.php:342-382` — keep |
| Dual registry JSON (54 vs 60 services) | HIGH | report 02 ARCH-04 |

## 4. Test datasets, mocks, fixtures & seed scripts — complete location inventory

> `AGENT.md:44` keeps app seeders in `app/cli/` (canonical); `AGENT.md:46,128` designates `dev_and_test/` as the home for all non-production assets. The inventory below maps what exists today.

### 4.1 `app/cli/` — 26 `seed_*.php` + 2 seed sub-packages (12 module files)

| Group | Files |
|---|---|
| Orchestrator | `seed_all.php` (docblock lists only 5 legacy seeders — stale) |
| Core data | `seed_test_data.php` (461 ln), `seed_demo_data.php`, `seed_films.php`, `seed_news.php`, `seed_news_bilingual.php`, `seed_knowledge.php` |
| Bulk/synthetic | `seed_bulk.php` (388 ln), `seed_synthetic.php` (782 ln), `seed_massive.php` + `seed_massive/` (catalog, concessions_erp, customers, staff) |
| People/IAM | `seed_personal.php`, `seed_mgmt.php`, `seed_mode_accounts.php`, `seed_members_expanded.php` (443 ln), `seed_rev85.php` + `seed_rev85/` (8 modules: _common, customers_orgs, fanshop, fnb_catalog, hall_tech, ldap_staff, movies_imdb, news_events) |
| Catalog/venue | `seed_movies_2026.php`, `seed_schedule_1year.php`, `seed_archive_collections.php`, `seed_craft_assets.php`, `seed_shop_products.php` + `seed_shop_products_data.php` + `seed_shop_products_dolibarr.php` |
| Gastronomy | `seed_gastro_demo.php` + `seed_gastro_demo_data.php` + `seed_gastro_demo_data2.php` (triple) |
| Simulation | `seed_sim_test_data.php` |

### 4.2 `database/seeds/dev_test/` — Mode-B bundle (never production)

`sql/01_seed_accounts.sql`, `sql/02_seed_bulk.sql`, `sql/08_seed_media_and_test.sql`, `sql/10_seed_film_expansion.sql`, `seed_manifest.json`, `run_dev_test_seeds.sh`, `README.md`.

### 4.3 `dev_and_test/seeding/` — external-service seeders (Python, 9 modules)

`seed_common.py`, `seed_dolibarr_records.py`, `seed_email_traffic.py`, `seed_invoiceninja.py`, `seed_ldap_users.py`, `seed_matrix_messages.py`, `seed_nextcloud_events.py`, `seed_nextcloud_files.py`, `seed_talk_messages.py` + `checkpoint.json` + `__pycache__/`.

### 4.4 `dev_and_test/tools_dev/`

`seed_dolibarr_demo.py`, `seed_invoiceninja_demo.py`, `seed_nextcloud_demo.py`, `seed_media_assets.py`, `seed_infra.sh`, `gui_tabs/seeds.py`; state/registry JSON: `stack_registry.json`, `stalwart_mailboxes_state.json`; `__pycache__/`.

### 4.5 `dev_and_test/tests/`

`seed_simulatedata.py`, `seed_testaccounts.py`, `rbac_matrix.csv` (+ pytest/unittest suites `test_*.py`, `smoke.sh`, `api_smoke.php`, `quality_gate.sh`, `restore_test.sh`). `dev_and_test/e2e/`: `conftest.py`, `ldap_proxy.php`, `test_all_services_auth.py`.

### 4.6 `dev_and_test/docker_containers/` + `dev_and_test/simulations/`

- `docker_containers/bin/seed_demo_services.sh`, `bin/preflight.sh`, `bin/ldap-render.sh`, `bin/db-sync-credentials.sh`, `bin/db-ensure-schema.sh`; `integrations.json` + `integrations.example.json`; `stalwart/.cache/welcome-seed.log`.
- `simulations/pos_terminal_state.json` (POS state fixture); mock servers `credit_card/`, `mail/`, `paypal/`, `stripe/`, `_common/`; `services/pos_payment_simulator/`; `simctl.sh`.

### 4.7 `scripts/` and media fixtures

`scripts/seed_dev.sh`, `scripts/seed_dolibarr_gastro.php`, `scripts/seed_dolibarr_gastro_data.php`, `scripts/test_setup.sh`, `scripts/test_reset.sh`, `scripts/assets_manifest.json`, `scripts/cinema_asset_workflows.py`, `scripts/generate_cinema_assets.py`, `__pycache__/`.
Media: `dev_and_test/test_assets_media/` (`asset_manifest.json`, `cinema_assets/`, `media/`), `dev_and_test/assets/` (`dev_test_media/`), `dev_and_test/credentials/` (`credentials.json`, `04_seed_data.md`).

### 4.8 JSON fixtures/states measured (10 files in `dev_and_test/`, `.venv` excluded)

`seeding/checkpoint.json` · `simulations/pos_terminal_state.json` · `credentials/credentials.json` · `test_assets_media/asset_manifest.json` · `cinema_containercontrol_py/container_registry.json` · `docker_containers/integrations.example.json` · `docker_containers/integrations.json` · `docker_containers/stalwart/config.json` · `tools_dev/stalwart_mailboxes_state.json` · `tools_dev/stack_registry.json`.

### 4.9 Static seed data & generators

`app/sql/cinehausdb.sql` (films 1–10, halls 1–9, seat_classes, specials 1–9, configurations, news — `:132-167,202-211,241-245,286-305`); generator `app/tools/generate_sql_seeds.py` (+ `__pycache__/`).

## 5. Consolidation plan into `dev_and_test/`

| Source | Action | Target |
|---|---|---|
| `app/cli/seed_*` + sub-packages | **stay** (canonical, `AGENT.md:44`) | register all modules in one manifest + fix `seed_all.php` docblock |
| `database/seeds/dev_test/` | stay (Mode-B bundle) | unchanged |
| `dev_and_test/seeding/` | becomes the single home for cross-service seeders | add `README.md` index + absorb below |
| `dev_and_test/tools_dev/seed_*.py`, `seed_infra.sh` | move | `dev_and_test/seeding/tools/` (thin wrappers allowed in `tools_dev/`) |
| `scripts/seed_dolibarr_gastro*.php` (+ data file) | move data+logic | `dev_and_test/seeding/dolibarr/` |
| `dev_and_test/tests/seed_simulatedata.py`, `seed_testaccounts.py` | move | `dev_and_test/seeding/` |
| `app/cli/seed_gastro_demo*.php` (×3) | merge into one seeder | `app/cli/seed_gastro_demo.php` |
| `app/cli/seed_shop_products*.php` (×3) | merge data+runner pair | `app/cli/seed_shop_products.php` + `_data.php` |
| `__pycache__/` dirs (4) | delete (regenerable) | — |
| `.venv` (17 MB) | delete locally (`requirements.txt` stays) | — |
| `output_test/`, `planning/` | delete or document | — |
| `pos_terminal_state.json`, mock dirs | stay (runtime fixtures) | document in simulations README |

## 6. Findings register

| ID | Sev | Finding | Evidence | Fix |
|---|---|---|---|---|
| TD-01 | MEDIUM | Seed/test-data scatter across 6 roots | §4.1–§4.9 | consolidation plan §5 |
| TD-02 | MEDIUM | Duplicate seeder triples (gastro ×3, shop ×3) | §4.1 | merge |
| TD-03 | LOW | `seed_all.php` docblock lists only 5 seeders | `app/cli/seed_all.php:79-86` | update docblock |
| TD-04 | LOW | `__pycache__/` artifacts in 4 tree locations | §3 | delete |
| TD-05 | LOW | `.venv` 17 MB on disk (untracked) | §3 | delete locally |
| TD-06 | LOW | Empty root dirs `output_test/`, `planning/` | §3 | delete/document |
| TD-07 | LOW | 3 gallery SVGs deleted in working tree | `git status` | confirm intent (human) |
| TD-08 | MEDIUM | No master seed manifest beyond `database/seeds/dev_test/seed_manifest.json` | §4.2 | create `dev_and_test/seeding/seed_manifest.json` |
| TD-09 | LOW | 10 dispersed JSON fixtures/states | §4.8 | index them in seeding README |
| TD-10 | HIGH | 22 PHP files >350 lines (+2 CSS) | §2 | split per table |
| TD-11 | HIGH | Dual registry divergence | report 02 ARCH-04 | single source v2 |

*No file was deleted or moved by this audit cycle (docs-only reports).*