# TASKS — Cinema ContainerControl Python rewrite (vertical slices)

Status: all slices **done** (2026-12-27). Tick a box only when its gate is green
(AGENTS.md §2 vertical-slice protocol).

## Slice 1 — Core foundation + window skeleton
- [x] `core/paths.py`, `core/theme.py`, `core/registry.py`, `core/profiles.py`
- [x] `core/transport.py`, `core/log_pipeline.py`, `core/http_client.py`
- [x] `core/state_model.py`, `core/poller.py`, `core/actions.py`, `core/stack_ops.py`
- [x] `core/shell.py`, `core/tools.py`, `core/scenarios.py`, `core/compose_sync.py`, `core/selfcheck.py`
- [x] `main.py` (CLI dispatch, root guard, GUI launch)
- [x] Compile gate: `python3 -m py_compile core/*.py main.py` ✅
- [x] Smoke: registry loads (58 services, 4 groups), `--list-profiles` rc 0 ✅

## Slice 2 — Container tree + lifecycle controls
- [x] `app.py` (CinemaApp, 100 ms tick, event queue, busy flag)
- [x] `ui/top_bar.py` (profile switcher, presets, Start Stack / Stop All / Restart / Refresh, tools menu)
- [x] `ui/container_tree.py` (collapsible groups/subgroups, rows, counters, tooltip, unassigned bucket)
- [x] `app_actions.py` (switches, presets, profiles, endpoint, tooltip, stats)
- [x] Syntax + stub-import gate for app/ui modules ✅

## Slice 3 — Live stats + log viewer + shell + tools
- [x] `ui/drawer.py` (Logs tab: sources/tail/stream/load/copy/save/clear + search/level; Shell tab; resize grip; Hide/Show)
- [x] `app_logs.py` (log pipeline drain, streaming threads, filter cache, shell session)
- [x] `ui/dialogs.py` (ProfileDialog with Save/Test, Info, Help)
- [x] `ui/dialogs_tools.py` (Scenarios, Seeds, Quick Launch, POS, SSO)
- [x] `app_tools.py` (connection tests, IAM sync, seeds, scenarios, dialog openers)
- [x] On-demand stats sampler (10 s cache) ✅

## Slice 4 — Documentation + verification
- [x] `README.md` (prereqs, venv, startup, structure, tuning, troubleshooting, migration)
- [x] `docs/guides/03_guides/GUIDE_ContainerControl_Py.md` (architecture, startup/usage, tuning, troubleshooting, migration)
- [x] `run.sh`, `requirements.txt`, `.gitignore`
- [x] `tests/test_core.py` — 32 unit tests, all green ✅
- [x] `python3 -m unittest discover -s tests` → OK (32 tests) ✅
- [x] `wc -l` gate: every source file < 350 lines ✅
- [x] Stub-import smoke for UI/app modules ✅

## Open topics (non-blocking)

- Live GUI rendering could not be verified on the build host: `python3-tk` and
  `customtkinter` are not installed there. Verification was done via
  `py_compile`, stub-import smoke and the core unit tests.
- Startup timing on a real display: target < 1–2 s; the tree is built once and
  only dynamic labels are updated afterwards.
- [x] Colour-theme JSON preset for CustomTkinter — `core/theme_cinehaus.json`
  loaded by `core/theme.py` (override via env `CINEHAUS_CC_THEME`; built-in
  defaults preserved as fallback).
