# 03 — Vertical Circulation (18 Lifts, 18 Stairwells) & Safety Layers (< 350 Lines)

> **Regulatory Compliance:** `§ 7 MVStättV` (Places of Assembly), `DIN 18040` (Barrier-Free Two-Senses Principle), `DIN 14090` (Fire Service Access), `ASR A2.3` (Escape Routes & Assembly Points).
> **Visibility Rule:** Public/VIP elevators (`12`) and public stairwells (`14`) are visible in Visitor/Kiosk mode for step-free navigation; all **18 elevators**, **18 `F90` stairwells**, **7 escape route axes**, **4 assembly points**, **gates**, and **`T90`/acoustic locks** are toggleable in `employee_map.php`.

---

## 1. Complete Elevator Directory (18 Units)

| ID | Designation & Spec | Sector | Coords (`x, y`) | Levels | Access |
|---|---|---|---|---|---|
| `elev_main_1` | Public Panorama Lift 1 (`DIN 18040`, 21 pers.) | Main SW | `80, 128` | `EG`–`3. OG` | `public` |
| `elev_main_2` | Public Panorama Lift 2 (`DIN 18040`, 21 pers.) | Main SW | `80, 132` | `EG`–`3. OG` | `public` |
| `elev_main_3` | Public Foyer Lift 3 (`DIN 18040`, 21 pers.) | Main SE | `156, 128` | `EG`–`3. OG` | `public` |
| `elev_main_4` | Public Foyer Lift 4 (`DIN 18040`, 21 pers.) | Main SE | `156, 132` | `EG`–`3. OG` | `public` |
| `elev_vip_1` | VIP & Member Club Lift 1 (Badge/QR) | Main East | `182, 114` | `EG`–`3. OG` | `vip` |
| `elev_vip_2` | VIP & Member Club Lift 2 (Badge/QR) | Main East | `182, 118` | `EG`–`3. OG` | `vip` |
| `elev_freight_1` | Heavy Gastronomy Lift 1 (`2,500 kg`, `T90`) | Main NW | `64, 96` | `UG -3`–`3. OG` | `staff` |
| `elev_freight_2` | Technical & Event Lift 2 (`2,500 kg`, `T90`) | Main NE | `182, 96` | `UG -3`–`3. OG` | `staff` |
| `elev_pg_1` | Visitor Garage Lift 1 (`DIN 18040`) | East Garage SW | `194, 140` | `V-UG2`–`L5` | `public` |
| `elev_pg_2` | Visitor Garage Lift 2 (`DIN 18040`) | East Garage SW | `198, 140` | `V-UG2`–`L5` | `public` |
| `elev_pg_3` | Visitor Garage Lift 3 (`DIN 18040`) | East Garage NW | `194, 68` | `V-UG2`–`L5` | `public` |
| `elev_pg_4` | Visitor Garage Lift 4 (`DIN 18040`) | East Garage NW | `198, 68` | `V-UG2`–`L5` | `public` |
| `elev_rmv_1` | RMV S-/U-Bahn High-Capacity Lift 1 | RMV Link S | `234, 142` | `RMV` ↔ `EG` | `public` |
| `elev_rmv_2` | RMV S-/U-Bahn High-Capacity Lift 2 | RMV Link N | `234, 72` | `RMV` ↔ `EG` | `public` |
| `elev_adm_1` | Admin Passenger Lift 1 (`DIN 18040`) | West Admin | `34, 92` | `UG -1`–`3. OG` | `staff` |
| `elev_adm_2` | Admin & Staff Garage Lift 2 (`T90`) | West Admin | `52, 92` | `P-B3`–`3. OG` | `staff` |
| `elev_wh_1` | Warehouse Heavy Goods Lift 1 (`4,000 kg`) | Warehouse S | `10, 110` | `UG -1`–`EG` | `staff` |
| `elev_wh_2` | Warehouse Heavy Goods Lift 2 (`4,000 kg`) | Warehouse N | `10, 70` | `UG -1`–`EG` | `staff` |

