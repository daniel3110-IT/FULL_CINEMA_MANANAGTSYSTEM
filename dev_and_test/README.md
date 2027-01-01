# dev_and_test — Centralized Development & Test Assets (Rev. 46)

> **Scope:** everything in this directory is **non-production** tooling, mocks,
> seeders, fixtures and dev infrastructure. PROD is only `app/` + root
> `docker-compose.yml` + `Dockerfile` (see
> `docs/guides/03_guides/SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md`).
> Consolidated 16.12.2026 (Phase 03 of `finel_prozese_plaung/`).

## Layout

```
dev_and_test/
├── bin/demo.sh            one-command demo-data lifecycle (import | reset | seed | status)
├── credentials/           canonical dev/test credentials (Rev. 60C): 01_ldap_accounts · 02_app_accounts ·
│                          03_rbac_matrix · 04_seed_data · 05_pos_simulation · credentials.json · env_test.example
├── tests/                 smoke.sh, e2e_*.sh, api_smoke.php, Python tests/seeders, rbac_matrix.csv
├── simulations/           4 Python mock servers (paypal, stripe, credit_card, mail) + simctl.sh
│                          + pos_terminal_state.json (POS card-terminal simulation, Rev. 60A/60C)
│                          + services/pos_payment_simulator (Rev. 61, :9090)
├── services/sim_base/     shared base image for the 33-container simulator fleet (Rev. 71/85)
├── docker_containers/            dev Docker stack (compose project `cinehaus-dev`, 20 services + profiles,
│                          docker-compose.apps.yml (5 containers), docker-compose.sim.yml (33 sims),
│                          label overlays, bin/preflight.sh · ldap-render.sh · nc-provision.sh … · LDIF templates)
├── cinema_containercontrol/  standalone ContainerControl GUI (Rev. 85, registry v2 = 63 targets)
└── tools_dev/             legacy Control Center shim, docker_proxy.py, stack_model/executor, code_audit.py,
                           seed_infra.sh, install_lamp_ubuntu.sh, TOOLS_GUIDE.md
```

### Canonical paths only (Rev. 46)

All dev/test assets live **exclusively** under `dev_and_test/`. The former root
compatibility symlinks (`tests`, `simulations`, `tools`, `docker/dev`) were
**removed** (Rev. 46, `requirement_dev_test_consolidation.md` FR-1/FR-3):

| Canonical path | Content |
|---|---|
| `dev_and_test/credentials` | Canonical dev/test credentials (Rev. 60C): modular Markdown + machine-readable `credentials.json` + `env_test.example` (fictional data only) |
| `dev_and_test/tests` | `smoke.sh`, `e2e_*`, `api_smoke.php`, Python tests/seeders, `rbac_matrix.csv` |
| `dev_and_test/simulations` | 4 Python mock servers + `simctl.sh` + `pos_terminal_state.json` (POS card-terminal simulation) |
| `dev_and_test/tools_dev` | Control Center GUI, `docker_proxy.py`, stack model/executor, `code_audit.py`, `seed_infra.sh` |
| `dev_and_test/docker_containers` | dev Docker stack (compose project `cinehaus-dev`) |

**Why the depth stays 2:** `docker_containers/bin/*.sh` compute the repo root as
`$DEV_DIR/../..`, and `app/includes/integrations.php` reads
`../../dev_and_test/docker_containers/integrations.json` (legacy `docker/dev` path kept
only as a fallback candidate) — `dev_and_test/docker_containers` lives at depth 2, so
both resolve to the repo root without any symlink.

## Workflows

### Start the dev stack (Docker required)

```bash
bash dev_and_test/docker_containers/bin/preflight.sh        # .env + integrations.json + LDIF render + ports
cd dev_and_test/docker_containers && docker compose up -d --build
# web http://localhost:8081 · phpMyAdmin 8082 (profile tools) · Nextcloud 8080 (profile nextcloud)
# ldap/lam (profile identity, lam :8085) · collabora (profile office) · coturn (profile talk)
python3 dev_and_test/tools_dev/cinehaus_control_gui.py   # optional Control Center
```

### LDAP SSO bridge (Rev. 72)

- Enable: `"sso": true` in `dev_and_test/docker_containers/integrations.json`
  (the Control Center panel "SSO & Externe Services" toggles this flag) **and**
  set `CINEHAUS_SSO_SECRET` (≥ 16 chars) in `dev_and_test/docker_containers/.env`;
  optional `CINEHAUS_SSO_HANDOFF_URL` (Nextcloud consumer URL) and
  `CINEHAUS_SSO_TTL` (30–600 s, default 120).
- Endpoints: `index.php?seite=sso&aktion=status|token|weiter|einloesen|logout`
  (contract documented in `app/includes/sso_bridge.php`).

### Authentik SSO (Rev. 82, profile `sso`, default OFF)

Central Open-Source SSO IdP (OIDC) — server + worker + dedicated PostgreSQL + Redis.

