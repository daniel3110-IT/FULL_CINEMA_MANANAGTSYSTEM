# Dev/Test Quick Start — Clean Baseline (Zero Test Data)

> **Audience:** developers and testers on a workstation.
> **Scope:** bring up a working CINEHAUS Dev/Test instance with the core schema
> and the initial admin accounts only — no demo users, customers, movies,
> bookings, or POS demo items.
> **Related:** [`seed_dev_test.md`](seed_dev_test.md) (load the demo dataset) ·
> [`troubleshooting.md`](troubleshooting.md) ·
> [`../operations/production_runbook.md`](../operations/production_runbook.md) (production).

> **Two-mode initialisation (Rev. 70):** the clean-vs-seed split is implemented.
> `dev_and_test/tes_seed/install_clean.php` applies the schema from `app/sql/cinehausdb.sql`
> but **skips every demo/test seed row** and creates ONLY the initial website
> admin account. Dev/Test demo data stays in the `dev_and_test/tes_seed/seed_*.php` seed
> bundle (Mode B, see [`seed_dev_test.md`](seed_dev_test.md)).

---

## 1. Prerequisites

| Requirement | Version / note |
|---|---|
| PHP | ≥ 8.5 CLI (`php -v`) with `pdo_mysql`, `ldap`, `intl` |
| MariaDB | 11.4 (or MySQL 8) reachable on localhost |
| Web server | Apache 2.4 with `mod_php` (or the `dev_and_test/docker_containers/` stack — see §6) |
| Python | 3.11+ (tooling only; stdlib) |
| Project checkout | repo root contains `app/`, `dev_and_test/`, `docs/` |

---

## 2. Environment file (`.env`)

```bash
cd FULL_CINEMA_MANANAGTSYSTEM
cp .env.example .env
# fill in KINO_DB_PASS, KINO_API_TOKEN, KINO_SECRET_KEY …
```

- `.env` is gitignored — never committed. Real environment variables always
  take precedence over `.env`.
- `app/config.php` loads `.env` automatically (own loader, no library).
- Secrets stay in `.env` only — never in code, SQL, docs or tests.

---

## 3. Database initialization (clean base install, Mode A)

```bash
# One command: schema WITHOUT demo/test rows + initial website admin account.
# Needs a DDL-capable DB account (default root): KINO_DB_ROOT_USER / KINO_DB_ROOT_PASS.
KINO_ADMIN_LOGIN=admin@cinehaus.local \
KINO_ADMIN_PASSWORD='<strong-password-min-10-chars>' \
php dev_and_test/tes_seed/install_clean.php
```

What it does:

| Step | Detail |
|---|---|
| Schema | Applies the full DDL from `app/sql/cinehausdb.sql` (idempotent: `CREATE TABLE IF NOT EXISTS`, guarded `ALTER` via `information_schema`) |
| Demo filter | SKIPS every demo/test seed INSERT (films, halls, screenings, snacks, news, guestbook, pricing rules, …) |
| System data | KEEPS configuration defaults (`Konfiguration`), RBAC roles/permissions (`PersonalRolle`, `RolleRecht`), seat classes (`Sitzklasse`), loyalty tiers/rewards |
| Admin account | Creates ONLY the initial website admin (`Rolle='mgmt'`, argon2id hash) from `KINO_ADMIN_LOGIN` + `KINO_ADMIN_PASSWORD` (or `--login=` / `--password=`) |

Raw SQL alternative (imports the schema AND the static demo catalogue — Dev/Test only):

```bash
sudo mariadb -u root < app/sql/cinehausdb.sql
```

- `.env` must define `KINO_DB_PASS`; the DB app user `cinehaus_app` (DML-only)
  is provisioned by `app/sql/00_setup_db_and_users.sql` (see `.env.example`).
- Re-running `install_clean.php` is harmless — it upserts the admin account.

---

## 4. Accounts after a clean install

| Account | Purpose | Where configured |
|---|---|---|
| Website admin | first login to `?seite=admin_panel` and `?seite=management` | `KINO_ADMIN_LOGIN` / `KINO_ADMIN_PASSWORD` → `install_clean.php` (or `dev_and_test/tes_seed/reset_password.php` later) |
| DB account | `cinehaus_app` (DML-only) | `.env` / MariaDB grants |

- **Do not** run `php dev_and_test/tes_seed/seed_all.php` for a clean baseline — it also
  loads demo users, bookings and demo catalogues (Mode B, Dev/Test only).
