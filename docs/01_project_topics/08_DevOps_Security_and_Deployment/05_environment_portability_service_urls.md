# 05 · Environment Portability — Service URLs & Path Rules (Rev. 90)

Status: **implemented (Dev/Test)** · Date: 2026-12-24 · Scope: code, config, Docker, docs

## 1. Rule set

1. **No machine-specific filesystem paths** anywhere in source code, configuration
   files, Docker setups, scripts or documentation. No `/home/...` prefixes; the
   project root folder name `FULL_CINEMA_MANANAGTSYSTEM` is the only constant.
   Reference files relative to the project root (e.g. `docs/01_project_topics/...`
   or `./docs/...`).
2. **No hardcoded service endpoints.** Every environment-specific URL/port is
   loaded from `.env` / runtime configuration (`CINEHAUS_URL_*`) so Dev, Test
   and Prod run the same code.
3. Dev defaults are the local loopback ports; override per environment in `.env`.

## 2. Environment variables (`CINEHAUS_URL_*`)

| Variable | Dev default | Service |
|---|---|---|
| `CINEHAUS_URL_CINEMA_WEBSITE` | `http://localhost:8081` | Cinema Website (app-mode `public`) |
| `CINEHAUS_URL_MANAGEMENT_CENTER` | `http://localhost:8098` | Management Center (app-mode `admin`) |
| `CINEHAUS_URL_POS_KIOSK` | `http://localhost:8099` | POS Kiosk (app-mode `pos`) |
| `CINEHAUS_URL_CONTROL_CENTER` | `http://localhost:8100` | CinemaControlSystem Center (app-mode `control`) |
| `CINEHAUS_URL_NEXTCLOUD` | `http://localhost:8080` | Nextcloud 35 groupware |
| `CINEHAUS_URL_DOLIBARR` | `http://localhost:8092` | Dolibarr ERP/CRM |
| `CINEHAUS_URL_INVOICE_NINJA` | `http://localhost:8093` | Invoice Ninja |

Values are absolute base URLs **without trailing slash**.

## 3. Resolution chain

```
.env (CINEHAUS_URL_*)              <- app/config.php '.env' loader (getenv)
  -> app/config.php ['urls'][...]  <- env value or Dev default
    -> service_url('<key>')        <- app/includes/service_urls.php
      -> consumer (views, includes, launcher, SSO hand-off URLs)
```

- `service_url('<key>')` returns the base URL without trailing slash; unknown
  keys fall back to the optional `$default` argument.
- Nextcloud precedence stays: DB `Konfiguration.nextcloud_url` (admin-editable)
  -> env `CINEHAUS_URL_NEXTCLOUD` -> Dev default.

## 4. Wiring

### Application
| File | Role |
|---|---|
| `app/config.php` | `urls` map from `CINEHAUS_URL_*` env vars (Dev defaults inline) |
| `app/includes/service_urls.php` | `service_urls()` / `service_url($key)` helper |
| `app/includes/header.php` | Management Center button, CinemaControlSystem Center top bar, "Back to Cinema Website" (SSO hand-off preserved) |
| `app/includes/service_launcher.php` | unified app launcher cards |
| `app/includes/admin_panel_shell.php` | panel back-link -> Cinema Website |
| `app/includes/sso_bridge.php` | Nextcloud hand-off/logout base URL default |
| `app/includes/externe_portale.php` | Nextcloud portal base URL default |
| `app/views/my_account.php` | "Mein Konto" back-link |
| `app/views/admin_sim_containers.php` | CinemaControlSystem Center deep-link |
| `app/views/admin_nextcloud.php` | Nextcloud base-URL field default |
| `app/views/admin_sso.php` | redirect-URI placeholder |

### Docker dev stack
- `dev_and_test/docker_containers/docker-compose.yml`: the five split-stack
  containers (core-api, public-web, admin-suite, pos-kiosk, cinema-control)
  receive the `CINEHAUS_URL_*` variables via the shared `x-app-env` anchor
  (`${VAR:-dev-default}` interpolation); Invoice Ninja `APP_URL` uses
  `${CINEHAUS_URL_INVOICE_NINJA:-http://localhost:8093}`.
- `dev_and_test/docker_containers/.env.example`: template block for overrides.

### Templates
- Root `.env.example`: the same `CINEHAUS_URL_*` block.

## 5. Filesystem path audit (2026-12-24, Rev. 90)

| Check | Result |
|---|---|
| repo grep `/home/`, `Schreibtisch`, `01ProgrammierungDaten` (code/config/docs) | 0 active hits (only 2 historical archive notes + 1 gitignored Rust build artifact) |
| volumes in `dev_and_test/docker_containers/docker-compose.yml` | relative (`../../app`, `./apache/...`) — resolve from any workspace root |
| DB/secret config | `.env` only (no secrets in code) |

## 6. Verification

```bash
# host with PHP:
php -l app/config.php app/includes/service_urls.php app/includes/service_launcher.php \
       app/includes/header.php app/includes/admin_panel_shell.php \
       app/includes/sso_bridge.php app/includes/externe_portale.php \
       app/views/my_account.php app/views/admin_sim_containers.php \
       app/views/admin_nextcloud.php app/views/admin_sso.php
bash dev_and_test/tests/quality_gate.sh
python3 dev_and_test/tools_dev/code_audit.py     # must exit 0
# env override smoke (should print the override URL):
CINEHAUS_URL_CINEMA_WEBSITE=https://cinema.example.test \
  php -r 'require "app/includes/service_urls.php"; echo service_url("cinema_website"), PHP_EOL;'
# docker stack (run from dev_and_test/docker_containers):
docker compose config -q
```

Notes: `php -l` and Docker were unavailable in the AI workstation shell —
verified via `code_audit.py` (exit 0) plus a state-machine brace/paren/bracket
balance check over all touched files (all OK).
