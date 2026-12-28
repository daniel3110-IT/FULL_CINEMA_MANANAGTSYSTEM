# dev_and_test/docker_containers — Dev/Test Docker stack

Compose project `cinehaus-dev` (`docker-compose.yml`). **Dev/Test only.**

> **Renamed (Rev. 87):** this directory is the renamed `dev_and_test/docker_dev`
> folder; every reference (code, scripts, compose, config, docs) was updated
> repo-wide (186 files, 0 leftovers — see
> `docs/project/topics/00_OPEN_TOPICS/Rev87_Remediation/08_directory_rename_docker_containers.md`).
> **Host step once after the rename:** existing containers still carry the old
> absolute bind-mount paths — recreate the stack from here:
> `bash dev_and_test/docker_containers/bin/stack.sh start`
> (or plain `docker compose up -d --build` — the stack `.env` presets
> `COMPOSE_PROFILES=sso,nextcloud,erp`, Rev. 94).

## All-in-one stack manager — `bin/stack.sh` (Rev. 87)

Resolves the compose directory from its own location (`BASH_SOURCE[0]`), so it
works from any working directory — including after repository moves or folder
renames.

```bash
bash dev_and_test/docker_containers/bin/stack.sh start    # cleanup + LDIF render + up -d --build + status + HTTP checks
bash dev_and_test/docker_containers/bin/stack.sh stop     # containers + networks down (volumes KEPT)
bash dev_and_test/docker_containers/bin/stack.sh clean    # FULL RESET incl. volumes (DESTRUCTIVE)
bash dev_and_test/docker_containers/bin/stack.sh status   # docker compose ps (read-only)
bash dev_and_test/docker_containers/bin/stack.sh help     # usage
```

`start` performs, in order:

1. **Legacy cleanup** — removes orphaned `cinehaus-apps` project containers via
   a temporary empty compose file (`docker compose -p cinehaus-apps -f <tmp>
   down --remove-orphans`) and stops a running legacy monolith `web`
   (`docker compose --profile legacy-web stop web`).
2. **Preflight** — `bash bin/preflight.sh` (renders the LDAP bootstrap LDIFs
   needed by the `ldap` build; checks required `.env` keys).
3. **Start / rebuild** — `docker compose --profile sso --profile nextcloud --profile erp up -d --build`
   (Rev. 94: Nextcloud :8080 + ERP stack :8092/:8093 are part of the start).
4. **Status** — `docker compose ps`.
5. **HTTP checks** — `curl -sI … | head -1` against
   `http://localhost:8081/`, `:8098/`, `:8099/`, `:8100/`,
   `http://localhost:9000/-/health/live/`, `:8080/status.php`, `:8092/` (Dolibarr)
   and `:8093/` (Invoice Ninja).

`stop` = `docker compose --profile "*" down --remove-orphans` (volumes kept).
`clean` = the same with `-v` (wipes `db_data`, `ldap_data`, `authentik_db_data`, …).

## ERP quick fix — Dolibarr :8092 / Invoice Ninja :8093 (Rev. 94)

If the browser shows `ERR_CONNECTION_REFUSED` on :8092 / :8093 after a start:

```bash
bash dev_and_test/docker_containers/bin/erp-doctor.sh
```

The script ensures `COMPOSE_PROFILES=sso,nextcloud,erp` in `.env`, starts
`erp-db` (waits until healthy), then `dolibarr` + `invoice-ninja`, probes
`http://localhost:8092/` and `:8093/`, prints an OK/FAIL summary and — on
failure — the last log lines of the three containers.

**Cinema ContainerControl:** the global **Start Stack** button sends ONE
`docker compose up -d --build` for all switched-on services. **Rev. 94:**
if that combined call fails, the action now automatically retries **every
service isolated** (`[stack] <id>: started (isolated)` / `FAILED`) — one broken
service can no longer block the others (Dolibarr / Invoice Ninja start
regardless). Dependencies are auto-implied: a switched-ON service also pulls
its dependency chain (`dolibarr` ON → `erp-db` starts even when its own
switch is off).

> After pulling this revision, rebuild the GUI binary once:
> `cd dev_and_test/cinema_containercontrol && cargo build --release`
> (or `cargo run --release`).

Single-service start stays available too: row **Dolibarr ERP/CRM → Start** /
**Invoice Ninja → Start** — the per-service action passes `--profile erp`
and compose starts `erp-db` automatically (depends_on).

Pure compose (works in terminal / Git-Bash / PowerShell / cmd):

```bash
cd dev_and_test/docker_containers
docker compose --profile erp up -d erp-db dolibarr invoice-ninja
```

## Default stack (no profile)

`db` · `ldap` · `core-api` (:8097) · `public-web` (:8081) · `admin-suite` (:8098) ·
`pos-kiosk` (:8099) · `cinema-control` (:8100); with `--profile sso`:
`authentik-db` · `authentik-redis` · `authentik-server` · `authentik-worker` (:9000).

**Rev. 94 — default profiles for manual commands:** `dev_and_test/docker_containers/.env`
sets `COMPOSE_PROFILES=sso,nextcloud,erp`. A plain `docker compose up -d --build`
(terminal, PowerShell or cmd) therefore starts the COMPLETE stack:

| Profile | Services | Endpoint |
|---|---|---|
| `sso` | authentik-server/-worker/-db/-redis | :9000 |
| `nextcloud` | nextcloud + nextcloud-db + redis | :8080 |
| `erp` | erp-db · **dolibarr** · **invoice-ninja** | :8092 · :8093 |
| `talk` (Rev. 106) | **talk-turn** (coturn for Nextcloud Talk) | :3478 |

Rev. 106e: Matrix chat was removed again (currently not needed) — registry,
compose services, Authentik blueprint 05 and the portal chat UI are gone.
Nextcloud Talk TURN stays:

```bash
docker compose --profile talk up -d talk-turn
```

Cinema ContainerControl starts the same set: every service whose switch is ON
(`erp-db`, `dolibarr`, `invoice-ninja` are `default_on: true` in
`container_registry.json`) with the `--profile` flag derived per service.

The legacy monolith `web` is gated behind `--profile legacy-web` (off by
default — :8081 belongs exclusively to `public-web`).

## Related

- Lifecycle contract: `docs/architecture/guidelines/DOCKER_STACK_LIFECYCLE.md`
- Preflight: `bin/preflight.sh` · LDIF render: `bin/ldap-render.sh`
- Rev. 87 remediation notes: `docs/project/topics/00_OPEN_TOPICS/Rev87_Remediation/`
