# current_state.md — CINEHAUS project status (Rev. 112, 2026-12-28)

> **Rev. F069 delta (2026-12-31):** Dynamic hall & venue management — `halls` table expanded
> (code, venue_type, seating_mode, total_capacity, capabilities JSON, default_cleaning_buffer_minutes,
> status, sort_order); zero hardcoded halls in the production schema (demo seeds moved to
> `database/seeds/dev_test/sql/30_seed_halls.sql`); new route `admin_halls` (perm `halls.manage`)
> with CRUD console; F-039 schedule lanes + buffer-aware overlap checks + F-036 capacity denominator
> now read the live `halls` table. Report: `../completed/requirements/requirement_rev123_hall_venue_management/`.
>
> **Rev. 112 delta (2026-12-28):** AI Media Toolbox (`docs/toolbox/ai_toolbox/`), Admin Suite → Management
> relabel, POS & Display 1:n registries (`admin_pos_registry`, `admin_display_registry`), poster lifecycle
> (`app/media/movies/placeholderposter/` + `backfill_posters.php`), simulation state engine
> (`dev_and_test/simulations/sim_state.json`). See repo root README "Rev. 112" section.
>
> **Deepdrift rewrite (2026-12-24).** The historic takeover log (Rev. 11–46, formerly 1076 lines)
> is condensed into this pointer page. Episode history: `development_history.md`; wave status:
> `../project/topics/OPEN_TOPICS_STATUS.md` + `../project/topics/IMPLEMENTATION_STATUS.md`;
> audit reports: `../reference/deepdrift_reports/01…06`; measured system map: repo root
> `SYSTEM_OVERVIEW_AND_SITEMAP.md`.

## 1. Snapshot (measured 2026-12-24)

| Fact | Value |
|---|---|
| Stack | PHP 8.5 (Apache mod_php, pdo_mysql, ldap, intl) · MariaDB 11.4 (`cinemagsys`) · vanilla JS/CSS, no framework/bundler/CDN |
| Enum routes (`app/index.php`) | **96** case labels + legacy alias map |
| DB tables (`app/sql/cinehausdb.sql`) | **89** (single idempotent file, root import; app user DML-only) |
| API surfaces | v1 (token, 29 labels) · v2 (session+CSRF, 21+ routes) · internal v1 (12 GET, service tokens) |
| CLI scripts | 38 (`install_clean.php`, `seed_all.php` 10-chain, `seed_rev85.php`, `seed_massive.php`, …) |
| Pages / includes | 93 pages · ~85 controllers · ~80 views · 93 includes |
| Containers (registry v2) | **63** targets (Core 17 · Management 10 · Simulation 36) |
| Simulation services (measured) | **38** = 33 sim fleet + pos-simulator + 4 host mocks |
| Tests | 530 unittest green (2026-12-24); `smoke.sh` 47/49 (2 known seat-data deviations = client decision) |
| Git | last commits: `38697c4` "rebuile core, rename project" + initial; 17 modified + 3 untracked files pending a manual commit (agents never write Git) |

## 2. Feature state (Rev. 85)

**Implemented:** public website + seat booking (`Sitzsperre`, QR `Reservierung.QrHash`, dynamic
pricing `Preisregel`), standalone POS workspace (sessions/transactions/receipts, payment
simulation state), member area (loyalty/tiers/watchlist/seat prefs/journal/group booking),
55 admin/management routes (RBAC-guarded), gastronomy/bar/floors (Rev. 84), fanshop + IMDb +
organizations + hall-tech + document templates + IAM/services (Rev. 85), webhooks (HMAC + retry,
cron CLI), AI/RAG bridge (LM Studio), 5-container split (Rev. 83) with data gateway (transitional
`direct`), 63-target ContainerControl GUI + web `cinema_control` Sim Deck, 38-service simulation
mesh.

**Switchable integrations:** LDAP (osixia + phpLDAPadmin), Nextcloud 35 + PG16 + Redis +
Collabora, Stalwart mail, Authentik SSO (server/worker/PG/Redis), Dolibarr + Invoice Ninja on a
dedicated `erp-db`, MQTT bus, Dozzle, pos-simulator + 4 host mocks (flags: `integrations.json`
→ `CINEHAUS_INTEGRATION_*` → OFF).

## 3. Rev. 83–85 status

