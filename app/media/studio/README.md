# app/media/studio — Media Studio module (Rev. 108)

Self-contained PHP media pipeline inside `app/media`: luxury-cinema style and lighting
presets, ComfyUI workflow runner, custom asset library, masking/inpainting, comic SVG
tools and Krita / Inkscape / GIMP / Photocraft handoff. No framework, no Composer, no
extension beyond PHP stdlib (`curl`, `json`, `zlib`; GD optional).

**Full contract:** [`docs/toolbox/pipelines/media-studio.md`](../../../docs/toolbox/pipelines/media-studio.md).

## 1. Folder map

| Path | Content |
|---|---|
| `bootstrap.php` | explicit require order (no autoloader), defines `MEDIA_STUDIO_ROOT` |
| `cli.php` + `cli/` | CLI dispatcher and command implementations |
| `presets/styles.json` | 9 style presets: photoreal / luxury cinema, cartoon, vector, 4 comic variants |
| `presets/lighting.json` | 6 lighting presets with prompt + ControlNet modifiers |
| `presets/formats.json` | cinema formats: poster 2:3, events, scenes, backdrops, safe zones |
| `workflows/*.api.json` | ComfyUI API graphs with `{{token}}` placeholders (see `workflows/README.md`) |
| `src/` | the pipeline classes (each file < 350 lines) |
| `library/` | runtime: custom asset files + `library.json` (created on first upload) |
| `state/jobs/` | runtime: one JSON document per job |
| `state/masks/` | runtime: rendered mask PNGs for inpainting |
| `handoff/` | runtime: external tool sessions (source copy + `session.json`) |
| `.htaccess` | Apache 2.4 deny-all — nothing here is public |

## 2. Classes (`src/`)

| Class | Job |
|---|---|
| `MediaPresetLibrary` | load + resolve style / lighting / format presets |
| `MediaPromptComposer` | fixed field order subject → lighting → lens → composition → mood → background → rendering |
| `MediaVramProfile` | 25–30 GB VRAM window, sampling per style band, hires size, `/system_stats` assessment |
| `MediaComfyGraphs` | resolve workflow JSON tokens, validate graphs |
| `MediaComfyClient` | ComfyUI REST: `/system_stats`, `/prompt`, `/history`, `/queue`, `/interrupt`, `/free`, `/upload/image`, `/view` |
| `MediaJobStore` | job records under `state/jobs/` (queued → running → done/failed) |
| `MediaComfyRunner` | upload inputs → queue → poll with backoff → download → store + sidecar |
| `MediaStudio` | facade: `plan_generate`, `plan_edit`, `plan_inpaint`, `plan_upscale`, `runner()` |
| `MediaStudioReferences` | `controlnet()` and `ipadapter()` reference plans |
| `MediaAssetLibrary` | custom uploads (extension whitelist, magic bytes, 16 MB cap, sha256 dedupe) |
| `MediaMaskCanvas` | mask document: brush strokes, rects, ellipses, feather, invert, auto subject |
| `MediaMaskRenderer` | pure-PHP rasterizer → mask PNG (alpha) + SVG preview + box blur |
| `MediaComicToolkit` | halftone pattern, ink-outline filter, panel layouts, storyboard, speech bubbles |
| `MediaVectorPipeline` | SVG sanitize/validate/export, safe-zone guides, Inkscape/potrace argv, `run_command` |
| `MediaLayeredExport` | `.ora` / `.kra` layer archives (stored-ZIP writer, no zip extension) |
| `MediaExternalBridge` | tool detect, handoff sessions, re-import watcher, mask feathering |

Every external call returns `['ok'=>bool,'data'=>mixed,'error'=>string]` and never throws.

## 3. CLI quick reference

```bash
php app/media/studio/cli.php health
php app/media/studio/cli.php presets [styles|lighting|formats] [--json]
php app/media/studio/cli.php compose --subject="velvet lounge" --style=luxury_cinema --lighting=candlelight_lounge
php app/media/studio/cli.php generate --subject="..." --format=poster_cinema_2x3 --dry-run
php app/media/studio/cli.php generate --subject="..." --format=scene_scope_239 --engine=sdxl --name=lounge-scene
php app/media/studio/cli.php edit --image=media/gallery/x.png --instruction="warmer grade" --strength=0.4
php app/media/studio/cli.php inpaint --image=media/movies/posters/y.png --prompt="..." --mask=auto
php app/media/studio/cli.php upscale --image=media/movies/posters/y.png
php app/media/studio/cli.php upload --file=/tmp/logo.png --kind=logo
php app/media/studio/cli.php assets [--kind=logo]
php app/media/studio/cli.php comic --layout=grid_2x2 --out=media/studio-exports/panels.svg
php app/media/studio/cli.php open --tool=krita --asset=media/movies/posters/y.png [--run]
php app/media/studio/cli.php reimport
php app/media/studio/cli.php status [--job=ms_...]
```

`generate` also accepts `--controlnet-image=media/...` and `--ipadapter-image=media/...`
(`--ipadapter-model=<file>` required), `--engine=sdxl|flux|turbo`, `--no-refiner`,
`--seed=N`, `--model=<checkpoint>`.

## 4. Runtime rules

- Outputs land in `app/media/` (posters, backdrops, events, scenes, gallery); existing
  finals are never overwritten — the runner bumps `<name>_v2`, `_v3`, …
- Every stored raster gets a `<file>.license.txt` provenance sidecar (template, style,
  lighting, format, model, seed, prompt, negative).
- Targets must stay inside `app/media/` (path guard in runner, library and bridges).
- ComfyUI endpoint: `COMFYUI_URL` → `KINO_IMG_BASE_URL` → `http://127.0.0.1:8188`; an
  AUTOMATIC1111 `/sdapi` URL is rejected. Optional bearer: `KINO_IMG_API_KEY`.
- Handoff copies live under `handoff/<session>/`; re-import writes `<base>_vNN.<ext>`
  and keeps layered sources as `<base>_vNN.source.<ext>`.

## 5. Gates

```bash
php -l app/media/studio/**/*.php                    # syntax (host gate)
python3 -m unittest dev_and_test/tests/test_media_studio_static.py
python3 dev_and_test/tools_dev/code_audit.py
```

ComfyUI, GD, Krita, Inkscape, GIMP, potrace and flatpak are optional at runtime; the
module degrades with a clear error instead of throwing.
