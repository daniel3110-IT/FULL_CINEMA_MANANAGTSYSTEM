# 05 — Implemented Code & Database Structure (Rev. 109/110/111/112)

> Complete inventory of every file created/modified for the unified interactive map
> and of the database tables it relates to — organised by layer and separation of
> concerns. Stack: PHP 8.5 · MariaDB 11.4 · vanilla CSS/JS · no framework/bundler/CDN.
> Status: implemented in Rev. 109, extended in Rev. 110 (10 floors / 86 rooms,
> architectural layer, Web Audio, settings drawer — all vanilla, no
> React/TypeScript), Rev. 111 (simulation runs EXCLUSIVELY inside the sim
> container `sim-map-transit`) and Rev. 112 (public transport simulation: bus ·
> shuttle · taxi · S-Bahn · U-Bahn on 5 independent lines — see
> `06_bus_sim_container_architecture.md`).
> Schema source: `app/sql/cinehausdb.sql` (single
> idempotent file, root import; app user DML-only — **no schema change**).

## 1. Implemented code structure (layer-separated)

### 1.1 Frontend assets — `app/assets/interactive-map/` (presentation layer)

| File | Lines | Responsibility |
|---|---|---|
| `css/map-base.css` | 323 | OpenTopoMap palette (dark + light design tokens), `.imap-*` layout, aspect-locked viewport (`250/180`, width-capped), legend, display mode, 44 px touch targets, detail-element classes, assembly-layer styles, zero-animation enforcement |
| `css/map-extra.css` | 84 | Rev. 110/111/112: 10 m raster, door arcs, airlocks, EXIT badges, transit overlay, line chips (`.imap-transit-lines`, `.imap-btn--chip`), `.imap-bus-panel.is-offline`, settings drawer, light-theme overrides |
| `js/map-icons.js` | 74 | Single 24×24 glyph set (`window.CinehausIMapIcons`), used by layers + legend |
| `js/map-layers.js` | 290 | SVG scene renderer (`CinehausIMapLayers.render`): OpenTopoMap base (green band, building footprints + inner wall contour, road lane line), 10 m raster toggle, rooms, labels, screen lines, door swing arcs, airlocks + EXIT badges, detail elements (seat rows, stall stripes, trees, meta), pictograms, 5 security layers (assembly rects, escape polylines, core/lock/gate dots), bus overlay hook |
| `js/map-core.js` | 204 | State machine (`CinehausIMap`, `CinehausIMapBoot`): viewBox pan/zoom (40–250 m), floor switching (10 floors), semantic zoom, detail/labels/grid/theme state, render loop |
| `js/map-ui.js` | 287 | Floor bar, zoom/reset, quick filters, icon/detail/labels/design toggles, inspector (dictionary-translated badge/category), legend glyphs, security toggles, display mode (fullscreen + 9 s cycle), mounts bus + settings modules |
| `js/map-audio.js` | 153 | Rev. 110: Web Audio soundscape (`CinehausIMapAudio`) — engine idle 48/96/143 Hz, door hiss (band-pass 1.4 kHz), 720 Hz clicks, mute + volume, graceful no-op |
| `js/map-bus.js` | 349 | Rev. 110/111/112: public transport overlay (`CinehausIMapBus`) — **container-driven, no local simulation**: polls `api/map_bus.php?action=state` (250 ms active / 1.2 s idle), posts `{event, line}` for the selected line (`dispatch · doors · depart`), paints all 5 lines (`bus · shuttle · taxi · sbahn · ubahn`) from container-provided geometry (`route`, `pax_path`, `kind`, `color`), vehicle shapes bus/taxi/rail, rAF interpolation + audio transitions; disabled when `sim.enabled` false |
| `js/map-settings.js` | 143 | Rev. 110: settings drawer wiring (`CinehausIMapSettings`) — labels · grid · icons · theme · detail (low/std/high) · layer checkboxes · audio mute/volume · reset zoom |

Rules for this layer: no PHP, no DB access, no business logic — it only consumes the
`#imap-data` JSON payload rendered by the server. Zero external libraries.

### 1.2 Server registry & renderer — `app/includes/interactive-map/`

