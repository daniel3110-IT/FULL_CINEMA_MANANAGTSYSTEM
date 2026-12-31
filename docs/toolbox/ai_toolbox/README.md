# AI Media Generation Toolbox

> Universal, standalone Python CLI & package for AI-generated media assets
> (images, video, voice, sound, music) with **cinema-ready presets**, **secure
> manual API-key configuration**, **budget guardrails**, and optional **direct
> import** into the CINEHAUS cinema media pool.
>
> **Dev/Test only.** No API key is ever harvested automatically.

## Multi-modal, multi-model & parallel execution (Rev. 116)

All capabilities below are **strictly optional** — the default is the clean
single-stream interface (1 media type, 1 model, 1 prompt). Toggle **Parallel /
Advanced mode** in the GUI (persisted as `ui_mode: parallel`) or pass
`--parallel` / repeatable flags on the CLI.

| Feature | Description |
|---|---|
| **5 media types** | Image · Video · Voice (`audio`) · Sound / SFX · Music — each with text-to-X **and** reference-to-X |
| **Up to 10 references** | Image-to-image, image/video-to-video, audio-to-voice cloning/style transfer, audio-to-sound, audio-to-music — per job, strictly validated per modality |
| **Up to 10 models** | Model slots 1–10 (model ID + provider mapping + enabled toggle) in **Config → Model Slots**; run one payload against 1–10 models in parallel (A/B comparison) |
| **Parallel media types** | Image + Video + Voice + Sound + Music concurrently in a single batch/run |
| **Parallel formats & presets** | e.g. PNG + WEBP, 16:9 + 9:16 simultaneously (models × presets × formats task expansion) |
| **Batch config files** | JSON (stdlib) or YAML (optional PyYAML) — see [`BATCH_CONFIG_SCHEMA.md`](BATCH_CONFIG_SCHEMA.md) |
| **Adaptive UI mode** | Simple (default) ↔ Parallel toggle — parallel panels stay hidden until toggled |
| **Model capabilities** | Every model declares what it can do (Bild-Gen, Bild-Bearb., Ref. Bild, Video, Stimme, Sound, Musik, Text) — shown as checkboxes in the Generation panel and auto-loaded from the catalog; custom models managed via CLI `models --add` |

Reference formats per modality: image `.png .jpg .jpeg .webp .gif .bmp` ·
video `.mp4 .webm .avi .mov` · voice/sound/music `.wav .mp3 .flac .ogg .aac`.

```bash
# Reference-to-image with 2 references, 2 models, 2 presets, 2 formats (parallel)
python3 -m docs.toolbox.ai_toolbox generate --type image --prompt "Hero poster" \
    --reference refs/face.png --reference refs/lighting.jpg \
    --models "stabilityai/stable-diffusion-3.5-large,fal-ai/flux/dev" \
    --presets movie_poster,display_landscape --formats png,webp --parallel

# Parallel helper (same engine) + batch config file
python3 -m docs.toolbox.ai_toolbox generate-parallel --type music \
    --prompt "Ambient theatre intro" --models eleven_multilingual_v2 \
    --presets display_landscape --formats wav,mp3
python3 -m docs.toolbox.ai_toolbox generate-batch-config --file batch.json
```

## Studio engine & CustomTkinter GUI (Rev. 118)

| Piece | Module | Notes |
|---|---|---|
| Image / Image-Edit | `openrouter_payloads.py` · `openrouter_client.py` | `POST /api/v1/images` — `input_references` 1–10, RGBA `markup` overlay, 1K/2K/4K, png/webp/jpeg + compression, variants 1–4, seed |
| Video / Video-Edit | `openrouter_client.py` | `POST /api/v1/videos` — first/last frame, refs, duration 2–30 s or `-1`, 480p/720p/1080p, `generate_audio`, async polling + Cancel |
| Media helpers | `media_utils.py` | data-URI encoding, RGBA markup PNG export, cinema media pool import |
| Budget | `budget_guard.py` | cost estimate, cap gate (`BudgetTracker`), job history `output/jobs_history.json` |
| Studio CLI | `cli.py` · `cli_studio.py` | `--type image-edit\|video\|video-edit`, `--ref`, `--markup`, `--dry-run`, … |
| Studio GUI (CTk) | `gui/app_window.py` + tabs/preview/markup/config modules | dark theme, CTkTabview, dockable preview (docked · CTkToplevel popup · hidden), fixed Generate footer |
| Deps | `docs/toolbox/requirements.txt` | `customtkinter>=5.2.0`, `Pillow>=10.0.0`, `requests>=2.31.0` |

