# 01 · .env Sync & Compose Interpolation Fix (KINO_DB_ROOT_PASS)

Status: **resolved** (Rev. 87) · Scope: Dev/Test

## Symptom

ContainerControl bulk/group actions ended with `rc=1`:

```
error while interpolating services.db.environment.MARIADB_ROOT_PASSWORD:
required variable KINO_DB_ROOT_PASS is missing a value:
set KINO_DB_ROOT_PASS in .env (see .env.example)
[ui] start group core -> rc=1
```

## Root cause

`docker-compose.dev.yml` (root, quick-dev stack) requires
`${KINO_DB_ROOT_PASS:?...}` / `${KINO_DB_PASS:?...}` for the MariaDB service.
The repo-root `.env` and `.env.example` carried `KINO_DB_ROOT_PASS` only as a
**commented-out** placeholder, so the compose interpolation aborted with rc=1.
The "Core Containers" group still listed the Quick-Dev DB entry (stack
`quickdev`), so the group Start triggered the failing interpolation.

## Fix

| File | Change |
|---|---|
| `.env.example` | `KINO_DB_ROOT_USER=root` + `KINO_DB_ROOT_PASS=changeme-root-local` uncommented (documented as local-dev default) |
| `.env` | added `KINO_DB_ROOT_USER=root` + `KINO_DB_ROOT_PASS=dev-root-local-change-me` |
| `container_registry.json` | removed `quick-web`, `quick-db`, `quick-pma` (and the monolith `web`) — bulk/group actions no longer touch the quick-dev compose |
| `src/compose_sync.rs` | quickdev bundle removed from drift audit; `IGNORED_SERVICES = ["web"]` |

## Bulk/group action wiring (ContainerControl)

- `transport::compose_files_for(stack)` returns `(files, cwd)`; every compose
  command runs with `cwd = dev_and_test/docker_containers` (or the repo root for
  quickdev) so Docker Compose auto-loads the matching `.env` (project-local).
- Rev. 87 — **explicit env-file wiring**: `transport::compose_argv(files,
  Some(env_file), args)` injects `--env-file <absolute path>` **before** the
  `-f <compose file>` flags; `transport::compose_env_file_for(stack)` maps
  `dev`/`sim`/`apps` → `dev_and_test/docker_containers/.env` and `quickdev` → repo-root
  `.env`. Used by every compose call: `actions::{start,stop,restart}_services`,
  `stack_ops::stop_all`, `logs::build_log_commands` and the `compose_sync`
  drift audit (`docker compose config --services`).
- `actions::start_services` / `stop_services` / `restart_services` derive
  `--profile` flags from the registry (`profile_args`) and pass explicit
  service names (`compose_names`) — bulk, group and per-row actions share the
  same code path.
- With the quick-dev entries gone, `start group core`, `Start Stack`,
  `Stop All` and `Restart Selected` only invoke the `dev` + `apps` stacks, and
  the `:?` interpolation guards of `docker-compose.dev.yml` are satisfied by
  the new root `.env` values anyway.

## Acceptance

```bash
cd dev_and_test/docker_containers && docker compose config -q   # rc=0
cd <repo-root> && docker compose -f docker-compose.dev.yml config -q   # rc=0
```