| File | Lines | Responsibility |
|---|---|---|
| `map-data.php` | 318 | `imap_public_floors()` (now incl. `f4`/`f5`), `imap_employee_floors()` (10 floors), `imap_legend()`, room catalogues (`imap_rooms_site()`, `imap_rooms_gf()`, `imap_rooms_upper()`, `imap_rooms_basement()` + merged `imap_rooms_extra()`), `imap_security_layers()` (5 gates · 11 locks · 36 cores · 8 escape polylines · 4 assembly points), `imap_map_data(bool $isEmployee)` — includes the **server-side visitor redaction** |
| `map-data-extra.php` | 52 | Rev. 110: `imap_rooms_extra()` — 20 additional rooms: UG -1 +2, UG -2 +3, UG -3 +4, 4. OG +6, 5. OG +5 (66 → 86 rooms, 10 floors) |
| `map-renderer.php` | 321 | `imap_t()`, `imap_e()`, `imap_map_labels()`, `imap_render(['mode' => 'visitor' \| 'employee' \| 'display'])` — toolbar (Detail / Labels / Design, Ton, ⚙ Einstellungen, transit panel, 5 security toggles), viewport, inspector, legend, settings drawer markup (display · layers · audio · view), `#imap-data` JSON payload (incl. localized `labels` + `sim` block with `lines`), 7-script chain; transit panel with line chips (Bus · Shuttle · Taxi · S-Bahn · U-Bahn) rendered disabled + `is-offline` + hint when container/flag is off |
| `map-bus-sim.php` | 130 | Rev. 111/112: public transport bridge (`imap_bus_sim_*`) — container row resolved ONLY from `cinema_control_sim_matrix()` (`sim-map-transit`), flag gate `sim_map_transit`, `/state` + `/event` proxy via `hw_bridge_get()`/`hw_bridge_post()`, fixed allowlists `dispatch\|doors\|depart\|reset` + lines `bus\|shuttle\|taxi\|sbahn\|ubahn`, payload block `sim` |
| `app/api/map_bus.php` | 76 | Rev. 111/112: JSON endpoint for the browser overlay — `GET ?action=state`, `POST ?action=event` (body `{event, line}`); 503 flag/registry off, 502 container unreachable, 400 unknown action/event/line, 405 GET-on-event; container URL never from request input |

### 1.3 Integration edits (thin views/controllers)

| File | Rev. 109 change |
|---|---|
| `app/views/galerie.php` | Lageplan tab rebuilt: old `cg-map` + inline SVG + `galerie_map.js` removed → `imap_render(['mode' => 'visitor'])`; 331 → 259 lines |
| `app/views/gallery_vector_map.php` | `vector_map_render()` → `imap_render(['mode' => 'employee'])`; sub-nav + title icon → `cin` |
| `app/views/admin_site_map.php` | Replaced static site-plan/floor-plan `<img>` lists with the ONE unified employee map (`imap_render(['mode' => 'employee'])`) + links to `admin_facility`, `admin_parking`, `facility_map` |
| `app/views/admin_facility.php` | `vector_map_render()` → `vector_map_render(['mode' => 'employee'])` |
| `app/controllers/admin_floor_plans.php` | Now redirects: `umleitung(seite('admin_site_map'))` (RBAC `maps.view` kept) |
| `app/includes/vector_map_component.php` | `vector_map_render()` delegates to `imap_render()`; `vector_map_payload()` kept for backward compatibility (57 lines) |
| `app/includes/management_nav.php` | `facility_map`, `gallery_vector_map`, `admin_site_map` icon → `cin`; `admin_floor_plans` nav entry removed; `admin_site_map` label → "Geländeplan & Grundrisse" |
| `app/includes/mgmt_nav_categories.php` | `facility_map` added to Start & Übersicht group |
| `app/controllers/GalerieController.php` | lageplan tab icon → `cin` |
| `app/views/gallery_vectorcraft.php`, `gallery_photocraft.php` | sub-nav map link icon → `cin` |
| `app/tools/icon_generator.php` | `'cin'` icon entry added |
| `app/assets/img/icons/sprite.svg` | `<symbol id="icon-cin">` added |
| `app/assets/img/icons/cin.svg` | new single-icon file |
| `app/assets/img/icons/icons.json` | `"cin"` metadata entry |
| `app/includes/i18n_dictionary.php` | Rev. 109: new dictionary groups `imap_category` · `imap_access` · `imap_detail` · `imap_theme` via `t_dict()` — the map payload carries localized `labels` so DE ⇄ EN switching translates inspector badge/category and the Detail/Design toggles too |
| `dev_and_test/tes_seed/seed_interactive_map.php` | new idempotent CLI seeder: 86 map rooms (Rev. 110: + `imap_rooms_extra()`, `f4` 4 / `f5` 5 floor levels) → `facility_rooms` (room numbers `IM-<FLOOR>-<nn>`, `coordinates_json`), 1,235 planned parking bars → `parking_spaces` (`map_coordinates_json`); wired into `dev_and_test/tes_seed/seed_all.php` |

