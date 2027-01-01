# AI Media Toolbox — Operator Guide

Step-by-step manual covering provider setup, first generation, cinema import,
budget guardrails, custom providers and troubleshooting.

## 1. Prerequisites

| Requirement | Notes |
|---|---|
| Python ≥ 3.10 | stdlib-only fallback works without any pip package |
| `httpx` (optional) | enables HTTP/2 connection pooling → faster repeated calls |
| `Pillow` (optional) | required only for `optimize` / poster WebP conversion |
| `tkinter` (optional) | required for the GUI — Debian/Ubuntu `python3-tk`, Fedora `python3-tkinter`, Arch `tk`, macOS `brew install python-tk`, Windows: included in the python.org installer |
| `keyring` + `secretstorage` (optional) | required to **save** API keys into the OS keyring — `python3 -m pip install --user keyring secretstorage` (Ubuntu/Debian with PEP 668: add `--break-system-packages`, or `sudo apt install python3-keyring gnome-keyring`). Must be installed for the interpreter that launches the toolbox (`python3 -m docs.toolbox.ai_toolbox status` shows the active backend); without it only runtime env vars (`<PROVIDER>_API_KEY`) work |

Install optional deps into a local venv (never into `app/`):

```bash
python3 -m venv .venv-ai-toolbox
source .venv-ai-toolbox/bin/activate
pip install httpx pillow
```

## 2. Configure your API keys (manual, security-first)

```bash
python3 -m docs.toolbox.ai_toolbox config-ui
```

**Tab — Providers & Keys**

1. Pick a provider from the dropdown (OpenRouter, fal.ai, Replicate, OpenAI, Stability AI, Anthropic, ElevenLabs, ComfyUI local, or a custom one you added).
2. Paste your API key into the masked field (`show="*"` — the value is never revealed).
3. Press **Save to System Keyring**. The status line shows only `Key status: Configured in Keyring` (or `Missing`).
4. The key is stored in the OS native keyring (service `full_cinema_ai_toolbox`) — never in repo files.

> **Nothing is auto-imported.** Runtime env vars (`<PROVIDER>_API_KEY`) work as a fallback and are never written to disk.

**Add new provider (extend the dropdown)** — same tab: add any
OpenAI-compatible endpoint (local ComfyUI `http://localhost:8188`, Ollama
`http://localhost:11434`, vLLM, or a self-hosted gateway): Name (e.g.
`comfyui`) + Endpoint URL → **Add Provider**.

**Tab — Output:** default output directory, the ONE active project config
file (`config/configproject.confproject.json` — all JSON configs live in the
`config/` subfolder) and the **project schema file** (`configproject.schema.json`
— empty field = the default `config/configproject.schema.json`). **Load**
applies the path, **Unload** clears it (nothing is loaded until you load
again); the main window reloads / unloads the project config and re-validates
against the schema when the dialog closes. Paths are shown and stored
**relative** to the toolbox folder — never machine-specific `/home/...` paths.

**Tab — Defaults & Budget:** optional fixed values — *Variants per generation*
(1–4, pinned when set) and *Budget for generation* (USD). Every generation
checks the budget limits **before** the network call — expensive video jobs
are blocked early if a cap would be exceeded. Per-provider daily/monthly caps
via CLI: `python3 -m docs.toolbox.ai_toolbox budget set daily openrouter 5.00`.

## 3. First generation

```bash
python3 -m docs.toolbox.ai_toolbox generate \
    --type image \
    --prompt "Stylized noir movie poster, rain-soaked street, 1950s" \
    --preset movie_poster \
    --provider openrouter
```

Output goes to `docs/toolbox/ai_toolbox/output/` as `image-<timestamp>-0.png`.
A history record is appended to `output/history.json`.

### Presets in one line each

```bash
python3 -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset movie_poster
python3 -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset display_landscape
python3 -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset display_portrait
python3 -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset marketing_banner
python3 -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset 1280x720
```

### Studio workflows — image-edit, video, video-edit (Rev. 118)

