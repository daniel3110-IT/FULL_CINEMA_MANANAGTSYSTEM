# 01 — Architecture, UI Fix Plan & Vertical Slice Protocol (< 350 Lines)

> **Project:** CINEHAUS Frankfurt (`Kinogasse 1, 60311 Frankfurt am Main`, `4.5 ha` / `45,000 m²`, `250 m × 180 m`)
> **Target Subfolder:** `app/assets/interactive_map/` & `app/includes/interactive_map/`
> **Rule:** Every PHP, CSS, JS, and Markdown file must remain strictly **< 350 lines** with **zero external libraries** and **zero animations**.

---

## 1. Diagnosis of Current UI & Map Issues (From Screenshots)

1. **Visitor View (`index.php?seite=galerie` — *Galerie -> Lageplan (Map)*):**
   * Currently embeds a cramped, low-detail floor diagram surrounded by excess gallery chrome and static database cards below the fold.
   * **Fix:** Replace the cramped map widget with a clean, full-width interactive 2D OpenTopoMap-style architectural canvas (`viewBox="0 0 250 180"`), a collapsible Zone Inspector, an interactive Legend, and dedicated Visitor/Touch-Display sector tabs (*Campus & Arrival Overview* vs. *Cinema Interior & Auditoria*).
2. **Employee View (`index.php?seite=gallery_vector_map` — *Management Center -> Galerie: Lageplan (Vector Map)*):**
   * Currently displays coarse rectangular cards (`Kinosäle 1–5`, flat colored boxes) without real architectural proportions, multi-floor navigation, elevators, stairwells, or operational security overlays.
   * **Fix:** Replace the schematic boxes with the full 7-level (`UG -3` to `3. OG`) interactive architectural CAD/OpenTopoMap map, unlocking back-of-house logistics, technical plant, and 4 toggleable security/safety layers (`gate`, `lock`, `core`, `escape`).
3. **Cartography & Toolbar Defects Fixed in v7.0:**
   * **Zero Label Overlap:** Assembly point markers (`SP 1`–`SP 4`) and room badges use bounding-box collision avoidance so they never cover zone names (`CINEHAUS Cinema Park`, `ZOB Busbahnhof`, `T90 Tunnel`).
   * **Strict Visitor Redaction:** Underground levels (`UG -3`..`UG -1`) and West Operations Wing are stripped server-side for visitors; internal back-of-house rooms on `EG`–`3. OG` render solely as black `EMPLOYEE ONLY` blocks with zero DOM attributes.
   * **Responsive Toolbar Wrapping:** Security layer toggles (`gate`, `lock`, `core`, `escape`) wrap cleanly via flex-wrap so controls never clip off the right edge.

---

## 2. Target File Tree (All Files < 350 Lines)

```text
app/
├── assets/
│   └── interactive_map/
│       ├── css/
│       │   ├── map_base.css          (< 280 lines: OpenTopoMap theme, layout, legend, zero-animation)
│       │   └── map_kiosk.css         (< 180 lines: DIN 18040 touch display, 56px targets, bottom dock)
│       └── js/
│           ├── map_core.js           (< 280 lines: pan/zoom, floor sync, semantic LOD, collision engine)
│           ├── map_layers.js         (< 320 lines: SVG buildings, 22 halls, 18 lifts, 18 stairs, safety)
│           └── map_ui.js             (< 280 lines: inspector, legend, filters, A-to-B accessible route)
└── includes/
    └── interactive_map/
        ├── map_data_public.php       (< 320 lines: public/VIP rooms + redacted EMPLOYEE ONLY blocks)
        ├── map_data_employee.php     (< 340 lines: UG -3..3. OG full data + 4 security overlays)
        └── map_renderer.php          (< 220 lines: shared HTML/SVG shell for visitor & employee views)
```

---

## 3. Vertical Slice Execution Order (ACT MODE)

* **Slice 1 — Core Styles & SVG Rendering Engine:** Create `app/assets/interactive_map/css/map_base.css`, `map_kiosk.css`, `js/map_core.js`, `js/map_layers.js`, and `js/map_ui.js`.
* **Slice 2 — Server-Side Data & Strict Role Separation:** Create `app/includes/interactive_map/map_data_public.php`, `map_data_employee.php`, and `map_renderer.php` (connecting to `parking_spaces` / `kiosk_terminals` if present, with complete static fallback).
* **Slice 3 — View Integration & Verification:** Wire `map_renderer.php` cleanly into the `galerie` (Visitor/Kiosk) and `gallery_vector_map` (Employee Management) views, run `php -l` on all PHP files, and verify responsive layout and zero console errors.
