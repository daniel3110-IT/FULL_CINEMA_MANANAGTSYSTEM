# Cinema ContainerControl — Python/CustomTkinter edition (Rev. 86-py)

Standalone Dev/Test container administration GUI for the CINEHAUS stacks.
**1:1 functional replica of the former Rust eframe/egui client** (Rev. 86,
removed from the repo) rebuilt on Python + CustomTkinter: same layout, same
palette, same capabilities — at a fraction of the footprint (the Rust checkout
grew to ~2.4 GB from Cargo build artifacts; this package is plain Python
sources plus one pip dependency).

**Dev/Test only** — production stays AI-free and simulator-free (AGENTS.md §2e).

## Quick start (copy-paste — each block starts with the navigation line)

> **Step 0 is the navigation line:** it puts you in the repository root
> `FULL_CINEMA_MANANAGTSYSTEM/` (the parent of `dev_and_test/`) no matter where
> you start — repo root, any sub-folder, or the sibling template library
> `00_AI_PROJECT_TEMPLATES`. Every block below begins with it, so a block only
> fails if you paste it without that first line.

```bash
# 0) repository root — works from the repo root, any sub-folder and 00_AI_PROJECT_TEMPLATES
cd ../FULL_CINEMA_MANANAGTSYSTEM 2>/dev/null || cd "$(git rev-parse --show-toplevel 2>/dev/null || echo .)"

# 1) one-time: Tk bindings for the GUI toolkit
sudo apt install python3-tk

# 2) start — no venv: uses the system Python when it has customtkinter,
#    otherwise installs user-site into ~/.local (PEP 668 override included);
#    .venv only as last resort; as your own user — never sudo
bash dev_and_test/cinema_containercontrol_py/run.sh

# headless diagnostics (no display, no customtkinter needed)
python3 dev_and_test/cinema_containercontrol_py/main.py --self-check
```

Fully manual — also **no venv** (installs into `~/.local` only):

```bash
# 0) repository root (same navigation line as above)
cd ../FULL_CINEMA_MANANAGTSYSTEM 2>/dev/null || cd "$(git rev-parse --show-toplevel 2>/dev/null || echo .)"
cd dev_and_test/cinema_containercontrol_py

# 1) one-time: Debian/Ubuntu's PEP 668 Python refuses a plain --user install;
#    --break-system-packages together with --user only lifts that marker and
#    writes to ~/.local (never /usr, no sudo). Without the marker, drop the flag.
python3 -m pip install --user --break-system-packages -r requirements.txt

# 2) start
python3 main.py
```

> `error: externally-managed-environment` from `pip install --user` is the
> PEP 668 marker — add `--break-system-packages` (only ever together with
> `--user`, never with `sudo`), or just use `run.sh`, which does that
> automatically. A `.venv` still works if you ever want full isolation
> (`python3 -m venv .venv` — gitignored).

## 1. What it does

- **3 main container groups with collapsible subgroups**
  1. *Core Containers* — Web & App · API & Gateway · Databases (7 services, all profile-free:
     a Core start never pulls in LDAP / Authentik SSO / Nextcloud / Mail profiles)
  2. *Management Containers* — Files & Collaboration (Nextcloud) · Admin UIs · Mail & Groupware ·
     ERP & Invoicing · Identity & SSO (LDAP, Authentik) · Caching & Bus (Redis, MQTT)
  3. *Simulation & Test Containers* — Simulation Bundles (`sim-bundle-*`, 10 bundles)
  - plus a dynamic **Unassigned / New** bucket for containers that are not yet in the registry
- **Every row** shows a short purpose description, live state, endpoint and per-container
  Start / Stop / Rst / Logs actions; hover for a rich tooltip (image, ports, volumes,
  dependencies, health, CPU/RAM, profile, stack).
- **Group level**: Start/Stop switches, live running counters (`3/5 running`), Expand All /
  Collapse All; group and subgroup headers collapse independently.
