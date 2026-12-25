# Rev. 85 — Analysis & Implementation Plan (Cinema ContainerControl)

> PLAN produced by `qwen/qwen3.6-plus`; executed by `deepseek/deepseek-v4.1-flash-1214`.
> Tier T3 · vertical slice per `workflows/05-vertical-slice-protocol.md`.

## 1. Deep-dive findings (verified)

| Fact | Evidence |
|---|---|
| Legacy GUI: `dev_and_test/tools_dev/cinehaus_control_gui.py`, **1614 lines** | line-by-line read |
| Legacy model/executor: `stack_model.py` (294), `stack_executor.py` (399) — untouched | reads |
| Legacy registry: 55 services, 11 flat groups (`stack_registry.json`) | read |
| Compose: `docker-compose.yml` (20 services), `docker-compose.sim.yml` (33 sim, profile `sim`), `docker-compose.apps.yml` (**5, unregistered**), root `docker-compose.dev.yml` (**3, unregistered**), `docker-compose.db-debug.yml` override | reads |
| Host mocks via `simulations/simctl.sh`: `cinehaus-sim-{paypal,stripe,credit_card,mail}` | executor read |
| `docker_proxy.py` (read-only status bridge, :9736) depends on the legacy model — must stay untouched | read |
| Gates: `quality_gate.sh` (php -l, bash -n, py_compile, code_audit, PHPStan), `code_audit.py` PY_GLOBS + FORBIDDEN_CODE (no docker SDK, no socket path, ≤120 cols, no tabs, no TODO) | reads |
| `PROJECT_PROFILE.yaml`: `desktop_client: []` — capability undeclared (§2f) | read |
| **Bug 1**: GUI `POS_SIM_PATH`, `SSO_INTEGRATIONS_PATH`, `SSO_ENV_PATH` double the `dev_and_test/` prefix (stack_model `REPO_ROOT` already is `dev_and_test/`); canonical POS file exists, nested path does not | file-existence probe |
| **Bug 2**: `StackModel.integrations_flags()` has no `sso` key → `start_stack` overwrites `integrations.json` and drops the `sso` flag | code read |
| Deviation: `stack_executor.DEV_PROFILES` stale (missing `sim`, `sso`, `erp`, `sim-bus`) | code read |
| Deviation: port :9000 collision `authentik-server` vs `sim-cinema-control` | compose/registry read — flagged only |
| Environment: VSCode terminal non-functional during the whole session (shell integration capture failure); verification via static checks + file reads | tool logs |

## 2. Activated governance (TEMPLATE LIBRARY)

- Roles: `engineering/senior-software-engineer`, `engineering/desktop-client-architect`,
  `quality-docs/senior-documentation-specialist` (primary); `engineering/system-scripting-specialist`,
  `design-ux/senior-ui-ux-designer`, `engineering/senior-devops-engineer` (support)
- Skills: `refactor`, `cross-platform-scripting`, `testing` (on demand)
- Blueprints: `desktop/standalone-app-architecture`, `language-stacks/scripting-standards`,
  `testing/layout-regression`
- Workflows: `05-vertical-slice-protocol`, `03-testing-verification`
- Profile change: `PROJECT_PROFILE.yaml` `desktop_client: [customtkinter]` + ADR-Rev85-01
  (AGENT.md §6.6 already permitted customtkinter; no new dependency)

## 3. Target architecture (all files < 350 lines)

Entry **inside** the package directory:
`dev_and_test/cinema_containercontrol/cinema_containercontrol_gui.py`
(thin argv → `selfcheck.run_cli` → GUI). The legacy `tools_dev/cinehaus_control_gui.py` becomes a
forwarding shim (CLI contract preserved: `--self-check`, `--set-pos-bar`, `--set-pos-karte`).

Modules: `paths` (canonical paths — fixes bug 1) · `theme` · `registry` (+`container_registry.json`
v2, 63 services, 3 groups + subgroups, discovery matching, `Unassigned / New`) · `state_model`
(switches/presets/budget/flags — fixes bug 2) · `config_manager` (profiles, 0600, no passwords) ·
`remote_client` (Local / Context / SSH / TCP+TLS transports, stdlib only) · `docker_worker`
(TaskRunner, StatusPoller single-flight, ActionQueue, StatsSampler) · `actions` (only mutating
docker caller) · `log_streamer` (bounded pipeline, token-guarded streams, filter, log-command
builder) · `shell_session` (pty) · `compose_sync` (drift audit + adoption) · `tooltip` ·
`container_tree` (collapsible groups/subgroups/rows/counters/unassigned) · `topbar` ·
`terminal_panel` (Logs + Shell tabs, hide) · `dialogs` (profiles/POS/SSO/Info/Help) ·
`tools_scenarios`, `tools_seeds`, `tools_quicklaunch`, `tools_misc` · `app` (PanedWindow, tick) ·
`selfcheck` · `README.md`.

## 4. Registry v2 + compose sync strategy

- `container_registry.json` (v2) extends v1 entries with `description, subgroup, project,
  compose_file, container_name, extra_containers, image, volumes_text, health_text`.
- Legacy `stack_registry.json` untouched (old `Service(**entry)` cannot take new fields;
  docker_proxy + old tests stay green).
- Known projects filter: `cinehaus-dev | cinehaus-apps | cinehaus-quickdev` + name prefixes
  `cinehaus- | sim-`. Unknown containers → pseudo entries in **Unassigned / New**.
- Labels overlays: `docker-compose.labels.yml` (20 main services) and
  `docker-compose.sim.labels.yml` (33 fleet) — label-only files, merged after their bases by
  the engine (`paths.dev_compose_files()`), compose bodies untouched.
- `--sync-registry [--write]` diffs `docker compose config --services` per bundle vs registry.

## 5. Async design

One daemon poller (single-flight `docker ps -a`), snapshot with states/health/endpoints/images/
unassigned; UI applies patches per row (no rebuild); action queue = non-blocking lock + pool;
log pipeline drop-oldest 4000, flush 250/tick, cap 5000; stream token + SIGTERM→SIGKILL; stats
on demand only; filter rerender debounced 250 ms.

## 6. Execution slices

0. Discovery + plan docs + `PROJECT_PROFILE.yaml` + ADR-Rev85-01
1. Foundation: paths/theme/registry/state_model + registry v2 + tests
2. Engine: remote_client/config_manager/docker_worker/log_streamer/shell_session/compose_sync/actions
3. UI: tooltip/container_tree/terminal_panel/topbar/dialogs/app + entry + shim
4. Tools: scenarios/seeds/quicklaunch/misc + selfcheck
5. Compose labels overlays + code_audit/quality_gate glob diffs
6. Docs: package README + topic docs + hub/infra/AGENT.md/docker_proxy diffs
7. Regression: static gates (see completion report — terminal unavailable)

## 7. Acceptance commands (to run when a working shell is available)

```bash
python3 -m py_compile dev_and_test/cinema_containercontrol/*.py dev_and_test/tests/test_cc_*.py
python3 -m unittest discover -s dev_and_test/tests -p 'test_cc_*.py' -v
python3 dev_and_test/cinema_containercontrol/cinema_containercontrol_gui.py --self-check
python3 dev_and_test/tools_dev/code_audit.py
bash dev_and_test/tests/quality_gate.sh
wc -l dev_and_test/cinema_containercontrol/*.py
docker compose -f dev_and_test/docker_containers/docker-compose.yml \
  -f dev_and_test/docker_containers/docker-compose.labels.yml \
  -f dev_and_test/docker_containers/docker-compose.sim.yml \
  -f dev_and_test/docker_containers/docker-compose.sim.labels.yml config -q
```
