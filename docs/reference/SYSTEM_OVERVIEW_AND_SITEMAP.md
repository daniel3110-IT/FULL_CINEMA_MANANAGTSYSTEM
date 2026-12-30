# SYSTEM_OVERVIEW_AND_SITEMAP.md — CINEHAUS System Map & Status

> **Baseline:** Rev. 85 · measured 2026-12-24 · Language: English.
> Sources: `app/index.php`, `app/sql/cinehausdb.sql`, `dev_and_test/`, compose files.
> Companion docs: `DOCKER_AND_INFRASTRUCTURE.md` · `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` ·
> `INTERFACES_AND_DEPRECATED_AUDIT.md` · `docs/reference/deepdrift_reports/`.

## 1. What the system is

CINEHAUS is a single-tenant cinema platform: server-rendered public website with seat
booking, a standalone POS (box office) workspace, an internal management suite, a live
operations control center, and a Dev/Test simulation mesh (38 simulation services).
**Stack:** PHP 8.5 (Apache `mod_php`, `pdo_mysql`, `ldap`, `intl`) · MariaDB 11.4
(`cinemagsys`) · vanilla ES-module JS + `ch-*` CSS design system.
**No framework, no Composer, no npm/bundler, no CDN, no build step** (hard rule, AGENT.md §10).

Multi-tenancy was removed in Rev. 57 (`Mandant`, `includes/tenant.php` gone). `Organization`
(Rev. 85) models B2B/school customers, **not** tenants.

## 2. Measured baseline (2026-12-24)

| Metric | Value |
|---|---|
| Enum routes (`app/index.php`, 482 lines) | **96** case labels + legacy alias map |
| DB tables (`app/sql/cinehausdb.sql`, 3616 lines) | **89** (idempotent, guarded) |
| REST API v1 (`app/api/index.php`) | 29 route case labels, `X-API-Token`, 300 req/min/IP, lockout |
| REST API v2 (`app/api/v2.php`) | 21+ session-auth routes (member, group booking), CSRF `X-CSRF-Token` |
| Internal service API (`app/api/internal.php`) | 12 GET endpoints (`internal/v1/…`), `X-Service-Token` |
| CLI scripts (`dev_and_test/tes_seed/`) | 38 entries (seeders, ops, GDPR, backups) |
| Pages / controllers / views | 93 pages · ~85 controllers · ~80 views (MVC delegators since Rev. 45) |
| Includes (`app/includes/`) | 93 files (auth/RBAC, i18n, payments, POS, SSO, LDAP, NC, ERP, AI) |
| Container targets (registry v2) | **63** (Core 17 · Management 10 · Simulation 36) |
| Simulation services (measured) | **38** = 33 sim fleet + pos-simulator + 4 host mocks |
| Tests | 530 unittest OK (Rev. 85 CC report); `smoke.sh` 47/49 (2 known seat-data deviations) |
| CSS / JS | 15 CSS files · 15 JS modules |

## 3. Repository map (verified)

```
FULL_CINEMA_MANANAGTSYSTEM/
├── app/                  PHP application (front controller, MVC, API, CLI, SQL, assets)
│   ├── index.php         front controller: Route enum (96 cases) + alias map
│   ├── api/              index.php (v1) · v2.php · internal.php · openapi.yaml · v2_openapi.yaml · ai.php
│   ├── pages/ controllers/ views/   MVC trios (views partials prefixed "_")
│   ├── includes/         shared logic (93 files)
│   ├── cli/              38 ops/seed CLIs (install_clean.php, seed_all.php, seed_rev85.php, …)
│   ├── sql/              cinehausdb.sql (schema+static data) · 00_setup_db_and_users.sql · grants_cinehaus_app.sql
│   ├── assets/           css/ (15) · js/ (15) · fonts/ · img/
│   ├── contracts/        JSON contract fragments · knowledge/ (7 RAG md) · tools/ (generators)
├── database/seeds/dev_test/   Mode-B seed bundle (sql/, seed_manifest.json, run_dev_test_seeds.sh)
├── scripts/              test_setup.sh · test_reset.sh · seed_dev.sh · prod_5container_preflight.sh
├── dev_and_test/         ALL non-production assets: docker_containers/, simulations/, services/sim_base/,
│                         cinema_containercontrol/ (standalone GUI, 26 files), tools_dev/, tests/, e2e/, credentials/
├── docker-compose.yml            prod monolith (cinehaus-prod): web :8090 + db + stalwart-mail
├── docker-compose.dev.yml        quick Dev/Test (cinehaus-quickdev): web :8081 + db [+ pma :8082]
├── docker-compose.prod.apps.yml  prod 5-container split (cinehaus-prod-apps): db + 5 apps :8090–8094
├── Dockerfile · .github/workflows/ci.yml
├── docs/                 English documentation hubs
├── AGENT.md · AGENTS.md · PROJECT_PROFILE.yaml · .clinerules
```

