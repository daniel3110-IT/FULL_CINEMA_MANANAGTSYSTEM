# AI Media Toolbox — Changelog

Revision history of the AI Toolbox (`docs/toolbox/ai_toolbox/`). Revision
numbers match the repository-wide `Rev. N` comment markers (AGENT.md §6.8).

## Rev. 119 — Performance: Lazy-Tabs, Preview-Debounce, schnelle tk-Widgets

Start- und Bearbeitungspfad des CINEHAUS-Studios beschleunigt (2026-12-31);
alle Funktionen und CLI-Parität unverändert (Referenz-Messung der Sandbox).

### Start (~12,7 s → ~3 s)
- **Lazy-Tabs**: nur „Basis & Presets" wird beim Start gebaut; „Modelle",
  „Medien-Inputs", „Advanced", „Presets" baut `ControlsTabs.ensure_tab()`
  beim ersten Öffnen (`CTkTabview(command=…)` → `_on_tab_changed`, `_switch_tab`
  ensured ebenfalls). `_current_request(with_markup=True)` ensured
  „Medien-Inputs" vor jedem Markup-Zugriff.
- **Rechte Spalte verzögert**: `_build_right()` via `after(10, …)` nach dem
  Fenster-Start; Guards in `_on_job_done`, `_apply_preview_mode`,
  `_on_preview_mode`.
- **Video-Sektion lazy**: `_ensure_video_section()` baut die Video-Widgets
  erst beim ersten Video-Modus (`refresh_media_sections` / `_refresh_ref_media`).
- **Presets-Tab**: `tk.Listbox` statt 65 CTk-Buttons; „Auswahl übernehmen"
  oder Doppelklick (`apply_selected`), Suche/Filter unverändert.
- **Schneller tk-Widget-Kit** (`tabs_base`: `_tk_label`, `_tk_button`,
  `_tk_menu`, `_tk_scale`, `_tk_check`, Palette `#141A22`/`#1B2430`):
  Modell-Slots, Medien-Sektionen und Advanced-Tab nutzen native Widgets —
  Erst-Draw ~10× schneller als CTk-Widgets in der `CTkTabview`, gleiche
  State-Variablen/Payloads.

### Vorschau & Bearbeitung (~8,2 s → ~0,5–1 s Preview; Markup-Stroke ~0,6 ms)
- `DockablePreviewPanel`: `<Configure>`-Debounce via `after_idle`
  (`_on_configure`), Foto-Cache `(id(pil), size)` (`_photo_key`), Skip bei
  unveränderter Label-Box (`_last_box`) — stoppt die Configure→Render→
  Configure-Schleife (30 → ~13 Render für ein 1920×1080-Bild).

### Tests
- `test_ai_toolbox_studio.py`: `test_lazy_tabs_deferred_right_column_and_fast_preview`
  und `test_fast_tk_widgets_replace_ctk_in_tabs`.

## Rev. 118 — CustomTkinter Studio, multi-reference editing & video lifecycle

Rebuild of the AI Toolbox front end + OpenRouter studio engine (2026-12-31).
Legacy CLI invocations (`--preset` / `--formats` / `--reference` only) stay on
the existing `generator.py` pipeline; new flags route through `cli_studio.py`.

### Backend — `openrouter_payloads.py`, `openrouter_client.py`, `media_utils.py`, `budget_guard.py`
- `POST /api/v1/images`: text-to-image + image-edit with `input_references`
  (1–10), RGBA `markup` overlay, `aspect_ratio` (1:1 · 2:3 · 3:2 · 16:9 ·
  9:16 · 21:9), `resolution` (1K/2K/4K), `output_format` (png/webp/jpeg),
  `output_compression` (0–100, webp/jpeg only), `n` variants 1–4, `seed`.
- `POST /api/v1/videos`: async submit → poll (5 s interval, cancel-aware,
  timeout 1800 s) → download (`unsigned_urls[0]`, fallback
  `/api/v1/videos/{id}/content`). Payload: `frame_images` (first_frame /
  last_frame), `input_references` (video-to-video + style refs), `duration`
  2–30 s or `-1` (auto = source length, video-edit only), `resolution`
  480p/720p/1080p, `generate_audio`.
