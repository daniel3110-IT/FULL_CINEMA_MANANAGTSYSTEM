# 02 — Spatial Coordinates & Room Catalogue (Rev. 109/110)

> Source of truth: `app/includes/interactive-map/map-data.php` (`imap_map_data()`)
> + `map-data-extra.php` (`imap_rooms_extra()`, Rev. 110 additions).
> Grid: `viewBox="0 0 250 180"`, **1 SVG unit = 1 metre** = 45,000 m² (4.5 ha),
> Kinogasse 1, 60311 Frankfurt am Main. Columns: `x,y,w,h` in metres.
> **DB mirror (Rev. 109/110):** `dev_and_test/tes_seed/seed_interactive_map.php` seeds these 86 rooms
> into `facility_rooms` as `IM-<FLOOR>-<nn>` (with `coordinates_json`) plus 1,235
> planned `parking_spaces` — see `05_code_and_database_structure.md` §6.

## 1. Master site bands (250 m × 180 m)

| Band | X range | Y range | Core functions |
|---|---|---|---|
| Northern green & event band | 0 – 250 | 0 – 58 | Open-Air Arena, outdoor F&B/WC, Cinema Park & assembly zone, play garden |
| West operations & logistics wing | 8 – 56 | 64 – 156 | Warehouse, staff break, training, management offices, staff garages P-B1..P-B3 |
| Central main cinema complex | 62 – 186 | 62 – 142 | UG -3 … 5. OG: 22 auditoria (5,900 seats), foyers, gastronomy, VIP & Member Club, admin, roof garden, sky lounge |
| Taxi & recessed bus hub (ZOB) | 62 – 162 | 146 – 162 | Taxi / Kiss & Ride (64 m), ZOB sawtooth bus bays (74 m) |
| East mobility & RMV hub | 192 – 244 | 64 – 156 | Visitor garage L1–L5, V-UG1/V-UG2, RMV S-/U-Bahn underpass |
| Southern arterial (Kinogasse 1) | 0 – 250 | 162 – 180 | Two-lane urban road, gates West (x 28) · ZOB (x 125) · East (x 215) |

## 2. Floor registry

| Key | Public floor label (visitor) | Employee adds |
|---|---|---|
| `site` | Außenanlage (4,5 ha) / Outdoor grounds (4.5 ha) | — |
| `gf` | EG · Hallen 1–6 / Ground floor · Halls 1–6 | — |
| `f1` | 1. OG · Hallen 7–12 / 1st floor · Halls 7–12 | — |
| `f2` | 2. OG · Hallen 13–16 / 2nd floor · Halls 13–16 | — |
| `f3` | 3. OG · VIP & Club / 3rd floor · VIP & Club | — |
| `f4` | 4. OG · Verwaltung & Dachgarten / 4th floor · Admin & roof garden | — |
| `f5` | 5. OG · Sky Lounge & Dach / 5th floor · Sky Lounge & roof | — |
| `b1` | *(hidden — server-side strip)* | UG -1 · Logistik / NOC |
| `b2` | *(hidden — server-side strip)* | UG -2 · Technik / Garage |
| `b3` | *(hidden — server-side strip)* | UG -3 · Technik |

Visitor payload: 7 floors, basement rooms removed, restricted rooms replaced by
black `EMPLOYEE ONLY` blocks (`acc: redacted`). Employee payload: 10 floors, 86 rooms.

## 3. Outdoor grounds (`site` — 5,000 visitors)

| Room (EN) | x, y, w, h | m² | Cap. | Access | Icon | Cat |
|---|---|---|---|---|---|---|
| CINEHAUS Open-Air Arena | 8, 4, 110, 50 | 5500 | 3800 | public | film | outdoor |
| Outdoor F&B & WC pavilion | 122, 8, 22, 42 | 924 | 200 | public | popcorn | outdoor |
| CINEHAUS Cinema Park & assembly zone | 148, 4, 64, 50 | 3200 | 800 | public | tree | outdoor |
| Children’s play garden | 216, 8, 26, 42 | 1092 | 400 | public | kids | outdoor |
| Bus & shuttle hub (ZOB) | 88, 146, 74, 16 | 1184 | 400 | public | bus | mobility |
| Taxi & kiss & ride | 62, 146, 24, 14 | 336 | 60 | public | parking | mobility |
| RMV S-/U-Bahn underpass | 230, 64, 14, 92 | 1288 | 500 | public | train | mobility |
| HGV apron & 3 loading docks | 8, 114, 22, 46 | 1012 | 0 | staff | loading | mobility |

