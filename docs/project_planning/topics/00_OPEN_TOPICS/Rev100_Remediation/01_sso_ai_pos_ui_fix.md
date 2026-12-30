# Rev. 100 — SSO / LM Studio / Restaurant-Catalog / Collapsible UI Fix

Status: code landed · Dev/Test only · Scope: this repository only.

## Root causes (measured 2026-12-27)

| # | Symptom | Root cause |
|---|---|---|
| 1 | admin_sso shows `OIDC discovery failed (404)` | The Authentik instance on `:9000` answers `/-/health/*` 200 but `…/application/o/cinehaus/.well-known/openid-configuration` is 404 and `…/brands/current/` returns only the fallback brand without `flow_authentication` → the Authentik DB has no default flows/applications (blueprints were never applied). The bootstrap token in `.env` is rejected, so the earlier bootstrap did not run against this DB. |
| 2 | LM Studio logs `Unexpected endpoint or method (POST /chat/completions)` / `(GET /models)` | `ki_normalize_endpoint()` only rewrote `localhost → host.docker.internal`; a LAN endpoint stored without a path (`http://192.168.178.71:1234`) never got the `/v1` prefix. Model id `gemma-4-e2b` ≠ LM Studio API id `google/gemma-4-e2b`. |
| 3 | "Snacks & Getränke" missing in Restaurant / Bar & Lounge | The restaurant/bar catalogs merged the *bar beverages* only; the `snacks` scope (scope "snacks") was never merged, and the POS Bar station filtered to drink categories only. |
| 4 | Static admin cards not collapsible; Expand-all ignores `<details class="ch-card">` | `mc_accordion.js` only handled `details[data-mc-acc]`; POS groups were `<section>` without any accordion. |

## Changes

### Part 1 — Authentik SSO / OIDC

- `app/includes/sso_client.php` — discovery error names the exact URL and the fix hint.
- `dev_and_test/docker_containers/bin/authentik-provision.sh` — verifies discovery for
  all four slugs (`cinehaus`, `cinehaus-nextcloud`, `cinehaus-dolibarr`,
  `cinehaus-invoiceninja`) and applies `/blueprints/*.yaml` via
  `ak apply_blueprint` when 404 (idempotent); prints a volume-reset recipe when
  the Authentik DB has no default flows at all.
- `dev_and_test/docker_containers/authentik/blueprints/03_oidc_dolibarr.yaml`,
  `04_oidc_invoice_ninja.yaml` — new OIDC apps for Dolibarr / Invoice Ninja.
- `dev_and_test/docker_containers/docker-compose.yml` — passes the new
  `DOLIBARR_OIDC_*` / `INVOICE_NINJA_OIDC_*` env into authentik-server/-worker.
- `dev_and_test/docker_containers/.env` + `.env.example` — new client secrets.
- `dev_and_test/docker_containers/bin/sso-downstream-provision.sh` — wrapper:
  Nextcloud `user_oidc` provisioning + discovery checks + Dolibarr/InvoiceNinja checklist.

### Part 2 — LM Studio

- `app/includes/ai.php` — `ki_normalize_endpoint()` appends `/v1` to path-less endpoints.
- `app/views/admin_ai.php` — Hints + datalists (`google/gemma-4-e2b`,
  `text-embedding-nomic-embed-text-v1.5`).
- `app/sql/rev100_ai_endpoint_normalize.sql` — idempotent DB patch for stored
  `ki_endpoint` / `ki_modell` / `ki_embedding_modell` values.

### Part 3 — Catalog + collapsible UI

- `app/includes/gastro_shop_catalog.php` — `gastro_catalog_merge_snacks()`.
- `app/controllers/gastronomie.php` / `app/controllers/bar.php` — merge snacks scope.
- `app/views/_pos_bar.php` — food/snack tile section + `<details data-pos-acc>`.
- `app/views/_pos_snacks.php`, `_pos_restaurant.php`, `_pos_shop.php` — collapsible.
- `app/views/admin_pos.php` — "Alle aufklappen / Alle einklappen" button.
- `app/assets/js/pos_collapse.js` (new) — POS accordion state + toggle button.
- `app/assets/js/mc_accordion.js` — upgrades every static `<section class="ch-card">`
  and includes every `<details class="ch-card">` in the per-page toolbar.
- `app/assets/css/mc_components.css` + `pos_redesign.css` — chevrons for details cards.

## Operator commands (host, Dev/Test only)

```bash
cd dev_and_test/docker_containers
bash bin/authentik-provision.sh          # blueprint apply + discovery verification
bash bin/sso-downstream-provision.sh     # Nextcloud user_oidc + checks
docker compose --profile "sso" up -d --build
# LM Studio stored-config patch (optional; runtime normalises anyway):
mariadb -u root -p cinemagsys < ../../app/sql/rev100_ai_endpoint_normalize.sql
```

### ContainerControl path (cinema_containercontrol_py)

Stopping/starting the stack in **Cinema ContainerControl** is equivalent to
`docker compose down/up` and keeps all volumes. Rev. 100 wires the Authentik
bootstrap into `core/actions.py::start_services` (module
`core/authentik_bootstrap.py`): after any start that includes authentik services
it waits for `:9000`, checks the four discovery docs and runs
`ak apply_blueprint /blueprints/*.yaml` when a 404 is still returned (log lines
`[authentik] ...`).

The CURRENT dev Authentik DB has no default flows (flow executor 404 → an
`apply_blueprint` cannot resolve the default flows). One-time reset:

1. ContainerControl → **Stop All**
2. Terminal: `docker volume ls -q --filter name=authentik_db_data` → `docker volume rm <that-volume>`
3. ContainerControl → **Start Stack** (fresh DB bootstraps; the hook applies the
   blueprints and logs `[authentik] OIDC discovery OK for all applications`).

## Verification

```bash
for s in cinehaus cinehaus-nextcloud cinehaus-dolibarr cinehaus-invoiceninja; do
  curl -s -o /dev/null -w "$s %{http_code}\n" \
    http://localhost:9000/application/o/$s/.well-known/openid-configuration
done
curl -s http://192.168.178.71:1234/v1/models | head
curl -s -o /dev/null -w 'mgmt %{http_code}\n' 'http://localhost:8098/index.php?seite=admin_sso'
curl -s -o /dev/null -w 'pos %{http_code}\n'  'http://localhost:8099/index.php?seite=admin_pos'
```
