# CINEHAUS — 2D Vector Floor Plan & Interactive SVG Blueprint Specification (Rev. 104)

> **Status:** specification · **Source of truth for:** Vector Map master blueprint,
> seat-map SVG IDs, VectorCraft / PhotoCraft workflow · 2026-12-27
> Audience: VectorCraft (open-source vector editor), PhotoCraft (texture rasters),
> 2D CAD / Vectorworks, web booking + POS integration.

## 1. Document set

| File | Section |
|---|---|
| `01_foyer_ticketing_retail.md` | 1 — Public foyer, ticketing & retail |
| `02_lounge_restrooms_vip.md` | 2 — Waiting lounge, restrooms & VIP Night Suite |
| `03_auditoriums_seatmap.md` | 3 — Auditoriums & interactive seat map |
| `04_projection_tech_it.md` | 4 — Projection, technical & IT infrastructure |
| `05_backofhouse_staff_logistics.md` | 5 — Back-of-house, staff & logistics |
| `06_vectorcraft_photocraft_workflow.md` | 6 — VectorCraft / PhotoCraft workflow & SVG export |

Reference implementation (machine-generated, deterministic):
`app/assets/img/vector/cinema_master_blueprint.svg`
← `dev_and_test/tools_dev/generate_master_blueprint.py`

## 2. Artboard, scale & grid

| Property | Value |
|---|---|
| Artboard | **2400 × 1600 px** (landscape) |
| Scale | **1 px = 25 mm** → artboard = **60.0 m × 40.0 m** |
| Resolution | 96 DPI (1 m = 40 px) |
| Safe margin | 60 px (1.5 m) on all four edges |
| Snapping grid | minor 8 px (0.20 m) · major 40 px (1.00 m) |
| Snap targets | grid + node snapping + guide intersect |
| Construction guides | x = 60/320/630/790/1190/1590/1840/2340 · y = 80/340/540/720/820/1400/1500 |
| Units for DXF/DWG export | millimetres (scale factor 25, origin top-left) |

## 3. Color palette (design tokens)

| Token | Hex | Use |
|---|---|---|
| `--ch-canvas` | `#0c0e15` | artboard background |
| `--ch-zone-foh` | `#22304a` | foyer / ticketing / retail fills |
| `--ch-zone-lounge` | `#263555` | waiting lounge |
| `--ch-zone-gastro` | `#3a2b1f` | concessions, bar, kitchen |
| `--ch-zone-retail` | `#2a3a2e` | merch / fanshop |
| `--ch-zone-vip` | `#3a2140` | VIP Night Suite (lockable zone) |
| `--ch-zone-sanitary` | `#1f3340` | restrooms, baby room, janitor |
| `--ch-zone-halls` | `#2a2140` | auditorium shells |
| `--ch-zone-tech` | `#1f3a34` | projection, IT, HVAC |
| `--ch-zone-boh` | `#2a2f3a` | back-of-house |
| `--ch-zone-safety` | `#3a2626` | fire corridors, first aid |
| `--ch-wall-cut` | `#e6e9f2` | cut walls (stroke 6 px = 150 mm) |
| `--ch-partition` | `#8b93a8` | partitions (stroke 3 px = 75 mm) |
| `--ch-fixture` | `#b7c0d6` | furniture outlines (stroke 1.5 px) |
| `--ch-walkway` | `#2b3a57` | walkable paths (clear contrast to seating) |
| `--ch-accent` | `#e8a33d` | selection / highlights / brand |
| `--ch-exit` | `#3ddc84` | escape routes, exits, assembly points |
| `--ch-fire` | `#e5484d` | extinguishers, hydrants, RWA |
| Seat state colors | see §5 | interactive seat fills |

## 4. Layer & group hierarchy (SVG export order)

Top-level groups inside `<svg id="cinema-master-blueprint">`, bottom → top:

