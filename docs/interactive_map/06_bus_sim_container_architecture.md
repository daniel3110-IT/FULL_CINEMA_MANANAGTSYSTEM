# 06 — Public Transport Simulation (Bus · Shuttle · Taxi · S-Bahn · U-Bahn): Sim-Container Architecture (Rev. 111/112)

> **Principle:** the interactive site map **never simulates locally**. The whole
> public transport state machine — **bus · shuttle · taxi · S-Bahn · U-Bahn** —
> lives in the dedicated simulator container **`sim-map-transit`** inside the
> existing `sim-*` container fleet
> (`dev_and_test/docker_containers/docker-compose.sim.yml`, profile `sim`,
> Dev/Test only) and follows the same HTTP contract as the shared `sim_base`
> containers (`GET /health` · `/state`, `POST /event` · `/reset`).
> Stack stays 100 % vanilla: PHP 8 proxy + classic JS overlay — no React/TS.
> Rev. 111 introduced the container bridge for the bus/shuttle; Rev. 112 turned
> it into the public transport simulation (5 lines, geometry delivered by the
> container snapshot).

## 1. Component overview

```text
Browser (map overlay map-bus.js, vanilla JS)
   │  GET  api/map_bus.php?action=state            (poll: 250 ms active / 1.2 s idle)
   │  POST api/map_bus.php?action=event  {"event":"dispatch|doors|depart","line":"bus|shuttle|taxi|sbahn|ubahn"}
   ▼
PHP endpoint  app/api/map_bus.php                 (fail-closed guard chain)
   │  require includes/interactive-map/map-bus-sim.php
   │  1. container row from registry: cinema_control_sim_matrix() → id sim-map-transit
   │  2. integration flag sim_map_transit must be ON
   │  3. fixed allowlists: events dispatch|doors|depart|reset · lines bus|shuttle|taxi|sbahn|ubahn
   │  4. URL = http://<container_name>:<port> from registry (never user input)
   ▼
hardware bridge  app/includes/cinema_hw_bridge.php  (hw_bridge_get / hw_bridge_post, 1 s timeouts)
   ▼
sim container  sim-map-transit  (dev_and_test/services/sim_map_transit/server.py, port 9034)
   │  authoritative per-line state machine (wall clock, lazily advanced):
   │  off → entering (t 0→1) → boarding (doors toggle, passengers spawn while
   │  doors open) → departing (t 1→0) → off  — for each of the 5 lines
   ▼
snapshot {simulator:"sim-map-transit", extra:{lines:{id:{phase,t,doors,pax[],kind,color,route[],pax_path[],params}}, updated_ms}}
   ▲ map-bus.js paints ALL lines + vehicles + passengers and interpolates
     between snapshots (rAF, display only) — geometry comes from the container
```

## 2. Lines (all simulated inside `sim-map-transit`)

| Line id | Mode | Vehicle `kind` | Stop (site grid 250 × 180 m) | Timings (enter / leave / pax / spawn / max pax) |
|---|---|---|---|---|
| `bus` | Bus (ZOB) | `bus` | ZOB bay (141,154) → entrance (120,136) | 9.0 s / 7.2 s / 3.2 s / 0.62 s / 16 |
| `shuttle` | Shuttle (ZOB West) | `bus` | west ZOB bay (97,151) → entrance (118,136) | 7.5 s / 6.0 s / 2.8 s / 0.70 s / 10 |
| `taxi` | Taxi (Kiss & Ride) | `taxi` | taxi rank (74,152) → entrance (120,136) | 6.5 s / 5.5 s / 2.4 s / 1.10 s / 4 |
| `sbahn` | S-Bahn (RMV) | `rail` | RMV underpass northbound (238,110) → main entrance | 11.0 s / 9.0 s / 4.0 s / 0.55 s / 16 |
| `ubahn` | U-Bahn (RMV) | `rail` | RMV underpass southbound (238,86) → main entrance | 8.5 s / 7.0 s / 3.4 s / 0.60 s / 14 |

