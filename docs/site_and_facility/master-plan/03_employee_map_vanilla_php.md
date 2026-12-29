# 03 — Standalone Employee Full-View 2D Interactive Map (`employee_map.php`)

> **Rev. 109/110 superseding implementation:** the employee full view now ships as
> `imap_render(['mode' => 'employee'])` in `admin_site_map` (merged "Geländeplan &
> Grundrisse"), `gallery_vector_map`, `facility_map` and `admin_facility` —
> 10 floors `b3, b2, b1, site, gf, f1, f2, f3, f4, f5` (86 rooms; Rev. 110 added
> `map-data-extra.php` with 4. OG + 5. OG and enriched UG -1…-3) plus five
> toggleable security layers (`assembly`, `gate`, `lock`, `core`, `escape`) and the
> vanilla modules `map-audio.js` (Web Audio), `map-bus.js` (bus/shuttle simulation),
> `map-settings.js` (⚙ settings drawer). Assets: `app/assets/interactive-map/`,
> data: `app/includes/interactive-map/map-data.php` (+ `map-data-extra.php`).
> Current specification: `docs/interactive_map/` (01–05); this file documents the
> earlier prototype. No React/TypeScript — everything vanilla JS/CSS/HTML + PHP.

> 📁 **Original attachments archived (Rev. 109):** the verbatim source files now live in
> `docs/interactive_map/originals/` (`07_visitor_and_employee_map_php.md`,
> `CINEHAUS_Frankfurt_Master_Specification_v7_EN.md`, …). Nothing is missing.

## Specification

- **Stack:** pure Vanilla PHP 8+, HTML5, CSS3, Vanilla ES6+ JS — zero dependencies,
  zero animations, `1 SVG unit = 1 metre`.
- **View:** **Employee Full View (`Full Mode`)** — all rooms individually visible
  (administration, warehouse, staff garage, tunnel, technical basements).

## Floors (`$floors`)

| Key | Label |
|---|---|
| `site` | Site Plan (Full Overview) |
| `b2` | Basement -2 (UG -2) |
| `b1` | Basement -1 (UG -1 / Tunnel) |
| `gf` | Ground Floor (EG) |
| `f1` | 1st Floor (1. OG) |
| `f2` | 2nd Floor (2. OG) |

## Site level — employee-only buildings

- `admin_bldg` — Administration Building (4 levels, `x15 y112 w38 h48`):
  2. OG offices (6 depts/roles + BMA/GLT), 1. OG 3×20 training rooms,
  EG break room + self-catering kitchen, -1 UG lockers + tunnel.
- `warehouse` — Warehouse & Event Logistics Hall (HGV docks), `x56 y112 w41 h48`.
- `staff_garage` — 3-Storey Underground Staff Garage (P-B1…P-B3), `x15 y164 w82 h52`.
- Public zones (park/arena/playground/main_cinema/inner_park/bus_zob/
  visitor_garage/visitor_lots/protected_link) as in `02_visitor_map_vanilla_php.md`.
- Pockets: `Main Entrance (96 m²)`, `Staff Entry`, `HGV Loading Bay`.
- Cores: Admin F90+Lift, Warehouse F90+Freight, Staff Garage F90+Lift, Cinema F90 ×2,
  Visitor Garage F90+Lift.

## Basement -2 (`b2`)

- `b2_plant` — UG -2 Central Plant: HVAC Chillers (HVAC-001) & Switchgear/UPS (ELR-001).
- `b2_staff_garage` — Staff Underground Parking Decks P-B2 & P-B3.

## Basement -1 (`b1`)

- `b1_servers` — UG -1 Server Room (SRV-001) & DCP Projection Control (PRJ-001).
- `b1_tunnel` — Underground Logistics & Staff Tunnel (weather-protected), connects
  Main Building freight/staff lift with Warehouse, Admin (-1 UG) and Staff Garage.
- `admin_b1` — Admin -1 UG: locker rooms, showers, first-aid station.
- `wh_b1` — Warehouse Basement cold/freezer & beverage vaults.
- `b1_staff_garage` — Staff Underground Parking Deck P-B1.
- Pockets: Fire/Acoustic Tunnel Lock, Main Lift Lock.

## Ground Floor (`gf`) — arrived zones (truncated)

- `gf_foyer` — Grand Foyer (410 m²), Box Office (78 m²), vestibule (96 m²).
- `gf_bar_rest` — CineHouse Bar (110 m²) & Large Restaurant.
- `gf_prep` — Prep Kitchen (64 m²) & freight/staff elevator.
- `gf_event_east` — Event Lounge, Concessions (120 m²), Fan Shop (70 m²), Arcade (62 m²).
- `hall_1` Red/IMAX, `hall_2` Blue, … *(content ended here in transfer)*.

## Still missing from the transfer

Floors `f1`, `f2`, the remainder of `gf`, plus the HTML/CSS/JS skeleton (same engine
pattern as `visitor_map.php` with all `employee_only` rooms enabled).

## To restore the full file

Re-provide the original `employee_map.php` / its markdown fenced block.
