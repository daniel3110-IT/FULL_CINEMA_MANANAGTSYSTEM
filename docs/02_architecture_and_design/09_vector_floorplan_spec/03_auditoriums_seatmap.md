# 3. Auditoriums & Interactive Seat Map — Vector Specification

> Layer: `layer-04-interactive-seats` · 2026-12-27 · Screen = bottom edge of each hall (south).
> Every seat is ONE vector element with a permanent unique `id` — never `<use>` / clones.

## 3.1 Hall geometry table (shells)

| Hall | ID | x | y | w | h | Format | Rows | Seats/row | Capacity |
|---|---|---:|---:|---:|---:|---|---:|---:|---:|
| 1 | `hall1` | 60 | 820 | 560 | 580 | IMAX / 21:9 floor-to-ceiling | A–K (11) | 18 | 198 |
| 2 | `hall2` | 640 | 820 | 380 | 580 | Standard 21:9 | A–H (8) | 14 | 112 |
| 3 | `hall3` | 1040 | 820 | 380 | 580 | Standard 21:9 | A–H (8) | 14 | 112 |
| 4 | `hall4` | 1440 | 820 | 380 | 580 | Standard 21:9 | A–G (7) | 12 | 84 |
| 5 | `hall5` | 1840 | 820 | 500 | 580 | VIP boutique (recliners) | A–E (5) | 8 | 40 |

**Total interactive seats: 546** · wheelchair spaces: `hall1` 4, `hall2–4` 2 each,
`hall5` 2 (12 total).

## 3.2 Acoustic & light locks (double-door vestibules)

| ID | x | y | w | h | Doors |
|---|---:|---:|---:|---:|---|
| `zone-lock-hall1` | 300 | 824 | 120 | 40 | `door-lock-hall1-a/b` (swing arcs, 12 px radius) |
| `zone-lock-hall2` | 790 | 824 | 100 | 40 | `door-lock-hall2-a/b` |
| `zone-lock-hall3` | 1190 | 824 | 100 | 40 | `door-lock-hall3-a/b` |
| `zone-lock-hall4` | 1590 | 824 | 100 | 40 | `door-lock-hall4-a/b` |
| `zone-lock-hall5` | 2050 | 824 | 100 | 40 | `door-lock-hall5-a/b` (VIP-side entry) |

Drawn as a small rounded rect with two opposing quarter-arc door symbols
(`stroke --ch-partition`, arc r = 12 px) and the label “Schleuse Dw ≥ 65 dB”.

## 3.3 Seat master geometry (stadium seating, 15–25 cm risers)

| Parameter | Standard seat | VIP recliner |
|---|---:|---:|
| Seat shape | rounded rect `rx=5` | rounded rect `rx=8` |
| Size (w × h) | **18 × 20 px** (0.45 × 0.50 m) | **24 × 26 px** (0.60 × 0.65 m) |
| Horizontal pitch | 24 px (0.60 m) | 32 px (0.80 m) |
| Row pitch (vertical) | **34 px** = 0.85 m tread (riser 15–25 cm implied) | 34 px |
| First row baseline (y of row A top) | 1268 | 1268 |
| Row lettering | front → rear: A, B, C … (A nearest screen) | same |
| Seat numbering | left → right: `seat01` … `seatNN` (zero-padded 2) | same |

**ID grammar:** `hall<n>-row<LETTER>-seat<NN>` → `hall1-rowA-seat01`, `hall5-rowE-seat08`.
Each seat element example:

```svg
<rect id="hall1-rowC-seat07" class="seat" data-state="available"
      data-seat-id="hall1-rowC-seat07" data-hall="hall1" data-row="C" data-seat="07"
      data-price-tier="standard" x="268" y="1200" width="18" height="20" rx="5"/>
```

### Row start positions (x of `seat01`, computed by the generator)

