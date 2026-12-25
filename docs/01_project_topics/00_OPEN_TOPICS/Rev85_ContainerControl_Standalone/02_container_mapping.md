# Rev. 85 — Complete container → group / subgroup mapping (63 targets)

Source of truth: `dev_and_test/cinema_containercontrol/container_registry.json`.
★ = newly registered (`cinehaus-apps`), ☆ = newly registered (`cinehaus-quickdev`).

## Group 1 · Core Containers (17)

| Subgroup | Services |
|---|---|
| Web & App (`web_app`) | `web`, `public-web`★, `admin-suite`★, `pos-kiosk`★, `cinema-control`★, `quick-web`☆ |
| API & Gateway (`api_gateway`) | `core-api`★ |
| Databases (`databases`) | `db`, `erp-db`, `quick-db`☆ |
| Identity & SSO (`identity_sso`) | `ldap`, `authentik-server`, `authentik-worker`, `authentik-db`, `authentik-redis` |
| Caching & Bus (`caching_bus`) | `redis`, `mqtt` |

## Group 2 · Management Containers (10)

| Subgroup | Services |
|---|---|
| Files & Collaboration (Nextcloud) (`files_collab`) | `nextcloud`, `nextcloud-db`, `collabora` |
| Admin UIs (`admin_uis`) | `phpmyadmin`, `lam`, `dozzle`, `quick-pma`☆ |
| Mail & Groupware (`mail_groupware`) | `stalwart-mail` |
| ERP & Invoicing (`erp_invoicing`) | `dolibarr`, `invoice-ninja` |

## Group 3 · Simulation & Test Containers (36)

| Subgroup | Services |
|---|---|
| POS & Payment (`sim_pos`) | `pos-simulator`, `sim-payment` (host ×3: paypal/stripe/credit_card), `sim-tse-printer`, `sim-pos-hardware`, `sim-customer-display`, `sim-tip-jar`, `sim-cash-recycler` |
| Hardware & Hall (`sim_hardware`) | `sim-cinema-control`, `sim-screen-masking`, `sim-3d-cinema-rig`, `sim-vip-seating`, `sim-projector-thermals`, `sim-saal-cctv` |
| Gate & Access (`sim_gate`) | `sim-nfc-tap`, `sim-gate-turnstile`, `sim-wallet-pass` |
| Chaos & Resilience (`sim_chaos`) | `sim-webhook-race`, `sim-overflow-trigger`, `sim-chaos-engine`, `sim-split-brain` |
| Foyer & Accessibility (`sim_foyer`) | `sim-foyer-signage`, `sim-trailer-stream`, `sim-pa-intercom`, `sim-wifi-captive`, `sim-concessions-iot`, `sim-dispenser`, `sim-greta-accessibility`, `sim-screenreader`, `sim-contrast-stress` |
| Data & Finance (`sim_data`) | `sim-sepa-bank`, `sim-datev-validator`, `sim-dsfinvk-validator`, `sim-ticket-bot`, `sim-floor-staff`, `sim-year-timelapse` |
| Mail Mocks (host) (`sim_mail`) | `sim-mail` |

## Dynamic bucket — Unassigned / New (0 registered)

Appears only when discovery (`docker ps -a`) finds containers of the known projects
(`cinehaus-dev`, `cinehaus-apps`, `cinehaus-quickdev`) or name prefixes (`cinehaus-`, `sim-`)
that match no registry entry. Adoption: `--sync-registry` (dry run) / `--sync-registry --write`.

## Counts

| Group | Registered | Compose project mix |
|---|---|---|
| Core | 17 | dev 10 · apps 5 · quickdev 2 |
| Management | 10 | dev 9 · quickdev 1 |
| Simulation | 36 | dev 34 (sim fleet 33 + pos-simulator) · host-sim 2 |

Total: **63** (legacy registry had 55; the 5 `cinehaus-apps` and 3 `cinehaus-quickdev`
containers were missing there and are now first-class entries).