- **Multi-environment**: Local Dev, Docker context, remote VM via SSH exec, remote VM via
  TCP+TLS — switch profiles in the top bar, edit/test them in the Settings dialog.
- **Tools menu** (top bar): Scenarios (15 chaos triggers + reset), Seeds (`seed_massive.php`),
  Quick Launch (UIs + simulator `/state` links), Connection Tests, IAM Sync,
  POS Simulation (Bar / Karte), LDAP-SSO-Bridge (flag toggle + verification).
- **Collapsible bottom drawer**: multi-container Logs (tail 100/200/500/All, live search,
  level filter, Copy, Save, Clear, Stream) and an interactive **Shell** tab
  (`docker exec -it <container> bash|sh`, local profile only).
- **Resizable drawer**: drag the top grip; collapse via `Hide` and reopen via `Show`.

## 2. Prerequisites

| Requirement | Check | Install hint (Debian/Ubuntu) |
|---|---|---|
| Python 3.10+ | `python3 --version` | `sudo apt install python3` |
| Tk bindings (`python3-tk`) | `python3 -c 'import tkinter'` | `sudo apt install python3-tk` |
| Docker Engine + Compose plugin | `docker version` · `docker compose version --short` | official Docker Engine packages |
| User in the `docker` group | `groups \| grep docker` | `sudo usermod -aG docker $USER` (then log out/in) |
| Linux dev workstation (X11/Wayland) | — | the GUI needs a display session |

`python3-venv` is required for the virtual environment (`sudo apt install python3-venv`).

## 3. Installation (no venv)

`./run.sh` starts **without a virtual environment**: it uses the system Python
when it can already import `customtkinter`, otherwise it installs user-site into
`~/.local` — on externally-managed Pythons (PEP 668, Debian/Ubuntu) by adding
`--break-system-packages` to the `--user` call, which only lifts the marker and
writes nothing outside your home directory. A project `.venv` is created only
when the user-site install fails (no network, or pip too old for the flag).

```bash
# repository root (works from the repo root, sub-folders and 00_AI_PROJECT_TEMPLATES)
cd ../FULL_CINEMA_MANANAGTSYSTEM 2>/dev/null || cd "$(git rev-parse --show-toplevel 2>/dev/null || echo .)"
cd dev_and_test/cinema_containercontrol_py

# recommended: launcher decides (system Python → user-site ~/.local → .venv)
./run.sh

# manual, no venv (one-time) — Debian/Ubuntu needs the PEP 668 override:
python3 -m pip install --user --break-system-packages -r requirements.txt
python3 main.py
```

> `error: externally-managed-environment` from a plain `pip install --user` is
> the PEP 668 marker. Together with `--user` the `--break-system-packages`
> override is safe (writes only to `~/.local/lib/python3.x/site-packages`) —
> never run it with `sudo` or without `--user`.

`requirements.txt` contains only `customtkinter` — everything else (docker CLI
transports, HTTP probes, PTY shell, registry/state handling) uses the Python
standard library.

## 4. Startup commands

```bash
# repository root, then the package directory (works from anywhere in the tree
# and from 00_AI_PROJECT_TEMPLATES)
cd ../FULL_CINEMA_MANANAGTSYSTEM 2>/dev/null || cd "$(git rev-parse --show-toplevel 2>/dev/null || echo .)"
cd dev_and_test/cinema_containercontrol_py

# easiest start — no venv needed when the system Python has customtkinter;
# otherwise auto-installs user-site into ~/.local (PEP 668 override included),
# .venv only as last resort; as your own user — never sudo
./run.sh

# manual start (no venv — customtkinter installed user-site, see §3)
python3 main.py

# optional isolated interpreter, if a .venv exists
.venv/bin/python main.py

# headless diagnostics (no display, no customtkinter needed)
python3 main.py --self-check
```

### CLI flags

