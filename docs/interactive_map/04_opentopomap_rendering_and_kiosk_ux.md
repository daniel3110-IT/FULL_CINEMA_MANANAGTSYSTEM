# 04 — OpenTopoMap Rendering, Semantic Zoom & Kiosk/Display UX (Rev. 109/110)

> Rendering lives in `app/assets/interactive-map/` — `css/map-base.css` + `css/map-extra.css`,
> `js/map-icons.js`, `js/map-layers.js`, `js/map-core.js`, `js/map-audio.js`, `js/map-bus.js`,
> `js/map-settings.js`, `js/map-ui.js`.
> Strict zero-animation policy, no external assets, no frameworks (100 % vanilla, Rev. 110).

## 1. Visual language (OpenTopoMap-inspired, dark canvas)

| Token (`--imap-*`) | Value | Used for |
|---|---|---|
| `--imap-bg` | `#0d0f12` | canvas background |
| `.imap-plot` | fill `#14181f`, stroke `#3b4252` | 250 × 180 m plot boundary |
| `.imap-road` | fill `#212529` | Kinogasse 1 arterial (y 162–180) |
| `--imap-public-*` | `#23354d` / `#4dabf7` | public rooms |
| `--imap-vip-*` | `#3b2647` / `#cc5de8` | VIP & Member Club |
| `--imap-staff-*` | `#2b3a2e` / `#51cf66` | staff rooms (employee mode) |
| `--imap-tech-*` | `#3d311d` / `#fcc419` | technical rooms |
| `--imap-mgmt-*` | `#1f363d` / `#22b8cf` | management rooms |
| redacted | fill `#000000`, stroke `#343a40` | `EMPLOYEE ONLY` blocks |
| `--imap-accent` | `#d4af37` | active buttons, pictogram overlays |
| `.imap-zone-green` | `#17271c` | Northern park / arena band (y 0–58) |
| `.imap-building` | dashed stroke `#3d4a5c` | building footprints (main 62/62/124/80 · west 8/64/48/92 · east garage 192/64/36/80) |
| `.imap-road-line` | dashed `#6c757d` | Kinogasse centre lane line (y 171) |
| `.imap-seatrow` · `.imap-stall` · `.imap-tree` | thin strokes / green disc | detail elements (seat rows, parking stripes, tree symbols) |
| `.imap-label--meta` | `--imap-muted` 1.5 px | area · capacity meta line (`detail = high`) |

- Design toggle `data-imap-theme="light"` (OpenTopoMap daylight palette):
  background `#f4f1ea`, green band `#d9e8c7`, public rooms `#dbe9f6` / `#2b6cb0`,
  ink `#1c2430`; both themes derive from the same `--imap-*` tokens.
- Metric scale bar **25 m** (bottom-left), road label, `fill none` vector stroke
  style; auditoria drawn with a white **screen line** at the room's top edge.
- Zero-animation enforcement: `.imap-root, .imap-root *` carry
  `transition: none !important; animation: none !important;`.
- Bilingual: room labels and legend pick DE or EN from `<html lang>`; dynamic
  codes (inspector badge/category, detail & theme toggles) come from the i18n
  dictionary groups `imap_access` / `imap_category` / `imap_detail` / `imap_theme`
  through the payload field `labels` — so a DE ⇄ EN language switch translates
  every map text.

## 2. Semantic zoom (Level of Detail)

| Tier | Viewport width (`state.vb.w`) | Elements rendered |
|---|---|---|
| Macro | `> 170 m` | Plot, road, scale bar, all room polygons, labels for rooms ≥ 24 m wide and all `EMPLOYEE ONLY` blocks |
| Meso | `145 m < w <= 170 m` | + labels for every room, pictogram overlays (`<= 150 m`), auditorium screen lines (`<= 145 m`) |
| Micro | `w <= 80 m` | + escape-route labels, full room inspection focus; generic security dots remain |

Thresholds in code: labels `vb.w <= 170 || r.w >= 24 || redacted`; pictograms
`vb.w <= 150 && r.w >= 9 && r.h >= 6`; screen lines `vb.w <= 145`; escape labels
`vb.w <= 80`. Label text auto-shortens at " – " / " (" and truncates at 28 chars +
ellipsis, so long names never collide with neighbouring rooms.

### Detail levels (`state.detail` — toolbar button "Detail")

| Level | Extra elements |
|---|---|
| `low` | room blocks + labels only (no seat rows / stalls / trees) |
| `std` (default) | + auditorium screen lines, 3 seat rows, parking stall stripes (5.6 m step), pictograms |
| `high` | + 5 seat rows, denser stall stripes (3.2 m), 6 tree symbols, area · capacity meta lines (vb.w ≤ 140, room ≥ 20 m wide) |

All floors render through the same renderer, so every level (UG -3 … 3. OG and the
outdoor grounds) gets the same detail depth — no schematic-only floors.

## 3. Interaction model

