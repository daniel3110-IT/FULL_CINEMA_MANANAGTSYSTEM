# FEATURES.md — CINEHAUS Feature Catalogue

> Permanent feature reference, grouped by plane: **product features**, **simulation fleet**,
> **Dev/Test environment** and **production environment**. Describes capabilities — live
> counts and dated metrics stay in the measured baseline
> [`SYSTEM_OVERVIEW_AND_SITEMAP.md`](docs/reference/SYSTEM_OVERVIEW_AND_SITEMAP.md).
> Companion docs: [`DOCKER_AND_INFRASTRUCTURE.md`](DOCKER_AND_INFRASTRUCTURE.md) ·
> [`SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`](docs/guides/operations/SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md) ·
> [`INTERFACES_AND_DEPRECATED_AUDIT.md`](docs/reference/INTERFACES_AND_DEPRECATED_AUDIT.md).
> Stack: PHP 8.5 · MariaDB 11.4 · Apache `mod_php` · vanilla JS/CSS — no framework, no Composer,
> no bundler, no CDN. Language: English only. Maintained: 2026-12-25.

## 1. Feature groups at a glance

| § | Group | Scope |
|---|---|---|
| 2 | Public website & booking | Program, film pages, seat map, checkout, vouchers, reviews |
| 3 | Member area — CineClub | Loyalty, CinePass, watchlist, seat prefs, journal, group booking |
| 4 | Box office — POS | Cash-register workspace, seat map, payments, receipts, time tracking |
| 5 | Management suite | Catalog, scheduling, finance, loyalty, identity, platform admin |
| 6 | Gastronomy, bar & lounge | Menus, dining tables, bar pre-orders, floors, Dolibarr gastro sync |
| 7 | Operations — Cinema Control Center | Live operations shell + Sim Deck |
| 8 | Integrations | LDAP, SSO, Nextcloud, mail, ERP, webhooks, AI/RAG |
| 9 | Interfaces & APIs | REST v1/v2, internal service API, JSON endpoints, app modes |
| 10 | Simulation fleet (Dev/Test) | sim fleet containers, pos-simulator, host mocks |
| 11 | Dev/Test environment | Stacks, seeds, gates/tests, tooling, ContainerControl |
| 12 | Production environment | Prod compose stacks, clean install, runbooks, handover |

## 2. Public website & booking

- **Program & film:** `program`, `archive`, `film`, `screening`, `specials`, `deals`, `news`,
  `faq`; `klassiker` (alias `classics`) classics browse with filters (search, genre, decade,
  year, director).
- **Seat booking:** `seating_chart` / `seats` interactive seat map; 5-minute seat holds
  (`Sitzsperre`, `sitz_sperren()` / `sitz_entsperren()` / `gesperrte_sitze_holen()` in
  `app/includes/seats_lock.php`); reservation (`reservation`) and QR e-ticket
  (`reservation_ticket`, `Reservierung.QrHash`).
- **Dynamic pricing:** `Preisregel` rules via `dynamischen_preis_berechnen()`
  (`app/includes/pricing_rules.php`) — server-side truth only.
- **Group booking:** `gruppenkino` route — private screening & split-pay wizard; permanent
  group seat blocks (`GruppenSitz`, `gruppen_blockierte_sitze()`) merged into the seat map and POS.
- **Food & shop:** `snacks`, `combo`, `vouchers`, `gastronomie`, `bar`, `fanshop`.
- **Content & reviews:** `reviews`, `write_review` (public guestbook), `gallery`,
  `accessibility`, `imprint`, `privacy`; curated collections (`?seite=kollektionen`,
  `?seite=kollektion&id=N`).
- **Account & auth:** `register`, `login`, `logout`, `account`, `sso` + `sso_callback`.
- **i18n:** German default with DE/EN switch (`__t()`, `app/includes/i18n.php`).

## 3. Member area — CineClub (`?seite=member`)

Tabs: `club` · `pass` · `merkliste` · `sitz` · `journal` · `gruppe` · `profil`.

- **CineClub loyalty wallet:** tiers `bronze`/`silver`/`gold`/`platinum` (`TreueStufe`),
  reward catalog (`TreuePraemie`), voucher codes `CH-LOY-#####` (`MitgliedPraemie`),
  transactional point redemption (`TreuePunkte` ledger), `treue_stufe_aktualisieren()`.
- **CinePass (digital membership):** `MitgliederID`, HMAC `QrMitgliederCode`
  (`mitglied_qr_berechnen()`), QR preview via `qr_svg_erzeugen()`.
