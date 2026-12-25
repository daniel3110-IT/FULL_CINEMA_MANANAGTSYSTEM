# Rev. 90 — Environment Portability & Service URL Configuration (Execution Plan)

Status: **implemented (Dev/Test)** · Date: 2026-12-24 · Scope: Dev/Test only (AGENTS.md §2e)

Follow-up to Rev. 89: removes the remaining hardcoded loopback service URLs
from application code and wires every split-stack / connected-service endpoint
through `.env` (`CINEHAUS_URL_*`) so Dev, Test and Prod run the same code.

## 1. Topic index

| # | File | Topic |
|---|---|---|
| 01 | [`../../08_DevOps_Security_and_Deployment/05_environment_portability_service_urls.md`](../../08_DevOps_Security_and_Deployment/05_environment_portability_service_urls.md) | reference: URL matrix, resolution chain, wiring, path audit, verification |

## 2. Slices

| # | Slice | Result |
|---|---|---|
| S1 | `app/config.php` `urls` map + `app/includes/service_urls.php` helper (`service_url()`) | done |
| S2 | Consumers switched to `service_url()`: `header.php`, `service_launcher.php`, `admin_panel_shell.php`, `sso_bridge.php`, `externe_portale.php`, `views/my_account.php`, `views/admin_sim_containers.php`, `views/admin_nextcloud.php`, `views/admin_sso.php` | done |
| S3 | `.env.example` (root) + `dev_and_test/docker_containers/.env.example` + `docker-compose.yml` (`x-app-env`, Invoice Ninja `APP_URL`) | done |
| S4 | Docs + path audit | done |

## 3. Acceptance

```bash
php -l app/includes/service_urls.php app/config.php app/includes/header.php
python3 dev_and_test/tools_dev/code_audit.py                     # exit 0
cd dev_and_test/docker_containers && docker compose config -q    # host with docker
```

## 4. Verification evidence (this workstation — no PHP/Docker in shell)

- `python3 dev_and_test/tools_dev/code_audit.py` -> `code_audit: clean – baseline-tolerated.` (exit 0)
- State-machine brace/paren/bracket balance on all 11 touched PHP files -> all OK
- `grep` sweep: no `/home/...` active paths; remaining `localhost:*` literals in
  `app/` are only the env defaults in `app/config.php` (single source of truth)
  plus out-of-scope simulator/AI defaults.

## 5. Open items

- `php -l` and `docker compose config -q` not executed here (no PHP/Docker in
  this shell) — run on the Dev host.
- Runtime smoke of the env override — command in the reference doc §6.
