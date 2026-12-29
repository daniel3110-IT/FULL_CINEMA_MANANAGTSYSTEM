# 03 — Vertical Cores, Security & Safety Layers (Rev. 109)

> Source: `imap_security_layers()` in `app/includes/interactive-map/map-data.php`.
> **Employee-only:** the payload carries `security` only when `$isEmployee === true`;
> the visitor payload has `security: null` and the sidebar checkboxes are not rendered.
> Toggleable in the UI via `[data-imap-sec]` checkboxes (all on by default).

## 1. Layer overview

| Layer | Rendering | Marker | Toggle |
|---|---|---|---|
| `assembly` | red dashed rect (`imap-sec-assembly`) + `SP n` label | area polygon | checkbox "Sammelpunkte / Assembly points" |
| `escape` | red dashed polyline (`imap-sec-escape`, 2-1 dash) | — | checkbox "Fluchtwege / Escape routes" |
| `core` | blue dot (`imap-sec-core`) | r 1.6 m | checkbox "F90 / Aufzüge / F90 / lifts" |
| `lock` | amber dot (`imap-sec-lock`) | r 1.4 m | checkbox "Schleusen / Locks" |
| `gate` | orange dot (`imap-sec-gate`) | r 1.4 m | checkbox "Tore / Gates" |

Counts (Rev. 109 full set): gates **5** · locks **11** · core **36** (18 elevators
+ 18 F90 stairwells) · escape **8** polylines · assembly **4** (`SP 1`–`SP 4`).

Clicking any gate/lock/core dot, an assembly rect or an escape polyline at Micro
zoom opens the inspector with `SECURITY: <LAYER>` + bilingual label. Labels for
escape polylines are drawn only at Micro zoom (`viewBox width <= 80 m`) to avoid
text collisions.

## 2. `gate` — controlled access gates (5)

| Label (DE) | Label (EN) | x, y |
|---|---|---|
| Tor West (Logistik) | Gate West (logistics) | 28, 162 |
| Tor ZOB (Signal) | Gate ZOB (signal) | 125, 162 |
| Tor Ost (Parkhaus) | Gate East (garage) | 215, 162 |
| Nord-Fluchttor West | North emergency gate W | 8, 28 |
| Nord-Fluchttor Ost | North emergency gate E | 242, 28 |

## 3. `lock` — T90 & acoustic locks (11)

| Label (DE) | Label (EN) | x, y |
|---|---|---|
| T90 Schleuse Lager/Tunnel | T90 lock warehouse/tunnel | 48, 101 |
| T90 Schleuse Tunnel/Hauptbau | T90 lock tunnel/main building | 84, 101 |
| T90 Schleuse P-B1 Personalgarage | T90 lock P-B1 staff garage | 56, 136 |
| Akustikschleuse Saal 1 | Acoustic lock Hall 1 | 82, 92 |
| Akustikschleuse Saal 2 | Acoustic lock Hall 2 | 115, 90 |
| Akustikschleuse Saal 3 | Acoustic lock Hall 3 | 144, 90 |
| Akustikschleusen Säle 4–6 | Acoustic locks Halls 4–6 | 172, 82 |
| Akustikschleuse Saal Violet | Acoustic lock Hall Violet | 139, 102 |
| Akustikschleuse Saal Emerald | Acoustic lock Hall Emerald | 170, 102 |
| Akustikschleuse Member Club | Acoustic lock Member Club | 89, 104 |
| Akustikschleuse Luxury Wing | Acoustic lock Luxury Wing | 150, 104 |

Acoustic & light locks separate auditorium acoustics (Dw >= 65 dB); the three T90
locks secure the UG -1 logistics tunnel and the P-B1 staff garage.

## 4. `core` — vertical circulation (36 = 18 elevators + 18 F90 stairwells)

### 4.1 Elevators (18)

