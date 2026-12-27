# 6. VectorCraft / PhotoCraft Workflow & Interactive SVG Integration

> Rev. 104 · 2026-12-27 · Applies to the vector master
> `app/assets/img/vector/cinema_master_blueprint.svg` and any editor rebuild.

## 6.1 VectorCraft — artboard, grid & document setup

1. **New document** → custom size **2400 × 1600 px**, RGB, 96 DPI, transparent off
   (background rect `bg-canvas` fill `#0c0e15` in layer 01).
2. **Guides** (drag from rulers): x = 60, 320, 630, 790, 1190, 1590, 1840, 2340 ·
   y = 80, 340, 540, 720, 820, 1400, 1500.
3. **Snapping:** enable snap-to-grid (minor 8 px), snap-to-nodes, snap-to-guides.
4. **Swatches:** create the palette from `README.md` §3 as named global swatches
   (names = token names, e.g. `ch-zone-vip`) so recoloring stays consistent.
5. **Layer order (bottom → top) — exact group IDs:**
   `layer-01-background-grid` → `layer-02-walls-doors-fireexits` →
   `layer-03-zones-foyer-lounge-vip-restrooms` → `layer-04-interactive-seats` →
   `layer-05-tech-projection-backofhouse` → `layer-06-icons-dimensions-legend`.
6. **Stroke weights (CSS-equivalent):** cut walls 6 px · partitions 3 px ·
   fixtures / furniture 1.5 px · grid 0.5 px · interactive outlines 1.2 px.

## 6.2 VectorCraft — drawing order & geometry hygiene

1. **Layer 02:** perimeter as one closed path (`Z`), interior cut walls as
   rectangles converted to paths; doors = quarter-arc path + leaf line, grouped
   `door-*`; fire exits as green rects `exit-*`.
2. **Layer 03:** draw each zone as a rounded rect (rx 6) and immediately set its
   element ID (`zone-…`) and `data-zone` attribute. Sub-zones nested inside the
   parent group. Add fixtures as simple primitives with `fixture-*` / `counter-*` IDs.
3. **Layer 04:** hall shells → acoustic locks (double quarter-arc symbol) →
   screens (`hall<n>-screen`) → **seats via grid array:**
   - Set grid tool: horizontal spacing 24 px, vertical spacing 34 px
     (hall5: 32 / 34), object 18×20 px rx 5 (hall5: 24×26 rx 8).
   - Generate per row, then **name every seat** `hall<n>-row<L>-seat<NN>` —
     VectorCraft’s “Object Properties → ID” per item or the numbering script;
     verify no duplicated IDs before export.
   - Assign `data-state` per demo seed (available/reserved/selected/vip/wheelchair).
4. **Custom symbols library** (re-usable but expanded to plain shapes on export):
   wheelchair glyph, fire extinguisher, hydrant, RWA badge, camera, keycard,
   charging dock, waste bin, speaker, projector.
5. **Do not** use raster textures, blur filters, masks or clipping paths on
   layers 02–05 — they break clean DXF export and web performance.
6. **Export:**
   - Web/POS: *Plain SVG* with “Preserve IDs”, viewBox `0 0 2400 1600`.
   - CAD: DXF/DWG millimetres, `1 px = 25 mm` document scale, layers = the 6 groups.

## 6.3 PhotoCraft — raster polish on separate layers

All texture/light layers live in PhotoCraft and are exported as PNG overlays
(2400 × 1600 @2x = 4800 × 3200) that the web app layers **above** the vector
SVG with `mix-blend-mode: soft-light / screen` and `opacity` — never baked into
the vector master.

| Overlay file | Blend | Opacity | Content |
|---|---|---:|---|
| `tex_floor_carpet.png` | soft-light | 25 % | carpet weave for halls & lounge |
| `tex_floor_tile.png` | soft-light | 20 % | tile grid for foyer, restrooms, concessions |
| `tex_floor_wood.png` | soft-light | 22 % | herringbone wood for VIP Night Suite + bar |
| `light_auditorium.png` | screen | 30 % | radial gradients (screen glow, 21:9 hotspot) |
| `light_vip.png` | screen | 28 % | warm bokeh gradient inside `zone-vip-nightsuite` |
| `light_foyer.png` | screen | 18 % | warm corridors + ceiling spots |
| `flow_arrows.png` | normal | 55 % | directional wayfinding arrows |
| `posters_foyer.png` | normal | 90 % | poster thumbnails inside stele/trailer frames |

Workflow: 1) import the exported SVG render as locked reference layer →
2) paint each overlay on its own PhotoCraft layer → 3) export one PNG per layer
with the exact names above → 4) a manifest `gallery_overlays.json` lists file,
blend, opacity (the web app reads it — no code change per texture).

## 6.4 Web / POS integration contract (interactive SVG)

**Attribute contract (already emitted by the generator):**

| Attribute | Objects | Meaning |
|---|---|---|
| `id` | all | stable unique ID (grammar in `README.md` §6) |
| `data-seat-id` | seats | same value as the `id` (fast delegation) |
| `data-hall`, `data-row`, `data-seat` | seats | grouping for cart + pricing |
| `data-price-tier` | seats | `standard` / `premium` / `vip` |
| `data-state` | seats | available \| reserved \| selected \| wheelchair \| vip |
| `data-zone` | zone groups | clickable map editor + wayfinding lookup |
| `data-zone-state` | zones | normal \| lockable (VIP) \| cold-chain |

**Event contract (vanilla JS, ~25 lines):**

```js
const map = document.getElementById('cinema-master-blueprint');
map.addEventListener('click', (ev) => {
  const seat = ev.target.closest('[data-seat-id]');
  if (!seat) return;
  if (seat.dataset.state === 'reserved' || seat.dataset.state === 'wheelchair') return;
  const next = seat.dataset.state === 'selected' ? 'available' : 'selected';
  seat.dataset.state = next;                       // CSS recolours instantly
  map.dispatchEvent(new CustomEvent('seat:toggle', {
    detail: { seatId: seat.dataset.seatId, state: next }, bubbles: true }));
});
```

- **Booking app:** listens to `seat:toggle`, keeps the cart keyed by `data-seat-id`;
  reservation sync sets `data-state="reserved"` from the API payload.
- **POS:** `document.getElementById('hall1-rowC-seat07')` direct lookups (seat sale
  at the counter); zone clicks (`data-zone`) open the room inspector (live staffing).
- **Wayfinding kiosks:** same SVG; zone groups carry `tabindex="0"` + `role="link"`
  + `aria-label` for accessible routing.
- **Performance:** 546 seat elements inline ≈ 90 KB gzip — no `<use>` indirection,
  no filters; recolouring flips one attribute, never re-renders the DOM.