| # | Group ID | Content |
|---|---|---|
| 01 | `layer-01-background-grid` | grid lines, dimension guides, axis labels |
| 02 | `layer-02-walls-doors-fireexits` | perimeter walls, cut walls, doors, green fire exits, fire corridors, assembly points |
| 03 | `layer-03-zones-foyer-lounge-vip-restrooms` | all public zones (foyer, box office, concessions, retail, lounge, VIP, restrooms, bar) |
| 04 | `layer-04-interactive-seats` | halls 1–5: shells, acoustic locks, screens, every seat with unique ID |
| 05 | `layer-05-tech-projection-backofhouse` | projection booths, IT/server, HVAC, loading dock, storage, staff, admin |
| 06 | `layer-06-icons-dimensions-legend` | legend, state swatches, dimension callouts, north arrow |

**Rule:** one semantic object = one SVG element; never flatten layers; no
`<use>` for seats (each seat must be a real element with its own `id`).

## 5. Seat / zone state styles (interactive contract)

Applied as `data-state="…"` on `.seat` elements and `data-zone-state="…"` on zones:

| State | Token | Fill | Meaning |
|---|---|---|---|
| available | `--seat-available` | `#2f9e6b` | bookable |
| reserved | `--seat-reserved` | `#b6b9c4` | sold / held |
| selected | `--seat-selected` | `#e8a33d` | active cart selection |
| wheelchair | `--seat-wheelchair` | `#4fc3f7` | accessible space (non-bookable by default) |
| vip | `--seat-vip` | `#9b6bff` | VIP recliner surcharge class |

```css
.seat                { stroke:#3a4560; stroke-width:1.2; rx:5; }
.seat[data-state="available"]  { fill:#2f9e6b; }
.seat[data-state="reserved"]   { fill:#b6b9c4; }
.seat[data-state="selected"]   { fill:#e8a33d; }
.seat[data-state="wheelchair"] { fill:#4fc3f7; }
.seat[data-state="vip"]        { fill:#9b6bff; }
```

## 6. SVG ID grammar (single source of truth)

| Object | Pattern | Example |
|---|---|---|
| Functional zone | `zone-<slug>` | `zone-concessions`, `zone-vip-nightsuite` |
| Sub-zone | `zone-<slug>-<sub>` | `zone-vip-bar`, `zone-vip-cloak` |
| Door / exit | `door-<zone>-<n>` / `exit-<zone>-<n>` | `exit-hall1-left`, `exit-main` |
| Acoustic lock | `zone-lock-hall<n>` | `zone-lock-hall3` |
| Seat | `hall<n>-row<A..>-seat<NN>` | `hall1-rowA-seat01` |
| Wheelchair space | `hall<n>-wheelchair-<NN>` | `hall1-wheelchair-01` |
| Screen | `hall<n>-screen` | `hall2-screen` |
| Sightline cone | `hall<n>-sightline` | `hall1-sightline` |
| Projector / port | `tech-proj-hall<n>` / `tech-port-hall<n>` | `tech-proj-hall1` |
| Equipment | `tech-<slug>` | `tech-it-rack-01`, `tech-hvac-ahu-01` |
| Legend item | `legend-<slug>` | `legend-seat-available` |
| Waste alcove | `zone-waste-return-<n>` | `zone-waste-return-2` |

## 7. Export checklist (SVG + DXF/DWG)

1. Paths must be **closed** (`Z`) and non-overlapping; no open polylines for fills.
2. Keep live `<text>` (font stack `Inter, Arial, sans-serif`) — do not convert to
   paths in the interactive SVG; convert only for the CAD DXF copy.
3. Stroke weights: cut walls 6 px · partitions 3 px · fixtures 1.5 px · grid 0.5 px.
4. No external fonts, no `<image>` hotlinks, no filters in the vector master.
5. SVG export: plain SVG, `viewBox="0 0 2400 1600"`, IDs preserved, no CSS scoping.
6. DXF/DWG export: millimetres, `1 px = 25 mm`, layer names mirror the 6 layers.

## 8. Web / POS integration contract (short form)

- Every clickable object carries `data-seat-id` (seats) or `data-zone` (zones) in
  addition to its `id`; state changes flip `data-state` only (no DOM rebuild).
- Booking app: `seat.dataset.state = 'selected'` → CSS recolours immediately.
- POS / wayfinding: `document.getElementById('hall1-rowA-seat01')` lookup is
  guaranteed stable — the same IDs are emitted by the generator every run.
- Full JS event contract + attribute table: `06_vectorcraft_photocraft_workflow.md` §4.
