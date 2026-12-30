# GUIDE_ContainerControl_Py — operate the Python container administration GUI

Operational and user documentation for `dev_and_test/cinema_containercontrol_py`
— the lightweight Python/CustomTkinter replica of the Rust ContainerControl
(Rev. 86). **Dev/Test only** — production stays AI-free (AGENTS.md §2e).

Table of contents:
1. [Purpose & scope](#1-purpose--scope)
2. [Architecture overview](#2-architecture-overview)
3. [Startup guide](#3-startup-guide)
4. [Usage guide](#4-usage-guide)
5. [Performance tuning](#5-performance-tuning)
6. [Troubleshooting](#6-troubleshooting)
7. [Migration notes from the Rust version](#7-migration-notes-from-the-rust-version)
8. [Quality gates](#8-quality-gates)

---

## 1. Purpose & scope

| Aspect | Value |
|---|---|
| Package | `dev_and_test/cinema_containercontrol_py` |
| Runtime | Python 3.10+ with `python3-tk` and `customtkinter` |
| Footprint | ~30 KB of source + one pip dependency (the Rust checkout carried a ~2.4 GB `target/`) |
| Parity | 1:1 feature parity with the Rust Rev. 86 app (same screens, actions, CLI flags, files) |
| Boundary | Dev/Test Docker stacks only — never production hosts or containers |

## 2. Architecture overview

```
main.py                 CLI dispatch (--self-check, --sync-registry, …) → root guard → GUI launch
   │
   ▼
app.py — CinemaApp(LogsMixin, ToolsMixin, ActionsMixin, ctk.CTk)
   │   state: registry, StateModel, ProfileStore, LogPipeline, event queue
   ├── app_actions.py   switches · presets · profile switching · endpoint · tooltip · stats
   ├── app_logs.py      log sources · streaming · filter/copy/save · pty shell
   └── app_tools.py     connection tests · IAM · seeds · chaos scenarios · dialogs
   │
   ├── ui/              top_bar · container_tree · drawer · dialogs · dialogs_tools
   └── core/            UI-independent logic, mirrors src/*.rs one-to-one
          paths · theme · registry · state_model · profiles · transport · poller
          actions · stack_ops · log_pipeline · shell · compose_sync · tools
          scenarios · http_client · selfcheck
```

**Data flow and threading model**

- The CustomTkinter main thread runs only the 100 ms `after()` tick: drain the
  `queue.Queue` event channel, drain the bounded log pipeline, refresh the
  drawer, sample stats on demand.
- All blocking work runs in daemon threads: the `StatusPoller`
  (`docker ps -a --format '{{json .}}'`, 3 s cadence → 10 s back-off on error),
  action runners, log load/stream readers, the stats sampler and tool workers.
- Workers never touch UI objects; results cross the queue as tuples
  (`snapshot`, `action_done`, `stream_state`, `status`, `profile_test`, `seed_done`).
- `core/` imports cleanly without tkinter — the unit test suite runs headless.

**Boundaries**: `core/actions.py` + `core/stack_ops.py` are the only modules that
issue mutating docker commands (compose start/stop/restart/down, simctl).
`core/transport.py` is the only process-spawning layer (no Docker SDK, no socket).

## 3. Startup guide

1. **Prerequisites** — Python 3.10+, `python3-tk` (`sudo apt install python3-tk`),
   `python3-venv`, Docker Engine + Compose plugin, user in the `docker` group,
   a desktop session (X11/Wayland).
2. **Install** — no venv needed: `./run.sh` runs your system Python directly when
   `customtkinter` is importable; otherwise it tries `pip install --user` and only
   falls back to a `.venv` on externally-managed Pythons (PEP 668). Manual variant:

   ```bash
   cd dev_and_test/cinema_containercontrol_py
   python3 -m pip install --user -r requirements.txt   # one-time, no venv
   ```

3. **Start**:

   ```bash
   ./run.sh                 # system Python if possible, no venv required
   python3 main.py          # or start directly
   ```

4. **Headless diagnostics**: `python3 main.py --self-check`.

`run.sh` fails fast (exit 2) on missing python3 or python3-tk, and exits non-zero
when `pip install` fails — deterministic exit codes 0/1/2 per scripting standards.

## 4. Usage guide

| Area | How to use |
|---|---|
| **Top bar row 1** | Environment switcher (connection profiles), `Settings` (profile editor), connection badge (`connected · x/y running`), `Info`, `Help` |
| **Top bar row 2** | Presets `Full` / `Core Only` / `Custom`, `Start Stack`, `Stop All` (confirm dialog), `Restart Selected`, `Refresh`, `Tools & Simulators ▾` menu |
| **Container tree** | 3 main groups + subgroups, collapsible; group headers carry `x/y running` counters and Start/Stop; `Expand All` / `Collapse All` — each group starts/stops independently (see [GUIDE_INDEPENDENT_GROUP_STARTS.md](GUIDE_INDEPENDENT_GROUP_STARTS.md)) |
| **Service row** | ON/OFF switch (applies on the next Start Stack), label + description, state dot + state text, clickable endpoint, `Start` / `Stop` / `Rst` / `Logs` |
| **Hover tooltip** | image, ports/endpoint, volumes, dependencies, compose profile, state (+health), healthcheck, CPU/RAM (on-demand stats), stack |
| **Logs drawer** | pick container + `+ Add` sources, `tail` 100/200/500/All, `Stream` (live) / `Stop stream`, `Load`, `Copy`, `Save`, `Clear`; search + level filter with `x/y lines match` |
| **Shell tab** | pick container, `Attach` (local profile only, pty `bash|sh`), type + Enter/Send, `Close` |
| **Drawer chrome** | drag the top grip to resize, `Hide` / `Show` collapses the body |
| **Tools menu** | Scenarios (15 chaos triggers + reset), Seeds, Quick Launch, Connection Tests, IAM Sync, POS Simulation, LDAP-SSO-Bridge |
| **Status bar** | left: live status text; right: `last poll HH:MM:SS` |

Endpoint clicks copy the URL to the clipboard and open it in the browser.
The `Stop All` confirmation protects against accidental `compose down`.

**Independent groups & presets:** the registry splits into **Core (7, no profiles)**,
**Management (17, one profile per scope: `sso` `nextcloud` `erp` `identity` `office`
`tools` `mail` `talk` `sim-bus`)** and **Simulation (10 bundles, `profile sim`, no
dependencies)**. `Core Only` switches exactly the 7 `core_preset` services on; group
headers have their own Start/Stop (`group_action` → effective services of that group);
`Start Stack` starts only the switched-ON *effective* services (dependencies are
auto-implied) with `--profile` flags derived per service — a Core start emits no
profiles. CLI command reference: [GUIDE_INDEPENDENT_GROUP_STARTS.md](GUIDE_INDEPENDENT_GROUP_STARTS.md).

**Connection profiles** (`Settings`): kinds `local`, `context`, `ssh`, `tcp_tls`;
form validation mirrors the Rust rules (host/user required for SSH, context name
for context, TCP host for tcp_tls, port 1–65535). `Test connection` runs
`docker version` + `docker compose version --short` through the edited profile.

**CLI flags**: `--self-check`, `--set-pos-bar ok|reject`,
`--set-pos-karte ok|reject|timeout`, `--sync-registry [--write]`,
`--list-profiles`, `--allow-root` (debug only).

## 5. Performance tuning

| Knob | Location | Default | Effect |
|---|---|---|---|
| `UI_TICK_MS` | `app.py` | 100 ms | event-queue drain / drawer refresh cadence |
| `MAX_DISPLAY_LINES` | `ui/drawer.py` | 1500 | newest log lines rendered in the textbox (Copy/Save use the full buffer) |
| `LOG_QUEUE_LIMIT` | `core/log_pipeline.py` | 6000 | producer→UI queue bound (drop-oldest) |
| `LOG_FLUSH_LINES` | `core/log_pipeline.py` | 250 | max lines drained per tick |
| `LOG_MAX_LINES` | `core/log_pipeline.py` | 5000 | in-memory log history cap |
| poll cadence | `core/poller.py` | 3 s / 10 s | normal polling vs. error back-off |
| stats TTL | `app_actions.py` | 10 s | on-demand `docker stats --no-stream` cache |

Guidelines:
- Keep `UI_TICK_MS` at 100 ms — lower values only burn CPU without visible gain.
- Stats are sampled only after a tooltip hover — there is no permanent sampler.
- The tree updates labels in place; do not rebuild rows on snapshots (the first
  snapshot arrives asynchronously after the window shows).
- Logs: leave `Stream` off for idle stacks; `Load` fetches a bounded tail once.

## 6. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| `No module named 'tkinter'` | python3-tk missing | `sudo apt install python3-tk` |
| `ERROR: GUI dependencies missing` | venv lacks customtkinter | `.venv/bin/python -m pip install -r requirements.txt` |
| badge `offline — permission denied` | user not in docker group | `sudo usermod -aG docker $USER`, log out/in |
| badge `offline — docker CLI not found` | docker not installed / not on PATH | install Docker Engine |
| `docker compose plugin unavailable` | compose plugin missing | `docker compose version --short` |
| window not opening | no display session | run in a desktop session; use `--self-check` headless |
| container missing in tree | not in registry | find it under **Unassigned / New**; `--sync-registry --write` |
| stream keeps stopping | container exited / compose file drift | `Refresh`, check the row state, re-`Load` |
| shell refuses | non-local profile | shell requires the `local` profile |
| `--self-check` lists POS problem | state file not writable | check `dev_and_test/simulations/pos_terminal_state.json` permissions |

## 7. Migration notes from the Rust version

- **Shared state, zero conversion**: `container_registry.json` (now bundled in
  this package), `switches.json`, `profiles.json`, `integrations.json`, the POS
  state file and `dev_and_test/logs/` follow the identical formats as the former
  Rust client.
- **Same CLI contract**: every flag and exit code matches the Rust binary
  (`--self-check` etc.), so launcher shims and scripts keep working.
- **Same safety rules**: no Docker SDK, root refused, loopback-only ports,
  Dev/Test-only profiles.
- **Module mapping**: `src/paths.rs` → `core/paths.py`, `src/registry.rs` →
  `core/registry.py`, … `src/app*.rs` → `app.py` + `app_*` mixins, `src/ui/*.rs` →
  `ui/*.py`.
- **Known differences**: widget toolkit (CustomTkinter instead of egui — fonts and
  spacing are approximations of the Rev. 87 UI scale), log textbox renders the
  newest 1500 lines, resizable panels limited to the drawer grip.
- **Rust client removed**: the old Rust package (~2.5 GB incl. `target/`) was
  deleted from the repo; the registry now lives in this package and the launcher
  shim `dev_and_test/tools_dev/cinehaus_control_gui.py` forwards here.

## 8. Quality gates

```bash
cd dev_and_test/cinema_containercontrol_py
python3 -m py_compile main.py app*.py core/*.py ui/*.py tests/*.py
python3 -m unittest discover -s tests -p 'test_*.py' -v
python3 main.py --list-profiles
wc -l main.py app*.py core/*.py ui/*.py     # every file < 350 lines
```
