# 05 — Facility Rooms (facility_rooms table)

> Source: `dev_and_test/tes_seed/seed_facility.php` → table `facility_rooms`
> (room_number, name, room_type, floor_level, building_section, area_sqm,
> capacity, access_level). Admin: route `admin_facility`
> (`app/includes/facility_lib.php`).

## Room table (seed, 25 rooms)

| Room no. | Name | Type | Floor | Area m² | Cap. | Access |
|---|---|---|---|---|---|---|
| FOY-001 | Main Foyer | lobby | 0 | 600 | – | public |
| TCK-001 | Ticket Counter | ticket_counter | 0 | 24 | – | public |
| CNC-001 | Concession Stand | concession | 0 | 48 | – | public |
| BAR-001 | Bar & Lounge | bar | 0 | 120 | – | public |
| RES-001 | Restaurant | restaurant | 0 | 180 | – | public |
| RMS-M-001 | Restroom M | restroom_male | 0 | 30 | – | public |
| RMS-F-001 | Restroom W | restroom_female | 0 | 30 | – | public |
| RMS-A-001 | Accessible Restroom | restroom_accessible | 0 | 15 | – | public |
| OFF-MG-001 | Management Office | office_mgmt | 0 | 25 | – | mgmt |
| STR-001 | General Storage | storage | 0 | 50 | – | staff |
| AUD-01 | Auditorium 1 | auditorium | 1 | 450 | 150 | public |
| AUD-02 | Auditorium 2 | auditorium | 1 | 450 | 150 | public |
| AUD-03 | Auditorium 3 | auditorium | 1 | 450 | 140 | public |
| AUD-04 | Auditorium 4 | auditorium | 1 | 450 | 140 | public |
| AUD-05 | Auditorium 5 | auditorium | 1 | 450 | 130 | public |
| AUD-06 | Auditorium 6 | auditorium | 1 | 450 | 130 | public |
| PRJ-001 | Projection Room | projection | 1 | 48 | – | technical |
| SRV-001 | Server Room | server_room | 1 | 16 | – | technical |
| AUD-07 | Auditorium 7 VIP | auditorium | 2 | 280 | 70 | public |
| AUD-08 | Auditorium 8 VIP | auditorium | 2 | 280 | 70 | public |
| VIP-001 | VIP Lounge | vip_lounge | 2 | 60 | – | public |
| ARC-001 | Arcade | arcade | 2 | 50 | – | public |
| ELR-001 | Electrical Room | electrical | -1 | 30 | – | technical |
| HVAC-001 | HVAC Plant | hvac | -1 | 48 | – | technical |
| PKG-I-001 | Indoor Parking L1 | parking_indoor | -1 | 1200 | – | public |

> Note: this `facility_rooms` seed uses a 10-hall layout (AUD-01..08 + VIP)
> for the facility-management demo; the interactive vector map
> (`gallery_rooms.php`) uses a 5-hall programme — see `04_room_catalogue.md`.
> Both are valid views (facility DB vs. public map).

## Floor distribution

| Floor (`floor_level`) | Rooms |
|---|---|
| -1 basement | ELR-001, HVAC-001, PKG-I-001 |
| 0 ground | FOY, TCK, CNC, BAR, RES, RMS-*, OFF-MG, STR |
| 1 first | AUD-01..06, PRJ-001, SRV-001 |
| 2 second | AUD-07, AUD-08, VIP-001, ARC-001 |

## `room_type` enum values

`auditorium`, `lobby`, `concession`, `restroom_male`, `restroom_female`,
`restroom_accessible`, `projection`, `server_room`, `storage`, `office_mgmt`,
`office_admin`, `staff_break`, `meeting`, `electrical`, `hvac`, `janitor`,
`emergency_exit`, `corridor`, `entrance`, `ticket_counter`, `bar`, `restaurant`,
`vip_lounge`, `arcade`, `merchandise`, `parking_indoor`, `parking_outdoor`,
`landscape`, `drop_off`.

## Related facility tables

| Table | Content (seed) |
|---|---|
| `maintenance_tasks` | 4 sample tasks (projector lamp check, HVAC filter, fire extinguisher, deep clean) |
| `facility_equipment` | 4 sample items (Projector Hall 1, Dolby Atmos, HVAC Unit A, POS Terminal 1) |
| `parking_spaces` | 24 sample spaces across zones A, B, EV, VIP, DIS, MC |

## Access levels

`public` · `staff` · `mgmt` · `technical` (used for map/tool visibility).

## Admin routes

`admin_facility` (room overview), `admin_maintenance`, `admin_equipment`,
`admin_parking`, `admin_site_map` (merged "Geländeplan & Grundrisse" — Rev. 109;
`admin_floor_plans` redirects there).

## Separation: DB tables vs. interactive map registry (Rev. 109)

- **DB (`facility_rooms`, `maintenance_tasks`, `facility_equipment`, `parking_spaces`)** —
  facility admin data (KPIs, room table in `admin_facility`, occupancy in
  `admin_parking`), accessed via `app/includes/facility_lib.php` (`pdo()->prepare()`).
  `facility_rooms.coordinates_json` holds optional legacy `{x,y,width,height}`,
  `parking_spaces.map_coordinates_json` only `{x,y}`.
- **Interactive map registry (`app/includes/interactive-map/map-data.php` + `map-data-extra.php`)** — the
  static Rev. 109/110 source of truth for the 250 m × 180 m SVG map (86 rooms on 10 floors
  incl. 4. OG + 5. OG, x/y/w/h in metres, `acc` access model, visitor redaction, 5 security
  layers). It does **not** read `facility_rooms`; the two systems stay decoupled.
- No schema change / no new SQL file in Rev. 109/110 (single-file `app/sql/cinehausdb.sql`
  rule respected). Full inventory: `docs/interactive_map/05_code_and_database_structure.md`.

## DB seeding of the interactive-map data (Rev. 109/110)

`dev_and_test/tes_seed/seed_interactive_map.php` (idempotent, wired into `seed_all.php`) fills the
existing tables with the map dataset — **no schema change**:

| Table | Rows | Notes |
|---|---|---|
| `facility_rooms` | 86 | room numbers `IM-<FLOOR>-<nn>` (`IM-SITE-01` … `IM-F5-05`), `name`/`name_en` from the map registry, enum-mapped `room_type`, `floor_level` (b3 −3 … f5 5, gf/site 0), `building_section`, `area_sqm`, `capacity`, `has_hall`, `coordinates_json` `{x,y,width,height}`, `access_level` |
| `parking_spaces` | 1,235 | zones L1–L5 (136 each = 680, levels 1–5), V-UG1/V-UG2 (120 each), DIS 35, EV 25, VIP 20, MC 25, P-B1..P-B3 (70 each = 210); grid `map_coordinates_json` `{x,y}` from the 250 × 180 m plan |

Run: `php dev_and_test/tes_seed/seed_interactive_map.php` (or the normal `seed_all.php` chain).
