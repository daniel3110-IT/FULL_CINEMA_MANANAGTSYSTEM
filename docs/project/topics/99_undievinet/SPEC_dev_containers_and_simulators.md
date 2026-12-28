# SPEC_dev_containers_and_simulators.md — Dev Containers & Simulator Mesh (Rev. 71)

> **Baseline:** 2026-12-22 · **Wave:** Rev. 71 · **Language:** English · **Tier:** T3
> **Anchors:** `dev_and_test/docker_containers/docker-compose.yml` (Rev. 51),
> `dev_and_test/simulations/simctl.sh` (4 existing sims), `integrations.json`.
> **Status:** PLAN — specification approved in Plan Mode, implementation in Act Mode.

## 1. Goal

Expand the dev container mesh with a uniform simulator fleet (hardware / POS / gate /
chaos / foyer / a11y / data), an MQTT event bus, Dozzle log viewer, and the ERP stack
(Dolibarr, Invoice Ninja, ) — all on the existing `cinehaus_integration` network
with deterministic service discovery.

## 2. Networking & service discovery (unchanged base)

- Networks: `ch_core` (internal), `ch_edge` (published UIs), `ch_integration`
  (external named `cinehaus_integration` — shared by all simulators).
- Every simulator joins `ch_integration` → DNS name = `container_name`
  (`sim-*`), matching the name in `cinema_control_lib.php` and the GUI.
- All host ports loopback-only `127.0.0.1:<port>`; container ports stay fixed.
- Uniform logging anchor `*dev-logging` (json-file, 10m × 3) for every service.
- `restart: "no"` everywhere (manual/dev start only — existing convention).

## 3. Port plan (loopback only, no clashes)

| Range     | Use                                        |
| --------- | ------------------------------------------ |
| 8081–8091 | existing dev stack                         |
| 8092–8093 | Dolibarr / Invoice Ninja /                 |
| 8095      | Dozzle                                     |
| 8096      | MQTT WebSocket (broker 1883 internal)      |
| 8181–8184 | existing payment/mail sims (unchanged)     |
| 9000–9035 | new simulator web UIs (sequential, per §4) |

Port assignments are recorded in `stack_registry.json` so the Control GUI and the
Cinema Control Deck read one source of truth.

## 4. Simulator fleet (profile `sim` + group sub-profiles)

Base image: shared `dev_and_test/services/sim_base/Dockerfile` — Alpine + Python 3
stdlib HTTP server (no pip), `/health` JSON `{status,simulator,version,last_event}`,
optional event publish to the MQTT bus.

| Container | Group | Port | Purpose |
|---|---|---|---|
| `sim-cinema-control` | hardware | 9000 | Window/curtain/lighting/AV matrix state |
| `sim-screen-masking` | hardware | 9001 | 1:1.85 / 1:2.39 / 1:1.33 masking |
| `sim-3d-cinema-rig` | hardware | 9002 | 3D shutter/glasses sync |
| `sim-vip-seating` | hardware | 9003 | Seat heating / recliner state |
| `sim-projector-thermals` | hardware | 9004 | Projector temp + crash injection |
| `sim-saal-cctv` | hardware | 9005 | Hall occupancy frames/events |
| `sim-tse-printer` | pos | 9006 | TSE receipt printer + paper-out |
| `sim-pos-hardware` | pos | 9007 | Cash drawer, scanner, scale |
| `sim-customer-display` | pos | 9008 | Customer-facing display events |
| `sim-tip-jar` | pos | 9009 | Tip jar balance |
| `sim-cash-recycler` | pos | 9010 | Cash recycling state |
| `sim-nfc-tap` | gate | 9011 | NFC tap events |
| `sim-webhook-race` | chaos | 9012 | Competing webhook settlement |
| `sim-sepa-bank` | data | 9013 | SEPA payout simulation |
| `sim-datev-validator` | data | 9014 | DATEV export check |
| `sim-dsfinvk-validator` | data | 9015 | DSFinV-K validation |
| `sim-gate-turnstile` | gate | 9016 | Turnstile scan bursts |
| `sim-foyer-signage` | foyer | 9017 | Foyer display content |
| `sim-trailer-stream` | foyer | 9018 | Trailer playlist stream |
| `sim-pa-intercom` | foyer | 9019 | PA / TTS announcements |
| `sim-wifi-captive` | foyer | 9020 | Captive portal session events |
| `sim-wallet-pass` | gate | 9021 | Wallet pass generation |
| `sim-greta-accessibility` | a11y | 9022 | Accessibility hints feed |
| `sim-screenreader` | a11y | 9023 | Screen-reader text probe |
| `sim-contrast-stress` | a11y | 9024 | Contrast-stress report |
| `sim-chaos-engine` | chaos | 9025 | Orchestrates fault injection |
| `sim-overflow-trigger` | chaos | 9026 | Queue/seat overflow trigger |
| `sim-ticket-bot` | data | 9027 | Virtual ticket rush (N users) |
| `sim-split-brain` | chaos | 9028 | Offline POS split-brain |
| `sim-floor-staff` | data | 9029 | Staff radio/floor events |
| `sim-concessions-iot` | foyer | 9030 | Concession machine telemetry |
| `sim-dispenser` | foyer | 9031 | Cup/drink dispenser levels |
| `sim-year-timelapse` | data | 9032 | 365-day timeline generator |

