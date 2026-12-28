# ComfyUI Asset Pipeline — Pipeline Specification (Rev. 99)

> **Companion spec:** the full ComfyUI asset spec lives next to this file —
> [`comfyui-asset-spec.md`](comfyui-asset-spec.md). This page is the condensed agent-facing pipeline summary.
> **Companions:** [`asset-pipeline-overview.md`](README.md) ·
> [`fallback-routes.md`](fallback-routes.md) · [`comfyui-recovery.md`](comfyui-recovery.md)
> **Measured:** 2026-12-27 · ComfyUI `0.47.3` launched `main.py --cpu` · host RAM 61 GiB
> **Back to:** [`generators.md`](../generators/README.md)

---

## 1. Overview

The pipeline generates raster assets (banners, concession photos, ticket artwork,
empty-states) by driving a local ComfyUI instance through its HTTP API.

| Fact | Value |
|---|---|
| ComfyUI endpoint | `http://127.0.0.1:8188` |
| Health probe | `GET /system_stats` → `comfyui_version` |
| Pipeline generator | `scripts/generate_cinema_assets.py` |
| Manifest (source of truth) | `scripts/assets_manifest.json` |
| ComfyUI app folder | `/home/daniel/pinokio/api/comfy/app` |
| Model root | `app/models/` below the app folder |

## 2. CLI contract

```bash
python3 scripts/generate_cinema_assets.py --dry-run            # plan only, no changes
python3 scripts/generate_cinema_assets.py                      # run all pending entries
python3 scripts/generate_cinema_assets.py --only <id|tool>[,<id>…]   # CSV: ids or tool names
```

| Flag | Behaviour |
|---|---|
| `--dry-run` | prints the plan; reports tool installation state; downloads/installs nothing |
| `--only` | runs only the listed entry ids or tool names (comma-separated) |
| (default) | walks the manifest and generates every entry whose assets are missing |

Tool detection for routes B–D uses `shutil.which("flatpak")` + `flatpak info <app_id>`;
missing apps are reported as `skipped: flatpak app ai.storyteller.<tool> not installed`.
The pipeline never installs or downloads anything.

## 3. Manifest entry anatomy

Each entry in `scripts/assets_manifest.json` describes one asset task:

| Key | Meaning |
|---|---|
| `id` | unique task id (used by `--only`) |
| `out` | target path under `app/media/` or `app/assets/img/` |
| `prompt` | positive prompt text |
| `model` / `unet`, `clip_l`, `t5`, `vae` | model file selection (SDXL vs Flux style) |
| `steps`, `cfg`, `sampler`, `scheduler` | sampler settings |
| width/height | output resolution |
| `flatpak_argv` | optional argv for flatpak routes B–D (§7) |

## 4. Model selection (CPU box)

| Model | Settings | Measured result | Use? |
|---|---|---|---|
| `sd_image/sd_xl_turbo_1.0_fp16.safetensors` | 4 steps · cfg 1.5 · euler · normal · 1024×512 | **~150 s** incl. first load, ~13 GB | ✅ default fast route |
| `realisticVisionV60B1` (SD1.5) | only steps 12–16 at 512–640 px | 28 steps / 768 px = **>10 min**, interrupted | ⚠️ reduced settings only |
| `flux1-schnell-fp8` | 8 steps — measured 221–248 s/step | **~30 min/image**, 45.4 GB loaded | ❌ not for `--cpu` |

Speed levers: Flux steps `8 → 4`, halve resolution, `sdxl_lcm_lora.safetensors`
(SDXL speed LoRA) exists on disk.

## 5. Model files on disk

ComfyUI model root: `/home/daniel/pinokio/api/comfy/app/models/`

| Folder | Notable files |
|---|---|
| `checkpoints/` | `sd_xl_turbo_1.0_fp16` ✅ · `sd_xl_base_1.0` · `sd_xl_refiner_1.0` · `sd3.5_medium` · `juggernautXL_v8Rundiffusion` · `realisticVisionV60B1_v51HyperVAE` |
| `diffusion_models/` | `flux/flux1-schnell-fp8` ⚠️ · `flux1-dev-fp8` · `flux1-krea-dev_fp8_scaled` · `flux-2-klein-4b/9b` · `Chroma1-HD` · `DreamShaper_8_pruned` |
| `vae/` | `sdxl_vae` · `flux_vae` · `ae.safetensors` |
| `loras/` | `sdxl_lcm_lora` · `sd_xl_offset_example-lora_1.0` · `flux2_berthe_morisot` |
| `text_encoders/` | `clip_l` · `t5xxl_fp8_e4m3fn_scaled` · `t5xxl_fp16` · flux2 encoders |
| `controlnet/` | SD1.5/2.1/3.5/FLUX sets + `controlnet-union-sdxl-1.0` |
| `upscale_models/` | `RealESRGAN_x2/x4.pth` · `4x-UltraSharp.pth` · `4x-AnimeSharp.pth` |
| `clip_vision/` | `clip_vision_g`, `clip_vision_h`, `sigclip_patch14_384` |

