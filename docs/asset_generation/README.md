# Asset generation — routes, fallbacks & recovery (Rev. 99)

> **Purpose:** one entry point for "how do we get pictures when ComfyUI is slow, overloaded or down?"
> Companion: `docs/comfyui-asset-spec.md` (pipeline spec) · `scripts/assets_manifest.json`
> · `scripts/generate_cinema_assets.py` · **Date:** 2026-12-27 (measured on this workstation)

## 1. The generation routes

| Route | Tool | What for | Doc |
|---|---|---|---|
| **A — ComfyUI** (default) | `scripts/generate_cinema_assets.py` → `http://127.0.0.1:8188` | rasters: banners, concessions, ticket artwork, empty-states | `comfyui-asset-spec.md` |
| **B — PhotoCraft** | `ai.storyteller.photocraft` (flatpak) — manifest `photocraft_*` (7 entries) | optional photoreal restyle / variants | `fallbacks-without-comfyui.md` §2 |
| **C — VectorCraft** | `ai.storyteller.vectorcraft` (flatpak) — manifest `vectorcraft` (27 entries) | SVG icons, badges, hall/screen schematics | `fallbacks-without-comfyui.md` §2 |
| **D — PDFCraft** | `ai.storyteller.pdfcraft` (flatpak) — manifest `pdfcraft_*` (2 entries) | printable pass / seat-plan layouts | `fallbacks-without-comfyui.md` §2 |
| **E — Code generation (Tier 1, no AI)** | `app/tools/icon_generator.php`, `app/tools/generate_*.php`, `00_PROJECT_TEMPLATES/scripts/asset_generator/` | icons, hall plans, placeholder SVGs, audio/diagram/3d stubs | `fallbacks-without-comfyui.md` §3 |

## 2. Decision tree — "ComfyUI problem?"

| Situation | Action | Read |
|---|---|---|
| ComfyUI reachable + **fast model** (SDXL-turbo) | normal pipeline run (`--dry-run` first) | `comfyui-asset-spec.md` §10 |
| ComfyUI reachable but **slow / RAM ceiling** hit (e.g. Flux) | abort (interrupt + queue clear + `/free`), switch entry to SDXL-turbo 4 steps, restart `--only <ids>` | `comfyui-recovery.md` §1–§3 |
| ComfyUI **down / crashed** (history empty after restart) | restart via Pinokio `pterm`, or use routes B–E | `comfyui-recovery.md` §4 · `fallbacks-without-comfyui.md` |
| Flatpak not installed (**current state**) | routes B–D report `skipped`; use E or wait for ComfyUI | `fallbacks-without-comfyui.md` §1 |
| Only need something on screen **right now** | UI claims graceful fallbacks (`cinema_asset_url()` → null ⇒ unchanged markup) | `fallbacks-without-comfyui.md` §5 |

## 3. Measured timings & memory (2026-12-27, ComfyUI `--cpu`, 61 GiB RAM host)

| Model · settings | Image | Wall time | RAM footprint | Verdict |
|---|---|---|---|---|
| `sd_xl_turbo_1.0_fp16` · 4 steps · 1024×512 | banner | **~150 s** incl. first load | ~13 GB | ✅ fast route (3 delivered) |
| `realisticVisionV60B1` (SD1.5) · 28 steps · 768×768 | concession | **>10 min**, twice interrupted before completion | — | ⚠️ too slow at 28 steps |
| `flux1-schnell-fp8` · 8 steps · 768×768 | concession | **~30 min** (221–248 s/step; 2/8 after 7:30) | **45,361 MB loaded** → footprint ≈ 39 GB | ❌ not for `--cpu` mode |

- Generation memory window = **25–30 GB** (`comfyui-asset-spec.md` §6). Flux exceeds it:
  MemAvailable fell 41 GB → **1.3 GB**; after abort + `/free` it recovered to **48 GB**.
- A ComfyUI **restart clears `/history` und the queue** (observed 2026-12-27 ~14:56) — the
  running generator dies with it; re-check `/queue` before restarting the pipeline.

## 4. Files in this folder

| File | Content |
|---|---|
| `fallbacks-without-comfyui.md` | PhotoCraft / VectorCraft / PDFCraft routes · code-based Tier-1 generators · local model files · UI fallbacks |
| `comfyui-recovery.md` | panic-button commands (interrupt / queue clear / free) · observed failure modes · fast settings · Pinokio restart · model storage paths |
