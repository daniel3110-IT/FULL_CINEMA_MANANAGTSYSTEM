# 02 — Standalone Visitor 2D Interactive Map (`visitor_map.php`)

> **Rev. 109 superseding implementation:** the visitor map now ships as
> `imap_render(['mode' => 'visitor'])` inside `galerie` → tab `lageplan`
> (assets `app/assets/interactive-map/`, data `app/includes/interactive-map/map-data.php`,
> 250 m × 180 m grid, display mode incl.). The specification below documents the
> earlier standalone prototype (`viewBox 0 0 360 260`) and is kept for history.
> Current specification: `docs/interactive_map/` (01–05).

> 📁 **Original attachments archived (Rev. 109):** the verbatim source files now live in
> `docs/interactive_map/originals/` — e.g. `07_visitor_and_employee_map_php.md` (complete
> visitor/employee map PHP) and `05_interactive_2d_map_spec.md`. Nothing is missing.

## Specification

- **Stack:** pure Vanilla PHP 8+, HTML5, CSS3, Vanilla ES6+ JS — zero dependencies, zero build.
- **View:** **Visitor View (Public Mode)**.
- **Zero-animation policy:** `transition: none !important; animation: none !important;`
- **Scale:** `1 SVG unit = 1 metre`; viewBox starts `0 0 360 260` (zoom 60…360 wide).

## Floors (`$floors`)

| Key | Label |
|---|---|
| `site` | Site Plan (Overview) |
| `gf` | Ground Floor (EG) |
| `f1` | 1st Floor (1. OG) |
| `f2` | 2nd Floor (2. OG) |

(Basements are hidden in visitor mode.)

> **Rev. 110 superseding implementation:** visitor floors are `site, gf, f1, f2, f3,
> f4, f5` (7 floors, 4. OG Verwaltung & Dachgarten + 5. OG Sky Lounge & Dach added);
> employee payload has 10 floors / 86 rooms — see `docs/interactive_map/02_spatial_coordinates_and_rooms.md`.

## Zone model (`$mapData[floor]['zones']`)

Each zone: `{id, name, cat, x, y, w, h, info}` (metres). Categories (`cat`) →
colours: `park, arena, playground, building, foyer, auditorium, gastro, vip,
parking, transit, pocket, restricted`.

Plus per floor: `pockets[]` (access pockets/acoustic locks), `cores[]` (elevators /
`F90` stairwells), `escapeRoutes[]` (`MVStättV`).

### Site level (selected zones)

- `north_park` — Northern Park & Gardens (3x), full-width top band (`x15 y12 w330 h82`)
- `open_air` — Open-Air Arena & Stage (3.5x), `x115 y20 w145 h64`
- `playground` — Children's Playground (2x), `x32 y26 w64 h48`
- `employee_only` — **EMPLOYEE ONLY** consolidated block (cat `restricted`), `x15 y112 w82 h104`
- `main_cinema` — Main Cinema Building (EG/1.OG/2.OG), `x112 y126 w136 h86`
- `inner_park` — Inner Cinema Park & Courtyard Open-Air, `x132 y100 w96 h24`
- `bus_zob` — Recessed Bus Terminal Loop (ZOB), `x210 y182 w36 h28`
- `visitor_garage` — 5-Storey Visitor Parking Garage (L1–L5), `x272 y112 w73 h54`
- `visitor_lots` — Visitor Surface Parking (A–F), `x272 y170 w73 h46`
- `protected_link` — Protected Pedestrian Link, `x250 y94 w20 h92`

### Floor levels (visitor)

| Floor | Zones |
|---|---|
| `gf` | Grand Foyer (410 m²), Box Office (78 m²), CineHouse Bar (110 m²), Restaurant, Event Lounge, Concessions/Fan Shop/Arcade, Hall 1 Red/IMAX, Hall 2 Blue, Hall 3 Green, `EMPLOYEE ONLY` mask |
| `f1` | 1st Floor Foyer Gallery, Hall 4 Yellow (150), Hall 5 Orange (130), Hall 6 Turquoise (120), South Panorama Gallery, East Gallery/Parking Bridge, `EMPLOYEE ONLY` mask |
| `f2` | Hall Violet (IMAX 2D/3D), Hall Emerald (Premiere Hall), Separated Member Club, Luxury Lounge Wing (Ruby/Sapphire/Onyx/Champagne), `EMPLOYEE ONLY` mask |

## UI elements

- Header: brand + `VISITOR VIEW (PUBLIC MODE)` badge + floor tabs (`site`, `gf`, `f1`, `f2`).
- Zoom controls: `+`, `−`, `Reset` (viewBox scaling, min 60×45 → max 360×260).
- Drag to pan (pointer `mousedown`/`mousemove`/`mouseup`).
- Sidebar layers (checkboxes): **Access Pockets & Acoustic Locks**, **Elevators & F90
  Stairwells**, **Escape Routes (MVStättV)**.
- Inspector: click a zone → title + info.
- Legend (8 colour categories incl. `EMPLOYEE ONLY (Consolidated Zone)`).
- Scale bar `50 m (1 unit = 1 m)`.

## To restore the full file

Re-provide the original `visitor_map.php` (or the markdown with a proper fenced code
block). It will then be stored verbatim next to this document.