---

## 2. Complete `F90` Fire-Rated Stairwell Directory (18 Units)

* **Main Cinema Building (10 `F90` Stairwells, `2.40 m` clear width each):**
  * `stair_m1` (`84, 126`, `EG`–`3. OG`), `stair_m2` (`152, 126`, `EG`–`3. OG`), `stair_m3` (`64, 66`, `UG -3`–`3. OG`), `stair_m4` (`100, 66`, `UG -3`–`3. OG`), `stair_m5` (`130, 66`, `UG -3`–`3. OG`), `stair_m6` (`184, 66`, `UG -3`–`3. OG`), `stair_m7` (`184, 102`, `UG -3`–`3. OG`), `stair_m8` (`184, 136`, `UG -3`–`3. OG`), `stair_m9` (`64, 102`, `UG -3`–`3. OG`), `stair_m10` (`64, 136`, `UG -3`–`3. OG`).
* **East Visitor Garage (4 `F90` Stairwells, `V-UG2`–`L5`):**
  * `stair_pg1` (`192, 142`), `stair_pg2` (`192, 64`), `stair_pg3` (`226, 64`), `stair_pg4` (`226, 142`).
* **West Operations Wing (4 `F90` Stairwells):**
  * `stair_adm1` (`32, 66`, `UG -1`–`3. OG`), `stair_adm2` (`54, 92`, `P-B3`–`3. OG`), `stair_wh1` (`8, 66`, `UG -1`–`EG`), `stair_pg_w` (`8, 154`, `P-B3`–`EG`).

---

## 3. Escape Routes (`§ 7 MVStättV`) & Certified Assembly Points (`ASR A2.3`)

* **Statutory Escape Width Check (`12,500` Total Visitors):**
  * Indoor (`7,500` visitors @ `1.20 m / 200 pers.`): `45.0 m` required -> **`48.0 m` provided** (`<= 30 m` max travel distance).
  * Outdoor (`5,000` visitors @ `1.20 m / 600 pers.`): `10.0 m` required -> **`14.4 m` provided** (6 gates × `2.40 m`).
  * Combined Total: `55.0 m` required -> **`62.4 m` provided**.
* **7 Escape Route Axes (`escape` layer):**
  1. `esc_main_south` (`120,115 -> 120,142 -> 120,145`, `9.60 m` width) -> `asm_south_plaza`
  2. `esc_main_north` (`100,66 -> 100,60 -> 175,60 -> 175,45`, `7.20 m` width) -> `asm_cinema_park`
  3. `esc_main_west` (`62,105 -> 59,105 -> 59,58 -> 155,58`, `4.80 m` width) -> `asm_cinema_park`
  4. `esc_main_east` (`186,95 -> 189,95 -> 189,58 -> 180,45`, `7.20 m` width) -> `asm_cinema_park`
  5. `esc_arena_east` (`118,28 -> 148,28 -> 170,28`, `7.20 m` width) -> `asm_cinema_park`
  6. `esc_arena_north` (`30,4->30,0`, `75,4->75,0`, `110,4->110,0`, `7.20 m` width) -> North Perimeter
  7. `esc_west_ops` (`32,66 -> 32,60 -> 150,60`, `4.80 m` width) -> `asm_cinema_park`
* **4 Certified Assembly Points (`6,482 m²` total = `12,964` capacity at `0.5 m²/person`):**
  1. `asm_cinema_park` (`SP 1`): `152, 8, 56, 45` (`2,520 m²` / `5,040` persons)
  2. `asm_south_plaza` (`SP 2`): `64, 142, 120, 4` + `164, 146, 26, 14` (`1,450 m²` / `2,900` persons)
  3. `asm_east_hub` (`SP 3`): `192, 58, 50, 6` + `230, 64, 14, 80` (`1,420 m²` / `2,840` persons)
  4. `asm_play_garden` (`SP 4`): `216, 8, 26, 42` (`1,092 m²` / `2,184` persons)