The launch entrypoint stays `python3 -m docs.toolbox.ai_toolbox.gui_app`: it
opens the CTk studio and falls back to the classic tkinter window when
`customtkinter` is not installed. Full details: [`CHANGELOG.md`](CHANGELOG.md)
Rev. 118 · [`GUIDE.md`](GUIDE.md) §"Studio workflows".

## Quick start

```bash
cd FULL_CINEMA_MANANAGTSYSTEM

# 1) Show the help / command overview
python3 -m docs.toolbox.ai_toolbox --help

# 2) Configure your API keys (Configuration Settings Popup)
python3 -m docs.toolbox.ai_toolbox config-ui

# 3) Check status (configured providers, budget, output health)
python3 -m docs.toolbox.ai_toolbox status

# 4) Generate your first movie poster
python3 -m docs.toolbox.ai_toolbox generate \
    --type image \
    --prompt "A cinematic sci-fi movie poster with neon accents" \
    --preset movie_poster \
    --provider openrouter

# 5) Generate several variants concurrently
python3 -m docs.toolbox.ai_toolbox generate-batch \
    --prompts-file prompts.txt \
    --preset movie_poster --concurrency 4

# 6) Publish results directly into the cinema media pool
python3 -m docs.toolbox.ai_toolbox generate \
    --type image --prompt "Cinema foyer banner" \
    --preset marketing_banner --publish-to-cinema
```

## Graphical user interface (GUI)

```bash
# from the repository root
python3 -m docs.toolbox.ai_toolbox.gui_app
# or directly
python3 docs/toolbox/ai_toolbox/gui_app.py
```

**Cross-platform** — the same tkinter/ttk code runs on **Linux** (GNOME, KDE,
XFCE, Cinnamon, MATE, …), **macOS** and **Windows**:

| OS | Launch | Desktop integration |
|---|---|---|
| Linux (GNOME/KDE/XFCE/…) | `bash docs/toolbox/ai_toolbox/assets/launch-ai-toolbox.sh` | `bash docs/toolbox/ai_toolbox/assets/install-desktop-integration.sh` → XDG `.desktop` + hicolor icons (+ KDE `kbuildsycoca`) |
| macOS | `bash docs/toolbox/ai_toolbox/assets/launch-ai-toolbox.sh` | same installer → `~/Applications/AI Toolbox.app` (`ai-toolbox.icns`) |
| Windows | cmd: `python3 -m docs.toolbox.ai_toolbox.gui_app` (oder `assets\launch-ai-toolbox.bat` — tries `python3`, `py -3`, `python`) | `powershell -ExecutionPolicy Bypass -File assets\install-windows-shortcut.ps1` → Start-Menu/Desktop shortcut (`ai-toolbox.ico`) |

Icons for all three platforms (PNG 16–256 + SVG, `.ico`, `.icns`) come from
`python3 scripts/generate_ai_toolbox_icons.py`.

The GUI is a pure tkinter/ttk front end (no extra dependencies) with a
2-column studio layout — **left:** Generation controls (Mode toggle, Media
Type, manual Model entry, Provider + Config…, **Asset Type** from the project
requirements JSON, Project Preset, Prompt, collapsible Advanced Options,
Generate); **right:** Live Preview + queue status + slim active-jobs status
strip. All long-running actions run in a background worker thread, so the
window never freezes.

**Unified single + parallel UI (Rev. 116f):** the mode toggle was removed —
three collapsible accordion sections (collapsed by default, live counts in
the titles) are always available in the Generation column:
**Reference files** (up to 10 files, ✓/✗ validation badges), **Model slots**
(10 editable rows — checkbox, model ID entry, provider dropdown, *Save slots*;
model IDs are entered directly, no Config detour) and **Parallel options**
(media types Image/Video/Voice/Sound/Music · presets · output formats).
*Config → Model Slots* remains the persistent editor for the same slots
(10 rows: enabled toggle, model ID, provider mapping, label). As soon as model slots or parallel options are ticked the request runs
auto-parallel; otherwise it is a single-stream run. Parallel runs
report per-task results in the Queue status table under the preview.

- **Menu:** File → Config… | Reload JSON | Exit · **Tools →** Status… |
  Optimise image to WebP… | Publish to Cinema… | Batch generate from prompts
  file… · Help → About. Everything else — project config, schema file,
  requirements editor — lives in **Config → Output**.
- **Full CLI parity in the GUI:** `status`, `optimize`, `import` /
  `--publish-to-cinema`, `generate-batch` and `budget set daily|monthly`
  are all available as **Tools** menu entries and in *Config → Budget Caps*;
  long-running work runs in the background worker with Cancel support.