| Flag | Meaning |
|---|---|
| `--self-check` | environment, paths, registry, docker/compose versions, POS state round-trip |
| `--set-pos-bar ok\|reject` | POS simulation (cash) → canonical state file |
| `--set-pos-karte ok\|reject\|timeout` | POS simulation (card) → canonical state file |
| `--sync-registry` | registry ↔ compose drift audit (dry run) |
| `--sync-registry --write` | append missing compose services to `container_registry.json` |
| `--list-profiles` | show configured connection profiles (`*` = active) |
| `--allow-root` | debug only — the GUI normally refuses to start as root |

## 5. Project structure

```
cinema_containercontrol_py/
├── main.py                 thin entry: CLI dispatch, root guard, GUI launch
├── app.py                  CinemaApp state, 100 ms event-loop tick, window layout
├── app_actions.py          mixin: switches, presets, profiles, endpoint, tooltip, stats
├── app_logs.py             mixin: log sources, streaming, filter/copy/save, shell
├── app_tools.py            mixin: connection tests, IAM, seeds, scenarios, dialogs
├── core/                   UI-independent logic (importable without tkinter)
│   ├── paths.py            every path + env override (CINEHAUS_COMPOSE_DIR, …)
│   ├── theme.py            Boutique-Cinema palette (same hex values as theme.rs)
│   ├── registry.py         registry v2 loader, groups/subgroups, discovery match
│   ├── state_model.py      switches.json, presets, dependency graph, integration flags
│   ├── profiles.py         connection profiles (atomic JSON, 0600)
│   ├── transport.py        subprocess transports: local / context / ssh / tcp_tls
│   ├── poller.py           StatusPoller thread — one `docker ps -a` per cycle
│   ├── actions.py          compose start/stop/restart primitives (only mutators)
│   ├── stack_ops.py        start_stack, stop_all, service/group actions
│   ├── log_pipeline.py     bounded log pipeline, log command builder, filters
│   ├── shell.py            interactive pty shell (local only)
│   ├── compose_sync.py     drift audit + `--sync-registry` adoption
│   ├── tools.py            POS simulation, SSO bridge, connection tests, IAM, seeds
│   ├── scenarios.py        15 chaos triggers + quick-launch targets
│   ├── http_client.py      loopback HTTP probe + JSON POST (urllib)
│   └── selfcheck.py        headless diagnostics + CLI handlers
├── ui/
│   ├── top_bar.py          environment switcher, presets, bulk actions, tools menu
│   ├── container_tree.py   collapsible group/subgroup tree, rows, tooltip
│   ├── drawer.py           resizable Logs + Shell bottom drawer
│   ├── dialogs.py          profile editor, Info, Help
│   └── dialogs_tools.py    scenarios, seeds, quick launch, POS, SSO dialogs
├── tests/test_core.py      stdlib unittest suite for the core package
├── requirements.txt        customtkinter only
├── run.sh                  fail-fast launcher (venv + tkinter check)
└── .gitignore              excludes .venv/ and caches
```

Every module stays well under the 350-line cap (AGENTS.md §2d).

## 6. Architecture & non-blocking UI model

```
[Main thread — CustomTkinter mainloop]
    │  after(100 ms) tick:
    │    poll events queue → drain log pipeline → refresh drawer → maybe sample stats
    ▼
[Background daemon threads]
    ├─ StatusPoller      every 3 s (10 s back-off on error) `docker ps -a --format '{{json .}}'`
    ├─ action runners     compose up/stop/restart (busy flag serializes mutations)
    ├─ post-start bootstrap  Authentik blueprints re-applied + LDAP-login script (Rev. 101)
    ├─ log load/stream    `docker compose logs` readers → bounded LogPipeline
    ├─ stats sampler      on-demand `docker stats --no-stream`, cached 10 s
    └─ tool workers       connection tests, IAM sync, seeds, scenario POSTs
```

- **Thread rule** (same as the Rust app): workers never touch UI objects. Every
  result crosses one `queue.Queue` event channel drained by the 100 ms tick.
- **Action queue**: the `busy` flag serializes compose mutations (one at a time);
  bulk/group actions run as a single compose call with explicit service lists and
  registry-derived `--profile` flags; a failed combined start retries per service
  in isolation so one bad service never blocks the rest.
