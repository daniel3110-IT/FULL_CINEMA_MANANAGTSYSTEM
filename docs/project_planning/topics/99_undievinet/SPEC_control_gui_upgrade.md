# SPEC_control_gui_upgrade.md — Control GUI Overhaul (Rev. 71)

> **Baseline:** 2026-12-22 · **Wave:** Rev. 71 · **Language:** English · **Tier:** T3
> **Module:** `dev_and_test/tools_dev/cinehaus_control_gui.py` (Rev. 43 layout) ·
> backed by `stack_model.py` + `stack_executor.py` + `stack_registry.json`.
> **Status:** PLAN — specification approved in Plan Mode, implementation in Act Mode.

## 1. Goal

Redesign and expand the CINEHAUS Control Center GUI: clean modern layout, grouped
service categories, live container health/port status, one-click chaos/simulator
scenario triggers, seed-data runner controls, log viewer hooks, and quick-launch
buttons for Cinema Control, POS, Nextcloud, Dolibarr and all simulator UIs.

Preserved invariants (Rev. 43): Tk touched by the main thread only (single callback
queue), one daemon poller with single-flight semantics, bounded ThreadPoolExecutor(4),
bounded log queue, never needs root, never talks to the Docker socket directly
(all calls through `stack_executor.py`).

## 2. Layout (sidebar + main column, unchanged base)

```
sidebar  brand · running counter · grouped service list (state dots) · preset picker
header   title · Preset · Start / Stop / Refresh
banner   only on privilege/docker problems
content  tabs: [Services] [Scenarios] [Seeds] [Logs] [Quick Launch]
status   last action + last poll time
```

### 2.1 Grouped service categories (collapsible)

| Group                                   | Members                                                                                                           |
| --------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Core Stack                              | web, db, phpMyAdmin                                                                                               |
| Identity                                | ldap, lam, autentik                                                                                               |
| Groupware                               | nextcloud, nextcloud-db, redis, collabora                                                                         |
| Mail                                    | stalwart-mail                                                                                                     |
| ERP & Invoce                            | dolibarr, invoice-ninja                                                                                           |
| Tools                                   | pos-simulator, dozzle, mqtt                                                                                       |
| Simulators  (Group Categor)— Hardware   | sim-cinema-control, sim-screen-masking, sim-3d-cinema-rig, sim-vip-seating, sim-projector-thermals, sim-saal-cctv |
| Simulators  (Group Categor)— POS        | sim-tse-printer, sim-pos-hardware, sim-customer-display, sim-tip-jar, sim-cash-recycler                           |
| Simulators  (Group Categor)— Gate       | sim-gate-turnstile, sim-nfc-tap, sim-wallet-pass                                                                  |
| Simulators (Group Categor) — Chaos      | sim-chaos-engine, sim-webhook-race, sim-split-brain, sim-overflow-trigger                                         |
| Simulators  (Group Categor)— Foyer/A11y | signage, trailer, pa-intercom, wifi-captive, concessions-iot, dispenser, gretta, screenreader, contrast-stress    |
| Simulators — Data                       | sepa-bank, datev-validator, dsfinvk-validator, ticket-bot, floor-staff, year-timelapse                            |


Group membership comes from `stack_registry.json` (single source of truth).

### 2.2 Live health & port status

- Per row: state dot (green running+healthy, yellow starting/unhealthy, red stopped,
  gray not-created/disabled) + mapped host port label + `Open` button when it has a UI.
- Health = `docker inspect` state + HTTP `/health` probe for sims (short timeout,
  cached in the poller, never blocks the Tk thread).
- Port status column lists `127.0.0.1:<port>`; disabled profiles show `–`.

## 3. Tab: Scenarios (one-click chaos / simulator triggers)

Buttons grouped by type, each calls the simulator HTTP API via the executor (worker
thread → callback queue):

- **Hardware Failure**: Inject projector crash (hall 1–4), AC failure 30 °C,
  seat contamination row 4, KDM expiry, POS printer paper-out.
