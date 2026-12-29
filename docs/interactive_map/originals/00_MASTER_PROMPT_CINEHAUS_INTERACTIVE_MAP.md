# CINEHAUS Frankfurt — Master Prompt & Execution Workflow (PLAN -> ACT)

RULES & SETUP (READ FIRST):
• Load rules, roles, skills, blueprints, and workflows on demand from TEMPLATE LIBRARY (LOCAL). Do NOT read the entire template library or target repo.
• Read AGENTS.md first, then use TEMPLATE_INDEX.md + roles/_routing_matrix.md to activate ONLY the required roles, skills, and tier rules for this task.
• Apply all work strictly inside PROJECT PATH:
  `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/FULL_CINEMA_MANANAGTSYSTEM`
• Follow `workflows/05-vertical-slice-protocol.md`, keep EVERY created or edited file strictly under 350 lines, and write all code, documentation, UI labels, and comments in English (with optional DE/EN toggle for visitor/kiosk mode).
• Technology constraint: 100% Pure Vanilla PHP 8+, HTML5, CSS3, and Vanilla ES6+ JavaScript — ZERO external frameworks, ZERO build tools, ZERO CSS/JS animations (`transition: none !important; animation: none !important;`).

WORKFLOW (STRICT NO-SWITCH FINOPS RULE):
1. PLAN MODE (qwen/qwen3.6-plus):
   • Inspect only the relevant existing files in PROJECT PATH (`index.php`, `app/views/` or `views/` for `galerie` and `gallery_vector_map`, and `app/includes/`) using targeted grep/line-range reads.
   • List the activated roles and skills from TEMPLATE LIBRARY.
   • Create/verify the structured multi-file `.md` specification suite inside `docs/interactive_map/` (each file strictly < 350 lines) and write a clear, phased execution plan.
   • STOP after planning and ask for explicit user approval before writing or modifying any PHP, CSS, JS, or SQL code.

2. ACT MODE (deepseek/deepseek-v4.1-flash-1214) — ONLY AFTER APPROVAL:
   • Execute ONLY the approved plan inside PROJECT PATH via targeted diffs and modular files (< 350 lines each).
   • Run PHP syntax/lint checks (`php -l`) and verify zero JS/CSS syntax errors (stop after 3 failed attempts per AGENTS.md §2d).
   • Finish with a concise completion summary so the session can be closed cleanly without switching back to Plan Mode.

---

## PROJECT OBJECTIVE & ARCHITECTURAL REQUIREMENTS

Redesign and implement the **CINEHAUS Frankfurt (Kinogasse 1, 60311 Frankfurt am Main — 4.5 ha / 45,000 m², `250 m × 180 m` grid, `viewBox="0 0 250 180"`, `1 SVG unit = 1 metre`)** interactive 2D architectural & topographic site map in a clean, modern **OpenTopoMap-inspired architectural CAD style** (crisp contour/elevation lines, high-contrast vector polygons, collision-free typography, scale bar, north arrow, full legend, and zero animations).