Unchanged consumers (delegate through the same renderer): `app/views/facility_map.php`,
`app/controllers/gallery_vector_map.php` (`requireRolle('mitarbeiter')`),
`app/controllers/admin_site_map.php` (`requireRecht('maps.view')`),
`app/pages/*.php` thin delegators.

### 1.4 Routes (`app/index.php`, enum `Seite`)

| Route | Controller guard | View | Map mode |
|---|---|---|---|
| `galerie` (tab `lageplan`) | public | `views/galerie.php` | `visitor` |
| `gallery_vector_map` | `requireRolle('mitarbeiter')` | `views/gallery_vector_map.php` | `employee` |
| `facility_map` | `requireRolle('mitarbeiter')` | `views/facility_map.php` | `employee` |
| `admin_site_map` | `requireRecht('maps.view')` | `views/admin_site_map.php` | `employee` |
| `admin_floor_plans` | `requireRecht('maps.view')` | redirect → `admin_site_map` | — |
| `admin_facility` | `requireRecht('facility.manage')` | `views/admin_facility.php` | `employee` |

## 2. Data flow (one direction, no business logic in the frontend)

```text
?seite=… (route guard: route_guard / requireRolle / requireRecht)
  → controller (RBAC, loads only what the view needs)
    → view (app/views/…php)
      → imap_render(['mode' => 'visitor' | 'employee' | 'display'])
          → imap_map_data($isEmployee)   ← registry + server-side redaction
          → HTML shell (toolbar · viewport · inspector · legend)
          → <script id="imap-data" type="application/json">…</script>
          → script chain (defer, order guaranteed):
             map-icons.js → map-layers.js → map-core.js →
             map-audio.js → map-bus.js → map-settings.js → map-ui.js
                → window.CinehausIMapBoot() reads #imap-data
                → renders SVG scene, wires pan/zoom/floors/inspector/display

Rev. 111/112 — public transport simulation (bus · shuttle · taxi · S-Bahn ·
U-Bahn; container-driven, no client state machine, geometry from container):
  map-bus.js overlay ──GET/POST {event, line}──▶ app/api/map_bus.php ──▶ map-bus-sim.php
      ──▶ hw_bridge_get / hw_bridge_post ──▶ http://sim-map-transit:9034
          (sim-* fleet container, profile sim; flag sim_map_transit)
      → details: 06_bus_sim_container_architecture.md
```

## 3. Separation-of-concerns matrix (AGENTS.md §2b)

| Concern | Owned by | Must NOT |
|---|---|---|
| Room registry + visitor redaction | `includes/interactive-map/map-data.php` | JS/assets must not decide visibility; redaction never shipped then hidden client-side |
| Presentation shell + payload | `includes/interactive-map/map-renderer.php` | no DB queries, no business rules |
| Client state / rendering | `assets/interactive-map/js/*`, `css/map-base.css` | no PHP, no DB, no secrets; consumes JSON payload only; public transport simulation state + geometry come exclusively from `api/map_bus.php` (sim container `sim-map-transit`, doc 06) |
| RBAC / access | controllers (`requireRolle`, `requireRecht`) | nav hiding is not security |
| DB persistence | `app/includes/facility_lib.php` via `pdo()->prepare()` | frontend never touches persistence |
| Icons | `assets/img/icons/` + `tools/icon_generator.php` | no inline duplicate glyph sets in map scripts |


