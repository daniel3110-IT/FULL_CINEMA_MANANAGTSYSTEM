# CINEHAUS — Dev/Test Seed Bundle (`database/seeds/dev_test/`)

> **Dev/Test ONLY.** Nothing in this directory may be imported into a
> production installation. Production uses the clean install
> (`php dev_and_test/tes_seed/install_clean.php`) — see `docs/guides/setup/quick_start.md`.

Two-mode initialisation (Rev. 70):

| Mode | Entry point | What happens |
|---|---|---|
| **A — Clean / Production** | `php dev_and_test/tes_seed/install_clean.php --login=<admin> --password=<pw>` | Full DDL from `app/sql/cinehausdb.sql`, **all demo/test seed rows skipped**, initial website admin (`Rolle='mgmt'`) + DB account created. |
| **B — Dev/Test demo data** | `php dev_and_test/tes_seed/seed_all.php` (PHP chain) and/or `sql/` files below (SQL-only path) | Populates test users, movies, showtimes, bookings, members, POS demo data, etc. |

## 1. PHP seeder chain (canonical, idempotent)

`dev_and_test/tes_seed/seed_all.php` runs the seeders in order (each in its own PHP process):

| Seeder | Content | Fixed ID band |
|---|---|---|
| `seed_test_data.php` | test users, bookings, vouchers, guest book | users 100–105, bookings 9001–9099 |
| `seed_personal.php` | 8 test users + 4 staff + admin + members | users 200+ |
| `seed_bulk.php` | admin + named staff + ~440 bulk records | members up to 2050, bookings 9500–9799 |
| `seed_demo_data.php` | 150 dashboard records | users 201–220 |
| `seed_news.php` | demo news | 6001–6007 |
| `seed_films.php` | catalogue expansion | — |
| `seed_movies_2026.php` | 22 Now Showing / Upcoming movies + showtimes | films 401–422 |
| `seed_archive_collections.php` | 30 archive/classics + 8 collections | films 501–530 |
| `seed_members_expanded.php` | 150 members + watchlist/journal/prefs | 2001–2150 |
| `import_knowledge.php` | knowledge base MD → `WikiArtikel` | — |
| `seed_sim_test_data.php` | payment/receipt simulation records | — |
| `seed_synthetic.php` | synthetic generator (`--mit-synthetic`) | 50000–79999 |

## 2. SQL-only seed files (this directory, `sql/`)

For setups without a PHP CLI (or for a pure-SQL import path):

| File | Content | Import order |
|---|---|---|
| `sql/01_seed_accounts.sql` | all accounts with fixed argon2id hashes (test customers 110–117, staff 120–123, demo admin `admin@cinehaus.local`, Admin Haupt 160, 6 named employees 170–175, 20 members 180–199) | after `app/sql/00_setup_db_and_users.sql` + `app/sql/cinehausdb.sql` |
| `sql/02_seed_bulk.sql` | ~440 bulk records (300 reservations incl. seat occupancy + snack positions, 50 vouchers, 20 payments + invoices, 50 guestbook entries) | after 01 |
| `sql/04_archive_seed_films.sql` | archive/classic films seed | optional |
| `sql/05_archive_seed_users.sql` | archive users seed | optional |
| `sql/06_archive_seed_reviews.sql` | archive reviews seed | optional |
| `sql/07_archive_seed_transactions.sql` | archive transactions seed | optional |
| `sql/08_seed_media_and_test.sql` | media/test seed | optional |
| `sql/10_seed_film_expansion.sql` | film catalogue expansion seed | optional |

`01` and `02` are **generated** by `app/tools/generate_sql_seeds.py`
(deterministic; requires `argon2-cffi` only for generation, not for import).
The generator is covered by `dev_and_test/tests/test_sql_seeds.py`.

## 3. One-command shortcuts

```bash
# PHP chain (host or container):
php dev_and_test/tes_seed/seed_all.php
docker exec cinehaus-web php cli/seed_all.php

# SQL-only path (clean DB first):
bash database/seeds/dev_test/run_dev_test_seeds.sh            # needs MARIADB_ROOT_PASS or KINO_DB_ROOT_PASS
```

Docker quick stack: `bash scripts/test_setup.sh --with-demo`
(see `docs/guides/setup/seed_dev_test.md`).

## 4. Manifest

`seed_manifest.json` lists every seeder with its path, type, and ID band —
machine-readable for tooling (Control Center, CI, future Testcontainers).

## 5. Additional seed orchestrators (Rev. 71–85)

- `php dev_and_test/tes_seed/seed_massive.php` — massive deterministic dataset (customers 50000+,
  LDAP staff 80000+, F&B 90000+, movies 95000+; bands in `seed_manifest.json`).
- `php dev_and_test/tes_seed/seed_rev85.php [--only=a,b] [--reset]` — Rev. 85 modules: `ldap_staff`,
  `customers_orgs`, `fnb_catalog`, `fanshop`, `movies_imdb`, `news_events`, `hall_tech`.
- `php dev_and_test/tes_seed/seed_sim_test_data.php [--benutzer=N]` — payment/receipt simulation
  records (optional, not part of the `seed_all.php` chain).
- Note: the `seed_all.php` header docblock still lists only 5 seeders — the actual chain
  runs 10 (table §1); docblock fix tracked in Deepdrift report 04 (B-08).