### 1. Dedicated Subfolder Architecture (`app/assets/interactive_map/`)
Create a clean, modular asset subfolder inside `app/assets/interactive_map/` (plus server-side PHP data/renderer modules under `app/includes/interactive_map/`) with every file strictly **< 350 lines**:
* `app/assets/interactive_map/css/map_base.css` — OpenTopoMap color palette, crisp architectural grid/stroke styles, responsive full-canvas layout, collapsible inspector & legend, and strict zero-animation rules.
* `app/assets/interactive_map/css/map_kiosk.css` — Touch-display / stele adaptations (`1080×1920` portrait & `1920×1080` landscape, `>= 56px` touch targets, wheelchair-accessible bottom-dock mode).
* `app/assets/interactive_map/js/map_core.js` — Pan/zoom state (`40 m` to `250 m` viewport width), floor selector, semantic zoom engine (`Macro`, `Meso`, `Micro`), and collision-free label placement (preventing badge/label overlaps).
* `app/assets/interactive_map/js/map_layers.js` — SVG vector renderer for buildings, all 22 auditoria (screens, tiered seat rows, `DIN 18040` wheelchair spots), 18 elevators, 18 `F90` stairwells, doors, acoustic/T90 locks, 7 escape route axes, 4 assembly points, parking stalls (`DIS`, `EV`, `VIP`, `L1–L5`, `V-UG1..2`, `P-B1..3`), `ZOB` sawtooth bus bays, taxi stand, RMV underpass, and northern outdoor venues.
* `app/assets/interactive_map/js/map_ui.js` — Zone Inspector panel, dynamic legend, quick filters (`WC`, `Elevators`, `Auditoria`, `Food & Drink`, `Exits / RMV`), barrier-free A-to-B routing, and `EMPLOYEE ONLY` redaction enforcement.
* `app/includes/interactive_map/map_data_public.php` — Public & VIP floors (`EG`, `1. OG`, `2. OG`, `3. OG`, Outdoor Band, Parking/RMV) + server-side redacted black `EMPLOYEE ONLY` polygons (zero internal names, IDs, or metadata exposed to visitors).
* `app/includes/interactive_map/map_data_employee.php` — Full facility dataset (`UG -3`, `UG -2`, `UG -1`, `EG`, `1. OG`, `2. OG`, `3. OG`), West Operations Wing (Automated Warehouse, Cold/Freezer Vaults, HGV Apron & 3 Docks, 5-storey Admin, `T90` Tunnel), technical plant (`HVAC-001`, `ELR-001`, `STR-002`, `JAN-001`, `SRV-001` NOC), 22 DCP booths, and 4 security layers (`gate`, `lock`, `core`, `escape`).
* `app/includes/interactive_map/map_renderer.php` — Shared PHP renderer parameterized for Visitor/Kiosk mode vs. Employee Management mode.

### 2. Two Strictly Separated UI Views (Fixing Existing Page Clutter)
1. **Visitor & Touch Display View (`index.php?seite=galerie` -> *Galerie -> Lageplan (Map)*):**
   * Fix the current cramped gallery UI so the **Interactive 2D Map + Legend + Zone Inspector** takes center stage cleanly without redundant clutter.
   * Supports both desktop/mobile web visitors and indoor touch displays (`DIN 18040` barrier-free mode).
   * **Strict Security Redaction:** Underground levels (`UG -3` to `UG -1`) and West Operations Wing are completely hidden from the floor selector and payload; back-of-house rooms on `EG`–`3. OG` (Prep Kitchen, DCP booths) render strictly as solid black **`EMPLOYEE ONLY`** blocks with zero click events and zero DOM attributes.
   * **Minimum 2 Dedicated Visitor Modes / Tabs:**
     * *Campus & Arrival Overview* (Outdoor Arena, CINEHAUS Cinema Park, Play Garden, Parking Garages, `DIS`/`EV`/`VIP` bays, RMV S-/U-Bahn Link, `ZOB` Bus Hub, Taxi Stand).
     * *Cinema Interior & Auditoria (`EG`, `1. OG`, `2. OG`, `3. OG VIP & Member Club`)* with full architectural room details, seat grids, wheelchair positions, elevators, and stairwells.
2. **Employee Operations View (`index.php?seite=gallery_vector_map` -> *Management Center -> Start & Übersicht -> Galerie: Lageplan (Vector Map)*):**
   * Fix the current blocky schematic grid layout and replace it with the full high-detail interactive 2D architectural & facility map.
   * Unlocks all **7 levels (`UG -3` to `3. OG`)**, full back-of-house inspection, room search, and **4 individually toggleable security & operations layers** (with responsive toolbar wrapping so no toggles are ever clipped off-screen):
     * `gate`: Controlled access gates (`gate_west`, `gate_zob`, `gate_east`, North Arena gates).
     * `lock`: Double-door acoustic/light locks ($D_w \ge 65	ext{ dB}$) and `T90` badge-controlled fire locks.
     * `core`: All **18 elevators** (passenger, VIP, heavy freight) and **18 `F90` fire-rated stairwells** drawn to scale with distinct architectural symbols.
     * `escape`: All **7 structural escape route axes** (`62.4 m` total clear width per `§ 7 MVStättV`), **4 certified assembly points** (`6,482 m²` total), and `DIN 14090` fire service perimeter lanes.

### 3. Multi-File `.md` Specification Suite (`docs/interactive_map/`)
Place the 4 companion `.md` files (`01`–`04`) inside `docs/interactive_map/` during **PLAN MODE**, verify existing target views in PROJECT PATH, present the step-by-step plan, and STOP for approval.
