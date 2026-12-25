# Cinema ContainerControl (Rev. 86 — native Rust desktop GUI)

Standalone Dev/Test container administration tool for the CINEHAUS stacks.
**Rev. 86 replaced the Python/CustomTkinter implementation (Rev. 85; Python
archive deleted in Rev. 87) with a native Rust desktop GUI** (eframe/egui + tokio): instant
startup, GPU-accelerated 60+ FPS rendering, minimal RAM, non-blocking docker
operations.

**Dev/Test only** — production stays AI-free and simulator-free (AGENTS.md §2e).

## 1. What it does

- **3 main container groups with collapsible subgroups**
  1. *Core Containers* — Web & App · API & Gateway · Databases · Identity & SSO · Caching & Bus
  2. *Management Containers* — Files & Collaboration (Nextcloud) · Admin UIs · Mail & Groupware · ERP & Invoicing
  3. *Simulation & Test Containers* — POS & Payment · Hardware & Hall · Gate & Access · Chaos & Resilience ·
     Foyer & Accessibility · Data & Finance · Mail Mocks (host)
  - plus a dynamic **Unassigned / New** bucket for containers that are not yet in the registry
- **Every row** shows a short purpose description, live state, endpoint and per-container
  Start / Stop / Restart / Logs actions; hover for a rich tooltip (image, ports, volumes,
  dependencies, health, CPU/RAM, profile, stack).
- **Group level**: Start/Stop switches, live running counters (`3/5 running`), Expand All /
  Collapse All; both group and subgroup headers collapse independently.
- **Multi-environment**: Local Dev, Docker context, remote VM via SSH exec, remote VM via
  TCP+TLS — switch profiles in the top bar, edit/test them in the Settings dialog.
- **Tools menu** (top bar): Scenarios (15 chaos triggers + reset), Seeds (`seed_massive.php`),
  Quick Launch (UIs + simulator `/state` links), Connection Tests, IAM Sync,
  POS Simulation (Bar / Karte), LDAP-SSO-Bridge (flag toggle + verification).
- **Collapsible bottom drawer**: multi-container Logs (tail 100/200/500/All, live search,
  level filter, Copy, Save, Clear, Stream) and an interactive **Shell** tab
  (`docker exec -it <container> bash|sh`, local profile only).
- **Resizable panels**: top bar, container tree and drawer are resizable; the drawer
  collapses via `Hide` and returns via the same tab bar.

## 2. Requirements & build

| Requirement | Check |
|---|---|
| Rust toolchain 1.80+ | `rustc --version` (install: `curl https://sh.rustup.rs -sSf | sh`) |
| Docker Engine + Compose plugin | `docker version` · `docker compose version --short` |
| User in the `docker` group | `sudo usermod -aG docker $USER` (then log out/in) |
| Linux dev workstation (X11/Wayland) | the GUI needs a display session |

```bash
# build + run the native GUI (as your own user — never with sudo)
cd dev_and_test/cinema_containercontrol
cargo run --release

# release binary
cargo build --release          # → target/release/cinema-containercontrol

# headless diagnostics (no display needed)
cargo run --release -- --self-check

# quality gates
cargo check && cargo clippy && cargo test
```

Legacy Python GUI: **removed in Rev. 87** (performance bottlenecks) — the
`legacy_python/` archive was deleted; the Rust binary is the only implementation.
`dev_and_test/tools_dev/cinehaus_control_gui.py` remains the launcher shim
(auto-builds the Rust binary when missing).

## 3. CLI reference

| Flag | Meaning |
|---|---|
| `--self-check` | environment, paths, registry, docker/compose versions, POS state round-trip |
| `--set-pos-bar ok\|reject` | POS simulation (cash) → canonical state file |
| `--set-pos-karte ok\|reject\|timeout` | POS simulation (card) → canonical state file |
| `--sync-registry` | registry ↔ compose drift audit (dry run) |
| `--sync-registry --write` | append missing compose services to `container_registry.json` |
| `--list-profiles` | show configured connection profiles (`*` = active) |
| `--allow-root` | debug only — the GUI normally refuses to start as root |

## 4. Architecture (every file < 350 lines)

