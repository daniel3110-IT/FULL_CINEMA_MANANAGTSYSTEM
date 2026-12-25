# Rev. 86 — Cinema ContainerControl native Rust desktop GUI (wave register)

> **Status:** 🟢 Code in place — `cargo check` clean · `cargo clippy` clean · **35/35 Rust tests OK**,
> legacy Python suite **39/39 OK**, `code_audit` rc=0
> **Scope:** Dev/Test tooling rewrite — no `app/` code touched
> **Model routing:** PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214` (85/12/3 envelope)

## Objective

Rewrite `dev_and_test/cinema_containercontrol` from Python/CustomTkinter (slow startup,
UI lag) into a fast, lightweight **native Rust desktop GUI** with **full feature parity**
and update the project documentation.

## What changed

- **Native Rust desktop GUI** (`eframe`/`egui` 0.31 + `tokio` 1): GPU-rendered,
  immediate-mode 60+ FPS UI, instant startup, minimal RAM, non-blocking docker operations.
- **Full feature parity** with the Rev. 85 Python package:
  - 3-group collapsible container tree + subgroups + `Unassigned / New` bucket, descriptions,
    rich hover tooltips, running counters, Expand/Collapse All, group Start/Stop
  - per-row switch, state dot, endpoint opener, Start/Stop/Restart/Logs actions
  - top bar: env switcher, connection badge, Settings (profiles), presets Full/Core/Custom,
    Start Stack · Stop All (with confirm) · Restart Selected · Refresh, Tools menu
  - collapsible bottom drawer: Logs tab (multi-container sources, tail 100/200/500/All,
    Stream, Load, search, level filter, Copy, Save, Clear, virtualised row view) + Shell tab
    (pty `docker exec -it`, local profile only)
  - dialogs: Connection Profiles (CRUD + Test), POS Simulation (Bar/Karte), LDAP-SSO-Bridge,
    Info, Help, Scenarios (15 chaos triggers + reset), Seeds (`seed_massive.php`),
    Quick Launch (11 UI targets + simulator `/state` links), Confirm Stop All
  - CLI flags: `--self-check`, `--set-pos-bar`, `--set-pos-karte`, `--sync-registry [--write]`,
    `--list-profiles`, `--allow-root`
- **Legacy Python archived** → `dev_and_test/cinema_containercontrol/legacy_python/` *(deleted in Rev. 87)*
  (all 23 modules + README; `paths.py` PACKAGE_DIR fix; the `tools_dev` shim + the
  `test_cc_*` / `test_rev71_gui_static` / `test_rev83_static` tests re-pointed).
- **`container_registry.json` unchanged** (registry v2, 63 services — shared data file).
- **Integration points updated**: `code_audit.py` PY_GLOBS, `quality_gate.sh` py_compile,
  `tools_dev/cinehaus_control_gui.py` shim target, `.gitignore` (`target/`),
  package `README.md` (Rust build/run docs), `AGENT.md` map, `PROJECT_PROFILE.yaml`
  (`desktop_client: [rust-egui]`), topic READMEs, infra doc §2, this wave register,
  ADR-Rev86-01.

## Documents in this folder

| File | Content |
|---|---|
| [`01_analysis_and_plan.md`](./01_analysis_and_plan.md) | feature map of the Python tool, toolkit selection (eframe/egui vs iced vs slint), architecture plan, slices |
| [`02_completion_report.md`](./02_completion_report.md) | slice report: gates, changed files, verification evidence, open items |

## Performance evidence (design targets)

| Metric | Python/CustomTkinter (Rev. 85) | Rust/egui (Rev. 86) |
|---|---|---|
| Startup | seconds (Python + tkinter + customtkinter import) | instant (native binary, no interpreter) |
| Rendering | Tk widget tree rebuilds, flicker on re-layout | immediate-mode GPU (60+ FPS) |
| Docker ops | ThreadPoolExecutor + 100 ms Tk tick | tokio tasks + 100 ms egui tick (never blocks UI) |
| Log view | Tk Text insert per batched tick | virtualised `ScrollArea::show_rows` (visible rows only) |
| Memory | Python runtime + Tk + CTk overhead | native process, minimal footprint |

## Deviations / follow-ups

- `--allow-root` refuses instead of dropping root + re-exec (Python behaviour); simpler and
  safer — the error message tells the operator to start without sudo.
- Shell tab is Linux/macOS only (pty via libc `openpty`; Python also used stdlib `pty`);
  non-unix targets compile a stub that reports "not available".
- GUI layout verification (gate 7) needs a display session — operator step on the host
  (`cargo run --release` → manual checklist in `02_completion_report.md`).
- Docker integration (live `docker ps` / compose actions) needs the host docker daemon —
  the Rust unit tests cover all pure logic (registry, state, profiles, transport argv,
  poller parsers, logs, compose_sync, scenarios, tools, selfcheck).
