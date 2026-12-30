# SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md — Modes, Data Map & Prod-Ready Reset

> **Baseline:** Rev. 85 · measured 2026-12-24 · English. Dev/Test = AI-assisted; **Production is AI-free**
> (AGENTS.md §2e). All destructive commands in this guide are **runbooks for a human operator** —
> never executed by an AI session, never against production by any agent.

## 1. Operating modes

| Mode | Compose (project) | Services | Entry | Purpose |
|---|---|---|---|---|
| **Test (quick)** | `docker-compose.dev.yml` (`cinehaus-quickdev`) | web :8081 + db [+ pma :8082 profile `tools`] | `bash scripts/test_setup.sh --clean\|--with-demo` | fast tests, clean vs seeded |
| **Dev (full)** | `dev_and_test/docker_containers/docker-compose.yml` (`cinehaus-dev`) | 20 services + profiles (`tools`,`identity`,`nextcloud`,`office`,`mail`,`sso`,`erp`,`sim`,`sim-bus`) | `bash dev_and_test/docker_containers/bin/preflight.sh && docker compose up -d --build` | full stack (LDAP/NC/SSO/ERP/mail/mocks) |
| **Dev 5-split** | `dev_and_test/docker_containers/docker-compose.apps.yml` (`cinehaus-apps`) | core-api :8097 · public-web :8081 · admin-suite :8098 · pos-kiosk :8099 · cinema-control :8100 | `docker compose -f docker-compose.apps.yml up -d` | mode-isolated app containers |
| **Prod (monolith, legacy)** | `docker-compose.yml` (`cinehaus-prod`) | web :8090 + db + stalwart-mail | runbook `docs/guides/operations/production_runbook.md` | classic prod |
| **Prod (5-container)** | `docker-compose.prod.apps.yml` (`cinehaus-prod-apps`) | db + core-api :8094 · public-web :8090 · admin-suite :8091 · pos-kiosk :8092 · cinema-control :8093 | `bash scripts/prod_5container_preflight.sh .env.prod` then compose | target prod topology |

All ports are loopback-only (`127.0.0.1`) in Dev; TLS/reverse-proxy is the operator's job.

### 1.1 Switching & testing

```bash
# Quick Test env
bash scripts/test_setup.sh --clean        # schema + initial admin only (Mode A)
bash scripts/test_setup.sh --with-demo    # + full demo dataset (Mode B)
bash scripts/test_reset.sh --with-demo    # teardown + fresh seed (DESTRUCTIVE, dev only)

# Full dev stack + lifecycle (prod-guarded: only container cinehaus-db with project cinehaus-dev)
bash dev_and_test/bin/demo.sh status | import | seed | reset --yes

# Gates (repo root; php/docker/mariadb needed on host)
bash dev_and_test/tests/quality_gate.sh
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_core_only.sh | e2e_rbac.sh | e2e_admin_shell.sh
bash dev_and_test/tests/verify_rev83.sh | verify_rev84.sh
python3 -m unittest discover -s dev_and_test/tests

# Simulators (Dev/Test only)
bash dev_and_test/simulations/simctl.sh start stripe|--alle        # host mocks :8181–8184
docker compose -f dev_and_test/docker_containers/docker-compose.sim.yml --profile sim up -d   # 33-sim fleet
```

Secrets come exclusively from `.env` files (root `.env`; `dev_and_test/docker_containers/.env`;
`.env.prod` for prod) — never committed, never in docs (`dev_and_test/credentials/` is fictional).

## 2. Data storage map — where everything lives

### 2.1 Database (`cinemagsys`, 89 tables, `app/sql/cinehausdb.sql` 3616 lines)