- **Pan** — pointer drag on the SVG; viewBox clamped to the 250 × 180 m plot.
  Drag scale derives from `max(vb.w / rect.w, vb.h / rect.h)` so panning stays
  correct under letterboxing (`preserveAspectRatio="xMidYMid meet"`).
- **Zoom** — toolbar `+`/`−` (`zoomBy(0.8 | 1.25)`), mouse wheel anchored at the
  cursor (`zoomAt`), keyboard `+`, `−`, `0`/`Esc` reset, arrow keys pan.
  Range: 40 m … 250 m viewport width (MIN_W = 40, FULL_W = 250).
- **Floor bar** — one button per `floors` entry (DE/EN), active state synced in
  `CinehausIMapUI.sync()`. Switching floors keeps the current viewBox.
- **Quick filters** — `all · hall · gastro · wc · service · outdoor · mobility`;
  non-matching active-floor rooms get `.imap-dim` (opacity 0.14).
- **Icons toggle** — `[data-imap-icons]` switches the pictogram overlay.
- **Detail toggle** — `[data-imap-detail]` cycles `low → std → high` (`setDetail`).
- **Labels toggle** — `[data-imap-labels]` hides room names (`state.labels`);
  redacted `EMPLOYEE ONLY` blocks always stay visible.
- **Design toggle** — `[data-imap-theme]` switches `data-imap-theme` `dark ↔ light`
  (OpenTopoMap daylight palette).
- **Inspector** — right-hand panel; close button; redacted blocks are inert.

## 4. Layout & framing fixes (UI bugs)

- `.imap-viewport` uses `aspect-ratio: 250 / 180` + `max-height: 76vh` + `overflow:
  hidden`; the SVG is `width/height: 100%` with `preserveAspectRatio="xMidYMid meet"`
  → the full plot is always visible, never clipped, never stretched (fixes the
  Management Center "Galerie: Lageplan (Vector Map)" framing bugs).
- Rev. 109 fix: `.imap-viewport` also caps its width to `calc(76vh * 250 / 180)`
  and `.imap-workspace` centres the row (`justify-content: center`) — in wide
  admin shells the map no longer letterboxes with black bars left/right.
- Toolbar groups use `flex-wrap` so floor buttons, zoom, filters and security
  toggles never clip off narrow admin-shell columns.
- Below 720 px the inspector stacks under the viewport (`flex-direction: column`).
- The visitor gallery tab reuses the same component, removing the old cramped
  `cg-map` widget and its duplicate `galerie_map.js` module.

## 5. Display mode (public cinema screens / digital signage)

Activation:

1. Toolbar button **Display-Ansicht / Display mode** (`[data-imap-display]`),
2. URL parameter `?seite=galerie&tab=lageplan&display=1`, or
3. `imap_render(['mode' => 'display'])` (server-side pre-enabled).

Behaviour:

- adds `.imap-root--display` → toolbar, legend, hint and inspector are hidden;
  the root becomes `position: fixed; inset: 0` and the viewport fills `100vw × 100vh`
  (works in both 16:9 landscape and 9:16 portrait screens, no clipping);
- requests real fullscreen via `root.requestFullscreen()` where available;
- floors auto-cycle every **9 s** in registry order (site → gf → f1 → f2 → f3,
  employee set includes b3/b2/b1); the viewBox resets to full extents on each step
  so every floor renders completely;
- exit via the fixed **"Display-Ansicht beenden"** button (`[data-imap-exit]`) or
  the `Escape` key; the cycle timer stops and fullscreen is released.

## 6. Touch & kiosk ergonomics

- `@media (pointer: coarse)`: map buttons min. 44 × 44 px (≥ 56 px visual paddings
  via 0.5/0.7 rem padding on the default 16 px root), security labels min-height
  44 px, inspector close button 44 × 44 px.
- `touch-action: none` on the SVG enables single-finger pan without page scroll;
  wheel zoom is replaced by `+`/`−` buttons on touch devices.
- 18 px legend glyphs and `1.7–2.2 px` (metre-space) label fonts remain legible
  at the full 250 m extent due to the aspect-locked viewport.

## 7. Verification checklist

- [x] Visitor map: 5 floors only; `EMPLOYEE ONLY` blocks inert, no metadata.
- [x] Employee map: 10 floors (UG -3 … 5. OG); 5 security layers toggleable (incl. 4 assembly points); 86 rooms inspectable; ⚙ settings drawer (display · layers · audio · view) and bus/shuttle simulation (rAF + Web Audio) available in vanilla JS.
- [x] Zoom 40 m–250 m with wheel anchoring and keyboard support.
- [x] Display mode: fullscreen, no chrome, floor cycle 9 s, Escape exits.
- [x] Aspect ratio locked to 250 / 180 — no overflow/clipping in admin shell.
- [x] Detail levels low/std/high + Labels + Design (dark/OpenTopo light) toggles.
- [x] No letterboxing in wide shells (viewport max-width cap + centered workspace).
- [x] All CSS/JS files under the 350-line cap (see 01 doc §8).
