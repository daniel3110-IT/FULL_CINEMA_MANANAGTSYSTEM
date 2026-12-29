# Asset Generation Pipelines — Routes, Fallbacks & Recovery (Rev. 99)

> **Purpose:** one entry point for "how do we get pictures when ComfyUI is slow,
> overloaded or down?"
> **Companions:** [`comfyui-pipeline.md`](comfyui-pipeline.md) (pipeline spec) ·
> [`fallback-routes.md`](fallback-routes.md) · [`comfyui-recovery.md`](comfyui-recovery.md) ·
> `scripts/assets_manifest.json` · `scripts/generate_cinema_assets.py`
> **Date:** 2026-12-27 (measured on the workstation) · **Back to:** [`generators.md`](../generators/README.md)

---

## 1. The generation routes

| Route | Tool | What for | Doc |
|---|---|---|---|
| **A — ComfyUI** (default) | `scripts/generate_cinema_assets.py` → `http://127.0.0.1:8188` | rasters: banners, concessions, ticket artwork, empty-states | [`comfyui-pipeline.md`](comfyui-pipeline.md) |
| **B — PhotoCraft** | `ai.storyteller.photocraft` (flatpak) — manifest `photocraft_*` (7 entries) | optional photoreal restyle / variants | [`fallback-routes.md`](fallback-routes.md) §2 |
| **C — VectorCraft** | `ai.storyteller.vectorcraft` (flatpak) — manifest `vectorcraft` (27 entries) | SVG icons, badges, hall/screen schematics | [`fallback-routes.md`](fallback-routes.md) §2 |
| **D — PDFCraft** | `ai.storyteller.pdfcraft` (flatpak) — manifest `pdfcraft_*` (2 entries) | printable pass / seat-plan layouts | [`fallback-routes.md`](fallback-routes.md) §2 |
| **E — Code generation (Tier 1, no AI)** | `app/tools/icon_generator.php`, `app/tools/generate_*.php`, asset_generator | icons, hall plans, placeholder SVGs, audio/diagram/3d stubs | [`fallback-routes.md`](fallback-routes.md) §3 |

## 2. Decision tree — "ComfyUI problem?"

| Situation | Action | Read |
|---|---|---|
| ComfyUI reachable + **fast model** (SDXL-turbo) | normal pipeline run (`--dry-run` first) | [`comfyui-pipeline.md`](comfyui-pipeline.md) §10 |
| ComfyUI reachable but **slow / RAM ceiling** hit (e.g. Flux) | abort (interrupt + queue clear + `/free`), switch entry to SDXL-turbo 4 steps, restart `--only <ids>` | [`comfyui-recovery.md`](comfyui-recovery.md) §1–§3 |
| ComfyUI **down / crashed** (history empty after restart) | restart via Pinokio `pterm`, or use routes B–E | [`comfyui-recovery.md`](comfyui-recovery.md) §4 · [`fallback-routes.md`](fallback-routes.md) |
| Flatpak not installed (**current state**) | routes B–D report `skipped`; use E or wait for ComfyUI | [`fallback-routes.md`](fallback-routes.md) §1 |
| Only need something on screen **right now** | UI claims graceful fallbacks (`cinema_asset_url()` → null ⇒ unchanged markup) | [`fallback-routes.md`](fallback-routes.md) §5 |

## 3. Measured timings & memory (2026-12-27, ComfyUI `--cpu`, 61 GiB RAM host)

| Model · settings | Image | Wall time | RAM footprint | Verdict |
|---|---|---|---|---|
| `sd_xl_turbo_1.0_fp16` · 4 steps · 1024×512 | banner | **~150 s** incl. first load | ~13 GB | ✅ fast route (3 delivered) |
| `realisticVisionV60B1` (SD1.5) · 28 steps · 768×768 | concession | **>10 min**, twice interrupted before completion | — | ⚠️ too slow at 28 steps |
| `flux1-schnell-fp8` · 8 steps · 768×768 | concession | **~30 min** (221–248 s/step; 2/8 after 7:30) | **45,361 MB loaded** → footprint ≈ 39 GB | ❌ not for `--cpu` mode |

- Generation memory window = **25–30 GB** (see [`comfyui-pipeline.md`](comfyui-pipeline.md) §6). Flux exceeds it:
  MemAvailable fell 41 GB → **1.3 GB**; after abort + `/free` it recovered to **48 GB**.
- A ComfyUI **restart clears `/history` and the queue** (observed 2026-12-27 ~14:56) — the
  running generator dies with it; re-check `/queue` before restarting the pipeline.

## 4. Files in this hub (asset-related)

| File | Content |
|---|---|
| [`comfyui-asset-spec.md`](comfyui-asset-spec.md) · [`comfyui-pipeline.md`](comfyui-pipeline.md) | full ComfyUI asset spec (Rev. 99) + condensed agent-facing pipeline summary — routes, models, settings |
| [`fallback-routes.md`](fallback-routes.md) | PhotoCraft / VectorCraft / PDFCraft routes · code-based Tier-1 generators · local model files · UI fallbacks |
| [`comfyui-recovery.md`](comfyui-recovery.md) | panic-button commands (interrupt / queue clear / free) · observed failure modes · fast settings · Pinokio restart · model storage paths |
| [`media-studio.md`](media-studio.md) | Media Studio module (Rev. 108): style/lighting/format presets, ComfyUI workflow runner, custom assets, masking/inpaint, comic/vector tools, Krita/GIMP/Inkscape/Photocraft bridge |

## 5. Related (free generator tools — no ComfyUI needed)

For quick, zero-infrastructure assets see the free generator docs:
[`avatars-realistic.md`](../generators/avatars-realistic.md) · [`characters-stylized.md`](../generators/characters-stylized.md) ·
[`icons-favicons.md`](../generators/icons-favicons.md) · [`photography-stock.md`](../generators/photography-stock.md) ·
[`generators.md`](../generators/README.md) (full index).