| Label (DE) | Label (EN) | x, y |
|---|---|---|
| Panorama-Aufzug 1 (DIN 18040) | Panorama lift 1 (DIN 18040) | 80, 128 |
| Panorama-Aufzug 2 (DIN 18040) | Panorama lift 2 (DIN 18040) | 80, 132 |
| Foyer-Aufzug 3 (DIN 18040) | Foyer lift 3 (DIN 18040) | 156, 128 |
| Foyer-Aufzug 4 (DIN 18040) | Foyer lift 4 (DIN 18040) | 156, 132 |
| VIP-Aufzug 1 (Badge/QR) | VIP lift 1 (badge/QR) | 182, 114 |
| VIP-Aufzug 2 (Badge/QR) | VIP lift 2 (badge/QR) | 182, 118 |
| Gastro-Lastenaufzug 1 (2.500 kg, T90) | Gastro freight lift 1 (2,500 kg, T90) | 64, 96 |
| Event-Lastenaufzug 2 (2.500 kg, T90) | Event freight lift 2 (2,500 kg, T90) | 182, 96 |
| Parkhaus-Aufzug 1 (DIN 18040) | Garage lift 1 (DIN 18040) | 194, 140 |
| Parkhaus-Aufzug 2 (DIN 18040) | Garage lift 2 (DIN 18040) | 198, 140 |
| Parkhaus-Aufzug 3 (DIN 18040) | Garage lift 3 (DIN 18040) | 194, 68 |
| Parkhaus-Aufzug 4 (DIN 18040) | Garage lift 4 (DIN 18040) | 198, 68 |
| RMV-Aufzug 1 (DIN 18040) | RMV lift 1 (DIN 18040) | 234, 142 |
| RMV-Aufzug 2 (DIN 18040) | RMV lift 2 (DIN 18040) | 234, 72 |
| Verwaltungs-Aufzug 1 (DIN 18040) | Admin lift 1 (DIN 18040) | 34, 92 |
| Verwaltungs-/Personal-Aufzug 2 (T90) | Admin/staff garage lift 2 (T90) | 52, 92 |
| Lager-Schwerlastaufzug 1 (4.000 kg) | Warehouse heavy lift 1 (4,000 kg) | 10, 110 |
| Lager-Schwerlastaufzug 2 (4.000 kg) | Warehouse heavy lift 2 (4,000 kg) | 10, 70 |

### 4.2 F90 fire-rated stairwells (18)

| Label (DE) | Label (EN) | x, y |
|---|---|---|
| F90 Treppenhaus 1 (SW) | F90 stairwell 1 (SW) | 84, 126 |
| F90 Treppenhaus 2 (SE) | F90 stairwell 2 (SE) | 152, 126 |
| F90 Treppenhaus 3 (NW) | F90 stairwell 3 (NW) | 64, 66 |
| F90 Treppenhaus 4 (Nord) | F90 stairwell 4 (north) | 100, 66 |
| F90 Treppenhaus 5 (Nord) | F90 stairwell 5 (north) | 130, 66 |
| F90 Treppenhaus 6 (NE) | F90 stairwell 6 (NE) | 184, 66 |
| F90 Treppenhaus 7 (Ost) | F90 stairwell 7 (east) | 184, 102 |
| F90 Treppenhaus 8 (SO) | F90 stairwell 8 (SE) | 184, 136 |
| F90 Treppenhaus 9 (West) | F90 stairwell 9 (west) | 64, 102 |
| F90 Treppenhaus 10 (SW) | F90 stairwell 10 (SW) | 64, 136 |
| F90 Parkhaus-Treppe SW | F90 garage stair SW | 192, 142 |
| F90 Parkhaus-Treppe NW | F90 garage stair NW | 192, 64 |
| F90 Parkhaus-Treppe NE | F90 garage stair NE | 226, 64 |
| F90 Parkhaus-Treppe SO | F90 garage stair SE | 226, 142 |
| F90 Verwaltung Nord | F90 admin north | 32, 66 |
| F90 Verwaltung/Personalgarage Süd | F90 admin/staff garage south | 54, 92 |
| F90 Lager Nord | F90 warehouse north | 8, 66 |
| F90 Personalgarage SW | F90 staff garage SW | 8, 154 |

## 5. `escape` — escape axes & fire service perimeter (8 polylines)

