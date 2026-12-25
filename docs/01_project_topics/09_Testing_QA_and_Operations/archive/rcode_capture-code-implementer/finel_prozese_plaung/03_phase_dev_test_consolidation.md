# Phase 03 — Centralization of Dev/Test Assets & Demo Data (Workstream 3)

> Status: **DONE** (16.12.2026) — *Docker-host runtime gates pending (see §7)* · Depends on: Phase 00 (inventory)

## 1. Objective

Consolidate all non-production artifacts into one root directory **`dev_and_test/`** with a
`README.md`, and provide a **one-command demo-data lifecycle** (import / reset / customize)
that never touches production configuration. Preserve 100 % of working features (guardrail #1).

## 2. Inventory scope (candidates from Phase 00 — verify with `find` first)

| Candidate | Content | Notes |
|---|---|---|
| `tests/` | smoke, api_smoke, e2e_*, rbac_matrix.csv, Python seed/probe | referenced by docs/CI/AGENT.md |
| `simulations/` | 4 mock servers + `simctl.sh` | referenced by GUIDE_Test_Environment + admin pages |
| `docker/dev/` | 8-container dev stack, `.env.example`, `bin/`, LDIF templates, mailcow docs | referenced by docs + Control Center |
| `tools/` (dev-only parts) | `cinehaus_control_gui.py`, `docker_proxy.py`, stack model/executor, `code_audit.py`, `seed_infra.sh` | referenced by GUI + tests |
| `kino/cli/seed_*.php` | seeder CLIs | **keep in place** (app code) — wrap via lifecycle script |
| `kino/tools/` generators | poster/icon/SVG generators | keep in place (app tooling) |

## 3. Target structure (to finalize after inventory)

```
dev_and_test/
├── README.md            # layout + workflows (import / reset / customize / teardown)
├── bin/demo.sh          # import | reset | seed [--module=…] | status  (one-command lifecycle)
├── tests/               # (git mv) tests/
├── simulations/         # (git mv) simulations/
├── docker_containers/          # (git mv) docker/dev/
├── tools_dev/           # (git mv) dev-only tools (if separated cleanly from prod tools)
└── fixtures/            # mock media / demo SQL / fake data artifacts found in inventory
```

**Compatibility:** old paths keep working via thin wrappers/symlinks where external contracts
exist (`tests/smoke.sh`, `simulations/simctl.sh`, `docker/dev/docker-compose.yml` paths used by
docs/GUI/`code_audit.py`). Every reference updated: `grep -rn` sweep across code, docs, CI files,
compose files, `AGENT.md`, `README.md`.

## 4. Assigned role

- Lead: `engineering/senior-devops-engineer.md`
- Support: `engineering/senior-software-engineer.md`, `quality-docs/senior-documentation-specialist.md`
- Escalation (optional, **only with explicit user approval**): `engineering/senior-system-engineer.md` on Qwen3.6 Plus if breakage debugging exceeds 2 failed attempts

## 5. Model tier

**Mid** for the move/reference-sweep plan (DeepSeek V4 Pro); **Low** for bulk edits
(DeepSeek V4.1 Flash) — **High-End required: No.**

## 6. Step-by-step checklist — COMPLETED 16.12.2026

- [x] Final inventory of dev/test candidates (Phase 00 `inventory_2026-12-16.md`)
- [x] Reference audit of code/CI/scripts (grep → `/tmp/ch_refs_*.txt`): found the coupling points below
- [x] Created `dev_and_test/` + `README.md` (layout, workflows, prod guard, compat symlinks)
- [x] Moved (plain `mv`, includes gitignored `.env`/`integrations.json`): `tests → dev_and_test/tests`, `simulations → dev_and_test/simulations`, `docker/dev → dev_and_test/docker_containers`, `tools → dev_and_test/tools_dev`
- [x] **Compat symlinks** at old paths: `tests`, `simulations`, `tools`, `docker/dev` (→ depth stays 2, so `docker_containers/bin/*.sh` `$DEV_DIR/../..` and `kino/includes/integrations.php` (`../../docker/dev/integrations.json`) keep resolving)
- [x] Robustness fixes: `tests/smoke.sh` (physical root via `pwd -P` for `.env`), `tests/e2e_rev32.sh` (kino path), `tests/e2e_rbac.sh` (CSV default from either location)
- [x] `dev_and_test/tools_dev/code_audit.py` globs → canonical `dev_and_test/…` paths; `.github/workflows/ci.yml` → canonical paths
- [x] `dev_and_test/bin/demo.sh` written: `import | reset --yes | seed [args] | status | help`; **PROD guard** = container label `com.docker.compose.project == cinehaus-dev` + DB `cinemagsys` + only ever addresses container `cinehaus-db`
- [x] UI/preflight hints updated (`kino/views/admin_system.php`, `kino/views/admin_containers.php`, `docker_containers/bin/preflight.sh`)
- [x] `AGENT.md` amended: repo map (§3), commands (§5), §6 rule 6 exception for `dev_and_test/`
- [x] Indexes updated: `docs/README.md`, `README.md` quickstart, `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` §4
- [x] Handoff + snapshot updated

## 7. Verification status (environment limits documented)

| Gate | Result 16.12.2026 |
|---|---|
| `bash -n` on demo.sh, smoke.sh, e2e_rev32.sh, e2e_rbac.sh, preflight.sh, simctl.sh | ✅ all OK |
| `python3 -m py_compile dev_and_test/tools_dev/*.py dev_and_test/tests/*.py` | ✅ OK |
| `python3 dev_and_test/tools_dev/code_audit.py` + `python3 tools/code_audit.py` (symlink) | ✅ both exit 0 |
| Smoke before moves (`tests/smoke.sh http://localhost:8081`, curl-only, no DB client in this shell) | ✅ 33 OK / 0 errors |
| Smoke after moves via **old symlink path** and via **canonical path** | ✅ 33 OK / 0 errors both |
| `demo.sh help` / `demo.sh status` without docker | ✅ help exit 0; status fails gracefully (docker CLI absent here) |
| `e2e_core_only.sh` (S0), `e2e_rbac.sh`, `demo.sh import/reset/seed`, `docker compose config` | ⏳ **not runnable here** — no docker CLI, no php CLI, no mariadb client in this environment. Run on the Docker host: `bash dev_and_test/tests/e2e_core_only.sh && bash dev_and_test/tests/e2e_rbac.sh && bash dev_and_test/bin/demo.sh status` |
| Prod compose file untouched | ✅ (`git status` shows no change to root `docker-compose.yml`) |


## 7. Verification criteria

- `bash tests/smoke.sh` (wrapper) → baseline **47/49** (2 pre-existing seat deviations untouched)
- `bash tests/e2e_core_only.sh` (S0) green · `bash tests/e2e_rbac.sh` green
- `python3 tools/code_audit.py` exits 0
- `docker compose -f docker-compose.yml config` (prod) unchanged vs. baseline
- `dev_and_test/bin/demo.sh reset && seed && status` round-trip on the dev DB
- No hard-coded credential introduced; `.env` untouched.

## 8. Handoff duty

Update `chat_handoff/EXTERNAL_CHAT_HANDOFF.md` → Phase 03 DONE + snapshot; next: `04_phase_github_template_export.md`.