## 4. Runtime modes (container split, Rev. 83)

One shared PHP codebase, five isolated app-modes via `CINEHAUS_APP_MODE`
(`app/includes/app_mode.php` — route allowlists + login domains):

| Mode | Container | Dev port | Prod port | Serves |
|---|---|---|---|---|
| `api` | core-api | 8097 | 8094 | REST v1/v2 + internal service API only |
| `public` | public-web | 8081 | 8090 | customer pages + customer login (`kunde` only) |
| `admin` | admin-suite | 8098 | 8091 | website admin + management suite + SSO (staff only) |
| `pos` | pos-kiosk | 8099 | 8092 | POS workspace (kiosk sessions) |
| `control` | cinema-control | 8100 | 8093 | Cinema Control Center web shell |

`all` = monolith dev default (nothing enforced). The data gateway
(`app/includes/data_gateway.php`, `CINEHAUS_DATA_MODE=direct|service`) is the transitional
strangler boundary — currently `direct` everywhere (S16 lockdown open).

## 5. Route sitemap (all 96 enum cases)

### 5.1 Public website (33)

| Area | Routes (`?seite=`) |
|---|---|
| Program & film | `home`, `program`, `archive`, `film`, `screening`, `specials`, `deals`, `news`, `faq` |
| Booking | `seating_chart`, `reservation`, `seats`, `reservation_ticket`, `gruppenkino` |
| Reviews & content | `reviews`, `write_review`, `gallery`, `accessibility`, `imprint`, `privacy` |
| Food & shop | `snacks`, `combo`, `vouchers`, `gastronomie`, `bar`, `fanshop` (Rev. 85) |
| Auth & account | `register`, `login`, `logout`, `account`, `sso`, `sso_callback`, `member` (CineClub area) |

### 5.2 JSON / chat endpoints (7)

`chat_status`, `chat_send`, `chat_vorschlaege` (suggestions), `chat_kontakt`,
`chat_mgmt_send`, `chat_mgmt_status`, `api_rev85` (movie search, editions, fan-shop, hall-tech).

### 5.3 Admin / Management suite (55)

| Cluster | Routes |
|---|---|
| Core catalog | `admin_films`, `admin_films_archive`, `admin_schedule`, `admin_timeline`, `admin_snacks`, `admin_specials`, `admin_vouchers`, `admin_collections`, `admin_gallery`, `admin_news` |
| Operations | `admin_reservations`, `admin_users`, `admin_employees`, `admin_guestbook`, `admin_shifts`, `admin_time_tracking`, `admin_setup`, `admin_system` |
| POS & finance | `admin_pos`, `admin_pos_bon`, `admin_pos_config`, `admin_accounting`, `admin_accounting_config`, `admin_receipts`, `admin_statistics`, `admin_pricing_rules` |
| Loyalty & marketing | `admin_loyalty`, `admin_loyalty_tiers`, `admin_webhooks`, `admin_scan` |
| Gastronomy & venue | `admin_restaurant`, `admin_bar`, `admin_floors`, `admin_halltech`, `admin_templates` |
| Integrations & identity | `admin_api`, `admin_api_view`, `admin_nextcloud`, `admin_external_links`, `admin_saas_links`, `admin_portale`, `admin_erp_sync`, `admin_sso`, `admin_iam`, `admin_services`, `admin_talk` |
| AI & knowledge | `admin_ai`, `admin_ai_chat`, `admin_knowledge` |
| Rev. 85 modules | `admin_fanshop`, `admin_imdb`, `admin_organizations` |
| Dev-only | `admin_containers` (deprecated Rev. 58, read-only, no nav entry) |
| Shells | `management`, `admin_panel` (hubs) |