- **Environmental**: temperature/CO₂ override sliders, dispenser drain.
- **Payment**: payment webhook race, SEPA payout, split-brain conflict.
- **Crowd**: ticket rush (N users, default 1,000), turnstile burst.
- **Network**: MQTT bus restart hint, offline POS toggle.
- **Reset**: `Chaos Reset` — clears all injected state (calls `sim-chaos-engine /reset`).

Buttons disable while a request is in flight; last result shown in the status bar.

## 4. Tab: Seeds (seed-data runner controls)

- Target account count selector: 5,000 / 6,000 / 7,000 / 8,000.
- Module checkboxes: customers, staff, catalog, concessions, erp.
- Buttons: **Run seed** (`php dev_and_test/tes_seed/seed_massive.php --target=N --only=…` via
  `docker exec cinehaus-web` when the stack runs, else local `php` if available),
  **Dry run**, **Reset bands** (`--reset`), **Nextcloud provision**, **ERP seed**.
- Live output tail in the Logs area; progress line parsed from stdout; Cancel kills
  the child process group.
- Pre-flight: if neither `docker exec` nor `php` is reachable → clear inline message
  (no silent failure).

## 5. Tab: Logs (log viewer hooks)

- Container picker (grouped same as §2.1) → scoped log tail via `stack_executor`.
- Search/filter box (client-side substring), clear button, pause/stream toggle.
- Bounded queue + line cap retained (Rev. 43 model); stream token prevents stale writes.

## 6. Tab: Quick Launch (browser tabs)

One button per target (`webbrowser.open` on the host):
`?seite=cinema_control` (8081), POS (8081), Nextcloud (8080), phpLDAPadmin (8085),
phpMyAdmin (8082), Dolibarr (8092), Invoice Ninja (8093), Inkvoice (8094),
Dozzle (8095), and each simulator UI (9000+) — only enabled when its container runs.

## 7. Presets & integration flags

- Presets: **Full Dev Stack**, **Cinema Ops Only**, **ERP Test**, **Chaos Testing**,
  **Minimal (core)** — each maps to a set of compose profiles in `stack_registry.json`.
- Integration-flag editor: checkboxes for `integrations.json` flags; **Apply** writes
  the file before compose up (existing Control Center contract).

## 8. Files

| Path | Purpose |
|---|---|
| `dev_and_test/tools_dev/cinehaus_control_gui.py` | layout + tabs (keep ≤350 lines per module) |
| `dev_and_test/tools_dev/gui_tabs/` | split modules: `scenarios.py`, `seeds.py`, `logs.py`, `quicklaunch.py` |
| `dev_and_test/tools_dev/stack_model.py` | group metadata helpers |
| `dev_and_test/tools_dev/stack_registry.json` | group/port/profile metadata |
| `dev_and_test/tests/test_rev71_gui_static.py` | static wiring + `py_compile` test (new) |

## 9. Acceptance criteria

- AC1: `python3 -m py_compile` clean; `--self-check` still exits 0 headless.
- AC2: Sidebar shows grouped categories from `stack_registry.json`; collapse works.
- AC3: Health dots + port labels update via the single poller (no Tk thread misuse).
- AC4: Scenario buttons hit the simulators; failure shows an inline message.
- AC5: Seed tab runs dry-run + full seed (or clear "unavailable" message) and streams
  output; Cancel works.
- AC6: Logs search/filter works; Quick Launch buttons open the right URLs.
- AC7: Presets start only their profile set; integration flags apply before start.
- AC8: `python3 dev_and_test/tools_dev/code_audit.py` exits 0.

## 10. Risks

- GUI must stay responsive with 36+ services → collapsible groups + lazy row creation;
  poller batches docker inspect calls.
- Seed runner depends on `docker exec` or a local `php` binary; both may be absent
  in some environments → documented graceful message, no crash.