| Hall | seats/row | pitch | seat01 x | rows (top y of row A = 1268, step −34) |
|---|---:|---:|---:|---|
| hall1 | 18 | 24 | 124 | A 1268 · B 1234 · C 1200 · D 1166 · E 1132 · F 1098 · G 1064 · H 1030 · I 996 · J 962 · K 928 |
| hall2 | 14 | 24 | 662 | A 1268 … H 1030 |
| hall3 | 14 | 24 | 1062 | A 1268 … H 1030 |
| hall4 | 12 | 24 | 1486 | A 1268 … G 1064 |
| hall5 | 8 | 32 (24 px wide, rx 8) | 1962 | A 1268 … E 1132 |

## 3.4 Wheelchair & companion spaces

- Element: `<rect class="seat" data-state="wheelchair">` 20×20 px + glyph text
  “♿” (12 px) — IDs `hall1-wheelchair-01..04` (x = 124, 152, 440, 468 · y = 1318),
  `hall2-wheelchair-01..02` (662, 690), `hall3-wheelchair-01..02` (1062, 1090),
  `hall4-wheelchair-01..02` (1486, 1514), `hall5-wheelchair-01..02` (1962, 1990).
- **Companion seats** are the adjacent `rowA` seats — no extra shape; mark them via
  `data-companion="true"` on the adjacent row-A seats where applicable.

## 3.5 Screen, stage & front audio

- `<rect id="hall1-screen">` — 21:9 CinemaScope band, **h = 14 px**, positioned at
  y = 1372, centred: hall1 x 140..540 (400 px), hall2 700..960 (260), hall3
  1100..1360 (260), hall4 1480..1760 (280), hall5 1920..2260 (340).
  Style: fill `--ch-zone-foh`, 1.5 px `--ch-wall-cut` stroke; hall1 uses a shallow
  curved path (6 px sagitta) for the IMAX curvature.
- Stage apron: rect `hall<n>-stage` directly below the screen (y 1386..1398,
  w = screen w), fill `--ch-zone-halls`, label “Bühne”.
- Motorized curtains: 2 vertical rects `hall<n>-curtain-left/right` (8×30 px)
  at the screen ends.
- Rear speaker wall: 3 squares `hall<n>-speaker-lcr-1/2/3` (12×12 px, y 1354) +
  4 subwoofer circles `hall<n>-sub-01..04` (Ø 10 px) behind the screen line.

## 3.6 Acoustics, exits & fire paths

- **Wall acoustic panels:** 6 thin rects per hall `hall<n>-acoustic-panel-<k>`
  (8×70 px) along the side walls; 2 corner bass traps `hall<n>-bass-trap-left/right`
  (16×16 triangle paths in the top corners).
- **Surround mounts:** 6 small circles `hall<n>-surround-01..06` (Ø 8 px) on walls.
- **Fire exits (green, mandatory ≥ 2 per hall):**
  - `exit-hall1-left` (60, 1330, 14×50) and `exit-hall1-right` (606, 1330, 14×50)
  - same pattern per hall at the bottom (screen-side) corners: hall2 640/1006 ·
    hall3 1040/1406 · hall4 1440/1806 · hall5 1840/2326 (x + 14 wide)
  - Each exit: green fill `--ch-exit`, door-leaf line, and an arrow path
    `path-escape-<hall>-<side>` leading south to the exterior fire corridor.
  - Fire corridor `zone-fire-corridor` spans x 60..2340, y 1410..1500 → arrows →
    assembly points `zone-assembly-point-a` (120,1516 → 260×50) and
    `zone-assembly-point-b` (2020,1516 → 260×50).

## 3.7 Sightline cones (2D)

- One dashed cone per hall: `<path id="hall<n>-sightline" class="sightline">`
  polygon from the centre of row E to the two screen ends → e.g. hall1:
  `M337,1132 L140,1372 L540,1372 Z` (cx = `fx + ((seats−1)·pitch + sw) / 2`).
- Fill `--ch-accent` at 8 % opacity, stroke 1.5 px dashed `4 4`, `pointer-events:none`.
- Used by the booking UI for a “view from seat” preview; never intercepts seat clicks.

## 3.8 Visual states (recap)

`data-state` ∈ `available | reserved | selected | wheelchair | vip` — fills in
`README.md` §5. Generator demo seed: a few `reserved` + one `selected`
(`hall1-rowC-seat07`), all `hall5` seats `vip`, wheelchair spaces `wheelchair`.
