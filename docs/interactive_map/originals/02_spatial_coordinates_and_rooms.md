# 02 — Spatial Coordinates & Complete Room Catalogue (250 m × 180 m)

> **Coordinate Grid:** `viewBox="0 0 250 180"` (`1 SVG unit = 1 metre` = `45,000 m²` / `4.5 ha`)
> **Capacity:** **12,500 Simultaneous Visitors** (**7,500 Indoor** across 22 Auditoria with `5,900` seats + `1,600` Foyer/Gastro/VIP + **5,000 Outdoor**) + **320+ Staff**.

---

## 1. Master Site Bands (`250 m × 180 m`)

| Band / Sector | X-Range (m) | Y-Range (m) | Footprint (`m²`) | Core Functions & Capacity |
|---|---|---|---|---|
| **Northern Outdoor Band** | `0 – 250` | `0 – 58` | `14,500 m²` | Open-Air Arena (`3,800`), Outdoor F&B/WC, CINEHAUS Cinema Park (`800` + `2,520 m²` Assembly), Play Garden (`400`) |
| **West Operations Wing** | `8 – 56` | `64 – 156` | `4,416 m²` | Automated Warehouse (`1,450 m²`), `UG -1` Cold Vaults (`820 m²`), HGV Apron & 3 Docks, 5-Storey Admin, Staff Garage `P-B1..3` (`210`) |
| **Central Main Cinema** | `62 – 186` | `64 – 142` | `9,672 m²` | `UG -3` to `3. OG` (`7,500` indoor cap., 22 Auditoria = `5,900` seats, Foyers, Gastronomy, VIP/Member Club) |
| **Taxi & Bus Hub (`ZOB`)** | `62 – 162` | `146 – 162` | `1,600 m²` | Covered Taxi & Kiss+Ride (`6 bays`, `62,146,24,14`) + Recessed Sawtooth Bus Hub `ZOB` (`8 bays`, `88,146,74,16`) |
| **East Mobility & RMV** | `192 – 244` | `64 – 156` | `4,784 m²` | 5-Storey Garage `L1–L5` (`680`), `V-UG1..2` (`240`), `DIS` (`35`), `EV` (`25`), `VIP` (`20`), `MC` (`25`), `420` Bikes, RMV Underpass (`230,64,14,92`) |
| **Kinogasse 1 (South)** | `0 – 250` | `162 – 180` | `4,500 m²` | Two-lane urban arterial, sidewalks, `DIN 14090` perimeter access, 3 gates (`x=28`, `x=125`, `x=215`) |

---

## 2. Northern Outdoor Band (`site` — 5,000 Visitors)

| Room ID | Name | Coords (`x, y, w, h`) | Area / Cap. | Access |
|---|---|---|---|---|
| `site_arena` | CINEHAUS Open-Air Arena (Stage West + Tiered Seating) | `8, 4, 110, 50` | `5,500 m²` / `3,800` | `public` |
| `site_outdoor_hub` | Outdoor F&B & Restroom Pavilion | `122, 8, 22, 42` | `924 m²` / Hub | `public` |
| `site_park` | CINEHAUS Cinema Park & Primary Assembly Zone | `148, 4, 64, 50` | `3,200 m²` / `800` | `public` |
| `site_playground` | Fenced Children's Play Garden | `216, 8, 26, 42` | `1,092 m²` / `400` | `public` |

---

## 3. West Operations Wing (`Employee Only` — Hidden in Visitor View)

| Room ID | Name | Floor | Coords (`x, y, w, h`) | Area / Cap. | Access |
|---|---|---|---|---|---|
| `site_hgv_apron` | HGV Apron & 3 Loading Docks | `EG` | `8, 114, 22, 46` | 3 HGV Bays | `staff` |
| `gf_warehouse_eg` | Automated High-Bay Dry Warehouse | `EG` | `8, 66, 22, 48` | `1,450 m²` | `staff` |
| `b1_vaults` | Cold, Freezer & Bulk Beverage Vaults | `UG -1` | `8, 66, 22, 48` | `820 m²` | `staff` |
| `b1_tunnel` | Automated Logistics & Staff Tunnel (`T90`) | `UG -1` | `48, 96, 36, 10` | `380 m²` | `staff` |
| `b1_lockers` | Staff Lockers, Showers & Medical Outpost | `UG -1` | `32, 66, 24, 28` | `290 m²` / `320+` | `staff` |
| `gf_admin_break` | Employee Break Lounge & Self-Kitchen | `EG` | `32, 66, 24, 28` | `360 m²` / `150` | `staff` |
| `f1_training` | Training & Seminar Rooms (3 Rooms) | `1. OG` | `32, 66, 24, 28` | `360 m²` / `75` | `staff` |
| `f2_offices` | Management & Admin Offices (6 Depts / 18 Roles) | `2. OG` | `32, 66, 24, 28` | `360 m²` / `55` | `mgmt` |
| `f3_command` | Central Control Room (`BMS/GLT`, `BMA`, Arena) | `3. OG` | `32, 66, 24, 28` | `360 m²` / 24/7 | `mgmt` |
| `b1..b3_staff_pg` | Staff Underground Garage (`P-B1..P-B3`) | `UG -1..-3` | `8, 118, 48, 38` | `210` Cars | `staff` |

