# GUIDE — Test environment (local, Ubuntu)

> Rev. 24 · drift-fixed 16.12.2026 (Rev. 45 basis) · This guide is the
> **consolidated setup/test guide** for the local development environment
> (Apache 2.4 + mod_php + MariaDB). Simulator ports now **8181–8184** (Rev. 39
> F-03); full dependency matrix: `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md`.
> **Rev. 24 addendum:** complete test configuration for payment system,
> email/PDF receipts and Docker simulations directly here (section 0 as
> overall checklist + section 4d in detail). Fictional test/simulator credentials:
> canonical [`dev_and_test/credentials/00_README.md`](../../../dev_and_test/credentials/00_README.md)
> (Rev. 60C: `01_ldap_accounts` · `02_app_accounts` · `03_rbac_matrix` · `04_seed_data` ·
> `05_pos_simulation` + machine-readable `credentials.json`); root
> [`02_app_accounts.md`](../../../dev_and_test/credentials/02_app_accounts.md) holds the app accounts (fictional, committed deliberately); the former root `test_credentials.md` pointer is gone;
> real local secrets exclusively in `.env`.
> Rev. history: 10 — AI chat widget (modern slide-over UI with prompt chips,
> status, stop/regenerate, source chips), knowledge base (4b/4c) and REST API/webhooks
> (P11–P14) documented; playground runs even with `ki_aktiv=0`.
> 9 — owner/copyright names updated (Daniel Buschmann &
> Sherjeel Ahmed); notes on missing mgmt accounts for login problems added;
> section 4b: AI setup via "Administration → AI" documented (P9/P10 implemented).
> For production operation see [GUIDE_Production.md](GUIDE_Production.md).
> Detailed troubleshooting: [GUIDE.md](GUIDE.md) (section 7).

## 0. Overall checklist (condensed)

1) Secrets: root `.env` - 2) DB + schema (`00_setup_db_and_users.sql`, `cinehausdb.sql`) -
3) test data (`seed_all.php` or SQL seeds) - 4) simulators on demand (`simctl.sh` / profile
`sim` / pos-simulator :9090) - 5) web settings: payment/email mode simulation, receipt company
data - 6) Rev. 24/85 simulation records - 7) verification (`smoke.sh`, `e2e_core_only.sh`).
Canonical: `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` (repo root) +
`docs/guides/setup/quick_start.md` / `docs/guides/setup/seed_dev_test.md`.
## 1. Prerequisites

```bash
php -v                            # ≥ 8.5 (images: php:8.5-apache)
php -m | grep -i mysqli           # mandatory! (pdo_mysql + mysqli)
mariadb --version                 # MariaDB 11 (prod image mariadb:11, dev 11.4)
apache2ctl -v
```

If something is missing: `sudo apt install -y apache2 mariadb-server libapache2-mod-php8.5 php8.5-mysql`

Activate PHP for Apache (otherwise the browser shows source code):
```bash
sudo a2enmod php8.5 && sudo systemctl restart apache2
curl -sI http://localhost/RecodeKI_WebsieteKino/app/index.php | grep -i x-powered-by
```

## 1b-2b. Secrets, database and SQL-only setup (condensed)

- **Secrets:** root `.env` (gitignored) with `KINO_DB_PASS` (+ `KINO_DB_ROOT_PASS` for DDL);
  dev stack additionally `dev_and_test/docker_containers/.env`. Never commit.
- **Database (standard):** 1) `mariadb -u root < app/sql/00_setup_db_and_users.sql` (DB
  `cinemagsys` + DML-only user `cinehaus_app`; prod grants `grants_cinehaus_app.sql`);
  2) `sudo mariadb -u root < app/sql/cinehausdb.sql` (schema + static catalogue, idempotent);
  3) optional Mode-B SQL seeds (section 4 / `database/seeds/dev_test/`).
- **SQL-only path:** same three steps + `run_dev_test_seeds.sh`.
- **Docker path:** `bash scripts/test_setup.sh --clean|--with-demo` or full dev stack.
- **Independent group starts (Core / Management / Simulation):** the dev stack's three
  groups start independently — Core without any profile, each Management profile on its
  own, Simulation bundles stand-alone. Commands + gating table:
  [`GUIDE_INDEPENDENT_GROUP_STARTS.md`](GUIDE_INDEPENDENT_GROUP_STARTS.md).
- Details & prod rules: `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` sections 1-4.
## 3. Import schema + seed data

Since Rev. 30 there is **only one** SQL file — idempotent, also runnable multiple times on
existing databases (root required, because of DDL); it contains the schema AND all
static test data (former migrations news_tabelle/rev24–rev29/ki_aktivieren merged):

```bash
sudo mariadb -u root < app/sql/cinehausdb.sql
```

Expected check output at the end: `cinehausdb.sql OK (Rev. 31)` plus hall capacities.
**Rev. 11.1/A3 (Frankfurt new-build):** 9 halls — Rot/Blau/Violett(IMAX) each **80**
seats (each 4 couple-seat groups: 2× Loge + 2× Komfort), Grün/Gelb/Orange/Türkis
each **30** (each **1** couple seat: last row center), Gold/Platin (lounge) each
**25** (seat class "Lounge", without pairs).

## 4. Apply test data (phase 6, condensed)

- **Mode A (clean):** `docker exec cinehaus-web php cli/install_clean.php --login=... --password=...`
  -> schema + system rows + initial admin only.
- **Mode B (demo):** `php dev_and_test/tes_seed/seed_all.php` - 10-seeder chain; optional `--mit-synthetic`,
  `--ohne=news,films`. SQL-only: `database/seeds/dev_test/sql/` via `run_dev_test_seeds.sh`.
