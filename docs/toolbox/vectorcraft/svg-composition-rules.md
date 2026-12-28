# SVG Composition Rules — Technical Vector Reference

> **Companions:** [README.md](README.md) (capability catalogue) ·
> skill `skills/vectorcraft-svg-generation/SKILL.md` (procedure) ·
> role `roles/design-ux/visual-architect.md` (owner)
> **Tool-agnostic:** standard SVG rules — valid for code generators, vector editors
> and AI output alike. Mirrored in `FULL_CINEMA_MANANAGTSYSTEM/docs/toolbox/vectorcraft/`.

## 1. Core principles

1. **Declare the viewBox first** — every SVG starts with a `viewBox`; `width`/`height`
   are optional export hints, never the coordinate system.
2. **Layers are contracts** — semantic groups as named `<g id="…">`, never flattened.
3. **Deterministic output** — identical input ⇒ identical bytes; no RNG, no clock.
4. **Self-contained** — no external fonts, images, stylesheets or scripts.
5. **Accessible** — named graphics carry `role="img"` + `aria-label`; decoration is hidden.
6. **Valid XML** — parse-checked before it leaves the generator or editor.

## 2. ViewBox matrix (per asset class)

| Asset class | viewBox | Grid unit | Safe area |
|---|---|---|---|
| UI icon (micro) | `0 0 16 16` | 1 | 1 unit padding |
| UI icon (small) | `0 0 24 24` | 1 | 2 units padding |
| UI icon (large) | `0 0 32 32` · `0 0 48 48` | 1 | 2.5–3 units padding |
| App icon / favicon source | `0 0 512 512` | 1 | 6–8 % padding |
| Brand mark (logo) | `0 0 256 256` | 1 | 12 % padding |
| Mascot / illustration | `0 0 400 400` · `0 0 800 800` | 1 | 5 % padding |
| Poster graphic | `0 0 400 600` | 1 | 320×520 text-safe zone |
| Banner graphic | `0 0 1600 900` | 1 | 5 % padding |
| Diagram / schematic | content-fit | 8-unit grid | no clipping |

Rules:
- Non-square assets must keep their ratio in the viewBox (2:3 → `400×600`, 16:9 → `1600×900`).
- Never ship `width`/`height`-only SVGs; never use negative viewBox origins for new files.

## 3. Layer taxonomy (named `<g>` groups)

| Layer id | Contents |
|---|---|
| `01_Background` | background plate, wash, optional gradient |
| `02_Structure` | main silhouettes, containers, grid anchors |
| `03_Main_Shapes` | primary forms (icon body, logo mark, mascot body) |
| `04_Details` | strokes, highlights, features, decorative marks |
| `05_Text` | labels, wordmark, captions |
| `06_Guides` | construction grid (optional, excluded from export) |

Rules:
- Element IDs stable and unique — never re-key an ID to match a colour or position.
- One semantic shape per path — no merged mega-paths, no floating fragments.
- Interactive hotspots: `data-*` attributes + `tabindex="0"` + `aria-label`.

## 4. Path-cleanliness rules

- **Closed filled shapes** terminate with `Z`.
- **Absolute commands** (`M`, `L`, `H`, `V`, `C`, `A`) for readable, diffable paths.
- **Precision ≤ 2 decimals** — round coordinates; no micro-jitter numbers.
- **No transform soup** — bake `translate`/`scale`/`rotate` into geometry where possible.
- **No `<image>`** — never embed base64 bitmaps inside SVG.
- **Primitives first** — `rect`, `circle`, `ellipse`, `line`, `polyline`, `polygon`
  whenever they express the shape.
- **Stroke settings explicit** — `stroke-linecap`, `stroke-linejoin`, `stroke-width`
  per family; `fill="none"` on open stroke paths; `currentColor` for UI icons.
- **No `<style>` bloat** — inline presentation attributes or a single scoped `<style>`;
  no `!important`, no CSS frameworks, no external `<link>`.

## 5. Geometric primitives quick reference

