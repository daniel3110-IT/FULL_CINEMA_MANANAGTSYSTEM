# app/media/marketing/ — Marketing Asset Storage (Rev. 108)

> Central storage for all generated cinema marketing assets. Pairs with
> `app/media/templates/` (editable base templates) and `app/media/facility/`
> (building/map assets). Language: English (AGENT.md §9).

## Folder taxonomy

| Folder | Purpose |
|---|---|
| `posters/inhouse/` | In-house cinema promotional posters (IMAX, sound, seating, popcorn, vouchers) |
| `posters/events/` | Event & screening posters (Nextcloud data-driven) |
| `ads/inhouse/` | In-house ads for lobby screens and foyer lightboxes |
| `ads/fake-brands/` | Fictional brand commercials, posters and vector logos |
| `ads/web-banners/` | Multi-aspect-ratio web banners (leaderboard, sidebar, hero) |
| `ads/social/` | Social media assets (9:16 Stories/Reels, 1:1, 4:5, 16:9) |
| `mascots/reference-templates/` | Master character reference sheets (turnaround, expressions, swatches) |
| `mascots/comic/` | Main comic mascot poses and action scenes |
| `mascots/kids/` | Dedicated kids' version (softer proportions, playful colors) |
| `vectors/` | Clean vector logos, fake-brand marks, scalable outlines (.svg/.eps) |
| `events/` | Themed event key art (Horror Nights, Halloween, Classics, Sneak, Cult, Kids) |
| `branding_template/` | Test/deco/fake branding seed — 20 Chehaus templates (8 icons, 4 mascot poses, 4 layouts, 4 PDFs, kebab-case). Regenerate: `php dev_and_test/tes_seed/seed_branding_templates.php` or `python3 scripts/generate_templates.py` |

## Naming conventions (binding)

| Type | Pattern | Example |
|---|---|---|
| Poster | `poster-<seq>-<slug>.svg` / `.png` | `poster-001-horror-night-2026.svg` |
| Mascot | `mascot-cinehaus-<variant>.png` (legacy `mascot-owl-*.svg` wrappers) | `mascot-cinehaus-usher-256.png` |
| Fake brand | `logo-<brand>.svg` | `logo-fizzpop.svg` |
| Banner | `banner-<brand>-<format>.svg` | `banner-fizzpop-horizontal.svg` |
| Event art | `event-<type>-<seq>.svg` | `event-horror-night-001.svg` |

Rules:
- **kebab-case only** — no spaces, no umlauts, no uppercase.
- **`<seq>` = zero-padded 3-digit counter** per type (`001`, `002`, …).
- Vector assets use `.svg` by default; `.eps` exported via Inkscape when available.

## Asset lifecycle

`generate` (Tier-1 deterministic / ComfyUI when available) → `review` → `publish`
→ `archive`. Provenance is recorded in manifest files. ComfyUI is currently
stopped (main.py --cpu); all current assets are Tier-1 deterministic SVG/PNG.

## Related

- Editable templates: `app/media/templates/` (editable-images, vectors, documents)
- Facility/map assets: `app/media/facility/` and `app/maps/`
- Pipeline docs: `docs/toolbox/pipelines/` · Media Studio: `app/media/studio/`
