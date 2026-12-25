# cinemagsys — Database & Container Setup

> Rev. 91 · Migration notes for the database rename to **`cinemagsys`**,
> the container/volume rename and the English schema standardisation
> (incl. the `members` table, formerly `Benutzer`).
> All paths are relative to the project root `FULL_CINEMA_MANANAGTSYSTEM`.

## 1. Database name

| Item | Value |
|---|---|
| Database name | `cinemagsys` (was `cinodamenDB`) |
| Charset / Collation | `utf8mb4` / `utf8mb4_unicode_ci` |
| Schema file (single source of truth) | `app/sql/cinehausdb.sql` (idempotent, root import only) |
| DB bootstrap helper | `app/sql/00_setup_db_and_users.sql` |
| Grants (DML only, app user) | `app/sql/grants_cinehaus_app.sql` |

Connection settings are **never** hardcoded — they load from `.env`
(`app/config.php`):

| Env variable | Meaning | Default fallback |
|---|---|---|
| `KINO_DB_HOST` | DB host | `127.0.0.1` |
| `KINO_DB_PORT` | DB port (optional) | — |
| `KINO_DB_USER` | App DB user (DML-only) | `cinehaus_app` |
| `KINO_DB_PASS` | App DB password | *(from `.env` only)* |
| `KINO_DB_NAME` | Database name | `cinemagsys` |
| `KINO_DB_ROOT_USER` / `KINO_DB_ROOT_PASS` | Privileged account (DDL import, quick-dev stack) | *(from `.env` only)* |

Import (privileged, from the project root):

```bash
sudo mariadb -u root < app/sql/cinehausdb.sql
```

## 2. Docker containers, services & volumes

### 2.1 Quick Dev/Test stack — `docker-compose.dev.yml`

| Item | Old | New |
|---|---|---|
| Compose project (`name:`) | `cinehaus-quickdev` | `cinemagsys-quickdev` |
| Web container | `cinehaus-quick-web` | `cinemagsys-quick-web` |
| DB container | `cinehaus-quick-db` | `cinemagsys-quick-db` |
| phpMyAdmin container (profile `tools`) | `cinehaus-quick-pma` | `cinemagsys-quick-pma` |
| Network | `ch_quickdev` | `chms_quickdev` |
| DB volume | `quickdev-db-data` | `cinemagsys-quick-db-data` |
| `KINO_DB_NAME` / `MARIADB_DATABASE` | `cinodamenDB` | `cinemagsys` |

Usage: `bash scripts/test_setup.sh --clean|--with-demo` ·
`docker compose -f docker-compose.dev.yml up -d --build`.

### 2.2 Full Dev stack — `dev_and_test/docker_containers/docker-compose.yml`

| Item | Old | New |
|---|---|---|
| Compose project (`name:`) | `cinehaus-dev` | `cinemagsys-dev` |
| Shared external network | `cinehaus_integration` | `cinemagsys_integration` |
| All `container_name` values | `cinehaus-<svc>` | `cinemagsys-<svc>` |
| Named volumes | `db_data`, `ldap_data`, … | `cinemagsys_db_data`, `cinemagsys_ldap_data`, … |
| `container_registry.json` (ContainerControl) | `cinehaus-dev` / `cinehaus-*` | `cinemagsys-dev` / `cinemagsys-*` |

Container names after the rename (examples): `cinemagsys-db`,
`cinemagsys-web` (profile `legacy-web`), `cinemagsys-core-api`,
`cinemagsys-public-web`, `cinemagsys-admin-suite`, `cinemagsys-pos-kiosk`,
`cinemagsys-cinema-control`, `cinemagsys-ldap`, `cinemagsys-lam`,
`cinemagsys-phpmyadmin`, `cinemagsys-erp-db`, `cinemagsys-authentik-*`, …

Helper scripts that reference the container names were updated in the same
change (`dev_and_test/docker_containers/bin/*.sh`, `dev_and_test/bin/demo.sh`,
`dev_and_test/bin/rev83_setup.sh`).

> Note: the external network must be recreated once after the rename:
> `docker network create cinemagsys_integration` (preflight.sh does this
> automatically when missing). The old `cinehaus_integration` network and
> old containers/volumes are not reused — perform a clean stack start
> (`bash dev_and_test/docker_containers/bin/stack.sh clean|start`).

### 2.3 Root stacks

| File | Project (`name:`) | DB-related changes |
|---|---|---|
| `docker-compose.yml` | `cinemagsys-prod` (was `cinehaus-prod`) | volume `cinemagsys-db`, `KINO_DB_NAME: cinemagsys` |
| `docker-compose.prod.apps.yml` | `cinemagsys-prod-apps` (was `cinehaus-prod-apps`) | `container_name: cinemagsys-*`, volume `cinemagsys-db` (`name: cinemagsys-db-prod`), `MARIADB_DATABASE: cinemagsys` |

## 3. Init scripts & healthchecks

- `dev_and_test/docker_containers/initdb/05_cinehausdb.sh` — first-start import
  of `app/sql/cinehausdb.sql` (unchanged flow; the SQL now targets `cinemagsys`).
- `dev_and_test/docker_containers/initdb/15_app_user_dml_only.sh` — app user
  DML-only grants.
- Healthchecks stay `healthcheck.sh --connect --innodb_initialized`
  (MariaDB official probe) — no changes needed; they are name-agnostic.
- `dev_and_test/docker_containers/bin/db-ensure-schema.sh`,
  `db-sync-credentials.sh`, `db-dml-grants.sh` now exec into `cinemagsys-db`.

## 4. Clean state migration checklist (Dev/Test)

1. `cp .env.example .env` (new installations) — or update an existing `.env`:
   set `KINO_DB_NAME=cinemagsys`.
2. Quick-dev stack: `docker compose -f docker-compose.dev.yml down -v`
   (drops the old `quickdev-db-data` volume) and start again via
   `bash scripts/test_setup.sh --clean` (or `--with-demo`).
3. Full dev stack: `bash dev_and_test/docker_containers/bin/stack.sh clean`
   then `stack.sh start`; recreate the network if prompted.
4. Verify: `docker compose ps` shows the `cinemagsys-*` containers healthy.

## 5. Related documents

- `docs/01_project_topics/10_cinemagsys_schema_migration/02_schema_mapping_german_to_english.md`
  — complete old-to-new table/column/index mapping.
- `app/sql/cinehausdb.sql` — the consolidated English schema.
- Arithmetic of change: 7 SQL files, 99 files with DB-name references,
  20 compose/script/registry files, 271 PHP/JS/SH files updated.
