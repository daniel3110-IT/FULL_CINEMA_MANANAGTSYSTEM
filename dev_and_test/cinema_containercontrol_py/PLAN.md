# PLAN — Cinema ContainerControl: Rust → Python/CustomTkinter rewrite

Status: **executed** (ACT mode) · Tier 2 desktop/systems tool · Date: 2026-12-27
Reference: former `../cinema_containercontrol` (Rust, Rev. 86) — audited read-only,
then **removed from the repo** after parity was reached (registry moved into
this package).

## 1. Goal

1:1 functional replica of the Rust eframe/egui container administration GUI in
Python + CustomTkinter: same screens, theme, navigation and 100% of container
actions — lightweight (no 2.4 GB Cargo `target/`), fast startup, never blocking
the UI thread.

## 2. Activated template artefacts (AI_PROJECT_TEMPLATES)

- Core: `00_core/engineering_standards.md`, `00_core/token_economy.md`
- Architecture: `03_architectures/app_desktop_systems.md`
- Language/stack: `04_languages_frameworks/desktop_native.md` (Python desktop row)
- Performance: `06_performance_optimization/compute_memory_ui.md`
- Roles: `engineering/desktop-client-architect.md`, `design-ux/senior-ui-ux-designer.md`,
  `quality-docs/senior-documentation-specialist.md`, `engineering/system-scripting-specialist.md`
- Skills: `skills/desktop-ipc-security/SKILL.md`, `skills/cross-platform-scripting/SKILL.md`
- Blueprints: `blueprints/desktop/standalone-app-architecture.md`,
  `blueprints/language-stacks/scripting-standards.md`
- Workflows: `workflows/01-discovery-specification.md`, `workflows/05-vertical-slice-protocol.md`

## 3. Human-in-the-Loop decisions (approved)

| Decision | Options | Chosen |
|---|---|---|
| Docker access | (A) subprocess CLI wrapper · (B) docker Python SDK | **A** — matches Rust "no Docker SDK, no socket" policy, zero extra deps |
| Threading | (A) threading + queue.Queue + `after()` tick · (B) asyncio in thread | **A** — Tkinter is not thread-safe; mirrors the Rust mpsc + 100 ms tick |
| PTY shell | (A) stdlib `pty` + `select` · (B) pexpect/prompt_toolkit | **A** — local-only shell, zero dependencies |

## 4. Feature parity matrix (Rust → Python)

| Rust module | Python target | Status |
|---|---|---|
| `main.rs` (CLI dispatch, root guard) | `main.py` + `core/selfcheck.py` | ✅ |
| `paths.rs` | `core/paths.py` | ✅ |
| `theme.rs` | `core/theme.py` | ✅ |
| `registry.rs` + `container_registry.json` | `core/registry.py` (shared JSON) | ✅ |
| `state_model.rs` | `core/state_model.py` | ✅ |
| `profiles.rs` | `core/profiles.py` | ✅ |
| `transport.rs` (local/context/ssh/tcp_tls) | `core/transport.py` | ✅ |
| `poller.rs` | `core/poller.py` (StatusPoller thread) | ✅ |
| `actions.rs` | `core/actions.py` | ✅ |
| `stack_ops.rs` | `core/stack_ops.py` | ✅ |
| `logs.rs` | `core/log_pipeline.py` | ✅ |
| `shell.rs` (pty) | `core/shell.py` | ✅ |
| `compose_sync.rs` | `core/compose_sync.py` | ✅ |
| `tools.rs` | `core/tools.py` | ✅ |
| `scenarios.rs` | `core/scenarios.py` | ✅ |
| `mini_http.rs` | `core/http_client.py` (urllib) | ✅ |
| `selfcheck.rs` | `core/selfcheck.py` | ✅ |
| `app.rs` | `app.py` (CinemaApp, 100 ms tick) | ✅ |
| `app_actions.rs` | `app_actions.py` (ActionsMixin) | ✅ |
| `app_logs.rs` | `app_logs.py` (LogsMixin) | ✅ |
| `app_tools.rs` | `app_tools.py` (ToolsMixin) | ✅ |
| `ui/topbar.rs` | `ui/top_bar.py` | ✅ |
| `ui/tree*.rs` | `ui/container_tree.py` | ✅ |
| `ui/terminal*.rs` | `ui/drawer.py` | ✅ |
| `ui/dialogs*.rs` | `ui/dialogs.py` + `ui/dialogs_tools.py` | ✅ |

## 5. Module breakdown (all files < 350 lines)

`main.py` · `app.py` + 3 mixins · `core/` (17 modules) · `ui/` (5 modules) ·
`tests/test_core.py` · `run.sh` · `requirements.txt` · `.gitignore` · `README.md`.
Total ~33 Python files, largest `ui/container_tree.py` (333 lines).

## 6. Threading & performance design

- Workers never touch UI objects; results → `queue.Queue` drained by a 100 ms
  `after()` tick (Rust: mpsc channel + 100 ms update tick).
- StatusPoller daemon thread: 3 s cadence, 10 s back-off on errors.
- Busy flag serializes compose mutations; isolated per-service retry on failed
  combined start.
- Bounded buffers: pipeline 6000 (drop-oldest), history 5000, shell 4000,
  log textbox renders newest 1500 lines.
- On-demand `docker stats --no-stream` (10 s cache) — no permanent sampler.
- Graceful shutdown: poller stop event, stream child termination, shell close.

## 7. Acceptance commands

```bash
cd dev_and_test/cinema_containercontrol_py
python3 -m py_compile main.py app*.py core/*.py ui/*.py tests/*.py
python3 -m unittest discover -s tests -p 'test_*.py' -v   # 32 tests, all green
python3 main.py --list-profiles                            # CLI smoke, rc 0
wc -l main.py app*.py core/*.py ui/*.py                    # every file < 350
```
