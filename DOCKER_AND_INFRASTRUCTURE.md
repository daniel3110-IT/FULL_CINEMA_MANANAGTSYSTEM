# DOCKER_AND_INFRASTRUCTURE.md — Containers, Simulation Fleet & Consolidation Blueprint

> **Baseline:** Rev. 85 · measured 2026-12-24 · English. Sources: all `docker-compose*.yml`,
> `dev_and_test/cinema_containercontrol/container_registry.json` (63 targets), compose label overlays.

## 1. Compose file matrix

| File | Project | Services | Notes |
|---|---|---|---|
| `dev_and_test/docker_containers/docker-compose.yml` | `cinehaus-dev` | **24** | core + profiles: `tools` (phpmyadmin), `identity` (ldap, lam), `nextcloud` (nextcloud, nextcloud-db, redis), `office` (collabora), `mail` (stalwart-mail), `sso` (authentik ×4), `erp` (erp-db, dolibarr, invoice-ninja), `sim` (pos-simulator), `sim-bus` (mqtt) |
| `dev_and_test/docker_containers/docker-compose.apps.yml` | `cinehaus-apps` | **5** | core-api :8097 · public-web :8081 · admin-suite :8098 · pos-kiosk :8099 · cinema-control :8100 |
| `dev_and_test/docker_containers/docker-compose.sim.yml` | `cinehaus-dev` | **33** | sim fleet, profile `sim`, loopback :9001–:9033 |
| `dev_and_test/docker_containers/docker-compose.labels.yml` | — | overlay | `cinehaus.group` / `cinehaus.subgroup` labels (core/management) |
| `dev_and_test/docker_containers/docker-compose.sim.labels.yml` | — | overlay | subgroup labels for the 33 sims |
| `dev_and_test/docker_containers/docker-compose.db-debug.yml` | — | overlay | opt-in `127.0.0.1:3306` DB exposure |
| `docker-compose.dev.yml` (root) | `cinehaus-quickdev` | **3** | web :8081 + db [+ pma :8082] |
| `docker-compose.yml` (root) | `cinehaus-prod` | **3** | web :8090 + db + stalwart-mail |
| `docker-compose.prod.apps.yml` (root) | `cinehaus-prod-apps` | **6** | db + 5 app modes :8090–:8094 |

Conventions: networks `ch_core` (internal) · `ch_edge` · `ch_integration` (external
`cinehaus_integration`); per-service `json-file` logging (10m × 3); healthchecks with
`start_period`; `restart: "no"` in Dev / `unless-stopped` in Prod; loopback-only ports.

## 2. Registered container targets (64) — registry v2

| Group | Subgroup | Services |
|---|---|---|
| **Core (17)** | `web_app` | web, public-web, admin-suite, pos-kiosk, cinema-control, quick-web |
| | `api_gateway` | core-api |
| | `databases` | db, erp-db, quick-db |
| | `identity_sso` | ldap, authentik-server, authentik-worker, authentik-db, authentik-redis |
| | `caching_bus` | redis, mqtt |
| **Management (10)** | `files_collab` | nextcloud, nextcloud-db, collabora |
| | `admin_uis` | phpmyadmin, lam, quick-pma |
| | `mail_groupware` | stalwart-mail |
| | `erp_invoicing` | dolibarr, invoice-ninja |
| **Simulation (37)** | `sim_pos` | pos-simulator, sim-payment (host ×3: paypal/stripe/credit_card), sim-tse-printer, sim-pos-hardware, sim-customer-display, sim-tip-jar, sim-cash-recycler |
| | `sim_hardware` | sim-cinema-control, sim-screen-masking, sim-3d-cinema-rig, sim-vip-seating, sim-projector-thermals, sim-saal-cctv |
| | `sim_gate` | sim-nfc-tap, sim-gate-turnstile, sim-wallet-pass |
| | `sim_chaos` | sim-webhook-race, sim-overflow-trigger, sim-chaos-engine, sim-split-brain |
| | `sim_foyer` | sim-foyer-signage, sim-trailer-stream, sim-pa-intercom, sim-wifi-captive, sim-concessions-iot, sim-dispenser, sim-greta-accessibility, sim-screenreader, sim-contrast-stress |
| | `sim_data` | sim-sepa-bank, sim-datev-validator, sim-dsfinvk-validator, sim-ticket-bot, sim-floor-staff, sim-year-timelapse |
| | `sim_mail` | sim-mail (host) |
| | `sim_transit` | sim-map-transit (Rev. 111/112 — public transport state machines bus · shuttle · taxi · S-Bahn · U-Bahn for the interactive site map, dedicated stdlib server `dev_and_test/services/sim_map_transit`, see `docs/interactive_map/06_bus_sim_container_architecture.md`) |

