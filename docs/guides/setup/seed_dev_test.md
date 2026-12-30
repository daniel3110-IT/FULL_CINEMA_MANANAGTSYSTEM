# Dev/Test Seeded Setup — One-Command Test Dataset

> **Audience:** developers and testers who want a fully populated Dev/Test
> instance (test users, customers, movies, showtimes, collections, 150+
> members, bookings, POS demo items).
> **Prerequisite:** a working clean setup — see [`quick_start.md`](quick_start.md).
> **Related:** [`quick_start.md`](quick_start.md) · [`troubleshooting.md`](troubleshooting.md) ·
> `dev_and_test/credentials/00_README.md` (fictional demo credentials).

> **Mode B of the two-mode initialisation (Rev. 70):** everything in this guide
> is **Dev/Test-only** — never run these seeders in production. The clean
> production path (schema + initial admin only) is
> [`quick_start.md`](quick_start.md) → `dev_and_test/tes_seed/install_clean.php`, which
> skips the static catalogue rows that still ship inside
> `app/sql/cinehausdb.sql` (snacks, news, wiki articles, film series).
> The `dev_and_test/tes_seed/seed_*.php` scripts below plus `seed_all.php` form the
> dedicated Dev/Test seed bundle for a fully populated instance.

---

## 1. What the seed dataset contains

| Source | Content | ID band (fixed) |
|---|---|---|
| `dev_and_test/tes_seed/seed_test_data.php` | test users, bookings, vouchers, guest book | users 100–105, bookings 9001–9099 |
| `dev_and_test/tes_seed/seed_personal.php` | 8 test users + 4 staff + admin + members | 200– |
| `dev_and_test/tes_seed/seed_bulk.php` | admin + named staff + ~440 bulk records | members up to 2050, bookings 9500–9799 |
| `dev_and_test/tes_seed/seed_demo_data.php` | 150 dashboard records | users 201–220 |
| `dev_and_test/tes_seed/seed_news.php` | demo news | 6001–6007 |
| `dev_and_test/tes_seed/seed_films.php` | catalogue expansion | — |
| `dev_and_test/tes_seed/seed_movies_2026.php` | 22 Now Showing / Upcoming movies + showtimes | films 401–422 |
| `dev_and_test/tes_seed/seed_archive_collections.php` | 30 archive/classics + 8 collections | films 501–530 |
| `dev_and_test/tes_seed/seed_members_expanded.php` | 150 members + watchlist/journal/prefs | 2001–2150 |
| `dev_and_test/tes_seed/import_knowledge.php` | knowledge base MD → `WikiArtikel` | — |
| `dev_and_test/tes_seed/seed_sim_test_data.php` | payment/receipt simulation records (`--benutzer=N`) | — |
| `dev_and_test/tes_seed/seed_synthetic.php` | synthetic generator (+40 per module, via `--mit-synthetic`) | 50000–79999 |

All seeders are **idempotent** and use fixed ID bands — re-running refreshes
the same rows instead of duplicating them.

---

## 2. One command: all seeders in order

```bash
php dev_and_test/tes_seed/seed_all.php
```

- Runs every seeder in its own PHP process (a failing seeder aborts the chain).
- Pre-checks the DB connection first — a wrong `.env` fails fast with a clear
  hint (SQLSTATE 1045).
- Optional flags:

| Flag | Effect |
|---|---|
| `--ohne=seed_news.php,seed_films.php` | skip specific seeder files (full filename) |
| `--mit-synthetic` | append `seed_synthetic.php` (synthetic band 50000–79999) |

```bash
# skip modules
php dev_and_test/tes_seed/seed_all.php --ohne=seed_news.php,seed_films.php

# with synthetic data
php dev_and_test/tes_seed/seed_all.php --mit-synthetic

# payment simulation dataset (e.g. 45 customers with receipts)
php dev_and_test/tes_seed/seed_sim_test_data.php --benutzer=45
```

---

## 3. Docker dev stack variant

### 3a. Quick stack — one command (recommended)

```bash
bash scripts/test_setup.sh --with-demo    # containers + schema + full seed chain
bash scripts/seed_dev.sh                  # re-seed a running stack (idempotent)
bash scripts/test_reset.sh --with-demo    # wipe + fresh seed (destructive)
```