| Module (`src/`) | Responsibility |
|---|---|
| `main.rs` | thin entry: CLI dispatch (`selfcheck::run_cli`), root guard, GUI launch |
| `paths.rs` | **all** path resolution + env overrides (`CINEHAUS_COMPOSE_DIR`, `CINEHAUS_CC_CONFIG_DIR`, `CINEHAUS_CC_REGISTRY`) |
| `theme.rs` | Boutique-Cinema palette, state colours (same hex values as legacy `theme.py`) |
| `registry.rs` + `container_registry.json` | registry v2 (59 services after the Rev. 87 cleanup), groups/subgroups, discovery matching |
| `state_model.rs` | switches, presets, dependency graph, integration flags (preserves `sso`) |
| `profiles.rs` | connection profiles (CRUD, atomic JSON, 0600, no passwords) |
| `transport.rs` | tokio subprocess transports: Local / Docker context / SSH exec / TCP+TLS |
| `poller.rs` | single-flight `docker ps -a` snapshot builder (states/health/endpoints/images/unassigned) |
| `actions.rs` | compose start/stop/restart primitives — the ONLY module issuing compose mutations |
| `stack_ops.rs` | `start_stack`, `stop_all`, service/group actions, `restart_effective` |
| `logs.rs` | bounded log pipeline, log command builder, search/level filter |
| `shell.rs` | interactive shell via pty (libc `openpty`, local profile only) |
| `compose_sync.rs` | drift audit + `--sync-registry` adoption, group-guess heuristics |
| `tools.rs` | POS simulation, SSO bridge, connection tests, IAM sync, seed argv builder |
| `scenarios.rs` | 15 chaos triggers + quick-launch targets + URL opener |
| `mini_http.rs` | tiny loopback HTTP client (probes + JSON event POSTs) |
| `selfcheck.rs` | headless diagnostics + CLI flag handlers |
| `app.rs` | `CinemaApp` state, event loop (100 ms tick), eframe::App impl, poller spawn |
| `app_actions.rs` / `app_logs.rs` / `app_tools.rs` | action methods: docker mutations, log streaming, shell, tools |
| `ui/*.rs` | egui panels: top bar, tree (+rows/tooltip), terminal drawer, dialogs/windows |

## 5. Async engine (non-blocking UI)

- **Thread rule** (desktop blueprint): workers never touch egui. Every result crosses one
  `std::sync::mpsc` event channel drained by the 100 ms update tick; tokio tasks call
  `ctx.request_repaint()` after sending.
- **StatusPoller**: one tokio loop — one `docker ps -a --format '{{json .}}'` per cycle
  covers all 63 targets; the snapshot is diff-friendly (states / health / endpoints /
  images / unassigned). Interval 3 s, backs off to 10 s while errors persist;
  `Refresh` forces an immediate poll via a `tokio::sync::Notify`.
- **Action queue**: UI busy flag serializes compose mutations (one action at a time);
  bulk/group actions run as a single compose call with explicit service lists and
  registry-derived `--profile` flags.
- **Log streaming**: tokio `docker compose logs -f svc1 svc2 …` (host mocks via
  `docker logs -f`), bounded pipeline (drop-oldest 6000), 250 lines per UI tick,
  5000-line history cap; aborting the stream task kills the children (`kill_on_drop`).
- **StatsSampler**: `docker stats --no-stream` only on demand (tooltip hover, cached 10 s)
  — no permanent sampler task.
- **Virtualised log/shell view**: `egui::ScrollArea::show_rows` renders only visible rows.

## 6. Connection profiles & remote VMs

Profiles live in `~/.config/cinema-containercontrol/profiles.json` (override:
`CINEHAUS_CC_CONFIG_DIR`), atomic writes, `0600` on POSIX. Only key **paths** are stored —
never key material or passwords. Manage them via **Settings → Connection Profiles**
(list, New, Delete, Save profile, Test connection).

| Kind | Transport | Example fields |
|---|---|---|
| `local` | docker CLI on this host (default profile) | — |
| `context` | `docker --context <name> …` | `docker_context: dev-vm` |
| `ssh` | `ssh -o BatchMode=yes -o ConnectTimeout=8 [-p port] [-i key] user@host -- <cmd>` with remote `cd <compose_dir> && …` | `host: 192.0.2.10 · ssh_user: dev · ssh_key: ~/.ssh/id_ed25519 · compose_dir: /srv/cinehaus/dev_and_test/docker_containers` |
| `tcp_tls` | env `DOCKER_HOST=tcp://host:2376`, `DOCKER_TLS_VERIFY=1` | `host: 192.0.2.10 · port: 2376` |

Notes:
- SSH uses key-based auth only (`BatchMode=yes` — no password prompts) and
  `StrictHostKeyChecking=accept-new` (dev convenience; pin the host key for stricter setups).