| Wave | State |
|---|---|
| Rev. 83 (luxury UI, MariaDB isolation, 5-container split) | implemented; S16 data-gateway lockdown open (`CINEHAUS_DATA_MODE=direct`) |
| Rev. 84 (CineHouse expansion) | implemented (`09_COMPLETION_REPORT.md`) |
| Rev. 85 ContainerControl standalone | completed (`03_completion_report.md`, 530 tests green) |
| Rev. 85 IAM/i18n/multi-instance hub | **code landed** (12 tables, 9 routes, `seed_rev85/` 7 modules, permission union `auth.php:419`, orchestrator + sync services, 6 service instances seeded); wave docs synced 2026-12-24 by this audit |
| Rev. 91 cinemagsys rename | done: DB `cinemagsys`, English schema (tables/columns/indexes/constraints), `Benutzer`→`members` (`member_id`), `cinemagsys-*` containers/volumes/network — docs in `../project/topics/10_cinemagsys_schema_migration/` |
| Rev. 92 LDAP role consolidation | done: 60 → 16 consolidated roles (`ou=roles`), legacy `ou=groups` tier (10 groups) removed, QA seed bug fixed; SQL `roles`/`role_permissions`, NC provisioning + auth checks updated — wave docs in `../project/topics/00_OPEN_TOPICS/Rev92_LDAP_Role_Consolidation/` |
| Rev. 93 Website-Admin RBAC docs + main test account seed | done (2026-12-25): ADR-Rev83-02 revised (Website-Admin follows RBAC — `mgmt` / mapped permission; `cinewebadmin` optional, no longer required), credentials + prod runbook aligned; main test account `Test` / `test@example.org` = active CineClub member (year, Platinum, 999999 points) |
| Rev. 104 Home/Program/Gallery redesign (2026-12-27) | implemented: programme date window `?tage=7\|14\|30` (default 14 d — HTML 34.7 MB → 1.33 MB, 1,818 → 15 day accordions), home premiere slot preview capped at 6 (+N link — 1.05 MB → 92 KB), Tier-1 posters for `Life`/`Parasite` (`app/tools/generate_extra_posters.py`), 8 gallery artworks (`app/tools/generate_gallery_art.py`), gallery lightbox hook (`gallery_lightbox.js`), `program.css` typography (sticky day headers, time badges, hall chips); `php_lint_fallback` + curl smoke green, code_audit no new findings; host gates (php/docker) UNVERIFIED |
| Rev. 108 Media Studio module (2026-12-28) | implemented: `app/media/studio/` — 9 style presets (photoreal/luxury cinema, cartoon, vector, 4 comic variants), 6 lighting presets, 7 cinema formats with safe zones, 8 ComfyUI API graph templates (`{{token}}` resolver + validator), VRAM profile for the 25–30 GB window, job store + runner (queue, backoff polling, sidecars), custom asset library, mask canvas + pure-PHP mask PNG, comic SVG toolkit, Inkscape/potrace bridge, `.ora`/`.kra` export, Krita/GIMP/Photocraft handoff + re-import watcher, CLI; spec `docs/toolbox/pipelines/media-studio.md`, wave register `Rev108_Media_Studio/`; host gates (php -l, ComfyUI run) UNVERIFIED |
| Rev. 109 Unified interactive map (2026-12-28) | implemented: dedicated asset folder `app/assets/interactive-map/` (`css/map-base.css`, `js/map-icons.js` · `map-layers.js` · `map-core.js` · `map-ui.js`, all < 350 lines) + `app/includes/interactive-map/` (`map-data.php` 66-room 250 m × 180 m catalogue with server-side visitor redaction, `map-renderer.php` `imap_render()` for visitor / employee / display modes); visitor `galerie` → Lageplan rebuilt on the unified component; `admin_site_map` merged "Geländeplan & Grundrisse" (`admin_floor_plans` redirects there); `facility_map` embedded in Start & Übersicht; display mode (fullscreen + 9 s floor cycle); single unified cinema icon `cin` (sprite, generator, icons.json); security layers expanded to the full spec (5 layers: 5 gates, 11 locks, 18 elevators + 18 F90 stairwells, 8 escape polylines, 4 assembly points SP 1–SP 4, new `assembly` toggle; detail levels low/std/high, labels + design toggles, OpenTopoMap light theme, letterbox fix); i18n dictionary extended (`imap_category` · `imap_access` · `imap_detail` · `imap_theme`, payload `labels`) so DE ⇄ EN switching translates inspector badge/category + toggle texts too; DB seeding `dev_and_test/tes_seed/seed_interactive_map.php` (66 map rooms as `IM-<FLOOR>-<nn>` in `facility_rooms` + 1,235 planned parking bars in `parking_spaces`, wired into `seed_all.php`, no schema change); original attachments archived verbatim under `docs/interactive_map/originals/`; Impressum/Footer/Copyright aligned to the Frankfurt data (`Kinogasse 1`, `60311 Frankfurt am Main`, config `firma_strasse`/`firma_ort`/`standort_info_text`, guarded SQL updates, `copyright.js`); original poster import `dev_and_test/tes_seed/attach_posters.php` (Downloads → `app/media/movies/poster/<slug>_original.<ext>` + `poster_url`, `--report` lists the 43 seeded films that still have only generated posters; guide §6 in `docs/guides/setup/media_assets.md`); spec `docs/interactive_map/` 01–05 (incl. implemented code & DB structure); php -l UNVERIFIED (no PHP binary on dev host), brace/paren gate green |
| Rev. 110 Vanilla map extension (2026-12-28) | implemented — **no React/TypeScript**, 100 % vanilla JS/CSS/HTML + PHP: `map-data-extra.php` (+20 rooms → 86 rooms on 10 floors incl. new 4. OG + 5. OG, enriched UG -1/-2/-3, public floors + `f4`/`f5`); `map-layers.js` (+ 10 m raster, wall double outline, door swing arcs, EG airlocks, EXIT badges, bus overlay hook); `map-core.js` (+ grid toggle); new `map-audio.js` (Web Audio: engine hum 48/96/143 Hz, door hiss 1.4 kHz band-pass, 720 Hz clicks, mute/volume); new `map-bus.js` (rAF bus & shuttle simulation `BUS_PATH`/`PASSENGER_PATH`, max 16 passengers); new `map-settings.js` + `map-extra.css` (⚙ settings drawer: display · layers · audio · view); renderer toolbar (Ton, ⚙ Einstellungen, bus panel) + 7-script chain, `map-ui.js` mounts; seeder now seeds 86 rooms (`f4` 4 / `f5` 5 floor levels); React prototype removed (`docs/interactive_map/prototype/README.md` → vanilla mapping); docs 01/02/04/05 + site docs synced; php -l / browser smoke UNVERIFIED (no PHP/Node on dev host), JS tokenizer balance green |
| Rev. 111 Bus sim via sim container (2026-12-28) | implemented: bus/shuttle simulation runs **only** through the existing sim-* container fleet — new container `sim-map-transit` (`dev_and_test/services/sim_map_transit/server.py` Py-stdlib + Dockerfile, same HTTP contract /health /state /event /reset, port 9034, env SIM_NAME/SIM_PORT/SIM_GROUP); `docker-compose.sim.yml` service + header (fleet 34), registry entries in `tools_dev/stack_registry.json` + both `container_registry.json` (subgroup `sim_transit` "Transit & Mobility"), integration flag `sim_map_transit` (default false, env `CINEHAUS_INTEGRATION_SIM_MAP_TRANSIT`); PHP bridge `app/includes/interactive-map/map-bus-sim.php` (registry lookup via `cinema_control_sim_matrix()`, flag gate, fixed allowlist dispatch/doors/depart/reset, `hw_bridge_get/post`), new `hw_bridge_get()` in `cinema_hw_bridge.php`, JSON endpoint `app/api/map_bus.php` (503 disabled / 502 unreachable / 400 unknown), renderer `$data['sim']` payload + disabled bus panel (`is-offline`, hint), `map-bus.js` rewritten to poll/post + display interpolation only (no local fallback simulation, 331 lines); architecture doc `docs/interactive_map/06_bus_sim_container_architecture.md`; docs 01/05/prototype README/`DOCKER_AND_INFRASTRUCTURE.md` synced; py_compile/JSON/YAML/tokenizer gates green; live container run + php -l + browser smoke UNVERIFIED (no PHP/Docker/Node on dev host) |
| Rev. 112 Public transport simulation (2026-12-28) | implemented: bus/shuttle simulation extended to **public transport simulation — Bus · Shuttle · Taxi · S-Bahn · U-Bahn**, still exclusively via the sim container `sim-map-transit` (server.py v2.0.0, 254 lines: 5 independent per-line state machines `off→entering→boarding→departing→off`, per-line route/pax_path geometry + timings + kind bus/taxi/rail + colour in the snapshot; `POST /event {event, line}` — unknown_line → 400); PHP proxy: `map-bus-sim.php` + `IMAP_BUS_SIM_LINES` allowlist & `line` param (130 lines), `app/api/map_bus.php` body `{event, line}` (76 lines), renderer transit panel with line chips Bus · Shuttle · Taxi · S-Bahn · U-Bahn + i18n (321 lines); `map-bus.js` rewritten as multi-line overlay drawing all lines from container geometry (bus/taxi/rail vehicles, pax dots, selected-line control/status, rAF interpolation, audio transitions; 349 lines); `map-extra.css` chips/styles (84 lines); arch doc `06_bus_sim_container_architecture.md` rewritten (lines table, contract `extra.lines[id]`, events); docs 01/05/prototype README/DOCKER synced; py_compile + JS/PHP tokenizer balance green; live container run + php -l + browser smoke UNVERIFIED (no PHP/Docker/Node on dev host) |
| Rev. 115 Management Center audit fixes (2026-12-30) | implemented: System & Infrastruktur mega-menu 29 items → 4 tabs (Betrieb & Monitoring · Geräte & Hardware · KI & Kommunikation · Inhalte & Medien, groups ≤ 6); chat widget suppressed in admin container + `chat_status` allowlisted (0 console 404s); display-config craft preview only embeds existing files (0 image 404s; view split into 3 partials); `admin_sso` health probes session-cached 5 min (~687 ms → ~6 ms cached); `admin_system` simulator health session-cached 60 s; device-registration bulk approve / purge stale (>24h) + POS menu entry re-enabled; `mc_components.css` chips/skeleton/feature-card/mega-nav tabs; reusable audit suite `docs/reference/audit/`; former docs asset folder removed (runtime assets in `app/media/`) |

