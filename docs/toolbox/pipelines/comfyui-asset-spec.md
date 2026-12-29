# comfyui-asset-spec.md — Cinema Asset Generation Pipeline (Rev. 99)

> **Status:** implemented (pipeline + manifest + UI hooks) · **Scope:** Dev/Test asset
> generation for FULL_CINEMA_MANANAGTSYSTEM · **Date:** 2026-12-27
> Companions: `docs/processes/PIPELINE_SPEC.md` (3-tier pipeline) · `scripts/assets_manifest.json`
> · `scripts/generate_cinema_assets.py` · design source: `docs/architecture/guidelines/DESIGN_SYSTEM.md`

## 1. Purpose & deliverables

| Deliverable | Path |
|---|---|
| Asset catalogue + prompts (machine-readable) | `scripts/assets_manifest.json` |
| Memory-safe multi-tool generator / router | `scripts/generate_cinema_assets.py` |
| ComfyUI workflow graphs (checkpoint + Flux) | `scripts/cinema_asset_workflows.py` |
| Fallback routes & recovery (no ComfyUI · flatpak tools · code gen) | `docs/toolbox/pipelines/README.md` |
| This specification | `docs/toolbox/pipelines/comfyui-asset-spec.md` |
| UI wiring with graceful fallbacks | `app/includes/media_paths.php` · `app/includes/seating_legend.php` · `app/views/seating_chart.php` · `app/views/reservation_ticket.php` · `app/assets/css/seating_chart.css` |

## 2. Verified local environment (measured 2026-12-27)

| Item | Value (source) |
|---|---|
| ComfyUI | 0.47.3 · `http://127.0.0.1:8188` reachable · queue empty (`GET /system_stats`, `/queue`) |
| ComfyUI launch argv | `main.py --cpu` — CPU device only, no dedicated CUDA/ROCm device slot |
| Host RAM | 65,545,363,456 B total (~61 GiB) · ~40.3 GB free at query time |
| PyTorch / Python | 2.7.0+rocm6.3 · 3.10.20 (ComfyUI conda env) |
| Pinokio control plane | `http://127.0.0.1:42000` reachable · pterm = `/home/daniel/pinokio/bin/npm/bin/pterm` |
| ComfyUI output dirs | `…/peers/d1762879399788/output` and `…/outputs` exist (directories) |
| Flatpak apps | **not installed**: `~/.var/app/ai.storyteller.{photocraft,vectorcraft,pdfcraft}` → ENOENT · `~/.local/share/flatpak/app` → ENOENT · the three hashed `stable/<hash>` dirs → ENOENT |
| Python environment | repo convention: plain `python3`, **stdlib only** (no `.venv`, no `docs/ENV_SETUP.md` in this repo) |

### 2.1 Local ComfyUI model inventory (via `/models/*` + `/object_info`)

| Folder | Files used by this pipeline (full list available through the API) |
|---|---|
| checkpoints | `sd_image/sd_xl_turbo_1.0_fp16.safetensors` · `sd_image/sd_xl_base_1.0.safetensors` · `sd_image/sd_xl_refiner_1.0.safetensors` · `sd_image/sd3.5_medium.safetensors` · `juggernautXL_v8Rundiffusion.safetensors` · `custom_SD/realisticVisionV60B1_v51HyperVAE.safetensors` (+ SD1.5/SD2.1/SVD checkpoints) |
| diffusion_models (Flux) | `flux/flux1-schnell-fp8.safetensors` · `flux/flux1-schnell-bnb-nf4.safetensors` · `flux/flux1-dev-fp8.safetensors` · `flux/flux1-krea-dev_fp8_scaled.safetensors` · `flux/flux-2-klein-4b.safetensors` · `flux/flux-2-klein-9b-fp8.safetensors` (+ Chroma1-HD, DreamShaper_8) |
| text_encoders | `clip_l.safetensors` · `t5xxl_fp8_e4m3fn_scaled.safetensors` · `t5xxl_fp16.safetensors` (+ Flux2 mistral/qwen encoders) |
| vae | `sdxl_vae.safetensors` · `flux_vae.safetensors` · `ae.safetensors` |
| loras | `sdxl_lcm_lora.safetensors` · `sd_xl_offset_example-lora_1.0.safetensors` · `flux2_berthe_morisot.safetensors` (…9 total) |
| controlnet | `sd/controlnet-union-sdxl-1.0 .safetensors` (note the trailing space) + SD1.5 / SD2.1 / SD3.5 / FLUX ControlNets |
| upscale_models | `RealESRGAN_x2.pth` · `RealESRGAN_x4.pth` · `4x-UltraSharp.pth` · `4x-AnimeSharp.pth` |
| embeddings | (empty) |

