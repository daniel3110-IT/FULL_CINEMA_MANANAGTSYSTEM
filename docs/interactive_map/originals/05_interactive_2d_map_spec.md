# 05 — Interactive 2D Map Technical Specification (`visitor_map.php` & `employee_map.php` — v3.0)

---

## 1. Architecture & Rendering Rules

- **Technology Stack:** Pure Vanilla PHP 8+, HTML5, CSS3, and Vanilla ES6+ JavaScript — zero external frameworks, zero build step, zero external assets.
- **Coordinate System:** `1 SVG unit = 1 metre` (`viewBox="0 0 250 180"` covering the `45,000 m²` / `4.5 ha` plot at **Kinogasse 1, 60311 Frankfurt am Main**), supporting mouse-drag panning and wheel/button zooming (`45 m` to `250 m` viewport width).
- **Zero-Animation Policy:** Strictly static rendering (`transition: none !important; animation: none !important;`) for instant, calm inspection.

---

## 2. Complete Map Geometry, Wayfinding & UI Rules (Addressing All Map Details)

1. **Full Polygon & Door Geometry:**
   - Every room in `app/includes/gallery_rooms.php` defines `shape` (`rect` or `polygon`), `coords`, `doors` (`[{x, y, dir, type}]` for public entry, VIP entry, or `T90` fire exit), and `wheelchair_spots`.
   - Non-rectangular elements (Open-Air Arena acoustic embankments, curved park paths, ZOB sawtooth bus bays, and garage ramps) render via explicit SVG `<polygon>` and `<path>` primitives.
2. **Semantic Zoom Levels (Level-of-Detail Control):**
   - **Macro View (`viewportWidth > 140 m`):** Displays building footprints, major zones, primary labels, and transit links; hides dense room sub-labels and individual parking stalls to prevent text overlap.
   - **Meso View (`80 m < viewportWidth <= 140 m`):** Reveals all room names, capacity badges, door arrows, elevators, `DIS`/`EV`/`VIP` bays, and `DIN 18040` tactile routes.
   - **Micro View (`viewportWidth <= 80 m`):** Renders individual parking stalls from `parking_spaces.map_coordinates_json`, auditorium wheelchair positions, and detailed room metadata.
3. **Floor-Synchronization Across Multi-Height Buildings:**
   - Selecting `UG -3`..`UG -1` displays underground technical/logistics/parking levels and dims ground-only outdoor zones.
   - Selecting `EG` (`gf`) displays all ground-level indoor and outdoor site zones simultaneously.
   - Selecting `1. OG`, `2. OG`, or `3. OG` updates the Main Building, Admin Building (5 levels), and East Visitor Garage (`L1–L5`) in sync while displaying the ground site context at reduced opacity (`opacity: 0.35`).
4. **Static Side-Panel Inspector & Live Occupancy Classes:**
   - Clicking any visible room populates a static inspection card (`Name`, `Floor`, `Area m²`, `Max Capacity`, `Live Occupancy`, `Accessible Route`).
   - In `visitor_map.php`, clicking a black **`EMPLOYEE ONLY`** block triggers no inspector action and exposes zero DOM attributes (`data-room-id`, `title`, or `aria-label` are stripped server-side).
