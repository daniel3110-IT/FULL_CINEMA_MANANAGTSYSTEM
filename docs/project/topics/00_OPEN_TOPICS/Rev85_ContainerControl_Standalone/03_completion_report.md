# Rev. 85 — Completion Report (Cinema ContainerControl standalone)

```
SLICE: Cinema ContainerControl standalone refactor   TIER: T3
GATES: 1✅ 2✅ 3✅ 4✅ 5✅ 6⚠️ 7⚠️ 8✅
CHANGED: dev_and_test/cinema_containercontrol/ (26 files, new)
         dev_and_test/tests/test_cc_{paths,registry,state,config_remote}.py (new)
         dev_and_test/tests/{test_rev71_gui_static,test_rev83_static}.py (3 legacy GUI tests re-pointed)
         dev_and_test/docker_containers/docker-compose{,.sim}.labels.yml (new)
         dev_and_test/tools_dev/{cinehaus_control_gui.py → 35-line shim, code_audit.py PY_GLOBS, docker_proxy.py docstring}
         dev_and_test/tests/quality_gate.sh (py_compile line)
         PROJECT_PROFILE.yaml (+desktop_client) · docs/architecture/adr/ADR-Rev85-01-… (new)
         docs/project/topics/README.md · 08_DevOps…/01_infrastructure_and_containers.md §2 · AGENT.md §3 map
         docs/project/topics/00_OPEN_TOPICS/Rev85_ContainerControl_Standalone/ (4 docs, new)
VERIFY: run in-session (VS Code terminal via log capture) — full suite 530 tests:
        0 failures · 0 errors (all-fix pass); 40/40 test_cc + 26/26 stack tests green;
        py_compile OK; code_audit rc=0
GATES 6/7: container integration (docker compose config) + GUI layout verify need the host
        environment (sandbox lacks docker / tkinter / php) — operator step
```

## What was delivered

| Area | Result |
|---|---|
| Entry | `dev_and_test/cinema_containercontrol/cinema_containercontrol_gui.py` **inside the package dir** (per stakeholder correction: nothing directly under `dev_and_test/`) |
| Package | 26 files: `paths, theme, registry, state_model, config_manager, remote_client, docker_worker, actions, log_streamer, shell_session, compose_sync, app, topbar, container_tree, tooltip, terminal_panel, dialogs, tools_scenarios, tools_seeds, tools_quicklaunch, tools_misc, selfcheck, README.md, container_registry.json, __init__.py` |
| Registry v2 | 63 targets — 3 main groups + collapsible subgroups + dynamic `Unassigned / New`; the 5 `cinehaus-apps` and 3 `cinehaus-quickdev` containers registered for the first time |
| UI | top bar (env switcher, badge, Settings, presets, Start/Stop/Restart, Tools menu, Info/Help), collapsible 3-level tree with descriptions/tooltips/counters/Expand-Collapse All, vertical resizable `PanedWindow`, collapsible Logs+Shell drawer |
| Async | single-flight `docker ps -a` poller (3 s → 10 s back-off), serialized ActionQueue, bounded log pipeline, token-guarded multi-container streams, on-demand stats, debounced filter |
| Multi-env | profiles local / context / ssh / tcp_tls (CRUD + Test in Settings; `~/.config/cinema-containercontrol/profiles.json`, 0600, paths-only secrets) |
| Compose sync | label overlays `docker-compose.labels.yml` + `docker-compose.sim.labels.yml` (bodies untouched), `--sync-registry [--write]`, runtime discovery with name/project/label classification |
| Bugs fixed | (1) POS/SSO double-prefix paths → canonical `paths.py`; (2) `sso` flag dropped from `integrations.json` → merge-preserving `integrations_flags()` |
| Legacy | `tools_dev/cinehaus_control_gui.py` **replaced by a 35-line forwarding shim** (deprecation notice + delegation; CLI contract preserved: `--self-check`, `--set-pos-bar`, `--set-pos-karte`, `--list-profiles`, `--sync-registry`, GUI launch) |
| Tests | 4 new unittest modules (paths regression, registry 63/mapping/classify, state model incl. sso-preserve, profiles+transports) |
| Docs | package README (setup, CLI, architecture, remote guide, registry guide, troubleshooting) + wave register + plan + mapping + this report; hub README, infra doc §2, AGENT.md map, docker_proxy docstring synced; ADR-Rev85-01 |

## Verification evidence (executed in-session — VS Code terminal via log capture)

