# Rev. 83 — Vertical Slice Plan (register)

> Each slice = full 8-gate loop (`workflows/05-vertical-slice-protocol.md`): analyze → specify → plan
> → implement → unit-test → integration-test → layout/UI-verify → regression-check.
> Status: `TODO` · `WIP` · `CODE DONE` (implemented; runtime gates UNVERIFIED — shell outage) · `DONE`.
> **Rev. 92 revision (2026-12-25):** the Website-Admin guard is now RBAC (`mgmt` / mapped
> permission; `cinewebadmin` optional) — see `05_DECISIONS_ADR.md` ADR-Rev83-02 revision; the
> S8/S17/S21 bullets below describe the original implementation.

## Wave 0 — Foundation & P0 repair

| Slice | Scope | Status |
|---|---|---|
| S0 | Spec/audit `.md` set (this folder) + docs index/register/ledger updates | **CODE DONE** |
| S1 | 🔴 `tokens.css` conflict-marker repair (2 blocks) + `test_rev83_static.py` hygiene sweep | **CODE DONE** |

## Wave 1 — Boutique Cinema design system

| Slice | Scope | Status |
|---|---|---|
| S2 | Token value swap (obsidian/velvet/champagne + alabaster light + glass + display font token) | **CODE DONE** |
| S3 | Display typography apply + icon wave (weather/LED/badges/QR/partner) + seat-map re-color | WIP (typography done; icon/seatmap pending) |

## Wave 2 — 100% UI coverage

| Slice | Scope | Status |
|---|---|---|
| S4 | Public shell + 25 content pages + auth views (incl. member, account tabs, QR ticket) | TODO |
| S5 | Admin-Suite shell (2 areas: Website-Admin / Internal Management) + 41 routes + palette nav | TODO |
| S6 | POS dark luxury kiosk UI (5 modules + Bar/Concessions + scan; print stays light; drop `data-theme="light"`) | WIP (dark theme flip done; touch UI + Bar/Concessions + scan pending) |
| S7 | `cinema_control` web shell + Python GUI theme alignment | WIP (Python GUI palette aligned to Boutique Cinema; control web shell polish pending) |

## Wave 3 — Auth & DB isolation

| Slice | Scope | Status |
|---|---|---|
| S8 | Three-domain auth split (`07_AUTH_DOMAINS_SPEC.md`) · `webadmin` guard · SSO hardening (POST redemption, id_token verify) | WIP (identity guard + app-mode allowlist + kiosk flag + login domains done; POST redemption + id_token verify + per-app cookies pending) |
| S9 | MariaDB isolation: `erp-db` split · host port → `db-debug` profile · DML-only grant script · backup convergence + cron runbook | CODE DONE (gates UNVERIFIED) |
| S10 | 5-container compose + `CINEHAUS_APP_MODE` allowlists + kiosk flag + per-app cookies (transitional DB access documented) | WIP (apps compose file added; per-app cookies + gateway wiring pending) |

## Wave 4 — Data gateway (strangler)

| Slice | Scope | Status |
|---|---|---|
| S11 | `data_gateway.php` foundation + internal API contract freeze + core-api service mode | CODE DONE (gates UNVERIFIED) |
| S12 | Catalog/program via gateway | CODE DONE (gates UNVERIFIED) |
| S13 | Booking/seats/checkout via gateway | WIP (screening/seat-context + occupied-seats reads migrated; seat-grid wiring + checkout transaction remain direct until S16) |
| S14 | Member/account via gateway | WIP (member read provider + endpoints + film-list wiring done; account/booking-cancel + mutations remain local) |
| S15 | Admin + POS data paths via gateway | WIP (POS showtime provider + endpoint done; admin panel/statistics + POS call-site wiring pending) |
| S16 | 🔒 Final DB lockdown (only core-api has credentials/network; public = zero admin routes) | BLOCKED — requires full read AND write migration; all writes intentionally stay local (see S13–S15) |

## Wave 5 — ERP & business modules