- `env_overrides` (`KEY=VALUE` per line) apply to **local** subprocesses only.
- **POS Simulation** and **LDAP-SSO-Bridge** edit files in this repository
  (`simulations/pos_terminal_state.json`, `docker_containers/integrations.json`, `docker_containers/.env`) —
  they configure the local checkout and are therefore local-only tools.
- **Shell tab** attaches via the local docker CLI only (`docker exec -it`, Linux/macOS pty).
- Dev/Test VMs only — never point a profile at a production host (AGENTS.md §2e).

## 7. Container registry guide (`container_registry.json`, v2)

Single source of truth for grouping, descriptions and dependencies (unchanged from
Rev. 85 — shared by the Rust GUI, the archived Python package and `--sync-registry`).

```json
{"id": "public-web", "label": "Public Web (apps split)",
 "description": "Customer website + customer login (split stack :8081)",
 "group": "core", "subgroup": "web_app", "stack": "apps",
 "project": "cinehaus-apps", "compose_file": "docker-compose.apps.yml",
 "container_name": "cinehaus-public-web", "profile": null, "tier": "tool",
 "default_on": false, "ram_mb": 512, "depends_on": ["db"],
 "endpoint": "localhost:8081"}
```

- `group` ∈ `core | management | simulation | unassigned`; `subgroup` must match an id in
  the `groups` array of the same file.
- `stack` ∈ `dev | sim | host-sim | apps` — controls which compose files/commands
  an action uses (`dev`+`sim` share the `cinehaus-dev` compose bundle).
- Rev. 87: the legacy entries `web` (CINEHAUS Web monolith), `quick-web`, `quick-db`
  and `quick-pma` (quick-dev stack) were removed — the split apps containers own
  :8081/:8098/:8099/:8100 exclusively. `compose_sync` ignores the compose-only `web`
  service (`IGNORED_SERVICES`) so `--sync-registry --write` never re-adopts it.
- `compose_service` defaults to the id (set it only when the compose service name differs).
- `extra_containers` lists additional container names for one logical entry.

**New container workflow (auto-discovery):**
1. Add the service to any compose file and start it (manually or via the GUI).
2. Any container of project `cinehaus-dev` / `cinehaus-apps` / `cinehaus-quickdev` (or name
   prefix `cinehaus-` / `sim-`) that matches no registry entry appears immediately under
   **Unassigned / New** — it is never silently hidden.
3. Run `--sync-registry` (dry run) to see the drift, then `--sync-registry --write` to append
   the missing services (with a heuristic group guess); refine `label`/`description` and
   commit the registry file.
4. Optional: containers started with the labels overlays
   (`docker-compose.labels.yml`, `docker-compose.sim.labels.yml`) carry
   `cinehaus.group` / `cinehaus.subgroup` labels, which the adoption heuristic honours.

## 8. Compose files & projects

| File (under `dev_and_test/docker_containers/` unless noted) | Project | Services |
|---|---|---|
| `docker-compose.yml` | `cinehaus-dev` | 24 services — default (no profile): db, ldap + the 5 apps split (core-api, public-web, admin-suite, pos-kiosk, cinema-control); profiled: erp-db, phpmyadmin, lam, nextcloud-db, nextcloud, collabora, redis, stalwart-mail, pos-simulator, authentik ×4, mqtt, dolibarr, invoice-ninja; legacy monolith `web` behind profile `legacy-web` (Rev. 87 — off by default, :8081 belongs to public-web) · Dozzle removed (Rev. 88) |
| `docker-compose.sim.yml` | `cinehaus-dev` | 33 simulator fleet (profile `sim`) |
| `docker-compose.labels.yml` / `docker-compose.sim.labels.yml` | — | Rev. 85 metadata overlays (labels only, merged by the engine) |
| ~~`docker-compose.apps.yml`~~ | ~~`cinehaus-apps`~~ | **deleted in Rev. 87** — the 5 apps services were merged into `docker-compose.yml` (project `cinehaus-dev`) |
| repo-root `docker-compose.dev.yml` | `cinehaus-quickdev` | 3 (web, db, phpmyadmin) — legacy quick-dev; not registered in ContainerControl since Rev. 87 |
| `simulations/simctl.sh` | — | host mocks `sim-payment` (3) + `sim-mail` |

`docker compose config` merge order for the dev bundle:
`docker-compose.yml` → `docker-compose.labels.yml` → `docker-compose.sim.yml` → `docker-compose.sim.labels.yml`.

## 9. State & config files (per user — never in the repo)

