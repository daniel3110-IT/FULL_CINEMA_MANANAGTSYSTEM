# Rev. 112 Integration Wave — Completion Report (2026-12-28)

Scope: AI Media Generation Toolbox, Admin Suite → Management relabel,
POS & Display registries, poster lifecycle + backfill, documentation sync.

## Delivered

### A — Universal AI Media Generation Toolbox (`docs/toolbox/ai_toolbox/`)
- Python CLI/package: `cli.py`, `config_ui.py`, `providers.py`, `generator.py`,
  `presets.py`, `cinema_import.py`, `status.py`, `secrets.py`, `budget.py`,
  `image_opt.py` (all files < 350 lines).
- Security-first manual API-key Config Settings Popup (`config-ui`), atomic
  `.secrets.json` (chmod 0600, gitignored) — never auto-reads `.env`.
- 5 built-in providers + custom provider CRUD (OpenAI-compatible / ComfyUI /
  Ollama / vLLM).
- Cinema presets: movie_poster 2:3, display_landscape 16:9, display_portrait
  9:16, marketing_banner 21:9, custom WxH.
- Budget guardrails (daily/monthly caps per provider), fast `status`
  dashboard (text + `--json`), interactive `menu`, direct cinema media pool
  import (`--publish-to-cinema`).
- Docs: `README.md`, `GUIDE.md`, `TOOL_MANIFEST.json`.

### B — Management relabel + simulation state engine
- `container_registry.json`: `admin-suite` → `management`; labels updated
  (Docker container name preserved).
- `docs/architecture/guidelines/LANGUAGE_IDENTITY_MAP.md`: Rev. 112 entry.
- `dev_and_test/simulations/sim_state.json`: scenario profiles (Weekend Rush,
  POS Stress Test, Low Traffic, Full Test Suite) + auto-stop timers.

### C — Management Center UI + POS/Display registries
- Mega-menu grid fix: `mgmt_meganav.php` wraps each group; CSS
  `.ch-meganav__group` removes whitespace gaps.
- New nav group `pos_display` in `management_nav.php`.
- Routes `admin_pos_registry`, `admin_display_registry` in `app/index.php`
  (+ shell routes, permission map `containers.manage`).
- Shared JSON registry store `app/includes/pos_display_registry.php`.
- Controllers/views for POS registry (pair/delete) and display registry
  (resolution/aspect, view assignment, kiosk lock idle, offline fallback).

### D — Movie poster lifecycle
- `app/media/movies/posters/` renamed to `app/media/movies/placeholderposter/`;
  `app/media/movies/poster/` reserved for originals.
- `media_paths.php` constant `MEDIA_MOVIES_PLACEHOLDERPOSTER_WEB` (+ legacy alias).
- `poster.php`, `generate_posters.php`, `formats.json` updated to new path.
- Upload naming: deterministic `<movie_id>_<sanitized_slug>.<ext>`.
- Placeholder generator runs as a library (`CINEHAUS_POSTER_GENERATOR_NO_MAIN`).
- New backfill CLI `app/cli/backfill_posters.php` (`--dry-run` supported).

### E — Documentation
- Root `README.md`: operator cheat sheet + Rev. 112 section.
- `AGENT.md`: Rev. 112 fast fact + command list.
- `docs/README.md`: AI toolbox index entry; `docs/toolbox/README.md` link.
- `docs/reference/status_history/current_state.md`, `DOCKER_AND_INFRASTRUCTURE.md`
  updated; poster paths updated across guides (`media_assets.md`,
  `production_runbook.md`, `PIPELINE_SPEC.md`, toolbox pipelines).

## Verification
- `python3 -m py_compile docs/toolbox/ai_toolbox/*.py` → OK.
- `python3 -m docs.toolbox.ai_toolbox --help` and `status --json` → OK.
- JSON validity: `sim_state.json`, `container_registry.json`, `TOOL_MANIFEST.json` → OK.
- Line cap: all new files ≤ 350 lines.
- UNVERIFIED: PHP lint (no `php` binary on this host); `backfill_posters.php --dry-run`
  requires the PHP runtime + DB (run in the dev container).