- Compose file: `docker-compose.dev.yml` (web :8081 + MariaDB 11.4).
- Seed bundle home: **`database/seeds/dev_test/`** — contains the PHP chain entry
  (`dev_and_test/tes_seed/seed_all.php`), the SQL-only seed files (`sql/`), the machine-readable
  `seed_manifest.json` and the SQL runner `run_dev_test_seeds.sh`.

### 3b. Full dev stack (`dev_and_test/docker_containers/`)

```bash
bash dev_and_test/bin/demo.sh status      # inspect demo-data state
bash dev_and_test/bin/demo.sh import      # import schema
bash dev_and_test/bin/demo.sh seed        # run the seeder chain
bash dev_and_test/bin/demo.sh reset --yes # wipe + re-import + re-seed
```

Or inside the container:

```bash
docker exec cinehaus-web php cli/seed_all.php
```

---

## 4. Dry-run, reset and re-seed

| Task | Command / note |
|---|---|
| Preview before seeding | run the specific seeder with its `--dry-run` flag where available (`prune.php`, `restore_cinehaus.sh` support dry runs) |
| Wipe + full re-seed | `bash dev_and_test/bin/demo.sh reset --yes` (dev stack, destructive) |
| Re-seed without wiping | re-run `php dev_and_test/tes_seed/seed_all.php` — idempotent |
| Reset selected servers only | `php dev_and_test/tes_seed/seed_all.php --ohne=…` to skip |
| Backup before destructive ops | `bash dev_and_test/tools_dev/backup_cinehaus.sh` (SQL dump + JSON tables + SHA-256 sums) |

> **Never run reset commands against a database with data you want to keep.**
> `reset --yes` is destructive; `seed_all.php` only upserts.

---

## 4b. Media seed assets (Rev. 66)

The database seeders above populate DB rows only. The demo **media** (posters,
backdrops, badges, seat plans, gallery images) lives in the Dev/Test seed store
`dev_and_test/assets/dev_test_media/` and is seeded into the runtime dirs (copies):

```bash
python3 dev_and_test/tools_dev/seed_media_assets.py            # copy (default)
python3 dev_and_test/tools_dev/seed_media_assets.py --status   # missing=0 check
```

- Default **copies** the seed files (required for the Docker dev stacks, which mount only `app/`); `--link` creates host-only symlinks; `--clean` restores the production-clean baseline.
- Regenerate the deterministic assets (writes into the seed store):
  `python3 app/tools/generate_ui_icons.py` · `generate_movie_posters.py` · `generate_movie_backdrops.py`.
- Full model (Production vs. Dev/Test, constants, production handover): [`media_assets.md`](media_assets.md).

---

## 5. Verify the seeded state

```bash
# smoke + gates
bash dev_and_test/tests/smoke.sh http://localhost:8081
python3 dev_and_test/tools_dev/code_audit.py
bash dev_and_test/tests/verify_rev64.sh     # static + asset gates
SKIP_DB=1 SKIP_SEED=1 SKIP_HTTP=1 bash dev_and_test/tests/verify_rev63.sh
```

Manual smoke after seeding:

| Check | Expected |
|---|---|
| `?seite=home` | movies + premieres visible |
| `?seite=admin_pos` | showtime list populated (today/tomorrow tabs) |
| `?seite=member` | member center renders for test members |
| `?seite=admin_films` | catalogue + archive filters populated |
| `?seite=klassiker` | classics poster grid with filters |
| Seeded media present | `python3 dev_and_test/tools_dev/seed_media_assets.py --status` → `missing=0` (see §4b) |

Fictional credentials for the seeded accounts: `dev_and_test/credentials/`
(see `00_README.md`, `credentials.json`).

---

## 6. Dependency order (how the chain runs)

```
seed_test_data.php → seed_personal.php → seed_bulk.php → seed_demo_data.php
→ seed_news.php → seed_films.php → seed_movies_2026.php
→ seed_archive_collections.php → seed_members_expanded.php → import_knowledge.php
```

- Each seeder runs in its own PHP process (`exec(PHP_BINARY …)`).
- A failing seeder aborts the chain (exit code + "fehlgeschlagen" detection).

---

*Rev. 65 (2026-12-21) — new setup guide; Rev. 70 — Mode B (Dev/Test seed bundle) clarification.*
