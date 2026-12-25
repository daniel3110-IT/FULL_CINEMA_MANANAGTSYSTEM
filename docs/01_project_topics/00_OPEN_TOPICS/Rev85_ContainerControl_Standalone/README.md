# Rev. 85 — Cinema ContainerControl Standalone (wave register)

> **Status:** 🟢 Code in place — **530/530 tests OK (0 failures, 0 errors)**, code_audit rc=0; docker/compose + GUI smoke = host operator step (see completion report)
> **Scope:** Dev/Test tooling refactor — no `app/` code touched
> **Model routing:** PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214` (85/12/3 envelope)

## Objective

Replace `dev_and_test/tools_dev/cinehaus_control_gui.py` (1614 lines, sidebar layout, single
local target) with the standalone package `dev_and_test/cinema_containercontrol/`
(entry `cinema_containercontrol_gui.py` inside the package directory):

- modular architecture, **every file < 350 lines**
- non-blocking async engine (single-flight `docker ps` poller, serialized action queue,
  bounded log pipeline, pty shell)
- multi-environment profiles (local / docker context / SSH exec / TCP+TLS)
- top bar instead of sidebar, 100 % resizable vertical `PanedWindow` layout
- 3 main groups + collapsible subgroups + descriptions + rich tooltips
- collapsible logs/shell drawer (multi-container streams, tail 100/200/500/All,
  search + level filter, Copy/Save/Clear, `docker exec -it` shell)
- registry v2 (63 targets incl. the previously unregistered apps + quickdev stacks),
  auto-discovery for unknown containers (`Unassigned / New`), `--sync-registry`
- compose label overlays (`docker-compose.labels.yml`, `docker-compose.sim.labels.yml`)

## Documents in this folder

| File | Content |
|---|---|
| [`01_analysis_and_plan.md`](./01_analysis_and_plan.md) | deep-dive analysis, activated governance roles, architecture plan, slices |
| [`02_container_mapping.md`](./02_container_mapping.md) | complete 63-target group/subgroup mapping (the column the chat-wrapped table could not show) |
| [`03_completion_report.md`](./03_completion_report.md) | slice report: gates, changed files, verification evidence, open items |

## Bugs fixed on the way

1. **POS/SSO double-prefix path bug** — the legacy GUI prepended `dev_and_test/` to a
   `REPO_ROOT` that already pointed at `dev_and_test/`; POS state + SSO flag/env lookups hit
   `dev_and_test/dev_and_test/…` (does not exist). Fixed by the canonical `paths.py`
   (+ regression tests `test_cc_paths.py`).
2. **`sso` flag dropped from `integrations.json`** — every `start_stack` rewrote the flags
   without `sso`. Fixed: `StateModel.integrations_flags()` merges existing keys
   (+ regression test `test_cc_state.py`).

## Deviations / follow-ups

- `stack_executor.DEV_PROFILES` **fixed** in the all-fix pass (added `sim`, `sso`, `erp`,
  `sim-bus`); the new `actions.py` derives profiles from the registry anyway.
- **Port :9000 collision fixed** — `sim-cinema-control` moved to `127.0.0.1:9033`
  (`docker-compose.sim.yml` + SIM_PORT, registry v2, legacy `stack_registry.json`,
  `gui_tabs/quicklaunch.py`); authentik keeps :9000 (pinned by `test_rev82_sso_static`).
- **All-fix pass (follow-up):** 9 pre-existing baseline test errors eliminated —
  `.github/workflows/ci.yml` recreated (jobs `static` + `php-gates`), archive-path updates
  in `test_phase4_catalog_m4_static.py` (castcrew SQL, archive seed reviews) and
  `test_rev84_modes.py` (credential stub) after the parallel Rev-85 IAM wave archived those
  files → **530/530 tests OK (0 failures, 0 errors)**, `code_audit` rc=0.
- `docker-compose.yml` (665 lines) stays above the 350-line guideline (pre-existing
  baseline) — labels were added via overlays instead of touching the compose bodies.
- Legacy GUI file fully replaced by a 35-line forwarding shim (CLI contract kept:
  `--self-check`, `--set-pos-bar`, `--set-pos-karte`, `--list-profiles`, `--sync-registry`,
  GUI launch); the historical 1614-line body remains available in Git history.
- 3 legacy GUI static tests (`test_rev71_gui_static`, `test_rev83_static`) re-pointed to the
  new package (they pinned the old GUI file content).
- Registry JSON is data-only and > 350 lines (precedent: legacy `stack_registry.json`, 784).
