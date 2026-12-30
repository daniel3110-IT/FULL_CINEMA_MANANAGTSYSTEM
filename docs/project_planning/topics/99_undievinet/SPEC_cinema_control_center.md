# SPEC_cinema_control_center.md — Standalone Admin Cinema Control Center (Rev. 71)

> **Baseline:** 2026-12-22 · **Wave:** Rev. 71 · **Language:** English · **Tier:** T3
> **Route:** `?seite=cinema_control` · **Permission:** `cinema_control` (mgmt only)
> **Slice gates:** [`../../../workflows/05-vertical-slice-protocol.md`](../../../../workflows/05-vertical-slice-protocol.md)
> **Status:** PLAN — specification approved in Plan Mode, implementation in Act Mode.

## 1. Goal

Standalone admin-only cinema operations control room with two integrated tabs:

1. **Live Operations** — real-time hall tiles, one-touch hardware controls, KDM traffic
   lights, HVAC/CO₂ autopilot, emergency triggers, shift handover logbook.
2. **Simulation & Dev-Lab Control Deck** — live simulator container health matrix,
   one-click chaos injection, load/crowd triggers, hardware override sliders.

The UI is completely decoupled from the public customer navigation/footer and uses the
native CINEHAUS dark-mode admin aesthetic (`ch-*` design system tokens).

## 2. Access Control (fail-closed, server-side)

| Layer | Enforcement |
|---|---|
| Route | New `Seite::CinemaControl = 'cinema_control'` in `app/index.php` |
| Permission map | `seiten_recht_map()['cinema_control'] => 'cinema_control'` |
| Controller | `requireRecht('cinema_control')` before any output; `mgmt` short-circuit via `hat_recht()` |
| Navigation | Entry only in `admin_nav.php` when `hat_recht('cinema_control')` |
| API endpoints | Same permission check per request — no session = 403 JSON |
| Visibility | Non-admin (`mitarbeiter`, `kunde`) never sees the link; direct URL → 403 |
| Audit | Every hardware/emergency/simulation action calls `audit('aktion','objekt','detail')` |

The permission key `cinema_control` is seeded in the RBAC block (see
`SPEC_rbac_roles_and_ldap.md` §3) and granted to `mgmt` only by default.

## 3. Files

| Path | Purpose |
|---|---|
| `app/pages/cinema_control.php` | Thin delegator → controller |
| `app/controllers/cinema_control.php` | Guards, data loading, POST action dispatch |
| `app/controllers/cinema_control_api.php` | JSON poll/action endpoint (`?seite=cinema_control&api=…`) |
| `app/views/cinema_control.php` | Standalone layout (own `<head>`/`<body>`, no public header/footer) |
| `app/views/cinema_control/_tab_operations.php` | Tab 1 — Live Operations |
| `app/views/cinema_control/_tab_simdeck.php` | Tab 2 — Simulation & Dev-Lab Control Deck |
| `app/assets/css/cinema_control.css` | Dark-mode control-room styles (token-only) |
| `app/assets/js/cinema_control.js` | Polling, tab switching, one-touch action POSTs |
| `app/includes/cinema_control_lib.php` | Hall-state derivation, KDM status, HVAC model |
| `app/includes/cinema_hw_bridge.php` | Hardware bridge client contract (sim or real) |

All files ≤ ~350 lines (anti-drift, `AGENTS.md` §2d).

## 4. Tab 1 — Live Operations

### 4.1 Hall Status Tiles

One tile per hall (`Saal`): shows movie, state badge, timecode, occupancy.

| Field | Source |
|---|---|
| Hall name / capacity | `Saal` |
| Current screening | `Auffuehrung` ⋈ `Film` (runtime, FSK, format) |
| State | derived: `Preset` → `Trailer` → `Feature` → `Credits` → `Cleaning` |
| Timecode | elapsed vs. runtime computed from `Auffuehrung.Beginn` |
| Attendance | sold = `COUNT(Reservierung)`; scanned = `COUNT(Reservierung WHERE Status='gescannt')` |

State derivation lives in `cinema_control_lib.php::hall_state_derive()` — server-side
truth, the UI only renders it. Polling every 5 s via `&api=state`.

### 4.2 One-Touch Hardware Controls

Per hall, POST actions (CSRF + `audit()`):

- **Lighting** presets: `preset`, `dimmed`, `feature`, `clean`, `full`
- **Curtain**: `open`, `stop`, `close`
- **Screen masking**: `mask_1_85` (Flat), `mask_2_39` (Scope), `mask_1_33` (Classic), `mask_auto`
- **AV matrix**: `dcp`, `hdmi1`, `hdmi2`, `wireless_mic`, `off`

Each action calls `cinema_hw_bridge.php::hw_send($hall, $device, $command)` which returns
`['ok'=>bool,'data'=>mixed,'error'=>string]` and never throws (`AGENT.md` §6.4). When a
simulator is active (`integration_enabled('sim_cinema_control')`) the bridge POSTs to
the simulator; otherwise it degrades to an audited no-op.

### 4.3 KDM Validity Traffic Lights

Table `KDM` (new, guarded): `ID_KDM`, `ID_Film`, `ID_Saal`, `GueltigVon`, `GueltigBis`,
`Status`. `cinema_control_lib.php::kdm_status()` returns `green` (>14 days), `amber`
(≤14 days), `red` (expired/≤2 days), `none`. Rendered as traffic-light dots per film/hall.

### 4.4 HVAC / CO₂ Autopilot

`cinema_control_lib.php::hvac_state($hall)` reads latest `SaalSensor` row (new table:
`ID_Sensor`, `ID_Saal`, `Temperatur`, `Co2`, `Luftfeuchte`, `Zeit`). Autopilot modes:
`auto`, `eco`, `occupied`, `vent_cool`, `off`. Target temperature editable (POST + audit).
CO₂ threshold highlight: <800 ppm green, <1400 amber, ≥1400 red.

