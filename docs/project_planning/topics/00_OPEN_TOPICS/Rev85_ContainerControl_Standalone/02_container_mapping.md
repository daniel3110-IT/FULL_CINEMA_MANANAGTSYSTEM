# Container → group / subgroup mapping (registry v2, current state)

Source of truth: `dev_and_test/cinema_containercontrol_py/container_registry.json` (34 targets).
Group layout: Core = Web & App + API & Gateway + main DB only — Identity & SSO and
Caching & Bus live in Management (all Core services are profile-free and
`core_preset: true` covers exactly the 7 Core services).

## Group 1 · Core Containers (7)

| Subgroup | Services |
|---|---|
| Web & App (`web_app`) | `public-web`, `management`, `pos-kiosk`, `cinema-control`, `kiosk-display` |
| API & Gateway (`api_gateway`) | `core-api` |
| Databases (`databases`) | `db` |

## Group 2 · Management Containers (17)

| Subgroup | Services |
|---|---|
| Files & Collaboration (Nextcloud) (`files_collab`) | `nextcloud`, `nextcloud-db`, `collabora`, `talk-turn` |
| Admin UIs (`admin_uis`) | `phpmyadmin`, `lam` |
| Mail & Groupware (`mail_groupware`) | `stalwart-mail` |
| ERP & Invoicing (`erp_invoicing`) | `dolibarr`, `invoice-ninja`, `erp-db` |
| Identity & SSO (`identity_sso`) | `ldap`, `authentik-server`, `authentik-worker`, `authentik-db`, `authentik-redis` |
| Caching & Bus (`caching_bus`) | `redis`, `mqtt` |

## Group 3 · Simulation & Test Containers (10)

| Subgroup | Services |
|---|---|
| Simulation Bundles (`sim_bundle`) | `sim-bundle-hardware`, `sim-bundle-pos`, `sim-bundle-gate`, `sim-bundle-chaos`, `sim-bundle-foyer`, `sim-bundle-a11y`, `sim-bundle-data`, `sim-bundle-transit`, `sim-bundle-payment`, `sim-bundle-mail` |

## Dynamic bucket — Unassigned / New (0 registered)

Appears only when discovery (`docker ps -a`) finds containers of the known projects
(`cinehaus-dev`, `cinehaus-apps`, `cinehaus-quickdev`, `cinemagsys-dev`) or name prefixes
that match no registry entry. Adoption: `--sync-registry` (dry run) / `--sync-registry --write`.

## Counts

| Group | Registered |
|---|---|
| Core | 7 |
| Management | 17 |
| Simulation | 10 |

Total: **34** (Rev. 112 simulator consolidation: 39 single-function simulators became
10 `sim-bundle-*` containers).