- **Watchlist:** `Merkliste` (idempotent add, notify flag).
- **Seat preferences:** `Sitzpraeferenz` per hall (row, seat, note).
- **Movie journal & statistics:** private `FilmJournal` (visits, ratings 1–5, notes),
  `journal_statistik()`, inline-SVG charts (films per month, genre distribution),
  recommendations and release alerts.
- **Group booking:** `GruppenBuchung` · `GruppenTeilnehmer` · `GruppenSitz`; share link
  `?seite=member&tab=gruppe&code=GRP-XXXXXX` (display-only); split-pay ledger rows (`Zahlung`).
- **Profile:** extended member master data (favourite genres, language preference, preferred
  hall, accessibility — masked by default, explicit opt-ins); server-side validation (422 on
  invalid enum/PLZ).
- **Tier discount:** `treue_rabatt_betrag()` behind admin toggle `loyalty_tier_rabatt_aktiv`
  (default OFF — checkout pricing chain unchanged until enabled).
- **API surface:** `app/api/v2.php` — `members/{id}/loyalty|tier|digital-pass|watchlist|`
  `seat-preferences|journal|stats|recommendations|release-alerts|profile`.

## 4. Box office — POS (`?seite=admin_pos`)

- **Workspace:** standalone cash-register shell with interactive seat map (incl. group seat blocks).
- **Cash-register ledger:** `KassenSession` · `KassenTransaktion` · `KassenZahlung`.
- **Receipts & documents:** PDF receipts, `admin_receipts`, bonus/reprint `admin_pos_bon`,
  `admin_pos_config`, `UStSatz` tax rates.
- **Payment abstraction:** `pos_payment.php` + `pos_payment_client.php`; simulator outcome
  toggles via `dev_and_test/simulations/pos_terminal_state.json` (`ok|reject|timeout`).
- **Ticket scan:** `admin_scan` — QR ticket validation (permission `tickets.scan`).
- **Time tracking & shifts:** `MitarbeiterZeiterfassung` · `ZeiterfassungPause`, `admin_shifts`,
  `admin_time_tracking`.
- **Accounting:** `admin_accounting`, `admin_accounting_config`, `admin_statistics`.

## 5. Management suite (RBAC-guarded admin/management routes)

| Cluster | Capabilities |
|---|---|
| Core catalog | films, films archive, schedule, timeline, snacks, specials, vouchers, collections, gallery, news |
| Operations | reservations, users, employees, guestbook, shifts, time tracking, setup, system |
| POS & finance | POS workspace, bonuses, POS config, accounting (+config), receipts, statistics, pricing rules |
| Loyalty & marketing | loyalty, loyalty tiers, webhooks, QR scan |
| Gastronomy & venue | restaurant, bar, floors, hall tech, document templates |
| Integrations & identity | API, API view, Nextcloud, external links, SaaS links, portals, ERP sync, SSO, IAM, services, Talk |
| AI & knowledge | AI config, management AI chat, knowledge base |
| Extension modules | fan-shop, IMDb records, organizations (B2B/school customers) |
| Shells | `management`, `admin_panel` hubs |

- **RBAC:** roles `kunde` ⊂ `mitarbeiter` ⊂ `mgmt`; `hat_recht()` / `requireRecht()`,
  `seiten_recht_map()`; permission union via `Department`/`DepartmentRecht` (Rev. 85).
- **Security:** CSRF tokens, prepared statements (`pdo()->prepare`), audit trail (`audit()`),
  login throttling (`LoginVersuch`).
- **Admin UX:** bilingual via `__t()`, admin shell with panel title map and navigation.
- **Management Center audit (Rev. 115):** System & Infrastruktur mega-menu = 4 tabs
  (Betrieb & Monitoring · Geräte & Hardware · KI & Kommunikation · Inhalte & Medien);
  chat widget suppressed in the admin container; session caches for SSO probes (5 min)
  and simulator health (60 s); device-registration bulk approve / purge stale (>24h);
  status chips + skeleton CSS in `mc_components.css`; reusable audit playbook
  in `docs/AUDIT/`.

## 6. Gastronomy, bar & lounge (Rev. 84 / 88)

- **Data model:** `MenuItem` · `MenuPlan` · `DiningTable` · `TableReservation` · `BarDrink` ·
  `BarPreorder` · `OpsZone` · `Holiday` · `TipPool`.
- **Routes:** public `gastronomie`/`restaurant`, `bar`/`lounge-bar`; admin `admin_restaurant`,
  `admin_bar`, `admin_floors`.
- **Dolibarr gastro integration (Rev. 88):** REST client + JSON cache, POS product schema,
  product seeder, shared accordion catalog (`app/views/gastro_catalog.php`, `gastronomie.js`).

## 7. Operations — Cinema Control Center

