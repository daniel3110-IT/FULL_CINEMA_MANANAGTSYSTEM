# dev_and_test/docker_containers — Dev/Test Docker stack

Compose project `cinehaus-dev` (`docker-compose.yml`). **Dev/Test only.**

> **Renamed (Rev. 87):** this directory is the renamed `dev_and_test/docker_dev`
> folder; every reference (code, scripts, compose, config, docs) was updated
> repo-wide (186 files, 0 leftovers — see
> `docs/01_project_topics/00_OPEN_TOPICS/Rev87_Remediation/08_directory_rename_docker_containers.md`).
> **Host step once after the rename:** existing containers still carry the old
> absolute bind-mount paths — recreate the stack from here:
> `bash dev_and_test/docker_containers/bin/stack.sh start`
> (or `docker compose --profile sso up -d --build`).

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
3. **Start / rebuild** — `docker compose --profile sso up -d --build`.
4. **Status** — `docker compose ps`.
5. **HTTP checks** — `curl -sI … | head -1` against
   `http://localhost:8081/`, `:8098/`, `:8099/`, `:8100/` and
   `http://localhost:9000/-/health/live/`.

`stop` = `docker compose --profile "*" down --remove-orphans` (volumes kept).
`clean` = the same with `-v` (wipes `db_data`, `ldap_data`, `authentik_db_data`, …).

## Default stack (no profile)

`db` · `ldap` · `core-api` (:8097) · `public-web` (:8081) · `admin-suite` (:8098) ·
`pos-kiosk` (:8099) · `cinema-control` (:8100); with `--profile sso`:
`authentik-db` · `authentik-redis` · `authentik-server` · `authentik-worker` (:9000).

The legacy monolith `web` is gated behind `--profile legacy-web` (off by
default — :8081 belongs exclusively to `public-web`).

## Related

- Lifecycle contract: `docs/guidelines/DOCKER_STACK_LIFECYCLE.md`
- Preflight: `bin/preflight.sh` · LDIF render: `bin/ldap-render.sh`
- Rev. 87 remediation notes: `docs/01_project_topics/00_OPEN_TOPICS/Rev87_Remediation/`