Sources of truth: `container_registry.json` (64) for the standalone GUI
(`dev_and_test/cinema_containercontrol/`); legacy `tools_dev/stack_registry.json` (56) is still
read by the web Sim Deck (`cinema_control_lib.php`) — **dual-registry drift**, see §6.

## 3. Simulation services — measured inventory (39)

33 identical fleet containers run `dev_and_test/services/sim_base` (Python 3.12-alpine,
stdlib `ThreadingHTTPServer`; `GET /health|/state`, `POST /event|/reset`; env `SIM_NAME`,
`SIM_PORT`, `SIM_GROUP`). Ports (loopback): 9001 masking · 9002 3D rig · 9003 VIP seating ·
9004 thermals · 9005 CCTV · 9006 TSE printer · 9007 POS hardware · 9008 customer display ·
9009 tip jar · 9010 cash recycler · 9011 NFC tap · 9012 webhook race · 9013 SEPA · 9014 DATEV ·
9015 DSFinV-K · 9016 turnstile · 9017 signage · 9018 trailer stream · 9019 PA · 9020 captive
WiFi · 9021 wallet pass · 9022 Greta a11y · 9023 screenreader · 9024 contrast · 9025 chaos
engine · 9026 overflow · 9027 ticket bot · 9028 split brain · 9029 floor staff · 9030
concessions IoT · 9031 dispenser · 9032 timelapse · **9033 cinema-control** (moved from 9000 —
Authentik collision, Rev. 85) · **9034 map-transit** (Rev. 111 — 34th fleet member, dedicated
server `dev_and_test/services/sim_map_transit`, same HTTP contract; map access only via
`app/api/map_bus.php`, flag `sim_map_transit`).
Plus **pos-simulator** :9090 (`dev_and_test/simulations/services/pos_payment_simulator`) and
**4 host mocks** via `simctl.sh` (ephemeral `docker run --rm` on `cinehaus_integration`):
paypal :8181 / stripe :8182 / credit_card :8183 / mail :8184 (+ SMTP 2525).

## 4. Consolidated blueprint — 38 → 6 (`fcms-sim-*`)

Multi-function containers: one process per group running **all member sims in parallel**
(thread-per-sim worker pool + shared `SimRegistry`, path routing `/s/<name>/health|state|event|reset`,
legacy root endpoints kept as aliases for compatibility).