```bash
# 1) Image-Edit: multi-reference + RGBA markup overlay + WebP compression
python3 -m docs.toolbox.ai_toolbox generate --type image-edit \
    --model qwen/qwen-image-2.1-pro \
    --ref app/media/movies/poster/base.png \
    --ref app/media/movies/poster/logo_overlay.png \
    --markup temp/region_mask.png --aspect-ratio 2:3 --resolution 2K \
    --format webp --compression 90 --variants 2 --seed 42 --import-pool \
    --prompt "Ersetze den markierten Bereich durch das CINEHAUS IMAX-Logo aus Bild 2"

# 2) Video: start/end frame interpolation + native audio
python3 -m docs.toolbox.ai_toolbox generate --type video --model alibaba/wan-3.0 \
    --first-frame app/media/movies/poster/frame_start.png \
    --last-frame app/media/movies/poster/frame_end.png \
    --resolution 1080p --aspect-ratio 16:9 --duration 8 --import-pool \
    --prompt "Smooth cinematic transition between start and end frame"

# 3) Video-Edit: style transfer with auto duration (-1 = source length)
python3 -m docs.toolbox.ai_toolbox generate --type video-edit --model alibaba/wan-3.0 \
    --ref-media trailers/teaser_raw.mp4 --duration -1 --resolution 1080p --no-audio \
    --prompt "Restyle the entire clip into a moody 1980s neon noir look"
```

- Add `--dry-run` to any of these to print the resolved JSON payload + cost
  estimate **without** an API call (also validates duration/resolution/reference
  limits and reports German pre-flight errors).
- Edit shortcut (twin of the GUI preview buttons "Bild bearbeiten" /
  "Video bearbeiten"): `generate --edit <file> --model <id> --prompt "…"` —
  images route to `image-edit` (file becomes reference #1), videos
  (`.mp4 .mov .webm .mkv`) route to `video-edit` (file becomes the source
  reference).
- Project config validation (twin of "Prüfen" in the Basis tab):
  `config validate [--project <json>] [--schema <json>] [--json]` → ✓/✗ with
  asset-type/preset counts, exit code 0/1.
- API keys: use `keys set <provider>` (masked prompt or `--stdin`) — values
  are never printed, logged or written into job history; `--dry-run` needs no
  key at all.
- GUI editing happens entirely in the **left column**: switch modes via the
  **„Modus" switch above the tabs** (`Image · Image-Edit · Video · Video-Edit`)
  — the „Medien-Inputs" tab carries **„Bild bearbeiten …"** / **„Video
  bearbeiten …"** (file picker → Image-Edit with markup base / Video-Edit
  with source reference). The right-hand preview is view/transfer only
  (Play · Viewer · Folder · Als Ref #1 · Media-Pool).
- No hardcoded vendor model and **no auto-router fallback**: enter the model
  id manually — GUI Tab **„Modelle"** (slot #1 enabled + model id typed in) or
  `--model <id>`. Presets, plan box, Vorschau and CLI `--dry-run` work without
  a model (plan shows `— (nicht gesetzt)`); a real Generate call stops with
  `Kein Modell angegeben …` before any API call.
- The image client falls back to `POST /api/v1/images/generations` if
  `/api/v1/images` rejects the payload (HTTP 400/404/405/422).

### Creative presets — image actions, camera moves, video effects (Rev. 118)

```bash
# List all slugs (65 camera / 43 effect / 9 image actions)
python3 -m docs.toolbox.ai_toolbox presets --kind camera
python3 -m docs.toolbox.ai_toolbox presets --kind action --json

# Image action (masked area via --markup; needs --ref or --edit)
python3 -m docs.toolbox.ai_toolbox generate --model <id> --action remove_object \
    --ref base.png --prompt "left cable"

# Video with camera move + visual effect
python3 -m docs.toolbox.ai_toolbox generate --model <id> --camera crash_zoom_in \
    --effect bullet_time --duration 8 --prompt "Hero enters the lobby"
```

- `--action <slug>` routes to `image-edit` and requires a reference file;
  `--camera` / `--effect` route to `video` and append `Camera movement: …` /
  `Visual effect: …` to the prompt. Slugs or labels work ("Crash Zoom In").
  Unknown presets fail fast with a German error listing valid slugs; add
  `--dry-run` to inspect the composed prompt without an API call.
- GUI: the dropdowns **Bild-Aktion**, **Kamera-Preset** and **Effekt** live
  in the left „Medien-Inputs" tab and compose the same prompts. The 5th tab
  **„Presets"** browses the same catalogue (kind filter, live search, click
  to apply, **Zufall** / **Zurücksetzen**, active summary); the footer button
  **„Vorschau"** opens the effective prompt + parameters without an API call
  (GUI twin of `--dry-run`). CLI `presets --search <text>` filters like the
  GUI search.
