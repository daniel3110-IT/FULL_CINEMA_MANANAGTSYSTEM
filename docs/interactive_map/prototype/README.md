# Interactive Map — Vanilla Implementation Notes (React prototype retired)

> **Status:** the former standalone React/TypeScript prototype
> (`CineHouseInteractiveMap.tsx`) was **removed** in Rev. 110 on request —
> the project stays **100 % vanilla JavaScript / CSS / HTML + PHP 8**
> (AGENT.md §6/§10: no framework, no bundler, no TypeScript).

This folder is kept only as a pointer: the complete prototype feature set is
now implemented natively inside the production app.

## Feature → vanilla module mapping (Rev. 110)

| Prototype feature | Vanilla implementation |
|---|---|
| 10 floors: `UG -3 … 3. OG` + new **4. OG** (admin, board, innovation lab, roof garden, ventilation, Garage L4) and **5. OG** (sky lounge, rooftop event deck, PV/roof plant, executive office, Garage L5); enriched basements (`b1` 8 · `b2` 9 · `b3` 6 rooms) → **86 rooms** | `app/includes/interactive-map/map-data-extra.php` (`imap_rooms_extra()`, 20 rooms) merged in `map-data.php`; floors `f4`/`f5` in `imap_public_floors()`; seeder `dev_and_test/tes_seed/seed_interactive_map.php` seeds 86 rooms (`f4` 4 / `f5` 5) |
| Architectural/OSM layers: double wall outline, door swing arcs, airlocks, EXIT badges, fire routes, assembly points | `app/assets/interactive-map/js/map-layers.js` (walls inner contour, `imap-door`, `imap-airlock`, `imap-exit-badge`, existing escape polylines/assembly rects) + `css/map-extra.css` |
| Detail layer: seat rows, parking stall stripes, 10 m raster, labels | `map-layers.js` (seat rows/stalls/trees already existed) + `map-core.js` new `grid` state / `setGrid()` + settings drawer |
| Public transport simulation — **Bus · Shuttle · Taxi · S-Bahn · U-Bahn** (5 independent lines, `off → entering → boarding → departing → off`, passengers; toolbar line chips) | **Rev. 111/112 — container-driven only:** per-line state machines + route/pax geometry in the sim container `sim-map-transit` (`dev_and_test/services/sim_map_transit/server.py`, profile `sim`, port 9034, registry entries, flag `sim_map_transit`); browser overlay `app/assets/interactive-map/js/map-bus.js` polls/posts `{event, line}` via `app/api/map_bus.php` → `map-bus-sim.php` → `hw_bridge_get/post` (no local simulation; disabled when container/flag off). Architecture: `docs/interactive_map/06_bus_sim_container_architecture.md` |
| Web Audio soundscape (engine idle 48/96/143 Hz, door hiss 1.4 kHz band-pass, 720 Hz clicks, mute/volume) | `app/assets/interactive-map/js/map-audio.js` (`window.CinehausIMapAudio`) |
| ⚙ Settings menu (display · layers · audio · view) | server-rendered drawer in `app/includes/interactive-map/map-renderer.php` + wiring in `js/map-settings.js` (`window.CinehausIMapSettings`) + `css/map-extra.css` |
| Modern sticky header/toolbar | `map-renderer.php` toolbar (Ton · ⚙ Einstellungen · bus panel) + `css/map-base.css` |

## Files

- `app/assets/interactive-map/css/map-base.css` (323 lines), `map-extra.css` (84)
- `app/assets/interactive-map/js/map-icons.js` (74), `map-layers.js` (290),
  `map-core.js` (204), `map-audio.js` (153), `map-bus.js` (349),
  `map-settings.js` (143), `map-ui.js` (287) — every file < 350 lines
- `app/includes/interactive-map/map-data.php` (318), `map-data-extra.php` (52),
  `map-renderer.php` (321), `map-bus-sim.php` (130), `app/api/map_bus.php` (76)
- Sim container: `dev_and_test/services/sim_map_transit/server.py` (254) +
  `Dockerfile`; `docker-compose.sim.yml` service `sim-map-transit` (port 9034);
  registry entry in `stack_registry.json` + both `container_registry.json`;
  flag `sim_map_transit` in `integrations.json` (default `false`)

Script chain: `map-icons.js → map-layers.js → map-core.js → map-audio.js →
map-bus.js → map-settings.js → map-ui.js` (all `defer`, classic scripts).

## Verification status

- JS tokenizer balance (strings/comments stripped): all 7 JS files balanced.
- Room catalogue: 86 rooms (`site` 8 · `gf` 22 · `f1` 9 · `f2` 7 · `f3` 6 ·
  `f4` 6 · `f5` 5 · `b1` 8 · `b2` 9 · `b3` 6); no overlaps on `f4`/`f5`.
- Rev. 111 sim container: `py_compile` OK, JSON registries + flag parse OK,
  compose YAML parses (`sim-map-transit`, `127.0.0.1:9034:9034`), PHP/JS
  tokenizer balance green.
- `UNVERIFIED:` `php -l`, live container run and browser smoke test — no
  PHP/Docker/Node runtime on the dev host; run `php -l` for the includes +
  seeder, start `sim-map-transit` (profile `sim`, flag `sim_map_transit=true`)
  and open `?seite=galerie&tab=lageplan` (visitor) / `?seite=gallery_vector_map`
  (employee) on the target host — details in
  `docs/interactive_map/06_bus_sim_container_architecture.md` §5/§7.