## 4. Ground floor (`gf` — 2,600 visitors, halls 1–6, 2,100 seats)

| Room (EN) | x, y, w, h | m² | Cap. | Access | Icon | Cat |
|---|---|---|---|---|---|---|
| Main entrance & vestibule | 104, 130, 32, 12 | 360 | 120 | public | entrance | service |
| Box office (8) & 16 POS | 84, 130, 18, 12 | 200 | 90 | public | ticket | service |
| Transit foyer & cloakrooms | 84, 112, 72, 16 | 975 | 80 | public | foyer | service |
| Public restrooms | 138, 130, 20, 12 | 240 | 60 | public | wc | wc |
| First-aid station | 160, 132, 10, 10 | 55 | 10 | public | firstaid | service |
| CineHouse bar & cocktail lounge | 66, 102, 14, 8 | 60 | 35 | public | bar | gastro |
| Restaurant | 66, 112, 16, 10 | 90 | 45 | public | kitchen | gastro |
| Event lounge with stage | 66, 124, 14, 8 | 55 | 30 | public | vip | gastro |
| Main concessions | 106, 100, 28, 10 | 280 | 75 | public | popcorn | gastro |
| Prep kitchen (EG) | 84, 100, 16, 10 | 60 | 0 | staff → redacted | kitchen | gastro |
| Merchandise & fan shop | 138, 100, 16, 10 | 140 | 35 | public | shop | gastro |
| Arcade & VR zone | 156, 100, 26, 12 | 260 | 45 | public | arcade | gastro |
| Hall 1 – Red / IMAX Laser GT | 66, 66, 32, 26 | 680 | 550 | public | film | hall |
| Hall 2 – Blue | 102, 66, 26, 24 | 510 | 400 | public | film | hall |
| Hall 3 – Green | 132, 66, 24, 24 | 450 | 350 | public | film | hall |
| Hall 4 | 160, 66, 24, 9 | 350 | 270 | public | film | hall |
| Hall 5 | 160, 76, 24, 9 | 350 | 265 | public | film | hall |
| Hall 6 | 160, 86, 24, 10 | 350 | 265 | public | film | hall |
| DCP projection EG | 66, 62, 118, 4 | 110 | 0 | technical → redacted | projector | tech |
| Break lounge & self-kitchen | 32, 66, 24, 28 | 360 | 150 | staff → redacted | staff | service |
| Dry warehouse & 3 HGV docks | 8, 66, 22, 48 | 1450 | 0 | staff → redacted | storage | service |
| Visitor garage L1–L5 | 192, 64, 36, 80 | 2880 | 680 | public | parking | mobility |

## 5. 1st floor (`f1` — 2,200 visitors, halls 7–12, 1,680 seats)

| Room (EN) | x, y, w, h | m² | Cap. | Access | Icon | Cat |
|---|---|---|---|---|---|---|
| Upper foyer gallery (1st floor) | 84, 112, 72, 16 | 640 | 220 | public | foyer | service |
| F&B satellite counters | 106, 100, 32, 10 | 180 | 140 | public | popcorn | gastro |
| Restrooms 1st floor | 138, 130, 20, 12 | 200 | 60 | public | wc | wc |
| Skybridge to garage L1 | 186, 105, 6, 7 | 42 | 50 | public | entrance | service |
| Halls 7–9 (3 × 280) | 66, 66, 56, 32 | 1120 | 840 | public | film | hall |
| Halls 10–12 (3 × 280) | 126, 66, 58, 32 | 1120 | 840 | public | film | hall |
| DCP projection 1st floor | 66, 62, 118, 4 | 105 | 0 | technical → redacted | projector | tech |
| Training centre (3 rooms) | 32, 66, 24, 28 | 360 | 75 | staff → redacted | office | service |
| Garage L1 | 192, 64, 36, 80 | 2880 | 136 | public | parking | mobility |

