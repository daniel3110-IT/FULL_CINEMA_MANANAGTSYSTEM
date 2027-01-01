# Rev. 83 — Database Strategy (MariaDB confirmation, isolation, backup, seeding)

> **Engine decision (ADR-Rev83-05):** MariaDB 11.4 stays — no PostgreSQL migration.
> **Encapsulation goal:** the app database is reachable exclusively by the Core API service.

## 1. Audit summary (as built)

| Item | State | Verdict |
|---|---|---|
| Engine | MariaDB 11.4 (`cinehaus-db`), `cinemagsys`; PG only in Nextcloud/Authentik sidecars | ✅ keep |
| Schema | single idempotent `app/sql/cinehausdb.sql`, InnoDB, `utf8mb4_unicode_ci`, UTC, guarded ALTERs, fixed ID-band seeds | ✅ keep |
| Connection | `pdo()` per-request singleton, `charset=utf8mb4`, `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`; no pooling | ✅ keep (no pooler dep) |
| i18n | DB/connection utf8mb4; `Film.TitelEn/BeschreibungEn` (Rev. 24); News/Wiki DE/EN pairs; Snack EN columns to verify in S23 | 🟡 verify |
| Backup | Rev. 64 open-format suite (db_full.sql + 15 JSON tables + metadata + SHA256SUMS, fail-closed, dry-run restore, drill runbook) + legacy `cli/backup.php` (rotation 14) | 🟡 converge |
| Seeding | Mode A `install_clean.php`; Mode B `seed_all.php` chain + `database/seeds/dev_test/` bundle; `demo.sh` dev-guard | ✅ keep |
| Grants | `00_setup_db_and_users.sql` grants ALL PRIVILEGES to `cinehaus_app`; docs say DML-only | 🔴 align (S9) |
| Isolation | dev DB on `127.0.0.1:3306`; Dolibarr/Invoice Ninja share the DB server with `KINO_DB_USER` | 🔴 fix (S9/S16) |

## 2. Target design

- `cinehaus-db`: MariaDB 11.4 · `db_data` volume · `ch_core` only · **no host port**
  (`db-debug` opt-in profile for `127.0.0.1:3306`) · healthcheck `innodb_initialized` ·
  initdb auto-import via `/opt/cinehaus/sql` → `05_cinehausdb.sh`.
- `cinehaus-erp-db`: NEW separate MariaDB 11.4 + own volume + own credentials
  → Dolibarr + Invoice Ninja only. App DB never shared with ERP.
- **Only core-api** holds `KINO_DB_*` and joins `ch_core`. public-web / admin-suite / pos-kiosk /
  cinema-control have NO DB env and reach data via internal REST (`03_TARGET_ARCHITECTURE.md` §3).
- Grants: guarded DML-only grant script for the Core-API user (SELECT/INSERT/UPDATE/DELETE on
  `cinemagsys.*`); root only via socket for DDL (initdb, guarded migrations).
- phpMyAdmin: stays a dev-only `tools`-profile operator exception (default OFF, documented).

## 3. Bilingual data (DE primary · EN secondary)

- utf8mb4 end-to-end confirmed (`SET NAMES utf8mb4`, database/table collation `utf8mb4_unicode_ci`).
- Existing: `Film.TitelEn`, `Film.BeschreibungEn`; News/Wiki DE/EN pairs (governance).
- S23 verifies/adds `Snack` EN column (guarded ALTER) + seed pairing; no data loss, additive only.

## 4. Backup & restore automation

- **Canonical path:** Rev. 64 suite (`dev_and_test/tools_dev/backup_cinehaus.sh`,
  `restore_cinehaus.sh`, `backup_helper.py`) — open formats, SHA256SUMS fail-closed,
  restore is dry-run by default and destructive only with `--yes`, row-count verification.
- Converge: mark `dev_and_test/tes_seed/backup.php` as legacy (keep for ad-hoc PDO dumps) — one canonical path.
- Scheduler: nightly cron = documented operator runbook (no new container by default);
  operator wizard (S21) and GUI DB tab (S22) invoke the suite; pre-reset backup is mandatory.

## 5. Demo seeding & operator cleanup

- Mode A (clean): `php dev_and_test/tes_seed/install_clean.php` (DDL + system lookups + initial admin; requires
  `KINO_ADMIN_LOGIN/PASSWORD`, ≥10 chars, argon2id; root via `KINO_DB_ROOT_USER/PASS`).
- Mode B (dev/test): `bash dev_and_test/bin/demo.sh import|reset --yes|seed|status` with hard
  dev-guard (compose project `cinehaus-dev` label + DB name check; never touches `cinehaus-prod`).
  `reset --yes` = DROP + CREATE + import (destructive) → wizard takes an automatic backup first.
- SQL-only bundle: `database/seeds/dev_test/` (manifest, generator, runner).

## 6. Operator commands

```bash
# schema (idempotent, root)
mariadb -u root < app/sql/cinehausdb.sql
bash dev_and_test/docker_containers/bin/db-ensure-schema.sh
# demo lifecycle (dev only)
bash dev_and_test/bin/demo.sh import | reset --yes | seed | status
# backup / verify / restore
bash dev_and_test/tools_dev/backup_cinehaus.sh
cd <backup-dir> && sha256sum -c SHA256SUMS
bash dev_and_test/tools_dev/restore_cinehaus.sh <backup-dir>            # dry run
bash dev_and_test/tools_dev/restore_cinehaus.sh <backup-dir> --yes      # destructive
```

## 7. S9 implementation status (2026-12-24)

- ✅ `erp-db` service (profile `erp`): MariaDB 11.4, own volume `erp_db_data`, own credentials
  (`ERP_DB_ROOT_PASS`/`ERP_DB_USER`/`ERP_DB_USER_PASS`, dev defaults), loopback admin port
  `127.0.0.1:3307`; Dolibarr + Invoice Ninja repointed; Invoice Ninja DB created by
  `erpdb-init/10_invoiceninja_db.sh`.
- ✅ App DB host port removed from `db` → opt-in override `docker-compose.db-debug.yml`
  (`docker compose -f docker-compose.yml -f docker-compose.db-debug.yml up -d db`).
  Operator note: host-side clients (`smoke.sh` part 3, `run_dev_test_seeds.sh`) need the override.
- ✅ DML-only grants: fresh volumes via `initdb/15_app_user_dml_only.sh`; existing volumes via
  `bash dev_and_test/docker_containers/bin/db-dml-grants.sh`.
- ✅ Backup convergence: `dev_and_test/tes_seed/backup.php` marked LEGACY; canonical = Rev. 64 suite;
  nightly cron example in `docs/guides/operations/backup_recovery.md`.
- ⚠ `UNVERIFIED:` compose config (`docker compose config`), fresh-volume init, grant round-trip,
  ERP boot with `--profile erp` — operator steps (shell outage).
- ⚠ Follow-up (S17): `bin/erp-provision.sh` must target the new `erp-db` host/credentials.
