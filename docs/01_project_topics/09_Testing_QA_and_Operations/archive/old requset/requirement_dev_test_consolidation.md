# Requirement — Dev/Test Consolidation & Cleanup (Phase 03 follow-up)

> Status: NOT IMPLEMENTED · Roadmap (16.12.2026, Phase 05) · Workstream 5
> Source: `docs/00_future_project/Open_New_Topics.md` §2

## Goal

Verify and finalize the Rev. 46 consolidation under `dev_and_test/`: audit the
compatibility symlinks, prove every asset is complete and functional, remove
legacy artefacts, and close the outstanding Phase-03 Docker host gates.

## Scope

| Area | Path | Check |
|---|---|---|
| Dev stack | `dev_and_test/docker_containers/` | compose project, `.env.example`, `bin/*.sh`, LDIF templates |
| Tooling | `dev_and_test/tools_dev/` | Control Center, Docker proxy, stack model/executor, `code_audit.py`, `seed_infra.sh` |
| Tests | `dev_and_test/tests/` | `smoke.sh`, `api_smoke.php`, `e2e_*`, `rbac_matrix.csv`, unittest suites |
| Simulators | `dev_and_test/simulations/` | 4 mock servers + `simctl.sh` |
| Lifecycle | `dev_and_test/bin/demo.sh` | import / reset / seed / status |
| Compat symlinks | `docker/dev`, `tools`, `tests`, `simulations` | required or removable |

## Business rules (draft)

- `dev_and_test/` is the single canonical home for dev/test assets (Rev. 46).
- A compatibility symlink stays only while a documented caller still uses the
  legacy path; otherwise remove it (`git rm`).
- Legacy artifacts outside `dev_and_test/` are deleted once migration is proven.
- `stack_registry.json` mirrors the real compose services (profiles, RAM,
  dependencies) — no stale entries.
- `bin/preflight.sh` covers every known failure mode (credential helper, ports,
  networks, `.env`, LDIF bootstrap).
- Host gates run on the Docker host; results are recorded with a date.

## Functional requirements

| # | Requirement |
|---|---|
| FR-1 | Audit every symlink at the repo root: caller inventory, keep-or-remove decision |
| FR-2 | Verify all five `dev_and_test/` areas are functional (scripts, tests, docs) |
| FR-3 | Remove obsolete files/directories outside the canonical tree |
| FR-4 | Reconcile `stack_registry.json` with `docker-compose.yml` |
| FR-5 | Extend `preflight.sh` for any uncovered failure mode |
| FR-6 | Run the Phase-03 gates on the host and record the results |
| FR-7 | Perform a full `demo.sh import → reset → seed` round-trip |

## Non-functional requirements

| # | Requirement |
|---|---|
| NFR-1 | `preflight.sh` exits 0 (warnings allowed, no errors) |
| NFR-2 | `code_audit.py` exit 0; bash/python syntax gates clean |
| NFR-3 | No duplicate copies of a script remain at a legacy path |
| NFR-4 | Docs index lists canonical paths only |

## Acceptance criteria

- No broken symlinks: `find . -maxdepth 1 -xtype l` returns nothing.
- `bash dev_and_test/docker_containers/bin/preflight.sh` → 0 errors.
- `bash dev_and_test/tests/e2e_core_only.sh` → green.
- `bash dev_and_test/tests/e2e_rbac.sh` → green.
- `bash dev_and_test/bin/demo.sh status` reproducible after
  `import` → `reset --yes` → `seed`.
- Smoke baseline 47/49; `python3 tools/code_audit.py` exit 0.

## Implementation plan (draft)

1. Inventory symlinks and their callers (grep across repo, docs, tests).
2. Walk the five `dev_and_test/` areas; list gaps and stale files.
3. Remove legacy artefacts; reconcile `stack_registry.json`.
4. Extend `preflight.sh` where a failure mode is still uncovered.
5. Run host gates (`e2e_core_only.sh`, `e2e_rbac.sh`, `demo.sh round-trip`).
6. Update `docs/README.md` and `current_state.md`; commit per topic.

## Verification gates

| Gate | Expectation |
|---|---|
| `bash dev_and_test/tests/e2e_core_only.sh` | green (S0, integrations OFF) |
| `bash dev_and_test/tests/e2e_rbac.sh` | green (matrix 200/403) |
| `bash dev_and_test/bin/demo.sh status` | consistent before/after round-trip |
| `python3 tools/code_audit.py` | exit 0 |
| `bash -n` / `python3 -m py_compile` | clean on touched scripts |

## Roles & FinOps

- Lead: `devops/senior-devops.md` + `engineering/senior-software-engineer.md`
- Support: `quality-assurance/test-automator.md`
- Tier: Low (verification + cleanup) · High-End: **No** · Cost ceiling: ≈ $0.5 (FINOPS report §5)

## Risks & open questions

- Removing a symlink can break external scripts/tooling → caller inventory first.
- Open: keep the symlinks until the next major release (lower risk)?
- Open: rename `dev_and_test/` to `dev/` once consolidation is final?
- Open: is the root `docker/` directory fully superseded by `dev_and_test/docker_containers/`?

## Execution log — Rev. 46 wave (17.12.2026)

**Decision (user, 17.12.2026):** do not keep the compatibility symlinks —
finish consolidation now; canonical tree `dev_and_test/` only.

| FR | Status | Evidence |
|---|---|---|
| FR-1 symlink inventory/decision | **DONE** | 4 symlinks inventoried (callers: docs, scripts, `integrations.php`, test imports) and **removed**: root `tests`, `tools`, `simulations`, `docker/dev` deleted; `docker/` stays (holds `apache-vhost.conf` for the production Dockerfile) |
| FR-2 five areas functional | DONE (static) / host gate open | `dev_and_test/{bin,docker_containers,simulations,tests,tools_dev}` verified by `test_phase2_foundation_static.py`; runtime checks on Docker host |
| FR-3 remove obsolete legacy artefacts | **DONE** | 75 files path-swept to canonical `dev_and_test/...` paths (AGENT.md, README.md, docs guides/architecture/guidelines/flach, dev_and_test scripts/tools/docs, kino code texts); functional fixes: `kino/includes/integrations.php` resolves `dev_and_test/docker_containers/integrations.json` (legacy candidate only as fallback), `e2e_rbac.sh` CSV default next to script, stack tests import from `tools_dev` |
| FR-4 registry <-> compose sync | **DONE** | added `nextcloud-db` to `stack_registry.json`; test asserts every compose service is registered |
| FR-5 extend preflight | **DONE** | `preflight.sh` validates `docker compose config -q` |
| FR-6 host gates | **host gate open** | run `preflight.sh`, `e2e_core_only.sh`, `e2e_rbac.sh`, `smoke.sh`, `quality_gate.sh` (runbook: `IMPLEMENTATION_STATUS.md`) |
| FR-7 demo.sh round-trip | **host gate open** | `import -> reset --yes -> seed -> status` on Docker host |

**Acceptance check:** no broken symlinks (`find . -maxdepth 1 -xtype l` → empty;
the only remaining repo symlink is the unrelated `docs/SYSTEM_INVENTORY.md`
template link); `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'`
→ 85 tests OK incl. `test_legacy_compat_symlinks_removed`.

**Open questions resolved:** symlinks → removed (decision above). Still open:
rename `dev_and_test/` → `dev/` (not done); root `docker/` stays for
`apache-vhost.conf` + `local-apache` (only its `dev` symlink was removed).
