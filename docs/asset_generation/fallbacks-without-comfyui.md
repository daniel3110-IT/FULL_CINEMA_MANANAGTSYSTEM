# Fallback routes without ComfyUI — PhotoCraft · VectorCraft · PDFCraft · code generation (Rev. 99)

> Companion: `docs/asset_generation/README.md` · `docs/comfyui-asset-spec.md` ·
> `scripts/assets_manifest.json` · Date: 2026-12-27 (state measured on this workstation)

## 1. Flatpak state on this workstation (measured 2026-12-27)

| Check | Result |
|---|---|
| `command -v flatpak` | **not found** |
| `~/.var/app/ai.storyteller.photocraft` / `…vectorcraft` / `…pdfcraft` | ENOENT |
| `~/.local/share/flatpak/app` | ENOENT |
| `/var/lib/flatpak` | ENOENT |

Consequence: the pipeline detects each tool via `shutil.which("flatpak")` +
`flatpak info <app_id>` and reports `skipped: flatpak app ai.storyteller.<tool> not installed`.
**Nothing is ever installed or downloaded by the pipeline.** Once the apps are installed,
re-run `--dry-run` — the environment lines flip from `NOT installed` to `installed`.

## 2. Routes B–D — the three flatpak tools (manifest-driven)

| Tool | app id | Manifest entries | Target after generation |
|---|---|---|---|
| PhotoCraft | `ai.storyteller.photocraft` | 7 × `photocraft_*` (4 concessions, lounge banner, VIP back artwork, 1 empty-state) | `app/media/gallery/*.webp` |
| VectorCraft | `ai.storyteller.vectorcraft` | 27 × `vectorcraft` (seat states, screen schematics, room status, hall types, tickets, payment, badges) | `app/assets/img/cinema_assets/**/*.svg` |
| PDFCraft | `ai.storyteller.pdfcraft` | 2 × `pdfcraft_*` (vip-pass-template.pdf, seat-plan-export.pdf) | `app/media/tickets/`, `app/media/halls/` |

**Manual run (per tool or single id, comma-separated CSV allowed):**

```bash
python3 scripts/generate_cinema_assets.py --only vectorcraft
python3 scripts/generate_cinema_assets.py --only photocraft
python3 scripts/generate_cinema_assets.py --only pdfcraft
python3 scripts/generate_cinema_assets.py --only seat_icon_occupied,ticket_qr_frame
```

**CLI contract (only when an app is installed):**

1. Inspect the app CLI manually first: `flatpak run --command=<cli-binary> <app_id> --help`
   (or `flatpak enter <app_id>` and look into `/app/bin`).
2. Put the argv template into the manifest entry: `"flatpak_argv": ["--prompt", "…", "--out", "…"]`.
3. The pipeline then calls `flatpak run <app_id> <flatpak_argv…>` sequentially (no shell).
   `flatpak_argv: null` → the task is skipped with the hint
   `no flatpak_argv configured (docs/comfyui-asset-spec.md section 7)`.

## 3. Route E — deterministic code generation (Tier 1, no AI, no GPU)

Always available — this is the repo's mandatory Tier-1 layer (AGENT.md §12.2, PIPELINE_SPEC):

