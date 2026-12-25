# Rev. 86 — Analysis & Implementation Plan (Cinema ContainerControl → Rust)

> PLAN produced by `qwen/qwen3.6-plus`; executed by `deepseek/deepseek-v4.1-flash-1214`.
> Tier T3 · vertical slice per `workflows/05-vertical-slice-protocol.md`.

## 1. Deep-dive findings (verified)

| Fact | Evidence |
|---|---|
| Python package (Rev. 85): 23 modules + `container_registry.json` (63 services), all < 350 lines | file reads |
| Pain points (user report): slow startup (Python + Tk + customtkinter import) and UI lag | task brief |
| UI surfaces: top bar (env switcher, badge, presets, Start/Stop/Restart, Tools menu, Info/Help), collapsible 3-group tree + subgroups + Unassigned bucket, collapsible bottom drawer (Logs tab: sources/chips/tail/stream/search/level/Copy/Save/Clear; Shell tab: pty), dialogs (Profiles, POS, SSO, Info, Help, Scenarios, Seeds, Quick Launch) | `app.py`, `topbar.py`, `container_tree.py`, `terminal_panel.py`, `dialogs.py`, `tools_*.py` reads |
| State logic: switches (`switches.json`), presets Full/Core/Custom, dependency graph (`effective`), integration flags (`integrations.json`, `sso` preserved) | `state_model.py` read |
| Transports: local / docker context / ssh exec / tcp+tls (subprocess only, no docker SDK) | `remote_client.py` read |
| Async model: single-flight `docker ps -a` poller (3 s → 10 s back-off), serialized action queue, bounded log pipeline (drop-oldest, 250/tick, 5000 cap), token-guarded streams, on-demand stats, debounced filter | `docker_worker.py`, `log_streamer.py` reads |
| CLI flags: `--self-check`, `--set-pos-bar`, `--set-pos-karte`, `--sync-registry [--write]`, `--list-profiles`, `--allow-root` | `selfcheck.py` read |
| Tests pinned to the Python package: `test_cc_{paths,registry,state,config_remote}.py` (40 tests), `test_rev71_gui_static.py`, `test_rev83_static.py`; audit globs in `code_audit.py` + `quality_gate.sh` | greps |
| `PROJECT_PROFILE.yaml`: `desktop_client: [customtkinter]` (Rev. 85 ADR) | read |

## 2. Activated governance (TEMPLATE LIBRARY)

- Roles: `engineering/desktop-client-architect` (primary — desktop GUI architecture),
  `engineering/system-scripting-specialist` (transport/CLI bridge),
  `quality-docs/senior-documentation-specialist` (docs sync)
- Skills: `desktop-ipc-security`, `cross-platform-scripting`
- Blueprints: `desktop/standalone-app-architecture`, `universal/universal-tool-and-setup-adapter`
- Workflows: `05-vertical-slice-protocol`, `06-open-topics-tracker`
- Profile change: `PROJECT_PROFILE.yaml` `desktop_client: [customtkinter, rust-egui]` + ADR-Rev86-01

## 3. Toolkit selection — eframe/egui vs iced vs slint

| Criterion | eframe/egui | iced | slint |
|---|---|---|---|
| Performance | immediate-mode, GPU, 60+ FPS, instant startup | retained-mode, good | compiled DSL, fast |
| Custom widgets | buttons, scopes, scroll areas, combos, windows, tooltips, virtualised rows — all built-in | more ceremony for tree/tables | DSL learning curve |
| Async + tokio | `ctx.request_repaint()` from tasks + one mpsc channel — proven model | `Subscription`-based | external async bridge |
| Mapping from CustomTkinter | direct: frame→panel, label/button→label/button, scrollable frame→ScrollArea, tabview→tab bar, option menu→ComboBox, switch→Checkbox, paned→resizable panels | further from the panel layout | least direct |
| Ecosystem | very mature, active | mature | growing |
| **Verdict** | **selected** — fastest to parity, simplest tokio integration | viable | DSL overhead |

## 4. Target architecture (`src/`, every file < 350 lines)

`main` (CLI dispatch + root guard + GUI launch) · `paths` · `theme` · `registry` (+ shared
`container_registry.json`) · `state_model` · `profiles` · `transport` (tokio subprocess:
Local/Context/SSH/TCP+TLS) · `poller` (single-flight snapshot) · `actions` (compose
primitives — only mutating module) · `stack_ops` (start_stack/stop_all/group/service) ·
`logs` (bounded pipeline, commands, filters) · `shell` (pty via libc `openpty`) ·
`compose_sync` (drift audit + adopt) · `tools` (POS/SSO/connection tests/IAM/seeds) ·
`scenarios` (15 chaos triggers, quick-launch, URL opener) · `mini_http` (loopback HTTP
client for probes/event POSTs) · `selfcheck` · `app` (state + event loop + eframe::App) ·
`app_actions` / `app_logs` / `app_tools` (action methods) ·
`ui/*` (topbar, tree + row/rows/tooltip, terminal + shell tab, dialogs + windows + tools).

**Async design (parity with Rev. 85):** one `std::sync::mpsc` event channel
(`Snapshot` boxed, `ActionDone`, `StreamState`, `Status`, `ProfileTest`, `SeedDone`) drained
each 100 ms egui tick; tokio tasks call `ctx.request_repaint()`. Poller loop = 3 s / 10 s
back-off + `Notify` refresh. Action = busy flag + tokio task. Streams = aborted task
handles (`kill_on_drop` reaps children). Logs = shared `LogPipeline` (Mutex<VecDeque>,
drop-oldest 6000, 250/tick drain), virtualised `ScrollArea::show_rows`.

**Legacy archiving:** all `.py` files → `legacy_python/` (deleted in Rev. 87) (+ README); `paths.py` resolves
`PACKAGE_DIR` explicitly (registry stays at the package root — shared with Rust);
`test_cc_*` import `legacy_python.*`; `test_rev71_gui_static` / `test_rev83_static`
re-pointed; `code_audit.py` PY_GLOBS + `quality_gate.sh` + shim updated.

## 5. Execution slices

0. Toolkit decision + plan (this document, Rev86 folder, ADR-Rev86-01)
1. Port domain modules: paths/theme/registry/state_model/profiles/transport (+ unit tests)
2. Port engine: poller/logs/shell/actions/stack_ops/compose_sync/tools/scenarios/mini_http/selfcheck
3. Port UI: app state + event loop, ui modules (topbar/tree/terminal/dialogs)
4. Archive legacy Python + update tests/audit/gate/shim/.gitignore
5. Docs sync: package README (Rust), Rev86 wave register, OPEN_TOPICS_STATUS, topic README,
   infra doc §2, AGENT.md map, PROJECT_PROFILE.yaml, ADR-Rev86-01
6. Gates: `cargo check` · `cargo clippy` · `cargo test` (35 tests) · legacy Python suite
   (39 tests) · `code_audit.py` rc=0 · line budgets (wc -l ≤ 350)
