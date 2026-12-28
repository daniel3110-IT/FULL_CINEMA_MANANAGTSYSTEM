# toolbox/templates/visual_assets/ — Multi-Purpose Production Templates

> **What this folder is:** ready-to-use prompt blueprints, layout grids and export
> specs for commercial and creative visual asset production.
> **Tool-agnostic:** the latitude applies to HTML/CSS, PDF, SVG, raster editors,
> design software or print pipelines — no specific tool required.
> **Mirror:** synced copy lives in `FULL_CINEMA_MANANAGTSYSTEM/docs/toolbox/templates/visual_assets/`.
> **English only · Dev/Test only** (`AGENTS.md` §2e).

## 1. Files

| File | Domain | Templates inside |
|---|---|---|
| [`marketing-print.md`](marketing-print.md) | Marketing & Print | Posters · banners · flyers · billboards · social media ads · cinema promo visuals |
| [`business-docs.md`](business-docs.md) | Business & Operations | Invoices (Rechnungen) · receipts · letterheads · presentations · reports · UI/UX wireframes |
| [`content-branding.md`](content-branding.md) | Content & Branding | Memes · thumbnails · stickers · editorial illustrations · character sheets |

## 2. Trigger conditions

Load a template document when the task involves designing or producing any of the
asset types listed in §1 — or when an existing layout must be audited against
safe-zone, DPI, colour-profile or typography-hierarchy rules.

## 3. Shared universal rules (apply to every template)

| Rule | Value |
|---|---|
| Spacing base unit | 8 pt (4 pt half step) |
| Typography hierarchy | ≤ 3 size steps + 1 display size per layout |
| Body measure | 45–75 characters per line |
| Contrast | text ≥ 4.5:1 · large text ≥ 3:1 |
| One primary CTA / one logo per layout | yes |
| Print DPI | 300 DPI at final size (large format: scale-declared) |
| Print colour | CMYK · bleed 3 mm · inner safe ≥ 5 mm |
| Screen colour | sRGB · margins 5–8 % per edge |
| Web export budgets | WebP/AVIF per `toolbox/photocraft/prompt-patterns.md` §7 |

## 4. Usage examples

```
# plan a cinema promo campaign
toolbox/templates/visual_assets/marketing-print.md   (§5 cinema promo)
toolbox/photocraft/prompt-patterns.md                (hero image prompt)

# design an invoice or receipt template
toolbox/templates/visual_assets/business-docs.md     (§2/§3)

# produce a YouTube thumbnail pack
toolbox/templates/visual_assets/content-branding.md  (§2 thumbnails)
```

## 5. Related (template library — not copied into project repos)

| Artifact | Path (template library) |
|---|---|
| Layout operator skill | `skills/commercial-layout-templates/SKILL.md` |
| Photoreal prompt skill | `skills/photocraft-prompt-engineering/SKILL.md` |
| Vector/SVG skill | `skills/vectorcraft-svg-generation/SKILL.md` |
| Specialist role (brand/print) | `roles/design-ux/brand-media-designer.md` |
| Specialist role (vector) | `roles/design-ux/visual-architect.md` |