- The left column shows a live **plan box** above the Generate footer (for
  image and video): planned kind, model, active action/camera/effect,
  references and the effective prompt — it updates as soon as you change
  prompt, mode, preset or files.
- Video jobs poll every 5 s (cancel via GUI Cancel button); images support
  `--variants 1..4`, `--format png|webp|jpeg` and `--compression 0..100`
  (webp/jpeg only). `--import-pool` copies results into `app/media/...`
  (`--pool-category poster|placeholderposter|trailer|display`).
- Studio flags never affect classic invocations (`--preset` / `--formats` /
  `--reference` only) — those keep the existing `generator.py` pipeline.

### Schneller Start & flüssige Bearbeitung (Rev. 119)

- Beim Start wird nur der aktive Tab („Basis & Presets") gebaut; „Modelle",
  „Medien-Inputs", „Advanced" und „Presets" folgen beim ersten Öffnen. Die
  Vorschau-Spalte erscheint kurz nach dem Fensterstart.
- Die Presets-Liste ist eine schnelle Listbox: Zeile markieren und „Auswahl
  übernehmen" oder Doppelklick.
- Vorschau: Größen-Debounce + Foto-Cache verhindern mehrfaches Neu-Rendern
  beim Fenster-Resize; Markup-Zeichnen bleibt unter 1 ms pro Strich.
- Die Video-Sektion im Medien-Tab wird erst beim ersten Video-Modus gebaut.

## 4. Batch generation

Create a `prompts.txt` with one prompt per line, then:

```bash
python3 -m docs.toolbox.ai_toolbox generate-batch \
    --prompts-file prompts.txt --preset movie_poster --concurrency 4
```

The concurrency cap is bounded by the provider connection pool (8 max).

## 5. Import into the cinema media pool

```bash
python3 -m docs.toolbox.ai_toolbox generate \
    --type image --prompt "Foyer banner, warm lighting" \
    --preset marketing_banner \
    --publish-to-cinema \
    --api-base http://localhost:8098 \
    --api-token "$CINEHAUS_INTERNAL_TOKEN"
```

This posts the generated file to the Management Center internal API
(`/api/internal/v1/media/import`) and returns the registration id usable by
displays and campaigns immediately.

You can also import an existing local file:

```bash
python3 -m docs.toolbox.ai_toolbox import path/to/image.webp --kind image
```

## 6. Optimise images before display

```bash
python3 -m docs.toolbox.ai_toolbox optimize --input poster.png --output poster.webp
```

Downscale-only (max 1920 px), metadata stripped, WebP quality 85 — typical
poster shrinks from 2–5 MB to 200–800 kB for instant display loading.

## 7. Status dashboard & interactive menu

```bash
python3 -m docs.toolbox.ai_toolbox status          # human-readable table
python3 -m docs.toolbox.ai_toolbox status --json   # for scripting
python3 -m docs.toolbox.ai_toolbox menu            # interactive menu
```

The dashboard shows: configured providers (✓/✗), default models, budget
usage, output directory health and recent generation history — **never raw
secrets**.

## 8. Budget management

```bash
python3 -m docs.toolbox.ai_toolbox budget show
python3 -m docs.toolbox.ai_toolbox budget set daily openrouter 5.00
python3 -m docs.toolbox.ai_toolbox budget set monthly openrouter 50.00
```

Optional overall budget for generation (all providers): set **Budget for
generation (USD)** in *File → Config → Defaults & Budget* — stored as
`budget.total` in `config.json` and checked by `BudgetTracker` before every
paid call (empty = unlimited).

## 9. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| `Cannot save: OS keyring is not available` (Rev. 116j) | No OS keyring reachable | Saving still works: the key lands in the per-user fallback file `keys.json` (0600, outside the repo); status shows `Configured in local file (fallback)`. Fix the keyring for the stronger store |
| `{"error":"no_api_key"}` | No key configured for the provider | Run `config-ui` and enter the key |
| `Cannot save: OS keyring is not available` | The Python that launches the toolbox cannot reach an OS keyring — `keyring` package missing for *that* interpreter (e.g. GUI started outside its venv/sandbox) or no secret service (gnome-keyring / KWallet / Keychain) | `python3 -m pip install --user keyring secretstorage` (Ubuntu/Debian with PEP 668: add `--break-system-packages`, or `sudo apt install python3-keyring gnome-keyring`), then restart the toolbox. Runtime fallback: `OPENROUTER_API_KEY=… python3 -m docs.toolbox.ai_toolbox.gui_app`. `python3 -m docs.toolbox.ai_toolbox status` prints the exact reason + command |
| `Daily budget cap exceeded` | Budget guardrail blocked the call (only when a cap is configured) | Caps are opt-in — the former $15 cap is removed (F-200). Raise or clear the cap via `budget set` or `config-ui` |
| `Provider request failed: HTTP 401` | Invalid/expired key | Re-enter the key in `config-ui` |
| `Pillow is required` | `optimize` without Pillow | `pip install pillow` in the venv |
| Config Popup does not open | No display (headless) | Console fallback appears automatically |
| `Unknown preset` | Typo in `--preset` | Use one of the 4 presets or `WxH` |

## 10. Security checklist

- [ ] Keys stored only in the OS keyring (File -> Config / `config-ui`); never in repo files or logs
- [ ] `.secrets.json` and `.env*` stay gitignored (checked by `.gitignore`)
- [ ] Budget caps set before any expensive video job
- [ ] Dev/Test only — no production credential ever stored here

## 11. Related documentation

- [`README.md`](README.md) — quick start & command reference
- [`GUI_ARCHITECTURE.md`](GUI_ARCHITECTURE.md) — GUI module map & threading
- [`CHANGELOG.md`](CHANGELOG.md) — revision history (Rev. 116 expansion)
- [`BATCH_CONFIG_SCHEMA.md`](BATCH_CONFIG_SCHEMA.md) — batch config JSON/YAML schema
- [`config/configproject.confproject.json`](config/configproject.confproject.json) — combined project config (requirements + presets + manifest)
- [`../README.md`](../README.md) — parent Dev/Test toolbox index
- `docs/processes/PIPELINE_SPEC.md` — cinema production pipeline (3-tier escalation)
- `docs/processes/API_ROUTING_MATRIX.md` — API routing & cost matrix

## 12. Graphical user interface (GUI walkthrough)

### Starting the GUI

```bash
# 1) from the repository root (recommended)
python3 -m docs.toolbox.ai_toolbox.gui_app

# 2) or directly
python3 docs/toolbox/ai_toolbox/gui_app.py

# 3) or via the launcher script (any working directory; checks python3 + tkinter)
bash docs/toolbox/ai_toolbox/assets/launch-ai-toolbox.sh

# 4) Ubuntu dock entry: installs ~/.local/share/applications/ai-toolbox.desktop
#    with the independent AI Toolbox logo icon — then start "AI Toolbox" from
#    the applications menu
bash docs/toolbox/ai_toolbox/assets/install-desktop-integration.sh
```

**Platforms** — identical code on Linux (GNOME, KDE, XFCE, Cinnamon, MATE, …),
macOS and Windows:

| OS | Launch directly | Desktop integration |
|---|---|---|
| Linux | `bash docs/toolbox/ai_toolbox/assets/launch-ai-toolbox.sh` | `bash docs/toolbox/ai_toolbox/assets/install-desktop-integration.sh` → XDG `.desktop` + hicolor icons (+ KDE `kbuildsycoca`) |
| macOS | `bash docs/toolbox/ai_toolbox/assets/launch-ai-toolbox.sh` | same installer → `~/Applications/AI Toolbox.app` with `ai-toolbox.icns` |
| Windows | cmd: `python3 -m docs.toolbox.ai_toolbox.gui_app` (or `assets\launch-ai-toolbox.bat` — tries `python3`, `py -3`, `python`) | `powershell -ExecutionPolicy Bypass -File assets\install-windows-shortcut.ps1` → Start-Menu/Desktop shortcut using `ai-toolbox.ico` |

Icons (PNG 16–256 + SVG, `.ico`, `.icns`) are generated by
`python3 scripts/generate_ai_toolbox_icons.py`.

### Window layout (2-column studio)

| Area | What it does |
|---|---|
| **Left — Generation** | Project title, **Parallel / Advanced mode toggle** (Rev. 116), Media Type (Image/Video/Voice/Sound-SFX/Music), manual Model entry, Provider + **Config…**, **Asset Type** (from the project config), **Project Preset**, Prompt, collapsible **Advanced Options**, agent checkbox and the **Generate** CTA with a live cost/token estimate. In Parallel mode three **collapsible sections** appear between Prompt and Advanced Options: *Reference files (n/10)* · *Model slots (n/10)* (editable inline) · *Parallel options* (media types · presets · formats). |
| **Right — Live Preview** | Generated image/video/audio preview with Play / Open in Viewer / Open Folder, the **Queue status** table (per-task results of parallel runs), plus the slim status strip (idle = minimal; running = spinner, model, elapsed, Cancel). |
| **Menu** | File → Config… (Ctrl+,) · Reload JSON (re-reads `configproject.confproject.json` AND `configproject.schema.json` from disk) · Exit · **Tools →** Status… · Optimise image to WebP… · Publish to Cinema… · Batch generate from prompts file… · Help → About. Everything else lives in **Config → Output**: project config (Browse / Load / Unload), schema file, *Project Requirements…* editor — the pickers start in the `config/` folder and accept project config, presets, requirements **and schema JSON** (a schema becomes the active validation schema). |

**Strict config validation:** nothing appears in the Asset Type / Project
Preset dropdowns (both disabled, Generate disabled) until BOTH
`configproject.confproject.json` AND `configproject.schema.json` load and
validate — the hint reads `Bitte Projekt-JSON & Schema-JSON laden.`

**Advanced Options** (shared rows for all media types): Style / system prompt,
Negative prompt, Temperature slider (0.0–1.5), Seed + Random button, Batch
count (1–4); plus per media type aspect ratio, width/height, steps, CFG,
sampler, output format (image) · duration, FPS, resolution, motion strength,
camera control (video) · duration, sample rate, format, voice/style, looping,
prompt influence (audio/sound) and free-form Extra JSON.

**Agent mode:** tick *Als strukturierten AI-Agent ausführen* (enabled only with
valid config **and** a key in the SecretVault) — the 3-step pipeline
plan → synthesize → execute runs; the API key never leaves the vault.

**File → Config…** has five tabs: *Providers & Keys* (provider dropdown,
**Enabled for generation** checkbox, masked API key, add provider), *Output*
(output directory + the ONE project config path with **Load / Unload** —
relative paths, no `/home/...`), *Defaults & Budget* (optional fixed values:
variants per generation 1–4, budget for generation in USD), *Budget Caps*
(per-provider daily/monthly caps + current spend — same as
`budget set daily|monthly <provider> <amount>`) and *Model Slots* (Rev. 116 —
10 rows: enabled toggle, model ID, provider mapping, label).

**Tools menu — everything the CLI can do:** *Status…* (keyring, providers,
budget, history — same as `status`), *Optimise image to WebP…* (`optimize`),
*Publish to Cinema…* (`import` / `--publish-to-cinema`, masked token taken
from `CINEHAUS_INTERNAL_TOKEN` when set and never stored) and *Batch generate
from prompts file…* (`generate-batch --prompts-file`, one prompt per line,
max 25 — uses the current Media Type / Model / Provider / Preset / Advanced
Options). All of them run in the background worker, so the window stays
responsive and **Cancel** in the status strip works.

Troubleshooting: if the window does not open, the launcher prints a
friendly message (missing tkinter → `sudo apt install python3-tk`;
no display → use the CLI/console fallback `config-ui`).


## 12.5 Config parity GUI <-> CMD (Rev. 116i)

GUI and CMD share the same non-secret `config.json` — what you set in the
GUI is visible in the CMD and vice versa:

```bash
python3 -m docs.toolbox.ai_toolbox config show --json      # full snapshot
python3 -m docs.toolbox.ai_toolbox config set active_provider fal_ai
python3 -m docs.toolbox.ai_toolbox config set budget.total 20
python3 -m docs.toolbox.ai_toolbox slots list
python3 -m docs.toolbox.ai_toolbox slots set 1 --model fal-ai/flux/dev --on
python3 -m docs.toolbox.ai_toolbox providers active openrouter
python3 -m docs.toolbox.ai_toolbox budget show             # incl. total cap/spent
python3 -m docs.toolbox.ai_toolbox keys status             # labels only, no values
python3 -m docs.toolbox.ai_toolbox keys set openrouter    # masked prompt (or --stdin)
python3 -m docs.toolbox.ai_toolbox keys remove openrouter
```

GUI twin: Config → *Custom Models* tab manages `custom_models` (same data
as `models --add` / `models --remove`).

## 13. Multi-modal, multi-model & parallel runs (Rev. 116)

### 13.1 Reference-to-X inputs (up to 10 reference files)

Every media type supports **text-to-X** and **reference-to-X**:

| Media type | Text-to-X | Reference-to-X (≤ 10 files) | Allowed reference formats |
|---|---|---|---|
| Image | text-to-image | image-to-image | `.png .jpg .jpeg .webp .gif .bmp` |
| Video | text-to-video | image/video-to-video | `.mp4 .webm .avi .mov` (plus images) |
| Voice (`audio`) | text-to-voice | audio-to-voice cloning / style transfer | `.wav .mp3 .flac .ogg .aac` |
| Sound / SFX | text-to-sound | audio-to-sound | `.wav .mp3 .flac .ogg .aac` |
| Music | text-to-music | audio-to-music | `.wav .mp3 .flac .ogg .aac` |

CLI — repeat the `--reference` flag (max 10; a validation error is returned
for wrong formats or more than 10 files):

```bash
python3 -m docs.toolbox.ai_toolbox generate --type image \
    --prompt "Hero poster" --preset movie_poster \
    --reference refs/face.png --reference refs/lighting.jpg
```

GUI — tick **Parallel / Advanced mode**, then use **Add files…** in the
*Reference files* panel (✓/✗ badges, count `n/10`, Remove / Clear).

### 13.2 Model slots (1–10 models) and multi-model runs

The parallel panels are **collapsible accordion sections** (always available — no mode toggle since Rev. 116f)
(collapsed by default, live counts in the titles):
`▸ Reference files (n/10)` · `▸ Model slots (n/10)` ·
`▸ Parallel options — media types · presets · output formats`.

1. Open the **Model slots** section in the Generation panel — 10 editable
   rows (checkbox · model ID entry · provider dropdown). Type the model IDs
   directly and press **Save slots** to persist them (`config.json`
   `model_slots`, non-secret; API keys stay in the OS keyring).
   *Alternatively:* **File → Config… → Model Slots** edits the same data
   (enabled toggle, model ID, provider, label).
2. Tick the rows you want to run; the payload then runs against all ticked
   models in parallel (A/B comparison / multi-model batch). Ticking + Generate
   works immediately — no save required for the current run.

**Modelle & Fähigkeiten (Rev. 116h):** the top of the Generation panel holds
ONE block — the 10 model slots. Enter up to 10 model IDs manually (plain
text, no search; e.g. `black-forest-labs/flux.2-pro`,
`bytedance-seed/seedream-5-5`, `qwen/qwen-image-3-pro`). The first entered
model is the primary (single-stream) model; ticking several `On` boxes
runs them in parallel. Capabilities (Bild-Gen, Bild-Bearb., Ref. Bild,
Video-Gen, Ref. Video, Stimme-Gen, Ref. Stimme, Sound-Gen, Ref. Sound,
Musik-Gen, Ref. Musik, Text) auto-load from the catalog for the primary
model and show per row; tick/untick the checkboxes to adjust. Provider is
suggested automatically (when set to auto). CLI twin:
`python3 -m docs.toolbox.ai_toolbox models` (also `--cap`, `--stats`,
`--add`, `--remove`).

CLI parity: `--models "model-a,model-b"` (max 10) on `generate` /
`generate-parallel`, or the same inside a batch config file.

### 13.3 Parallel media types, formats & preset combinations

Open the **Parallel options** section: the *Parallel media types*, *Parallel
presets* and *Parallel output formats* checkboxes define the cross-product —
e.g. Image + Music with presets `movie_poster` + `display_landscape` and
formats `png` + `webp` runs `2 media × 1 model × 2 presets × 2 formats = 8`
concurrent tasks. Each task is isolated — one failure never aborts the batch;
results appear in the **Queue status** table under the preview.

CLI:

```bash
python3 -m docs.toolbox.ai_toolbox generate-parallel --type image \
    --prompt "Hero poster" --models "m1,m2" \
    --presets movie_poster,display_landscape --formats png,webp \
    --reference refs/face.png --concurrency 4
```

Batch config files (JSON/YAML) — full schema in
[`BATCH_CONFIG_SCHEMA.md`](BATCH_CONFIG_SCHEMA.md):

```bash
python3 -m docs.toolbox.ai_toolbox generate-batch-config --file batch.json
```

### 13.4 Adaptive mode (Simple vs. Parallel)

- **Unified UI (Rev. 116f):** no mode toggle — the collapsible sections
  (*Reference files*, *Model slots*, *Parallel options*) are always in the
  Generation column, collapsed by default.
- Without ticked slots/options the run is single-stream; ticking model slots
  or parallel options switches the request to a parallel run automatically.
- CLI parity: `--single` forces the single-stream path; `--parallel` (or any of
  `--models` / `--presets` / `--formats`) routes through the parallel engine.
- Keyring fallback behaviour is unchanged — when the OS keyring is
  unavailable, keys come from `<PROVIDER>_API_KEY` runtime env vars and the
  Config dialog shows the diagnosis + fix command.


### 14.5 Agent-driven GUI (Rev. 116d)

An AI agent can operate the SAME GUI window a human uses — same widgets, same
`build_request`, same Generate button. Provide a JSON action plan:

```json
[
  {"action": "set_media_type", "value": "image"},
  {"action": "set_model", "model": "fal-ai/flux/dev"},
  {"action": "set_prompt", "prompt": "Cinema poster, neon rain"},
  {"action": "generate"},
  {"action": "wait"},
  {"action": "state"}
]
```

Run it from the CMD:

```bash
python3 -m docs.toolbox.ai_toolbox gui-script --file plan.json
python3 -m docs.toolbox.ai_toolbox gui-script --json '[{"action":"state"}]'
python3 -m docs.toolbox.ai_toolbox gui-script --file plan.json --exit-when-done
```

Supported actions: `state` · `set_media_type` · `set_model` (auto-loads the
capabilities + suggests the provider) · `set_capabilities` · `set_prompt` ·
`set_mode` (`simple`/`parallel`) · `set_options` · `set_references` ·
`generate` · `wait`. The runner waits while a generation is running; the JSON
summary is printed when the plan finishes. Headless alternative: the CMD
commands (`generate`, `generate-parallel`, `generate-batch-config`, `models`).