| Path | Content |
|---|---|
| `~/.config/cinema-containercontrol/switches.json` | per-service ON/OFF switches (the legacy `~/.config/cinehaus/control_center.json` is untouched) |
| `~/.config/cinema-containercontrol/profiles.json` | connection profiles + active profile (`0600`) |
| `dev_and_test/logs/` | saved log exports (`<sources>_<timestamp>.log`, gitignored) |
| `dev_and_test/simulations/pos_terminal_state.json` | POS simulation state — **canonical path** |
| `dev_and_test/docker_containers/integrations.json` | integration flags written before `compose up` — the `sso` flag is preserved |

Environment overrides: `CINEHAUS_COMPOSE_DIR` (compose dir), `CINEHAUS_CC_CONFIG_DIR`
(config dir), `CINEHAUS_CC_REGISTRY` (registry file for tests).

## 10. Security notes

- **No Docker SDK, no docker-socket path, no privileges** — every docker call goes through
  the CLI as a subprocess (a tokio `Command`).
- **Never run as root**: started with `sudo` the binary refuses to start (`--allow-root` is
  debug-only).
- **No secrets in profiles or the repo**: SSH keys are referenced by path; UI env overrides
  live in the per-user profiles file (0600) and apply locally only.
- **Dev/Test only**: the tool targets dev/staging stacks (AGENTS.md §2e — production stays
  AI-free; never create a profile pointing at a production host).
- All published dev ports stay loopback-only (`127.0.0.1`) per the compose hardening.

## 11. Troubleshooting

| Symptom | Fix |
|---|---|
| badge red: *permission denied* | `sudo usermod -aG docker $USER`, then log out and in |
| badge red: *docker CLI not found* | install Docker Engine (`docker version`) |
| `docker compose plugin unavailable` | install the compose plugin (`docker compose version --short`) |
| `cargo: command not found` | install Rust via rustup (`curl https://sh.rustup.rs -sSf | sh`) |
| GUI does not start (no display) | use a desktop session; `--self-check` works headless |
| LDAP stays `unhealthy` | `bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes` (stale bootstrap volume) |
| new container not in the tree | it appears under **Unassigned / New**; run `--sync-registry --write` |
| POS toggle has no effect | check `--self-check` → `pos-simulation` path must be `dev_and_test/simulations/pos_terminal_state.json` |
| SSH profile fails | `ssh -o BatchMode=yes user@host true` must work non-interactively (agent or `-i` key) |
| shell tab refuses | shell needs the local profile (remote containers are not attached via SSH) |

Quality gates for changes to this package:

```bash
cd dev_and_test/cinema_containercontrol
cargo check && cargo clippy && cargo test
python3 -m unittest discover -s dev_and_test/tests -p 'test_cc_*.py' -v   # legacy archive guards
python3 dev_and_test/tools_dev/code_audit.py
wc -l dev_and_test/cinema_containercontrol/src/*.rs dev_and_test/cinema_containercontrol/src/ui/*.rs
```

## 12. Revision history

- **Rev. 87** — remediation: registry cleanup (removed `web`, `quick-web`, `quick-db`,
  `quick-pma` → 59 services), UI ergonomics/scale overhaul (larger base fonts, hit
  targets, row heights, 14 px state dots, roomier window, HiDPI-native), default
  logs/shell pick `public-web`, `compose_sync` ignores the legacy monolith `web`
  service and the obsolete quick-dev stack, Python GUI entry replaced by a
  Rust-binary deprecation forwarder.
- **Rev. 86** — native Rust rewrite: Python/CustomTkinter package (Rev. 85) archived to
  `legacy_python/` (deleted in Rev. 87); new eframe/egui desktop GUI + tokio async engine (`src/`, ~25 modules,
  every file < 350 lines); full feature parity (3-group collapsible tree, tooltips,
  multi-env profiles, logs drawer with streaming/filter/copy/save, pty shell, scenarios,
  seeds, quick launch, POS/SSO dialogs, CLI flags); `container_registry.json` unchanged.
  Performance: instant startup, GPU-rendered 60+ FPS, non-blocking docker operations.
- **Rev. 85** — standalone refactor: modular package (all files < 350 lines), top bar,
  3-group + subgroup collapsible tree, logs/shell drawer, multi-environment profiles,
  registry v2 with auto-discovery + `--sync-registry`, compose labels overlays, POS/SSO
  double-prefix + `sso`-flag bug fixes.
- Legacy `dev_and_test/tools_dev/cinehaus_control_gui.py` (Rev. 43–84) stays as a
  forwarding shim; `stack_model.py`, `stack_executor.py`, `stack_registry.json`,
  `docker_proxy.py` and `gui_tabs/` are untouched for the admin page + old tests.