## 3. Tool routing (asset class → tool)

| Asset class | Tool (primary) | Target dir | Rationale |
|---|---|---|---|
| Seat-state icons, screen curvature, room status, UI badges | **VectorCraft** `ai.storyteller.vectorcraft` | `app/assets/img/cinema_assets/icons/{seats,screen,status}/` + `…/badges/` | crisp SVG, `currentColor`, 1.6 px stroke — matches `app/tools/icon_generator.php` |
| Auditorium banners, concession visuals, ticket artwork, empty-state illustrations | **ComfyUI** `/prompt` API (SDXL-turbo / RealisticVision) | `app/media/gallery/` (public Fotogalerie auto-listing) | verified live · local models · no downloads |
| Optional photoreal restyle | **PhotoCraft** `ai.storyteller.photocraft` | `app/media/gallery/` | optional; skipped cleanly while not installed |
| Printable pass / seat-plan layout exports | **PDFCraft** `ai.storyteller.pdfcraft` | `app/media/tickets/` · `app/media/halls/` | optional enhancement — the repo already has pure-PHP PDF receipts (`app/includes/pdf.php`) and QR tickets (`app/includes/qr_ticket.php`); no dependency |

**Tier-1 note (AGENT.md §12.2):** icons/SVGs are code-first in this repo
(`app/tools/icon_generator.php`, 32-icon sprite). The VectorCraft state icons are an
additive layer — until they exist, the existing CSS/sprite rendering stays active.

## 4. Asset catalogue (46 entries — authoritative list: `scripts/assets_manifest.json`)

### 4.1 VectorCraft — 27 vector assets (app/assets, SVG)

| id | Target (under `app/assets/img/cinema_assets/`) | Size |
|---|---|---|
| seat_icon_available / selected / occupied / held / couple / accessible / vip / broken | `icons/seats/seat-{available,selected,occupied,held,couple,accessible,vip,broken}.svg` | 32×32 |
| screen_curvature / screen_flat | `icons/screen/screen-{curved,flat}.svg` | 128×48 |
| room_status_ok / room_status_maintenance | `icons/status/status-{ok,maintenance}.svg` | 24×24 |
| badge_imax / badge_lounge / badge_3d / badge_vip / badge_couple | `badges/badge-{imax,lounge,3d,vip,couple}.svg` | 64×24 |
| hall_type_imax / hall_type_lounge / hall_type_club / hall_type_standard | `icons/halls/type-{imax,lounge,club,standard}.svg` | 48×48 |
| aisle_accessible | `icons/halls/aisle-accessible.svg` | 32×32 |
| ticket_qr_frame / ticket_perforation | `icons/tickets/{qr-frame,ticket-perforation}.svg` | 160×160 / 512×8 |
| payment_cash / payment_card / payment_voucher | `icons/payment/payment-{cash,card,voucher}.svg` | 32×32 |

### 4.2 ComfyUI — 10 raster assets