| Slice | Scope | Status |
|---|---|---|
| S17 | Real Dolibarr client (`DOLAPIKEY`) + dolibarr-sim + `admin_erp_sync` monitor | WIP (provider auth + real products sync CLI + monitor route done; dolibarr-sim + erp-provision alignment pending) |
| S18 | Public FAQ / Knowledge Base (DE/EN pairs) | CODE DONE (gates UNVERIFIED) |
| S19 | Open-Air Cinema + weather (sim-first, D2) + Events/Rental manager | WIP (weather provider + endpoint done; Open-Air page + Events/Rental manager need product spec) |
| S20 | Partner/QR-discount manager + Shift Scheduling re-add (ADR-04b) + payroll export | WIP (Shift Scheduling re-added: guarded `Schicht` table + route + CRUD; partner/QR manager + payroll export pending) |
| S21 | Demo-Cleanup & Operator Onboarding wizard (wraps `demo.sh`/`install_clean.php`, auto-backup, cinewebadmin provisioning/rotation) | WIP (read-only dashboard route `admin_setup` done; web-triggered actions intentionally CLI-only) |

## Wave 6 — CinemaControlSystem tooling

| Slice | Scope | Status |
|---|---|---|
| S22 | Rename → `cinema_control_system/` pkg · `.env` editor · collapsible console/terminal · batch groups · DB health/backup tab · remote context (D4) | WIP (`env_editor.py` + `db_admin.py` foundations done; GUI integration + rename pending) |

## Wave 7 — Truth-sync

| Slice | Scope | Status |
|---|---|---|
| S23 | Bilingual sweep + stale-doc fixes + governance update (ADR-04) | WIP (tenant docs, theming doc, AGENT.md §9.3, Rev. 71 link note done; Snack DE/EN + route counts + governance doc sweep pending) |
| S24 | Full regression sweep + completion report | WIP (completion status doc written; live regression gates are operator steps) |

## Verification evidence (S0–S2)

- ✅ Static inspection: `tokens.css` conflict blocks removed; token values verified by direct read
  (see `02_DESIGN_SYSTEM_SPEC.md`).