## 6. 2nd floor (`f2` — 1,800 visitors, halls 13–16 / IMAX / Premiere)

| Room (EN) | x, y, w, h | m² | Cap. | Access | Icon | Cat |
|---|---|---|---|---|---|---|
| Foyer, concessions & WCs 2nd floor | 84, 100, 74, 30 | 760 | 230 | public | foyer | service |
| Halls 13–16 (4 × 260) | 66, 66, 54, 36 | 1280 | 1040 | public | film | hall |
| Hall Violet – IMAX 2D/3D | 124, 66, 30, 36 | 520 | 380 | public | film | hall |
| Hall Emerald – Premiere | 156, 66, 28, 36 | 490 | 350 | public | film | hall |
| DCP projection 2nd floor | 66, 62, 118, 4 | 100 | 0 | technical → redacted | projector | tech |
| Management & departments | 32, 66, 24, 28 | 360 | 55 | mgmt → redacted | office | service |
| Garage L2 | 192, 64, 36, 80 | 2880 | 136 | public | parking | mobility |

## 7. 3rd floor (`f3` — 900 VIP & Member Club guests | 350 seats)

| Room (EN) | x, y, w, h | m² | Cap. | Access | Icon | Cat |
|---|---|---|---|---|---|---|
| Member Club (lounge + 2 halls) | 66, 66, 46, 38 | 580 | 220 | vip | vip | hall |
| Luxury wing: Ruby · Sapphire · Onyx · Champagne | 116, 66, 68, 38 | 680 | 190 | vip | vip | hall |
| VIP Sky Lounge & roof terrace | 66, 108, 118, 30 | 820 | 490 | vip | vip | gastro |
| VIP DCP projection 3rd floor | 66, 62, 118, 4 | 75 | 0 | technical → redacted | projector | tech |
| Control room BMS/GLT · BMA | 32, 66, 24, 28 | 380 | 25 | mgmt → redacted | server | tech |
| Garage L3–L5 | 192, 64, 36, 80 | 2880 | 408 | public | parking | mobility |

## 8. Basements (`b1`–`b3` — employee only, stripped from visitor payload)

| Floor | Room (EN) | x, y, w, h | m² | Cap. | Access | Icon | Cat |
|---|---|---|---|---|---|---|---|
| b1 | Server & TMS media NOC (SRV-001) | 70, 72, 18, 12 | 140 | 8 | technical | server | tech |
| b1 | Logistics & staff tunnel (T90) | 48, 96, 36, 10 | 380 | 30 | staff | tech | tech |
| b1 | Lockers, showers & medical outpost | 32, 66, 24, 28 | 290 | 320 | staff | staff | service |
| b1 | Cold, freezer & beverage vaults | 8, 66, 22, 48 | 820 | 15 | staff | storage | service |
| b1 | Staff garage deck P-B1 | 8, 118, 48, 38 | 1824 | 70 | staff | parking | mobility |
| b1 | Visitor underground deck V-UG1 | 192, 64, 36, 80 | 2880 | 120 | staff | parking | mobility |
| b2 | HVAC & chiller plant (HVAC-001) | 70, 72, 22, 14 | 210 | 0 | technical | hvac | tech |
| b2 | Switchgear & UPS (ELR-001) | 96, 72, 18, 12 | 160 | 0 | technical | tech | tech |
| b2 | MEP spare parts (STR-002) | 118, 72, 16, 10 | 110 | 0 | technical | storage | tech |
| b2 | Janitor & workshop (JAN-001) | 138, 72, 14, 10 | 80 | 10 | staff | staff | tech |
| b2 | Staff garage deck P-B2 | 8, 118, 48, 38 | 1824 | 70 | staff | parking | mobility |
| b2 | Visitor underground deck V-UG2 | 192, 64, 36, 80 | 2880 | 120 | public | parking | mobility |
| b3 | Technical plant UG -3 | 70, 72, 40, 20 | 400 | 0 | technical | tech | tech |
| b3 | Staff garage deck P-B3 | 8, 118, 48, 38 | 1824 | 70 | staff | parking | mobility |
| b1 | DCP & media archive (DCP-001) · **Rev. 110** | 92, 72, 24, 12 | 220 | 2 | technical | storage | tech |
| b1 | Technical workshop & spare parts (WS-001) · **Rev. 110** | 92, 86, 24, 10 | 240 | 6 | staff | tech | tech |
| b2 | Laundry & cleaning depot (WAS-001) · **Rev. 110** | 70, 90, 22, 10 | 220 | 6 | staff | storage | service |
| b2 | Chiller distribution (KLT-001) · **Rev. 110** | 96, 90, 18, 10 | 180 | 0 | technical | hvac | tech |
| b2 | Potable water & pressurisation (TW-001) · **Rev. 110** | 118, 86, 18, 14 | 252 | 0 | technical | tech | tech |
| b3 | Water treatment & sprinkler centre (SPR-001) · **Rev. 110** | 114, 72, 22, 12 | 264 | 0 | technical | tech | tech |
| b3 | Emergency power & diesel (NEA-001) · **Rev. 110** | 114, 88, 22, 12 | 264 | 0 | technical | tech | tech |
| b3 | Deep archive & records (ARCH-001) · **Rev. 110** | 140, 72, 22, 14 | 308 | 2 | staff | storage | tech |
| b3 | Workshop & assembly pit (WERK-001) · **Rev. 110** | 140, 90, 22, 10 | 220 | 4 | staff | tech | tech |