| id | Target | Size | Model · steps · cfg · sampler/scheduler | Seed |
|---|---|---|---|---|
| hall_banner_imax | `app/media/gallery/auditorium-imax.webp` | 1024×512 | `sd_xl_turbo_1.0_fp16` · 4 · 1.5 · euler/normal | 8101 |
| hall_banner_lounge | `app/media/gallery/auditorium-lounge.webp` | 1024×512 | same | 8102 |
| hall_banner_standard | `app/media/gallery/auditorium-standard.webp` | 1024×512 | same | 8103 |
| concession_popcorn | `app/media/gallery/concession-popcorn.webp` | 768×768 | `flux1-schnell-fp8` (UNET) · 8 · 1.0 · euler/simple | 8201 |
| concession_drinks | `app/media/gallery/concession-drinks.webp` | 768×768 | same | 8202 |
| concession_combo | `app/media/gallery/concession-combo.webp` | 768×768 | same | 8203 |
| concession_cocktails | `app/media/gallery/concession-cocktails.webp` | 768×768 | same | 8204 |
| ticket_vip_artwork | `app/media/gallery/vip-pass-artwork.webp` | 1024×512 | `flux1-schnell-fp8` (UNET) · 8 · 1.0 · euler/simple | 8301 |
| empty_state_no_screenings | `app/media/gallery/empty-state-no-screenings.webp` | 768×512 | same | 8401 |
| empty_state_no_reservations | `app/media/gallery/empty-state-no-reservations.webp` | 768×512 | same | 8402 |

### 4.3 PhotoCraft — 7 photoreal assets (optional, flatpak — currently not installed)

| id | Target |
|---|---|
| photocraft_concession_combo / _popcorn / _drinks / _cocktails | `app/media/gallery/concession-{combo,popcorn,drinks,cocktails}-photocraft.webp` (768×768) |
| photocraft_banner_lounge_luxe | `app/media/gallery/auditorium-lounge-luxe.webp` (1024×512) |
| photocraft_ticket_vip_back | `app/media/gallery/vip-pass-back-artwork.webp` (1024×512) |
| photocraft_empty_state_reservations | `app/media/gallery/empty-state-no-reservations-photocraft.webp` (768×512) |

### 4.4 PDFCraft — 2 print assets (optional, flatpak — currently not installed)

| id | Target |
|---|---|
| pdfcraft_vip_pass | `app/media/tickets/vip-pass-template.pdf` (A4 landscape) |
| pdfcraft_seat_plan_export | `app/media/halls/seat-plan-export.pdf` (A4 portrait) |

## 5. Prompt policy

- `assets[].positive` holds the scene only; the pipeline appends
  `prompt_style.positive_suffix` (obsidian/champagne-gold/cinema mood, **no text**).
- `prompt_style.negative` is the shared negative prompt; an asset-level `negative`
  (PhotoCraft/PDFCraft entries) overrides it.
- Colour vocabulary comes from `tokens.css` (Rev. 84): canvas `#090a0f`, surface `#12141d`,
  accent `#d4af37`, brand gradient `#ff2a5f -> #ff8c00`.
- No rendered text/logo in raster output — all UI copy stays in `__t()` (i18n).
- Flux entries (`unet` key) ignore the negative prompt — the graph encodes an empty
  `CLIPTextEncode` for the negative slot (`weight_dtype: default`, DualCLIPLoader `type: flux`).
  Step-distilled: `flux1-schnell-fp8` runs with 8 steps / cfg 1.0 / euler / simple; an
  optional `guidance` key adds the `FluxGuidance` node for dev-style models.

## 6. Memory budget — dedicated 25–30 GB generation window

**Definition.** The *generation footprint* is measured only for the generation stack and is
independent of the rest of the desktop:

```
footprint_gb = Σ VmRSS(generation PIDs)  +  Σ used VRAM of non-"cpu" devices in /system_stats
generation PIDs = processes whose cmdline contains "comfyui" / "ai.storyteller." /
                  "photocraft" / "vectorcraft" / "pdfcraft"
                  (or "main.py" + a cwd containing "comfy")
```