| Domain | Tables |
|---|---|
| **Tenants/Mieter** | **none — single-tenant since Rev. 57.** B2B customers: `Organization` (Rev. 85) |
| **Customers / Members** | `Benutzer` · `MitgliedAbo` · `MitgliedPraeferenz` · `MitgliedPraemie` · `TreuePunkte` · `TreueStufe` · `TreuePraemie` · `Merkliste` · `Sitzpraeferenz` · `FilmJournal` · `LoginVersuch` · `ChatNachricht` |
| **Auditoriums / Screens** | `Saal` (+Rev. 85 tech columns) · `SaalSensor` · `KDM` · `Sitzklasse` |
| **Seating rows & seats** | `Platz` · `Sitzsperre` (5-min holds) · `Res_beinh_Platz` · `Res_position` |
| **Movies & schedules** | `Film` · `Auffuehrung` · `ShowtimeEdition` · `ImdbRecord` · `FilmReihe` · `CastCrew` · `FilmCastCrew` · `SpecialCastCrew` · `FilmKollektion` · `KollektionFilm` · `Special` |
| **Bookings / tickets** | `Reservierung` (`QrHash`) · `Zahlung` · `Rechnung` · `Gutschein` · `KontaktAnfrage` · `gaestebuch` |
| **Group data** | `GruppenBuchung` · `GruppenTeilnehmer` · `GruppenSitz` · `Organization` |
| **Gastronomy / bar** | `Snack` · `MenuItem` · `MenuPlan` · `DiningTable` · `TableReservation` · `BarDrink` · `BarPreorder` · `TipPool` · `OpsZone` · `Holiday` |
| **POS / finance** | `KassenSession` · `KassenTransaktion` · `KassenZahlung` · `UStSatz` · `Preisregel` · `MitarbeiterZeiterfassung` · `ZeiterfassungPause` · `Schicht` |
| **Staff & RBAC** | `Mitarbeiter` · `PersonalRolle` · `RolleRecht` · `MitarbeiterRolle` · `Department` · `DepartmentRecht` · `Benutzer` (staff share the user table) |
| **Rev. 85 modules** | `ServiceIntegrationInstance` · `ServiceEndpoint` · `ServiceSyncLog` · `FanShopItem` · `FanShopOrder` · `FanShopOrderItem` · `DocumentTemplate` |
| **Simulation / ops ledgers** | `MailOutbox` · `Webhook` · `WebhookQueue` · `WebhookLog` · `ApiZugriff` · `ApiIdempotenz` · `KiLog` · `KiChunk` · `WikiArtikel` · `AenderungsLog` · `BetriebsUebergabe` · `Konfiguration` |
| **Content** | `News` · `ExternerLink` · posters/backdrops = files under `app/assets/img/` |

App DB user `cinehaus_app` is **DML-only** — DDL only via root import
(`sudo mariadb -u root < app/sql/cinehausdb.sql`; grants: `app/sql/grants_cinehaus_app.sql`).

### 2.2 Docker volumes + on-disk runtime data

| Volume | Stack | Content |
|---|---|---|
| `db_data` / `cinehaus-db-prod` / `quickdev-db-data` | dev / prod / quick | MariaDB data dir |
| `erp_db_data` | dev (`erp`) | Dolibarr + Invoice Ninja DB |
| `nextcloud_db_data`, `nextcloud_data` | dev | Nextcloud PostgreSQL + files |
| `ldap_data`, `ldap_config` | dev | OpenLDAP |
| `stalwart_data`, `stalwart_config` | dev / prod | mail |
| `authentik_db_data`, `authentik_media` | dev (`sso`) | Authentik |

Files: `dev_and_test/simulations/pos_terminal_state.json` (payment outcome toggles) ·
`dev_and_test/simulations/_data_store/` (ignored) · `app/cache/*.json` + `query/` (runtime,
ignored) · `app/receipts/`, `app/backups/` (ignored) · `dev_and_test/docker_containers/integrations.json`
(integration flags, ignored) · `~/.config/cinema-containercontrol/profiles.json` (GUI profiles, 0600).

### 2.3 Code-side data (versioned)

`app/sql/cinehausdb.sql` (schema **+ static catalogue seed**) · `dev_and_test/tes_seed/install_clean.php`
(Mode A) · `dev_and_test/tes_seed/seed_all.php` (10-seeder chain) · `seed_massive.php`, `seed_rev85.php`
(7 modules) · `database/seeds/dev_test/sql/*.sql` + `seed_manifest.json` (Mode B, never prod) ·
`app/tools/generate_sql_seeds.py` · `app/knowledge/*.md`.

## 3. Purging test & simulation data (Dev/Test only)

### 3.1 Full wipe & reseed (destructive — dev/test stacks only)

```bash
# Quick stack (cinehaus-quickdev): drops DB, re-imports schema, optional demo seed
bash scripts/test_reset.sh --clean        # schema + initial admin only
bash scripts/test_reset.sh --with-demo    # + seed_all.php demo dataset

# Full dev stack (cinehaus-dev) — PROD-GUARDED: demo.sh aborts unless container
# cinehaus-db carries project label cinehaus-dev and DB cinemagsys
bash dev_and_test/bin/demo.sh reset --yes     # DROP+CREATE + re-import cinehausdb.sql
bash dev_and_test/bin/demo.sh seed            # + php cli/seed_all.php chain (10 seeders)
bash dev_and_test/bin/demo.sh seed --mit-synthetic   # + synthetic band 50000–79999
bash dev_and_test/bin/demo.sh status          # health + row counters
```

SQL-only path (no PHP CLI): `00_setup_db_and_users.sql` → `cinehausdb.sql` →
optional `database/seeds/dev_test/sql/01_seed_accounts.sql` + `02_seed_bulk.sql` (Mode B only).

### 3.2 Targeted purge of simulation / integration test data