- **Post-start bootstrap (Rev. 101)**: after a start that includes Authentik the
  blueprints are re-applied (`core/authentik_bootstrap.py`); after a start that
  includes nextcloud / dolibarr / invoice-ninja / ldap the idempotent
  `bin/ldap-login-provision.sh` runs (`core/ldap_login_bootstrap.py`) — Nextcloud
  `user_ldap`, Dolibarr LDAP login + user import, Invoice Ninja OIDC pointer and
  the `127.0.0.1 authentik-server` hosts entry. No manual follow-up needed.
- **Log streaming**: `docker compose logs -f …` (host mocks via `docker logs -f`),
  bounded pipeline (drop-oldest 6000 lines), 250 lines drained per tick, 5000-line
  history cap; stopping the stream terminates the child processes.
- **Stats**: `docker stats --no-stream` only on demand (tooltip hover, cached 10 s)
  — no permanent sampler thread.
- **Graceful shutdown**: window close stops the poller, terminates stream children
  and closes the shell session before destroying the window.

## 7. Connection profiles & remote VMs

Profiles live in `~/.config/cinema-containercontrol/profiles.json` (override:
`CINEHAUS_CC_CONFIG_DIR`), atomic writes, `0600` on POSIX. Only key **paths** are
stored — never key material or passwords. Manage them via **Settings → Connection
Profiles** (list, New, Delete, Save profile, Test connection).

| Kind | Transport | Example fields |
|---|---|---|
| `local` | docker CLI on this host (default profile) | — |
| `context` | `docker --context <name> …` | `docker_context: dev-vm` |
| `ssh` | `ssh -o BatchMode=yes -o ConnectTimeout=8 [-p port] [-i key] user@host -- <cmd>` with remote `cd <compose_dir> && …` | `host: 192.0.2.10 · ssh_user: dev · ssh_key: ~/.ssh/id_ed25519 · compose_dir: /srv/cinehaus/dev_and_test/docker_containers` |
| `tcp_tls` | env `DOCKER_HOST=tcp://host:2376`, `DOCKER_TLS_VERIFY=1` | `host: 192.0.2.10 · port: 2376` |

Notes: SSH is key-based only (`BatchMode=yes`); `env_overrides` apply to local
subprocesses only; POS Simulation / LDAP-SSO-Bridge edit files in this repository
(local-only tools); the Shell tab attaches via the local docker CLI only.
Dev/Test VMs only — never point a profile at a production host (AGENTS.md §2e).

## 8. Container registry (`container_registry.json`)

Single source of truth for grouping, descriptions and dependencies — it ships
**inside this package** (`container_registry.json`; override path:
`CINEHAUS_CC_REGISTRY`). Schema (v2), discovery workflow and `--sync-registry`
are unchanged from the former Rust edition: new containers show up under
**Unassigned / New** until adopted.

## 9. State & config files (per user — never in the repo)

| Path | Content |
|---|---|
| `~/.config/cinema-containercontrol/switches.json` | per-service ON/OFF switches (shared with the Rust app) |
| `~/.config/cinema-containercontrol/profiles.json` | connection profiles + active profile (`0600`) |
| `dev_and_test/logs/` | saved log exports (`<sources>_<timestamp>.log`, gitignored) |
| `dev_and_test/simulations/pos_terminal_state.json` | POS simulation state — canonical path |
| `dev_and_test/docker_containers/integrations.json` | integration flags written before `compose up` (preserves `sso`) |

Environment overrides: `CINEHAUS_COMPOSE_DIR`, `CINEHAUS_CC_CONFIG_DIR`,
`CINEHAUS_CC_REGISTRY` — identical to the Rust app.

## 10. Performance tuning

- **Startup budget**: the window builds the tree once and updates only dynamic
  labels on each snapshot (no widget rebuilds); the first poll arrives on the
  background poller thread, so the window shows immediately.
- **Bounded everything**: log pipeline 6000 lines (drop-oldest), UI history 5000
  lines, log view renders the newest 1500 lines (Copy/Save use the full buffer),
  shell history 4000 lines. No unbounded deques anywhere.