Every line ships its own `route` + `pax_path` polylines, display colour and
label (DE/EN) in the snapshot — the map client draws exclusively what the
container provides (no hardcoded paths in JS).

## 3. Files (all < 350 lines)

| Layer | File | Role |
|---|---|---|
| Simulator | `dev_and_test/services/sim_map_transit/server.py` (254) | Python 3 stdlib HTTP server: 5-line public transport state machines + contract (`/health`, `/state`, `/event`, `/reset`), env `SIM_NAME`/`SIM_PORT`/`SIM_GROUP` |
| Image | `dev_and_test/services/sim_map_transit/Dockerfile` | `python:3.12-alpine`, exposes 9034, healthcheck `/health` |
| Compose | `dev_and_test/docker_containers/docker-compose.sim.yml` | service `sim-map-transit` (build `../services/sim_map_transit`, `127.0.0.1:9034:9034`, `SIM_GROUP=transit`) — fleet now 34 containers |
| Registry (stack) | `dev_and_test/tools_dev/stack_registry.json` | service entry `sim-map-transit`, group `sim_transit`, profile `sim`, endpoint `localhost:9034` |
| Registry (v2) | `app/cache/container_registry.json` + `dev_and_test/cinema_containercontrol_py/container_registry.json` | entry `group: simulation`, `subgroup: sim_transit` (new subgroup "Transit & Mobility") → visible in Container Control GUI and in `cinema_control_sim_matrix()` |
| Flag | `dev_and_test/docker_containers/integrations.json` | `"sim_map_transit": false` (default off; env override `CINEHAUS_INTEGRATION_SIM_MAP_TRANSIT=1`) |
| PHP bridge | `app/includes/interactive-map/map-bus-sim.php` (130) | registry lookup, flag gate, `/state` + `/event` proxy, event + line allowlists, payload block `sim` (incl. `lines`) |
| HTTP client | `app/includes/cinema_hw_bridge.php` (135) | `hw_bridge_get()` next to `hw_bridge_post()` (curl, 1 s connect/timeout) |
| Endpoint | `app/api/map_bus.php` (76) | `GET ?action=state` / `POST ?action=event` (body `{event, line}`); 503 disabled, 502 unreachable, 400 unknown event/line/action, 405 GET-on-event |
| Renderer | `app/includes/interactive-map/map-renderer.php` (321) | embeds `$data['sim']` payload; transit panel with line chips (Bus · Shuttle · Taxi · S-Bahn · U-Bahn), rendered `disabled` + `is-offline` + hint when container/flag off |
| Frontend | `app/assets/interactive-map/js/map-bus.js` (349) | poll/post only; paints all 5 lines (vehicles bus/taxi/rail, passengers), selected-line control + status + rAF interpolation, audio transitions |
| Style | `app/assets/interactive-map/css/map-extra.css` (84) | `.imap-bus-*`, `.imap-transit-lines`, `.imap-btn--chip`, `.imap-bus-panel.is-offline` |

## 4. Container contract (snapshot `extra.lines[id]`)

| Field | Meaning |
|---|---|
| `phase` | `off` · `entering` · `boarding` · `departing` (per line, independent) |
| `t` | approach/departure progress 0…1 |
| `doors` | passenger doors open (boarding only) |
| `pax` | list of passenger walk progress values 0…1 (max per line) |
| `pax_count` | `len(pax)` |
| `applied` | last event accepted for this line |
| `de` / `en` | line label (used for chips/tooltips) |
| `kind` | vehicle shape: `bus` · `taxi` · `rail` |
| `color` | display colour (hex) |
| `route` / `pax_path` | polylines in site-grid metres (draw only what the container sends) |
| `params` | `{enter_ms, leave_ms, pax_ms, spawn_ms, max_pax}` — client interpolation |