## 6. Memory budget (25–30 GB window)

| Rule | Detail |
|---|---|
| Generation window | **25–30 GB RAM** — stay inside it on the 61 GiB host |
| Memory guard | the pipeline calls `POST /free {"unload_models": true, "free_memory": true}` after every task |
| Flux exclusion | `flux1-schnell-fp8` loads ~45.4 GB → MemAvailable collapses to ~1.3 GB — **avoid on `--cpu`** |
| Watch command | `grep MemAvailable /proc/meminfo` while generating |
| Recovery | after an abort + `/free`, MemAvailable recovered 1.3 GB → 48 GB (measured) |

## 7. Flatpak route configuration (`flatpak_argv`)

For routes B–D the manifest entry carries a `flatpak_argv` argv template:

```json
"flatpak_argv": ["--prompt", "…", "--out", "…"]
```

1. Inspect the app CLI first: `flatpak run --command=<cli-binary> <app_id> --help`.
2. Put the argv template into the manifest entry.
3. The pipeline calls `flatpak run <app_id> <flatpak_argv…>` sequentially (no shell).
4. `flatpak_argv: null` → the task is skipped with the hint
   `no flatpak_argv configured (this document §7)`.

## 8. ComfyUI API endpoints used

| Endpoint | Purpose |
|---|---|
| `POST /prompt` | queue a workflow |
| `GET /queue` | inspect running/pending prompts |
| `POST /queue {"clear": true}` | clear pending queue |
| `POST /interrupt` | interrupt the running prompt (next step boundary) |
| `POST /free {"unload_models": true, "free_memory": true}` | unload model, free RAM |
| `GET /history?max_items=N` | check results; interrupted prompts show `status_str: "error"` |
| `GET /view?filename=…&subfolder=…&type=output` | download a generated image |
| `GET /system_stats` | health probe + version |

Observed ComfyUI output locations: `…/pinokio/drive/drives/peers/<id>/output` and
`…/outputs`; the pipeline routes images into `app/media/gallery/`.

## 9. Output conventions

| Asset class | Target |
|---|---|
| Gallery banners / gallery art | `app/media/gallery/` |
| Concession / snack photos | `app/media/gallery/` (via manifest `out`) |
| Ticket artwork | `app/media/tickets/` |
| Seat/screen schematics (VectorCraft) | `app/assets/img/cinema_assets/**/*.svg` |

Seed-media convention (Rev. 66): generated demo media may also live in
`dev_and_test/assets/dev_test_media/` and is seeded into runtime dirs with
`python3 dev_and_test/tools_dev/seed_media_assets.py` (`--link|--copy|--clean|--status`).

## 10. Normal pipeline run (fast model)

```bash
# 1) health check
python3 -c "import json,urllib.request; print(json.load(urllib.request.urlopen('http://127.0.0.1:8188/system_stats'))['system']['comfyui_version'])"

# 2) plan first (no changes)
python3 scripts/generate_cinema_assets.py --dry-run

# 3) run the fast route subset
python3 scripts/generate_cinema_assets.py --only concession_popcorn,concession_drinks,concession_combo,concession_cocktails,ticket_vip_artwork,empty_state_no_screenings,empty_state_no_reservations
```

Switch an entry from Flux back to SDXL-turbo: in `scripts/assets_manifest.json`
replace `unet`/`clip_l`/`t5`/`vae` + `steps 8 cfg 1.0 euler simple` with:

```json
"model": "sd_image/sd_xl_turbo_1.0_fp16.safetensors",
"steps": 4, "cfg": 1.5, "sampler": "euler", "scheduler": "normal"
```

## 11. Troubleshooting

ComfyUI slow, crashed or out of RAM → [`comfyui-recovery.md`](comfyui-recovery.md)
(panic button, observed failure modes, Pinokio restart via `pterm`).
UI fallback behaviour when assets are missing → [`fallback-routes.md`](fallback-routes.md) §5.
