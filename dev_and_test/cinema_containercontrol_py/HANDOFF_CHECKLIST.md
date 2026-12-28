# HANDOFF_CHECKLIST — Cinema ContainerControl (Python edition)

Snapshot for a fresh chat thread (AGENTS.md §2d new-chat discipline).
Date: 2026-12-27 · State: **complete, all slices green**.

## Where we are

- Target package: `dev_and_test/cinema_containercontrol_py` — 33 Python files,
  all < 350 lines, 1 external dependency (`customtkinter`).
- Reference: the former Rust client (`dev_and_test/cinema_containercontrol`,
  Rev. 86) was **removed** after parity; the registry now lives in this package
  (`container_registry.json`) and the shim
  `dev_and_test/tools_dev/cinehaus_control_gui.py` forwards here.
- Docs: package `README.md` + `docs/guides/03_guides/GUIDE_ContainerControl_Py.md`.
- Planning artefacts: `PLAN.md`, `TASKS.md`, this file.

## Verified on the build host (Python 3.14, no tkinter/customtkinter installed)

```bash
cd dev_and_test/cinema_containercontrol_py
python3 -m py_compile main.py app*.py core/*.py ui/*.py tests/*.py   # OK
python3 -m unittest discover -s tests -p 'test_*.py'                # 32 tests OK
python3 main.py --list-profiles                                     # rc 0
wc -l main.py app*.py core/*.py ui/*.py                             # max 333
```

Stub-import smoke (`PYTHONPATH` with a fake `customtkinter` + `tkinter`) imports
`app`, `app_actions`, `app_logs`, `app_tools`, `ui.*`, `main` without errors.

## Not yet verified (needs a desktop workstation)

1. `sudo apt install python3-tk` then `./run.sh` — first real render.
2. Visual check: tree layout, tooltips, drawer resize, dialogs.
3. Live docker actions against the Dev/Test stack (never production, §2e).
4. Startup time measurement (< 1–2 s target).

## Resume commands (fresh thread)

```bash
cd dev_and_test/cinema_containercontrol_py
python3 main.py --self-check               # headless environment check
./run.sh                                   # GUI (no venv needed when customtkinter is available)
```

## Key facts a successor must know

- Registry resolution: `CINEHAUS_CC_REGISTRY` → local copy → `../cinema_containercontrol/container_registry.json`
  (shared single source of truth; 58 services at audit time).
- Shared state files: `~/.config/cinema-containercontrol/{switches,profiles}.json`,
  `dev_and_test/simulations/pos_terminal_state.json`,
  `dev_and_test/docker_containers/integrations.json` — byte-compatible with Rust.
- Env overrides identical to Rust: `CINEHAUS_COMPOSE_DIR`, `CINEHAUS_CC_CONFIG_DIR`,
  `CINEHAUS_CC_REGISTRY`.
- Threading rule: UI thread only drains `queue.Queue` every 100 ms; poller/actions/
  logs/stats/tools run in daemon threads.
- Approved decisions (PLAN.md §3): CLI subprocess (no Docker SDK), threading+queue
  (no asyncio), stdlib pty shell.
- Do not touch the Rust sources; do not point profiles at production hosts.
