# Interactive Map — Original Source Attachments (verbatim archive, Rev. 109)

> Verbatim copies of the requirement/specification files that were provided as chat
> attachments (source folder: `~/Downloads/`), stored unchanged for provenance. They
> document the evolution of the CINEHAUS Frankfurt master plan (v3.0 → v7.0, 4.5 ha /
> 250 m × 180 m) and contain the original PHP/SQL code snippets.
>
> **Current, maintained specification:** `docs/interactive_map/01–05` (see `../`).
> **Current implementation:** `app/assets/interactive-map/` + `app/includes/interactive-map/`.
> These originals are archival — do not edit; whenever they conflict with 01–05 /
> the implemented code, the maintained specification wins.

## Files

| File | Content |
|---|---|
| `00_MASTER_PROMPT_CINEHAUS_INTERACTIVE_MAP.md` | Master prompt for the interactive-map redesign (structure, roles, workflow) |
| `01_architecture_and_ui_fix_plan.md` | Architecture & UI-fix plan (diagnosis, target file tree, vertical slices) |
| `01_master_plan_frankfurt_4_5ha.md` | Master plan v3.0 — 4.5 ha urban site, 250 m × 180 m, 12,500 visitors, building programme |
| `02_parking_transit_mobility_frankfurt.md` | Parking, RMV transit & mobility (1,000 visitor spaces, 210 staff, ZOB) |
| `02_spatial_coordinates_and_rooms.md` | Spatial coordinates & room catalogue (attachment v7 companion) |
| `03_floor_plans_room_catalogue.md` | Floor plans & complete room catalogue UG -3 … 3. OG |
| `03_vertical_cores_and_safety_layers.md` | Vertical circulation (lifts, F90 stairwells) & safety layers |
| `04_opentopomap_rendering_and_kiosk_ux.md` | OpenTopoMap rendering, label collision engine, kiosk UX |
| `04_safety_fire_security_architecture.md` | Safety, fire protection & security (MVStättV, DIN 14090, DIN 18040) |
| `05_interactive_2d_map_spec.md` | Interactive 2D map technical spec (semantic zoom, floor sync, zero animation) |
| `07_visitor_and_employee_map_php.md` | Ready-to-deploy Vanilla PHP/HTML/CSS/JS (`visitor_map.php` & `employee_map.php`) |
| `08_parking_spaces_sql_and_json.md` | `parking_spaces` SQL schema + `map_coordinates_json` stall coordinates |
| `CINEHAUS_Frankfurt_Master_Plan_v4_EN.md` | Master plan v4.0 (unified English edition) |
| `CINEHAUS_Frankfurt_Master_Specification_v7_EN.md` | Master specification v7.0 (dual-mode map, 18 lifts/stairwells, kiosk UX) |
| `code_erweiteung.txt` | Original chat code dump (`gallery_rooms.php`, `admin_parking.php`, SQL seed …) |

## Notes

- These files close the earlier "Transfer note" warnings in
  `docs/reference/site_and_facility/master-plan/02_visitor_map_vanilla_php.md` and
  `03_employee_map_vanilla_php.md` (original visitor/employee PHP is in
  `07_visitor_and_employee_map_php.md`).
- Empty placeholder `code_map.txt` from the attachment set was not copied (0 bytes).
- All files here are verbatim originals; the 350-line guideline for authored docs does
  not apply to this archive folder.
