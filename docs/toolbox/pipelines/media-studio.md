# media-studio.md — Media Studio module (Rev. 108)

> **Status:** implemented (code + presets + workflow JSON + static gate) · **Date:** 2026-12-28
> **Scope:** `app/media/studio/` — generation, editing, inpainting, comic/vector tools and
> external-tool handoff on top of the local ComfyUI backend.
> **Module guide:** `app/media/studio/README.md` · **Graphs:** `app/media/studio/workflows/README.md`
> **Predecessors:** [`comfyui-asset-spec.md`](comfyui-asset-spec.md) (Rev. 99 batch pipeline),
> [`comfyui-pipeline.md`](comfyui-pipeline.md), [`fallback-routes.md`](fallback-routes.md).

---

## 1. Deliverables

| Deliverable | Path |
|---|---|
| Preset documents (styles, lighting, formats) | `app/media/studio/presets/*.json` |
| ComfyUI API graphs (8 templates, `{{token}}` placeholders) | `app/media/studio/workflows/*.api.json` |
| Pipeline classes (16 files, each < 350 lines) | `app/media/studio/src/` |
| CLI (13 commands) | `app/media/studio/cli.php` + `cli/` |
| Web-access guard | `app/media/studio/.htaccess` |
| Static gate | `dev_and_test/tests/test_media_studio_static.py` |

## 2. Style presets (`presets/styles.json`, 9 entries)

| id | family / band | character |
|---|---|---|
| `luxury_cinema` (default) | photorealism / photoreal | 35mm anamorphic, film grain, lens flares, moody luxury interior, dramatic grade |
| `imax_epic` | photorealism / photoreal | 70mm IMAX clarity, deep focus, epic scale |
| `film_noir_luxury` | photorealism / photoreal | high-contrast noir, champagne key, wet reflections |
| `cartoon_art` | cartoon / illustrative | cel shading, bold outlines, two-tone fills |
| `vector_art` | vector / vector | flat vector craft, closed paths, five colours + one accent |
| `comic_graphic_novel` | comic / comic | heavy ink, cross-hatching, muted palette |
| `comic_ink_noir` | comic / comic | pure ink shadows, halftone accents |
| `comic_halftone_pop` | comic / comic | pop-art primaries, halftone dots, thick outlines |
| `comic_manga_anime` | comic / comic | screentone, speed lines, cel shading |

Rule: one style per prompt — bands are never mixed (`MediaPromptComposer` uses a single
style record; the negative prompt bans the opposite band).

## 3. Lighting presets (`presets/lighting.json`, 6 entries)

| id | prompt modifiers | ControlNet hint |
|---|---|---|
| `golden_hour` | golden hour, golden rim light, long shadows | depth 0.45 (0.0–0.60) |
| `chiaroscuro_low_key` | low-key lighting, chiaroscuro, hard key light | depth 0.55 (0.0–0.70) |
| `volumetric_god_rays` | volumetric lighting, god rays, light shafts | depth 0.60 (0.0–0.65) |
| `neon_rim_light` | neon rim light, rim light, wet reflections | depth 0.50 (0.0–0.60) |
| `soft_studio_key` (default) | softbox key light, studio lighting, soft fill | depth 0.35 (0.0–0.50) |
| `candlelight_lounge` | candlelight, warm practical lights, amber glow | depth 0.45 (0.0–0.60) |

Each preset also carries a negative add-on (e.g. low-key bans "flat lighting, washed out")
and a mood phrase merged into the composer field order.

## 4. Cinema formats & safe zones (`presets/formats.json`, 7 entries)

| id | use | aspect | base → output px | target dir |
|---|---|---|---|---|
| `poster_cinema_2x3` | poster | 2:3 | 832×1216 → 2048×3072 | `app/media/movies/placeholderposter` |
| `backdrop_cinema_16x9` | backdrop | 16:9 | 1024×576 → 1920×1080 | `app/media/movies/backdrops` |
| `event_premiere_banner` | event | 16:9 | 1024×576 → 1920×1080 | `app/media/events` |
| `event_special_screening` | event | 4:5 | 896×1152 → 1080×1350 | `app/media/events` |
| `event_vip_night` | event | 12:5 | 1280×512 → 1920×768 | `app/media/events` |
| `scene_widescreen_16x9` | scene | 16:9 | 1024×576 → 1920×1080 | `app/media/scenes` |
| `scene_scope_239` | scene | 2.39:1 | 1536×640 → 2048×856 | `app/media/scenes` |