- **Project title:** the left column shows **Project: …** (from `project_name` in the
  loaded JSON; also appended to the window title). New asset types / presets
  written in the JSON appear automatically in the dropdowns when loaded;
  *Reload JSON* re-reads **both** `configproject.confproject.json` AND
  `configproject.schema.json` from disk (fresh validation).
- **File → Config…:** provider dropdown + *Enabled for generation* toggle +
  masked API key (Save to System Keyring),
  **Output** tab — output directory, project config with **Load / Unload**
  buttons and the **project schema file** (`.json`, default
  `config/configproject.schema.json`; paths are shown and stored relative,
  e.g. `config/configproject.confproject.json` — never `/home/...`),
  **Defaults & Budget** — two optional fixed values: *Variants per generation*
  (batch 1–4, pinned when set) and *Budget for generation* (USD, overall cap
  enforced by the `BudgetTracker` before every paid call; empty = unlimited),
  and **Budget Caps** — per-provider daily/monthly caps + current spend.
  The main window reloads / unloads the project config when the dialog closes.
- **Config → Output → Project Requirements…:** GUI editor for the project requirements JSON
  (**Asset Types** e.g. poster, banner, card, promo video, sound/music, letter,
  postcard + **File Formats** e.g. jpg, png, svg, mp4, mp3, wav, Microsoft/OpenOffice
  documents, pdf) — free-form and always extendable.
- **Smart JSON loading:** the *Browse… / Load / Unload* buttons in
  **Config → Output** and the preset *Change…* button open in the `config/`
  folder and route by content automatically — combined project config
  (`configproject.confproject.json`), presets JSON, requirements JSON and
  **JSON Schema files** (a chosen schema, e.g. `configproject.schema.json`,
  becomes the active validation schema via `project_schema` and the project
  config is re-validated immediately).
- **Strict config validation:** the GUI loads the project config through
  `config_manager.ConfigManager` — **nothing** appears in the Asset Type /
  Project Preset dropdowns (both disabled, Generate disabled) until BOTH
  `configproject.confproject.json` AND `configproject.schema.json` are loaded
  and the document validates against the schema (`Bitte Projekt-JSON &
  Schema-JSON laden.`).
- **Advanced Options:** structured prompt builder (Style / system prompt,
  Negative prompt), Temperature slider (0.0–1.5), Seed + Random button,
  Batch count (1–4), Output format, aspect ratio per media type, plus a live
  cost/token preview under Generate.
- **Agent mode:** checkbox *Als strukturierten AI-Agent ausführen* (enabled only
  with valid config **and** a key in the SecretVault) runs the 3-step pipeline
  `plan → synthesize → execute` (`agent.py`); the API key never leaves the vault.

The CLI commands below remain fully functional and unchanged.
Architecture details: [`GUI_ARCHITECTURE.md`](GUI_ARCHITECTURE.md).

## Command reference

| Command | Purpose |
|---|---|
| `generate` | Generate one image/video/voice/sound/music asset (single or parallel flags) |
| `generate-batch` | Generate several assets concurrently (bounded pool) |
| `generate-parallel` | Parallel multi-model/media/format generation (`--models`, `--presets`, `--formats`, `--reference`) |
| `generate-batch-config --file F` | Run a batch config file (JSON/YAML — see `BATCH_CONFIG_SCHEMA.md`) |
| `config-ui` | Open the Configuration Settings Popup (tkinter, with console fallback) |
| `status [--json]` | Fast dashboard: providers ✓/✗, budget usage, output health, history, model slots |
| `models [--search Q] [--cap C] [--type T] [--json]` | Model catalog with capabilities — search/filter, `--stats`, `--add` / `--remove` custom models |
| `gui-script --file PLAN.json` | Launch the GUI and run an agent action plan (`set_model`, `set_prompt`, `generate`, `wait`, `state` …) — the agent drives the same window the user uses |
| `menu` | Interactive terminal menu (mirrors Control Center UX) |
| `providers list\|add\|remove\|active` | Manage custom providers; `active <id>` sets the active provider |
| `config show\|set KEY VALUE` | Show/set the toolbox config (GUI parity): active_provider, output_dir, project paths, defaults.batch_count, budget.total |
| `slots list\|set N\|clear N` | List/set/clear the 10 model slots (same data as the GUI slots matrix) |
| `keys status\|set PROV\|remove PROV` | API keys: masked prompt or `--stdin`, status labels only — the key value is never printed (agent-safe) |
| `budget show\|set` | Daily/monthly budget caps per provider |
| `optimize --input FILE` | Optimise image to WebP (downscale-only, metadata stripped) |
| `import FILE…` | Register generated file(s) into the cinema media pool |

