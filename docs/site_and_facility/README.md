# Site & Facility — CINEHAUS Complex (Master Plan, Rooms, LDAP, Plans)

> Dedicated documentation folder for the CINEHAUS site, buildings, rooms, maps
> and directory. **Date:** 2026-12-28.

## Folder structure

| Path | Content |
|---|---|
| `master-plan/` | Master plan (site traffic, building floors, admin/logistics, safety/accessibility, interactive-map guide) |
| `rooms-and-floorplans/` | Site plan, parking, floor plans, room catalogue, `facility_rooms` table |
| `ldap/` | OpenLDAP directory: overview, departments, roles, groups |
| `plans/` | SVG copies of all plans (site plan, floor plans, interactive EG/OG, master blueprint, VectorCraft diagrams) |

## master-plan/

| File | Content |
|---|---|
| `01_master_plan_spatial_zoning_and_safety.md` | Consolidated master plan: site zoning (~75,000 m², full-width northern park + open-air arena), main cinema building (UG-2…2. OG), admin/warehouse/staff garage, MVStättV/DIN 18040, static UI rules |
| `02_visitor_map_vanilla_php.md` | Spec + data model for the standalone Visitor View 2D map (`visitor_map.php`, vanilla PHP/HTML/CSS/JS, zero animations) |
| `03_employee_map_vanilla_php.md` | Spec + data model for the standalone Employee Full-View 2D map (`employee_map.php`) |

> Rev. 109: the original attachments are archived verbatim under
> `docs/interactive_map/originals/` (incl. `07_visitor_and_employee_map_php.md` with the
> complete visitor/employee map PHP). The current implementation supersedes the 02/03
> prototypes — see `docs/interactive_map/01_architecture_and_ui_plan.md`.

## rooms-and-floorplans/

| File | Content |
|---|---|
| `01_site_plan.md` | Site plan (Geländeplan) |
| `02_parking.md` | Parking zones, dimensions, occupancy model |
| `03_floorplans.md` | Floor plans EG / OG / basement |
| `04_room_catalogue.md` | Room catalogue (vector-map registry) |
| `05_facility_rooms.md` | `facility_rooms` DB table seed |

## ldap/

| File | Content |
|---|---|
| `06_ldap_overview.md` | OpenLDAP directory overview (OUs, counts, mapping) |
| `07_ldap_departments.md` | 6 departments (Bereiche) + roles |
| `08_ldap_roles.md` | 18 operational roles (Berufe) — incl. `grounds_landscaping`, `warehouse_logistics` |
| `09_ldap_groups.md` | Groups, role groups, service accounts, test users |

## plans/ (SVG copies)

`site-plan-overview.svg`, `floorplan-{basement,ground,floor1,floor2}.svg`,
`cinema_floorplan_{eg,og}.svg`, `cinema_master_blueprint.svg`,
`vectorcraft_{firesafety,section,signalflow,visitorflow}.svg`.

## Implementation in the app (Rev. 109 — unified interactive map)

| Concern | Where |
|---|---|
| Unified interactive map assets | `app/assets/interactive-map/` — `css/map-base.css` + `css/map-extra.css`; `js/map-icons.js`, `js/map-layers.js`, `js/map-core.js`, `js/map-audio.js`, `js/map-bus.js`, `js/map-settings.js`, `js/map-ui.js` (all files < 350 lines, pure vanilla) |
| Unified map data & renderer | `app/includes/interactive-map/map-data.php` + `map-data-extra.php` (86 rooms, 10 floors), `app/includes/interactive-map/map-renderer.php` (`imap_render(['mode' => …])`) |
| Modes | `visitor` (galerie → Lageplan), `employee` (gallery_vector_map · facility_map · admin_site_map · admin_facility), `display` (public screens: fullscreen + 9 s floor cycle, `?display=1`) |
| Legacy bridge | `app/includes/vector_map_component.php` — `vector_map_render()` now delegates to `imap_render()` |
| Visitor / employee visibility | Server-side: basements stripped, restricted rooms → black `EMPLOYEE ONLY` blocks; employee adds 5 toggleable security layers (`assembly`, `gate`, `lock`, `core`, `escape`) |
| Room registries | `interactive-map/map-data.php` + `map-data-extra.php` (86 rooms on 10 floors incl. 4./5. OG, 250 × 180 m grid) + legacy `app/includes/gallery_rooms.php` (`vector_map_rooms()`, `vector_map_extra_rooms()`) |
| Navigation | `mgmt_nav_categories.php` — Start & Übersicht incl. `facility_map`; Haustechnik & Gelände → merged "Geländeplan & Grundrisse" (`admin_site_map`); `admin_floor_plans` redirects to `admin_site_map` |
| Facility admin | `admin_facility`, `admin_maintenance`, `admin_equipment`, `admin_parking`, `admin_site_map` |
| Icon standard | single unified cinema icon `cin` (`assets/img/icons/sprite.svg#icon-cin`) for every map route and navigation entry |

### Companion specification — `docs/interactive_map/`

| File | Content |
|---|---|
| `01_architecture_and_ui_plan.md` | Architecture, UI fixes, asset structure, modes, route wiring, icon standard |
| `02_spatial_coordinates_and_rooms.md` | 250 m × 180 m coordinates, 10 floors, complete 86-room catalogue (incl. 4./5. OG), redaction contract |
| `03_vertical_cores_and_safety_layers.md` | Gates, T90/acoustic locks, F90 stairwells & lifts, escape axes, MVStättV/DIN 14090 |
| `04_opentopomap_rendering_and_kiosk_ux.md` | Palette, semantic zoom, interaction model, display mode, touch ergonomics |
| `05_code_and_database_structure.md` | Full implemented code inventory (layer separation, data flow, routes) + DB tables (`facility_rooms`, `parking_spaces`, `maintenance_tasks`, `facility_equipment`) and DB ↔ map-registry separation |
| `06_bus_sim_container_architecture.md` | Rev. 111/112: public transport simulation (bus · shuttle · taxi · S-Bahn · U-Bahn) runs only via the sim container `sim-map-transit` (registry, compose, flag, `api/map_bus.php` proxy, fail-safe + security) |

## Roles (OpenLDAP + DB)

`facility_logistics`, `safety_security_haccp`, `grounds_landscaping` (Gärtner & Geländepflege),
`warehouse_logistics` (Lager & Logistik) — all in department 6 (Tech, Facility & Safety).

## Notes

- Two visibility modes: visitors see public areas only (basement floors stripped
  server-side, back-of-house rooms as black `EMPLOYEE ONLY` blocks); employees get
  the full view incl. UG -3 … 3. OG and the four security layers.
- Rev. 109: `admin_site_map` is the merged employee facility view ("Geländeplan &
  Grundrisse": outdoor grounds + all indoor levels in one map); `admin_floor_plans`
  redirects there; `facility_map` stays as the Start & Übersicht entry; the employee
  map `gallery_vector_map` remains in the Galerie section.
- Display mode for public cinema screens: toolbar button, `?display=1` on the
  visitor map or `imap_render(['mode' => 'display'])` — fullscreen, chrome hidden,
  floors auto-cycle every 9 s.
- A mirror of the `output_test/` docs/plans lives in this folder (`rooms-and-floorplans/`, `ldap/`, `plans/`).
