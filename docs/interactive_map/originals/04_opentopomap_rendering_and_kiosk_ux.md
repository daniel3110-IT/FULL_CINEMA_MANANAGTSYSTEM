# 04 — OpenTopoMap Rendering, Label Collision Engine & Kiosk UX (< 350 Lines)

> **Visual Style:** Clean, high-contrast **OpenTopoMap / Architectural CAD** cartography (`#f4f1ea` terrain base, `#d9e8c7` park green, `#e8e4dc` building footprints with `0.55 m` structural walls, subtle `0.5 m` topographic contour lines, metric scale bar, north arrow, and **strict zero-animation policy**).

---

## 1. Semantic Level-of-Detail (Zoom Thresholds on `250 m × 180 m` Grid)

| Zoom Tier | Viewport Width (`vb.w`) | Rendered Architectural & Topographic Elements |
|---|---|---|
| **Macro View** | `> 140 m` | Plot boundary, Kinogasse 1 arterial, major building footprints, RMV S-/U-Bahn corridor, ZOB bus hub, Northern Outdoor Band, primary building/sector titles, scale bar, north arrow. |
| **Meso View** | `80 m – 140 m` | All room polygons, auditorium projection screens, acoustic/light door locks, all 18 elevators (`E` CAD symbol), all 18 `F90` stairwells (stepped tread symbol), `DIS`/`EV`/`VIP` parking zones, `DIN 18040` tactile guidance routes, and `EMPLOYEE ONLY` blocks. |
| **Micro View** | `<= 80 m` | Individual auditorium seat rows & wheelchair companion bays, individual parking stalls (`2.50×5.00 m`, `DIS 3.50×5.00 m`, `VIP 3.00×5.50 m`) from `parking_spaces.map_coordinates_json`, 8 sawtooth bus bays, 6 taxi bays, HGV docks, and playground equipment. |

---

## 2. Collision-Free Typography & Badge Placement (`map_core.js`)

To eliminate the text collisions seen in earlier prototypes (`SP 1` overlapping `CINEHAUS Cinema Park` or `SP 2` overlapping `ZOB Busbahnhof`):
1. Every rendered label computes an approximate bounding box `[x1, y1, x2, y2]` in SVG metre units before appending to `<g id="layer-labels">`.
2. High-priority structural labels (auditoria, halls, major buildings) reserve their bounding box first.
3. Secondary badges (`SP 1`–`SP 4`, elevator/stair IDs, door markers) automatically snap to dedicated corner anchor offsets (e.g., top-left corner of assembly zones) or defer until the user zooms into `Meso`/`Micro` view.

---

## 3. Visitor & Indoor Touch Display UX (`galerie` -> `visitor_map.php` / `kiosk_map.php`)

* **Dedicated Visitor Tabs:**
  * *Tab 1 — Campus & Arrival Overview:* Highlights outdoor venues, parking availability (`DIS`, `EV`, `VIP`, `L1–L5`), RMV underpass, `ZOB`, and Taxi Stand.
  * *Tab 2 — Cinema Interior & Auditoria (`EG`, `1. OG`, `2. OG`, `3. OG VIP`):* Focuses on the Main Cinema Building (`x: 58–190, y: 60–146`) with full hall details, seat counts, restrooms, gastronomy, and step-free elevators.
* **Touch Kiosk & `DIN 18040` Ergonomics (`map_kiosk.css`):**
  * Touch targets `>= 56 × 56 px`, `"YOU ARE HERE"` terminal pin (`KIOSK-EG-01`..`KIOSK-3OG-01`), 1-tap quick filters (*WC, Elevators, Auditoria, Food & Drink, Exit / RMV*), step-free A-to-B routing via `DIN 18040` elevators, **Wheelchair Bottom-Dock Toggle**, `DE`/`EN` language switch, and 60-second idle reset.

---

## 4. Database Integration (`parking_spaces` & `kiosk_terminals`)

`map_data_public.php` and `map_data_employee.php` query `parking_spaces` (`zone`, `space_number`, `level`, `space_type`, `is_occupied`, `reserved_until`, `hourly_rate`, `map_coordinates_json`) when a PDO connection is available and fall back seamlessly to deterministic architectural coordinates so the map always renders reliably.
