# Rev. 123 — Roadmap Phase I Part 06 (F-167 … F-201) Execution Plan

> Wave register · 2027-01-01 · English only · Plan → Act (no mode hopping)
> Spec: `docs/project/roadmap/06_SIMULATION_DEVOPS_QA_AND_AI_ROADMAP.md`
> Protocol: `dev_and_test/simulations/SIMULATION_CONTROLLER_PROTOCOL.md`

## Scope

Roadmap 06 (Simulation, DevOps, QA & AI) F-167 … F-201, including:

1. **Container reorganization** across `dev_and_test/cinema_containercontrol_py`,
   `simctl.sh` (CLI/CMD sections) and `docker-compose*.yml` — hard budget
   ≤15 simulation containers (currently 11 bundles / 42 functions), 34 system
   containers total.
2. **F-201 Continuous Guest & Event Sim** — dual-mode orchestration
   (`test` = Test/Chaos F-169/F-170/F-180 vs. `continuous` = always-on guest
   simulation) in the Python controller, CLI and Compose.
3. **AI media (F-198/F-199/F-200)** — $15 cap removed; manual chat-driven media
   workflow; PROTECTED toolbox, `security_mode`, loopback-only LM Studio,
   production AI-free (§2e).
4. **DevOps lifecycle** F-181–F-185, F-190, F-192–F-194; **QA** F-177,
   F-186–F-189, F-191; **local AI** F-195–F-197.
5. **Docs sync**: Roadmap 06 `.md`, `SIMULATION_CONTROLLER_PROTOCOL.md`,
   `docs/toolbox/ai_toolbox/` docs, `docs/reference/finops/ledger.md`.

## Vertical Slices

| Slice | Scope | Features | Status |
|---|---|---|---|
| 1 | Spec & doc updates | F-167..F-201 docs, protocol, AI toolbox config without $15 cap | ✅ done |
| 2 | Container reorganization, compose, CLI, controller core | F-167, F-168, F-180, F-181, F-193, F-201 | ✅ done |
| 3 | Sim presets, fixtures, scenarios, telemetry | F-169–F-176, F-178, F-179 | ✅ done |
| 4 | DevOps lifecycle, preflight, bootstrap, gates | F-182–F-185, F-190, F-192, F-194 | ✅ done |
| 5 | QA, Playwright, a11y, RBAC, security CI | F-177, F-186–F-189, F-191 | ✅ done |
| 6 | Local AI toolbox, RAG refresh, concierge eval, manual chat media slots | F-195–F-200 | ✅ done |

### ACT-mode deviations (recorded per AGENTS.md §2d rule 4)

- **Continuous-sim config location:** stored inside `dev_and_test/simulations/sim_state.json`
  (`controller.mode` + `continuous_sim` block) instead of a separate
  `sim_guest_config.json` — single source of truth per SIMULATION_CONTROLLER_PROTOCOL.md §5/§7.
- **Chat asset CLI:** `cinema_import.py` got its own `__main__` CLI
  (`python3 -m docs.toolbox.ai_toolbox.cinema_import … --slot`) instead of a new
  subcommand in `cli.py` — `cli.py` is at the 350-line cap (AGENTS.md §2d rule 1).
- **Healthcheck fix scope:** the 8 unhealthy containers were the `*bundle-base`
  anchored sim bundles (`hardware,pos,gate,chaos,foyer,a11y,data,gastro`); they
  inherit the standardized `/health` probe from the anchor. `transit`/`payment`/`mail`
  got explicit probes; the mail server gained a `/health` alias (was `/api/health`).
- **Preflight system count:** measured 25 system compose services + 11 sim bundles
  = 36 containers (sim budget ≤15 ok). The "34 system containers" wording in the
  task equals the documented protocol target; inventory now prints the measured value.

### Verification evidence (ACT, 2027-01-01)

- `python3 -m py_compile` clean on all touched `.py`; `bash -n` clean on all touched `.sh`;
  all touched `.json` validated with `python3 -m json.tool`.
- `simctl.sh mode` round-trip (test → continuous → test) + `--sim-status` + `--sim-guard`
  (10 ok / 11 blocked rc=3) verified; `--set-payment-preset` ok/timeout verified.
- `manifest_integrity_check.py` → OK (13 seeders, 5 sql files, credentials sections);
  `seed_manifest_dryrun.py` → 13 seeders, 0 missing; `image_drift_monitor.py` → 15 images, 0 unpinned.
- `preflight.sh` → inventory 25 system + 11 sim = 36 containers, sim budget ok, 0 errors.
- `rbac_matrix_gen.py` → ACCOUNT_PERMISSION_TEST_MATRIX.md (106 rows) generated.
- `security_headers_check.py` → live finding: CSP missing on public/mgmt/pos/control,
  all 5 headers missing on display surface (real drift, reported by the gate).
- `audit_e2e_screenshots.py` / `a11y_axe_audit.py` → graceful skip (Playwright/axe not installed on host).
- `php -l` NOT run on host (php binary only exists inside the web containers) — UNVERIFIED locally.

## Key decisions (locked in PLAN mode)

- **D1 — Dual-mode controller:** `core/sim_mode.py` owns `SimMode` (test |
  continuous) + `SimOrchestrator`; `MAX_EVENTS_PER_CYCLE = 10` enforced only in
  test mode. Mode persisted in `sim_state.json` → `controller.mode`.
- **D2 — No new containers:** F-201 reuses the 11 existing bundles (≤15 ceiling).
- **D3 — Health:** all sim bundles serve `GET /health` (200 JSON) on
  `SIM_HEALTH_PORT`; compose healthchecks standardized (fixes 8 unhealthy).
- **D4 — $15 cap removal:** config budget block emptied; caps stay opt-in;
  budget.py unchanged semantics (0.0 = unlimited).
- **D5 — Manual chat media:** `cinema_import.py import-chat-assets <path>`
  imports chat-generated assets into slots without any paid call.

## Verification gates

- `python3 -m py_compile` on every touched `.py`; `bash -n` on every touched `.sh`;
  `python3 -m json.tool` on every touched `.json`;
  `bash dev_and_test/tests/quality_gate.sh`; `python3 dev_and_test/tools_dev/code_audit.py`;
  350-line cap per file; English only.