| Target | How (Dev/Test) |
|---|---|
| Sim-run ledger rows | truncate/delete on `KassenSession`, `KassenTransaktion`, `KassenZahlung`, `MailOutbox`, `WebhookQueue`, `WebhookLog`, `ApiZugriff`, `ApiIdempotenz`, `LoginVersuch`, `KiLog`, `ChatNachricht` — keep `Konfiguration`, `RolleRecht`, `UStSatz`, `TreueStufe` |
| Demo bookings/members | re-run `demo.sh reset --yes` + `install_clean.php` (cleanest) |
| Sim runtime state | `POST /reset` per sim, or compose restart; reset `dev_and_test/simulations/pos_terminal_state.json` |
| Runtime caches/artifacts | clear `app/cache/*` (keep `.gitkeep`), `app/receipts/`, `app/backups/` per retention policy |
| Dev volumes (LDAP/NC/ERP/Authentik) | `docker compose down -v` (dev only) or `bin/ldap-reset.sh --yes` |

### 3.3 Production rules

- **Never** run `demo.sh`/`test_reset.sh`/truncation against prod. Purges are human-runbook
  steps (AGENTS.md §2e — AI sessions never reach production).
- Prod database dumps: `dev_and_test/tes_seed/backup.php` (`.sql` dumps land in `app/backups/`, gitignored);
  backup/restore runbooks: `docs/guides/operations/backup_recovery.md`, `safe_updates.md`.

## 4. Re-initialising clean master data (Production-ready)

**Step 0 — prerequisites (operator):** `cp .env.example .env` with strong `KINO_DB_PASS` /
`KINO_DB_ROOT_PASS` / `KINO_SECRET_KEY`; create DB + DML-only app user:
`mariadb -u root < app/sql/00_setup_db_and_users.sql` (+ `grants_cinehaus_app.sql`).

**Step 1 — Mode A clean install** (schema + system lookup rows + initial website admin only;
all demo/test rows skipped):

```bash
php dev_and_test/tes_seed/install_clean.php --login='<admin>' --password='<min-10-chars>'
# container: docker exec cinehaus-web php cli/install_clean.php --login=… --password=…
```

Kept by Mode A: configuration defaults, RBAC roles/permissions, seat classes, loyalty
tiers/rewards. Skipped: films, halls, screenings, snacks, news, guestbook, pricing rules, demo accounts.

**Step 2 — build master data in dependency order** (as `mgmt` account in the admin UI):

| # | Master data | Where | Notes |
|---|---|---|---|
| 2.1 | **Tenants/Mieter** | — | **Not applicable — single-tenant** (since Rev. 57). Optional B2B partners: `admin_organizations` (`Organization`) |
| 2.2 | **Screens/Halls** | `admin_schedule`, `admin_floors`, `admin_halltech` (hall-tech flags) | one `Saal` per screen; 4D/Atmos guarded by `hall_tech.php` |
| 2.3 | **Seating rows & seats** | seat plan per `Saal` → `Platz` rows (row/number, `Sitzklasse`, wheelchair) | `Sitzsperre` = runtime holds only |
| 2.4 | **Movies & schedules** | `admin_films`, `admin_imdb`, `admin_schedule` | `Film` + `ShowtimeEdition` + `Auffuehrung`; posters under `app/assets/img/` |
| 2.5 | **Customers/Members** | real customers via `register`/`member`; staff via `admin_employees` | NEVER import `database/seeds/dev_test/` or `dev_and_test/credentials/` into prod |
| 2.6 | **Groups** | `admin_organizations` + group-booking settings | `GruppenBuchung*` rows are created by bookings |
| 2.7 | **Staff & RBAC** | `admin_employees`, `admin_iam` (roles/departments, Rev. 85 union) | ldap staff seed (`seed_rev85`) = Dev/Test only |
| 2.8 | **Concessions/bar** | `admin_snacks`, `admin_restaurant`, `admin_bar`, `admin_pricing_rules` | `Snack`, `MenuItem`, `BarDrink`, `Preisregel` |

**Step 3 — verify:** `smoke.sh`, `e2e_core_only.sh`, count SQL (`SELECT COUNT(*) FROM
Film/Saal/Platz/Benutzer`), admin login, one test booking in a **staging copy** (never prod).

**Step 4 — go live (human runbook):** `scripts/prod_5container_preflight.sh` →
`docker compose --env-file .env.prod -f docker-compose.prod.apps.yml up -d --build`
(runbook `docs/guides/operations/prod_5container_deploy.md`); rotate every dev default (ERP
`erp-*-dev`, Invoice Ninja placeholder `APP_KEY`), `KINO_DEBUG=0`, all integration flags OFF.

## 5. Production-readiness checklist (handover boundary, AGENTS.md §2e)

- [ ] Secrets only in `.env.prod`; no dev defaults left; service tokens ≥16 chars (`openssl rand -hex 24`).
- [ ] Clean DB via `install_clean.php` only; no `dev_test` seeds; no sim volumes/containers.
- [ ] `docs/guides/operations/backup_recovery.md` drill executed; checksummed handover package.
- [ ] Human operator verifies checksums, executes the runbook, signs `RELEASE_CHECKLIST.md`.
- [ ] No AI session touches production; all Dev/Test artifacts stay in `dev_and_test/`.