Events (`POST /event`): `{"event":"dispatch|doors|depart|reset","line":"bus|shuttle|taxi|sbahn|ubahn"}`
— `line` defaults to `bus`; unknown event → HTTP 400 `unknown_event`, unknown
line → HTTP 400 `unknown_line` (both with `allowed` list); `POST /reset` resets
all lines. `GET /state` and `GET /health` advance all lines lazily before
answering. Top-level snapshot also carries `last_event`, `last_line`, `events`.

## 5. Fail-safe behaviour (by design)

- Registry entry missing **or** flag `sim_map_transit` off → `imap_bus_sim_enabled()`
  = false → payload `sim.enabled=false`; the renderer emits disabled buttons +
  chips, the panel shows „Sim-Container aus“ / “Sim container off”; `map-bus.js`
  does not poll, does not paint an overlay and has **no local fallback
  simulation**.
- Flag on but container stopped/unreachable → endpoint answers 502
  (`{ok:false,error}`), overlay reports „Sim-Container offline“, buttons stay
  disabled; polling retries every 1.5–2 s.
- Production default: flag off + profile `sim` not started → the map shows the
  disabled public transport panel; no simulation runs.

## 6. Enabling (Dev/Test)

1. `dev_and_test/docker_containers/integrations.json` → `"sim_map_transit": true`
   (or env `CINEHAUS_INTEGRATION_SIM_MAP_TRANSIT=1` for the web container).
2. `docker compose -f dev_and_test/docker_containers/docker-compose.sim.yml --profile sim up -d sim-map-transit`
   (or via the Control GUI „Simulation & Test-Container“ — the entry shows up as
   **Sim · Map Transit** under Simulation → Transit & Mobility; `simctl.sh fleet up transit`).
3. Open `?seite=galerie&tab=lageplan` (visitor) or `?seite=gallery_vector_map`
   (employee): choose a line chip (Bus · Shuttle · Taxi · S-Bahn · U-Bahn) and
   use „Bus rufen“ / „Türen öffnen“ / „Abfahren“ — the other lines keep
   running independently and stay visible on the map.

> Containers read the registry from `/etc/cinehaus/container_registry.json`
> first (see `cinema_control_sim_matrix()`); make sure the production/dev copy
> contains the `sim-map-transit` entry (both repo snapshots already do).

## 7. Security notes

- Container host/port are resolved **only** from `cinema_control_sim_matrix()`
  (registry JSON); request input never reaches a URL, shell or process.
- Fixed event + line allowlists in PHP (`IMAP_BUS_SIM_EVENTS`,
  `IMAP_BUS_SIM_LINES`) **and** in the container; `simulator` field check on
  every snapshot (`sim-map-transit` expected) — answers from any other service
  are rejected.
- All bridge calls use 1 s connect/read timeouts; disabled state short-circuits
  before any network call.
- Endpoint is read/event-only for the simulator; no DB access, no session data.

## 8. Verification status (Rev. 112)

- `python3 -m py_compile dev_and_test/services/sim_map_transit/server.py` → OK
- JSON parse OK: both `container_registry.json`, `stack_registry.json`,
  `integrations.json` (flag `sim_map_transit` present, default `false`)
- Compose YAML parses; `services.sim-map-transit` → container `sim-map-transit`,
  `127.0.0.1:9034:9034`, build `../services/sim_map_transit`
- JS/PHP tokenizer balance green (`map-bus.js` 349, `map-bus-sim.php` 130,
  `app/api/map_bus.php` 76, `map-renderer.php` 321, `map-extra.css` 84 — all
  < 350 except none; `server.py` 254 lines)
- `UNVERIFIED:` live container run, `php -l`, browser smoke (no PHP/Docker/Node
  runtime on the dev host) — on the Docker host:
  `docker compose -f docker-compose.sim.yml --profile sim up -d sim-map-transit`,
  then `curl -s http://127.0.0.1:9034/state` and
  `curl -s 'api/map_bus.php?action=state'`;
  event test: `curl -s -X POST 'api/map_bus.php?action=event' -H 'Content-Type: application/json' -d '{"event":"dispatch","line":"sbahn"}'`.

