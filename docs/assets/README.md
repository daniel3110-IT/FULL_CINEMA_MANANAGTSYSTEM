# docs/assets/ — Generated Visual Assets (Documentation Storage)

> **Purpose:** storage for generated visual assets referenced by documentation:
> avatars, mascots, icons, photos, fonts.
> **Generator tools:** [`../toolbox/generators/README.md`](../toolbox/generators/README.md)
> **Last updated:** 2026-12-28

---

## 1. Folder map

| Folder | Holds | Generator doc |
|---|---|---|
| `avatars/` | realistic staff/customer portraits | [`../toolbox/generators/avatars-realistic.md`](../toolbox/generators/avatars-realistic.md) |
| `mascots/` | cinema mascot / brand persona art | [`../toolbox/generators/characters-stylized.md`](../toolbox/generators/characters-stylized.md) |
| `icons/` | icon exports (SVG/PNG), favicon sets | [`../toolbox/generators/icons-favicons.md`](../toolbox/generators/icons-favicons.md) |
| `photos/` | stock photography | [`../toolbox/generators/photography-stock.md`](../toolbox/generators/photography-stock.md) |
| `fonts/` | webfont kits (WOFF2 + license) | [`../toolbox/generators/typography-fonts.md`](../toolbox/generators/typography-fonts.md) |

## 2. Naming conventions (binding)

| Type | Pattern | Example |
|---|---|---|
| Avatar | `avatar-<seq>-<description>.png` | `avatar-001-staff-mgmt-30s-f.png` |
| Mascot | `mascot-<seq>-<description>.png` | `mascot-001-cinema-owl-director.png` |
| Poster / promo | `poster-<seq>-<description>.png` | `poster-001-robot-usher-keys.png` |
| Icon | `icon-<name>.svg` | `icon-ticket.svg` |
| Photo | `photo-<seq>-<description>.jpg` | `photo-001-cinema-hall-red-seats.jpg` |
| Font | `<family>-<weight>.woff2` | `cinehaus-display-700.woff2` |
| Favicon set | `favicon/<name>.<ext>` | `favicon/favicon-32x32.png` |

Rules:
- **kebab-case only** — no spaces, no umlauts, no uppercase in descriptions.
- **`<seq>` = zero-padded 3-digit counter** per type (`001`, `002`, …).
- Severity of the file name: description segment tells the *role* (e.g. `cashier-portrait`).

## 3. Asset log (origin & license tracking)

Every stored asset is logged here — one row per file:

| File | Tool | Date | License / attribution |
|---|---|---|---|
| *(example)* `avatars/avatar-001-staff-mgmt-30s-f.png` | thispersondoesnotexist.com | 2026-12-28 | synthetic face — free use |

> When you add a file, append its row in this table (date + tool + attribution).

## 4. Prompts library

| Target | Generator | Prompt / setting |
|---|---|---|
| Staff portrait | ThisPersonDoesNotExist | (automatic — refresh until suitable; no prompt) |
| Cinema mascot owl | Perchance | `cute cinema mascot owl wearing vintage movie director beret, flat vector art, warm cinema colors, high detail` |
| Popcorn buddy | Perchance | `friendly animated popcorn character, Pixar-style 3D render, bright cheerful, white background` |
| Robot usher | Perchance | `cinematic robot usher holding tickets, anime art style, neon lighting, full body` |
| Hero photo | Unsplash | search `cinema`, `movie theater`, `popcorn`; license filter: free |
| Favicon | Favicon.io | Text generator: `CH` (CineHouse), obsidian background `#090A0F` |

More prompt examples per tool doc inside [`../toolbox/`](../toolbox/generators/README.md).

## 5. Placement rules

1. **Docs assets stay here** (`docs/assets/`) — not in `app/assets/` (runtime) or `dev_and_test/assets/` (test media).
2. **Deployed copies** go to `app/assets/img/` or `app/media/` via the pipeline conventions
   ([`../toolbox/pipelines/comfyui-pipeline.md`](../toolbox/pipelines/comfyui-pipeline.md) §9).
3. **Dev/Test seed media** lives in `dev_and_test/assets/dev_test_media/` (Rev. 66).
4. Keep originals ≤ 2 MB; compress photos to JPEG q≈80.
5. **No secrets or real personal photos** in any asset (AGENTS.md §2e).