| Generator | Command | Output |
|---|---|---|
| Icon system | `php app/tools/icon_generator.php` | `app/assets/img/icons/sprite.svg` (32 `<symbol>`s), 32 single SVGs, `icons.json` — new icon = one `$icons` entry + re-run |
| Hall plans & content graphics | `php app/tools/generate_*.php` (existing generators) | `app/assets/img/cinema_assets/halls/hall_1…9.svg`, content/poster placeholders |
| Poster placeholders | `app/includes/poster.php` (`poster_pfad()`) | `<slug>_placeholder.svg`, `coming_soon_placeholder.svg`, `special_placeholder.svg`, CSS `ch-poster-ersatz` |
| Template generators (stdlib only) | `00_PROJECT_TEMPLATES/scripts/asset_generator/` | icons, audio (WAV), diagrams, 3D placeholders (.obj) |
| Gallery placeholders (already there) | — | `app/media/gallery/Cinehaus_Saal_001.svg`, `Cinehaus_Foyer_002.svg`, `Cinehaus_Abend_003.svg` (default listing shows them) |
| Gallery artwork (Rev. 104) | `python3 app/tools/generate_gallery_art.py` | 8 SVG illustrations → `app/media/gallery/` (Grand Foyer, Projector Beam, VIP Lounge, Popcorn & Concessions, Film Reel, Retro Ticket, Clapperboard, Cinema Marquee) |
| Extra movie posters (Rev. 104) | `python3 app/tools/generate_extra_posters.py` | `<slug>_poster.svg\|png` → `app/media/movies/posters/` for catalogue films missing from the asset_catalog mirror (Life, Parasite) |

Seed-media convention (Rev. 66): generated demo media may additionally live in
`dev_and_test/assets/dev_test_media/` and is seeded into the runtime dirs with
`python3 dev_and_test/tools_dev/seed_media_assets.py` (`--link|--copy|--clean|--status`).

## 4. Local model files on disk (the "hinterlegten Modelle")

ComfyUI model root (from its own log): `/home/daniel/pinokio/api/comfy/app/models/`

| Folder | Notable files |
|---|---|
| `checkpoints/` | `sd_image/sd_xl_turbo_1.0_fp16.safetensors` ✅ · `sd_image/sd_xl_base_1.0` · `sd_xl_refiner_1.0` · `sd3.5_medium` · `juggernautXL_v8Rundiffusion` · `custom_SD/realisticVisionV60B1_v51HyperVAE` |
| `diffusion_models/` | `flux/flux1-schnell-fp8` ⚠️ · `flux1-dev-fp8` · `flux1-krea-dev_fp8_scaled` · `flux-2-klein-4b/9b` · `Chroma1-HD` · `DreamShaper_8_pruned` |
| `vae/` | `sdxl_vae` · `flux_vae` · `ae.safetensors` |
| `loras/` | `sdxl_lcm_lora` · `sd_xl_offset_example-lora_1.0` · `flux2_berthe_morisot` |
| `text_encoders/` | `clip_l` · `t5xxl_fp8_e4m3fn_scaled` · `t5xxl_fp16` · flux2 encoders |
| `controlnet/` | SD1.5/SD2.1/SD3.5/FLUX sets + `sd/controlnet-union-sdxl-1.0 .safetensors` (trailing space!) |
| `upscale_models/` | `RealESRGAN_x2/x4.pth` · `4x-UltraSharp.pth` · `4x-AnimeSharp.pth` |
| `clip_vision/` | `clip_vision_g`, `clip_vision_h`, `sigclip_vision_patch14_384` |

**CPU-suitable picks** (ComfyUI runs with `--cpu`): `sd_xl_turbo_1.0_fp16` (4 steps, measured
~150 s for 1024×512) and SD1.5 `realisticVisionV60B1` **only** with reduced steps/512 px.
**Avoid on CPU:** the Flux family (45 GB RAM, ~30 min/image — see `comfyui-recovery.md` §2).

## 5. What the UI shows when assets are missing (graceful fallbacks)

| UI area | Fallback when the asset file does not exist |
|---|---|
| Seat legend (`seating_legend.php`) | CSS colour swatches `.sitz-legende-farbe` (state icons only replace them when present) |
| Ticket view (`reservation_ticket.php`) | artwork img is simply not rendered (`cinema_asset_url()` → null) |
| Fotogalerie (`gallery.php`) | default listing of whatever is in `app/media/gallery/` (currently 3 banners + 3 SVG placeholders) |
| Everything else | `cinema_asset_url()` returns `null` ⇒ previous markup, no 404, no layout change |

Reminder: the gallery default listing applies only while no `galerie_eintraege` JSON is
configured in `Konfiguration`; with custom gallery entries add new files via Admin → Fotogalerie.