### 4.5 Emergency & Interlocking

- **Emergency/Evacuation**: `emergency_evac` (all halls) — sets all hall states to `evac`,
  lights full, triggers compensation voucher flow for affected screenings.
- **Instant compensation**: `compensate` — issues a voucher per sold ticket via existing
  voucher helpers (`Vouchers` table, single-purpose, value = ticket price).
- **Interlocking/Tandem delay**: `delay_start` shifts a linked screening pair by
  N minutes (updates `Auffuehrung.Beginn` for both, logs audit).
- **Ad-hoc seat blocking**: `block_seat` / `unblock_seat` uses existing seat-lock helpers
  (`sitz_sperren()` / `sitz_entsperren()` in `includes/seats_lock.php`).
- **VIP seat heating / recliner reset**: `vip_heat_on|off`, `recliner_reset` per hall.
- **PA / TTS announcements**: `pa_announce` with preset text or free text (max 280 chars,
  server-sanitised) → bridge `pa` command.
- **Shift handover logbook**: `handover_note` text saved to new table `BetriebsUebergabe`
  (`ID_Uebergabe`, `ID_Benutzer`, `Zeit`, `Inhalt`, `Schicht`), rendered chronologically.

## 5. Tab 2 — Simulation & Dev-Lab Control Deck

Collapsible/tabbed section inside `?seite=cinema_control`. Uses `integration_enabled()`
flags so the deck renders only when dev/simulation features are active.

### 5.1 Live Container Health & Status Matrix

- Calls the Docker proxy/stack model view (read-only) via `cinema_control_lib.php::sim_matrix()`
  reading from `dev_and_test/docker_containers/stack_registry.json` + optional live probe.
- Rows per simulator: name, group, status dot, mapped port, pop-out link to the
  simulator's own web UI (`http://127.0.0.1:<port>`).
- Status sources: Docker proxy read endpoint (if available) else HTTP `HEAD /health`
  probe from PHP with short timeout (1 s) → cached 5 s.

### 5.2 One-Click Chaos & Incident Injection

POST `chaos_inject` → bridge to `sim-chaos-engine` (or direct container API):

| Scenario | Effect |
|---|---|
| `projector_crash` (hall) | `sim-projector-thermals` → projector off, hall tile shows fault |
| `ac_failure` (hall, 30 °C) | HVAC sim → `SaalSensor` spike row |
| `seat_contamination` (hall, row) | blocks row seats via `sitz_sperren()`, cleaning state |
| `kdm_expiry` (film) | sets `KDM.GueltigBis = NOW()` → red traffic light |
| `pos_paper_out` | `sim-tse-printer` paper-out state |

Every injection logs `audit('sim_chaos', scenario, detail)` and appears in the live
state tiles/indicators in real time.

### 5.3 Load, Crowd & Race-Condition Triggers

| Trigger | Simulator | Purpose |
|---|---|---|
| `ticket_rush` (N users) | `sim-ticket-bot` | 1,000 concurrent bookings; watch occupancy |
| `turnstile_burst` | `sim-gate-turnstile` | burst scans; watch attendance sync |
| `payment_race` | `sim-webhook-race` | competing webhook settlement |
| `split_brain` | `sim-split-brain` | offline POS conflict; watch ledger |

### 5.4 Hardware & Environment Override Controls

Sliders/inputs (POST `override`, server-clamped):
ambient temperature (10–40 °C), CO₂ (400–2500 ppm), crowd queue length (0–200),
concession dispenser level (0–100 %), virtual NFC/barcode tap (`nfc_tap`, `barcode_scan`).
Overrides write a `SaalSensor`/simulator state row so the operations tab reflects them.

## 6. API contract (`cinema_control_api.php`)

| Method | Action | Response |
|---|---|---|
| GET `&api=state` | all hall tiles, KDM, HVAC, handover | `{halls:[…], kdm:[…], hvac:[…]}` |
| GET `&api=simmatrix` | container health rows | `{rows:[{name,group,status,port,url}]}` |
| POST `action=hw\|emergency\|chaos\|load\|override` | mutating ops | `{ok, data\|error}` |

All responses JSON, error envelope `{error:{code,message}}`, permission-checked,
CSRF-verified for POST, rate-limited (existing API limiter).

## 7. Non-goals

- No real projector/AV hardware drivers — bridge is simulator-backed in Dev/Test.
- No public-facing page; no customer nav/footer coupling.
- No new framework/CDN; pure token CSS + vanilla JS.
- No production exposure — Dev/Test only (`AGENTS.md` §2e).

## 8. Acceptance criteria (Act Mode)

- AC1: `?seite=cinema_control` → 200 for `mgmt`, 403 for `mitarbeiter`/`kunde`/guest.
- AC2: Nav link visible only with `hat_recht('cinema_control')`.
- AC3: Hall tiles poll and show derived states + attendance (sold vs. scanned).
- AC4: Each one-touch control POSTs, audits, and reflects in state.
- AC5: Sim Deck renders container matrix with pop-out links; chaos/load/override
  actions hit the simulators and update the UI in real time.
- AC6: `php -l` clean; `code_audit.py` exits 0; new unit tests green.

## 9. Open questions (risk)

- Live Docker proxy availability from PHP container: if unavailable, matrix falls back
  to static `stack_registry.json` + HTTP probe (documented degradation).
- Simulator names/ports must match `SPEC_dev_containers_and_simulators.md` §4.
- New tables (`KDM`, `SaalSensor`, `BetriebsUebergabe`) go into the single guarded
  `app/sql/cinehausdb.sql` (no second migration file, `AGENT.md` §10).
