# CINEHAUS Frankfurt — Complete Master Plan, Architecture, Dual-Mode 2D Map & Technical Specification (v7.0 — Unified English Edition)

> **Location:** Kinogasse 1, 60311 Frankfurt am Main (Innenstadt / Urban Mega-Plot)  
> **Plot Footprint:** **45,000 m² (4.5 Hectares)** — `250 m × 180 m` (`1 SVG unit = 1 metre`, `viewBox="0 0 250 180"`)  
> **Target Platforms:** **Responsive Website** (`visitor_map.php`), **Indoor Touch Display / Kiosk Steles** (`kiosk_map.php` — `1080×1920` Portrait & `1920×1080` Landscape), and **Employee Operations & Security Map** (`employee_map.php`)  
> **Total Design Capacity:** **12,500 Simultaneous Visitors** (**7,500 Indoor** across 22 Auditoria, Foyers, Gastronomy & VIP Lounges + **5,000 Outdoor** across Open-Air Arena, CINEHAUS Cinema Park & Children's Play Garden) + **320+ Total Staff** (~185 simultaneous on-site shift staff)  
> **Regulatory & Accessibility Standards:** `MVStättV` (German Model Ordinance on Places of Assembly), `DIN 18040` (Barrier-Free Construction & Two-Senses Principle), `DIN 14090` (Fire Service Access & Staging Areas), `TA Lärm` (Noise Abatement), `VDI 6000`, `ASR A2.3`

---

## Table of Contents
1. [Master Site Zoning & Urban Scaling (4.5 ha / 250 m × 180 m)](#1-master-site-zoning--urban-scaling-45-ha--250-m--180-m)
2. [Traffic Infrastructure, Access Gates, RMV Public Transit & Taxi Hub](#2-traffic-infrastructure-access-gates-rmv-public-transit--taxi-hub)
3. [Parking Garage, Underground Decks & Micro-Mobility Management](#3-parking-garage-underground-decks--micro-mobility-management)
4. [West Operations Wing: Administration, Automated Warehouse & Logistics](#4-west-operations-wing-administration-automated-warehouse--logistics)
5. [Northern Outdoor Band: Open-Air Arena, CINEHAUS Cinema Park & Play Garden](#5-northern-outdoor-band-open-air-arena-cinehaus-cinema-park--play-garden)
6. [Central Main Cinema Building: Complete Room Catalogue (`UG -3` to `3. OG`)](#6-central-main-cinema-building-complete-room-catalogue-ug--3-to-3-og)
7. [Vertical Circulation: Elevators & `F90` Stairwells (`DIN 18040`)](#7-vertical-circulation-elevators--f90-stairwells-din-18040)
8. [Safety, Fire Protection, Escape Routes & Assembly Points (`MVStättV` / `DIN 14090`)](#8-safety-fire-protection-escape-routes--assembly-points-mvstättv--din-14090)
9. [Dual-Mode 2D Map Architecture: Dedicated Visitor/Touch Views vs. Employee Operations Views](#9-dual-mode-2d-map-architecture-dedicated-visitortouch-views-vs-employee-operations-views)
10. [Interactive Zone Inspector & Live Operations Data Model](#10-interactive-zone-inspector--live-operations-data-model)
11. [Database Schema & Stall Coordinate Specification (`parking_spaces`, `kiosk_terminals`)](#11-database-schema--stall-coordinate-specification-parking_spaces-kiosk_terminals)

---

## 1. Master Site Zoning & Urban Scaling (4.5 ha / 250 m × 180 m)

Scaled down by ~70.7% in land footprint from a greenfield `15.36 ha` (`480 m × 320 m`) concept to fit an inner-city **4.5 ha (`45,000 m²`) urban mega-plot at Kinogasse 1, 60311 Frankfurt am Main**, the master plan preserves every functional zone, room type, safety standard (`MVStättV` & `DIN 18040`), and separated interactive map architecture (`visitor_map.php` / `kiosk_map.php` vs. `employee_map.php`). Surface parking is consolidated into a 5-storey above-ground garage plus underground decks, outdoor event spaces are acoustically shielded along the northern band, and the Main Cinema Complex spans seven vertical levels (`UG -3` through `3. OG`).

| Master Band / Sector | Y-Range (m) | X-Range (m) | Footprint (`m²`) | Core Functions & Capacity |
|---|---|---|---|---|
| **Northern Green & Event Band** | `y: 0 – 58 m` | `x: 0 – 250 m` | `14,500 m²` | Open-Air Arena (`3,800 cap.`), Outdoor F&B/WC Hub, **CINEHAUS Cinema Park & Assembly Zone** (`800 cap.`), Children's Play Garden (`400 cap.`) |
| **West Operations & Logistics Wing** | `y: 64 – 156 m` | `x: 8 – 56 m` | `4,416 m²` | 5-Storey Administration Building, Automated Warehouse & 3 HGV Loading Docks + Apron, Staff Underground Garage (`P-B1..P-B3`, `210 spaces`) |
| **Central Main Cinema Complex** | `y: 64 – 142 m` | `x: 62 – 186 m` | `9,672 m²` | Main Building (`UG -3` to `3. OG`), 22 Auditoria (`5,900 seats`), Foyers, Gastronomy, VIP/Member Club (`7,500 indoor cap.`) |
| **Taxi, Kiss & Ride & Recessed Bus Hub (`ZOB`)** | `y: 146 – 162 m` | `x: 62 – 162 m` | `1,600 m²` | Covered Taxi Stand & Kiss & Ride Drop-Off (`6 bays`) + Recessed Sawtooth Bus & Shuttle Hub (`8 bays`) |
| **East Visitor Mobility & RMV Transit Hub** | `y: 64 – 156 m` | `x: 192 – 244 m` | `4,784 m²` | 5-Storey Visitor Garage (`L1–L5`, `680 spaces`) + `V-UG1..2` (`240 spaces`), `DIS`/`EV`/`VIP`/`MC` bays, `420` Bike Racks, RMV S-/U-Bahn Underpass |
| **Southern Arterial (`Kinogasse 1`)** | `y: 162 – 180 m` | `x: 0 – 250 m` | `4,500 m²` | Two-lane urban arterial, pedestrian sidewalks, `DIN 14090` fire perimeter access, and 3 controlled access gates |

---

## 2. Traffic Infrastructure, Access Gates, RMV Public Transit & Taxi Hub

### 2.1 Urban Modal Split Concept (12,500 Visitors + 320+ Staff)
Located in central Frankfurt (`60311`) adjacent to major **RMV S-Bahn, U-Bahn, and tram corridors**, the mobility strategy prioritizes rail transit and structured parking:
* **RMV Rail, S-Bahn, U-Bahn & Tram (~68% / ~8,500 visitors):** Direct step-free pedestrian underpass connecting the East Mobility Hub (`x: 230–244, y: 64–156`) to rapid transit platforms (`<= 3 min` walk).
* **Coaches & Event Shuttles (~10% / ~1,250 visitors):** 8 recessed sawtooth bus bays (`ZOB`) off Kinogasse handling 40+ buses/hour.
* **Private Cars, Taxis & Ride-Share (~15% / ~1,875 visitors):** 1,000 structured visitor parking spaces (`2.5–3.0 persons/car`) plus a dedicated covered Taxi Stand and Kiss & Ride drop-off lane directly in front of the main entrance.
* **Bicycle, E-Scooter & Walking (~7% / ~875 visitors):** 420 covered double-tier bicycle racks and micro-mobility docks.

### 2.2 Roads, Gates, Public Transit & Fire Perimeter Elements
| Element | Coordinates (`x, y, w, h`) | Specifications & Operational Rules |
|---|---|---|
| **Kinogasse 1 (South Arterial)** | `0, 162, 250, 18` | Two-lane urban road with lane markings, pedestrian sidewalks, and signalized turn pockets. |
| **Gate West (`gate_west`)** | `x: 28, y: 162` | Controlled operations gate for HGVs/delivery trucks (3 loading docks) and staff garage (`P-B1..P-B3`). |
| **Gate ZOB (`gate_zob`)** | `x: 125, y: 162` | Signal-controlled entry/exit for coaches, shuttles, taxis, and Kiss & Ride vehicles. |
| **Gate East (`gate_east`)** | `x: 215, y: 162` | Automated barrier entry/exit for the 5-storey Visitor Garage (`L1–L5`), `V-UG1..2`, and `DIS`/`EV`/`VIP` bays. |
| **Taxi Stand & Kiss & Ride** | `62, 146, 24, 14` | Covered drop-off canopy west of the ZOB and south of the Main Entrance with 6 marked taxi bays. |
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

### 3.2 Standard Stall Dimensions & Semantic Zoom Rendering
* **Standard Stall (`2.50 m × 5.00 m`):** Rendered as aggregated zone blocks with driving lanes at Macro/Meso zoom (`viewportWidth > 80 m`) and as individual stall rectangles with bay numbers at Micro zoom (`viewportWidth <= 80 m`).
* **Accessible Stall (`3.50 m × 5.00 m`, `DIN 18040`):** Always rendered with wheelchair transfer aisles and tactile path connectors to `gf_vestibule`.
* **EV Charging Stall (`2.50 m × 5.00 m`):** Displays charger output (`22 kW` / `150 kW`) and live occupancy (`is_occupied`).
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
| `site_park` | **CINEHAUS Cinema Park & Assembly Zone** | `148, 4, 64, 50` | `3,200 m²` / `800` Visitors | Landscaped cinema park belonging to CINEHAUS with walkways, seating islands, and certified **`>= 2,520 m²` Emergency Assembly Zone** (`0.5 m²/person`) |
| `site_playground` | **Fenced Children's Play Garden** | `216, 8, 26, 42` | `1,092 m²` / `400` Visitors | Perimeter-fenced family play garden with climbing tower, swings, sand play area, shaded parent seating, and safety surfacing |

---

## 6. Central Main Cinema Building: Complete Room Catalogue (`UG -3` to `3. OG`)

**Coordinate Grid:** `x: 62–186 m, y: 64–142 m` (`9,672 m²` footprint per floor) | **Total Indoor Capacity:** **7,500 Visitors** (**5,900 Cinema Seats** across 18 Public Auditoria + 4 VIP/Member Auditoria, plus **1,600 Foyer, Gastronomy, Arcade & Lounge Guests**).

### 6.1 Basements `UG -3` & `UG -2` (`Technical Plant & Lower Garages` — Employee Only)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `b2_hvac` | Central HVAC & Chiller Plant (`HVAC-001`) | `70, 72, 22, 14` | `210 m²` / — | `technical` (hidden in visitor mode) |
| `b2_elr` | Medium-Voltage Switchgear & UPS (`ELR-001`) | `96, 72, 18, 12` | `160 m²` / — | `technical` (hidden in visitor mode) |
| `b2_str` | Technical & MEP Spare Parts Storage (`STR-002`) | `118, 72, 16, 10` | `110 m²` / — | `technical` (hidden in visitor mode) |
| `b2_jan` | Central Janitor & Maintenance Workshop (`JAN-001`) | `138, 72, 14, 10` | `80 m²` / — | `staff` (hidden in visitor mode) |

### 6.2 Basement `UG -1` (`Media NOC & Logistics Tunnel` — Employee Only)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `b1_srv` | Central IT & TMS Media Server NOC (`SRV-001`) | `70, 72, 18, 12` | `140 m²` / — | `technical` (hidden in visitor mode) |
| `b1_tunnel` | Automated Logistics & Staff Tunnel (`T90`) | `48, 96, 36, 10` | `380 m²` / — | `staff` (hidden in visitor mode) |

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
| `gf_prep_kitchen` | Prep Kitchen (`EG` — Zero Storage) | `84, 100, 16, 10` | `60 m²` / — | `staff` (`EMPLOYEE ONLY` block for visitors) |
| `gf_concessions` | Main Concessions | `106, 100, 28, 10` | `280 m²` / `75` | `public` |
| `gf_fanshop` | Merchandise & Fan Shop | `138, 100, 16, 10` | `140 m²` / `35` | `public` |
| `gf_arcade` | Expanded Arcade & VR Zone | `156, 100, 26, 12` | `260 m²` / `45` | `public` |
| `gf_hall_1` | **Hall 1 — Red / IMAX Laser GT** | `66, 66, 32, 26` | `680 m²` / `550` seats | `public` |
| `gf_hall_2` | **Hall 2 — Blue** | `102, 66, 26, 24` | `510 m²` / `400` seats | `public` |
| `gf_hall_3` | **Hall 3 — Green** | `132, 66, 24, 24` | `450 m²` / `350` seats | `public` |
| `gf_hall_4` | **Hall 4 — Multiplex Auditorium** | `160, 66, 24, 9` | `350 m²` / `270` seats | `public` |
| `gf_hall_5` | **Hall 5 — Multiplex Auditorium** | `160, 76, 24, 9` | `350 m²` / `265` seats | `public` |
| `gf_hall_6` | **Hall 6 — Multiplex Auditorium** | `160, 86, 24, 10` | `350 m²` / `265` seats | `public` |
| `gf_dcp_1..6` | Local DCP Projection Booths (`EG`) | Rear of Halls 1–6 | `110 m²` / — | `technical` (`EMPLOYEE ONLY` block for visitors) |

### 6.4 1st Floor (`1. OG` — `f1` | Peak Capacity: 2,200 Visitors | 1,680 Cinema Seats)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `f1_foyer` | Upper Foyer Gallery | `84, 112, 72, 16` | `640 m²` / `220` | `public` |
| `f1_fb` | F&B Satellite Counters | `106, 100, 32, 10` | `180 m²` / `140` | `public` |
| `f1_wc` | Public Restrooms (`1. OG`) | `138, 130, 20, 12` | `200 m²` / `60` | `public` |
| `f1_skybridge` | Pedestrian Skybridge to East Garage `L1` | `186, 105, 6, 7` | `42 m²` / Transit | `public` |
| `f1_hall_7..12` | **Halls 7–12** (`6 × 280 seats` individual auditoria) | Main Wing (`1. OG`) | `2,520 m²` / `1,680` seats | `public` |
| `f1_dcp_7..12` | Local DCP Projection Booths (`1. OG`) | Rear of Halls 7–12 | `105 m²` / — | `technical` (`EMPLOYEE ONLY` block for visitors) |

### 6.5 2nd Floor (`2. OG` — `f2` | Peak Capacity: 1,800 Visitors | 1,770 Cinema Seats)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `f2_foyer_fb_wc` | Upper Foyer, Concessions & Restrooms (`2. OG`) | `84, 100, 74, 30` | `760 m²` / `230` | `public` |
| `f2_hall_13..16` | **Halls 13–16** (`4 × 260 seats` individual auditoria) | Main Wing (`2. OG`) | `1,600 m²` / `1,040` seats | `public` |
| `f2_hall_violet` | **Hall Violet — IMAX 2D/3D** | `66, 66, 36, 26` | `540 m²` / `380` seats | `public` |
| `f2_hall_emerald` | **Hall Emerald — Premiere Auditorium** | `106, 66, 34, 26` | `500 m²` / `350` seats | `public` |
| `f2_dcp` | Local DCP Projection Booths (`2. OG`) | Rear of `2. OG` Halls | `100 m²` / — | `technical` (`EMPLOYEE ONLY` block for visitors) |

### 6.6 3rd Floor (`3. OG` — `f3` | Peak Capacity: 900 VIP & Member Guests | 350 Cinema Seats)
| Room ID | Room / Zone Name | Coords (`x, y, w, h`) | Area / Capacity | Access Mode |
|---|---|---|---|---|
| `f3_member_club` | **Separated Member Club** (Lounge `240 m²` + **Club Hall A `80 seats`** + **Club Hall B `80 seats`**) | West/North Wing (`3. OG`) | `580 m²` / `220` guests (`160` seats) | `vip` |
| `f3_luxury_ruby` | **Luxury Lounge Ruby** (Acoustically Decoupled) | East Luxury Wing (`3. OG`) | `140 m²` / `52` seats | `vip` |
| `f3_luxury_sapphire` | **Luxury Lounge Sapphire** (Acoustically Decoupled) | East Luxury Wing (`3. OG`) | `140 m²` / `52` seats | `vip` |
| `f3_luxury_onyx` | **Luxury Lounge Onyx** (Acoustically Decoupled) | East Luxury Wing (`3. OG`) | `135 m²` / `50` seats | `vip` |
| `f3_luxury_champagne` | **Luxury Lounge Champagne** (Acoustically Decoupled) | East Luxury Wing (`3. OG`) | `110 m²` / `36` seats | `vip` |
| `f3_vip_sky` | **VIP Sky Lounge & Rooftop Terrace** | South/Central (`3. OG`) | `820 m²` / `490` guests | `vip` |
| `f3_vip_dcp` | VIP & Member Club DCP Projection Booths | Rear of `3. OG` Halls | `75 m²` / — | `technical` (`EMPLOYEE ONLY` block for visitors) |

---

## 7. Vertical Circulation: Elevators & `F90` Stairwells (`DIN 18040`)

All **18 elevators** and **18 `F90` safety stairwells** are mapped across floors. In Visitor & Touch Kiosk views, the **12 public/VIP elevators** and **14 public stairwells** power step-free multi-floor routing (`DIN 18040`). In Employee mode, all **18 elevators** (including heavy freight lifts) and **18 `F90` stairwells** are inspectable and toggleable via the `core` security layer.

### 7.1 Complete Elevator Directory (18 Elevator Units)
| Elevator ID | Type & Rated Load / Capacity | Building / Sector | Coordinates (`x, y`) | Served Levels | Access |
|---|---|---|---|---|---|
| `elev_main_1` | **Public Panorama Lift 1** (`DIN 18040`, 21 pers.) | Main Building South-West | `80, 128` | `EG` to `3. OG` | `public` |
| `elev_main_2` | **Public Panorama Lift 2** (`DIN 18040`, 21 pers.) | Main Building South-West | `80, 132` | `EG` to `3. OG` | `public` |
| `elev_main_3` | **Public Foyer Elevator 3** (`DIN 18040`, 21 pers.) | Main Building South-East | `156, 128` | `EG` to `3. OG` | `public` |
| `elev_main_4` | **Public Foyer Elevator 4** (`DIN 18040`, 21 pers.) | Main Building South-East | `156, 132` | `EG` to `3. OG` | `public` |
| `elev_vip_1` | **VIP & Member Club Elevator 1** (Badge/QR Access) | Main Building East Core | `182, 114` | `EG` to `3. OG` | `vip` |
| `elev_vip_2` | **VIP & Member Club Elevator 2** (Badge/QR Access) | Main Building East Core | `182, 118` | `EG` to `3. OG` | `vip` |
| `elev_freight_1` | **Heavy Gastronomy & Goods Lift 1** (`2,500 kg`, `T90`) | Main Building North-West | `64, 96` | `UG -3` to `3. OG` | `staff` |
| `elev_freight_2` | **Technical & Event Freight Lift 2** (`2,500 kg`, `T90`) | Main Building North-Ost | `182, 96` | `UG -3` to `3. OG` | `staff` |
| `elev_pg_1` | **Visitor Garage Elevator 1** (`DIN 18040`, 16 pers.) | East Garage South-West | `194, 140` | `V-UG2` to `L5` | `public` |
| `elev_pg_2` | **Visitor Garage Elevator 2** (`DIN 18040`, 16 pers.) | East Garage South-West | `198, 140` | `V-UG2` to `L5` | `public` |
| `elev_pg_3` | **Visitor Garage Elevator 3** (`DIN 18040`, 16 pers.) | East Garage North-West | `194, 68` | `V-UG2` to `L5` | `public` |
| `elev_pg_4` | **Visitor Garage Elevator 4** (`DIN 18040`, 16 pers.) | East Garage North-West | `198, 68` | `V-UG2` to `L5` | `public` |
| `elev_rmv_1` | **RMV S-/U-Bahn High-Capacity Lift 1** (`DIN 18040`) | East RMV Link South | `234, 142` | `RMV Platform` ↔ `EG` | `public` |
| `elev_rmv_2` | **RMV S-/U-Bahn High-Capacity Lift 2** (`DIN 18040`) | East RMV Link North | `234, 72` | `RMV Platform` ↔ `EG` | `public` |
| `elev_adm_1` | **Administration Passenger Lift 1** (`DIN 18040`) | West Admin Building | `34, 92` | `UG -1` to `3. OG` | `staff` |
| `elev_adm_2` | **Admin & Staff Garage Lift 2** (`T90`) | West Admin / Garage | `52, 92` | `P-B3` to `3. OG` | `staff` |
| `elev_wh_1` | **Warehouse Heavy Goods Lift 1** (`4,000 kg`) | West Warehouse South | `10, 110` | `UG -1` to `EG` | `staff` |
| `elev_wh_2` | **Warehouse Heavy Goods Lift 2** (`4,000 kg`) | West Warehouse North | `10, 70` | `UG -1` to `EG` | `staff` |

### 7.2 Complete Stairwell Directory (18 `F90` Fire-Rated Stairwells)
| Stairwell ID | Designation & Clear Width | Building / Sector | Coordinates (`x, y`) | Served Levels | Primary Function |
|---|---|---|---|---|---|
| `stair_m1` | **Main Foyer Stairwell 1** (`2.40 m`, `F90`) | Main Building South-West | `84, 126` | `EG` to `3. OG` | Public circulation & escape |
| `stair_m2` | **Main Foyer Stairwell 2** (`2.40 m`, `F90`) | Main Building South-East | `152, 126` | `EG` to `3. OG` | Public circulation & escape |
| `stair_m3` | **Safety Stairwell North-West 3** (`2.40 m`, `F90`) | Main Building North-West | `64, 66` | `UG -3` to `3. OG` | North exit & MEP access |
| `stair_m4` | **Safety Stairwell North-Center 4** (`2.40 m`, `F90`) | Main Building North-Center | `100, 66` | `UG -3` to `3. OG` | Escape Halls 1–2 / Upper floors |
| `stair_m5` | **Safety Stairwell North-East 5** (`2.40 m`, `F90`) | Main Building North-East | `130, 66` | `UG -3` to `3. OG` | Escape Halls 2–3 / Upper floors |
| `stair_m6` | **Safety Stairwell East-North 6** (`2.40 m`, `F90`) | Main Building East-North | `184, 66` | `UG -3` to `3. OG` | Escape Halls 4–6 & VIP wing |
| `stair_m7` | **Safety Stairwell East-Center 7** (`2.40 m`, `F90`) | Main Building East-Center | `184, 102` | `UG -3` to `3. OG` | Skybridge link & escape |
| `stair_m8` | **Safety Stairwell East-South 8** (`2.40 m`, `F90`) | Main Building East-South | `184, 136` | `UG -3` to `3. OG` | South-East emergency exit |
| `stair_m9` | **Safety Stairwell West-Center 9** (`2.40 m`, `F90`) | Main Building West-Center | `64, 102` | `UG -3` to `3. OG` | Gastronomy & auditorium escape |
| `stair_m10` | **Safety Stairwell West-South 10** (`2.40 m`, `F90`) | Main Building West-South | `64, 136` | `UG -3` to `3. OG` | South-West emergency exit |
| `stair_pg1` | **Visitor Garage Stairwell South-West** (`F90`) | East Garage | `192, 142` | `V-UG2` to `L5` | Garage circulation & escape |
| `stair_pg2` | **Visitor Garage Stairwell North-West** (`F90`) | East Garage | `192, 64` | `V-UG2` to `L5` | Garage circulation & escape |
| `stair_pg3` | **Visitor Garage Stairwell North-East** (`F90`) | East Garage | `226, 64` | `V-UG2` to `L5` | Garage escape & RMV link |
| `stair_pg4` | **Visitor Garage Stairwell South-East** (`F90`) | East Garage | `226, 142` | `V-UG2` to `L5` | South-East garage escape |
| `stair_adm1` | **Admin Stairwell North** (`F90`) | West Admin | `32, 66` | `UG -1` to `3. OG` | Admin & BMS Control Room |
| `stair_adm2` | **Admin & Staff Garage Stairwell South** (`F90`) | West Admin | `54, 92` | `P-B3` to `3. OG` | Staff garage & admin link |
| `stair_wh1` | **Warehouse Escape Stairwell North** (`F90`) | West Warehouse | `8, 66` | `UG -1` to `EG` | Warehouse & cold vault escape |
| `stair_pg_w` | **Staff Garage Escape Stairwell South-West** (`F90`) | West Garage | `8, 154` | `P-B3` to `EG` | Staff underground garage exit |

---

## 8. Safety, Fire Protection, Escape Routes & Assembly Points (`MVStättV` / `DIN 14090`)

> **Data Scope:** Escape routes, assembly points, security gates, locks, and safety stairwells contain strictly objective architectural, structural, and fire-safety data (`MVStättV`, `DIN 14090`, `DIN 18040`, `ASR A2.3`).

### 8.1 Statutory Escape Width Calculations (`§ 7 MVStättV` — 12,500 Total Capacity)
| Sector | Simultaneous Capacity | Statutory Ratio (`§ 7 MVStättV`) | Minimum Required Width | Planned Structural Provision |
|---|---|---|---|---|
| **Main Cinema Building (`EG`–`3. OG`)** | `7,500` visitors | `1.20 m` per `200` persons | **`45.0 m`** | 10 `F90` stairwells (`2.40 m`) + 14 ground exits (`2.40 m`) = **`48.0 m`** |
| **Outdoor Arena & CINEHAUS Cinema Park** | `5,000` visitors | `1.20 m` per `600` persons | **`10.0 m`** | 6 perimeter emergency gates (`2.40 m` clear each) = **`14.4 m`** |
| **Combined Site Total** | **`12,500` visitors** | Combined peak evacuation | **`55.0 m`** | **`62.4 m`** total clear exit width (`<= 30 m` max travel distance) |

### 8.2 Structural Escape Route Axes (`escape_routes`)
| Route ID | Designation & Path | Coordinate Polyline (`x,y`) | Clear Width | Target Assembly Point |
|---|---|---|---|---|
| `esc_main_south` | **Main South Escape Axis (Foyer → South Plaza)** | `120,115 -> 120,142 -> 120,145` | `9.60 m` (4 × `2.40 m`) | `asm_south_plaza` |
| `esc_main_north` | **Main North Escape Axis (Halls 1–3 → North Promenade → Park)** | `100,66 -> 100,60 -> 175,60 -> 175,45` | `7.20 m` (3 × `2.40 m`) | `asm_cinema_park` |
| `esc_main_west` | **West Escape Axis (Hall 1 / Gastro → West Promenade → Park)** | `62,105 -> 59,105 -> 59,58 -> 155,58` | `4.80 m` (2 × `2.40 m`) | `asm_cinema_park` |
| `esc_main_east` | **East Escape Axis (Halls 4–6 / VIP → East Promenade → Park)** | `186,95 -> 189,95 -> 189,58 -> 180,45` | `7.20 m` (3 × `2.40 m`) | `asm_cinema_park` |
| `esc_arena_east` | **Arena East Evacuation Axis → CINEHAUS Cinema Park** | `118,28 -> 148,28 -> 170,28` | `7.20 m` (3 gates × `2.40 m`) | `asm_cinema_park` |
| `esc_arena_north` | **Arena North Emergency Gates (`gate_n1..n3`)** | `30,4 -> 30,0` / `75,4 -> 75,0` / `110,4 -> 110,0` | `7.20 m` (3 gates × `2.40 m`) | Public North Perimeter / Park |
| `esc_west_ops` | **West Operations Escape Axis (Warehouse / Admin / Garage)** | `32,66 -> 32,60 -> 150,60` | `4.80 m` (2 × `2.40 m`) | `asm_cinema_park` |

### 8.3 Certified Assembly Points (`assembly_points` — `MVStättV` / `ASR A2.3`)
| Assembly ID | Designation & Location | Coordinates (`x, y, w, h`) | Usable Area (`m²`) | Capacity (at `0.5 m²/pers.`) | Assigned Buildings / Sectors |
|---|---|---|---|---|---|
| `asm_cinema_park` | **Primary Assembly Point 1: CINEHAUS Cinema Park (North-East)** | `152, 8, 56, 45` | **`2,520 m²`** | **`5,040` persons** | Open-Air Arena (`3,800`), Main Building North exits, West Operations Wing |
| `asm_south_plaza` | **Assembly Point 2: South Plaza & Promenade (Kinogasse)** | `64, 142, 120, 4` + `164, 146, 26, 14` | **`1,450 m²`** | **`2,900` persons** | Main Building South exits (`EG`–`3. OG`), Taxi Stand, ZOB forecourt |
| `asm_east_hub` | **Assembly Point 3: East Promenade & Garage Forecourt** | `192, 58, 50, 6` + `230, 64, 14, 80` | **`1,420 m²`** | **`2,840` persons** | Visitor Garage (`L1–L5`, `V-UG1..2`), Main Building East wing |
| `asm_play_garden` | **Assembly Point 4: Play Garden Safe Zone (North-East Corner)** | `216, 8, 26, 42` | **`1,092 m²`** | **`2,184` persons** | Children's Play Garden (`400`), Park visitors (`800`) |
| **Total** | **All Certified Assembly Points** | **4 Assembly Zones** | **`6,482 m²`** | **`12,964` persons** | **Covers 100% of the 12,500 total site capacity** |

---

## 9. Dual-Mode 2D Map Architecture: Dedicated Visitor/Touch Views vs. Employee Operations Views

To prevent visual clutter and maintain strict operational security, the 2D map architecture is split into **two completely separate functional applications** with dedicated sector tabs and level-of-detail rendering:

### 9.1 Visitor Website (`visitor_map.php`) & Indoor Touch Display (`kiosk_map.php`)
* **Strict Back-of-House Redaction:** Underground technical/staff levels (`UG -1`, `UG -2`, `UG -3`) and the West Operations Wing (Warehouse, HGV Apron, Admin Building, Staff Garage) are omitted; internal back-of-house spaces on `EG`–`3. OG` (Prep Kitchen, DCP Projection Booths) render strictly as solid black **`EMPLOYEE ONLY`** blocks with zero click handlers and zero DOM metadata (`data-*`, `title`, `aria-label` stripped server-side).
* **Dedicated Visitor Sector Views (1-Tap Tabs):**
  1. **Full Visitor Overview (`250 m × 180 m`):** Complete public campus overview with transit links, outdoor venues, and main cinema entrance.
  2. **Cinema Interior & Auditoria (`EG`, `1. OG`, `2. OG`, `3. OG VIP & Member Club`):** Detailed auditorium interiors (projection screen lines, tiered seating rows, `DIN 18040` wheelchair positions), 6 decentralized micro-zones (`Z1–Z6`), Entrance Vestibule, 8 Box Office counters + 16 POS terminals, Transit Foyer Boulevard, Cloakrooms, CineHouse Bar, Full-Service Restaurant, Event Lounge with Yellow Stage, Concessions, Fan Shop, Arcade & VR Zone, Public Restrooms, and First-Aid Station.
  3. **Northern Outdoor Experience (`x: 0–250, y: 0–58`):** CINEHAUS Open-Air Arena (`3,800 cap.` with stage/LED wall & tiered seating), Outdoor F&B/WC Pavilion, CINEHAUS Cinema Park (`800 cap.`), and Fenced Children's Play Garden (`400 cap.`).
  4. **Arrival, Parking & RMV Transit (`x: 62–244, y: 64–180`):** 5-Storey Visitor Garage (`L1–L5` & `V-UG1..2` with stall grids & driving lanes), 35 `DIS` wheelchair bays, 25 `EV` chargers (`22/150 kW`), 20 `VIP` bays, 25 `MC` bays, 420 covered bicycle racks, RMV S-/U-Bahn barrier-free underpass, `ZOB` 8 sawtooth bus bays, and 6 covered Taxi/Kiss & Ride bays.
* **Indoor Touch Display (`kiosk_map.php`) Ergonomics (`DIN 18040`):**
  * Supports `1080×1920` Portrait and `1920×1080` Landscape kiosks with multi-touch pinch-to-zoom, `>= 56×56 px` touch targets, fixed **"YOU ARE HERE"** terminal marker (`KIOSK-EG-01`..`KIOSK-3OG-01`), **1-Tap Quick Filters** (*WC, Elevator, Halls, Food & Drink, Exit/RMV*), **Wheelchair-Accessible A-to-B Routing** (via public elevators & `1. OG` Skybridge), **Wheelchair-Height Bottom Dock Toggle** (lowers controls into the lower third of the screen), **QR Code Route Transfer** to visitors' smartphones, `DE`/`EN` language switch, and **60-second idle auto-reset**.

### 9.2 Exclusive Employee Operations & Facility Map (`employee_map.php`)
* **Full Facility Visibility (Authenticated Staff/Management Only):** Unlocks all **38 rooms & operational zones** across all 7 levels (`UG -3` to `3. OG`), including `HVAC-001`, `ELR-001`, `STR-002`, `JAN-001`, `SRV-001` Media NOC, Cold/Freezer/Beverage Vaults, `T90` Logistics Tunnel, Prep Kitchen, all 22 DCP Projection Booths, and the 5-storey Administration Building (`BMS/GLT/BMA` Central Control Room).
* **Dedicated Employee Sector & Floor Views (1-Click Tabs):**
  1. **Full Site Operations Overview (`250 m × 180 m`)**
  2. **West Operations & Logistics Wing (`x: 8–56, y: 64–156`):** Automated Dry Warehouse (`1,450 m²`), `UG -1` Cold/Freezer Vaults (`820 m²`), HGV Apron & 3 Loading Docks, 5-level Admin Building, Staff Garage (`P-B1..P-B3`, `210 spaces`), and `T90` Logistics Tunnel (`380 m²`).
  3. **Central Main Cinema Building (`UG -3/-2`, `UG -1`, `EG`, `1. OG`, `2. OG`, `3. OG`):** Full front-of-house and back-of-house room inspection.
  4. **East Mobility & RMV Hub (`x: 192–244, y: 64–156`):** Garage decks `L1–L5` & `V-UG1..2`, `DIS`/`EV`/`VIP`/`MC` zones, and RMV underpass.
  5. **Northern Outdoor Band (`x: 0–250, y: 0–58`):** Open-Air Arena, Outdoor F&B/WC Hub, CINEHAUS Cinema Park, and Play Garden.
  6. **South Arterial & `ZOB` (`x: 0–250, y: 146–180`):** Kinogasse 1, 3 access control gates, 8 sawtooth bus bays, and 6 Taxi/Kiss & Ride bays.
* **Toggleable Employee Security & Operations Overlays:**
  * `gate`: Access control gates (`gate_west`, `gate_zob`, `gate_east`, North arena gates).
  * `lock`: Double-door acoustic/light locks ($D_w \ge 65\text{ dB}$) and `T90` badge-controlled fire locks.
  * `core`: All **18 elevators** (passenger, VIP, heavy freight) and **18 `F90` stairwells**.
  * `escape`: All **7 structural escape routes** (`62.4 m` total clear width), **4 certified assembly points** (`6,482 m²`), and continuous `DIN 14090` fire service perimeter lanes.

---

## 10. Interactive Zone Inspector & Live Operations Data Model

Selecting any visible room, auditorium, elevator, stairwell, parking zone, or outdoor area populates the **Zone Inspector** with structured, role-appropriate metadata:
* **Header & Badges:** Zone Name, Floor/Level, Category (`Cinema`, `Gastronomy`, `Service`, `VIP`, `Outdoor`, `Mobility`, `Vertical Core`, `Safety`, `Technical`, `Logistics`), and Live Status (`Open`, `Screening Active`, `Available`, `Operational`).
* **Core Metrics:** Area (`m²`), Maximum Capacity (persons/seats), Live Occupancy / Free Spaces, and Accessibility (`DIN 18040` step-free status & wheelchair spaces).
* **Category-Specific Details:**
  * *Auditoria:* Projection & audio system (`IMAX Laser GT`, `Dolby Atmos`, `4K Laser`), current/next showtimes, available seats, wheelchair & companion spots, acoustic lock status.
  * *Gastronomy & Retail:* Opening hours, seating count, menu/dietary highlights, queue status.
  * *Parking & Transit:* Available spaces, hourly rate (`€`), EV charger power (`22 kW` / `150 kW`), RMV transit connection (`<= 3 min`).
  * *Elevators & Stairwells:* Served floors (`UG -3` to `3. OG`), rated load (`kg` / persons), `DIN 18040` / `F90` / `T90` rating.
  * *Escape Routes & Assembly Points:* Clear exit width (`m`), target assembly point, usable area (`m²`), and `MVStättV` capacity (`0.5 m²/person`).
  * *Employee Technical / Logistics Zones:* Equipment ID (`HVAC-001`, `ELR-001`, `SRV-001`), fire compartment class (`F90`/`T90`), temperature zone (chilled/frozen), and badge clearance level.

---

## 11. Database Schema & Stall Coordinate Specification (`parking_spaces`, `kiosk_terminals`)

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

CREATE TABLE kiosk_terminals (
    terminal_id VARCHAR(24) PRIMARY KEY,     -- 'KIOSK-EG-01' .. 'KIOSK-3OG-01'
    floor_key VARCHAR(8) NOT NULL,           -- 'gf', 'f1', 'f2', 'f3'
    pos_x DECIMAL(6,2) NOT NULL,
    pos_y DECIMAL(6,2) NOT NULL,
    orientation ENUM('portrait','landscape') NOT NULL DEFAULT 'portrait',
    label_de VARCHAR(120) NOT NULL,
    label_en VARCHAR(120) NOT NULL,
    is_online TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Sample Micro-Zoom Stall Coordinates (`250 m × 180 m` Grid)
```json
[
  { "zone": "DIS", "space_number": "DIS-01", "level": 0, "space_type": "disabled", "hourly_rate": 0.00, "map_coordinates_json": { "x": 192.0, "y": 146.0, "w": 3.5, "h": 5.0, "tactile_target": "gf_vestibule" } },
  { "zone": "EV", "space_number": "EV-01", "level": 0, "space_type": "ev", "hourly_rate": 3.00, "map_coordinates_json": { "x": 202.0, "y": 146.0, "w": 2.5, "h": 5.0, "charger_kw": 150 } },
  { "zone": "VIP", "space_number": "VIP-01", "level": 0, "space_type": "vip", "hourly_rate": 0.00, "map_coordinates_json": { "x": 212.0, "y": 146.0, "w": 3.0, "h": 5.5, "elevator_core": "elev_vip_1" } },
  { "zone": "L1", "space_number": "L1-001", "level": 1, "space_type": "standard", "hourly_rate": 2.50, "map_coordinates_json": { "x": 194.0, "y": 68.0, "w": 2.5, "h": 5.0 } },
  { "zone": "P-B1", "space_number": "PB1-001", "level": -1, "space_type": "staff", "hourly_rate": 0.00, "map_coordinates_json": { "x": 10.0, "y": 120.0, "w": 2.5, "h": 5.0, "access_required": "employee" } }
]
```
