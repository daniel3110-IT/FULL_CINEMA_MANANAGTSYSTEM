# 08 — Parking Database Schema & Individual Stall `map_coordinates_json` (`parking_spaces`)

> **Location:** Kinogasse 1, 60311 Frankfurt am Main (`45,000 m²` / `4.5 ha`)
> **Purpose:** SQL DDL for `parking_spaces`, live occupancy integration (`is_occupied`, `reserved_until`), and exact micro-zoom SVG coordinates (`250 m × 180 m` grid) for `DIS` (`DIN 18040`), `EV`, `VIP`, `L1–L5`, `V-UG1..2`, and `P-B1..P-B3`.

---

## 1. MySQL / MariaDB Schema (`parking_spaces`)

```sql
CREATE TABLE parking_spaces (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zone VARCHAR(16) NOT NULL,               -- 'L1'..'L5', 'V-UG1', 'V-UG2', 'DIS', 'EV', 'VIP', 'P-B1'..'P-B3', 'MC'
    space_number VARCHAR(16) NOT NULL,       -- e.g. 'DIS-01', 'EV-04', 'VIP-12', 'L1-045'
    level TINYINT NOT NULL,                  -- -3 to +5
    space_type ENUM('standard','disabled','ev','vip','staff','motorcycle') NOT NULL,
    is_occupied TINYINT(1) NOT NULL DEFAULT 0,
    reserved_until DATETIME NULL,
    hourly_rate DECIMAL(5,2) NOT NULL DEFAULT 2.50,
    map_coordinates_json JSON NOT NULL,
    UNIQUE KEY uq_zone_space (zone, space_number),
    INDEX idx_level_occupied (level, is_occupied)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 2. Micro-Zoom Stall Coordinates (`map_coordinates_json` Examples)

When the user zooms in to **Micro View (`viewportWidth <= 80 m`)**, the map renders individual stall rectangles directly from `map_coordinates_json`:

```json
[
  {
    "zone": "DIS",
    "space_number": "DIS-01",
    "level": 0,
    "space_type": "disabled",
    "hourly_rate": 0.00,
    "map_coordinates_json": { "x": 192.0, "y": 146.0, "w": 3.5, "h": 5.0, "tactile_target": "gf_vestibule" }
  },
  {
    "zone": "DIS",
    "space_number": "DIS-02",
    "level": 0,
    "space_type": "disabled",
    "hourly_rate": 0.00,
    "map_coordinates_json": { "x": 196.0, "y": 146.0, "w": 3.5, "h": 5.0, "tactile_target": "gf_vestibule" }
  },
  {
    "zone": "EV",
    "space_number": "EV-01",
    "level": 0,
    "space_type": "ev",
    "hourly_rate": 3.00,
    "map_coordinates_json": { "x": 202.0, "y": 146.0, "w": 2.5, "h": 5.0, "charger_kw": 150 }
  },
  {
    "zone": "VIP",
    "space_number": "VIP-01",
    "level": 0,
    "space_type": "vip",
    "hourly_rate": 0.00,
    "map_coordinates_json": { "x": 212.0, "y": 146.0, "w": 3.0, "h": 5.5, "elevator_core": "core_m3" }
  },
  {
    "zone": "L1",
    "space_number": "L1-001",
    "level": 1,
    "space_type": "standard",
    "hourly_rate": 2.50,
    "map_coordinates_json": { "x": 194.0, "y": 68.0, "w": 2.5, "h": 5.0 }
  },
  {
    "zone": "P-B1",
    "space_number": "PB1-001",
    "level": -1,
    "space_type": "staff",
    "hourly_rate": 0.00,
    "map_coordinates_json": { "x": 10.0, "y": 120.0, "w": 2.5, "h": 5.0, "access_required": "employee" }
  }
]
```

---

## 3. Complete 8-File Project Package Index (`CINEHAUS Frankfurt — Kinogasse 1, 60311`)

1. `01_master_plan_frankfurt_4_5ha.md` — 4.5 ha (`250 × 180 m`) urban master plan, 12,500 visitor scaling, and building program.
2. `02_parking_transit_mobility_frankfurt.md` — Inner-city Frankfurt RMV transit split (68%), 1,000 visitor spaces, 210 staff spaces, and ZOB hub.
3. `03_floor_plans_room_catalogue.md` — Full floor-by-floor room & coordinate catalogue (`UG -3` to `3. OG` + Northern Outdoor Band).
4. `04_safety_fire_security_architecture.md` — `§ 7 MVStättV` escape widths (`62.4 m` total), `DIN 18040` accessibility, and 4 security layers.
5. `05_interactive_2d_map_spec.md` — Semantic zoom levels (`Macro`/`Meso`/`Micro`), floor sync, and zero-animation UI rules.
6. `06_gallery_rooms_php_data.md` — Complete PHP 8+ room, polygon, door, wheelchair, and security arrays with server-side visitor redaction.
7. `07_visitor_and_employee_map_php.md` — Full Vanilla PHP/HTML/CSS/JS implementation for `visitor_map.php` and `employee_map.php`.
8. `08_parking_spaces_sql_and_json.md` — Database schema and individual stall `map_coordinates_json` coordinates.
