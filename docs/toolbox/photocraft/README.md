# toolbox/photocraft/ — PhotoCraft: Photoreal & Raster Asset Catalogue

> **What this folder is:** the capability catalogue for photorealistic imagery —
> image generation, composition and post-processing workflows, ultra-high-resolution
> / ultra-lightweight web-optimized assets (WebP/AVIF), product mockups and
> cinematic visuals.
> **Tool-agnostic:** the rules apply to any image generator, camera workflow or
> raster editor alike — no specific tool or software is required.
> **Mirror:** synced copy lives in `FULL_CINEMA_MANANAGTSYSTEM/docs/toolbox/photocraft/`.
> **English only · Dev/Test only** (`AGENTS.md` §2e).

## 1. Files

| File | Content |
|---|---|
| `README.md` | This file — capability overview, triggers, usage |
| [`prompt-patterns.md`](prompt-patterns.md) | Reusable prompt building blocks, lighting/lens tables, resolution ladder, WebP/AVIF compression specs |

## 2. Trigger conditions

Load this module when the task involves:

- Photorealistic imagery, hero images, banners or editorial photos.
- Product mockups and packshots.
- Cinematic stills, film-style promo visuals or genre artwork.
- Ultra-high-resolution masters and ultra-lightweight web exports (WebP/AVIF).
- Post-processing: crop ladders, compression, metadata stripping, format fallback.
- Image-generation prompt composition or prompt iteration.

## 3. Usage examples

```
# photoreal hero image → read the skill first, then the prompt tables
skills/photocraft-prompt-engineering/SKILL.md
toolbox/photocraft/prompt-patterns.md   (§1–§5)

# web optimization only → resolution ladder + compression spec
toolbox/photocraft/prompt-patterns.md   (§6–§7)

# product mockup → intent card + lighting (studio) + lens (85 mm)
skills/photocraft-prompt-engineering/SKILL.md   (§2–§4)
```

## 4. Related (template library — not copied into project repos)

| Artifact | Path (template library) |
|---|---|
| Operator skill (procedure) | `skills/photocraft-prompt-engineering/SKILL.md` |
| Specialist role | `roles/design-ux/brand-media-designer.md` |
| Vector counterpart | `toolbox/vectorcraft/README.md` |
| Commercial layout templates | `toolbox/templates/visual_assets/README.md` |

## 5. Guardrails

- **Tier 1 first** — deterministic SVG/code graphics before any expensive model run
  (`AGENTS.md` §2c gate for escalation).
- **No hotlinks** — generated/owned assets live locally and are versioned.
- **Byte budgets are part of the brief** — WebP/AVIF targets apply to every web asset.
- **No real-person likeness or brand marks** unless rights are cleared.
- **≤ 350 lines per file** (`AGENTS.md` §2d) — split before growing.