### `generate` / `generate-parallel` flags (Rev. 116)

| Flag | Description |
|---|---|
| `--type` | `image` \| `video` \| `audio` (Voice) \| `sound` \| `music` |
| `--prompt` | Generation prompt (required) |
| `--preset` / `--presets` | Single preset or comma-separated list (parallel multi-format) |
| `--model` / `--models` | Single model id or comma-separated list, 1–10 (parallel multi-model) |
| `--formats` | Comma-separated output formats, e.g. `png,webp` |
| `--reference FILE` | Reference file — repeatable, max 10, validated per media type |
| `--parallel` / `--single` | Force parallel multi-mode / single-stream execution (single is default) |
| `--provider` | Provider id or `auto` |
| `--concurrency` | Max concurrent atomic tasks (default 4) |

## Cinema presets

| Preset | Ratio | Default px | Use case |
|---|---|---|---|
| `movie_poster` | 2:3 | 1080 × 1620 | Movie posters |
| `display_landscape` | 16:9 | 1920 × 1080 | Digital signage displays |
| `display_portrait` | 9:16 | 1080 × 1920 | Portrait touch / kiosk displays |
| `marketing_banner` | 21:9 | 2560 × 1097 | Ultra-wide marketing banners |

Custom sizes also accepted: `--preset 1280x720`.

## Security model

- **OS keyring first:** API keys are stored in the OS native keyring
  (`keyring` package, service `full_cinema_ai_toolbox`) whenever available.
  Nothing is auto-read from repo files; runtime environment variables
  (`<PROVIDER>_API_KEY`) override and are never written to disk. When no OS
  keyring is usable (Rev. 116j) the key is saved to a per-user fallback file
  (`keys.json`, 0600, OS config dir — outside the repo); the status then
  reads `Configured in local file (fallback)`.
  Saving a key requires the `keyring` package (plus `secretstorage` on Linux)
  for the interpreter that launches the toolbox:
  `python3 -m pip install --user keyring secretstorage` (Ubuntu/Debian with
  PEP 668: add `--break-system-packages`, or `sudo apt install python3-keyring
  gnome-keyring`).
  `python3 -m docs.toolbox.ai_toolbox status` prints the active backend — and,
  if it is unusable, the exact reason plus the matching install command
  (the same diagnosis is shown in *File → Config → Providers & Keys*).
- **Zero-exposure UI:** key fields are always masked (`show="*"`) and shown
  with a *Save to System Keyring* action. Key values and lengths never appear
  in CLI output, logs or status labels (only "Configured in Keyring" /
  "Configured via Environment" / "Missing").
- **Legacy migration:** an old plaintext `.secrets.json` can be migrated into
  the keyring and deleted via `secrets.migrate_legacy_secrets()` (runs
  automatically when the Config dialog opens).
- **SecretVault (agent-protected gateway):** `secrets.VAULT` hands a key only
  to a short-lived request callback (`execute_authorized_request(provider,
  cb)`) and returns just the response; `repr()`/`str()` render
  `<SecretVault: PROTECTED>`. Generator and agent never hold the raw key, so
  no prompt injection, log dump or agent step can exfiltrate it.
- **Budget guardrails:** every paid generation passes through the
  `BudgetTracker` before any network call — per-provider daily/monthly caps
  plus the optional overall *Budget for generation* from Config → Defaults &
  Budget (`budget.total`).

## Configuration files (JSON)

All configuration lives in **JSON files that never contain API keys** (keys are
keyring-only, see Security model) — **ALL JSON config files sit together in
the `config/` subfolder** (`docs/toolbox/ai_toolbox/config/`):

| File | Role |
|---|---|
| **`config/config.json`** | **Own Toolbox-Config file** — the active toolbox settings (providers, budget, active provider, output dir, active project file paths). Non-secret; API keys stay in the OS keyring. Read/written by `config_store.py` |
| **`config/configproject.schema.json`** | **Complete schema** — describes EVERYTHING: toolbox settings (providers, budget, paths), the project data (`project`: `file_formats`, `asset_types`, `presets` with `$defs`) **and** the standalone combined project config (top-level `schema`, `project_name`, `file_formats`, `asset_types`, `presets`, `manifest`) |
| **`config/configproject.schemaexample.json`** | **Complete template** — all sections in one file: toolbox config defaults + `project` block (project_name, description, 15 file formats, 10 asset types, 8 presets) |
| **`config/configproject.confproject.json`** | **Combined project config** of FULL_CINEMA_MANANAGTSYSTEM — everything the project needs in ONE file: `file_formats` (15), `asset_types` (10), `presets` (8) + `manifest` (tool metadata). Active file for `active_project_config` |
| `config/configproject.confprojectexample.json` | **Template** for the combined project config (Example Project, same structure) |

