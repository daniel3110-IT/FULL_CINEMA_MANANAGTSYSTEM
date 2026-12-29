# 01 — Interactive Map Architecture, UI Fixes & Asset Structure (Rev. 109)

> CINEHAUS Frankfurt · Kinogasse 1, 60311 Frankfurt am Main · 4.5 ha (45,000 m²) ·
> 250 m × 180 m grid (`viewBox="0 0 250 180"`, 1 SVG unit = 1 metre).
> Status: implemented in Rev. 109.

## 1. Problems fixed by Rev. 109

| # | Problem (before) | Fix (after) |
|---|---|---|
| 1 | Visitor `galerie` → Lageplan embedded an inline SVG with its own `galerie_map.js`; toolbar crowded, zone inspector cramped, map not matched to the 250 m grid | One unified interactive map component (`imap_render(['mode' => 'visitor'])`) with viewBox-based pan/zoom, semantic zoom, room inspector, quick filters, legend |
| 2 | Employee map split across three routes (`gallery_vector_map`, `admin_site_map`, `admin_floor_plans`) plus `facility_map` redirect | One employee view: `admin_site_map` ("Geländeplan & Grundrisse") = full facility map UG -3 … 3. OG + outdoor grounds; `admin_floor_plans` redirects there; all views call the same renderer |
| 3 | `gallery_vector_map` (Management Center → Start & Übersicht → Galerie: Lageplan) rendered a blocky two-SVG schematic; framing/aspect-ratio bugs | Unified map now renders in `gallery_vector_map` (employee mode), fixed container aspect ratio (`250 / 180`), `max-height: 76vh`, no clipping/overflow |
| 4 | No dedicated asset folder; map code scattered in `assets/js/vector_map.js`, `assets/js/galerie_map.js`, `assets/img/vector/` | Dedicated folder `app/assets/interactive-map/` with modular CSS/JS, each file < 350 lines |
| 5 | Inconsistent map navigation icons (`map-pin`, `menu`, `info`) and duplicate cinema icons (`film`, `clapper`, unused) | Single unified cinema icon `cin` across every map route and navigation entry |
| 6 | No display mode for public screens | Display mode in the same component (`mode => 'display'`, toolbar button, `?display=1`): fullscreen, chrome hidden, floors auto-cycle every 9 s |

## 2. Target asset & include structure

```text
app/
├── assets/
│   └── interactive-map/
│       ├── css/
│       │   └── map-base.css       (~270 lines: OpenTopoMap palette, layout, legend,
│       │                           display mode, touch targets, zero animation)
│       └── js/
│           ├── map-icons.js       (~75 lines: single glyph set for every map icon)
│           ├── map-layers.js      (~175 lines: SVG scene renderer — plot, road, rooms,
│           │                       labels, screen lines, pictograms, security layers)
│           ├── map-core.js        (~180 lines: state, viewBox pan/zoom, floor switch,
│           │                       semantic zoom, render loop)
│           └── map-ui.js          (~225 lines: floor bar, zoom/reset, filters, inspector,
│                                   legend glyphs, security toggles, display mode)
└── includes/
    └── interactive-map/
        ├── map-data.php           (~270 lines: floors, room catalogue, legend, security
        │                           layers, strict visitor redaction)
        └── map-renderer.php       (~160 lines: imap_render() — toolbar, canvas, inspector,
                                    legend, JSON payload, script chain)
```

Script chain per render: `map-icons.js` → `map-layers.js` → `map-core.js` →
`map-audio.js` → `map-bus.js` → `map-settings.js` → `map-ui.js`
(all `defer`, classic scripts — execution order is guaranteed). `map-ui.js` ends with
`window.CinehausIMapBoot()` which boots the map from the embedded `#imap-data` JSON.
No framework, no build step, no CDN. Every CSS/JS file is under the 350-line cap.

Original chat attachments (verbatim, incl. the original PHP/SQL snippets):
`originals/` — index in `originals/README.md`.