The poster format ships three normalised safe zones — `title_safe` (0.60–0.76 of the
height), `billing_block` (0.86–0.96) and `top_margin` (0.05–0.13) — which feed
`MediaVectorPipeline::safe_zone_guides()` (Inkscape layout guide) and
`MediaMaskCanvas::auto_zone()` (masked regeneration of a zone).

## 5. ComfyUI workflow management

- Graphs are API-format JSON only (`<node-id>` → `class_type` + `inputs`).
- Parameters are injected via `{{token}}`; `MediaComfyGraphs::build()` reports every
  missing token and validates node links before anything is queued.
- Template inventory + node requirements: `app/media/studio/workflows/README.md`.
- Custom-node dependency: the `ipadapter` template needs `ComfyUI_IPAdapter_plus`
  (UNVERIFIED on this workstation); all other graphs use ComfyUI core nodes.

## 6. VRAM profile — 25–30 GB window

| Item | Value |
|---|---|
| Window | `MediaVramProfile::WINDOW_MIN_GB` 25 · `WINDOW_MAX_GB` 30 |
| Launch | `--highvram --preview-method taesd`; avoid `--lowvram`, `--novram`, `--cpu` |
| Sampler per band | photoreal 30 steps / cfg 5.0; comic 30 / 6.0; vector 28 / 6.5; illustrative 28 / 6.0; all `dpmpp_2m` + `karras` |
| Flux | 8 steps, cfg 1.0, `euler` / `simple` (step-distilled schnell) |
| Turbo preview | 6 steps, cfg 1.5, `euler` / `normal` (SDXL-turbo) |
| Hires pass | latent ×1.5, capped at 2.3 MP, then refiner (`sd_xl_refiner_1.0`, 12 steps, cfg 6.0, denoise 0.35) |
| Readiness | ≥ 12 GB free VRAM → `ready`, ≥ 6 GB → `tight`, else `low`; no GPU → `cpu-only` |

`MediaVramProfile::assess()` reads `devices[].vram_total / vram_free` from
`GET /system_stats`; `cli.php health` prints the verdict.

## 7. Request flow (`MediaComfyRunner`)

1. `MediaStudio::plan_*` → composer + preset lookup → `{template, params, inputs, target, meta}`.
2. Job record created (`state/jobs/<id>.json`, state `queued`).
3. Input images (edit / inpaint / reference) uploaded via `POST /upload/image` into the
   ComfyUI `studio/` subfolder; the returned reference fills the input token.
4. `MediaComfyGraphs::build()` → `POST /prompt` → `prompt_id` (state `running`).
5. Poll `GET /history/{prompt_id}` — 1 s → 5 s backoff, hard deadline (`max_wait`, default 900 s).
6. Download first image via `GET /view`, store under `app/media/...` (bump `_vNN`),
   write `<file>.license.txt` sidecar, mark job `done`.
7. Errors (`status_str: error`, timeout, HTTP failure) mark the job `failed` and return the
   standard envelope — the CLI exit code is 1.

## 8. Custom assets, editing, inpainting

| Feature | Implementation |
|---|---|
| Custom uploads | `MediaAssetLibrary::import()` — kinds `base`, `edit_target`, `logo`, `controlnet`, `ipadapter_style`, `ipadapter_face`, `mask`, `segmentation`; raster whitelist + SVG for `logo`/`base`; magic-byte sniff; 16 MB cap; sha256 dedupe; files under `library/files/` |
| Register existing | `MediaAssetLibrary::register('media/...', kind)` indexes a generated file without copying |
| Image-to-image | `MediaStudio::plan_edit()` → `img2img` graph, `denoise` = `--strength` or the style `denoise_hint` |
| Inpainting | `MediaStudio::plan_inpaint()` → `inpaint` graph (`VAEEncodeForInpaint`, `grow_mask_by` 8) |
| Mask canvas | `MediaMaskCanvas` document: `add_stroke` (brush / erase), `add_rect`, `add_ellipse`, `set_feather`, `invert`, `auto_subject`, `auto_zone`, `from_json` |
| Mask raster | `MediaMaskRenderer` — pure-PHP disc stamps, two-pass box blur, RGBA PNG (alpha = coverage) |
| External masks | `MediaExternalBridge::feather_mask_png()` (GD) re-feathers masks exported by GIMP/Krita/ComfyUI |