(32 new simulators + 4 existing payment/mail sims = 36 simulator containers.)

## 5. Shared infrastructure services (profiles)

| Service         | Image                               | Profile   | Port           | Role                         |
| --------------- | ----------------------------------- | --------- | -------------- | ---------------------------- |
| `mqtt`          | `eclipse-mosquitto:2`               | `sim-bus` | 1883 / 8096 ws | Event bus between sims + app |
| `dozzle`        | `amir20/dozzle:latest`              | `tools`   | 8095           | Live container logs UI       |
| `dolibarr`      | `dolibarr/dolibarr:latest`          | `erp`     | 8092           | ERP / CRM (MariaDB-backed)   |
| `invoice-ninja` | `invoiceninja/invoiceninja:5`       | `erp`     | 8093           | Invoicing (MariaDB-backed)   |


Image tags: prefer pinned tags; where only `:latest` exists, record the pin-waiver in
compose comments (code_audit rule — document the exception explicitly).

## 6. Integration flags (`integrations.json`)

Additive keys: `sim_cinema_control`, `sim_chaos_engine`, `sim_gate`, `sim_pos_hw`,
`sim_foyer`, `sim_a11y`, `mqtt_bus`, `erp_dolibarr`, `erp_invoiceninja`, `erp_inkvoice`,
`nc_calendar_sync`. `integration_enabled()` resolves file → env → OFF (unchanged).

## 7. Files

| Path | Purpose |
|---|---|
| `dev_and_test/docker_containers/docker-compose.sim.yml` | simulator fleet compose (≤350 lines; split per group file if larger) |
| `dev_and_test/services/sim_base/` | shared base image + server template |
| `dev_and_test/services/<sim_name>/` | per-simulator config/state (thin) |
| `dev_and_test/simulations/simctl.sh` | extended service list + group start |
| `dev_and_test/docker_containers/docker-compose.yml` | mqtt/dozzle/erp service blocks + profiles |
| `dev_and_test/tools_dev/stack_registry.json` | port/group metadata |

## 8. Acceptance criteria

- AC1: Each simulator answers `GET /health` with the documented JSON contract.
- AC2: `docker compose --profile sim up -d` brings up the fleet on loopback ports;
  `simctl.sh start <group|--alle>` starts a group.
- AC3: All containers resolve each other by `container_name` on `cinehaus_integration`.
- AC4: MQTT broker reachable; simulators publish at least one event topic.
- AC5: Dozzle shows live logs for all running dev containers on :8095.
- AC6: `bash -n` clean on scripts; `code_audit.py` exits 0 (no `:latest` without note).

## 9. Risks

- 32+ extra containers are heavy → keep them in separate profile files, start on demand
  via `simctl.sh`/GUI; no autostart (existing `restart: "no"` policy).
- ERP images (Inkvoice ghcr, Invoice Ninja 5 Debian) may need startup tuning;
  implementation pins versions where possible and documents healthchecks.