### 5.4 Control center (1)

`cinema_control` — Live Operations + Sim Deck (reads legacy `stack_registry.json`).

## 6. Feature inventory & status

| Domain | State | Notes |
|---|---|---|
| Website, booking, seat engine | ✅ implemented | `Sitzsperre` 5-min holds, QR tickets (`Reservierung.QrHash`), dynamic pricing (`Preisregel`) |
| POS (Kassensystem) | ✅ implemented | workspace, PDF receipts, sessions/transactions, payment state file |
| Member area (CineClub) | ✅ implemented | Rev. 63: loyalty, tiers, watchlist, seat prefs, journal, group booking |
| Admin/management (55 routes) | ✅ implemented | RBAC-guarded (`seiten_recht_map`, `hat_recht`/`requireRecht`) |
| Gastronomy / bar / floors | ✅ implemented (Rev. 84) | Address: `MenuItem`/`MenuPlan`/`DiningTable`/`BarDrink`/`OpsZone` etc. |
| Rev. 85 IAM & expansion | 🟡 code landed, docs sync open | `Department`/`DepartmentRecht` permission union (`auth.php:419`), LDAP staff seed (`seed_rev85/`), 6 service instances seeded, `integration_orchestrator.php` + `includes/sync/` |
| 5-container split | 🟡 transitional | `CINEHAUS_DATA_MODE=direct`; S16 lockdown open |
| Simulation mesh | ✅ implemented (Dev/Test only) | 33-sim fleet, pos-simulator, 4 host mocks; consolidation blueprint in report 03 |
| Control GUIs | ✅ implemented | Standalone `cinema_containercontrol` (63 targets) + web `cinema_control` |
| Integrations (LDAP, NC, ERP, SSO, mail) | ✅ switchable | `integration_enabled()` → `integrations.json` → env → OFF |

## 7. Core workflows

1. **Booking:** `program → screening → seats` (locks via `sitz_sperren()`) `→ reservation →
   reservation_ticket` (QR) `→ Zahlung/Rechnung/Gutschein`.
2. **POS sale:** `admin_pos` (workspace + seat map) `→ KassenSession → KassenTransaktion →
   KassenZahlung → receipt PDF`; card/cash simulation via `pos_terminal_state.json`.
3. **Member lifecycle:** `register → member` (loyalty `TreuePunkte`, tier `TreueStufe`,
   watchlist, journal) with `mgmt` staff short-circuit and RBAC union for employees.
4. **Group booking:** `gruppenkino` / `GruppenBuchung` + participants + split-pay ledger rows.
5. **Simulation scenario:** start sim group (compose profile `sim` or ContainerControl) →
   `POST /event` / `POST /reset` on the sim HTTP contract → telemetry in `cinema_control` Sim Deck.
6. **AI/RAG:** admin config (`admin_ai`) → `ki_embedding` via LM Studio bridge; knowledge
   import `import_knowledge.php → WikiArtikel → KiChunk`.

## 8. Implementation status & open items

- Rev. 83 (luxury UI, MariaDB isolation, 5-container split) and Rev. 84 (CineHouse expansion)
  are implemented; **Rev. 85** (IAM/i18n/multi-instance hub) code is landed — the wave docs
  still show "ACT pending" (gap analysis: report 01; status corrected in this audit).
- Known open topics: S16 data-gateway lockdown, dual registries (55 vs 63 targets), Rev. 85
  documentation sync, simulation consolidation (report 03), public-mode allowlist gaps (report 04).
- Tests: `dev_and_test/tests/` (`smoke.sh`, `e2e_*.sh`, `verify_rev*.sh`, 530 unittest);
  host-bound gates (php/docker/mariadb) are operator steps.

## 9. Cross-references

- Docker & containers: `DOCKER_AND_INFRASTRUCTURE.md`
- Operations, data & prod-reset: `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`
- Interfaces & legacy inventory: `INTERFACES_AND_DEPRECATED_AUDIT.md`
- Deep-dive reports: `docs/reference/deepdrift_reports/` · doc hub: `docs/README.md`