## 4. Open items (from the Deepdrift audit)

1. **P0 bugs:** pos-simulator build path (`docker_containers/docker-compose.yml:439`), public app-mode
   allowlist gaps (`fanshop`, `api_rev85`, `sso`, `sso_callback`), root prod `mariadb:11` unpinned.
2. **P1:** dual container registries (55 vs 63), a11y label mismatch, `seed_all.php` docblock.
3. **P2:** S16 data-gateway rollout (UI containers still `direct` with DB creds), prod preflight
   must reject dev-default secrets (ERP/IN/Dolibarr).
4. **P3:** simulation consolidation 38 → 6 `fcms-sim-*` (report 03).
5. **P4:** Unified Simulation Control Center + UI/UX upgrades (report 05).
6. **P5:** prod hardening & checksummed handover.
Granular P0–P5 timeline (W/D/H/M/S): `../reference/deepdrift_reports/06_Testing_Granular_Timeline_and_Action_Plan.md`.
Known non-issues: the 2 smoke seat-data deviations must NOT be "fixed" without a client decision.

## 5. Verification posture (honest)

- 530 unittest green per the Rev. 85 CC report; static suites (`verify_rev59_61/63/64/83/84.sh`)
  run on a host with php/docker/mariadb.
- On the audit workstation the terminal shell integration is unreliable and php/docker are absent
  as gates — runtime checks stay **UNVERIFIED (host gate)** until run on the Dev host.
- This audit was docs-only: no code, compose, or schema changes; no deletions; no Git writes.

## 6. Where to look next

- Feature catalogue (grouped: features · simulations · dev · prod): `../../FEATURES.md`
- System map & sitemap: `../../SYSTEM_OVERVIEW_AND_SITEMAP.md`
- Docker/infra & sim blueprint: `../../DOCKER_AND_INFRASTRUCTURE.md`
- Dev/Test/Prod operations & data reset: `../../SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md`
- Interfaces & legacy inventory: `../../INTERFACES_AND_DEPRECATED_AUDIT.md`
- Audit reports: `../reference/deepdrift_reports/` · guidelines: `../guidelines/GUIDELINES.md`
- Historic takeover diagnosis (LM Studio embedding HTTP 400 root cause, Rev. 11): archived via
  `../archive/README.md` and git history.