The combined template `configproject.schemaexample.json` can be copied/loaded as ONE file —
the GUI detects it (`combined`) and fills **both** the Asset Type dropdown
(`project.asset_types`) and the Project Preset dropdown (`project.presets`).
The active project file is the combined **`configproject.confproject.json`**
(requirements + presets + manifest in one file; the ONE config key
`active_project_config` in `config.json` points to it). Only this file + its template
`configproject.confprojectexample.json` hold the project data — the tool manifest
is embedded as `manifest`. Every change in the GUI Requirements editor is **write-through saved**
to the JSON immediately (and on dialog close); external JSON edits are picked up
via **File -> Reload JSON**.

**Project requirements JSON** (editable in the GUI via **Config → Output → Project Requirements…**):
describes what the project needs —
`file_formats` (jpg, png, webp, svg, mp4, webm, mp3, wav, docx/xlsx/pptx [Microsoft],
odt/ods/odp [OpenOffice], pdf) and `asset_types` (poster, banner, card, flyer,
promo_video, trailer, sound_music, voiceover, letter, postcard … with `category`,
`media_type`, linked `formats` and `default_options`). Every list is free-form and
can be extended in the GUI at any time.

**Toolbox-Config resolution order** (`config_store.config_path()`):

1. **`docs/toolbox/ai_toolbox/config/config.json`** — own Toolbox-Config file
   in the `config/` subfolder (used whenever it exists — the default here)
2. `CINEHAUS_TOOLBOX_CONFIG_DIR` env override → `<dir>/config.json`
3. OS user config dir (fallback when no project config.json exists):
   Linux `~/.config/cinehaus-ai-toolbox/config.json` ·
   macOS `~/Library/Application Support/cinehaus-ai-toolbox/config.json` ·
   Windows `%APPDATA%/cinehaus-ai-toolbox/config.json`

`config.json` keys: `custom_providers` (provider id → `{label, endpoint, models,
default_model, auth_header_key, auth_header_format, category, media_types}`),
`budget` (`daily`/`monthly` USD caps per provider), `providers_disabled`,
`active_provider` (provider dropdown selection used for generation), `output_dir`
(relative to the toolbox folder, e.g. `"output"` → the standalone
`docs/toolbox/ai_toolbox/output/` subfolder next to `config/`),
`active_project_config` (path to the ONE combined project config file, e.g.
`config/configproject.confproject.json`), `project_schema` (JSON Schema used to
validate the project config; `''` → `config/configproject.schema.json`),
`model_slots` (Rev. 116 — up to 10 `{slot, model_id, provider, enabled, label}`
definitions, edited in **Config → Model Slots**), `ui_mode` (Rev. 116 —
`simple` default or `parallel`; toggled in the Generation panel), `updated_at`.
Legacy keys (`active_project_presets` / `active_project_requirements`) are
still read and are dropped on the next save.
Paths inside the toolbox folder are stored **relative** to the `ai_toolbox/`
folder (e.g. `"config/configproject.confproject.json"`, output dir `"output"`)
and resolved against it — the JSON contains no machine-specific `/home/...`
paths and is identical in dev/test/prod.
The `.desktop` files in `assets/` are portable templates (`@LAUNCHER@` /
`@ICON@` placeholders); `install-desktop-integration.sh` resolves them into
`~/.local/share/applications/` at install time.

## Performance notes

- Persistent HTTP connection pools per provider (httpx, HTTP/2 when available)
- 64 KB chunked streaming downloads (large videos never fully in RAM)
- 10-minute TTL model-list cache (no repeated metadata calls)
- Concurrent batch generation via `asyncio.gather`
- Default output format WebP for fast display delivery
- Lazy imports for fast CLI start-up

## See also

- `GUIDE.md` — step-by-step operator manual (incl. §12 GUI walkthrough)
- `GUI_ARCHITECTURE.md` — GUI module map, threading model, parity table
- `CHANGELOG.md` — revision history (Rev. 116 multi-modal/parallel expansion)
- `BATCH_CONFIG_SCHEMA.md` — batch config JSON/YAML schema + examples
- `configproject.confproject.json` — combined project config (requirements + presets + manifest)
- `../README.md` — parent Dev/Test toolbox index