| Primitive | Minimal form | Notes |
|---|---|---|
| Rect | `<rect x y width height rx/>` | `rx` for rounded corners; `rx=0` omit |
| Circle | `<circle cx cy r/>` | icons: centre on the grid midpoint |
| Ellipse | `<ellipse cx cy rx ry/>` | non-square only; circles for round elements |
| Line | `<line x1 y1 x2 y2/>` | always with explicit `stroke` |
| Polyline | `<polyline points="…"/>` | open strokes only |
| Polygon | `<polygon points="…"/>` | closed straight-edge shapes |
| Path | `<path d="M … Z"/>` | curves and compound shapes |

- Combine primitives into `<g>` with a shared `fill`/`stroke` instead of repeating attributes.
- Boolean-looking shapes (ring, cut-out) use compound paths with even-odd (`fill-rule="evenodd"`).

## 6. Icon-grid system

| Grid | Live-area padding | Stroke weight | Corner radius | Detail level |
|---|---|---|---|---|
| 16 px | 1 px | 1–1.25 px | 1 px | silhouette only |
| 24 px | 2 px | 1.5–2 px | 2 px | default UI detail |
| 32 px | 2.5 px | 2 px | 2.5 px | +1 detail step |
| 48 px | 3 px | 2.5–3 px | 3 px | full detail |

Rules:
- **One grid per family** — never mix 16/24 grids inside one icon set.
- **One stroke weight, one corner radius, one cap style** per family.
- **Pixel alignment** — stroke centres on half-pixels for odd stroke widths.
- **Silhouette test** — readable at 100 % and at 50 % display size.
- **`currentColor`** — single-tone UI icons inherit the theme colour.
- **State variants** (active/hover/disabled) change fill/opacity, never geometry.

## 7. Flat-art & cartoon style tokens

| Token | Flat art | Cartoon / mascot |
|---|---|---|
| Palette | ≤ 5 flat colours + 1 accent | ≤ 5 flat colours + 1 accent |
| Shading | none or one flat shadow tone | max 2 tone steps (cel shading) |
| Outline | optional, uniform weight | consistent outline, round caps |
| Corners | uniform radius | friendly rounded radius |
| Gradients | linear, sparingly | flat tones only |
| Faces | minimal features | expressive, large eyes allowed |
| Perspective | front/orthographic | slight 3/4 view allowed |

Rules:
- Contrast: text-bearing graphics ≥ 4.5:1; other graphics ≥ 3:1.
- Never colour-only meaning — pair with shape, icon, or label.
- Palettes derive from brand tokens; when none exist declare the palette in a comment.

## 8. Text & accessibility

- Root `<svg>`: `role="img"` + `aria-label="…"` (or `aria-labelledby` → `<title>`).
- Decorative graphics: `aria-hidden="true"`, no label.
- Interactive elements: `role="button"`/`<a>` semantics, `tabindex="0"`, `aria-label`,
  keyboard handler (Enter/Space) and a visible focus indicator.
- Escape `&` as `&amp;` in every attribute and text node.
- Text auto-fit: shrink as length grows (e.g. ≤ 22 chars → size A, ≤ 30 → size B,
  longer → wrap 2 lines); never overflow the safe area.
- Fonts: system stack (`system-ui, sans-serif`) or convert text to paths for portability.
- `prefers-reduced-motion` respected when SMIL/CSS animation is present.

## 9. Determinism rules

- Derive everything from the input data — title, id, palette, geometry.
- No `random`, no timestamps, no environment-dependent ordering.
- Stable key order and stable attribute order when serialising.
- Same input ⇒ byte-identical output on re-run (diff-clean regeneration).
- Idempotent overwrite: re-running replaces identical bytes, never appends.

## 10. Export & validation checklist

- [ ] XML parses with zero errors (any XML parser / `xmllint`).
- [ ] `viewBox` declared and matched to §2.
- [ ] Six-layer taxonomy where applicable; file not flattened.
- [ ] Closed paths; no floating fragments; no `<image>`; no external references.
- [ ] Icon family: one grid, stroke weight, radius, cap style (§6).
- [ ] Palette within §7 limits; contrast ≥ 4.5:1 for text marks.
- [ ] `role="img"` + `aria-label` or `aria-hidden="true"` (§8).
- [ ] Deterministic re-run yields identical bytes (§9).
- [ ] Opens non-flattened in common vector editors and as `<img src="…svg">`.

