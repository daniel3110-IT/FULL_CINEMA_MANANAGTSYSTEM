# 01 — Site Plan (Geländeplan)

> Source: `app/tools/generate_site_plan.php` →
> `app/maps/site-plan/site-plan-overview.svg` (viewBox 1200×900, scale bar 50 m, north arrow).

## Layout overview (ASCII)

```
                       N ↑
   ┌───────────────────────────────────────────┐
   │  [trees] [trees] [trees]  Parkplatz Zone A │
   │  ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓  (50 Stellplätze)  │
   │  ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓                     │
   │        ┌──────────────────────┐   Zone B    │
   │        │      CINEHAUS        │   (50)      │
   │        │  Multiplex — 10 Säle │  ┌────────┐ │
   │        │ Foyer·Bar·Rest·VIP   │  │Parkhaus│ │
   │        └──────────────────────┘  │  L1    │ │
   │   Behinderten  E-Ladest.  VIP     │  L2    │ │
   │   (8)          (6)        (10)    └────────┘ │
   │   Motorrad (12)                              │
   │        ┌────────────┐   Fahrräder (30)        │
   │        │ Eingangs-  │                          │
   │        │ platz /    │  Parkplatz Zone C →      │
   │        │ Drop-off   │                          │
   │        └────────────┘                          │
   ├───────────────────────────────────────────┤
   │  Strasse / Road  ─────────────────────────  │
   └───────────────────────────────────────────┘
```

## Zones

| Zone | Purpose | Capacity | Location |
|---|---|---|---|
| Parkplatz Zone A | Outdoor standard parking | 50 | North |
| Zone B | Outdoor standard parking | 50 | East (near building) |
| Zone C | Outdoor standard parking | 50 | South-west |
| Parkhaus L1 / L2 | Multi-storey garage (2 levels, ramp) | ~70 | East side |
| Behindertenparkplätze | Accessible parking | 8 | Near entrance |
| E-Ladestationen | EV charging | 6 | Near entrance |
| VIP | Reserved VIP parking | 10 | Near VIP entrance |
| Motorrad | Motorcycle parking | 12 | West |
| Fahrräder | Bicycle racks | 30 | South of building |
| Drop-off | Entrance plaza / drop-off | 4 bays | Main entrance |

## Building footprint

- Central multiplex block, viewed top-down at ~1:200–1:500 scale.
- Main landmark banner: **CINEHAUS** (red), subtitle *Multiplex – 10 Säle*.
- Public zone text: *Foyer – Bar – Restaurant – VIP – Arcade*.

## Landscaping & infrastructure

- Green buffer strip around the site (trees along the north edge).
- Pedestrian paths (dashed blue) from the parking zones to the main entrance.
- Road along the south edge with lane markings (scale bar 50 m, north arrow top-right).

## Access flow

1. **Arrival** — Zone A/B/C, garage L1/L2 → pedestrian path → entrance plaza.
2. **Drop-off** — 4 bays at the entrance plaza (taxi/bus).
3. **Accessible** — disabled spaces adjacent to the entrance (DIN 18040).
4. **EV** — 6 charging spots near the entrance.
5. **Bicycle** — 30 covered racks south of the building.

## Related assets

| Asset | Path |
|---|---|
| Site plan SVG | `app/maps/site-plan/site-plan-overview.svg` (copy: `plans/site-plan-overview.svg`) |
| Generator | `app/tools/generate_site_plan.php` |
| Admin viewer | route `admin_site_map` (`views/admin_site_map.php`) |
