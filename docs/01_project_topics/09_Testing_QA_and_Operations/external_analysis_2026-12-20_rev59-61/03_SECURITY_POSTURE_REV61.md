# Security Posture — after Rev. 61

## 1. RBAC changes

| Permission | Seeded to | Route guard |
|---|---|---|
| `pos.use` | PersonalRolle 3 (`box_office` = Kasse) — idempotent SQL guard | `admin_pos`, `admin_pos_bon` |
| `pos.manage` | mgmt short-circuit (R-1), no role seed | `admin_pos_config` |
| `links.manage` | mgmt short-circuit (R-1), no role seed | `admin_external_links` |
| `links.use` | all `PersonalRolle` rows — idempotent SQL guard | `admin_saas_links` |

`route_guard()` (fail-closed, before output) unchanged; all new `admin_*` routes are registered.

## 2. Dev/Test vs. Production boundary

- **Container `cinehaus-pos-simulator`** only exists in the Dev stack (`dev_and_test/docker_containers/docker-compose.yml`, profile `sim`), loopback-bound `127.0.0.1:9090`. No production compose file references `services/` or the `sim` profile.
- **PHP gateway** (`pos_payment_client.php`): network call only when `integration_enabled('pos_sim')` **and** `POS_SIM_BASE_URL` is non-empty. Resolution order: `integrations.json` → `CINEHAUS_INTEGRATION_POS_SIM` → default **OFF**. Flag OFF/empty → local helpers, zero network.
- **`terminal_offline` fallback:** unreachable container degrades to local `pos_zahlung_bar/karte` (core-first; the booking flow stays consistent).
- **Credentials:** fictional only under `dev_and_test/credentials/` (`credentials.json` is the machine-readable source). Root `test_credentials.md` is a pointer. Real secrets remain `.env`-only. `GUIDE_Production.md` documents the exclusion.
- **POS simulator file fallback** (`dev_and_test/simulations/pos_terminal_state.json`) is never shipped to production; `pos_zahlung_bar/karte` read it defensively (missing file → default `ok`).

## 3. Controls in new code

- All state-changing POSTs: `csrf_verify()`, `audit()` entries (`kasse_geoeffnet`, `kasse_abgeschlossen`, `kassen_verkauf`, `externer_link_gespeichert/geloescht/umschaltet`, `pos_konfiguration_gespeichert`, `pos_simulator_test`, `beleg_layout_geaendert`).
- Output escaping: `e()` on all view output; JSON result rendered via `e(json_encode(...))`.
- Input validation: seat keys regex `^\d{1,3}-\d{1,3}$` (max 10 seats); URL template must match `^https?://` or contain `${VAR}` (admin CRUD); simulator URL regex `^https?://[^\s]+$`; numeric caps (bon width enum, max seats 1–10, font size 9–18, margin 4–30).
- SQL: prepared statements everywhere in new code (stats filters, booking, links CRUD); no string interpolation of user input.
- Server-side truth: seat prices, pair surcharge, dynamic pricing, totals and payment state computed in PHP; the browser never decides.
- Simulator container hardening: non-root user `possim`, no package installs, stdlib-only, healthcheck, loopback port, `restart: "no"`, log rotation.
- Timeouts: PHP client 3000 ms (admin test) / 5000 ms (booking path); simulator `SIM_DELAY_*` only for simulation.

## 4. Findings register (external review candidates)

| ID | Severity | Observation | Assessment |
|---|---|---|---|
| O-1 | Info | Simulator API has **no authentication** | Accepted Dev/Test risk — loopback-bound, `sim` profile only, never in production |
| O-2 | Info | `pos_config.json` / `beleg_layout.json` live in `app/cache/` (file settings, not DB) | Deliberate lightweight design (matches `query_cache` pattern); writable by web user |
| O-3 | Low | `admin_pos_config` simulator test action can probe arbitrary URL (admin-only, mgmt / `pos.manage`) | Could be constrained to configured value; currently mgmt-only surface |
| O-4 | Info | XSS surface in `admin_external_links` label/checks | All output through `e()`; simulator JSON escaped |
| O-5 | Low | `pos_sim` flag default OFF means container runs unused unless flag + URL are set | Documented in blueprint/GUIDE; acceptable |

No critical/high findings identified in read-back. **Dynamic verification (gates) pending** — see `04_VERIFICATION_EVIDENCE_REV59-61.md`.