---

## 4. Central Main Cinema Building (`UG -3` to `3. OG` — 7,500 Indoor Visitors)

### 4.1 Basements (`UG -3` / `UG -2` / `UG -1` — Employee Only)
* `b2_hvac` (`70, 72, 22, 14`, `210 m²`): HVAC & Chiller Plant `HVAC-001` (`technical`)
* `b2_elr` (`96, 72, 18, 12`, `160 m²`): Medium-Voltage Switchgear & UPS `ELR-001` (`technical`)
* `b2_str` (`118, 72, 16, 10`, `110 m²`): MEP Spare Parts `STR-002` (`technical`)
* `b2_jan` (`138, 72, 14, 10`, `80 m²`): Central Janitor & Workshop `JAN-001` (`staff`)
* `b1_srv` (`70, 72, 18, 12`, `140 m²`): IT & TMS Media Server NOC `SRV-001` (`technical`)

### 4.2 Ground Floor (`EG` — `gf` | 2,600 Visitors | 2,100 Seats)
* **Public Zones:** `gf_vestibule` (`104,130,32,12`, `360 m²`, `120`), `gf_boxoffice` (`84,130,18,12`, `200 m²`, `90`), `gf_foyer` (`84,112,72,16`, `975 m²`, `80`), `gf_micro_1..6` (`Z1–Z6`, `90 m²`, `60`), `gf_wc_main` (`138,130,20,12`, `240 m²`, `60`), `gf_firstaid` (`160,132,10,10`, `55 m²`, `10`), `gf_bar` (`66,102,14,8`, `60 m²`, `35`), `gf_restaurant` (`66,112,16,10`, `90 m²`, `45`), `gf_lounge_yellow` (`66,124,14,8`, `55 m²`, `30`), `gf_concessions` (`106,100,28,10`, `280 m²`, `75`), `gf_fanshop` (`138,100,16,10`, `140 m²`, `35`), `gf_arcade` (`156,100,26,12`, `260 m²`, `45`).
* **Auditoria (`EG`):** `gf_hall_1` Hall 1 Red / IMAX Laser GT (`66,66,32,26`, `550` seats), `gf_hall_2` Hall 2 Blue (`102,66,26,24`, `400` seats), `gf_hall_3` Hall 3 Green (`132,66,24,24`, `350` seats), `gf_hall_4` (`160,66,24,9`, `270` seats), `gf_hall_5` (`160,76,24,9`, `265` seats), `gf_hall_6` (`160,86,24,10`, `265` seats).
* **Redacted Back-of-House (`EG`):** `gf_prep_kitchen` (`84,100,16,10`, `staff`) and `gf_dcp_1..6` (`technical`) -> rendered as solid black `EMPLOYEE ONLY` blocks in visitor mode.

### 4.3 Upper Floors (`1. OG`, `2. OG`, `3. OG`)
* **`1. OG` (`f1` | 2,200 Visitors | 1,680 Seats):** `f1_foyer` (`84,112,72,16`, `640 m²`), `f1_fb` (`106,100,32,10`, `180 m²`), `f1_wc` (`138,130,20,12`, `200 m²`), `f1_skybridge` (`186,105,6,7`), `f1_hall_7..12` (`6 × 280` seats = `1,680` seats), redacted `f1_dcp_7..12`.
* **`2. OG` (`f2` | 1,800 Visitors | 1,770 Seats):** `f2_foyer_fb_wc` (`84,100,74,30`, `760 m²`), `f2_hall_violet` Hall Violet IMAX 2D/3D (`66,66,36,26`, `380` seats), `f2_hall_emerald` Hall Emerald Premiere (`106,66,34,26`, `350` seats), `f2_hall_13..16` (`4 × 260` seats = `1,040` seats), redacted `f2_dcp`.
* **`3. OG` (`f3` | 900 VIP & Member Guests | 350 Seats):** `f3_member_club` (`580 m²`, `220` guests: lounge + Club Hall A `80` seats + Club Hall B `80` seats), `f3_luxury_ruby` (`52` seats), `f3_luxury_sapphire` (`52` seats), `f3_luxury_onyx` (`50` seats), `f3_luxury_champagne` (`36` seats), `f3_vip_sky` (`820 m²`, `490` guests), redacted `f3_vip_dcp`.