## 4. Database structure — facility & map related tables

Schema file: `app/sql/cinehausdb.sql` (single idempotent file, root import; app user
`cinehaus_app` is DML-only). Access layer: `app/includes/facility_lib.php`
(`pdo()->prepare()`, errors never throw → `[]`/zeros).

### 4.1 `facility_rooms` (seed: 25 rooms)

| Column | Type | Notes |
|---|---|---|
| `room_id` | bigint UNSIGNED AI | PK |
| `room_number` | varchar(20) | UNIQUE (`uq_room_number`) — e.g. `FOY-001`, `AUD-01` |
| `name` / `name_en` | varchar(120) | bilingual room name |
| `room_type` | enum(29) | auditorium, lobby, concession, restroom_male/female/accessible, projection, server_room, storage, office_mgmt/admin, staff_break, meeting, electrical, hvac, janitor, emergency_exit, corridor, entrance, ticket_counter, bar, restaurant, vip_lounge, arcade, merchandise, parking_indoor/outdoor, landscape, drop_off |
| `floor_level` | int | 0 = ground, -1 = basement, 1+ = upper |
| `building_section` | varchar(30) | north · south · east · west · central · parking · garden |
| `area_sqm` | decimal(8,2) | area in m² |
| `capacity` | int | persons |
| `has_hall` / `hall_id` | tinyint(1) / int | link to `halls` |
| `coordinates_json` | text | `{"x","y","width","height"}` (optional legacy coords) |
| `equipment_notes` | text | free text |
| `access_level` | enum | `public` · `staff` · `mgmt` · `technical` |
| `is_active` | tinyint(1) | soft toggle |
| `created_at` | datetime | default CURRENT_TIMESTAMP |

Indexes: `PRIMARY (room_id)` · `uq_room_number` · `idx_room_type_floor (room_type, floor_level)`.

### 4.2 `parking_spaces` (seed: 24 spaces, zones A/B/EV/VIP/DIS/MC)

| Column | Type | Notes |
|---|---|---|
| `space_id` | bigint UNSIGNED AI | PK |
| `zone` | varchar(20) | zone code |
| `space_number` | varchar(10) | UNIQUE with zone (`uq_parking_zone_number`) |
| `level` | int | 0 = outdoor, 1+ = indoor |
| `space_type` | enum | standard · disabled · ev_charging · vip · motorcycle · compact |
| `is_occupied` | tinyint(1) | live occupancy flag |
| `reservation_member_id` | bigint UNSIGNED NULL | optional member reservation |
| `reserved_until` | datetime NULL | reservation expiry |
| `hourly_rate` | decimal(6,2) | rate € / h |
| `is_active` | tinyint(1) | soft toggle |
| `map_coordinates_json` | text | `{"x","y"}` (simple point — no w/h) |

### 4.3 `maintenance_tasks` & `facility_equipment`

- **`maintenance_tasks`** — `task_id` PK, `room_id` → `facility_rooms`, `category`
  enum(12: cleaning · hvac · electrical · plumbing · projector · it_network ·
  fire_safety · elevator · escalator · parking_equipment · landscape · general),
  `title`, `description`, `priority` (low/medium/high/urgent), `frequency`
  (once/daily/weekly/monthly/quarterly/yearly/on_demand), `assigned_to`, `status`
  (open/in_progress/completed/cancelled/overdue), `scheduled_date`, `completed_date`,
  `notes`, `attachment_path`, timestamps. Indexes: `idx_mtask_status_priority`,
  `idx_mtask_room`.
- **`facility_equipment`** — `equip_id` PK, `room_id` → `facility_rooms`, `name`,
  `category` enum(15: projector · sound_system · seating · hvac_unit ·
  electrical_panel · fire_extinguisher · cctv_camera · elevator · escalator ·
  vending_machine · pos_terminal · ticket_printer · network_switch · server ·
  backup_generator), `manufacturer`, `model`, `serial_number`, `install_date`,
  `warranty_until`, `last_inspection`, `next_inspection`, `status`
  (operational/maintenance_needed/out_of_order/decommissioned), `notes`.
  Indexes: `idx_equip_status_category`, `idx_equip_room`.

