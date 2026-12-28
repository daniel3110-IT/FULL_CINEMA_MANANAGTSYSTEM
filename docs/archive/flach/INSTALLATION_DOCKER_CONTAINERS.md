# Installation: Local Docker Dev Stack

Location: `dev_and_test/docker_containers/` inside the project. Services: Apache 2.4 + PHP 8.5
(all required extensions incl. `pdo_mysql`, `ldap`, `intl`), MariaDB 11.4
(auto-import of `app/sql/cinehausdb.sql`), phpMyAdmin (`tools`), OpenLDAP +
phpLDAPadmin (`identity`), Nextcloud (`nextcloud`), Collabora (`office`),
coturn (`talk`). **Since Rev. 49 there is no Mailcow stack anymore** (removed
completely). **n8n is explicitly excluded.**

Rev. 39 adds: one ON/OFF switch per container in the Control Center
(`dev_and_test/tools_dev/stack_registry.json`), explicit networks (`ch_core` internal,
`ch_edge`, `cinehaus_integration`), loopback-only published ports, and the
integration flag file `dev_and_test/docker_containers/integrations.json` (see
`docs/archive/architecture_v2/06_integration_decoupling_rev39.md`).

Rev. 40: `cinehaus_integration` is declared **external** (shared integration
network). `bin/preflight.sh` and the Control Center create it
if missing; `docker compose down` no longer removes it. **Stop all** stops the
simulators first, removes the dev containers of ALL profiles
(`--profile … down --remove-orphans`) and force-removes any leftover project
container by label; named data volumes are kept.

## 0. Hardware requirements (Rev. 47: no limits)

Since **Rev. 47** no service in `dev_and_test/docker_containers/docker-compose.yml`
(old path `dev_and_test/docker_containers/`) has `deploy.resources.limits` (CPU/RAM) — containers
use the host's resources as needed. Planning RAM estimates per service are in
`README.md` and in the Control Center budget guard (`stack_registry.json`).
**There are no AI containers** — AI endpoints are configured dynamically in
the admin panel (section 4 below + `AI_INTEGRATION_GUIDE.md`).

Rev. 39: the Control Center RAM budget bar sums the `ram_mb` of every switched-ON
row and warns/asks before an over-budget start. Rev. 49: Mailcow komplett entfernt.

## 1. Quickstart

```bash
cd dev_and_test/docker_containers
bash bin/preflight.sh       # copies .env + integrations.json, renders LDIF, checks ports
                            # (equivalent manual step: cp .env.example .env)
docker compose up -d --build          # web + db only (core profile)
docker compose --profile tools up -d  # + phpMyAdmin
docker compose --profile identity up -d   # + OpenLDAP/phpLDAPadmin
docker compose --profile nextcloud up -d  # + Nextcloud
```

| Service | URL | Notes |
|---------|-----|-------|
| CINEHAUS app | http://localhost:8081 | `app/` mounted as DocumentRoot |
| REST API | http://localhost:8081/api/ | token from `dev_and_test/docker_containers/.env` |
| phpMyAdmin | http://localhost:8082 | profile `tools` |
| Nextcloud | http://localhost:8080 | profile `nextcloud` |
| phpLDAPadmin | http://localhost:8085 | profile `identity` |
| Payment simulators | http://localhost:8181-8183 | `dev_and_test/simulations/simctl.sh start --alle` |
| Mail simulator | http://localhost:8184 | SMTP 2525 |

## 2. First-boot database

On the very first `up` (empty volume) MariaDB imports, in order:
1. `app/sql/cinehausdb.sql` (schema + static test data, Rev. 39 incl. RBAC,
   `MailOutbox`, offline payment)
2. `dev_and_test/docker_containers/initdb/20_nextcloud_db.sh` (Nextcloud DB + user from `.env`)

> Rev. 40: both init scripts authenticate as `root` with
> `MYSQL_PWD="$MARIADB_ROOT_PASSWORD"` — the MariaDB entrypoint sets the root
> password *before* `/docker-entrypoint-initdb.d` runs, so a passwordless
> `mariadb -u root` fails with ERROR 1045 (the volume then stays initialised
> but empty: `Table 'cinemagsys.Film' doesn't exist`).
> A volume that was initialised by an older revision is repaired without
> deleting data:
>
> ```bash
> bash bin/db-ensure-schema.sh     # idempotent: imports cinehausdb.sql only if `Film` is missing
> ```

 afterwards run the account seeder once:

