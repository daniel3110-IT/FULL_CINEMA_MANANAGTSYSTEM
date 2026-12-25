# Docker Stack Lifecycle Rules (Strict)

> Governing contract for the local Dev/Test stack. Applies to every AI agent and
> human operator. Scope: Dev/Test only (AGENTS.md §2e) — production is AI-free.

## 0. Dynamic workspace — no hardcoded machine paths (Rev. 87)

- **Never** write absolute local paths (e.g. `/home/<user>/…`, `C:\…`) into
  source code, Dockerfiles, scripts, configs or docs. Resolve dynamically:
  relative paths, `git rev-parse --show-toplevel`, `Path(__file__).resolve()…`,
  `CARGO_MANIFEST_DIR`, `$PROJECT_ROOT`, or placeholders (`__PROJECT_ROOT__` in
  the LAMP vhost template).
- Only the root folder names are constant across machines:
  `FULL_CINEMA_MANANAGTSYSTEM` (this repo) and `AI_PROJECT_TEMPLATES` (template
  library). Locate them dynamically in shells (`pwd`, `git rev-parse
  --show-toplevel`, folder-name search).
- Docs use `$PROJECT_ROOT` (= repo root) and `$WORKSPACE` (= parent folder).

## 1. Single working directory

Always run stack commands from the compose project directory:

```
$PROJECT_ROOT/dev_and_test/docker_containers
```

(compose project `cinehaus-dev`; the 5 apps-split services are part of
`docker-compose.yml`; the legacy monolith `web` sits behind `--profile legacy-web`).

`docker ps` / `docker compose ps` are **read-only status checks only**.
Never manage (create/stop/remove/rm) containers with `docker ps`/`docker rm`/
`docker stop` — every mutation goes through `docker compose`.

## 2. The five lifecycle commands

| Purpose | Command (from `dev_and_test/docker_containers`) |
|---|---|
| **Start / Rebuild Stack** | `docker compose --profile sso up -d --build` |
| **Stop Stack (keep containers)** | `docker compose --profile sso stop` |
| **Stop & Delete Stack (remove containers & networks, keep DB volumes)** | `docker compose --profile sso down --remove-orphans` |
| **Full Reset / Wipe Stack (remove containers, networks AND volumes)** | `docker compose --profile sso down -v --remove-orphans` |
| **Check Status (read-only)** | `docker compose ps` |

## 3. Notes

- The `sso` profile is always included (`--profile sso`) so Authentik
  (server + worker + db + redis) follows the same lifecycle.
- `down -v` is destructive (wipes `db_data`, `ldap_data`, `nextcloud_data`,
  `authentik_db_data`, …) — Dev/Test only; never on production.
- Default stack (no profile): `db`, `ldap` + the 5 apps split (`core-api` :8097 ·
  `public-web` :8081 · `admin-suite` :8098 · `pos-kiosk` :8099 ·
  `cinema-control` :8100) — all part of `docker-compose.yml`; `--profile sso`
  adds the 4 Authentik services.
- The legacy monolith `web` is gated behind `--profile legacy-web` (off by
  default) — never run it together with `public-web` (:8081 collision).
- The legacy quick-dev bundle (repo-root `docker-compose.dev.yml`, project
  `cinehaus-quickdev`) is obsolete; shut it down with compose if it is ever
  left running — not with `docker rm`.
- All-in-one helper: `bin/stack.sh start|stop|clean|status`
  (`dev_and_test/docker_containers/README.md`) — `start` also performs the
  legacy cleanup (`cinehaus-apps` orphans + `legacy-web` stop), preflight,
  status and HTTP checks (:8081 :8098 :8099 :8100 :9000/-/health/live/).
- **Rev. 87 rename:** the directory is `dev_and_test/docker_containers`
  (previously `docker_dev`); all references were updated repo-wide. After the
  rename, existing containers hold the old absolute bind-mount paths — recreate
  once with `bash dev_and_test/docker_containers/bin/stack.sh start`.
- Legacy Python GUI archive `legacy_python/` was deleted in Rev. 87 — the Rust
  GUI is the only implementation (see Rev87 topic `09_dynamic_paths_and_legacy_python_removal.md`).
- `preflight.sh` (read-only checks) stays valid: `bash bin/preflight.sh`.