- **Web `cinema_control`:** Live Operations shell + Sim Deck (reads legacy `stack_registry.json`).
- **Cinema ContainerControl (standalone desktop GUI, Rev. 86):** Rust `eframe`/`egui` + `tokio`
  app in `dev_and_test/cinema_containercontrol/` — shared `container_registry.json` v2,
  profiles, quick launch. Gates: `cargo check` · `cargo clippy` · `cargo test`.
- **Legacy:** `admin_containers` (deprecated Rev. 58 — read-only, no nav entry).

## 8. Integrations

| Integration | Facilities |
|---|---|
| LDAP directory | `ldap_client.php`, `auth_ldap.php`; OpenLDAP + phpLDAPadmin; consolidated role tree (`ou=roles`, Rev. 92) |
| SSO (Authentik) | OIDC via `sso_bridge.php` (HMAC handoff) + `sso_client.php`; `sso`, `sso_callback` routes; Authentik server/worker/db/redis |
| Nextcloud | `nextcloud_client.php` (OCS/DAV/CalDAV), `talk_client.php`; `admin_nextcloud`, `admin_talk` |
| Mail | `mail.php`, `MailOutbox`, `cli/mail_queue.php`; Stalwart mail container |
| ERP | Dolibarr + Invoice Ninja via `erp_client.php`, `cli/erp_sync.php`, `admin_erp_sync` |
| Service hub (Rev. 85) | `integration_orchestrator.php`, `includes/sync/*_sync.php`, `ServiceIntegrationInstance`/`ServiceEndpoint`/`ServiceSyncLog`, `admin_services` |
| Webhooks | HMAC-signed delivery, retry queue (`Webhook`/`WebhookQueue`/`WebhookLog`), `dev_and_test/tes_seed/webhook_cron.php`, `admin_webhooks` |
| AI / RAG | `ai.php`, `llm_bridge.php`, `image_bridge.php`, `rag.php`; LM Studio bridge; `admin_ai`, `admin_ai_chat`, `admin_knowledge`; `WikiArtikel`, `KiChunk`, `KiLog` |

- **Switching model:** `integration_enabled()` resolves
  `dev_and_test/docker_containers/integrations.json` → `CINEHAUS_INTEGRATION_*` env → OFF;
  clients return `['ok'=>bool,'data'=>…,'error'=>…]` and never throw.

## 9. Interfaces & APIs

- **REST API v1** (`app/api/index.php`, spec `app/api/openapi.yaml`): `X-API-Token`, rate limit,
  brute-force lockout; catalogue, bookings, members, LDAP, Nextcloud, finance endpoints.
- **REST API v2** (`app/api/v2.php`, spec `app/api/v2_openapi.yaml`): session auth +
  `X-CSRF-Token` (POST/DELETE), ownership checks; member + group-booking families.
- **Internal service API v1** (`app/api/internal.php`): `X-Service-Token`, read endpoints for
  the service-mode data gateway (`app/includes/data_gateway.php`); contract
  `docs/reference/openapi/cinehaus-internal-api-v1.yaml`.
- **JSON endpoints:** `chat_status` · `chat_send` · `chat_vorschlaege` · `chat_kontakt` ·
  `chat_mgmt_send` · `chat_mgmt_status` · `api_rev85` (movie search, editions, fan-shop,
  hall-tech).
- **App modes (Rev. 83):** one codebase, five isolated modes via `CINEHAUS_APP_MODE`
  (`api` · `public` · `admin` · `pos` · `control`; allowlists + login domains in
  `app/includes/app_mode.php`).

## 10. Simulation fleet — Dev/Test only

- **Simulation fleet** (`dev_and_test/docker_containers/docker-compose.sim.yml`, profile `sim`):
  identical containers on `dev_and_test/services/sim_base` (Python stdlib HTTP server;
  `GET /health|/state`, `POST /event|/reset`; env `SIM_NAME`, `SIM_PORT`, `SIM_GROUP`).
  Loopback ports :9001–:9033: screen masking · 3D rig · VIP seating · projector thermals ·
  saal CCTV · TSE printer · POS hardware · customer display · tip jar · cash recycler ·
  NFC tap · webhook race · SEPA bank · DATEV validator · DSFinV-K validator · gate turnstile ·
  foyer signage · trailer stream · PA intercom · captive WiFi · wallet pass · Greta a11y ·
  screenreader · contrast stress · chaos engine · overflow trigger · ticket bot · split brain ·
  floor staff · concessions IoT · dispenser · year timelapse · cinema-control.
- **POS payment simulator:** `pos-simulator` :9090
  (`dev_and_test/simulations/services/pos_payment_simulator`).
- **Host mocks** via `dev_and_test/simulations/simctl.sh`: paypal :8181 · stripe :8182 ·
  credit_card :8183 · mail :8184 (+ SMTP 2525).