- Model discovery: `GET /api/v1/models`, cached 60 min in
  `output/openrouter_models_cache.json`; pre-flight validation returns German
  error messages **before** any credit is spent (duration bounds, resolutions,
  reference limit, catalog constraints, edit-needs-reference).
- `media_utils.py`: `encode_to_data_uri` (URL/data-URI pass-through, local
  image/video files → base64), `build_markup_rgba` / `save_markup_overlay`
  (transparent RGBA PNG, same size as reference #1), `import_to_cinema_pool`
  (`poster` / `placeholderposter` / `trailer` / `display`).
- `budget_guard.py`: per-request estimates (image $0.04, video $0.35 ×
  resolution/duration factor), `BudgetTracker` cap gate, JSON job history
  `output/jobs_history.json` (max 500 entries).

### CLI — `cli.py`, `cli_studio.py`
- New `--type` values: `image-edit`, `video-edit`.
- New `generate` flags: `--ref` (repeatable), `--markup`, `--aspect-ratio`,
  `--resolution`, `--format`, `--compression`, `--variants`, `--seed`,
  `--first-frame`, `--last-frame`, `--ref-media` (repeatable), `--duration`
  (2–30 or -1), `--no-audio`, `--import-pool`, `--pool-category`, `--dry-run`
  (prints resolved payload + estimate; no API call, no key needed).
- Backward compatible: classic invocations without studio flags keep using
  `generator.generate_sync`.

### GUI — CustomTkinter "CINEHAUS AI Studio" (`gui/`)
- New dark-theme CTk modules (each < 350 lines): `app_window.py` (toolbar,
  2-column split weight 3:2, fixed Generate footer, live cost estimate),
  `tabs_controls.py` + `tabs_base.py` / `tabs_media.py` / `tabs_advanced.py`
  (CTkTabview: Basis & Presets · Modelle (10 slots) · Medien-Inputs ·
  Advanced & Parallel), `markup_canvas.py` (brush/rect/eraser → RGBA export),
  `preview_panel.py` (docked / CTkToplevel popup 900×750 / hidden, batch
  variant switcher, Play · Viewer · Folder · Ref #1 · Media-Pool actions),
  `config_dialog.py` (key via SecretVault, budget report, connection test),
  `studio_request.py`, `studio_jobs.py` (worker + cancel event),
  `studio_actions.py` (multi-turn "Ergebnis als #1" + Undo stack),
  `image_photo.py` (Pillow → `tk.PhotoImage` PNG bridge — no `PIL.ImageTk`
  dependency, required on hosts without `python3-pil.imagetk`).
- `gui_app.py` launches the CTk studio; falls back to the classic
  tkinter/ttk window when `customtkinter` is missing.
- Dependencies: `docs/toolbox/requirements.txt` (`customtkinter>=5.2.0`,
  `Pillow>=10.0.0`, `requests>=2.31.0`).
- **Addendum:** Basis tab now carries the project schema row
  (`configproject.schema.json`, default `config/configproject.schema.json`)
  with Change… / „Prüfen" — validation runs `ConfigManager.load()` and shows
  ✓/✗ plus asset-type/preset counts; the chosen project/schema pair persists
  via `set_active_project_config` / `set_project_schema`, and a silent
  startup validation runs once. The right-hand Live Preview gained direct
  edit entry points: **Bild bearbeiten** (switches to Image-Edit, preview file
  becomes reference #1 and markup base, jumps to Medien-Inputs) and
  **Video bearbeiten** (switches to Video-Edit, preview file becomes the
  source reference).
- **CLI parity for the newest functions:** `config validate [--project PATH]
  [--schema PATH] [--json]` runs the same validation core
  (`config_manager.validate_project_files()`, shared with the GUI) and exits
  0/1 with ✓/✗ or a JSON result; `generate --edit <file>` is the CMD twin of
  the preview buttons — an image routes to `image-edit` with the file as
  reference #1, a video (`.mp4/.mov/.webm/.mkv`) routes to `video-edit` with
  the file as source reference (works with `--dry-run`, no key needed).
- **Security:** keys stay inside `SecretVault.execute_authorized_request()`
  only — never in results, job history (`output/jobs_history.json`), error
  messages or stdout (`--dry-run` does not touch the vault at all). Covered
  by `SecretSafetyTests` (sentinel-key leak checks + static hygiene) and
  `CliParityTests` in `test_ai_toolbox_studio.py` (49 tests).
- **Editing usability fixes (same Rev. 118):**
  - Top **„Modus" segmented switch** above the tab view
    (`Image · Image-Edit · Video · Video-Edit`) — one click to switch into an
    edit mode, kept in sync with the Tab-1 Media-Type dropdown.
  - **All editing happens in the left column:** the „Medien-Inputs" tab now
    carries the **„Bild bearbeiten …"** and **„Video bearbeiten …"** buttons
    (file picker → Image-Edit with markup base / Video-Edit with source
    reference). The right-hand preview panel is view/transfer only again
    (Play · Open in Viewer · Open Folder · Als Ref #1 · Media-Pool import) —
    the edit buttons were removed from it.
  - **No built-in vendor model and no auto-router fallback:** the operator
    enters the model id manually (GUI Tab „Modelle" slot #1 or
    `--model <id>`); the slot value is read automatically (no "Save slots"
    click required). Presets, plan box, Vorschau dialog and CLI `--dry-run`
    work WITHOUT a model (plan shows `Modell: — (nicht gesetzt)`); an actual
    Generate / non-dry-run CLI call without a model stops with
    `Kein Modell angegeben — bitte Modell-ID eintragen …` before any API
    call — there is **no** `openrouter/auto` fallback. GUI Generate jumps to
    the Modelle tab.
  - `generate_images()` falls back to the proven legacy route
    `POST /api/v1/images/generations` (`build_legacy_image_payload`:
    width/height/n + base64 `references`, response `b64`/`b64_json`/`url`) when
    `/api/v1/images` answers HTTP 400/404/405/422; the result reports
    `"route": "api/v1/images/generations"`.
  - `keys` subcommand now reaches its handler in `cli.main` (was falling
    through to the help screen).
  - **Markup canvas (left Medien-Inputs tab) responsive & with Undo:** the
    base image is converted to a `tk.PhotoImage` only once and cached
    (`_photo_key`); drag/press/release now redraw only stroke items
    (`_refresh_strokes`, canvas tag `stroke`) instead of re-encoding the whole
    image on every mouse move. New **„Rückgängig"** button removes the last
    markup stroke (`MarkupCanvas.undo()`); „Maske löschen" still clears all.
    Verified on host: brush → rect → eraser → undo (3 → 2 strokes), RGBA
    overlay exported with the reference image dimensions, request carries
    `markup` + reference #1.
- **Creative presets (Higgsfield-inspired, same Rev. 118):**
  - `camera_presets.py` — **65 camera moves** (Crash Zoom In/Out, Bullet
    Time, Dolly In/Out, Dolly Zoom, 360 Orbit, Crane/Jib, Whip Pan, FPV
    Drone, Snorricam, Hyperlapse, Car Chasing, Robo Arm, …) with group +
    prompt fragment.
  - `effect_presets.py` — **43 visual effects** (Bullet Time, Earth Zoom,
    Clones, Frozen in Motion, Comic, Particles, Moonwalk, …).
  - `image_actions.py` — **9 image-edit actions** (Objekt entfernen, Personen
    entfernen, Text/Logo entfernen, Bereich ersetzen, Relight, Hintergrund
    ersetzen, Bild erweitern, Kamerawinkel, Aufhübschen); masked regions use
    the RGBA markup overlay.
  - `creative_prompts.py` composes the user prompt (`Camera movement: …`,
    `Visual effect: …`, action template) with German unknown-preset errors.
  - GUI (left Medien-Inputs tab): dropdowns **Bild-Aktion** (image section),
    **Kamera-Preset** + **Effekt** (video section); Generate pre-checks
    (unknown preset / image action without reference).
  - CLI: `generate --action <slug>` (→ image-edit, needs `--ref`),
    `generate --camera <slug>` / `--effect <slug>` (→ video), plus new
    `presets [--kind camera|effect|action] [--json]` listing all slugs;
    `--dry-run` shows the composed prompt.
  - **GUI expansion (same Rev. 118):** new 5th tab **„Presets"** — kind
    filter (Kamera / Effekt / Bild-Aktion), live search, scrollable list,
    click to apply (sets the matching dropdown + switches to Video or
    Image-Edit), **Zufall**, **Zurücksetzen**, active summary
    (`Aktiv: Kamera=… · Effekt=… · Bild-Aktion=…`) und prompt-fragment hint.
    New footer button **„Vorschau"** opens a dialog with the effective prompt
    + parameters (GUI twin of CLI `--dry-run`, no API call).
    `presets --search <text>` filters the CLI list like the GUI search.
  - **Live plan box in the left column:** a read-only textbox above the
    Generate footer always shows what will be created — for BOTH image and
    video: `Geplant: <kind> · Modell: <id|— (nicht gesetzt)> · [Bild-Aktion=… |
    Kamera=… · Effekt=…] · [Refs:/Quelle: <files>]` plus the effective prompt
    (`creative_prompts.plan_summary()`); updates live on every prompt/mode/
    preset/reference change.
  - **Budget-Guardrails removed from the GUI:** the Config dialog and the
    toolbar no longer display budget caps/spend (per request — no caps
    needed); the dialog now only holds OpenRouter key (masked, SecretVault)
    and the model-catalog connection test. The backend `BudgetTracker` gate
    is unchanged for CLI/API calls.

### Tests
- `dev_and_test/tests/test_ai_toolbox_studio.py` (32 tests): image-edit /
  video / video-edit payloads, RGBA markup export, data-URI encoding, video
  polling (success · cancel · failure · timeout · content fallback),
  generation payload + cost, budget guardrails + job history, CLI `--dry-run`
  for all three studio types, legacy routing guard.
- Host smoke (customtkinter 6.0.0): window construction, preview render,
  markup RGBA export and estimate footer verified.

## Rev. 117 — Phase II asset production run (CineOwl mascots + ad set, ≤ $15 budget)

First production asset run through the toolbox for FULL_CINEMA_MANANAGTSYSTEM
Phase II (2026-12-31). No code changes — operational record.

- Budget guard set before generation: `budget.total = 15.00`,
  `daily openrouter = 15.00`, `monthly openrouter = 15.00`.
- 23 assets generated: **7 CineOwl mascots** (`qwen/qwen-image-3-pro`, presets
  display_landscape / display_portrait / 1024x1024, `--reference` chaining from
  M1) and **16 ad creatives** (`black-forest-labs/flux.2-pro`, 8 themes ×
  marketing_banner 2560×1097 + movie_poster 1080×1620).
- 24 history records (23 + 1 duplicate M1 retry); est. spend **$0.096**
  (~0.6 % of the $15.00 cap) — full record in
  `docs/reference/finops/ledger.md` §"Phase II — Asset Generation ledger".
- Outputs: `app/media/marketing/mascots/runtime/cino_*.png` +
  `app/media/marketing/ads/runtime/*_{banner,poster}.png`; wired as 16
  `marketing_ads` rows (Phase II S4-005).

## Rev. 116 — Multi-modal references, multi-model, parallel execution, adaptive UI

Expansion of the AI Toolbox (CLI + GUI) with optional multi-reference,
multi-model and parallel multi-media/multi-format capabilities. All new
capabilities are strictly optional — the default **Simple mode** keeps the
single-stream interface unchanged.

### Feature 1 — Multi-modal input across all 5 media types (text-to-X & reference-to-X)

- Five media types: **Image**, **Video**, **Voice** (key `audio`, backward
  compatible), **Sound / SFX**, **Music** (`media_types.py`).
- Up to **10 reference files** per generation request for every media type
  (image-to-image, video/image-to-video, audio-to-voice cloning/style
  transfer, audio-to-sound, audio-to-music).
- Strict validation in `validation.py`: max 10 references per job + supported
  file formats per modality (image: png/jpg/jpeg/webp/gif/bmp · video:
  mp4/webm/avi/mov · audio family: wav/mp3/flac/ogg/aac).
- `reference_manager.py` encodes validated references (base64 + MIME) into
  provider payloads; `generator.generate_sync` gained a `references` kwarg.
- CLI: repeatable `--reference <file>` flag (max 10).
- GUI: **ReferenceSlotList** panel (file picker, ✓/✗ badges) in parallel mode.

### Feature 2 — Multi-model configuration & execution (1 to 10 models)

- `multi_model_config.py`: 10 model slots (`model_slots` key in config.json)
  with per-slot model ID, provider mapping, label and enabled toggle.
- New Config tab **Model Slots** (`config_model_slots_tab.py`).
- GUI: **ModelSlotMatrix** panel — tick 1–10 configured models for a parallel
  A/B comparison or multi-model batch run.
- Non-secret only: API keys stay in the OS keyring (graceful fallback when the
  keyring is unavailable is unchanged).

### Feature 3 — Parallel multi-media, multi-format & project-scoped batch execution

- `parallel_engine.py`: expands a batch into atomic tasks (models × presets ×
  formats per media type) and runs them concurrently (`asyncio`,
  bounded concurrency, per-task failure isolation).
- `batch_config.py`: batch config files in JSON (stdlib) or YAML (optional
  PyYAML) — see `BATCH_CONFIG_SCHEMA.md`.
- Parallel media types (Image + Video + Voice + Sound + Music in one run),
  parallel formats/aspect ratios/resolutions (e.g. PNG + WEBP, 16:9 + 9:16).
- New CLI commands: `generate-parallel`, `generate-batch-config`; new `generate`
  flags: `--models`, `--presets`, `--formats`, `--reference`, `--parallel`,
  `--single`, `--concurrency`.
- GUI: **ParallelOptionsPanel** (media types / presets / formats) and
  **QueueStatusPanel** (live per-task results table).
- Project context preserved: project config, asset types, presets and output
  directory handling are unchanged; the parallel engine reuses them.

### Feature 4 — Adaptive / optional UI & CLI mode

- `ui_mode` setting in config.json: **`simple`** (default — clean single-stream
  interface) or **`parallel`** (reveals all multi-reference, multi-model and
  parallel media/format panels).
- `mode_toggle.py`: GUI checkbox toggling the modes; choice persists.
- CLI parity: `--single` forces the single-stream path; `--parallel` (or any of
  `--models`/`--presets`/`--formats`) routes through the parallel engine;
  batch config files implicitly enable parallel mode.
- **UI polish:** all parallel panels are wrapped in **collapsible accordion
  sections** (`gui/panels/collapsible_section.py`) — collapsed by default,
  with live counts in the titles (`Reference files (2/10)`,
  `Model slots (2/10)`) so the Generation column stays clean. The model slot
  matrix is **editable inline** (10 rows: checkbox · model ID entry · provider
  dropdown · *Save slots*) so model IDs can be entered directly without the
  Config detour; *Config → Model Slots* remains the persistent editor.

### Feature 5 — Model capabilities & collapsible GUI (Rev. 116c)

- `model_catalog.py` now declares per-model capabilities for ~45 built-in
  models: Bild-Gen (`image_generation`), Bild-Bearb. (`image_edit`),
  Ref. Bild (`image_reference`), Video-Gen, Ref. Video, Stimme-Gen,
  Ref. Stimme, Sound-Gen, Ref. Sound, Musik-Gen, Ref. Musik, Text.
- Custom models with capabilities persist in `config.json` (`custom_models`,
  non-secret) via `custom_models_store.get_custom_models/add_custom_model/remove`.
- GUI: collapsible **Modell & Fähigkeiten** section in the Generation panel —
  searchable model combobox (`model_search_combo.py`: filter entry narrows
  the list, FLUX / Seedream / Qwen Image / Z-Image …), auto provider
  suggestion, and the 12 capability checkboxes (`model_capabilities_panel.py`
  — auto-checked from the catalog, editable per model).
- Model Slot Matrix: model column is an editable catalog combobox; picking a
  model auto-fills the provider and shows the model's capabilities; 10 slots.
- CLI: `models` subcommand (`--search`, `--cap`, `--provider`, `--type`,
  `--json`, `--stats`, `--add`, `--remove`); handler in `cli_models.py`.
- Split helpers to keep the 350-line cap: `model_state_mixin.py` (ControlPanel
  model state), `cli_models.py` (models CLI handler).

### Feature 6 — GUI agent bridge: agent drives the GUI like a user (Rev. 116d)

- `agent_bridge.py`: `GuiAgentBridge` + `GuiAgentRunner` — an AI agent (or
  automation) operates the SAME window the operator sees: every action runs
  through the same widget variables, the same `build_request` and the same
  `MainWindow.start_generation` a mouse click would use (no separate code
  path, default user channel).
- Actions: `state` · `set_media_type` · `set_model` (auto-loads capabilities
  + provider hint) · `set_capabilities` · `set_prompt` · `set_mode`
  (simple/parallel) · `set_options` · `set_references` · `generate` · `wait`.
- CLI: `gui-script --file plan.json` (or `--json '[...]'`,
  `--exit-when-done`) launches the GUI and runs the action plan;
  the JSON summary prints when done. Handler in `cli_gui_script.py`.
- Headless alternative stays the CMD path (`generate`, `generate-parallel`,
  `generate-batch-config`, `models`).
- Tests: `dev_and_test/tests/test_ai_toolbox_gui_agent.py` (tkinter-free fakes).

### Feature 7 — UI readability & manual model entry (Rev. 116e)

- Fixed unreadable comboboxes (white text on white in the readonly state) via
  explicit `TCombobox` / `TEntry` state maps in `gui/theme.py`; brighter muted
  text (`fg_muted`) and borders for better contrast.
- The **Modell & Fähigkeiten** section moved to the TOP of the Generation
  column (directly under the mode toggle) — the model entry is the first
  thing you see.
- Presets no longer preselect a model: the model id is always entered
  manually (e.g. `black-forest-labs/flux.2-pro`,
  `bytedance-seed/seedream-5-5`, `qwen/qwen-image-3-pro`) — keine Vorauswahl.

### Feature 8 — Unified single + parallel UI, toggle removed (Rev. 116f)

- Removed the **Parallel / Advanced mode** toggle — the GUI is ONE unified
  work surface: *Reference files*, *Model slots* and *Parallel options* are
  always available as collapsible accordion sections (collapsed by default).
- `build_request`: references are always allowed (validated, max 10); the run
  switches to parallel automatically when model slots or parallel options
  (media types · presets · formats) are ticked — otherwise single-stream.
- `agent_bridge`: `state()["mode"]` reports `unified` on the new UI; the
  `set_mode` action answers with a clear message (toggle removed).
- Cleaner top of the Generation column (no toggle + no info text).

### Feature 9 — Model search + Model slots merged at the top; new models (Rev. 116g)

- The **Model slots** matrix now lives INSIDE the top **Modell & Fähigkeiten**
  section — one block at the top of the Generation column: search combobox →
  capability checkboxes → collapsible Model slots (1–10, enter model IDs
  directly). No separate slots section further down.
- Catalog additions (entered manually by the operator):
  `black-forest-labs/flux.2-pro` (FLUX.2 Pro),
  `bytedance-seed/seedream-5-5` (Seedream 5.5),
  `qwen/qwen-image-3-pro` (Qwen Image 3 Pro) — provider suggestion
  `openrouter`, capabilities `image_generation` · `image_reference` ·
  `image_edit`. Any other custom ID can still be typed freely (no preselection).

### Feature 10 — Manual 10-model entry only, search removed (Rev. 116h)

- The **Model slots** matrix is now the ONE model-entry block at the top of
  the Generation column (inside the collapsible *Modelle & Fähigkeiten*):
  10 rows, plain text Entry for the model ID — no search field, no catalog
  dropdown. Enter up to 10 models manually, e.g.
  `black-forest-labs/flux.2-pro`, `bytedance-seed/seedream-5-5`,
  `qwen/qwen-image-3-pro`.
- Primary model = first ticked slot, else the first filled row (auto-synced to
  `model_var`); 1 model → single-stream run, >1 ticked or parallel options →
  parallel run (`build_request`).
- Capabilities auto-load for the primary model; per-row capability labels
  stay visible; provider suggestion applies when provider is `auto`.
- `agent_bridge`: the `set_model` action also writes the model into the first
  free slot (`set_first_free_model`).

### Feature 11 — Bidirectional config parity GUI <-> CMD (Rev. 116i)

- New CLI `config` command: `config show [--json]` (full non-secret snapshot:
  active_provider, output_dir, project paths, defaults, budget incl. total,
  model_slots, custom_models, custom_providers, providers_disabled) and
  `config set KEY VALUE` (active_provider, output_dir,
  active_project_config, project_schema, defaults.batch_count, budget.total).
- New CLI `slots` command: `slots list [--json]`, `slots set N --model M
  --provider P --on/--off`, `slots clear N` — same data as the GUI Model
  Slots tab / top slots matrix (multi_model_config).
- `providers active <id>` sets the active provider (GUI Config dropdown twin);
  `providers list` shows the active provider.
- `budget show` now includes `total_cap` / `total_spent` (overall budget from
  Config -> Defaults). Handlers live in `cli_config.py` (cli.py < 350 lines).
- GUI: new Config tab **Custom Models** (`config_custom_models_tab.py`) — add
  / remove custom models with capabilities (twin of `models --add/--remove`).

### Feature 12 — API-key fallback file when the OS keyring is unavailable (Rev. 116j)

- `set_api_key` no longer fails without an OS keyring: the key is saved to a
  per-user fallback file (`keys.json`, 0600, OS config dir — outside the
  repo) via new `key_fallback_store.py`. The GUI button "Save to System
  Keyring" now works everywhere; status reads
  `Configured in local file (fallback)` (`CONFIGURED_FILE`).
- `get_api_key` order: keyring → env var → fallback file. `is_configured`,
  `key_status`, `providers.provider_summary` and the GUI save path handle
  the new label; `remove_api_key` deletes from keyring AND fallback file.
- GUI Config → Providers & Keys shows the active fallback path; console
  `config-ui` and the `status` dashboard mention the fallback file too.
- Tests updated (`test_ai_toolbox_keyring_static.py`): fallback save/get/
  status/remove roundtrip + isolated config dir for the label test.

### Feature 13 — API keys via CMD + agent-safe handling (Rev. 116k)

- New CLI `keys` command (same store as the GUI: keyring -> fallback file):
  `keys status [--json]` (labels only: Configured in Keyring / Configured via
  Environment / Configured in local file (fallback) / Missing),
  `keys set <provider>` (masked getpass prompt or `--stdin` for piping),
  `keys remove <provider>`.
- Security: the key value is NEVER printed, echoed or logged; `keys status`,
  `config show`, the agent bridge state and the GUI only expose the status
  label. The AI agent cannot read keys via the CLI; generators use the
  SecretVault gateway as before.
- Tests: `keys set --stdin` -> status -> remove roundtrip asserts the value
  never appears in CLI output, `config show --json` or status listings.

### Documentation

- New: `CHANGELOG.md` (this file), `BATCH_CONFIG_SCHEMA.md`.
- Updated: `README.md` (features, command reference, config keys),
  `GUIDE.md` (operator workflow for the new features),
  `GUI_ARCHITECTURE.md` (new panels + config tab in the module map/layout),
  `docs/toolbox/README.md` (index entries).

### Tests

- `dev_and_test/tests/test_ai_toolbox_validation.py`
- `dev_and_test/tests/test_ai_toolbox_multi_model_config.py`
- `dev_and_test/tests/test_ai_toolbox_parallel_engine.py`
- `dev_and_test/tests/test_ai_toolbox_batch_config.py`

## Rev. 112 — AI Media Toolbox introduced

- Python CLI + tkinter GUI with manual API-key Config Settings Popup
  (`config-ui`), 5 built-in providers (OpenRouter, fal.ai, Replicate, OpenAI,
  Stability AI), cinema presets (`movie_poster`, `display_landscape`,
  `display_portrait`, `marketing_banner`), budget guardrails and the fast
  `status` dashboard.