A shared iGPU draws from system RAM, so `type: "cpu"` VRAM slots are never added on top of
the RSS sum (no double counting). Sources: `/proc/<pid>/status` (stdlib) and ComfyUI
`GET /system_stats` — no `psutil` required.

**Fallback (observed 2026-12-27):** the ComfyUI process is not visible in the shell's
`/proc` namespace (209 PIDs, no `comfy` match). In that case the footprint falls back to
the `MemAvailable` drop against the clean baseline (captured after the initial `/free` +
unload, re-armed after every successful cleanup wait) — a conservative measure that may
include background noise.

**Guardrails** (`scripts/generate_cinema_assets.py`):

| Guardrail | Implementation |
|---|---|
| Strictly sequential | one manifest asset at a time, `batch_size: 1`, no concurrent tools |
| Hard ceiling 30 GB | `ensure_budget()` before every queued task: `footprint_gb <= 30` → proceed; otherwise cleanup |
| Cleanup call | `POST /free` with `{"unload_models": true, "free_memory": true}` |
| Re-entry floor 25 GB | `wait_below_window()` polls every 3 s (timeout 180 s) until footprint `<= 25 GB` |
| Tool switch | always `comfy_free()` + `wait_below_window()` before the next tool starts |
| Abort (fail-closed) | ceiling still exceeded after timeout → queue stops, exit code 1 |

## 7. Flatpak tool contract (only when the apps are installed)

- Detection: `shutil.which("flatpak")` then `flatpak info <app_id>` (exit 0 = installed).
- Invocation: `flatpak run <app_id> <flatpak_argv…>` — argv comes **only** from the
  manifest (`assets[].flatpak_argv`), never guessed. `null` → task is skipped with a hint.
- The operator fills `flatpak_argv` after inspecting the app CLI manually, e.g.
  `flatpak run --command=<cli-binary> <app_id> --help` (or `flatpak enter`).
- On the current machine every flatpak task reports
  `skipped: flatpak app ai.storyteller.<tool> not installed`. No install or download is
  ever triggered by the pipeline.

## 8. Output collection, optimization & routing

1. **Collect** — `POST /prompt` → `prompt_id` → poll `GET /history/{prompt_id}` → for each
   image `GET /view?filename=…&subfolder=…&type=output` into a temp staging dir.
2. **Optimize** — Pillow if importable (exact resize + convert to the manifest format);
   else `ffmpeg` (`-vf scale=W:H` → webp) when on PATH; else raw copy keeping the source
   suffix (the status line reports `copy:<file>`).
3. **Route** — `assets[].target` is repo-root relative; parent dirs are created on demand
   (`app/assets/...` or `app/media/...`). Semantic kebab-case ids; existing finals are
   replaced only by the operator (PIPELINE_SPEC §6: bump `name_vNN` for hand-made revision).

## 9. UI integration & graceful fallbacks (Rev. 99)

| Hook | File | Behaviour |
|---|---|---|
| `cinema_asset_url(string $relative): ?string` | `app/includes/media_paths.php` | returns the web path **only** when the generated file exists under `app/` (whitelist `assets/`+`media/`, `..` guard); `null` otherwise |
| Seat legend state icons | `app/includes/seating_legend.php` | renders `icons/seats/seat-occupied.svg` / `seat-held.svg` instead of the CSS swatch **only when the file exists**; CSS swatch stays the fallback |
| Public gallery (Fotogalerie) | `app/includes/gallery.php` (no code change) | the default listing shows every image in `app/media/gallery/` — delivered rasters appear automatically (title from filename) |
| Ticket view | `app/views/reservation_ticket.php` | optional `media/gallery/vip-pass-artwork.webp` artwork above the form |
| Legend icon size | `app/assets/css/seating_chart.css` | `.sitz-legende-icon { width: 1rem; height: 1rem; }` (token-free size helper, no colours) |