```bash
bash dev_and_test/docker_containers/bin/authentik-provision.sh   # generates secrets + starts sso + ldap
# Authentik UI/API: http://localhost:9000   (admin e-mail: AUTHENTIK_BOOTSTRAP_EMAIL)
```

- **Zero-touch provisioning:** blueprints in `dev_and_test/docker_containers/authentik/blueprints/`
  are mounted at `/blueprints:ro` and auto-applied (LDAP user source + OIDC providers for
  CINEHAUS and Nextcloud).
- **CINEHAUS login:** enable in `Admin-Interface → SSO / Authentik` (`sso.manage`, mgmt-only);
  optional auto-redirect (else a "Sign in with SSO" button on `?seite=login`); `?local=1`
  always keeps the local/LDAP login reachable.
- **Nextcloud:** `bin/nc-provision.sh` configures the `user_oidc` app when Authentik runs.
- **Single logout:** the logout button ends the shared Authentik session
  (`end_session_endpoint`).
- Plan + acceptance criteria: `docs/project/topics/00_OPEN_TOPICS/SSO_AUTHENTIK_INTEGRATION_PLAN.md`.

### Demo-data lifecycle (one command)

```bash
bash dev_and_test/bin/demo.sh status                 # container health + table/user/film counters
bash dev_and_test/bin/demo.sh import                 # idempotent schema + static seeds (cinehausdb.sql)
bash dev_and_test/bin/demo.sh seed                   # php cli/seed_all.php inside cinehaus-web
bash dev_and_test/bin/demo.sh seed --mit-synthetic   # + synthetic band;  --benutzer=45 / --ohne=news,films
bash dev_and_test/bin/demo.sh reset --yes            # WIPE dev DB (DROP+CREATE) and re-import
```

**PROD guard:** `demo.sh` only addresses the container `cinehaus-db` and aborts
unless its compose project label is `cinehaus-dev` and its DB is `cinemagsys`.
The production stack (`cinehaus-prod`, port 8090) is never touched.

### Tests & gates (from the repo root)

```bash
bash dev_and_test/tests/smoke.sh http://localhost:8081   # baseline 33 OK curl-only (47/49 with DB client)
bash dev_and_test/tests/e2e_core_only.sh                 # core-only gate S0 (all integrations OFF)
bash dev_and_test/tests/e2e_rbac.sh                      # RBAC matrix (rbac_matrix.csv next to the script)
python3 dev_and_test/tools_dev/code_audit.py             # static style/secret gate — must exit 0
python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'
```

### Payment & mail simulators (ephemeral; Docker)

```bash
bash dev_and_test/simulations/simctl.sh start --alle   # paypal:8181 stripe:8182 credit_card:8183 mail:8184 (SMTP 2525)
bash dev_and_test/simulations/simctl.sh status | logs <svc> | stop --alle | clean

# Simulator fleet (33 stdlib sims, profile sim; ports 127.0.0.1:9001–9033)
docker compose -f dev_and_test/docker_containers/docker-compose.sim.yml --profile sim up -d
# Standalone ContainerControl GUI (registry v2) — Python/CustomTkinter edition (Rev. 86-py)
# easiest start: launcher auto-selects system Python → user-site → .venv (see its README)
bash dev_and_test/cinema_containercontrol_py/run.sh
# legacy CLI shim (same contract, forwards to the Python package):
python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check
```

**Resolved (2026-12-25, Deepdrift report 04, B-01):** the `pos-simulator` service in
`docker_containers/docker-compose.yml` now builds from `../simulations/services/pos_payment_simulator`
(the former stale `../services/pos_payment_simulator` context is gone).

## Rules

- Never copy credentials into this directory — secrets live in `.env` files only
  (`dev_and_test/docker_containers/.env`, root `.env`).
- Test/demo data (fixed ID bands, fictional) may be regenerated at any time from
  `app/sql/cinehausdb.sql` + `dev_and_test/tes_seed/seed_*.php`.
- Fixtures/mocks found during future scans belong here, not in `app/`.
- Sensitive leftovers/backups (e.g. `backupdata_notauch/`) are gitignored
  (Rev. 83) and must be erased with `dev_and_test/tools_dev/secure_erase.sh`
  (dry-run first — see `tools_dev/TOOLS_GUIDE.md` §5).

## Credentials (Rev. 60C)

- Canonical dev/test credentials: [`credentials/00_README.md`](credentials/00_README.md)
  (import contract, append rule, production boundary). Root `test_credentials.md` is a pointer.
- Scripts/containers import the machine-readable file only:

```python
import json
creds = json.load(open("dev_and_test/credentials/credentials.json", encoding="utf-8"))
```

- POS payment simulation (Bar & Karte): `dev_and_test/simulations/pos_terminal_state.json`
  (`{"karte":"ok|reject|timeout","bar":"ok|reject"}`) — toggled by the Control Center GUI
  (`--set-pos-karte <outcome>` · `--set-pos-bar <outcome>`) and read by
  `app/includes/pos_payment.php` (Dev/Test only).
