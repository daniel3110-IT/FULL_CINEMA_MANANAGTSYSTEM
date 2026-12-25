# 06 · Rust ContainerControl GUI — Architecture, UI Scale & Cleanup

Status: **implemented** (Rev. 87) · Path:
`dev_and_test/cinema_containercontrol/` · Crate `cinema-containercontrol`
(eframe/egui 0.31 + tokio)

## Kept workflow surface (unchanged)

- Profiles: Local Dev / context / SSH / TCP+TLS (`profiles.rs`); presets
  Full · Core Only · Custom (`state_model.rs`).
- Bulk actions: Start Stack, Stop All, Restart Selected, Refresh
  (`ui/topbar.rs` → `app_actions.rs` → `stack_ops.rs` → `actions.rs`).
- Tree: 3 main groups + subgroups, Expand All / Collapse All, group Start/Stop,
  per-row Start / Stop / Rst / Logs, endpoint button, hover tooltip with
  image/ports/volumes/deps/CPU/RAM.
- Tools & Simulators menu: Scenarios, Seeds, Quick Launch, Connection Tests,
  IAM Sync, POS Simulation, LDAP-SSO-Bridge.
- Bottom drawer: Logs (multi-source, tail, search, level, Copy/Save/Clear/
  Stream) and Shell tab (pty `docker exec -it`, local only).

## Rev. 87 changes

### UI scale / ergonomics (`src/theme.rs::apply_ui_scale`)

| Item | Before | After |
|---|---|---|
| Body font | default (14 px) | 16.5 px |
| Button font | default | 16.0 px |
| Monospace (logs/shell) | default | 15.5 px |
| Small | default | 13.5 px |
| Heading | default | 24.0 px |
| Button padding | default | 12 × 6 px |
| Interact size (min button) | default | 40 × 30 px |
| Item spacing | default | 8 × 6 px |
| Scroll bar width | default | 12 px |
| State dot | 10 px / r 4.0 | 14 px / r 5.5 |
| Log/shell row height | 15.0 | 19.5 |
| Row inner margins | 8×4 | 10×6 (group header 10×7) |
| Top bar title | 17 px | 21 px |
| Default window | 1360×900 | 1480×960 (min 1180×760) |
| Env switcher width | 190 | 220 |
| Drawer default height | 280 | 320 |

HiDPI stays native: egui applies the OS `pixels_per_point` scale on top of the
style — 100 % / 125 % / 150 % displays stay crisp.

### Registry cleanup (`container_registry.json`, rev 87)

Removed 4 legacy entries (63 → 59 services): `web` (CINEHAUS Web monolith),
`quick-web`, `quick-db`, `quick-pma` (quick-dev stack). Consequence:
- no duplicate :8081 bindings in the tree,
- "Core Containers" group starts only `dev` + `apps` stacks (no quick-dev
  interpolation error),
- `compose_sync.rs`: quickdev bundle removed, `IGNORED_SERVICES = ["web"]`
  keeps `--sync-registry --write` from re-adopting the monolith,
- `poller.rs`: `RETIRED_CONTAINERS` (`cinehaus-web`, `cinehaus-quick-web`,
  `cinehaus-quick-db`, `cinehaus-quick-pma`) are skipped before classification
  — stale containers of an old checkout never appear under "Unassigned / New",
- `registry.rs`: `PROJECT_LABELS` reduced to `cinehaus-dev` + `cinehaus-apps`
  (quick-dev project is no longer discovered),
- `transport.rs`: every compose call passes `--env-file <abs path>` before the
  `-f` flags (`compose_env_file_for(stack)`); `actions.rs`, `stack_ops.rs`,
  `logs.rs` and `compose_sync.rs` all use it, and `restart_effective` now
  includes the `apps` stack.

### Default picks

`app.rs` default `pick` / `shell_pick` changed from `web` to `public-web`
(the removed `web` id would have broken Logs/Shell on a fresh config).

### Python GUI removal

- `legacy_python/`: the whole Python/CustomTkinter archive (incl.
  `cinema_containercontrol_gui.py`) was **deleted** in Rev. 87 — the Rust
  binary is the only implementation.
- `dev_and_test/tools_dev/cinehaus_control_gui.py`: launcher shim now points
  to `target/release/cinema-containercontrol` (builds via `cargo build --release`
  when the binary is missing).

## Module layout (every file < 350 lines)

`main.rs` · `paths.rs` · `theme.rs` · `registry.rs` · `state_model.rs` ·
`profiles.rs` · `transport.rs` · `poller.rs` · `actions.rs` · `stack_ops.rs` ·
`logs.rs` · `shell.rs` · `compose_sync.rs` · `tools.rs` · `scenarios.rs` ·
`mini_http.rs` · `selfcheck.rs` · `app.rs` · `app_actions.rs` · `app_logs.rs` ·
`app_tools.rs` · `ui/{mod,topbar,tree,tree_row,tree_rows,tree_tooltip,
terminal,terminal_shell,dialogs,dialogs_*,dialogs_windows}.rs`

## Acceptance

```bash
cd dev_and_test/cinema_containercontrol
cargo check && cargo clippy && cargo test
cargo build --release                 # → target/release/cinema-containercontrol
cargo run --release -- --self-check           # 59 services reported
cargo run --release -- --sync-registry       # dev/apps stacks clean; no quickdev
```
