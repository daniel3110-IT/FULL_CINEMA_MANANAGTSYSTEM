# CINEHAUS Frankfurt — Master Plan, Spatial Architecture, Infrastructure & Interactive 2D Map Specification (v4.0 — Unified English Edition)

> **Location:** Kinogasse 1, 60311 Frankfurt am Main (Innenstadt / Urban Mega-Plot)  
> **Plot Footprint:** **45,000 m² (4.5 Hectares)** — `250 m × 180 m` (`1 SVG unit = 1 metre`, `viewBox="0 0 250 180"`)  
> **Total Design Capacity:** **12,500 Simultaneous Visitors** (**7,500 Indoor** across 22 Auditoria, Foyers, Gastronomy & VIP Lounges + **5,000 Outdoor** across the Open-Air Arena, CINEHAUS Cinema Park & Children's Play Garden) + **320+ Total Staff** (~185 simultaneous shift staff)  
> **Regulatory & Accessibility Standards:** `MVStättV` (German Model Ordinance on Places of Assembly), `DIN 18040` (Barrier-Free Construction), `DIN 14090` (Fire Service Access & Staging Areas), `TA Lärm` (Technical Instructions on Noise Abatement), `VDI 6000`

---

## Table of Contents
1. [Master Site Zoning & Urban Scaling (4.5 ha / 250 m × 180 m)](#1-master-site-zoning--urban-scaling-45-ha--250-m--180-m)
2. [Traffic Infrastructure, Access Gates, Public Transit & Taxi Hub](#2-traffic-infrastructure-access-gates-public-transit--taxi-hub)
3. [Parking Garage, Underground Decks & Micro-Mobility Management](#3-parking-garage-underground-decks--micro-mobility-management)
4. [West Operations Wing: Administration, Automated Warehouse & Logistics](#4-west-operations-wing-administration-automated-warehouse--logistics)
5. [Northern Outdoor Band: Open-Air Arena, CINEHAUS Cinema Park & Play Garden](#5-northern-outdoor-band-open-air-arena-cinehaus-cinema-park--play-garden)
6. [Central Main Cinema Building: Complete Room Catalogue (`UG -3` to `3. OG`)](#6-central-main-cinema-building-complete-room-catalogue-ug--3-to-3-og)
7. [Safety, Fire Protection, Security Layers & Accessibility (`MVStättV` & `DIN 18040`)](#7-safety-fire-protection-security-layers--accessibility-mvstättv--din-18040)
8. [Interactive 2D Map UI/UX & Technical Specification (`visitor_map.php` & `employee_map.php`)](#8-interactive-2d-map-uiux--technical-specification-visitor_mapphp--employee_mapphp)
9. [Database Schema & Stall Coordinate Specification (`parking_spaces`)](#9-database-schema--stall-coordinate-specification-parking_spaces)

---

## 1. Master Site Zoning & Urban Scaling (4.5 ha / 250 m × 180 m)

Scaled down by ~70.7% in land footprint from a greenfield `15.36 ha` (`480 m × 320 m`) concept to fit an inner-city **4.5 ha (`45,000 m²`) urban mega-plot at Kinogasse 1, 60311 Frankfurt am Main**, the master plan preserves every functional zone, room type, safety standard (`MVStättV` & `DIN 18040`), and dual-mode interactive map architecture (`visitor_map.php` vs. `employee_map.php`). Surface parking is consolidated into a 5-storey above-ground garage plus underground decks, outdoor festival areas are acoustically shielded along the northern band, and the Main Cinema Complex spans seven vertical levels (`UG -3` through `3. OG`).

| Master Band / Sector | Y-Range (m) | X-Range (m) | Footprint (`m²`) | Core Functions & Capacity |
|---|---|---|---|---|
| **Northern Green & Event Band** | `y: 0 – 58 m` | `x: 0 – 250 m` | `14,500 m²` | Open-Air Arena (`3,800 cap.`), Outdoor F&B/WC Hub, **CINEHAUS Cinema Park & Assembly Zone** (`800 cap.`), Children's Play Garden (`400 cap.`) |
| **West Operations & Logistics Wing** | `y: 64 – 156 m` | `x: 8 – 56 m` | `4,416 m²` | 5-Storey Administration Building, Automated Warehouse & 3 HGV Loading Docks + Apron, Staff Underground Garage (`P-B1..P-B3`, `210 spaces`) |
| **Central Main Cinema Complex** | `y: 64 – 142 m` | `x: 62 – 186 m` | `9,672 m²` | Main Building (`UG -3` to `3. OG`), 22 Auditoria (`5,900 seats`), Foyers, Gastronomy, VIP/Member Club (`7,500 indoor cap.`) |
| **Taxi, Kiss & Ride & Recessed Bus Hub (`ZOB`)** | `y: 146 – 162 m` | `x: 62 – 162 m` | `1,600 m²` | Covered Taxi Stand & Kiss & Ride Drop-Off (`6 bays`) + Recessed Sawtooth Bus & Shuttle Hub (`8 bays`) |
| **East Visitor Mobility & RMV Transit Hub** | `y: 64 – 156 m` | `x: 192 – 244 m` | `4,784 m²` | 5-Storey Visitor Garage (`L1–L5`, `680 spaces`) + `V-UG1..2` (`240 spaces`), `DIS`/`EV`/`VIP`/`MC` bays, `420` Bike Racks, RMV S-/U-Bahn Underpass |
| **Southern Arterial (`Kinogasse 1`)** | `y: 162 – 180 m` | `x: 0 – 250 m` | `4,500 m²` | Two-lane urban arterial, pedestrian sidewalks, `DIN 14090` fire perimeter access, and 3 controlled access gates |

---

## 2. Traffic Infrastructure, Access Gates, Public Transit & Taxi Hub

### 2.1 Modal Split Concept (12,500 Visitors + 320+ Staff)
Located in central Frankfurt (`60311`) adjacent to major **RMV S-Bahn, U-Bahn, and tram corridors**, the mobility architecture prioritizes rail transit and structured parking:
* **RMV Rail, S-Bahn, U-Bahn & Tram (~68% / ~8,500 visitors):** Direct step-free pedestrian underpass connecting the East Mobility Hub (`x: 230–244, y: 64–156`) to rapid transit platforms (`<= 3 min` walk).
* **Coaches & Event Shuttles (~10% / ~1,250 visitors):** 8 recessed sawtooth bus bays (`ZOB`) tucked off Kinogasse handling 40+ buses/hour.
* **Private Cars, Taxis & Ride-Share (~15% / ~1,875 visitors):** 1,000 structured visitor parking spaces (`2.5–3.0 persons/car`) plus a dedicated covered Taxi Stand and Kiss & Ride drop-off lane directly in front of the main entrance.
* **Bicycle, E-Scooter & Walking (~7% / ~875 visitors):** 420 covered double-tier bicycle racks and micro-mobility docks.

### 2.2 Roads, Gates, Transit & Fire Perimeter Elements
| Element | Coordinates (`x, y, w, h`) | Specifications & Operational Rules |
|---|---|---|
| **Kinogasse 1 (South Arterial)** | `0, 162, 250, 18` | Two-lane urban road with lane markings, pedestrian sidewalks, and signalized turn pockets. |
| **Gate West (`gate_west`)** | `x: 28, y: 162` | Controlled operations gate for HGVs/delivery trucks (3 loading docks) and staff garage (`P-B1..P-B3`). |
| **Gate ZOB (`gate_zob`)** | `x: 125, y: 162` | Signal-controlled entry/exit for coaches, shuttles, taxis, and Kiss & Ride vehicles. |
| **Gate East (`gate_east`)** | `x: 215, y: 162` | Automated barrier entry/exit for the 5-storey Visitor Garage (`L1–L5`), `V-UG1..2`, and `DIS`/`EV`/`VIP` bays. |
| **Taxi Stand & Kiss & Ride** | `62, 146, 24, 14` | Covered drop-off canopy directly west of the ZOB and south of the Main Entrance with 6 marked taxi bays. |
| **Recessed Bus Hub (`ZOB`)** | `88, 146, 74, 16` | 8 sawtooth coach/bus bays with raised `DIN 18040` boarding islands and tactile guidance strips. |
| **RMV S-/U-Bahn Link** | `230, 64, 14, 92` | Barrier-free rapid transit entrance with stairs, high-capacity elevators, and underground pedestrian passage. |
| **`DIN 14090` Fire Access Lane** | Continuous Perimeter | `5.50 m` clear heavy-duty fire service road and staging zones encircling the Main Building and Open-Air Arena. |

---

## 3. Parking Garage, Underground Decks & Micro-Mobility Management

### 3.1 Parking Zones & Capacity Overview
| Zone Code | Facility / Type | Spaces | Levels | Hourly Rate | Location & Coordinates (`x, y, w, h`) |
|---|---|---|---|---|---|
| `L1–L5` | **5-Storey Visitor Garage** | `680` | `1` to `5` | `2.50 €` | East Mobility Hub (`192, 64, 36, 80`) — linked via `1. OG` Skybridge (`186, 105, 6, 7`) |
| `V-UG1..2` | **Visitor Underground Decks** | `240` | `-1` to `-2` | `2.50 €` | Beneath East Mobility Hub (`192, 64, 36, 80`, 120 spaces per deck) |
| `DIS` | **Accessible Bays (`DIN 18040`)** | `35` | `0` (EG) | Free | Ground-level covered bays near Main Entrance (`192, 146, 8, 8`) |
| `EV` | **EV Charging (`22 kW / 150 kW`)** | `25` | `0` / `L1` | `3.00 €` | Near Main Entrance & Garage `L1` (`202, 146, 8, 8`) |
| `VIP` | **VIP Reserved (Covered)** | `20` | `0` (EG) | Free | Direct access to VIP Elevator Core (`212, 146, 8, 8`) |
| **Subtotal** | **Total Visitor Car Spaces** | **1,000** | **`-2` to `5`** | — | **All Public & VIP Car Zones** |
| `P-B1..P-B3` | **3-Storey Staff Garage** | `210` | `-1` to `-3` | Employee | West Operations Wing (`8, 118, 48, 38`, 70 spaces/deck, `T90` badge lock) |
| `MC` | **Motorcycle Parking** | `25` | `0` (EG) | `1.50 €` | South-East Marked Zone (`222, 146, 6, 8`) |
| `BIKE` | **Covered Bicycle Racks** | `420` | `0` (EG) | Free | South Plaza (`164, 146, 22, 8`) & RMV Link (`230, 146, 12, 10`) |
| `ZOB` | **Recessed Bus & Coach Bays** | `8` | `0` (EG) | — | South-Center off Kinogasse (`88, 146, 74, 16`) |

### 3.2 Standard Stall Dimensions & Semantic Zoom Rules
* **Standard Stall (`2.50 m × 5.00 m`):** Rendered as aggregated zone polygons at Macro/Meso zoom (`viewportWidth > 80 m`) and as individual stall rectangles with driving aisles at Micro zoom (`viewportWidth <= 80 m`).
* **Accessible Stall (`3.50 m × 5.00 m`, `DIN 18040`):** Always rendered with wheelchair access aisles and tactile path connectors to `gf_vestibule`.
* **EV Charging Stall (`2.50 m × 5.00 m`):** Displays charger power (`22 kW` / `150 kW`) and live occupancy status (`is_occupied`).
* **VIP Stall (`3.00 m × 5.50 m`):** Covered oversized bays rendered in `vip` and `employee` modes.
* **Bicycle Rack (`1.80 m × 0.60 m`):** Double-tier covered shelters with live capacity counters.

---

## 4. West Operations Wing: Administration, Automated Warehouse & Logistics

All back-of-house administration, bulk storage, cold chain, and heavy goods deliveries are consolidated in the **West Operations & Logistics Wing (`x: 8–56, y: 64–156`)** so the Main Cinema Building remains 100% free of bulk storage.

| Room / Zone ID | Name & Function | Building & Floor | Coords (`x, y, w, h`) | Area / Capacity | Access |
|---|---|---|---|---|---|
| `site_hgv_apron` | **HGV Apron & 3 Loading Docks** | West Yard (`EG`) | `8, 114, 22, 46` | 3 HGV Bays + Turning Apron | `staff` |
| `gf_warehouse_eg` | **Automated High-Bay Dry Warehouse** | Warehouse (`EG`) | `8, 66, 22, 48` | `1,450 m²` / Automated AS/RS | `staff` |
| `b1_vaults` | **Cold, Freezer & Bulk Beverage Vaults** | Warehouse (`UG -1`) | `8, 66, 22, 48` | `820 m²` / Chilled & Frozen | `staff` |
| `b1_tunnel` | **Automated Logistics & Staff Tunnel (`T90`)** | West ↔ Center (`UG -1`) | `48, 96, 36, 10` | `380 m²` / `T90` Fire & Badge Locks | `staff` |
| `b1_lockers` | **Staff Lockers, Showers & Medical Outpost** | Admin (`UG -1`) | `32, 66, 24, 28` | `290 m²` / `320+` Lockers | `staff` |
| `gf_admin_break` | **Employee Break Lounge & Self-Kitchen** | Admin (`EG`) | `32, 66, 24, 28` | `360 m²` / `150` Staff | `staff` |
| `f1_training` | **Training & Seminar Rooms (3 Rooms)** | Admin (`1. OG`) | `32, 66, 24, 28` | `360 m²` / `75` Seats | `staff` |
| `f2_offices` | **Management & Admin Offices (6 Depts / 18 Roles)** | Admin (`2. OG`) | `32, 66, 24, 28` | `360 m²` / `55` Workstations | `mgmt` |
| `f3_command` | **Central Control Room (`BMS/GLT`, `BMA`, Arena)** | Admin (`3. OG`) | `32, 66, 24, 28` | `360 m²` / 24/7 Operations | `mgmt` |
| `b1..b3_staff_pg` | **3-Storey Staff Underground Garage (`P-B1..P-B3`)** | West Garage (`UG -1..-3`) | `8, 118, 48, 38` | `210` Cars (`70` per level) | `staff` |

---

## 5. Northern Outdoor Band: Open-Air Arena, CINEHAUS Cinema Park & Play Garden

Spanning the entire northern width of the plot (`x: 0–250, y: 0–58`, `14,500 m²`, **5,000 simultaneous outdoor visitors**), the outdoor band is owned and operated as an integral part of the **CINEHAUS Frankfurt** venue and shielded by `TA Lärm`-compliant acoustic barrier walls.

| Zone ID | Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Key Features & Infrastructure |
|---|---|---|---|---|
| `site_arena` | **CINEHAUS Open-Air Arena** | `8, 4, 110, 50` | `5,500 m²` / `3,800` Visitors | Full-scale outdoor cinema stage & LED/projection screen (west end), tiered seating embankments, acoustic walls, `DIN 18040` viewing decks |
| `site_outdoor_hub` | **Outdoor F&B & Restroom Pavilion** | `122, 8, 22, 42` | `924 m²` / Service Hub | Public outdoor restrooms (M/W/Accessible), street-food kiosks, and beverage counters serving Arena & Park |
| `site_park` | **CINEHAUS Cinema Park & Assembly Zone** | `148, 4, 64, 50` | `3,200 m²` / `800` Visitors | Landscaped cinema park belonging to CINEHAUS with walkways, seating islands, and certified **`>= 2,500 m²` Emergency Assembly Zone** (`0.5 m²/person`) |
| `site_playground` | **Fenced Children's Play Garden** | `216, 8, 26, 42` | `1,092 m²` / `400` Visitors | Perimeter-fenced family play garden with climbing tower, swings, sand play area, shaded parent seating, and safety surfacing |

---

## 6. Central Main Cinema Building: Complete Room Catalogue (`UG -3` to `3. OG`)

**Coordinate Grid:** `x: 62–186 m, y: 64–142 m` (`9,672 m²` footprint per floor) | **Total Indoor Capacity:** **7,500 Visitors** (**5,900 Cinema Seats** across 18 Public Auditoria + 4 VIP/Member Auditoria, plus **1,600 Foyer, Gastronomy, Arcade & Lounge Guests**).

### 6.1 Basements `UG -3` & `UG -2` (`Technical Plant & Lower Garages` — Employee Only)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `b2_hvac` | Central HVAC & Chiller Plant (`HVAC-001`) | `70, 72, 22, 14` | `210 m²` / — | `technical` (redacted for visitors) |
| `b2_elr` | Medium-Voltage Switchgear & UPS (`ELR-001`) | `96, 72, 18, 12` | `160 m²` / — | `technical` (redacted for visitors) |
| `b2_str` | Technical & MEP Spare Parts Storage (`STR-002`) | `118, 72, 16, 10` | `110 m²` / — | `technical` (redacted for visitors) |
| `b2_jan` | Central Janitor & Maintenance Workshop (`JAN-001`) | `138, 72, 14, 10` | `80 m²` / — | `staff` (redacted for visitors) |

### 6.2 Basement `UG -1` (`Media NOC & Logistics Tunnel` — Employee Only)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `b1_srv` | Central IT & TMS Media Server NOC (`SRV-001`) | `70, 72, 18, 12` | `140 m²` / — | `technical` (redacted for visitors) |
| `b1_tunnel` | Automated Logistics & Staff Tunnel (`T90`) | `48, 96, 36, 10` | `380 m²` / — | `staff` (redacted for visitors) |

### 6.3 Ground Floor (`EG` — `gf` | Peak Capacity: 2,600 Visitors | 2,100 Cinema Seats)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `gf_vestibule` | Main Entrance & Vestibule | `104, 130, 32, 12` | `360 m²` / `120` | `public` |
| `gf_boxoffice` | Box Office (8 Counters) & 16 Self-Service POS | `84, 130, 18, 12` | `200 m²` / `90` | `public` |
| `gf_foyer` | Transit Foyer Boulevard & Automated Cloakrooms | `84, 112, 72, 16` | `975 m²` / `80` | `public` |
| `gf_micro_1..6` | 6 Decentralized Micro-Zones (`Z1–Z6`, 8–12 guests each) | Along Halls 1–6 | `90 m²` / `60` | `public` |
| `gf_wc_main` | Public Restrooms (M/W/Accessible/Baby Care) | `138, 130, 20, 12` | `240 m²` / `60` | `public` |
| `gf_firstaid` | First-Aid & Paramedic Station | `160, 132, 10, 10` | `55 m²` / `10` | `public` |
| `gf_bar` | CineHouse Bar & Cocktail Lounge | `66, 102, 14, 8` | `60 m²` / `35` | `public` |
| `gf_restaurant` | Full-Service Restaurant | `66, 112, 16, 10` | `90 m²` / `45` | `public` |
| `gf_lounge_yellow` | Event Lounge with Yellow Stage | `66, 124, 14, 8` | `55 m²` / `30` | `public` |
| `gf_prep_kitchen` | Prep Kitchen (`EG` — Zero Storage) | `84, 100, 16, 10` | `60 m²` / — | `staff` (redacted for visitors) |
| `gf_concessions` | Main Concessions | `106, 100, 28, 10` | `280 m²` / `75` | `public` |
| `gf_fanshop` | Merchandise & Fan Shop | `138, 100, 16, 10` | `140 m²` / `35` | `public` |
| `gf_arcade` | Expanded Arcade & VR Zone | `156, 100, 26, 12` | `260 m²` / `45` | `public` |
| `gf_hall_1` | **Hall 1 — Red / IMAX Laser GT** | `66, 66, 32, 26` | `680 m²` / `550` seats | `public` |
| `gf_hall_2` | **Hall 2 — Blue** | `102, 66, 26, 24` | `510 m²` / `400` seats | `public` |
| `gf_hall_3` | **Hall 3 — Green** | `132, 66, 24, 24` | `450 m²` / `350` seats | `public` |
| `gf_hall_4` | **Hall 4 — Multiplex Auditorium** | `160, 66, 24, 9` | `350 m²` / `270` seats | `public` |
| `gf_hall_5` | **Hall 5 — Multiplex Auditorium** | `160, 76, 24, 9` | `350 m²` / `265` seats | `public` |
| `gf_hall_6` | **Hall 6 — Multiplex Auditorium** | `160, 86, 24, 10` | `350 m²` / `265` seats | `public` |
| `gf_dcp_1..6` | Local DCP Projection Booths (`EG`) | Rear of Halls 1–6 | `110 m²` / — | `technical` (redacted for visitors) |

### 6.4 1st Floor (`1. OG` — `f1` | Peak Capacity: 2,200 Visitors | 1,680 Cinema Seats)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `f1_foyer` | Upper Foyer Gallery | `84, 112, 72, 16` | `640 m²` / `220` | `public` |
| `f1_fb` | F&B Satellite Counters | `106, 100, 32, 10` | `180 m²` / `140` | `public` |
| `f1_wc` | Public Restrooms (`1. OG`) | `138, 130, 20, 12` | `200 m²` / `60` | `public` |
| `f1_skybridge` | Pedestrian Skybridge to East Garage `L1` | `186, 105, 6, 7` | `42 m²` / Transit | `public` |
| `f1_hall_7..12` | **Halls 7–12** (`6 × 280 seats` individual auditoria) | Main Wing (`1. OG`) | `2,520 m²` / `1,680` seats | `public` |
| `f1_dcp_7..12` | Local DCP Projection Booths (`1. OG`) | Rear of Halls 7–12 | `105 m²` / — | `technical` (redacted for visitors) |

### 6.5 2nd Floor (`2. OG` — `f2` | Peak Capacity: 1,800 Visitors | 1,770 Cinema Seats)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `f2_foyer_fb_wc` | Upper Foyer, Concessions & Restrooms (`2. OG`) | `84, 100, 74, 30` | `760 m²` / `230` | `public` |
| `f2_hall_13..16` | **Halls 13–16** (`4 × 260 seats` individual auditoria) | Main Wing (`2. OG`) | `1,600 m²` / `1,040` seats | `public` |
| `f2_hall_violet` | **Hall Violet — IMAX 2D/3D** | `66, 66, 36, 26` | `540 m²` / `380` seats | `public` |
| `f2_hall_emerald` | **Hall Emerald — Premiere Auditorium** | `106, 66, 34, 26` | `500 m²` / `350` seats | `public` |
| `f2_dcp` | Local DCP Projection Booths (`2. OG`) | Rear of `2. OG` Halls | `100 m²` / — | `technical` (redacted for visitors) |

### 6.6 3rd Floor (`3. OG` — `f3` | Peak Capacity: 900 VIP & Member Guests | 350 Cinema Seats)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `f3_member_club` | **Separated Member Club** (Lounge `240 m²` + **Club Hall A `80 seats`** + **Club Hall B `80 seats`**) | West/North Wing (`3. OG`) | `580 m²` / `220` guests (`160` seats) | `vip` |
| `f3_luxury_ruby` | **Luxury Lounge Ruby** (Acoustically Decoupled) | East Luxury Wing (`3. OG`) | `140 m²` / `52` seats | `vip` |
| `f3_luxury_sapphire` | **Luxury Lounge Sapphire** (Acoustically Decoupled) | East Luxury Wing (`3. OG`) | `140 m²` / `52` seats | `vip` |
| `f3_luxury_onyx` | **Luxury Lounge Onyx** (Acoustically Decoupled) | East Luxury Wing (`3. OG`) | `135 m²` / `50` seats | `vip` |
| `f3_luxury_champagne` | **Luxury Lounge Champagne** (Acoustically Decoupled) | East Luxury Wing (`3. OG`) | `110 m²` / `36` seats | `vip` |
| `f3_vip_sky` | **VIP Sky Lounge & Rooftop Terrace** | South/Central (`3. OG`) | `820 m²` / `490` guests | `vip` |
| `f3_vip_dcp` | VIP & Member Club DCP Projection Booths | Rear of `3. OG` Halls | `75 m²` / — | `technical` (redacted for visitors) |

---

## 7. Safety, Fire Protection, Security Layers & Accessibility (`MVStättV` & `DIN 18040`)

### 7.1 Statutory Escape Width Calculations (`§ 7 MVStättV`)
| Sector | Simultaneous Capacity | Statutory Ratio (`§ 7 MVStättV`) | Minimum Required Width | Planned Structural Provision |
|---|---|---|---|---|
| **Main Cinema Building (`EG`–`3. OG`)** | `7,500` visitors | `1.20 m` per `200` persons | **`45.0 m`** | 10 `F90` stairwells (`2.40 m`) + 14 ground exits (`2.40 m`) = **`48.0 m`** |
| **Outdoor Arena & CINEHAUS Cinema Park** | `5,000` visitors | `1.20 m` per `600` persons | **`10.0 m`** | 6 perimeter emergency gates (`2.40 m` clear each) = **`14.4 m`** |
| **Combined Site Total** | **`12,500` visitors** | Combined peak evacuation | **`55.0 m`** | **`62.4 m`** total clear exit width (`<= 30 m` max escape distance) |

### 7.2 Employee-Only Security Layers (`employee_map.php` Exclusive)
In `visitor_map.php`, all four security layers, coordinates, and toggle checkboxes are **stripped server-side**. In `employee_map.php`, each layer is individually toggleable:
1. **Access Control Gates (`gate`):** `gate_west` (`28, 162`), `gate_zob` (`125, 162`), and `gate_east` (`215, 162`).
2. **Acoustic, Light & `T90` Fire Locks (`lock`):** Double-door acoustic/light traps ($D_w \ge 65\text{ dB}$) at all 22 auditoria/lounges plus badge-controlled `T90` fire locks along the `UG -1` logistics tunnel and `P-B1` staff garage.
3. **Vertical Cores (`core`):** 10 `F90` stairwells + 6 public `DIN 18040` elevators + 2 freight lifts in Main Building; 4 `F90` stairwells + 4 elevators in East Garage; 4 `F90` stairwells + 2 passenger + 2 freight lifts in West Operations.
4. **Escape & `DIN 14090` Fire Routes (`escape`):** Maximum `30 m` travel distance to protected exits, continuous `DIN 14090` fire service perimeter, and direct evacuation routes to the `>= 2,500 m²` Assembly Zone inside **CINEHAUS Cinema Park**.

### 7.3 Barrier-Free Accessibility (`DIN 18040`)
* Step-free tactile guidance paths from the RMV underpass, ZOB bus islands, Taxi/Kiss & Ride canopy, 35 `DIS` bays, and garage elevators.
* **65+ dedicated wheelchair & companion spaces** (`>= 1%` of 5,900 indoor seats) plus step-free viewing decks at the Open-Air Arena.

---

## 8. Interactive 2D Map UI/UX & Technical Specification (`visitor_map.php` & `employee_map.php`)

### 8.1 UI/UX Design Principles (Clean, Full-Canvas & Zero-Overlap)
* **Full-Canvas Architecture View:** Maximized interactive SVG map viewport (`viewBox="0 0 250 180"`) with smooth mouse-drag panning, scroll-wheel/button zooming (`40 m` to `250 m` viewport width), and a **collapsible right-hand Detail Inspector sidebar** so the map remains uncluttered.
* **Strict Floor Isolation (No Cluttered Stack):** Selecting a floor (`EG & Site`, `1. OG`, `2. OG`, `3. OG VIP`, `UG -1`, or `UG -2/-3`) displays only the active building floor while keeping exterior site infrastructure (Kinogasse 1, ZOB, Taxi Stand, RMV Link, Parking Hubs, Open-Air Arena, CINEHAUS Cinema Park, Play Garden, and HGV Apron) clearly legible.
* **Collision-Free Semantic Zoom (Level-of-Detail Control):**
  * **Macro View (`viewportWidth > 140 m`):** Shows building footprints, major zones, primary labels, and transit links without text overlap.
  * **Meso View (`80 m < viewportWidth <= 140 m`):** Reveals all room names, seat counts, doors, elevators, `DIS`/`EV`/`VIP` zones, and tactile routes.
  * **Micro View (`viewportWidth <= 80 m`):** Renders individual parking stalls (garage bays, `DIS`, `EV`, `VIP`, staff stalls), HGV loading bays, bus bays, taxi bays, playground equipment, and auditorium seating/wheelchair grids.
* **Strict Role Separation:**
  * **Visitor Mode (`visitor_map.php`):** Underground technical/staff floors are hidden; internal back-of-house rooms on `EG`–`3. OG` render as solid black **`EMPLOYEE ONLY`** blocks with zero click events and zero DOM metadata (`data-*`, `title`, `aria-label` omitted).
  * **Employee Mode (`employee_map.php`):** Unlocks `UG -1` and `UG -2/-3`, full warehouse/admin/DCP/NOC room inspection, live room search, and the 4 toggleable security layers (`gate`, `lock`, `core`, `escape`).
* **Zero-Animation Policy:** `transition: none !important; animation: none !important;` for crisp, instant architectural inspection.

---

## 9. Database Schema & Stall Coordinate Specification (`parking_spaces`)

```sql
CREATE TABLE parking_spaces (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zone VARCHAR(16) NOT NULL,               -- 'L1'..'L5', 'V-UG1', 'V-UG2', 'DIS', 'EV', 'VIP', 'P-B1'..'P-B3', 'MC'
    space_number VARCHAR(16) NOT NULL,       -- e.g. 'DIS-01', 'EV-04', 'VIP-12', 'L1-045', 'PB1-001'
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

### Sample Micro-Zoom Stall Coordinates (`250 m × 180 m` Grid)
```json
[
  { "zone": "DIS", "space_number": "DIS-01", "level": 0, "space_type": "disabled", "hourly_rate": 0.00, "map_coordinates_json": { "x": 192.0, "y": 146.0, "w": 3.5, "h": 5.0, "tactile_target": "gf_vestibule" } },
  { "zone": "EV", "space_number": "EV-01", "level": 0, "space_type": "ev", "hourly_rate": 3.00, "map_coordinates_json": { "x": 202.0, "y": 146.0, "w": 2.5, "h": 5.0, "charger_kw": 150 } },
  { "zone": "VIP", "space_number": "VIP-01", "level": 0, "space_type": "vip", "hourly_rate": 0.00, "map_coordinates_json": { "x": 212.0, "y": 146.0, "w": 3.0, "h": 5.5, "elevator_core": "core_m3" } },
  { "zone": "L1", "space_number": "L1-001", "level": 1, "space_type": "standard", "hourly_rate": 2.50, "map_coordinates_json": { "x": 194.0, "y": 68.0, "w": 2.5, "h": 5.0 } },
  { "zone": "P-B1", "space_number": "PB1-001", "level": -1, "space_type": "staff", "hourly_rate": 0.00, "map_coordinates_json": { "x": 10.0, "y": 120.0, "w": 2.5, "h": 5.0, "access_required": "employee" } }
]
```
