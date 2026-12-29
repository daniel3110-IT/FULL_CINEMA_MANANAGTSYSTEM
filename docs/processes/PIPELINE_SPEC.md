# PIPELINE_SPEC — AI_CINEHAUS_Cinemasystem AI Cinema Production

> Companion to `AGENT.md` §12 and `../AI_PROJECT_TEMPLATES/rules/3-tier-pipeline.md` (template library).
> Hardware/tools/stack single source of truth: `docs/SYSTEM_INVENTORY.md` (symlink).
> API/cost routing: `docs/processes/API_ROUTING_MATRIX.md`. Cost ledger: `docs/reference/finops/ledger.md`.

## 1. Purpose
Define how AI_CINEHAUS_Cinemasystem produces cinema/website media assets (posters, trailers,
icons, seat plans, audio cues, TTS narration, content images, PDFs) under a
**mandatory 3-tier escalation**: deterministic code first → local AI → cloud.

## 2. Stage overview
| Stage | Input | Output | Default tier |
|---|---|---|---|
| Pre-production | idea / brief | spec, shot list, storyboard (Markdown/SVG) | T1 + T2 (LLM drafting) |
| Asset generation | spec | placeholders → finals per class | T1 → T2 → T3 |
| Post-production | raw assets | assembled video/audio/PDF | T1 (FFmpeg/Blender/LMMS) |
| Integration | finals | files under `app/assets/…` + tests | T1 |
| QA | integrated | gates green (see §7) | T1 |

## 3. Asset classes & tier roadmap
| Asset | Tier 1 (code/CLI) | Tier 2 (local AI) | Tier 3 (cloud) | Target path |
|---|---|---|---|---|
| Icon / UI glyph | `generate_icon.py` SVG/PNG, Inkscape CLI | — | — | `app/assets/img/icons/` |
| Poster | `generate_icon.py` / SVG placeholder | Pinokio `comfy` / `fooocus` | OpenRouter image / HF (if needed) | `app/media/movies/placeholderposter/` |
| Trailer / motion | storyboard frames (SVG) | Pinokio light video (short, iGPU-safe) | Higgsfield (cinema-grade) | `app/assets/` |
| Audio cue / SFX | `generate_audio.py` (WAV, stdlib), FFmpeg | — | Freesound (free) | `app/assets/` |
| TTS narration | script via T2 LLM | Pinokio `VoiceStudio` | Groq/HF TTS (free) | `app/assets/` |
| Content / AI image | placeholder SVG | Pinokio `comfy` / `fooocus` | — | `app/assets/img/` |
| Diagram / doc | `generate_diagram.py`, LibreOffice | — | Sterling-PDF | `docs/` |
| 3D placeholder | `generate_3d_placeholder.py` (.obj) | Blender `bpy --background` | — | `app/assets/` |

## 4. Tier escalation gates
1. **Tier 1 exhausted?** Produce a deterministic placeholder before any model.
2. **Tier 2 (local):** inspect `$HOME/.lmstudio` models and `$HOME/pinokio`
   apps FIRST; reuse before creating. Respect Radeon 680M iGPU thermal limits —
   keep iGPU jobs short/iterative; offload heavy renders. LLM text work runs on
   64 GiB RAM (cheap, CPU-bound).
3. **Tier 3 (cloud):** only when local is insufficient or a benchmark justifies it.
   Free tiers (HF/Groq/Freesound) before paid. **Paid calls require a cost/benefit
   note + explicit approval** (`docs/processes/API_ROUTING_MATRIX.md` §4).

## 5. Toolchain
- **Local LLM (LM Studio):** `Qwen3-Coder-30B-A3B`, `Qwen3.6-35B-A3B`, `Qwen3.5-9B`,
  `Qwen3.8-27B`, `Qwen4-35B-A3B`, `gemma-4-*`, `Ministral-3-14B-Reasoning`,
  `Bonsai-27B`, `Inkling-2-Mini` (full catalog: `SYSTEM_INVENTORY.md` §4).
- **Pinokio:** `comfy`, `fooocus`, `VoiceStudio-Pinokio`.
- **Creative:** Blender (`bpy` headless), Krita, LMMS, Audacity, Inkscape, GIMP, FFmpeg.
- **Documents/PDF:** Sterling-PDF, LibreOffice / OnlyOffice.
- **Code generators:** `templates/scripts/asset_generator/*` (stdlib-only)
  and existing `app/tools/` generators (posters/trailers, icons, content/AI images).

## 6. Provenance & storage
- Keep editable sources (`source/` or tool-native folders: `.kra`, `.blend`, `.aup3`).
- Never overwrite a final — bump `name_vNN`. Never overwrite user source files.
- Log provenance (tier, tool/model, prompt, seed, license) in `assets/MANIFEST.md`.

## 7. Verification gates (from `AGENT.md` §5/§8)
- `php -l` / `bash -n` / `python3 -m py_compile` clean on touched files.
- `python3 dev_and_test/tools_dev/code_audit.py` exits 0.
- Relevant test green (`dev_and_test/tests/smoke.sh` baseline).
- No secret outside `.env`; diff limited to task scope.