- **Consolidation blueprint:** multi-function `fcms-sim-*` containers (blueprint only —
  `docs/reference/deepdrift_reports/03_50_Simulation_Containers_Consolidation_Naming_and_Features.md`).
- **Registries:** `container_registry.json` v2 (GUIs) + legacy `stack_registry.json`
  (web Sim Deck) — dual-registry drift is a known open topic.

## 11. Dev/Test environment

- **Quick Test stack:** `docker-compose.dev.yml` (`cinehaus-quickdev`) — web :8081 + MariaDB
  11.4 (+phpMyAdmin :8082 profile `tools`); `scripts/test_setup.sh --clean|--with-demo`,
  `scripts/test_reset.sh`, `scripts/seed_dev.sh`.
- **Full dev stack:** `dev_and_test/docker_containers/docker-compose.yml` (`cinehaus-dev`;
  profiles `tools` · `identity` · `nextcloud` · `office` · `mail` · `sso` · `erp` · `sim` ·
  `sim-bus`); app split `docker-compose.apps.yml` (core-api :8097 · public-web :8081 ·
  admin-suite :8098 · pos-kiosk :8099 · cinema-control :8100); lifecycle `bin/stack.sh`,
  `bin/preflight.sh`.
- **Seeds:** `app/sql/cinehausdb.sql` (single idempotent schema + static catalogue), Mode A
  `dev_and_test/tes_seed/install_clean.php` (clean), Mode B `dev_and_test/tes_seed/seed_all.php` (seeder chain, `--ohne=`,
  `--mit-synthetic`), `seed_massive.php`, `seed_rev85.php`, `database/seeds/dev_test/` bundle
  (never production), `dev_and_test/bin/demo.sh import|reset --yes|seed|status`.
- **Gates & tests:** `dev_and_test/tests/quality_gate.sh` (php -l sweep, bash -n, py_compile,
  code_audit.py, PHPStan), `smoke.sh`, `e2e_core_only.sh` · `e2e_rbac.sh` ·
  `e2e_admin_shell.sh`, `verify_rev*.sh`, `api_smoke.php`, python `unittest` suites, pytest
  e2e (`dev_and_test/e2e/`), `dev_and_test/tools_dev/php_lint_fallback.py`.
- **Tooling:** `dev_and_test/tools_dev/` (docker proxy, stack model/executor, `code_audit.py`,
  `backup_cinehaus.sh` / `restore_cinehaus.sh` open-format backup),
  `dev_and_test/simulations/simctl.sh`, asset generators (`app/tools/` — posters, backdrops,
  badges; manifest `app/assets/img/asset_manifest.json`).
- **ContainerControl GUI:** `dev_and_test/cinema_containercontrol/` (Rust native desktop app).
- **Audit playbook:** `docs/AUDIT/` — screenshot + deep-code audit workflow, checklists,
  report/matrix templates (Rev. 115).
- **Credentials:** `dev_and_test/credentials/` — fictional dev/test logins only.

## 12. Production environment (AI-free — human operated)

- **Monolith stack:** `docker-compose.yml` (`cinehaus-prod`) — web :8090 + MariaDB +
  stalwart-mail.
- **5-container split:** `docker-compose.prod.apps.yml` (`cinehaus-prod-apps`) — db (internal)
  + core-api :8094 · public-web :8090 · admin-suite :8091 · pos-kiosk :8092 ·
  cinema-control :8093; preflight `scripts/prod_5container_preflight.sh`.
- **Clean install (Mode A):** `php dev_and_test/tes_seed/install_clean.php --login=… --password=…` — schema
  + initial `mgmt` admin only, no demo data; schema via root import
  (`app/sql/00_setup_db_and_users.sql` → `cinehausdb.sql`), app DB user `cinehaus_app`
  DML-only.
- **Runbooks:** `docs/guides/operations/production_runbook.md` · `initial_configuration.md` ·
  `safe_updates.md` · `backup_recovery.md` · `prod_5container_deploy.md`.
- **Handover boundary:** Dev/Test → Production only via a checksummed handover package
  executed by a human operator (`AGENTS.md` §2e). Secrets from `.env` only; backups
  `dev_and_test/tes_seed/backup.php` → `app/backups/`.

## 13. Maintenance rule

- A wave landing a new capability updates the matching group here in the same change.
- No undated counts in this file — dated measurements belong to
  `SYSTEM_OVERVIEW_AND_SITEMAP.md`.
- Detailed slice specs: `docs/project/topics/` · domain deep dives:
  `docs/project/topics/07_Cinema_Domain_and_Features/` (ticketing, screening, POS,
  hardware, gastronomy, Dolibarr integration).