- **Rev. 85 data:** `php dev_and_test/tes_seed/seed_rev85.php` (7 modules). **Massive:** `seed_massive.php`.
- **Simulation records:** `php dev_and_test/tes_seed/seed_sim_test_data.php --benutzer=45`; outcome toggles in
  `dev_and_test/simulations/pos_terminal_state.json`.
- **Web settings (as mgmt):** Administration -> System: payment/email mode simulation (mailbox
  http://localhost:8184/), receipt company data.
- **End-to-end check:** book seats -> payment via simulator (`Zahlung`), PDF under `app/receipts/`,
  mail in the mail simulator (HTTP :8184, SMTP 2525).
- Prod-ready reset: `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` section 4.
## 5. Start website & click-test

1. Open `http://localhost/RecodeKI_WebsieteKino/app/index.php`
   (`RecodeKI_WebsieteKino` = name of your Apache webroot — adjust it if your
   folder differs). Not via `file://` — then the browser shows source code.
2. Public: home (hero, "Now in cinema", specials, premieres, teaser) →
   program → film details (trailers!) → specials/deals → snacks & drinks.
3. Log in as customer (test accounts, see file end) →
   **combo builder**: screening → seats → snacks → voucher
   `CH-TEST03-OFFEN` → book (check sum breakdown).
4. Log in as management → administration (films, cinema program, reservations,
   snacks, specials & deals, vouchers, users, guest book).

## 6. Smoke tests (phase 8)

```bash
bash dev_and_test/tests/smoke.sh          # routes (HTTP status + markers) + SVG hall plans
bash dev_and_test/tests/smoke.sh http://localhost/RecodeKI_WebsieteKino/kino   # alternative base URL
```
The script additionally checks (if `mariadb` client is available) seed verification
and hall capacity/couple seats via SQL. Record results in `Test_Analyse.md`.

## 7. Troubleshooting (condensed)

### 7a. `SQLSTATE[HY000] [1045] Access denied for user 'cinehaus_app'`
Cause: `.env` missing/wrong OR the DB user does not exist with this password.
Fix: `cp .env.example .env`, set `KINO_DB_PASS`; re-apply the grant block (section 2 /
`grants_cinehaus_app.sql`), then re-run the seeds (`seed_all.php` pre-checks `SELECT 1`).

### 7b. Operation without `.env` (legacy path)
Credentials in `app/config.php` or single env vars - NOT recommended since Rev. 19
(secrets via `.env` only in Dev/Test; prod uses `.env.prod`).

### 7c. General
- First boot: wait - DB `start_period` 60 s, retries 30 (schema import).
- LDAP half-initialised volume: `bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes`.
- Modern runbooks: `docs/guides/setup/troubleshooting.md` + the ops guide (repo root).
## Test users & credentials (end of guide, phase 6)

**DB (local):** database `cinemagsys` · app user `cinehaus_app` (DML only) · root via `sudo mariadb` (unix_socket).

> **Client order Rev. 18 / Rev. 24 / Rev. 45:** all credentials, usernames and
> passwords are located **exclusively in `test_credentials.md`** — gitignored
> since Rev. 45 (contains generated credentials from `nc-provision.sh`; real
> secrets: `.env` only).

**Web accounts (test environment only! – created via `php dev_and_test/tes_seed/seed_test_data.php`
and `php dev_and_test/tes_seed/seed_demo_data.php`):**

> **Client order Rev. 18 / Rev. 24 / Rev. 45:** all accounts, usernames and passwords
> are located **exclusively in `test_credentials.md`** (single source of truth for
> credentials; gitignored since Rev. 45 — real secrets stay in `.env`). There
> are documented among others: the main test account (login since Rev. 16 also via
> **username**), the mgmt test account for administration as well as the
> demo sets (seed ranges). This doc deliberately lists NO credentials.

**Demo data for the statistics dashboard (Rev. 16):**
`php dev_and_test/tes_seed/seed_demo_data.php` creates 150 records (20 users,
80 reservations 9100–9179 with status mix over 30 days, snack positions,
15 vouchers 8100–8114, 15 guest book entries 7100–7114). View:
Administration → **Statistics** (`admin_statistiken`).

**Test vouchers:** `CH-TEST01-BETRAG` (€10, redeemed in #9004) ·
`CH-TEST02-PROZENT` (15 %, redeemed in #9005) ·
`CH-TEST03-OFFEN` (€5, **open** – for live tests in the combo builder).

**Simulated data:** reservations #9001–#9008 (single, couple, combo,
voucher bookings, cancellation), guest book #7001–#7003, LoginVersuch/
AenderungsLog demo entries.

**E2E test (Rev. 16):** `bash dev_and_test/tests/e2e_rev16.sh` checks login (test customer +
mgmt account per `test_credentials.md`), dashboard content and the separate
admin/customer list in `admin_benutzer`.

**News + language switch (Rev. 17):**

1. **Schema** (table `News`): part of `sql/cinehausdb.sql` since Rev. 30 —
   ```bash
   sudo mariadb -u root < app/sql/cinehausdb.sql
   ```
2. **Apply demo news** (6 test news + 1 expired demo):
   ```bash
   php dev_and_test/tes_seed/seed_news.php
   ```
3. **Check:** public `index.php?seite=news` (list + detail
   `?news=<ID>`), administration → house → **News** (`admin_news`: active toggle,
   expiry date, status). Language switch **DE·EN** far right in the
   main navigation (German = default; cookie-based, 180 days).

Details + research: `docs/project/requirements/requirement_i18n_news.md`.