Rev. 110 — **everything vanilla (PHP 8 + classic JS + CSS only, no React/TypeScript)**:
the former React prototype feature set is implemented natively in
`app/assets/interactive-map/` (`map-audio.js` Web Audio soundscape, `map-bus.js`
bus & shuttle overlay, `map-settings.js` + `map-extra.css` settings drawer,
`map-layers.js` raster/doors/airlocks/EXIT badges) and `app/includes/interactive-map/`
(`map-data-extra.php`: +20 rooms → 86 rooms on 10 floors incl. 4. OG + 5. OG).
`prototype/README.md` documents the retired prototype mapping.

Rev. 111 — **bus/shuttle simulation ONLY via the sim container fleet**: the state
machine runs in `sim-map-transit` (`dev_and_test/services/sim_map_transit`,
docker-compose.sim.yml profile `sim`, port 9034, registered in both container
registries, flag `sim_map_transit`); the map polls/posts only through
`app/api/map_bus.php` → `map-bus-sim.php` → `hw_bridge_get/post`; flag off or
container unreachable → panel disabled, no local fallback simulation. Full
architecture: `06_bus_sim_container_architecture.md`.

Rev. 112 — the simulation is the **public transport simulation**: 5 independent
container-side lines (bus · shuttle · taxi · S-Bahn · U-Bahn) with per-line
route/pax geometry delivered in the snapshot; toolbar line chips select the
controlled line (`{event, line}` events), all lines stay visible on the map.

## 3. Three presentation modes (one renderer)

| Mode | Entry | Behaviour |
|---|---|---|
| `visitor` | `?seite=galerie&tab=lageplan` | Public floors only (`site`, `gf`, `f1`, `f2`, `f3`, `f4`, `f5`). Basement levels stripped server-side. Staff/technical/mgmt rooms on public floors rendered as black `EMPLOYEE ONLY` blocks without any metadata (no name, icon, capacity, category, click handler, `title`, `data-*`) |
| `employee` | `?seite=gallery_vector_map`, `?seite=facility_map`, `?seite=admin_site_map`, `?seite=admin_facility` | Full facility: `b3`, `b2`, `b1`, `site`, `gf`, `f1`, `f2`, `f3`, `f4`, `f5`; all 86 rooms with names/area/capacity/icon; five toggleable security layers (`assembly`, `escape`, `core`, `lock`, `gate`) |
| `display` | toolbar button "Display-Ansicht" or `&display=1` (visitor map) or `imap_render(['mode' => 'display'])` | Fullscreen sign mode: toolbar/legend/inspector/hint hidden, canvas fills the viewport at any aspect ratio, floors auto-cycle every 9 s, exit via button or `Escape` |

## 4. Route & navigation wiring

| Route | View | Map call |
|---|---|---|
| `galerie` → tab `lageplan` | `app/views/galerie.php` | `imap_render(['mode' => 'visitor'])` |
| `gallery_vector_map` | `app/views/gallery_vector_map.php` | `imap_render(['mode' => 'employee'])` |
| `facility_map` | `app/views/facility_map.php` | `vector_map_render(['mode' => 'employee'])` → delegates to `imap_render` |
| `admin_site_map` (merged Geländeplan + Grundrisse) | `app/views/admin_site_map.php` | `imap_render(['mode' => 'employee'])` |
| `admin_floor_plans` | `app/controllers/admin_floor_plans.php` | `umleitung(seite('admin_site_map'))` (RBAC `maps.view` kept) |
| `admin_facility` | `app/views/admin_facility.php` | `vector_map_render(['mode' => 'employee'])` |

Navigation changes:

- `management_nav.php`: `facility_map`, `gallery_vector_map` and `admin_site_map`
  all use the `cin` icon; the separate `admin_floor_plans` nav entry was removed
  and `admin_site_map` is relabelled "Geländeplan & Grundrisse".
- `mgmt_nav_categories.php`: Start & Übersicht now lists `facility_map`
  (Lageplan & Grundrisse) beside `management`, `admin_launcher`,
  `gallery_vector_map`, `admin_panel`; Haustechnik & Gelände keeps the single
  "Geländeplan & Grundrisse" item (`admin_site_map`).
- `gallery_vector_map` remains the employee map reachable from Start & Übersicht
  (Galerie: Lageplan (Vector Map)).

## 5. Single cinema icon standard (`cin`)

