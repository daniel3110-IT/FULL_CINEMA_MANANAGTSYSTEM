# PhotoCraft Prompt Patterns — Prompt Blocks, Resolution Ladder & Compression Spec

> **Companions:** [README.md](README.md) (capability catalogue) ·
> skill `skills/photocraft-prompt-engineering/SKILL.md` (procedure) ·
> role `roles/design-ux/brand-media-designer.md` (owner)
> **Tool-agnostic:** reusable prompt building blocks and export targets — applicable
> to any image generator, camera workflow or raster pipeline.
> Mirrored in `FULL_CINEMA_MANANAGTSYSTEM/docs/toolbox/photocraft/`.

## 1. Prompt anatomy (fixed field order)

```
[Subject] + [Lighting] + [Lens/Optics] + [Composition] + [Mood/Palette]
+ [Background] + [Rendering/Quality] + negatives
```

| Field | Answers | Example fragment |
|---|---|---|
| Subject | who/what, material, action | "ceramic espresso cup, steam rising" |
| Lighting | setup + direction + hardness | "soft window light from left, gentle rim" |
| Lens | focal length + aperture | "85 mm, f/2.0, shallow depth of field" |
| Composition | framing + balance + space for copy | "rule of thirds, negative space top-right" |
| Mood/Palette | colour grade + emotion | "warm muted earth palette, calm" |
| Background | setting + separation | "blurred cafe interior, bokeh lights" |
| Rendering | style band + quality | "photorealistic, crisp detail" |
| Negatives | banned artefacts | "no text, no watermark, no logo" |

Rules:
- Keep the field order constant across all variations (honest A/B comparisons).
- Change **one field per iteration**; note the change in the task log.

## 2. Lighting blocks (copy-ready)

| Setup | Prompt fragment |
|---|---|
| Golden hour | "warm golden-hour sunlight, long shadows, low sun" |
| Overcast soft | "soft overcast daylight, even diffuse illumination" |
| Window light | "natural window light, gentle falloff, soft shadow" |
| Three-point studio | "studio three-point lighting, softbox key, fill, rim" |
| Rembrandt | "Rembrandt lighting, triangular cheek highlight, dark backdrop" |
| Butterfly | "butterfly lighting, symmetrical, beauty-dish highlight" |
| Rim / backlight | "strong rim light, halo separation, silhouette edge" |
| Low-key | "low-key lighting, single highlight, deep shadows" |
| High-key | "high-key lighting, bright airy scene, minimal shadows" |
| Practical neon | "practical neon lights in frame, night, reflections" |

## 3. Lens & composition blocks

| Block | Prompt fragment |
|---|---|
| Wide scene | "24 mm wide angle, environmental context" |
| Reportage | "35 mm, natural perspective, candid framing" |
| Neutral | "50 mm, eye-level perspective, natural proportions" |
| Portrait/hero | "85 mm portrait lens, compressed background, f/2.0" |
| Macro | "100 mm macro, extreme detail, shallow focus plane" |
| Tele layering | "70–200 mm telephoto, compressed depth layers" |
| Rule of thirds | "rule-of-thirds framing, balanced subject placement" |
| Copy space | "generous negative space for headline in the top-right" |
| Depth stack | "foreground detail, sharp midground subject, blurred background" |
| Centred hero | "centred symmetrical composition, product hero frame" |

## 4. Style-band presets (pick one band)

| Band | Preset fragment |
|---|---|
| Documentary | "documentary photo, unposed, natural light, slight grain" |
| Editorial | "editorial photography, styled set, magazine quality" |
| Cinematic | "cinematic still, teal-orange grade, anamorphic flare" |
| Studio product | "commercial product photography, seamless backdrop, softbox" |
| 3D render | "clean 3D render, soft global illumination, studio scene" |
| Painterly | "digital painting, visible brush strokes, stylized light" |
| Flat illustration | "flat vector illustration, bold outlines, flat colours" |

## 5. Negative guardrails (always include)

- Universal: "no watermark, no logo, no signature, no caption text, no UI artefacts".
- People: "no extra fingers, no fused limbs, no warped faces".
- Product: "no floating objects, no impossible shadows, no mirrored prompt text".
- Rendering: "no jpeg artefacts, no oversharpening halos, no vignette banding".

## 6. Resolution ladder

| Step | Long edge | Aspect presets | Typical use |
|---|---|---|---|
| Thumb | 320–480 px | 1:1 · 4:5 · 16:9 | list cards, avatars, previews |
| Card | 640–960 px | 1:1 · 4:5 · 16:9 | tiles, blog headers, sidebars |
| Hero | 1280–1920 px | 16:9 · 21:9 | landing hero, full-width banner |
| Retina 2× | 2 × hero | same | only when byte budget allows |
| Print | inch × 300 DPI | per format | physical output |

Conversion helper: `pixels = inches × DPI` — e.g. 10 × 15 cm at 300 DPI → 1181 × 1772 px.

Rules:
- Generate/retain the **largest** needed source; derive smaller variants by downscale (never upscale).
- One master per asset; variants are build artefacts, not new sources.
- Store aspect ratio in the filename or manifest; do not rely on memory.

## 7. Ultra-lightweight web optimization (WebP / AVIF)

| Asset kind | Format order | Byte budget | Quality target |
|---|---|---|---|
| Photoreal hero | AVIF → WebP → JPEG | ≤ 150–250 KB | AVIF q≈50 · WebP q≈75 |
| Photoreal card | AVIF → WebP | ≤ 40–80 KB | WebP q≈70 |
| Thumbnail/avatar | AVIF → WebP | ≤ 15–30 KB | WebP q≈70 |
| Flat graphic/mockup | WebP lossless → PNG | ≤ 100 KB | lossless when flat |
| Icon-sized raster | WebP | ≤ 10 KB | q≈80 |
| Transparent asset | PNG-24 / WebP alpha | ≤ 150 KB | no matte halo |

Markup contract (emitters):
- Always set `width`/`height` attributes (layout stability, no CLS).
- `loading="lazy"` + `decoding="async"` for below-the-fold media.
- `srcset` + `sizes` for card/hero variants (small viewports never fetch heroes).
- `fetchpriority="high"` only on the single LCP hero image.

Post-processing checklist:
- [ ] Crop ladder derived from one master (no repeated generation).
- [ ] EXIF/GPS metadata stripped; colour profile = sRGB for web.
- [ ] Quality step chosen as the **lowest** that holds visual quality (eyeball check).
- [ ] AVIF/WebP variants generated with JPEG/PNG fallback where support matters.
- [ ] Byte budgets from the table above met (verify file sizes).
- [ ] Filenames stable + descriptive (`hero-lounge-1600.avif`, `card-lounge-800.webp`).

## 8. Post-processing workflow (medium-agnostic)

1. **Select** — pick the best candidate; reject any with banned artefacts.
2. **Clean** — remove artefacts/text; fix obvious anatomy/geometry problems.
3. **Crop** — apply the aspect presets from the ladder; keep safe zones.
4. **Grade** — apply the band's colour grade consistently (one LUT/grade per set).
5. **Scale** — downscale with a good resampler; never upscale.
6. **Compress** — encode AVIF/WebP per §7; verify with a byte-count check.
7. **Name & store** — stable descriptive filenames; asset registry updated.
8. **Verify** — render the consuming surface; confirm no broken links or layout shift.

