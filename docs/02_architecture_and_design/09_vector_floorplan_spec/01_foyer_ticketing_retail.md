# 1. Public Foyer, Ticketing & Retail — Vector Specification

> Layer: `layer-03-zones-foyer-lounge-vip-restrooms` (doors/exits in layer 02) · 2026-12-27
> All coordinates in px on the 2400 × 1600 artboard (1 px = 25 mm).

## 1.1 Zone geometry table

| Zone ID | Label (DE) | x | y | w | h | Fill token |
|---|---|---:|---:|---:|---:|---|
| `zone-entrance-airlock` | Haupteingang & Windfang | 60 | 340 | 240 | 180 | `--ch-zone-foh` |
| `zone-boxoffice` | Kasse & POS-Terminals | 60 | 540 | 240 | 180 | `--ch-zone-foh` |
| `zone-concessions` | Concessions · Popcorn & Snackbar | 320 | 340 | 300 | 380 | `--ch-zone-gastro` |
| `zone-merch-fanshop` | Merchandising & Fanshop | 630 | 340 | 150 | 180 | `--ch-zone-retail` |
| `zone-cloakroom` | Garderobe & Schließfächer | 630 | 540 | 150 | 180 | `--ch-zone-foh` |
| `zone-waste-return-1..3` | Abfall- & Pfand-Rückgabe | 800/880/960 | 608 | 64 | 30 | `--ch-zone-boh` |

## 1.2 Entrance & Airlock Vestibule (`zone-entrance-airlock` 60,340 → 240×180)

- **Double-door airlock:** two door arcs on the left (outer) and right (inner) edges —
  `door-entrance-outer` (60, 400, 14×60) and `door-entrance-inner` (286, 400, 14×60);
  doors drawn as 90° swing arcs (r = 30 px = 0.75 m clearance leaf).
- **Digital program steles:** 2 rectangles `signage-stele-01/02` (24×56 px) at
  (182, 356) and (214, 356) — poster/programme display frames.
- **Self-service ticket kiosks:** 2 kiosk symbols `kiosk-ticket-01/02` (28×22 px)
  at (120, 468) and (160, 468), screen glyph + card slot notch.
- **Adjacency:** directly above `zone-boxoffice` (shared wall y=540 full of service
  counters); right wall opens to the concessions aisle (x=320) via `door-entrance-2`.
- **Circulation:** minimum clear width 2.0 m = 80 px from entrance to foyer core.

## 1.3 Box Office & POS Terminals (`zone-boxoffice` 60,540 → 240×180)

- **Main counter:** L-shaped counter path along the top and right wall
  (`counter-boxoffice`, stroke `--ch-fixture` 1.5 px, depth 26 px).
- **POS workstations:** 4 terminals `pos-terminal-01..04` (18×14 px) inside the
  counter run at y=566, x = 88/128/168/208 — each is a clickable object
  (`data-zone="zone-boxoffice"`, `data-pos-id="pos-01"…`).
- **Barcode scanners:** 2 scanner pads `scanner-01/02` (12×12 px, triangle glyph)
  at (84, 700) and (168, 700) on the customer side.
- **Barrier-free counter:** lowered section `counter-boxoffice-accessible`
  (x 60..108, y 630..668, height-hatched) with wheelchair pictogram.
- **Queue flow arrows:** `arrow-queue-01..03` — dashed polyline arrows from the
  entrance (140, 520) → counter front (140, 620) → POS 01–04, colour `--ch-accent`, 2 px.
- **Access:** `door-boxoffice-1` (286, 600, 14×44) to the foyer aisle.

## 1.4 Concessions & Snack Bar (`zone-concessions` 320,340 → 300×380)

- **Sales counter:** long counter `counter-concessions` along the bottom edge
  (x 340..600, y 668..694) facing the foyer; 4 serving stations marked
  `station-popcorn-01/02`, `station-drinks-01`, `station-nachos-01` (each 36×20 px).
- **Popcorn warmers / nacho display:** 3 appliance rects above the counter
  (`appliance-warmer-01..03`, 30×18 px, `--ch-fixture`).
- **Rear pass-through:** opening `door-concessions-pass` (x 430..490, y 340) into the
  back-of-house storage row (`zone-storage-dry` at 330,80 and `zone-cold-storage`
  at 570,80 — see `05_backofhouse_staff_logistics.md`). The pass-through is a
  direct service path: storage → concessions (max 6 m = 240 px travel).
- **Ice-cream freezer island:** `fixture-freezer-island` (70×30 px) at (336, 624).
- **Adjacency:** left wall (x=320) abuts the entrance/lobby; right wall (x=620)
  abuts `zone-merch-fanshop` + `zone-cloakroom`; wide front opening to the foyer.

## 1.5 Merchandising & Fanshop (`zone-merch-fanshop` 630,340 → 150×180)

- **Display shelving:** 3 runs `shelf-merch-01..03` (110×14 px) at y = 372/412/452.
- **Collector showcase:** glass vitrine `vitrine-collectibles-01` (44×26 px) at (700, 484).
- **Cash/receipt point:** `counter-merch-01` (40×16 px) at (720, 498) near the door.
- **Door:** `door-merch-1` (768, 340? no — 630..780, top wall) → use south wall:
  `door-merch-1` at (690, 504, 40×14) to the foyer aisle.

## 1.6 Cloakroom & Lockers (`zone-cloakroom` 630,540 → 150×180)

- **Attended coat check:** counter `counter-cloakroom` (110×18 px) at (650, 552).
- **Self-service lockers:** locker bank `lockers-01` (110×44 px) at (650, 640) with
  8 visible compartments (grid 4×2, 1 px divider lines).
- **Access:** `door-cloakroom-1` (620, 610, 14×40) from the entrance aisle.

## 1.7 Waste & Return Stations (`zone-waste-return-1..3`)

- Recessed alcoves (64×30 px each) along the access-control corridor wall (y=608):
  `zone-waste-return-1` (800,608) general waste · `zone-waste-return-2` (880,608)
  recycling · `zone-waste-return-3` (960,608) reusable-cup return.
- Each alcove contains 2 bin symbols `waste-bin-<n>-1/2` (14×14 px, `--ch-fixture`)
  and a pictogram text label; placed near auditorium exits and foyer walkways.
