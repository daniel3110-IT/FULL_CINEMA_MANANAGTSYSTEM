# GUIDE — Independent group starts (Core / Management / Simulation)

How the CINEHAUS dev stack splits into **three independently startable groups**
— exactly like the ContainerControl GUI (`dev_and_test/cinema_containercontrol_py`)
handles them — and how to start/stop each group from the command line.

**Dev/Test only** (AGENTS.md §2e). Registry: `dev_and_test/cinema_containercontrol_py/container_registry.json`
(registry v2, 34 services: 7 Core · 17 Management · 10 Simulation bundles).

## 1. The three groups and their gating

| Group | # | Gating | Services |
|---|---|---|---|
| **Core** | 7 | `profile: null` + `core_preset: true` → starts **without any profile** | db · core-api :8097 · public-web :8081 · admin-suite :8098 (registry id `management`) · pos-kiosk :8099 · cinema-control :8100 · kiosk-display :8101 |
| **Management** | 17 | profile-gated (only started when its profile is enabled / the service is switched ON) | `sso`: authentik-server/-worker/-db/-redis · `nextcloud`: nextcloud, nextcloud-db, redis · `erp`: erp-db, dolibarr, invoice-ninja · `identity`: ldap, lam · `office`: collabora · `tools`: phpmyadmin · `mail`: stalwart-mail · `talk`: talk-turn · `sim-bus`: mqtt |
| **Simulation** | 10 | `profile: sim`, `stack: sim`, **no dependencies** | sim-bundle-hardware · -pos · -gate · -chaos · -foyer · -a11y · -data · -transit · -payment · -mail (file `docker-compose.sim-bundles.yml`) |

**Why a Core start never pulls Management/Simulation:** `core/actions.py::profile_args()`
derives the `--profile` flags *only from the selected services*. Core services carry
`profile=None` → a Core start emits zero `--profile` flags → LDAP/Authentik/Nextcloud/
Mail/ERP can never be dragged in.

## 2. Dependency handling (automatic, within groups)

`core/state_model.py::effective()` auto-implies dependencies: a switched-ON service also
brings its dependency chain. Compose `depends_on` does the same at container level.

| Dependent | Requires |
|---|---|
| dolibarr · invoice-ninja | erp-db |
| nextcloud | nextcloud-db · redis |
| collabora | nextcloud |
| lam | ldap |
| authentik-server/-worker | authentik-db · authentik-redis |
| phpmyadmin | db (Core — the only cross-group dependency, pulled automatically) |
| Simulation bundles | none — fully independent of Core and Management |

## 3. Start commands (from `dev_and_test/docker_containers`)

All commands run in `dev_and_test/docker_containers/` (the `.env` there is gitignored and
sets `COMPOSE_PROFILES=sso,nextcloud,erp,mail` for the plain `up`).

### Core only (7 services, no profiles, no Management, no Simulation)

```bash
cd dev_and_test/docker_containers
docker compose up -d --build db core-api public-web admin-suite pos-kiosk cinema-control kiosk-display
```

### Management — one profile at a time (independent of Core and Simulation)

```bash
docker compose --profile sso up -d        # Authentik (4 containers, :9000)
docker compose --profile nextcloud up -d  # Nextcloud :8080 + DB + Redis
docker compose --profile erp up -d        # erp-db + Dolibarr :8092 + Invoice Ninja :8093
docker compose --profile identity up -d   # LAM :8085 (+ ldap via depends_on)
docker compose --profile office up -d     # Collabora (internal)
docker compose --profile tools up -d      # phpMyAdmin :8082 (pulls db)
docker compose --profile mail up -d       # Stalwart Mail :8091
docker compose --profile talk up -d       # talk-turn (coturn, udp 3478)
docker compose --profile sim-bus up -d    # mqtt ws :8096
```

### Simulation only (10 bundles, no Core/Management needed)

```bash
# The bundles join the external integration network; create it once if missing:
docker network create cinemagsys_integration 2>/dev/null || true

docker compose --profile sim up -d
# equivalent direct file variant (documented in the compose file header):
# docker compose -f docker-compose.sim-bundles.yml --profile sim up -d
```

### Everything (convenience)

```bash
bash dev_and_test/docker_containers/bin/stack.sh start          # core + sso/nextcloud/erp/mail + bootstrap
docker compose --profile "*" up -d --build                      # ALL profiles (Compose ≥ 2.20 wildcard)
```

## 4. Stop commands

```bash
docker compose stop db core-api public-web admin-suite pos-kiosk cinema-control kiosk-display  # Core only
docker compose --profile sso stop          # one Management profile
docker compose --profile sim stop          # Simulation bundles only
bash dev_and_test/docker_containers/bin/stack.sh stop    # ALL profiles down (volumes kept)
bash dev_and_test/docker_containers/bin/stack.sh clean   # + volumes (DESTRUCTIVE)
```

## 5. ContainerControl GUI behaviour (`dev_and_test/cinema_containercontrol_py`)

| Control | Effect |
|---|---|
| Presets `Full` / `Core Only` / `Custom` | `Core Only` sets `switches.json` to exactly the 7 `core_preset` ids (`StateModel.core_ids()`); `Full` switches everything on |
| Group headers (Core · Management · Simulation & Test) | each group has its own **Start/Stop** (`stack_ops.group_action()` → `effective_in_group(gid)`), subgroups collapse independently |
| Service row ON/OFF switch | applies on the next **Start Stack**; persisted in `~/.config/cinema-containercontrol/switches.json` |
| **Start Stack** | `stack_ops.start_stack()` → `StateModel.plan()` → starts exactly the *effective* services (switched ON + auto-implied dependencies), profiles derived per service |
| **Stop All** | `stack_ops.stop_all()` — down every dev project + host simulators (confirmation dialog) |

Mechanics: `core/paths.py::dev_compose_files()` merges `docker-compose.yml` +
`docker-compose.labels.yml` + `docker-compose.sim-bundles.yml` + `docker-compose.sim.labels.yml`
(existing files only), so Simulation bundles start through the same compose call with
`--profile sim`. `actions.ensure_network()` creates `cinemagsys_integration` on demand.

## 6. Notes & troubleshooting

- `docker compose up -d` **without service names** starts Core + whatever `COMPOSE_PROFILES`
  enables. **With explicit service names only those services (+ dependencies) start** —
  this is what the independent group commands above rely on.
- `phpmyadmin` (profile `tools`) depends on Core `db` → Compose pulls `db` automatically.
- Simulation bundles require the external network `cinemagsys_integration`
  (`docker network create cinemagsys_integration`); the GUI does this automatically.
- Port overview: `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` §2.1 · `DOCKER_AND_INFRASTRUCTURE.md`.
- Verify registry/state logic headless:

```bash
cd dev_and_test/cinema_containercontrol_py
python3 -m unittest discover -s tests -p 'test_*.py' -v
```