- Change the initial admin password immediately after the first login.
- Cinema master data (owner, company, address, VAT rates, halls, films,
  screenings, snacks) is configured afterwards through the admin UI.

---

## 4b. Media directories (clean baseline, Rev. 66)

A clean install ships **empty runtime media dirs** (`.gitkeep` only):
`app/media/movies/{posters,backdrops,poster}`, `app/media/{gallery,ads}`,
`app/assets/img/cinema_assets/{badges,halls}` (only the two generic poster
placeholders stay in `poster/`). Demo media lives in
`dev_and_test/assets/dev_test_media/` and is loaded with
`python3 dev_and_test/tools_dev/seed_media_assets.py` for a **seeded** Dev/Test
instance — see [`seed_dev_test.md`](seed_dev_test.md) §4b and
[`media_assets.md`](media_assets.md).

---

## 5. Smoke checks — clean baseline

Open the app with Apache serving `app/` as DocumentRoot:

| Check | URL / command | Expected |
|---|---|---|
| Home page renders | `http://localhost:8081/index.php?seite=home` | HTTP 200, layout, empty program list |
| Login works | `?seite=login` with the admin account | redirect to account |
| Admin panel reachable | `?seite=admin_panel` | panel opens (mgmt role) |
| POS page loads | `?seite=admin_pos` | 3-column workspace, "Keine Vorstellungen…" message |
| Management interface | `?seite=management` | area list |
| Schema sanity | `mysql -u root cinemagsys -e "SHOW TABLES;"` | tables present |

CLI gates (optional but recommended):

```bash
python3 dev_and_test/tools_dev/php_lint_fallback.py kino   # 0 findings
python3 dev_and_test/tools_dev/code_audit.py              # must exit 0
bash dev_and_test/tests/smoke.sh http://localhost:8081    # baseline smoke
```

- On an **empty program database** the POS seat map and the program pages show
  honest empty-state messages — that is expected, not an error.
- Configure the cinema from scratch: films, halls, showtimes, pricing, snacks,
  staff (see `?seite=admin_films`, `admin_schedule`, `admin_snacks`,
  `admin_employees`).

---

## 6. Optional: Docker stacks

### 6a. Quick Dev/Test stack — one command (recommended)

```bash
bash scripts/test_setup.sh --clean       # clean baseline (schema + initial admin only)
bash scripts/test_setup.sh --with-demo   # + full Dev/Test demo dataset
bash scripts/test_reset.sh --with-demo   # tear down + fresh seed (destructive)
```

- Compose file: `docker-compose.dev.yml` — web on **http://localhost:8081** +
  MariaDB 11.4 (project `cinehaus-quickdev`; phpMyAdmin via
  `docker compose -f docker-compose.dev.yml --profile tools up -d` on :8082).
- `--clean` drops the database and runs `dev_and_test/tes_seed/install_clean.php` (admin login
  = `KINO_ADMIN_LOGIN`, default `admin`; password `KINO_ADMIN_PASSWORD`, default
  `Admin#2026!` — change it after first login).
- `--with-demo` runs `dev_and_test/tes_seed/seed_all.php` (Mode B; seed bundle:
  `database/seeds/dev_test/` — see [`seed_dev_test.md`](seed_dev_test.md)).
- Re-seed a running stack: `bash scripts/seed_dev.sh [--synthetic]`.

### 6b. Full dev stack (LDAP, Nextcloud, Stalwart, simulators, Control Center)

```bash
bash dev_and_test/docker_containers/bin/preflight.sh
cd dev_and_test/docker_containers && docker compose up -d --build
docker exec cinehaus-web php cli/seed_mgmt.php admin@cinehaus.local '<strong-password>'
```

- Ports: app **8081** · phpMyAdmin **8082** · Nextcloud **8080** ·
  phpLDAPadmin **8085** · simulators **8181–8184** · prod web **8090**.
- Docker Compose lives in `dev_and_test/docker_containers/` (canonical since Rev. 46).
- Both stacks publish :8081 — run one or the other (the quick stack uses a
  different project name and container names, so `down -v` never touches the
  full stack's volumes).

---

## 7. Next steps

1. **Need demo data?** → [`seed_dev_test.md`](seed_dev_test.md).
2. **Something fails?** → [`troubleshooting.md`](troubleshooting.md).
3. **Going live?** → [`../operations/production_runbook.md`](../operations/production_runbook.md)
   (AI-free, human-executed).

---

*Rev. 65 (2026-12-21) — new setup guide.*
