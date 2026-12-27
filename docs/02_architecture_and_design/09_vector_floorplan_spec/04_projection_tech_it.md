# 4. Projection, Technical & IT Infrastructure — Vector Specification

> Layer: `layer-05-tech-projection-backofhouse` · 2026-12-27

## 4.1 Zone geometry table

| Zone ID | Label (DE) | x | y | w | h | Fill token |
|---|---|---:|---:|---:|---:|---|
| `zone-projection-booth` | Vorführraum / Bildwerfergang (Säle 1–4) | 60 | 740 | 1580 | 60 | `--ch-zone-tech` |
| `zone-projection-booth-5` | Vorführraum Saal 5 (VIP) | 1840 | 740 | 500 | 60 | `--ch-zone-tech` |
| `zone-it-server` | Server- & IT-Raum | 1920 | 80 | 200 | 220 | `--ch-zone-tech` |
| `zone-hvac` | HLK / Lüftungszentrale & Notstrom | 2130 | 80 | 210 | 220 | `--ch-zone-tech` |

## 4.2 Projection Booth (BWR) — behind the top seating row

The projection galleries sit directly north of the halls (y 740..800, i.e. adjacent
to y=820 hall top wall) — the classic “BWR behind the last row” arrangement.

Per hall (1–5) inside the gallery:

| Element ID | Shape | Size | Purpose |
|---|---|---:|---|
| `tech-proj-hall<n>` | rounded rect | 34×22 px | Digital laser projector (icon: lens circle + beam triangle) |
| `tech-port-hall<n>` | trapezoid wedge | 26×10 px | Angled projection glass port into the hall |
| `tech-server-hall<n>` | rect | 22×14 px | DCP / TMS cinema media server |
| `tech-audio-rack-hall<n>` | rect | 22×14 px | Dolby Atmos audio rack (CP950) |
| `tech-exhaust-hall<n>` | circle | Ø 10 px | High-capacity exhaust cooling vent |

- **Projection beam cones (2D, in-hall):** dashed wedge `beam-hall<n>` from the
  port through the hall to the screen — fill `--ch-accent` 6 % opacity, no pointer
  events (same convention as sightlines).
- **Port placements (x centre):** hall1 340 · hall2 830 · hall3 1230 · hall4 1630 ·
  hall5 2090 — aligned with the row centre lines.
- **Layout per hall slot:** projector at port x − 40, server at +10, audio rack at
  +36, exhaust at +64 (all at y = 758 inside the 60 px high gallery strip).
- **Fire-rated portholes:** port wedge carries a 2 px `--ch-fire` outline accent.

## 4.3 Central IT & Server Room (`zone-it-server` 1920,80 → 200×220)

- **Server racks:** 4 cabinet rects `tech-it-rack-01..04` (26×54 px) at y = 140,
  x = 1940/1974/2008/2042 — fill `--ch-zone-tech`, LED dots (3×3 px `--ch-exit`).
- **Core switch / patch panel:** `tech-it-switch-01` (54×10 px) at (1980, 210).
- **POS & signage controllers:** `tech-it-pos-ctrl-01` (26×18) at (2060, 210) and
  `tech-it-signage-01` (26×18) at (2090, 210) — feed the digital program steles,
  trailer walls and camera streams.
- **Climate control:** `tech-it-cooling-01` (18×36 px) on the east wall.
- **Adjacency:** top-band service corridor (y 300..340) links IT → HVAC → projection
  gallery; cable tray path `path-cable-tray` (thin dashed line along y=320).

## 4.4 HVAC & Building Services (`zone-hvac` 2130,80 → 210×220)

- **Air-handling unit (AHU):** big rect `tech-hvac-ahu-01` (70×54 px) at (2150, 130);
  interior fan circle `tech-hvac-fan-01` (Ø 30 px) with 3 blade lines.
- **Ducts:** thick paths `tech-hvac-duct-01/02` (6 px wide, `--ch-partition`)
  routing south to the auditorium ceilings (arrowheads at y≈300) — high air-exchange
  rate required for the halls.
- **Heating / distribution:** `tech-hvac-heating-01` (44×20 px) at (2240, 130);
  **main electrical distribution:** `tech-hvac-power-01` (44×20 px) at (2240, 160).
- **Emergency power / UPS:** `tech-hvac-ups-01` (64×24 px, battery icon) at (2230, 210).
- **RWA central:** `tech-rwa-unit-01` (28×18 px, `--ch-fire` accent) at (2150, 210) —
  smoke-extraction control tying to all `rwa` markers of the halls.

## 4.5 Cross-references

- Fire-safety collocation: `rwa` markers in the hall shells (layer 04) show the
  vent positions; the control unit lives here.
- Projection staffing role key (`projection_media_tech`) maps the Vector Map room
  `projection` to the live-staffing badges in the Management Center Galerie.