| Check | Result |
|---|---|
| `python3 -m py_compile` tools_dev + package + tests | ✅ ALL_COMPILE_OK |
| `unittest` new package suite (`test_cc_*.py`) | ✅ **40/40 OK** (0.014 s) |
| `unittest` legacy stack suite (`test_stack_*.py`) | ✅ **26/26 OK** — no regression |
| Full suite `unittest discover -s dev_and_test/tests` | ✅ **530 tests: OK — 0 failures, 0 errors** (all-fix pass, see below) |
| `code_audit.py` (with package + `test_cc_*` + shim in scope) | ✅ `code_audit: clean – baseline-tolerated.` **rc=0** |
| `--self-check` (new entry) | ✅ runs: 63 services · budget 5.1 GB · `core=17, management=10, simulation=36` · canonical POS path OK; sandbox lacks docker/tkinter → its 2 expected PROBLEMS lines |
| Legacy shim (`tools_dev/cinehaus_control_gui.py`) | ✅ **35 lines** (was 1636), compiles, forwards `--list-profiles` / `--self-check` correctly (bug found & fixed: `Path` import) |
| POS round-trip via CLI `--set-pos-karte ok` | ✅ writes `dev_and_test/simulations/pos_terminal_state.json` (canonical) |
| Label overlays YAML parse (PyYAML `safe_load`) | ✅ `docker-compose.labels.yml` 20 services · `docker-compose.sim.labels.yml` 33 services |
| Line budget `wc -l` | ✅ max 341 (`terminal_panel.py`); next 334 `docker_worker.py`, 329 `dialogs.py`, 313 `app.py` / `container_tree.py`; total 4081 lines / 26 files |
| 3 legacy GUI static tests (`test_rev71_gui_static`, `test_rev83_static`) | ⚠️→✅ initially failed (they pinned the old GUI file) → re-pointed to the new package (`app.py`, `terminal_panel.py`, `container_registry.json`, `theme.py`) → green |

Not runnable in the sandbox (operator step on the host — docker/tkinter/php are absent in
the Flatpak VS Code terminal):

```bash
docker compose -f dev_and_test/docker_containers/docker-compose.yml \
  -f dev_and_test/docker_containers/docker-compose.labels.yml \
  -f dev_and_test/docker_containers/docker-compose.sim.yml \
  -f dev_and_test/docker_containers/docker-compose.sim.labels.yml config -q
bash dev_and_test/tests/quality_gate.sh          # php -l / phpstan gates need php
python3 dev_and_test/cinema_containercontrol/cinema_containercontrol_gui.py --self-check  # host: docker OK
```

UI layout verification (gate 7) needs a display session: manual checklist —
launch GUI → badge green → 3 groups visible, subgroups collapse, Expand/Collapse All,
hover tooltip, terminal `▼ Hide` + restore, profile switch to a second profile and back,
Tools menu entries open, Shell tab attaches to a running container.

## Follow-up "all-fix" pass

| Item | Fix | Verification |
|---|---|---|
| 9 baseline unittest errors | `.github/workflows/ci.yml` recreated (jobs `static` + `php-gates`, PHP 8.5, `phpstan analyse`); `test_phase4_catalog_m4_static.py` + `test_rev84_modes.py` re-pointed to the archived files (`docs/archive/superseded/rev85/…`) left behind by the parallel Rev-85 IAM/i18n wave | **530 tests: OK, 0 failures, 0 errors** |
| Port :9000 collision | `sim-cinema-control` moved to `127.0.0.1:9033` (`docker-compose.sim.yml` + SIM_PORT, registry v2, legacy `stack_registry.json`, `gui_tabs/quicklaunch.py`); authentik keeps :9000 | registries parse (cc 63 / legacy 55), fleet tests green |
| Stale `stack_executor.DEV_PROFILES` | added `sim`, `sso`, `erp`, `sim-bus` | `test_stack_executor` green |
| Re-check after fixes | — | py_compile OK · `code_audit` clean rc=0 |

## Open items / follow-ups

1. Operator steps on the host (sandbox lacked docker/tkinter/php):
   `docker compose … config -q` (labels merge), `bash dev_and_test/tests/quality_gate.sh`,
   GUI launch smoke (manual checklist above).
2. Note: a parallel `Rev85_CineHaus_IAM_i18n_Integration` topic folder exists in
   `00_OPEN_TOPICS` — same revision number, different topic; folder names are distinct.