| New container | Port | Absorbs (#) | Function workers |
|---|---|---|---|
| `fcms-sim-hardware-av` | :9101 | 6 | cinema-control, screen-masking, 3d-cinema-rig, vip-seating, projector-thermals, saal-cctv |
| `fcms-sim-pos-payments` | :9102 (+compat :9090, :8181–8183) | 9 | tse-printer, pos-hardware, customer-display, tip-jar, cash-recycler, pos-simulator, paypal, stripe, credit_card |
| `fcms-sim-gate-access` | :9103 | 3 | nfc-tap, gate-turnstile, wallet-pass |
| `fcms-sim-chaos-resilience` | :9104 | 4 | webhook-race, overflow-trigger, chaos-engine, split-brain |
| `fcms-sim-foyer-media` | :9105 | 9 | foyer-signage, trailer-stream, pa-intercom, wifi-captive, concessions-iot, dispenser, greta-accessibility, screenreader, contrast-stress |
| `fcms-sim-data-finance` | :9106 (+compat :8184, SMTP :2525) | 7 | sepa-bank, datev-validator, dsfinvk-validator, ticket-bot, floor-staff, year-timelapse, mail |

**Savings (estimates; basis: idle stdlib RSS ≈ 20 MB/sim):** containers 38 → 6 (−84%) ·
RAM ≈ 770 MB → ≈ 210 MB (−73%) · healthchecks/binds 38 → 6 (+5 compat) · single shared image.
`mqtt` (mosquitto :8096 ws) remains a shared sim-support service. (Dozzle was removed in Rev. 88.)
Full mapping, concurrency design, feature/UI upgrades and migration M0–M6:
`docs/reference/deepdrift_reports/03_50_Simulation_Containers_Consolidation_Naming_and_Features.md`.
**Blueprint only — not implemented by this audit.**

## 5. Ports, env, profiles (quick reference)

| Range | Use |
|---|---|
| 8080–8096 | dev stack UIs (Nextcloud 8080, web 8081, pma 8082, lam 8085, stalwart 8091, dolibarr 8092, IN 8093, mqtt ws 8096) |
| 8097–8100 | apps split (core-api 8097, admin 8098, pos 8099, control 8100) |
| 8090–8094 | prod apps split |
| 9001–9033 | sim fleet · 9090 pos-sim · 8181–8184 + 2525 host mocks · 9000 Authentik · 3307 erp-db · 3306 db-debug |

Env: `KINO_DB_*` (app DB), `MARIADB_ROOT_PASS`, `KINO_API_TOKEN`, `KINO_WEBHOOK_SECRET`,
`KINO_SECRET_KEY`, `CINEHAUS_INTEGRATION_<LDAP|NEXTCLOUD|PAYMENT_SIM|MAIL_SIM|LLM|POS_SIM>`
(flags: `integrations.json` → env → OFF), `CINEHAUS_APP_MODE`, `CINEHAUS_DATA_MODE`,
`CINEHAUS_CORE_API_URL`, `CINEHAUS_SERVICE_TOKEN(S)`, `CINEHAUS_SSO_*`, `POS_SIM_BASE_URL`,
`NEXTCLOUD_*`, `LDAP_*`, `AUTHENTIK_*`, `ERP_DB_*`.

## 6. Known infrastructure defects (fix strategies: report 04)

1. ~~**pos-simulator build path broken:**~~ **FIXED 2026-12-25** — `docker_containers/docker-compose.yml`
   now uses `build: ../simulations/services/pos_payment_simulator` (Deepdrift report 04, B-01 closed).
2. **Dual registries:** web Sim Deck reads `stack_registry.json` (55), GUI reads
   `container_registry.json` (63).
3. **a11y label mismatch:** sims report `SIM_GROUP=a11y` but labels place them in `sim_foyer`.
4. **Unpinned images / dev defaults:** root prod `mariadb:11` (vs 11.4), `dolibarr:latest`
   (documented pin-waivers), ERP dev defaults `erp-root-dev`/`dolibarr`,
   Invoice Ninja placeholder `APP_KEY` — rotate before prod.
5. **Transitional prod:** `CINEHAUS_DATA_MODE=direct` + `ch_core` on UI containers until S16.

## 7. Production topology

`docker-compose.prod.apps.yml` (human-run): `db` (internal only, volume `cinehaus-db-prod`) +
`core-api` (+`CINEHAUS_SERVICE_TOKENS`) + 4 UI containers on loopback ports; TLS/reverse proxy by
the operator; first-boot schema import via `app/sql/cinehausdb.sql` mount; runbook
`docs/guides/operations/prod_5container_deploy.md`; preflight `scripts/prod_5container_preflight.sh`.
Dev/Test assets (`dev_and_test/`) never ship to production.

## 8. Management control actions — spec addendum (requested 2026-12-24)

Extends §4/§6: (a) admin start/stop of simulation groups from the management UI, (b) full docker
stack control (start/stop/restart/delete + clone) in the standalone GUI, (c) schema file rename.
**Specs only — no compose/code/schema change in this audit.**

### 8.1 Web management — start/stop simulation groups (dev/sim only)

- Surface: `cinema_control` (Sim Deck) gets a "Group Control" block; `admin_containers` stays
  read-only and links to it.
- Allowed actions (whitelist, per consolidated `fcms-sim-*` group): `start`, `stop`, `restart`,
  `reset` (state) + `start all` / `stop all`.
- Guards: permission `cinema_control` (mgmt, dev/sim env only) + CSRF token + `audit()` entry;
  disabled when not in Dev/Test (env banner check); no arbitrary command strings.
- Mechanics (planned): PHP controller calls a local dev-only bridge — `tools_dev/docker_proxy.py`
  or the GUI CLI shim `cinema_containercontrol_gui.py --action start-group <name>` — which runs
  `docker compose -f docker_containers/docker-compose.sim.yml --profile sim up -d <group-services>`.
- Acceptance: 403 without permission; `audit` row written; group state badge updates ≤ 30 s.

### 8.2 GUI `cinema_containercontrol/cinema_containercontrol_gui.py` — group + stack actions

- Today: collapsible tree group Start/Stop, per-container start/stop/restart (`actions.py`),
  presets, Tools menu, log streams, shell tab, `--self-check`.
- Extend to: (1) group controls for the consolidated `fcms-sim-*` containers (registry v2);
  (2) **docker stack manager for all compose projects** (`cinehaus-dev`, `cinehaus-apps`,
  `cinehaus-quickdev`; `cinehaus-prod` view-only): per container `start / stop / restart /
  delete` with confirm dialog + dry-run; (3) **clone**: duplicate a service definition (new
  name, new port, new `SIM_NAME`) into an operator overlay compose file — tracked compose files
  are never edited by clone.

### 8.3 Schema file rename — planned, NOT executed

- Proposal: `app/sql/cinehausdb.sql` → **`cinehaus_schema.sql`** as the new standard name
  (final name is a user decision; alternative `cinehaus_schema_v1.sql`).
- Reference sweep required in the rename slice: compose mounts (`docker-compose.dev.yml`, root
  `docker-compose.yml`, `docker-compose.prod.apps.yml`, `dev_and_test/docker_containers/initdb/`),
  `dev_and_test/docker_containers/bin/db-ensure-schema.sh`, `app/cli/install_clean.php`,
  `dev_and_test/bin/demo.sh`, `scripts/*`, schema tests (`test_sql_seeds`, `test_schema_completeness`),
  docs mentioning `cinehausdb.sql`.
- Rules: single-file schema law unchanged; content untouched; **no rename/deletion without an
  explicit ACT rename slice** (old file stays until every reference is updated).




## Rev. 112 additions

- AI Media Generation Toolbox: `docs/toolbox/ai_toolbox/` (config-ui popup, cinema presets, budget caps, fast status, interactive menu).
- Admin Suite container relabeled **Management** in `container_registry.json` (Docker name `cinemagsys-admin-suite` preserved).
- POS & Display Integrations registries: routes `admin_pos_registry`, `admin_display_registry` (1:n, kiosk lock, offline fallback) under System & Infrastruktur.
- Poster lifecycle: originals in `app/media/movies/poster/`, titled placeholders in `app/media/movies/placeholderposter/`; backfill CLI `app/cli/backfill_posters.php`.
- Simulation state engine: `dev_and_test/simulations/sim_state.json` (profiles + auto-stop timers; configuration via Management Center only).
