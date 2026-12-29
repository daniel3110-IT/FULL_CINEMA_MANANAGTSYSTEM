# 03 — Floor Plans & Complete Room Catalogue (`UG -3` to `3. OG` — `250 m × 180 m`)

> **Reference:** `app/includes/gallery_rooms.php` & Master Architectural Program (4.5 ha Urban Scale)
> **Scale:** `1 SVG unit = 1 metre` (`viewBox="0 0 250 180"` = `45,000 m²`)
> **Visibility Rule:** `public` and `vip` zones are visible to visitors; `staff`, `technical`, and `mgmt` zones render in `employee_map.php` in full detail and in `visitor_map.php` solely as redacted black `EMPLOYEE ONLY` blocks without metadata.

---

## 1. Basements `UG -3` & `UG -2` (`Technical Plant & Lower Garages` | Hidden in Visitor View)

| Room ID | Zone / Room | Building | Coords (`x, y, w, h`) | Area / Cap. | Access |
|---|---|---|---|---|---|
| `b2_hvac` | HVAC & Chiller Plant (`HVAC-001`) | Main Building | `70, 72, 22, 14` | `210 m²` / — | `technical` |
| `b2_elr` | Medium-Voltage Switchgear & UPS (`ELR-001`) | Main Building | `96, 72, 18, 12` | `160 m²` / — | `technical` |
| `b2_str` | Technical & MEP Spare Parts (`STR-002`) | Main Building | `118, 72, 16, 10` | `110 m²` / — | `technical` |
| `b2_jan` | Central Janitor & Workshop (`JAN-001`) | Main Building | `138, 72, 14, 10` | `80 m²` / — | `staff` |
| `b2_staff_pg` | Staff Garage Decks `P-B2` & `P-B3` | West Garage | `8, 118, 48, 38` | 140 cars | `staff` |
| `b2_vis_pg` | Underground Visitor Garage `V-UG2` | East Garage | `192, 64, 36, 80` | 120 cars | `public` (staff-only map layer) |

## 2. Basement `UG -1` (`Logistics Tunnel, Media NOC & Staff Facilities` | Hidden in Visitor View)

| Room ID | Zone / Room | Building | Coords (`x, y, w, h`) | Area / Cap. | Access |
|---|---|---|---|---|---|
| `b1_srv` | Server & TMS Media NOC (`SRV-001`) | Main Building | `70, 72, 18, 12` | `140 m²` / — | `technical` |
| `b1_tunnel` | Automated Logistics & Staff Tunnel (`T90`) | West ↔ Center | `48, 96, 36, 10` | `380 m²` / — | `staff` |
| `b1_lockers` | Staff Lockers, Showers & Medical Outpost | Admin (`-1 UG`) | `32, 66, 24, 28` | `290 m²` / 320+ | `staff` |
| `b1_vaults` | Cold, Freezer & Bulk Beverage Vaults | Warehouse (`-1 UG`) | `8, 66, 22, 48` | `820 m²` / — | `staff` |
| `b1_staff_pg` | Staff Garage Deck `P-B1` (`T90` Lock) | West Garage | `8, 118, 48, 38` | 70 cars | `staff` |

## 3. Ground Floor (`EG` — `gf` | Cap: 2,600 Visitors)