| Item | Value |
|---|---|
| Icon id | `icon-cin` in `app/assets/img/icons/sprite.svg` |
| Geometry (24×24, stroke 1.6, currentColor) | `M4 5h16v11H4z M10 8.5l4.5 2.5-4.5 2.5z M8 20h8 M12 16v3` |
| Source of truth | `app/tools/icon_generator.php` (`'cin' => …`), single file `app/assets/img/icons/cin.svg`, metadata in `icons.json` |
| Used by | `management_nav.php` (`facility_map`, `gallery_vector_map`, `admin_site_map`), `GalerieController.php` (lageplan tab), `views/gallery_vector_map.php`, `views/gallery_vectorcraft.php`, `views/gallery_photocraft.php`, `views/admin_site_map.php` |

`map-icons.js` holds the separate in-map pictogram set (film, popcorn, bar, wc, …) —
all map glyphs come from this one module; no other map script defines glyphs.

## 6. Data model & redaction rules

`imap_map_data(bool $isEmployee)` returns:

```php
[
  'view'     => 'visitor' | 'employee',
  'floors'   => [ key => ['de' => …, 'en' => …] ],
  'rooms'    => [ ['f','de','en','x','y','w','h','a','c','acc','i','cat'], … ],
  'legend'   => [ iconKey => [de, en] ],
  'security' => null | ['gate' => […], 'lock' => […], 'core' => […], 'escape' => […]],
]
```

- `f` floor · `de`/`en` bilingual names · `x,y,w,h` metres · `a` area m² · `c` capacity
  · `acc` access (`public|vip|staff|technical|mgmt`) · `i` icon key · `cat` filter
  category (`hall|gastro|wc|service|outdoor|mobility|tech`).
- Visitor redaction is server-side: basements never enter the payload; restricted
  rooms are replaced by `['f','x','y','w','h','acc'=>'redacted']` only.
- Employee payload additionally contains the five security layers
  (`assembly`, `escape`, `core`, `lock`, `gate`) — see doc 03.

## 7. Interactive behaviour (all modes)

- **Pan**: pointer drag updates the viewBox (clamped to 0…250 / 0…180).
- **Zoom**: buttons (+/−), mouse wheel anchored at the cursor, keyboard `+ − 0` and
  arrow keys; viewport width 40 m … 250 m.
- **Floor bar**: built from `floors` (visitor: `site`, `gf`, `f1`, `f2`, `f3`;
  employee adds `b3`, `b2`, `b1`). Outdoor grounds stay visible as dimmed context
  (opacity 0.32) on indoor floors.
- **Quick filters**: All · Auditoria · Gastronomy · WC · Service · Outdoor · Mobility
  (non-matching rooms dim to 14 %).
- **Room inspector**: click a room → name, access/floor badge, floor, area, capacity,
  category. Redacted blocks are not clickable.
- **Security symbols** (employee): click a gate/lock/core dot or an escape polyline
  → inspector shows layer + label.

## 8. Verification & file budget

> Full implemented code & database inventory (layer separation, routes, DB tables):
> see `05_code_and_database_structure.md` in this folder.

| Check | Result |
|---|---|
| `map-base.css` / `map-extra.css` line count | 323 / 84 (< 350) |
| `map-icons.js` / `map-layers.js` / `map-core.js` / `map-ui.js` | 74 / 290 / 204 / 287 (< 350) |
| `map-audio.js` / `map-bus.js` / `map-settings.js` (Rev. 110/111/112) | 153 / 349 / 143 (< 350) |
| `map-data.php` / `map-data-extra.php` / `map-renderer.php` | 318 / 52 / 321 (< 350) |
| `map-bus-sim.php` / `app/api/map_bus.php` / `sim_map_transit/server.py` (Rev. 111/112) | 130 / 76 / 254 (< 350) |
| PHP syntax gate | `php -l` — not runnable on the dev host (no PHP binary); brace/paren balance gate via Python passed |
| Visitor payload check | basement floors absent; restricted rooms = `acc: redacted` w/o names; public floors `site, gf, f1, f2, f3, f4, f5`; `sim.enabled` from container registry + flag |
| Employee payload check | 10 floors (UG -3 … 5. OG), 86 rooms, 5 security layers + transit/audio/settings modules present; public transport simulation (bus · shuttle · taxi · S-Bahn · U-Bahn) only via sim container `sim-map-transit` (doc 06) |

