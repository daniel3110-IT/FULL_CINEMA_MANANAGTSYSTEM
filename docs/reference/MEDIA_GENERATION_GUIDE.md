# Media Generation & Asset Sorting Guide (AI Toolbox Workflow)

> How CineHouse / CINEHAUS generates AI media assets with the project-internal
> AI Media Generation Toolbox and sorts them into `app/media/`. Covers the
> Media Expansion III campaign (70 images, 2026-12-31) as the reference run.
> Related: [`site_and_facility/README.md`](site_and_facility/README.md) ·
> [`../../app/media/marketing/ads/ads_catalog.md`](../../app/media/marketing/ads/ads_catalog.md) ·
> [`finops/ledger.md`](finops/ledger.md)

## 1. Toolbox basics

The toolbox lives in `docs/toolbox/ai_toolbox/` (CLI: `python3 -m docs.toolbox.ai_toolbox`).

| Command | Purpose |
|---|---|
| `status` | Providers, budget caps, output-dir health (run before every batch) |
| `models --type image` | Model catalogue (OpenRouter image models etc.) |
| `generate --type image --model <id> --preset <p> --formats png --prompt "<text>"` | single asset |
| `generate ... --reference <file>` | image-to-image / character reference (repeatable, max 10) |
| `generate --type image-edit --ref <f> --markup <png> --variants 2 --format webp --resolution 2K --prompt "<text>"` | multi-reference editing with RGBA markup overlay (Rev. 118) |
| `generate --type video --first-frame <f> --last-frame <f> --duration 8 --resolution 1080p --prompt "<text>"` | text/frame video with native audio (Rev. 118) |
| `generate --type video-edit --ref-media <mp4> --duration -1 --no-audio --prompt "<text>"` | video-to-video style transfer, auto length (Rev. 118) |
| `generate ... --dry-run` | print resolved payload + cost estimate, no API call (Rev. 118) |
| `generate --edit <file> --model <id> --prompt "<text>"` | edit shortcut: image → `image-edit` (ref #1), video → `video-edit` (source); model id is entered manually (empty = plan/`--dry-run` only — Generate requires `--model`, no auto-router fallback), works with `--dry-run` (Rev. 118) |
| `config validate [--project <json>] [--schema <json>] [--json]` | validate project config against `configproject.schema.json` (same core as the GUI „Prüfen", Rev. 118) |
| `presets [--kind camera\|effect\|action] [--json]` | list creative preset slugs: 65 camera moves, 43 video effects, 9 image actions (Rev. 118) |
| `generate --action <slug> --ref <f> --model <id> --prompt "<text>"` | image action (remove_object, remove_people, remove_text, replace_object, relight, background_replace, extend, angles, enhance) → image-edit (Rev. 118) |
| `generate --camera <slug> --effect <slug> --model <id> --prompt "<text>"` | video with camera-move + visual-effect presets (e.g. crash_zoom_in + bullet_time) (Rev. 118) |
| `budget show` / `budget set daily openrouter 15.00` | guardrails (set caps **before** generating) |

Presets (see `presets.py`): `display_landscape` 1920×1080 (16:9) ·
`display_portrait` 1080×1920 (9:16) · `movie_poster` 1080×1620 (2:3) ·
`marketing_banner` 2560×1097 (21:9). Explicit sizes work too (`1280x720`,
`1024x1024`, `1440x1080`).

## 2. Batch workflow (manifest-driven)

1. Write a TSV manifest, one asset per line:
   `out_path|width|height|preset|reference|prompt`
   (`|`-separated; empty reference column = text-to-image).
2. Loop over the manifest calling the toolbox, then **cover-crop + resize to the
   exact target size** with PIL (LANCZOS) and save the final PNG to the target
   path under `app/media/`. Retry up to 3× per row (AGENTS.md §2d rule).
3. Verify every row: file exists, exact dimensions, bytes > 0. Write a campaign
   manifest JSON (`app/media/marketing/ads/media_expansion_iii_manifest.json`)
   recording category/size/bytes per asset.
4. **Output hygiene:** the toolbox writes raw provider files to
   `docs/toolbox/ai_toolbox/output/image-<stamp>.png`. Once an asset is saved
   into `app/media/` the raw file is redundant — delete all `image-*.png` from
   the output folder afterwards (`history.json` stays). No orphaned images may
   remain in the output folder.

## 3. Target folders & naming

| Category | Folder | Naming example |
|---|---|---|
| Cinema / architecture gallery | `app/media/gallery/` | `cinehouse_gallery_<subject>_photoreal_16x9.png` |
| Mascot cartoon branding | `app/media/marketing/inhous_ad_branding/mascot_cartoon/` | `mascot_brand_<scene>_<2d\|3d>_1x1.png` |
| Photoreal in-house ads | `app/media/marketing/inhous_ad_branding/ads_photoreal/` | `branding_ad_<subject>_photoreal_<16x9\|9x16\|1x1>.png` |
| Event artwork | `app/media/marketing/events/` | `event_<theme>_mascot_<9x16\|16x9>.png` |
| Fake-company ads | `app/media/marketing/ads/fake-companies/` | `<company-slug>_<subject>_<ratio>.png` |

Naming rule: category prefix + subject + style (`photoreal`/`2d`/`3d`/`anime`)
+ aspect (`16x9`/`9x16`/`1x1`/`4x3`). Gallery files additionally get bilingual
titles in the `configurations` key `galerie_eintraege` so the gallery shows
proper captions.

**Web optimization (2026-12-31):** all raster assets under `app/media/gallery/`
and `app/media/marketing/` are delivered as **WebP (quality 82)** — the heavy
PNG/JPG originals are removed after conversion (125.5 MB → 7.3 MB, −94 %).
DB paths (`marketing_ads.media_path`, `galerie_eintraege`), manifests and the
ads catalogue use the `.webp` names. Only exception: the four lynx mascot
sprites in `mascots/new_reference/lynx_0*.png` stay PNG (referenced by
`scripts/generate_mascot_icons.py`).

## 4. Visual references

- **Mascot:** anthropomorphic **lynx** cinema usher — midnight-navy suit
  (`#0F172A`/`#1E293B`), champagne-gold trim (`#D4AF37`/`#F3D06B`), white
  shirt, gold bow tie, fur `#D99B66` / cream chest `#F3E5D8`, dark slate
  background `#1A222D`. Reference sprites + prompt guides:
  `app/media/marketing/mascots/new_reference/` (`lynx_01_usher.png`,
  `lynx_02_gastronomy.png`, `lynx_03_vip_gala.png`, `lynx_04_horror.png`,
  `cinehaus_mascot_master_prompt.md`). Always pass a lynx sprite via
  `--reference` for character consistency.
- **Facility:** halls, foyer, restaurant, lounge/stage, open-air arena etc. are
  documented in [`site_and_facility/`](site_and_facility/README.md) (moved from
  `docs/site_and_facility/` on 2026-12-31 — see §5).
- **Fake companies:** the 7 fictional advertisers are documented in
  `app/media/marketing/ads/ads_catalog.md`.

## 5. Relocating reference & media assets

- `docs/site_and_facility/` was moved to **`docs/reference/site_and_facility/`**
  (all repo references updated). When moving doc folders, always:
  1. `git mv`/`mv` the folder,
  2. `grep -rn 'old/path'` across the repo and fix every reference (relative
     markdown links included — verify with a link-check walk),
  3. fix relative links *inside* the moved folder when its depth changed.
- `app/media/` is the single **web root** for runtime assets — generated media
  never stays in `docs/`; it is sorted into `app/media/` and referenced via the
  media helpers (`cinema_asset_url()`, `MEDIA_*` constants in
  `app/includes/media_paths.php`).
- Seat-plan SVGs moved from `app/assets/img/cinema_assets/halls/` to
  `app/media/cinema_assets/halls/` (web root constant
  `MEDIA_CINEMA_ASSETS_WEB`).

## 6. Cost control

- Budget caps are stored in the toolbox config (`budget.total`,
  `daily/monthly openrouter` = 15.00). Each `generate` estimates cost
  (~$0.004/img for `black-forest-labs/flux.2-pro`) and is recorded in
  `docs/toolbox/ai_toolbox/output/history.json`.
- Document every campaign in [`finops/ledger.md`](finops/ledger.md).

## 7. Related manifests

- `app/media/marketing/ads/ai_media_campaign_manifest.json` — Phase II asset set
- `app/media/marketing/ads/media_expansion_iii_manifest.json` — Media Expansion III (70 assets)
- `app/media/display_campaign_manifest.json` — seeded display campaign (Rev. 108)