```bash
docker exec cinehaus-web php cli/seed_all.php                  # baseline demo data
docker exec cinehaus-web php cli/seed_all.php --mit-synthetic  # + 40/module
```

> LDAP bootstrap: `dev_and_test/docker_containers/bin/ldap-render.sh` renders
> `dev_and_test/docker_containers/ldap/templates/*.ldif.tpl` with the passwords from `.env` into
> `dev_and_test/docker_containers/ldap/generated/` (gitignored) — no hardcoded passwords in any
> LDIF (Rev. 39, F-08). Since Rev. 40 that directory is copied **into** the
> `ldap` image (`dev_and_test/docker_containers/ldap/Dockerfile`, `build: ./ldap`) instead of being
> bind-mounted, so osixia's `chown -R openldap:openldap` cannot fail with
> "Read-only file system" / "Operation not permitted" (container exit 1).
> The LDIF is imported on the **first** boot only (empty volume); after an
> `.env` change: `docker compose rm -sf ldap && docker volume rm
> cinehaus-dev_ldap_data cinehaus-dev_ldap_config && docker compose up -d ldap`.
>
> A stale (partially initialised) volume makes the container `unhealthy`
> (healthcheck base search returns 32). Rev. 40 wraps the reset in one command:
>
> ```bash
> bash bin/ldap-reset.sh --yes   # removes both LDAP volumes (demo data only)
> ```

## 3. Secrets policy (binding)

- Secrets live ONLY in `dev_and_test/docker_containers/.env` (compose `env_file`) – project-local.
- Never add them to `/etc/environment`, `~/.profile` or `~/.bashrc`.
- `dev_and_test/docker_containers/.env` must be gitignored (add to root `.gitignore`:
  `dev_and_test/docker_containers/.env`).

## 4. AI & image endpoints (configured in the admin panel, Rev. 35)

There is **no AI container** in this stack. `extra_hosts:
host.docker.internal:host-gateway` is set on `web` and `nextcloud`, so host
services are reachable from inside containers. Configure the endpoints under
**Verwaltung → KI** after the first start:

1. **LLM (chat/concierge):** provider type *lokal / extern / cloud* + base URL
   (e.g. `http://host.docker.internal:1234/v1` for LM Studio or
   `http://host.docker.internal:11434/v1` for Ollama running **on the host**,
   or any external/cloud OpenAI-compatible URL) + optional API key
   (stored encrypted). Test with „Endpoint jetzt prüfen".
2. **Bildgenerierung (ComfyUI/A1111):** provider + URL + optional encrypted
   key; test with „Verbindung testen". Without a reachable generator the app
   falls back to SVG placeholders automatically.

`.env` variables (`KINO_LLM_*`, `KINO_IMG_*`) act only as **fallback** when
the admin panel has no value yet. Full step-by-step:
`docs/archive/flach/AI_INTEGRATION_GUIDE.md`.

## 5. Multi-developer on one notebook

- Shared stack is fine; for parallel feature branches use
  `COMPOSE_PROJECT_NAME=cinehaus-dev2 docker compose up -d` and shift the
  published ports in an override file.
- Tear down with `docker compose down` (keeps data) or
  `docker compose down -v` (wipes DB – re-import happens on next up).

## 6. Common operations

```bash
docker compose logs -f web            # live Apache/PHP logs (vhost = stdout, Rev. 39)
docker exec -it cinehaus-db mariadb -u root -p cinemagsys   # interactive SQL
bash bin/db-ensure-schema.sh          # Rev. 40: import cinehausdb.sql if `Film` is missing
docker compose restart web            # after PHP changes (mount = no rebuild)
docker compose build web --no-cache   # after Dockerfile changes
bash bin/ldap-render.sh               # re-render LDIF after .env changes
docker exec cinehaus-web php cli/mail_queue.php --status   # MailOutbox gauge
docker exec cinehaus-web php cli/iam_sync.php --pull       # LDAP → RBAC
```