- **Debounced polling**: 3 s cadence, back-off to 10 s while docker errors persist;
  `Refresh` forces an immediate poll. Stats sampling is on-demand only (10 s cache).
- **Tuning knobs** (constants at the top of their modules): `UI_TICK_MS` in
  `app.py`; `MAX_DISPLAY_LINES` in `ui/drawer.py`; `LOG_QUEUE_LIMIT` /
  `LOG_FLUSH_LINES` / `LOG_MAX_LINES` in `core/log_pipeline.py`; poller cadence in
  `core/poller.py`.
- **Footprint**: ~30 KB of source + `customtkinter` wheel; idle RAM stays well
  under typical browser-tab territory. The `.venv/` is gitignored.

## 11. Troubleshooting

| Symptom | Fix |
|---|---|
| `ModuleNotFoundError: No module named 'tkinter'` | install `python3-tk` (Debian/Ubuntu) or `python3-tkinter` (Fedora) |
| `ERROR: GUI dependencies missing` | `./run.sh` (auto-installs) or the `.venv` path in §3 |
| `error: externally-managed-environment` from `pip install --user` | Debian/Ubuntu PEP 668 — add `--break-system-packages` **together with `--user`** (§3) or just run `./run.sh` (does it automatically) |
| `cd: dev_and_test/cinema_containercontrol_py: No such file or directory` | commands are relative to the repository root `FULL_CINEMA_MANANAGTSYSTEM/` — `cd` there first (see Quick start) |
| badge red: *permission denied* | `sudo usermod -aG docker $USER`, then log out and in |
| badge red: *docker CLI not found* | install Docker Engine (`docker version`) |
| `docker compose plugin unavailable` | install the compose plugin (`docker compose version --short`) |
| GUI does not start (no display) | use a desktop session; `--self-check` works headless |
| new container not in the tree | it appears under **Unassigned / New**; run `--sync-registry --write` |
| POS toggle has no effect | check `--self-check` → `pos-simulation` path must be `dev_and_test/simulations/pos_terminal_state.json` |
| shell tab refuses | shell needs the local profile (remote containers are not attached via SSH) |

## 12. Quality gates

```bash
# repository root (works from the repo root, sub-folders and 00_AI_PROJECT_TEMPLATES)
cd ../FULL_CINEMA_MANANAGTSYSTEM 2>/dev/null || cd "$(git rev-parse --show-toplevel 2>/dev/null || echo .)"
cd dev_and_test/cinema_containercontrol_py
python3 -m py_compile main.py app*.py core/*.py ui/*.py tests/*.py
python3 -m unittest discover -s tests -p 'test_*.py' -v
wc -l main.py app*.py core/*.py ui/*.py     # everything under 350 lines
```

## 13. Migration notes (Rust Rev. 86 → Python edition)

- **Same contract, same files**: `container_registry.json`, `switches.json`,
  `profiles.json`, `integrations.json` and the POS state file are byte-compatible
  with the former Rust app.
- **Same security posture**: no Docker SDK, CLI subprocess only; refuses to run
  as root (except `--allow-root` debug); loopback-only published ports.
- **Module parity**: `core/*` mirrors `src/*.rs` one-to-one; `app.py` + the three
  `app_*.py` mixins mirror `app.rs` + `app_actions.rs` / `app_logs.rs` /
  `app_tools.rs`; `ui/*` mirrors `src/ui/*.rs`.
- **Deliberate difference**: tooltips and dialogs are CustomTkinter widgets
  instead of egui panels; the log view window is bounded to the newest 1500 lines
  for rendering (buffers and copy/save behaviour unchanged).
- **Footprint**: the Rust checkout stayed ~2.5 GB because of `target/`; this
  package carries no build artifacts. The old Rust client was **removed** from
  the repo — the registry now lives in this package, and the launcher shim
  `dev_and_test/tools_dev/cinehaus_control_gui.py` forwards to this app.