### 4.4 Tables NOT used by the map

| Table(s) | Why not |
|---|---|
| `halls`, `seats`, `seat_classes`, `screenings` | seat booking & seat plans (`seating_chart`, galerie halls tab), not map geometry |
| `ops_zones` | Rev. 84 floor-board operations (`admin_floors`), not map geometry |
| `kiosk_terminals` | only in the external attachment spec — **not in the schema**, no migration in Rev. 109 |

## 5. DB vs. map registry — separation of truth

| Aspect | Interactive map registry (`map-data.php`) | DB (`facility_rooms`, `parking_spaces`) |
|---|---|---|
| Geometry | 250 × 180 m grid, 86 rooms on 10 floors (x,y,w,h in metres) | `coordinates_json` `{x,y,width,height}` (optional legacy), `map_coordinates_json` `{x,y}` only |
| Purpose | SVG map rendering + visitor redaction + 5 security layers | facility admin CRUD/stats (rooms, maintenance, equipment, parking occupancy) |
| Access model | `acc`: public · vip · staff · technical · mgmt | `access_level`: public · staff · mgmt · technical |
| Consumer | `imap_render()` → visitor/employee/display maps | `admin_facility`, `admin_maintenance`, `admin_equipment`, `admin_parking` |
| Source of truth | static PHP registry (Rev. 109) | DB tables (seeded by `dev_and_test/tes_seed/seed_facility.php`) |
| Changed in Rev. 109? | new files only | **no schema change, no new SQL file**; DB data seeded via `dev_and_test/tes_seed/seed_interactive_map.php` (IM- rooms + parking zones) |

## 6. Seeds, accessors, consumers

| Artefact | Path |
|---|---|
| Seed (facility demo) | `dev_and_test/tes_seed/seed_facility.php` → 25 `facility_rooms`, 4 `maintenance_tasks`, 4 `facility_equipment`, 24 `parking_spaces` |
| Seed (interactive map, Rev. 109/110) | `dev_and_test/tes_seed/seed_interactive_map.php` → 86 map rooms into `facility_rooms` (`room_number` = `IM-<FLOOR>-<nn>`, `name`/`name_en` from the registry, `room_type` enum-mapped, `floor_level` = b3…-3 / b2 -2 / b1 -1 / gf+site 0 / f1 1 / f2 2 / f3 3 / f4 4 / f5 5, `building_section`, `area_sqm`, `capacity`, `has_hall`, `coordinates_json` `{x,y,width,height}`, `access_level`) + 1,235 `parking_spaces` (L1–L5 680 · V-UG1/2 240 · DIS 35 · EV 25 · VIP 20 · MC 25 · P-B1..P-B3 210, each with grid-position `map_coordinates_json` `{x,y}`); idempotent `ON DUPLICATE KEY UPDATE`; wired into `seed_all.php` |
| Run | `php dev_and_test/tes_seed/seed_interactive_map.php` (or the normal `seed_all.php` chain) |
| Accessors | `app/includes/facility_lib.php`: `facility_list_rooms()`, `facility_count_stats()`, `facility_list_maintenance()`, `facility_list_equipment()`, `facility_list_parking()`, `facility_parking_occupancy()` |
| Consumers | `admin_facility` (KPIs + room table + employee map), `admin_maintenance`, `admin_equipment`, `admin_parking`, `admin_site_map`, `facility_map` |
| Admin docs | `docs/reference/site_and_facility/rooms-and-floorplans/05_facility_rooms.md` (column/seed catalogue) |

## 7. Verification (Rev. 109)

- [x] All new code files < 350 lines (CSS 323 · JS 74/239/201/279 · PHP 313/196); i18n dictionary 101 lines.
- [x] No DB access in `app/assets/interactive-map/*` (frontend consumes JSON only).
- [x] No schema change / no new SQL file (single-file `app/sql/cinehausdb.sql` rule).
- [x] RBAC unchanged: `mitarbeiter` (employee map), `maps.view` (site/floor plans), `facility.manage` / `parking.manage` (facility/parking admin).
- [x] `php -l` UNVERIFIED on the dev host (no PHP binary); Python brace/paren gate green.


