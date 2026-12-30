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
| `{"error":"no_api_key"}` | No key configured for the provider | Run `config-ui` and enter the key |
| `Daily budget cap exceeded` | Budget guardrail blocked the call | Raise the cap via `budget set` or `config-ui` |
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
| **Left — Generation** | Project title, Media Type (Image/Video/Audio/Sound-SFX), manual Model entry, Provider + **Config…**, **Asset Type** (from the project config), **Project Preset**, Prompt, collapsible **Advanced Options**, agent checkbox and the **Generate** CTA with a live cost/token estimate. |
| **Right — Live Preview** | Generated image/video/audio preview with Play / Open in Viewer / Open Folder, plus the slim status strip (idle = minimal; running = spinner, model, elapsed, Cancel). |
| **Menu** | File → Config… (Ctrl+,) · Reload JSON (re-reads `configproject.confproject.json` AND `configproject.schema.json` from disk) · Exit · Help → About. Everything else lives in **Config → Output**: project config (Browse / Load / Unload), schema file, *Project Requirements…* editor — the pickers start in the `config/` folder and accept project config, presets, requirements **and schema JSON** (a schema becomes the active validation schema). |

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

**File → Config…** has three tabs: *Providers & Keys* (provider dropdown,
masked API key, add provider), *Output* (output directory + the ONE project
config path with **Load / Unload** — relative paths, no `/home/...`) and
*Defaults & Budget* (optional fixed values: variants per generation 1–4,
budget for generation in USD).

Troubleshooting: if the window does not open, the launcher prints a
friendly message (missing tkinter → `sudo apt install python3-tk`;
no display → use the CLI/console fallback `config-ui`).