## 8b. Upper floors `f4` / `f5` (Rev. 110 — public floors)

| Floor | Room (EN) | x, y, w, h | m² | Cap. | Access | Icon | Cat |
|---|---|---|---|---|---|---|---|
| f4 | Finance & HR administration | 62, 62, 48, 28 | 1344 | 40 | mgmt → redacted | office | service |
| f4 | Executive board & conference | 114, 62, 42, 24 | 1008 | 24 | mgmt → redacted | office | service |
| f4 | Ventilation plant 4th floor (LUE-001) | 156, 62, 30, 24 | 720 | 0 | technical → redacted | hvac | tech |
| f4 | Innovation lab & training | 62, 94, 38, 30 | 1140 | 60 | staff → redacted | office | service |
| f4 | West roof garden | 8, 64, 48, 92 | 4416 | 180 | public | tree | outdoor |
| f4 | Garage deck L4 | 192, 64, 36, 80 | 2880 | 90 | public | parking | mobility |
| f5 | Sky lounge & rooftop terrace | 62, 62, 52, 36 | 1872 | 220 | vip | bar | gastro |
| f5 | Rooftop event deck | 118, 62, 42, 36 | 1512 | 350 | vip | vip | outdoor |
| f5 | PV & roof plant (PV-001) | 164, 62, 22, 36 | 792 | 0 | technical → redacted | hvac | tech |
| f5 | Executive office & retreat | 62, 102, 40, 22 | 880 | 12 | mgmt → redacted | office | service |
| f5 | Garage deck L5 | 192, 64, 36, 80 | 2880 | 90 | public | parking | mobility |

## 9. Visitor redaction contract

- Floors `b1`, `b2`, `b3` are never included in the visitor payload (server-side
  `continue` in `imap_map_data(false)`).
- On public floors, rooms with `acc` ∈ {`staff`, `technical`, `mgmt`} become
  `['f','x','y','w','h','acc' => 'redacted']` — no name, no icon, no capacity,
  no category. The renderer paints them solid black (`imap-room-redacted`) with
  the label `EMPLOYEE ONLY` and attaches **no** click handler, `title` or `data-*`.
- Public floors still shown to visitors: `site`, `gf`, `f1`, `f2`, `f3`, `f4`, `f5`
  (with `vip` rooms visible on `gf`/`f3`/`f5`; mgmt/staff/technical blocks redacted).
- Employee mode receives all 86 rooms and the five security layers (doc 03).

