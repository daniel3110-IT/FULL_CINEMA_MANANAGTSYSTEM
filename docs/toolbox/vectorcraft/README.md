# toolbox/vectorcraft/ — VectorCraft: SVG & Vector Asset Catalogue

> **What this folder is:** the capability catalogue for scalable vector production —
> SVG icons, UI/app icons, brand logos, cartoons, mascots, illustrations, diagrams
> and clean geometric shapes.
> **Tool-agnostic:** the rules apply to hand-coded SVG, script generators, vector
> editors (Inkscape · Figma · Illustrator) and AI output alike — no specific tool
> or software is required.
> **Mirror:** synced copy lives in `FULL_CINEMA_MANANAGTSYSTEM/docs/toolbox/vectorcraft/`.
> **English only · Dev/Test only** (`AGENTS.md` §2e).

## 1. Files

| File | Content |
|---|---|
| `README.md` | This file — capability overview, triggers, usage |
| [`svg-composition-rules.md`](svg-composition-rules.md) | Technical reference — viewBox matrix, layer taxonomy, path rules, icon grids, geometric primitives, export checklist |

## 2. Trigger conditions

Load this module when the task involves:

- UI / app icons or favicon families (any grid: 16 · 24 · 32 · 48 px).
- Brand logos, wordmarks or monograms.
- Cartoons, mascots, flat illustrations or editorial vector art.
- Diagrams, schematics or geometric shape systems.
- Refactoring messy, flattened or invalid SVG.
- Auditing icon-family consistency (grid, stroke weight, corner radius).

## 3. Usage examples

```
# generate a 24 px icon family → read only these two
skills/vectorcraft-svg-generation/SKILL.md
toolbox/vectorcraft/svg-composition-rules.md

# refactor an inconsistent icon set → start at the skill, then §6 of the rules
skills/vectorcraft-svg-generation/SKILL.md   (§6 icon-grid rules)

# choose a viewBox for a mascot or poster graphic → rules §3 viewBox matrix
toolbox/vectorcraft/svg-composition-rules.md   (§3)
```

## 4. Related (template library — not copied into project repos)

| Artifact | Path (template library) |
|---|---|
| Operator skill (procedure) | `skills/vectorcraft-svg-generation/SKILL.md` |
| Specialist role | `roles/design-ux/visual-architect.md` |
| Photoreal counterpart | `toolbox/photocraft/README.md` |
| Commercial layout templates | `toolbox/templates/visual_assets/README.md` |

## 5. Guardrails

- **Deterministic first** — generated SVG must re-run to identical bytes; no RNG, no clock.
- **Accessible by default** — `role="img"` + `aria-label`; decorative ⇒ `aria-hidden="true"`.
- **Non-flattened export** — named `<g>` layers survive vector-editor round-trips.
- **No external references** — no remote fonts, sprites, stylesheets or embedded rasters.
- **≤ 350 lines per file** (`AGENTS.md` §2d) — split before growing.