## 9. Comic & vector tools

| Function | Output |
|---|---|
| `MediaComicToolkit::halftone_pattern()` | `<pattern>` dot screen for halftone shading |
| `MediaComicToolkit::ink_outline_filter()` | `<filter>` dilate + outline merge for ink enhancement |
| `MediaComicToolkit::panel_layout()` | pixel frames + guide SVG; layouts `grid_2x2`, `strip_3`, `columns_3`, `hero_left`, `hero_top`, `wide_pair`, `manga_page` |
| `MediaComicToolkit::storyboard_sheet()` | numbered contact sheet with wrapped captions |
| `MediaComicToolkit::speech_bubble()` / `caption_box()` | speech, thought, shout, whisper bubbles and narration boxes (XML-escaped, wrapped text) |
| `MediaVectorPipeline::sanitize_svg()` / `export_svg()` | strips script / foreignObject / inline handlers / external refs, validates XML, writes under `media/` |
| `MediaVectorPipeline::inkscape_command()` / `trace_command()` | Inkscape PNG/plain-SVG argv, potrace trace argv (hint: VectorCraft flatpak when absent) |

## 10. External creative tools

| Tool | Handoff | Layered export | Re-import |
|---|---|---|---|
| Krita | `handoff('krita', asset)` → session copy + `.kra` wrapper (`MediaLayeredExport::krita`) | `.kra` (maindoc.xml + layers + mergedimage) and `.ora` | watcher copies edited file back as `_vNN` |
| Inkscape | `handoff('inkscape', asset)` | plain-SVG export argv, safe-zone guide sheet | edited `.svg` re-imported |
| GIMP | `handoff('gimp', asset)` | `.ora` interchange (GIMP opens OpenRaster) | edited `.png` + `.xcf` source kept |
| Photocraft | `handoff('photocraft', asset)` via flatpak `ai.storyteller.photocraft` | — | edited raster re-imported |

- `MediaExternalBridge::detect()` probes PATH binaries first, then `flatpak info <app>`.
- Sessions live in `app/media/studio/handoff/<session>/` with `session.json`.
- `reimport()` writes `<base>_vNN.<ext>` plus `<base>_vNN.source.<ext>` for layered edits,
  never overwriting a final; a provenance sidecar is written as well.
- Krita AI Diffusion shares the same ComfyUI endpoint and model root —
  `MediaExternalBridge::krita_ai_diffusion_settings()`.

## 11. Acceptance gates

```bash
php -l app/media/studio/*.php app/media/studio/src/*.php app/media/studio/cli/*.php
python3 -m unittest dev_and_test/tests/test_media_studio_static.py
python3 dev_and_test/tools_dev/code_audit.py
php app/media/studio/cli.php health            # needs a running ComfyUI
php app/media/studio/cli.php compose --subject="velvet lounge" --format=poster_cinema_2x3 --dry-run
```

## 12. Open points & verification posture

- **UNVERIFIED (host gate):** `php -l`, `cli.php` runs, ComfyUI queue round-trips,
  `.kra`/`.ora` round-trip in Krita/GIMP and the Inkscape/potrace argv were not executed on
  this workstation (no PHP CLI / no terminal shell in the audit session; ComfyUI, Krita,
  GIMP, Inkscape and potrace state as measured in `comfyui-asset-spec.md` §2).
- `ipadapter` graph depends on the `ComfyUI_IPAdapter_plus` node pack.
- The Rev. 99 batch pipeline (`scripts/generate_cinema_assets.py`) stays untouched and
  remains the manifest-driven bulk route; the Media Studio is the interactive/editing route.
