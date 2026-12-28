# Rev. 83 — Target Architecture (5 containers · MariaDB behind Core API · internal REST)

> **Decision basis:** ADR-Rev83-01 (Option B) · **Guardrails:** Dev/Test only; production AI-free.

## 1. Topology

```
ch_apps (bridge)      public-web:8081 · admin-suite:8082 · pos-kiosk:8083 · cinema-control:8084
        │  (REST only — no DB credentials, no DB network)
ch_core (internal)    core-api  ← the ONLY container with KINO_DB_* + ch_core membership
        │             cinehaus-db  (MariaDB 11.4, volume db_data, NO host port)
        │             cinehaus-erp-db (MariaDB 11.4, own volume) ← Dolibarr + Invoice Ninja only
ch_integration (ext)  OpenLDAP · Authentik (SSO IdP) · Nextcloud · Stalwart · MQTT · sim fleet
```

## 2. Container matrix (Option B — one image/codebase, `CINEHAUS_APP_MODE`)

| Service | Mode | Route allowlist | Session cookie | Extra |
|---|---|---|---|---|
| core-api | `api` | `/api/v1`, `/api/v2`, internal service API | none (tokens) | holds DB creds; OpenAPI v2 contract |
| public-web | `public` | 27 public/auth routes only | `CINEHAUSSESS_PUBLIC` | customer login only (rejects staff roles) |
| admin-suite | `admin` | management + admin + migrated website-admin routes | `CINEHAUSSESS_ADMIN` | SSO (LDAP) for internal mgmt and the Website-Admin area (RBAC, Rev. 92); optional local `cinewebadmin` |
| pos-kiosk | `pos` | `admin_pos, admin_pos_bon, admin_scan, sso, sso_callback, logout` | `CINEHAUSSESS_POS` | kiosk session flag; SSO-only; dark luxury UI |
| cinema-control | `control` | `cinema_control` + status API | `CINEHAUSSESS_CONTROL` | SSO (admins); read-only orchestration status |
| dev ports (S10) | — | `docker-compose.apps.yml`: core-api **8097** · public-web **8081** · admin-suite **8098** · pos-kiosk **8099** · cinema-control **8100** | — | separate compose project `cinehaus-apps` on the external `cinehaus-dev_ch_core/ch_edge` + `cinehaus_integration` networks; start `db` from the main stack first |

Transitional deviation (documented, ends at S16): during the gateway migration the app containers
keep internal DB reachability on `ch_core`; S16 removes their DB credentials + network membership and
proves it (grep: no DB env in non-core services).

## 3. Data gateway (strangler pattern, S11–S16)

- New `app/includes/data_gateway.php`: `direct` mode (dev monolith → `pdo()`) ↔ `service` mode
  (HTTP to core-api, `X-API-Token` service tokens, never-throw contract, ≤3 s timeout).
- Contract-first: `docs/reference/openapi/cinehaus-api-v2.yaml` frozen in S11; every migrated endpoint
  added there first, then implemented, then consumed.
- Module order: catalog/program (S12) → booking/seats/checkout (S13) → member/account (S14) →
  admin + POS data (S15) → lockdown (S16). Each slice = full regression.
- No GraphQL (REST suffices; no new dependencies).
- **S11 implemented:** `app/includes/data_gateway.php` (`gateway_modus()`/`gateway_aktiv()`/`gateway_request()` — `CINEHAUS_DATA_MODE=direct|service`, 3 s timeout, never-throw envelope `{ok,data,error,code}`); internal API router `app/api/internal.php` (token-gated via `CINEHAUS_SERVICE_TOKENS` "name:token", fail-closed 503/401, served only in mode `api`/`all`; `internal/v1/health` live); contract frozen in `docs/reference/openapi/cinehaus-internal-api-v1.yaml`; compose/apps wiring + `.env.example`. Module endpoints + per-module `service` flips follow in S12–S15; lockdown = S16.
- **S12 implemented:** catalog module migrated — `app/includes/catalog_gateway.php` (films/film/screenings/programme; direct ↔ service) + `internal/v1/catalog/{films,films/{id},screenings,programme}` endpoints (query forwarding in `gateway_request()`); `controllers/program.php` + `controllers/film.php` wired to the provider; per-app session cookies (`CINEHAUSSESS_PUBLIC/ADMIN/POS/CONTROL`) live in `auth.php`.
- **S13 implemented (reads):** `app/includes/booking_gateway.php` (`booking_vorstellung`/`booking_film_vorstellungen`/`booking_belegte_sitze`) + `internal/v1/booking/{screening,screenings,occupied}`; `screening.php` fully wired, `seats.php` screening-context wired. Checkout/write paths stay local until the S16 lockdown.
- **S14 implemented (reads):** `app/includes/member_gateway.php` (`member_stammdaten`/`member_eigene_buchungen`) + `internal/v1/member/{profile,bookings}` (session-id ownership, internal-only); `member.php` film picker via `catalog_filme()`. Mutations stay local until S16.
- **S15 implemented (reads):** `app/includes/admin_gateway.php` (`pos_showtimes_gateway()` → `internal/v1/pos/showtimes?datum=`) wrapping the shared `pos_showtimes_filme()` datasource. Call-site wiring + admin panel/statistics providers pending.

## 4. MariaDB encapsulation

- `cinehaus-db`: MariaDB 11.4, `db_data` volume, `ch_core` only, **no host port** (debug behind an
  opt-in `db-debug` profile), healthcheck `innodb_initialized`, initdb auto-import.
- Grants: Core-API user **DML-only** (guarded grant script); root only via socket for DDL/initdb.
- `cinehaus-erp-db`: separate MariaDB 11.4 + volume + credentials for Dolibarr + Invoice Ninja —
  the app DB is never shared with ERP (audit finding §4).
- Backup/restore: converge on the Rev. 64 open-format suite (`backup_cinehaus.sh` / `restore_cinehaus.sh`,
  SHA256 fail-closed, dry-run restore); nightly cron = operator runbook; GUI DB tab in S22.

## 5. Auth (see `07_AUTH_DOMAINS_SPEC.md`)

Customers (local, public only) · Staff/Admins (LDAP via Authentik OIDC SSO; internal mgmt, POS,
control) · `cinewebadmin` (optional local account; the Website-Admin area follows RBAC since
Rev. 92 — no exclusive identity).
Kiosk: `kiosk=1` session flag → `route_guard()` denies everything outside the POS allowlist.

## 6. Dolibarr ERP integration (S17)

- Real Dolibarr REST client: `DOLAPIKEY` header from `.env`; products (snacks/tickets), invoices
  (receipts → factures), stock movements (concessions), users (employee pull), timesheets (time
  tracking push); flag `erp_dolibarr`; never-throw; sim-first via `sim_base` dolibarr-sim.
- New admin page `admin_erp_sync` (Sync Monitor): last runs, errors, dry-run trigger.

## 7. Python CinemaControlSystem (S22)

- Package `dev_and_test/tools_dev/cinema_control_system/` (≤350-line modules, compat launcher).
- Tabs: Services (groups + batch start/stop), DB (health · table counts · backup now · verify ·
  restore dry-run/`--yes`), Config (.env editor, masked, backup + validation), Console (collapsible
  live log + audited command line), Remote (Docker context over SSH, Dev-only, flag OFF).

## 8. Preserved invariants

- Docker start/stop/delete is NEVER exposed via web (Python tool / CLI only).
- Single schema file, guarded migrations, demo.sh dev-guard, Dev/Test-only boundary.
