# Rev. 86 — Completion Report (Cinema ContainerControl native Rust GUI)

```
SLICE: Cinema ContainerControl → native Rust desktop GUI   TIER: T3
GATES: 1✅ 2✅ 3✅ 4✅ 5✅ 6⚠️ 7⚠️ 8✅
CHANGED: dev_and_test/cinema_containercontrol/ (Cargo.toml, Cargo.lock, src/ 28 .rs files, README.md)
         dev_and_test/cinema_containercontrol/legacy_python/ (23 archived .py + README.md)
         dev_and_test/tests/test_cc_{paths,registry,state,config_remote}.py (imports → legacy_python)
         dev_and_test/tests/{test_rev71_gui_static,test_rev83_static}.py (paths → legacy_python)
         dev_and_test/tools_dev/{cinehaus_control_gui.py shim, code_audit.py PY_GLOBS}
         dev_and_test/tests/quality_gate.sh (py_compile glob)
         .gitignore (target/) · PROJECT_PROFILE.yaml · AGENT.md
         docs/project/topics/README.md · 08_DevOps_Security_and_Deployment/01_infrastructure_and_containers.md
         docs/project/topics/OPEN_TOPICS_STATUS.md · docs/project/topics/00_OPEN_TOPICS/Rev86_ContainerControl_Rust/ (3 docs, new)
         docs/guides/03_guides/{STALWART_MAIL_DOCKER,SYSTEM_DEPENDENCIES_AND_ENV_MATRIX}.md (Rev. 86 GUI commands/deps)
         docs/architecture/adr/ADR-Rev86-01-native-rust-containercontrol-gui.md (new)
VERIFY: cargo check rc=0 (0 warnings) · cargo clippy rc=0 (0 warnings) · cargo test 35/35 OK
        Python legacy suite: 39/39 OK (test_cc_* + static GUI tests) · code_audit rc=0
        line budgets: every src file < 350 lines
GATES 6/7: live docker integration + GUI display verification need the host environment
        (no docker daemon / display in the sandbox) — operator step
```

## What was delivered

| Area | Result |
|---|---|
| Toolkit | **eframe/egui 0.31** (GPU immediate-mode, 60+ FPS) + **tokio 1** (non-blocking docker) |
| Entry | `cargo run --release` → binary `cinema-containercontrol`; CLI flags kept (`--self-check`, `--set-pos-bar`, `--set-pos-karte`, `--sync-registry [--write]`, `--list-profiles`, `--allow-root`) |
| Modules | 28 Rust files under `src/` (+ `src/ui/`): domain (paths, theme, registry, state_model, profiles, transport), engine (poller, actions, stack_ops, logs, shell, compose_sync, tools, scenarios, mini_http, selfcheck), app (app, app_actions, app_logs, app_tools), UI (ui/mod, topbar, tree, tree_row, tree_rows, tree_tooltip, terminal, terminal_shell, dialogs, dialogs_profile, dialogs_windows, dialogs_misc, dialogs_tools) |
| Feature parity | 3-group collapsible tree + subgroups + Unassigned bucket; row switch/state/endpoint/actions; rich tooltips with on-demand stats; top bar (env, badge, presets, Start/Stop/Restart, refresh, Tools menu); profiles dialog (CRUD + test); POS + SSO dialogs; Scenarios (15 triggers + reset); Seeds; Quick Launch; Logs drawer (sources, tail, stream, load, search, level, copy/save/clear, virtualised view); Shell tab (pty) |
| Async engine | 100 ms event-tick; single-flight `docker ps -a` poller (3 s/10 s back-off, `Notify` refresh); serialized busy flag; bounded log pipeline; abortable streams (`kill_on_drop`); on-demand stats cache (10 s) |
| Legacy archive | `legacy_python/` (deleted in Rev. 87) — 23 Python modules + README; `paths.py` PACKAGE_DIR fix; tests import `legacy_python.*`; shim forwards to `legacy_python/cinema_containercontrol_gui.py` |
| Shared data | `container_registry.json` (v2, 63 services) unchanged — read by Rust GUI, archived Python and `--sync-registry` |
| Docs | package README (Rust, 254 lines) · Rev86 wave register (3 docs) · OPEN_TOPICS_STATUS wave row · topic README · infra doc §2 · AGENT.md map + rev notes · PROJECT_PROFILE.yaml (`desktop_client: [customtkinter, rust-egui]`) · ADR-Rev86-01 |

## Verification evidence (executed in-session)

| Check | Result |
|---|---|
| `cargo check` | ✅ rc=0, 0 warnings |
| `cargo clippy` | ✅ rc=0, 0 warnings |
| `cargo test` | ✅ **35 tests passed, 0 failed** (registry 63/mapping/classify, state dependency/presets/flags, profiles validation, transport argv/quoting/context, poller parsers/snapshot, logs pipeline/filter/commands, compose_sync guess/validate/suggest, scenarios catalogue/targets, tools POS/seeds, mini_http parse, selfcheck CLI, paths roots/canonical POS, stack_ops action guard) |
| `python3 -m unittest discover -s dev_and_test/tests -p 'test_cc_*.py'` | ✅ **39/39 OK** (archived modules importable as `legacy_python.*`) |
| `test_rev71_gui_static.py` + `test_rev83_static.py` | ✅ re-pointed to `legacy_python/` (deleted in Rev. 87) — green |
| `python3 dev_and_test/tools_dev/code_audit.py` | ✅ rc=0 |
| Line budget `wc -l` | ✅ every `src/*.rs` and `src/ui/*.rs` < 350 lines |
| `--self-check` (headless CLI) | ✅ runs (registry 63 · groups core=17, management=10, simulation=36 · canonical POS path OK); docker/compose lines report the sandbox lack |

Not runnable in the sandbox (operator step on the host):

```bash
cd dev_and_test/cinema_containercontrol && cargo run --release    # GUI smoke
./target/release/cinema-containercontrol --self-check             # host: docker OK
docker compose -f dev_and_test/docker_containers/docker-compose.yml \
  -f dev_and_test/docker_containers/docker-compose.labels.yml \
  -f dev_and_test/docker_containers/docker-compose.sim.yml \
  -f dev_and_test/docker_containers/docker-compose.sim.labels.yml config -q
bash dev_and_test/tests/quality_gate.sh
```

GUI layout verification (gate 7) needs a display session: manual checklist —
launch → badge green → 3 groups visible, subgroups collapse, Expand/Collapse All,
hover tooltip (stats load), drawer Hide + restore, profile switch to a second profile
and back, Tools menu entries open (Scenarios/Seeds/Quick Launch/POS/SSO), Shell tab
attaches to a running container, log Stream shows lines.

## Open items / follow-ups

1. Operator steps on the host (sandbox lacked docker + display): GUI launch smoke
   (manual checklist above), live docker status poll, `--sync-registry` dry run.
2. `--allow-root` now refuses (exit 2) instead of dropping root + re-exec (Python
   behaviour) — documented in the README troubleshooting table.
3. Shell tab is Linux/macOS only (pty); non-unix targets compile a stub.