| Room ID | Zone / Room | Building | Coords (`x, y, w, h`) | Area / Cap. | Access |
|---|---|---|---|---|---|
| `gf_vestibule` | Main Entrance & Vestibule | Main Building | `104, 130, 32, 12` | `360 m²` / 120 | `public` |
| `gf_boxoffice` | Box Office (8) & 16 POS Terminals | Main Building | `84, 130, 18, 12` | `200 m²` / 90 | `public` |
| `gf_foyer` | Transit Foyer Boulevard & Cloakrooms | Main Building | `84, 112, 72, 16` | `975 m²` / 80 | `public` |
| `gf_micro_1`..`6` | 6 Decentralized Micro-Zones (`Z1–Z6`) | Main Building | Along Halls 1–6 | `90 m²` / 60 | `public` |
| `gf_wc_main` | Public Restrooms (M/W/Acc./Baby) | Main Building | `138, 130, 20, 12` | `240 m²` / 60 | `public` |
| `gf_firstaid` | First-Aid & Paramedic Station | Main Building | `160, 132, 10, 10` | `55 m²` / 10 | `public` |
| `gf_bar` | CineHouse Bar & Cocktail Lounge | Main Building | `66, 102, 14, 8` | `60 m²` / 35 | `public` |
| `gf_restaurant` | Full-Service Restaurant | Main Building | `66, 112, 16, 10` | `90 m²` / 45 | `public` |
| `gf_lounge_yellow` | Event Lounge with Yellow Stage | Main Building | `66, 124, 14, 8` | `55 m²` / 30 | `public` |
| `gf_concessions` | Main Concessions | Main Building | `106, 100, 28, 10` | `280 m²` / 75 | `public` |
| `gf_prep_kitchen` | Prep Kitchen (`EG` — Zero Storage) | Main Building | `84, 100, 16, 10` | `60 m²` / — | `staff` (redacted) |
| `gf_fanshop` | Merchandise & Fan Shop | Main Building | `138, 100, 16, 10` | `140 m²` / 35 | `public` |
| `gf_arcade` | Expanded Arcade & VR Zone | Main Building | `156, 100, 26, 12` | `260 m²` / 45 | `public` |
| `gf_hall_1` | Hall 1 — Red / IMAX Laser GT | Main Building | `66, 66, 32, 26` | `680 m²` / 550 | `public` |
| `gf_hall_2` | Hall 2 — Blue | Main Building | `102, 66, 26, 24` | `510 m²` / 400 | `public` |
| `gf_hall_3` | Hall 3 — Green | Main Building | `132, 66, 24, 24` | `450 m²` / 350 | `public` |
| `gf_hall_4`..`6` | Halls 4–6 (3 Multiplex Auditoria) | Main Building | `160, 66..96, 24, 30` | `1,050 m²` / 800 | `public` |
| `gf_dcp_1`..`6` | Local DCP Projection Booths (`EG`) | Main Building | Rear of Halls 1–6 | `110 m²` / — | `technical` (redacted) |
| `gf_admin_break` | Employee Break Lounge & Self-Kitchen | Admin (`EG`) | `32, 66, 24, 28` | `360 m²` / 150 | `staff` (redacted) |
| `gf_warehouse_eg` | Automated Dry Warehouse & 3 HGV Docks | Warehouse (`EG`) | `8, 66, 22, 48` | `1,450 m²` / — | `staff` (redacted) |

## 4. Upper Floors (`1. OG`, `2. OG`, `3. OG`) & Northern Outdoor Band

- **1st Floor (`1. OG` — `f1`, Cap: 2,200):** `f1_foyer` (`640 m²`), `f1_fb` (`180 m²`), `f1_wc` (`200 m²`), `f1_skybridge` (to East Garage `L1`), `f1_hall_7`..`12` (`6 × 280 seats = 1,680 seats`), redacted `f1_dcp_7`..`12`, and redacted Admin `f1_training` (3 seminar rooms, 75 seats).
- **2nd Floor (`2. OG` — `f2`, Cap: 1,800):** `f2_foyer_fb_wc` (`760 m²`), `f2_hall_13`..`16` (`4 × 260 seats = 1,040 seats`), `f2_hall_violet` (`IMAX 2D/3D`, `380 seats`), `f2_hall_emerald` (`Premiere Hall`, `350 seats`), redacted `f2_dcp`, and redacted Admin `f2_offices` (6 departments / 18 roles, 55 workstations).
- **3rd Floor (`3. OG` — `f3`, Cap: 900 VIP):** `f3_member_club` (`220 guests`: lounge + `2 × 80` private auditoria), `f3_luxury_wing` (`190 seats`: **Ruby `52`**, **Sapphire `52`**, **Onyx `50`**, **Champagne `36`**), `f3_vip_sky` (`490 guests`), redacted `f3_vip_dcp`, and redacted Admin `f3_command` (`BMS/GLT`, `BMA`, Arena Control).
- **Northern Outdoor Band (`site`, Cap: 5,000):** `site_arena` (`x: 8–118, y: 4–54`, `5,500 m²`, `3,800 cap.`), `site_outdoor_hub` (`x: 122–144, y: 8–50`, WCs & F&B), `site_park` (`x: 148–212, y: 4–54`, `3,200 m²`, `800 cap.` + `>= 2,500 m²` assembly zone), and `site_playground` (`x: 216–242, y: 8–50`, `400 cap.`).