No asset is ever required at runtime: without the generated files the pages render exactly
as before (no 404s, no layout change). The gallery default listing applies only while no
`galerie_eintraege` JSON is configured in `Konfiguration` — with custom gallery entries the
new files must be added via Admin → Fotogalerie (`galerie_eintraege_speichern()`).
Saalplan (`seating_chart`) and hall cards stay untouched — no generated picture is injected
there (client decision 2026-12-27).

## 10. Run & acceptance commands

```bash
# plan only - prints env state, footprint and the filtered asset list (no changes)
python3 scripts/generate_cinema_assets.py --dry-run

# generate the ComfyUI raster set (sequential, memory-guarded)
python3 scripts/generate_cinema_assets.py --only comfyui

# single asset / comma-separated subset
python3 scripts/generate_cinema_assets.py --only hall_banner_imax
python3 scripts/generate_cinema_assets.py --only concession_popcorn,concession_drinks

# gates
python3 -m py_compile scripts/generate_cinema_assets.py
php -l app/includes/media_paths.php && php -l app/includes/seating_legend.php
php -l app/views/seating_chart.php && php -l app/views/reservation_ticket.php
python3 dev_and_test/tools_dev/code_audit.py
```

| Gate | Expected |
|---|---|
| `--dry-run` | exit 0; `[env] ComfyUI … reachable`; flatpak tools `NOT installed (tasks skipped)` |
| `--only comfyui` | 10 lines `[done] … generated (…) -> app/…`; exit 0 when all succeed |
| per-asset error | `[fail] <id>: <Error>: <msg>` — queue continues, exit code 1 at the end |
| memory guard | log lines `[budget] … unloading models` only when the 30 GB ceiling was crossed |
| `code_audit.py` | exit 0 (repo gate, AGENT.md §8) |

## 11. Open points & provenance

- **Generation run status (2026-12-27):** first run delivered the 3 auditorium banners
  (1024×512, ffprobe-verified) — moved to `app/media/gallery/`. At ~14:40 CET the raster
  targets were retargeted to `app/media/gallery/` (public Fotogalerie) and the remaining
  queue restarted with the CSV `--only` filter (popcorn, drinks, combo, cocktails, ticket
  artwork, 2 empty-states). `concession_popcorn` was once interrupted by ComfyUI
  (`execution_interrupted` at KSampler) — the pipeline logged `[fail]` and continued.
  The 27 VectorCraft, 7 PhotoCraft and 2 PDFCraft tasks stay `skipped` until those
  flatpak apps are installed (§7). Observed peak footprint: ~13 GB (MemAvailable
  39.2 → 26.2 GB) — inside the 25–30 GB window. At 14:52 CET the four slow concession
  assets were switched from SD1.5 (28 steps) to `flux/flux1-schnell-fp8` (8 steps, cfg 1.0,
  euler/simple) and the queue restarted via CSV `--only`; the graph builder for checkpoint
  + Flux now lives in `scripts/cinema_asset_workflows.py`. At 14:57 CET ComfyUI restarted
  (history cleared) — all 7 remaining assets (4 concessions, ticket artwork, 2 empty-states)
  now run Flux-only (8 steps) in one queue (PID 61397); the 3 delivered banners stay
  SDXL-turbo output.
- **Model notes:** `flux1-schnell-fp8` (8 steps, cfg 1.0, euler/simple) is the fast Flux
  default; `sd_xl_turbo_1.0_fp16` (4 steps) stays for the 3 delivered banners; upgrade a
  single asset to `juggernautXL_v8Rundiffusion` (25 steps, cfg 5.5, dpmpp_2m/karras) or
  `sd3.5_medium` by editing its manifest entry. Flux dev models take the optional
  `guidance` key (FluxGuidance node).
- **Provenance rule (PIPELINE_SPEC §6):** every generated file maps 1:1 to a manifest entry
  (id, tool, model, seed, prompt) — that JSON *is* the provenance record.
- **Revision:** Rev. 99 · created 2026-12-27 · language: English (AGENT.md §9).
