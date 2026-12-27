# 2. Waiting Lounge, Restrooms & VIP Night Suite — Vector Specification

> Layer: `layer-03-zones-foyer-lounge-vip-restrooms` · 2026-12-27

## 2.1 Zone geometry table

| Zone ID | Label (DE) | x | y | w | h | Fill token |
|---|---|---:|---:|---:|---:|---|
| `zone-waiting-lounge` | Wartelounge & Sitzinseln | 790 | 340 | 390 | 240 | `--ch-zone-lounge` |
| `zone-ticketcheck` | Einlasskontrolle & Scanner-Gates | 790 | 600 | 390 | 120 | `--ch-zone-foh` |
| `zone-restrooms-men` | Herren-WC | 1190 | 340 | 120 | 200 | `--ch-zone-sanitary` |
| `zone-restrooms-women` | Damen-WC | 1310 | 340 | 130 | 200 | `--ch-zone-sanitary` |
| `zone-restroom-accessible` | Barrierefreies WC | 1440 | 340 | 70 | 200 | `--ch-zone-sanitary` |
| `zone-restroom-baby` | Wickelraum | 1510 | 340 | 70 | 200 | `--ch-zone-sanitary` |
| `zone-janitor` | Reinigungsraum | 1190 | 540 | 90 | 180 | `--ch-zone-boh` |
| `zone-bar-gastronomy` | Kino-Bar & Cocktail-Lounge | 1290 | 540 | 290 | 180 | `--ch-zone-gastro` |
| `zone-vip-nightsuite` | VIP-Lounge & Night Suite | 1600 | 340 | 740 | 380 | `--ch-zone-vip` |

## 2.2 Pre-Show Waiting Lounge (`zone-waiting-lounge` 790,340 → 390×240)

- **Seating islands** (clear contrast to walkways — walkway fill `#2b3a57`,
  seating zones keep `--ch-zone-lounge` + fixtures):
  - `sofa-lounge-01` (96×26 px) at (812, 368) · `sofa-lounge-02` at (1006, 368)
  - 3 lounge-chair clusters `chair-lounge-01..06` (20×20 px) along y=460
  - 2 high tables `table-high-01/02` (26×26 px, circle) at (900, 520) and (1040, 520)
- **Digital trailer walls:** `screen-trailer-01` (140×12 px) on the north wall
  (x 900..1040, y 344) and `screen-trailer-02` (100×12 px) at (812, 560).
- **Charging stations:** `dock-charging-01/02` (28×10 px) integrated into the
  sofa arms at (812, 398) and (1028, 398).
- **Main circulation path:** marked as `path-walkway-lounge` (polyline strip, 80 px =
  2.0 m wide) from the foyer east edge (790, 470) → ticket check (985, 600); dashed
  centre line `--ch-accent`. Minimum clear width **2.0 m (80 px)** — no furniture
  may intersect this strip (fire-egress rule MVStättV).

## 2.3 Ticket Check & Access Control (`zone-ticketcheck` 790,600 → 390×120)

- **Scanner gates:** 4 e-gates `gate-scanner-01..04` (26×18 px) at y=684,
  x = 820/880/940/1000; each clickable (`data-gate-id="gate-01"…`).
- **Transition corridor:** `path-transition-corridor` — arrows from the lounge
  into the auditorium hallway (y 720 → 820), 80 px wide, colour `--ch-exit` variants.
- **Staff position:** `desk-usher-01` (36×20 px) at (1064, 660) for usher/guest service.
- **Waste alcoves:** `zone-waste-return-1..3` sit in this corridor (see §1.7).

## 2.4 Restrooms & Sanitary Facilities

| Zone | Fixtures (IDs) | Notes |
|---|---|---|
| `zone-restrooms-men` (120×200) | 4 cubicles `wc-men-cabin-01..04` (22×28), 4 urinals `urinal-men-01..04` (14×16), 3 washbasins `basin-men-01..03` (18×14) | entry `door-restrooms-men-1` at (1240, 540) |
| `zone-restrooms-women` (130×200) | 6 cubicles `wc-women-cabin-01..06` (22×28), 4 basins `basin-women-01..04` | entry `door-restrooms-women-1` at (1350, 540) |
| `zone-restroom-accessible` (70×200) | 1 WC + basin + **turning circle** `symbol-turn-circle-01` (circle Ø 60 px = 1.50 m, dashed, centre 1475, 440) | DIN 18040 compliant; door `door-restroom-accessible-1` outward-opening |
| `zone-restroom-baby` (70×200) | changing table `fixture-changing-table-01` (44×20) + sink `fixture-baby-sink-01` | adjacent to accessible WC |
| `zone-janitor` (90×180) | sink `fixture-janitor-sink-01`, shelf `shelf-janitor-01`, cleaning-cart `fixture-cleaning-cart-01` | door `door-janitor-1` (1230, 720) |

- **Peak-traffic sizing:** vanity apron 40 px (1.0 m) in front of all basins; no
  door swings into the main corridor; entries face the corridor, not the foyer.

## 2.5 VIP Lounge & "Night Suite" (`zone-vip-nightsuite` 1600,340 → 740×380)

**Lockable zone** — draw the whole zone with a 3 px dashed outline `--ch-zone-vip`
(`data-zone-state="lockable"`); add lock icon `icon-lock-vip` at the entry.

Sub-zones (child rects with own IDs, same parent group):

| Sub-zone ID | x | y | w | h | Content |
|---|---:|---:|---:|---:|---|
| `zone-vip-bar` | 1720 | 360 | 220 | 80 | private bar counter + 6 stools `stool-vip-01..06` |
| `zone-vip-cloak` | 1960 | 360 | 120 | 80 | exclusive cloakroom `counter-vip-cloak` |
| `zone-vip-lounge` | 1620 | 460 | 430 | 240 | 5 lounge-booths `vip-booth-01..05` (66×54 px), sofas, low tables |
| `zone-vip-bridge` | 2080 | 460 | 240 | 240 | direct access bridge to balcony/box seats |

- **Direct private access:** bridge `zone-vip-bridge` connects at y=700→820 straight
  into `hall5` via its own acoustic lock (`zone-lock-hall5` @ 2050,824). No path
  crosses the public ticket-check corridor — the VIP zone has its own door
  `door-vip-private-1` (2080, 712, 60×14) and key-card icon `icon-keycard-vip`.
- **Luxury seating:** booths drawn as rounded rects with inner table circles; all
  are clickable (`data-zone="zone-vip-nightsuite"`, `data-booth-id="vip-booth-01"`).
- **Acoustic note:** zone is sound-insulated — wall line to hall5 is a 6 px cut wall.

## 2.6 Gastronomy & Bar Area (`zone-bar-gastronomy` 1290,540 → 290×180)

- **Cocktail counter:** `counter-bar-main` (220×24 px) at (1310, 560), 8 bar stools
  `stool-bar-01..08` (14×14 px) along its front edge.
- **Lounge seating:** 3 two-seat tables `table-bar-01..03` (30×30 round) + chairs.
- **Prep / dishwashing kitchen:** sub-zone `zone-bar-kitchen` (1320, 640 → 240×66)
  with sinks `fixture-bar-sink-01/02`, dishwasher `appliance-dishwasher-01`,
  bottle fridge `appliance-bottlecooler-01` (all `--ch-fixture` outlines).
- **Access:** bar front faces the ticket-check corridor; kitchen is staff-only
  (`door-bar-kitchen-1`, 26 px service door).