| Label (DE) | Label (EN) | Points (x,y …) |
|---|---|---|
| DIN 14090 Feuerwehrumfahrt (5,50 m) | DIN 14090 fire service perimeter (5.50 m) | `4,162 4,58 246,58 246,162` |
| Fluchtachse Haupt Süd (9,60 m → SP 2) | Main south escape axis (9.60 m → SP 2) | `120,115 120,142 120,145` |
| Fluchtachse Haupt Nord (7,20 m → SP 1) | Main north escape axis (7.20 m → SP 1) | `100,66 100,60 175,60 175,45` |
| Fluchtachse West (4,80 m → SP 1) | West escape axis (4.80 m → SP 1) | `62,105 59,105 59,58 155,58` |
| Fluchtachse Ost (7,20 m → SP 1) | East escape axis (7.20 m → SP 1) | `186,95 189,95 189,58 180,45` |
| Fluchtachse Arena Ost (7,20 m → SP 1) | Arena east escape axis (7.20 m → SP 1) | `118,28 148,28 170,28` |
| Arena Nord-Fluchttore (3 × 2,40 m) | Arena north emergency gates (3 × 2.40 m) | `30,4 30,0 75,4 75,0 110,4 110,0` |
| Fluchtachse Westbetrieb (4,80 m → SP 1) | West operations escape axis (4.80 m → SP 1) | `32,66 32,60 150,60` |

## 5b. `assembly` — certified assembly points (4, ASR A2.3)

| Code | Area m² / capacity | Rectangle (x, y, w, h) | Label (DE / EN) |
|---|---|---|---|
| SP 1 | 2,520 m² · 5,040 pers. | 152, 8, 56, 45 | Sammelplatz CINEHAUS Cinema Park / Assembly point Cinema Park |
| SP 2 | 1,450 m² · 2,900 pers. | 64, 142, 120, 4 | Sammelplatz Südplatz / Assembly point South Plaza |
| SP 3 | 1,420 m² · 2,840 pers. | 230, 64, 14, 80 | Sammelplatz Ost-Hub / Assembly point East Hub |
| SP 4 | 1,092 m² · 2,184 pers. | 216, 8, 26, 42 | Sammelplatz Spielgarten / Assembly point Play Garden |

Rendering: dashed red rect (`imap-sec-assembly`) with the `SP n` code label
(`imap-sec-assembly-label`); click → inspector (`SECURITY: ASSEMBLY` + label).

## 6. Regulatory background (MVStättV · DIN 14090 · DIN 18040)

| Sector | Simultaneous capacity | § 7 MVStättV ratio | Required width | Provided |
|---|---|---|---|---|
| Main cinema complex (`EG`–`3. OG`) | 7,500 visitors | 1.20 m per 200 pers. | 45.0 m | 10 `F90` stairwells (2.40 m) + 14 ground exits (2.40 m) = 48.0 m |
| Outdoor arena & Cinema Park | 5,000 visitors | 1.20 m per 600 pers. | 10.0 m | 6 perimeter emergency gates (2.40 m) = 14.4 m |
| Combined site total | 12,500 visitors | peak evacuation | 55.0 m | 62.4 m total clear exit width |

- `DIN 14090` continuous fire service perimeter `>= 5.50 m` clear width encircling
  the Main Building and northern arena (first escape polyline above).
- `DIN 18040` barrier-free routing: step-free access from RMV underpass, ZOB bus
  islands, 35 `DIS` bays and the visitor garage lifts into all public foyers and
  auditorium wheelchair positions.
- Certified assembly zone inside CINEHAUS Cinema Park (`site_park`, 3,200 m²,
  >= 2,520 m² at 0.5 m²/person **SP 1**).

## 7. Rendering rules

- The layer order is `assembly` → `escape` → `core` → `lock` → `gate`, so rects
  and dots always stay on top of the dashed escape polylines.
- In visitor mode none of these layers exist in the payload; the visitor never
  sees gate/lock/core/assembly coordinates or labels.
- Employee payload fields per item: `x`/`y` (+ optional `points`; assembly adds
  `w`/`h`/`code`) and bilingual `de`/`en` labels. `title` tooltips are added only
  in employee mode.
- Floor dimension does not hide the layers — they are global site overlays and
  stay visible on every floor tab (including `site`).