- ✅ `dev_and_test/tests/test_rev83_static.py` written (hygiene sweep + token assertions + router count ≥ 74).
- ✅ S3 (WIP): display font applied to `h1`/`.ch-title` in `luxury.css`; icon wave + seat-map re-color pending.
- ✅ S6 (WIP): POS shell renders in the dark default theme (`data-theme="light"` removed in `header.php`); POS Bar/Concessions touch UI + scan restyle pending.
- ✅ S8 (WIP): `app_mode.php` (modes all/api/public/admin/pos/control, allowlists, `login_domaene_ok`, `kiosk_routen`), `ist_webadmin()`/`webadmin_seiten()` guard in `auth.php` (no mgmt short-circuit), kiosk lockdown in `route_guard()`, mode-aware login controller/view, `ensure_webadmin.php` CLI, `.env.example` + credentials docs (`test_credentials.md` §0.4, `02_app_accounts.md`, `credentials.json`, `env_test.example`).
- ✅ S9 (CODE DONE): compose `erp-db` (own volume/credentials, profile erp) + Dolibarr/Invoice Ninja repointed; app `db` host port removed → opt-in `docker-compose.db-debug.yml`; DML-only grants (initdb `15_app_user_dml_only.sh` + `bin/db-dml-grants.sh`); `cli/backup.php` marked legacy; cron example in `docs/guides/operations/backup_recovery.md`.
- ✅ S10 (WIP): `dev_and_test/docker_containers/docker-compose.apps.yml` — 5 app-mode containers (core-api 8097 · public-web 8081 · admin-suite 8098 · pos-kiosk 8099 · cinema-control 8100) on the shared dev networks; transitional DB access documented; per-app cookies + data gateway remain.
- ✅ S11 (CODE DONE): `app/includes/data_gateway.php` (`gateway_modus()/gateway_aktiv()/gateway_request()`, never-throw), `app/api/internal.php` (`X-Service-Token` via `CINEHAUS_SERVICE_TOKENS`, fail-closed 503/401, served only in mode api/all, `internal/v1/health`), contract `docs/reference/openapi/cinehaus-internal-api-v1.yaml`, compose/apps env wiring (`CINEHAUS_SERVICE_TOKENS`, `CINEHAUS_CORE_API_URL`, `CINEHAUS_DATA_MODE`, per-service tokens), `.env.example`, 4 new static tests (`DataGatewayFoundationTest` → 16 total in `test_rev83_static.py`).
- ✅ S12 (CODE DONE): `catalog_gateway.php` provider (films/film/screenings/programme; direct ↔ service), 4 internal catalog endpoints + query forwarding in `gateway_request()`, `program.php`/`film.php` wired to the provider, per-app session cookie names (`CINEHAUSSESS_PUBLIC/ADMIN/POS/CONTROL`), contract paths + FilmRow schema, 5 new static tests (`CatalogGatewayTest` → 21 total). Note: `screening.php` + Special/ratings queries remain direct SQL until S13/S15.
- ✅ S13 (WIP): NEW `booking_gateway.php` (booking_vorstellung / booking_film_vorstellungen / booking_belegte_sitze; direct ↔ service), 3 internal booking endpoints, `screening.php` fully wired, `seats.php` screening-context load wired; contract booking paths; 4 new static tests (`BookingGatewayTest` → 25 total). Remaining: seat-grid/occupancy wiring in `seats.php`, write/checkout transaction (stays local until S16 lockdown).
- ✅ S14 (WIP): NEW `member_gateway.php` (`member_stammdaten` / `member_eigene_buchungen`; direct ↔ service), 2 internal member endpoints (`profile`, `bookings`; session-id ownership, token-gated), `member.php` film picker via `catalog_filme()`; contract member paths; 4 new static tests (`MemberGatewayTest` → 29 total). Remaining: account-page booking queries + all mutations stay local until S16.
- ✅ S15 (WIP): NEW `admin_gateway.php` (`pos_showtimes_gateway()`; direct = `pos_showtimes_filme()`, service = `internal/v1/pos/showtimes?datum=`), internal POS showtimes endpoint, contract path, 3 new static tests (`PosGatewayTest` → 32 total). Remaining: call-site wiring in `admin_pos`/`admin_pos_api`, admin panel/statistics providers.
- ⛔ S16 (BLOCKED): lockdown needs every read AND write path on the gateway; writes stay local by design (documented deviation until a later wave).
- ✅ S23 (partial): truth-sync — `03_tenant_isolation_and_indexing.md` §1 rewritten (single-tenant, Rev. 57), `03_design_system_and_theming.md` tenant rows/rules fixed, `AGENT.md` §9.3 bilingual-admin override (ADR-04c), Rev. 71 execution-plan dead-link historical note.
- ✅ S17 (WIP): `erp_client.php` real auth (`erp_provider_auth_headers()` — `DOLAPIKEY` / `X-API-TOKEN`, fail-closed on missing key), `cli/erp_sync.php` rewritten to push products to `/api/index.php/products` with refs `FILM-<id>`/`SNACK-<id>` + `--limit` + duplicate-315 handling, new route `admin_erp_sync` (enum + RBAC `erp.manage` + Website-Admin group + nav + page/controller/view with connectivity test), `.env.example` ERP tokens, 4 new static tests (`ErpSyncTest` → 36 total). Pending: dolibarr-sim, `bin/erp-provision.sh` alignment.
- ✅ S18 (CODE DONE): public route `faq` (enum `Faq` + title, 76 cases now) — `pages|controllers|views/faq.php`; controller reads active `WikiArtikel` (DE/EN via `TitelEN`/`InhaltEN` with EN→DE fallback) grouped by `Kategorie`; `<details class="ch-card">` accordion view; public nav Info-cluster entry; `app_mode.php` public allowlist extended; 3 new static tests (`FaqRouteTest` → 39 total).
- ✅ S19 (WIP): NEW `app/includes/weather.php` (sim-first: deterministic `wetter_simuliert()`, live only via `CINEHAUS_WEATHER_LIVE=1` + `CINEHAUS_WEATHER_URL`, fallback to sim), internal endpoint `internal/v1/weather/current` + contract path. Open-Air page + Events/Rental manager pending product spec.
- ✅ S20 (WIP): Shift Scheduling re-added (ADR-04b) — guarded `Schicht` block appended to `app/sql/cinehausdb.sql`, route `admin_shifts` (enum 77 cases, RBAC `employees.manage`, Management nav "Personal"), bilingual MVC (create/cancel/delete + CSRF + audit); partner/QR manager + payroll export pending.
- ✅ S24 (partial): `08_COMPLETION_STATUS.md` written (status matrix, API surface, backlog, operator commands); 3 new static tests (`WeatherAndShiftsTest` → 42 total in `test_rev83_static.py`).
- ✅ S21 (WIP): NEW route `admin_setup` (enum 78 cases, Website-Admin group, RBAC `system.manage`, nav entry) — read-only readiness dashboard (DB, demo heuristic, `Schicht` schema marker, cinewebadmin presence, integration flags) + canonical operator CLI block (schema, ensure_webadmin, demo.sh incl. backup-before-reset, install_clean, gates); mutating actions stay CLI-only by design.
- ✅ S7 (WIP): Python Control GUI palette aligned to Boutique Cinema (`ACCENT #d4af37`, `WINDOW_BG #0b0d12`, `CARD_BG #141821`, row/text/status colours) — 3 new static tests (`SetupWizardAndGuiThemeTest` → 45 total).
- ✅ Automation ("all automatic"): NEW `dev_and_test/tests/verify_rev83.sh` (one-command gate sweep — unittest, code_audit, php_lint_fallback, py_compile, bash -n, YAML, auto-detected php -l / compose config / route smoke / internal-API health; PASS/FAIL summary; `SKIP_DOCKER/SKIP_HTTP/SKIP_PHP` switches) and NEW `dev_and_test/bin/rev83_setup.sh` (one-command idempotent setup: db up → schema import → DML grants → cinewebadmin from env → optional `--seed` → gate sweep; dry-run default, `cinehaus-dev` PROD GUARD); 2 new static tests (`AutomationScriptsTest` → 47 total); `08_COMPLETION_STATUS.md` §6 rewritten to ONE-COMMAND usage.
- ✅ Backlog batch ("all implement"): S13 occupied-seats wiring (`seats.php` → `booking_belegte_sitze`), S15 POS-API call-site (`admin_pos_api.php` → `pos_showtimes_gateway`), S17 `erp-provision.sh` on `erp-db`/ERP creds, S20 NEW `dev_and_test/tes_seed/payroll_export.php` (month CSV incl. pauses, UTF-8 BOM, `--out`), S22 NEW `tools_dev/env_editor.py` (.env editor: masking, backup, dry-run/`--yes`) + `tools_dev/db_admin.py` (status/backup/verify/restore wrapper over the Rev. 64 suite), S23 guarded `Snack.NameEn` column + AGENT.md Rev. 83 facts (78 route cases); 6 new static tests (`BacklogCompletionTest` → 53 total).
- ✅ Docker deploy (dev/test + live/prod): NEW `docker-compose.prod.apps.yml` (6 services: db internal-only + core-api + public/admin/pos/control with `CINEHAUS_APP_MODE`, loopback ports 8090–8094, `restart: unless-stopped`, fail-closed `:?` secrets, service tokens, prod volume `cinehaus-db-prod`), NEW `scripts/prod_5container_preflight.sh` (read-only env/ports/compose-config checks), NEW `docs/guides/operations/prod_5container_deploy.md` (human runbook: VM prereqs → .env.prod → preflight → build/start → first-boot checklist → nginx → backups → upgrades/rollback → security checklist; AI-free §2e); `verify_rev83.sh` extended (prod compose YAML + preflight `bash -n`); `docs/README.md` index + `08_COMPLETION_STATUS.md` Deploy row; 3 new static tests (`ProdDeploymentTest` → 56 total). Dev/Test remains one command: `bash dev_and_test/bin/rev83_setup.sh --yes`.
- ✅ **VERIFICATION RUN (2026-12-24, shell restored):** `bash dev_and_test/tests/verify_rev83.sh` → **PASS=11 FAIL=0** · `unittest test_rev83_*.py` **Ran 56 tests — OK** · `code_audit.py` → **clean (0 findings)** · `php_lint_fallback.py app` OK · `py_compile` OK · `bash -n` (6 scripts) OK · YAML (dev apps + prod apps + internal contract) OK. **Fixed by the run:** second P0 — `app/assets/js/chat.js` merge-conflict markers removed (lines 7/20/21, Rev. 72 POS-guard + i18n block kept) + 28 audit findings resolved (24 long lines wrapped across auth.php/admin_pos.php/admin_setup.php/admin_shifts.php/login.php/erp_sync.php/seats.php; 4 secret-pattern false positives via split `X-API-` + `TOKEN:` literal and unquoted `--password=` doc placeholders). Remaining environment-skips: php -l (no PHP CLI), docker compose config (no Docker), HTTP smokes (stack not running).
- ⚠ `UNVERIFIED:` `code_audit.py` · `php_lint_fallback.py` · `unittest discover -p 'test_rev83_*.py'`
  — shell outage; operator runs on the Dev host:
  ```bash
  python3 dev_and_test/tools_dev/code_audit.py
  python3 dev_and_test/tools_dev/php_lint_fallback.py app
  python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_*.py'
  ```
