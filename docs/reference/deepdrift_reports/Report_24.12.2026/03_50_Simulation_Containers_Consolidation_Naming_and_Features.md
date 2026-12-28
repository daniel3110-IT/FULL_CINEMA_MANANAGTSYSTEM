# 03 — Simulation Containers: Consolidation, Naming & Feature Blueprint

> **Wave:** Deepdrift Audit · 2026-12-24 · Rev. 85 · English · **Blueprint only — nothing in this
> report has been implemented by the audit; no compose/code files were modified.**
> **Measured inventory: 38 simulation services** (33 `sim_base` fleet + pos-simulator + 4 host
> mocks) — the prompt's "~50" approximates this; the registry counts 36 simulation entries.

## 1. Current state — measured

All 33 fleet containers (`dev_and_test/docker_containers/docker-compose.sim.yml`, profile `sim`) use
the **same** image (`dev_and_test/services/sim_base`: python:3.12-alpine, stdlib
`ThreadingHTTPServer`, generic state `{status,last_event,events,extra}`). Contract:
`GET /health` · `GET /state` · `POST /event` · `POST /reset`.

| Group (SIM_GROUP) | Services (host port, loopback) |
|---|---|
| hardware (6) | cinema-control 9033 · screen-masking 9001 · 3d-cinema-rig 9002 · vip-seating 9003 · projector-thermals 9004 · saal-cctv 9005 |
| pos (5) | tse-printer 9006 · pos-hardware 9007 · customer-display 9008 · tip-jar 9009 · cash-recycler 9010 |
| gate (3) | nfc-tap 9011 · gate-turnstile 9016 · wallet-pass 9021 |
| chaos (4) | webhook-race 9012 · chaos-engine 9025 · overflow-trigger 9026 · split-brain 9028 |
| foyer (6) | foyer-signage 9017 · trailer-stream 9018 · pa-intercom 9019 · wifi-captive 9020 · concessions-iot 9030 · dispenser 9031 |
| a11y (3) | greta-accessibility 9022 · screenreader 9023 · contrast-stress 9024 |
| data (6) | sepa-bank 9013 · datev-validator 9014 · dsfinvk-validator 9015 · ticket-bot 9027 · floor-staff 9029 · year-timelapse 9032 |
| pos-simulator (1) | :9090 — real payment API (`/api/v1/payments/{card/authorize,cash/settle}`), non-root, healthcheck |
| host mocks (4) | paypal 8181 · stripe 8182 · credit_card 8183 · mail 8184 (+SMTP 2525) via `simctl.sh` (ephemeral `docker run --rm`) |

**Problems found:**
- 33 containers for 33 × identical generic behaviour — **zero domain logic** (no masking
  curves, no thermal models, no bot traffic, no fault semantics); value/price ratio poor.
- 38 healthchecks, 38 port bindings, 33 container shims in containerd; ~770 MB idle RAM (est.).
- State is volatile (process memory); no event history; no metrics; no scenario engine.
- Label/env mismatch: a11y sims report `SIM_GROUP=a11y` but labels subgroup them `sim_foyer`.
- `pos-simulator` build path in `docker_containers/docker-compose.yml:439` is **broken**
  (`../services/pos_payment_simulator` → real `../simulations/services/pos_payment_simulator`).

## 2. Target architecture — 6 multi-function containers

One process per group; **parallel execution via a thread-per-sim worker pool** sharing a
`SimRegistry` (stdlib only — `threading`, `http.server.ThreadingHTTPServer`):

```
fcms-sim-*  (python:3.12-alpine, non-root "simuser")
├── SimRegistry: name -> SimState(lock, status, counters, ring-buffer events[100])
├── HTTP router:  /s/<sim-name>/health|state|event|reset   (canonical)
│                 /health|/state|/event|/reset             (compat alias -> SIM_DEFAULT_SIM)
│                 /metrics (aggregated JSON: per-sim events, threads alive, uptime)
│                 /group/event | /group/reset  (broadcast to all workers)
└── Workers: N sim functions (per-sim lock + optional background scenario thread)
```

- **Background scenario loops** (4 sims): chaos-engine (fault scheduler), ticket-bot (load
  generator), year-timelapse (clock tick), dispenser (drip counter) — each a daemon thread
  with `stop` event; cannot crash the server (exception guard).
- **Compatibility:** legacy ports published as aliases by the group container during
  migration (`9090`, `8181–8183`, `8184/2525`); legacy root endpoints map to the group default sim.
- **Persistence (optional, M4):** append-only JSONL event ring in a named volume.
- **Env:** `FCMS_SIM_GROUP`, `FCMS_SIMS="name1,name2,…"`, `FCMS_DEFAULT_SIM`,
  `FCMS_PORT`; per-sim tuning via `FCMS_<SIM>_*`.

## 3. Full 1-to-1 mapping (38 → 6)

| # | Legacy (port) | New container | New endpoint (canonical) | Compat |
|---|---|---|---|---|
| 1 | sim-cinema-control (9033) | `fcms-sim-hardware-av` :9101 | `/s/cinema-control/*` | — |
| 2 | sim-screen-masking (9001) | `fcms-sim-hardware-av` | `/s/screen-masking/*` | — |
| 3 | sim-3d-cinema-rig (9002) | `fcms-sim-hardware-av` | `/s/3d-cinema-rig/*` | — |
| 4 | sim-vip-seating (9003) | `fcms-sim-hardware-av` | `/s/vip-seating/*` | — |
| 5 | sim-projector-thermals (9004) | `fcms-sim-hardware-av` | `/s/projector-thermals/*` | — |
| 6 | sim-saal-cctv (9005) | `fcms-sim-hardware-av` | `/s/saal-cctv/*` | — |
| 7 | sim-tse-printer (9006) | `fcms-sim-pos-payments` :9102 | `/s/tse-printer/*` | — |
| 8 | sim-pos-hardware (9007) | `fcms-sim-pos-payments` | `/s/pos-hardware/*` | — |
| 9 | sim-customer-display (9008) | `fcms-sim-pos-payments` | `/s/customer-display/*` | — |
| 10 | sim-tip-jar (9009) | `fcms-sim-pos-payments` | `/s/tip-jar/*` | — |
| 11 | sim-cash-recycler (9010) | `fcms-sim-pos-payments` | `/s/cash-recycler/*` | — |
| 12 | pos-simulator (9090) | `fcms-sim-pos-payments` | `/s/pos-payment/*` | `:9090` + `/api/v1/payments/*` |
| 13 | host paypal (8181) | `fcms-sim-pos-payments` | `/s/paypal/*` | `:8181` |
| 14 | host stripe (8182) | `fcms-sim-pos-payments` | `/s/stripe/*` | `:8182` |
| 15 | host credit_card (8183) | `fcms-sim-pos-payments` | `/s/credit-card/*` | `:8183` |
| 16 | sim-nfc-tap (9011) | `fcms-sim-gate-access` :9103 | `/s/nfc-tap/*` | — |
| 17 | sim-gate-turnstile (9016) | `fcms-sim-gate-access` | `/s/gate-turnstile/*` | — |
| 18 | sim-wallet-pass (9021) | `fcms-sim-gate-access` | `/s/wallet-pass/*` | — |
| 19 | sim-webhook-race (9012) | `fcms-sim-chaos-resilience` :9104 | `/s/webhook-race/*` | — |
| 20 | sim-overflow-trigger (9026) | `fcms-sim-chaos-resilience` | `/s/overflow-trigger/*` | — |
| 21 | sim-chaos-engine (9025) | `fcms-sim-chaos-resilience` | `/s/chaos-engine/*` | — |
| 22 | sim-split-brain (9028) | `fcms-sim-chaos-resilience` | `/s/split-brain/*` | — |
| 23 | sim-foyer-signage (9017) | `fcms-sim-foyer-media` :9105 | `/s/foyer-signage/*` | — |
| 24 | sim-trailer-stream (9018) | `fcms-sim-foyer-media` | `/s/trailer-stream/*` | — |
| 25 | sim-pa-intercom (9019) | `fcms-sim-foyer-media` | `/s/pa-intercom/*` | — |
| 26 | sim-wifi-captive (9020) | `fcms-sim-foyer-media` | `/s/wifi-captive/*` | — |
| 27 | sim-concessions-iot (9030) | `fcms-sim-foyer-media` | `/s/concessions-iot/*` | — |
| 28 | sim-dispenser (9031) | `fcms-sim-foyer-media` | `/s/dispenser/*` | — |
| 29 | sim-greta-accessibility (9022) | `fcms-sim-foyer-media` | `/s/greta-accessibility/*` | — |
| 30 | sim-screenreader (9023) | `fcms-sim-foyer-media` | `/s/screenreader/*` | — |
| 31 | sim-contrast-stress (9024) | `fcms-sim-foyer-media` | `/s/contrast-stress/*` | — |
| 32 | sim-sepa-bank (9013) | `fcms-sim-data-finance` :9106 | `/s/sepa-bank/*` | — |
| 33 | sim-datev-validator (9014) | `fcms-sim-data-finance` | `/s/datev-validator/*` | — |
| 34 | sim-dsfinvk-validator (9015) | `fcms-sim-data-finance` | `/s/dsfinvk-validator/*` | — |
| 35 | sim-ticket-bot (9027) | `fcms-sim-data-finance` | `/s/ticket-bot/*` | — |
| 36 | sim-floor-staff (9029) | `fcms-sim-data-finance` | `/s/floor-staff/*` | — |
| 37 | sim-year-timelapse (9032) | `fcms-sim-data-finance` | `/s/year-timelapse/*` | — |
| 38 | host mail (8184/2525) | `fcms-sim-data-finance` | `/s/mail/*` | `:8184`, SMTP `:2525` |

## 4. Resource savings (estimates, basis: idle stdlib RSS ≈ 20 MB/sim)

| Metric | Before | After | Delta |
|---|---|---|---|
| Containers | 38 | 6 (+2 support: mqtt, dozzle) | −84 % |
| Idle RAM | ≈ 770 MB | ≈ 210 MB | −73 % |
| Healthchecks | 38 | 6 | −84 % |
| Loopback binds | 38 | 6 (+5 compat: 9090, 8181–8184, 2525) | −71 % |
| Images | 5 (sim_base, pos-sim, 4 host) | 1 shared | −80 % builds |
| API surface | 38 × 4 endpoints | 6 × (4 + N×4 + `/metrics` + `/group/*`) | same coverage + telemetry |

## 5. Feature & UI/UX upgrades per group (what each sim SHOULD do)

| Group container | Feature upgrades (domain behaviour) | Control-center representation |
|---|---|---|
| `fcms-sim-hardware-av` | masking-curve editor (aspect presets), projector thermal timeline + overheat fault, 3D-rig sync state, VIP-seating occupancy map, CCTV scene state machine | hall schematic with live lamp/thermal gauges, fault badges |
| `fcms-sim-pos-payments` | payment outcome matrix (approve/decline/timeout per provider, already via `pos_terminal_state.json`), TSE signature queue, cash-recycler denomination levels, tip-jar counter, customer-display text lot | POS device strip + provider matrix; one-click outcome toggles |
| `fcms-sim-gate-access` | NFC tap validation states, turnstile open/deny + throughput counter, wallet-pass issuance/expiry | gate flow diagram with live pass-through counters |
| `fcms-sim-chaos-resilience` | fault scheduler (rate/slider), webhook race window, overflow threshold, split-brain vote toggle; auto-reset policy | chaos console: enable/disable per fault, severity sliders, `/reset` all |
| `fcms-sim-foyer-media` | signage playlist state, trailer stream health, PA zone selector, captive-portal session count, IoT concession telemetry, dispenser drip model, a11y probes (Greta flow, screenreader trace, contrast-stress score) | foyer wall view + a11y health lights |
| `fcms-sim-data-finance` | SEPA file status, DATEV/DSFinV-K validation verdicts, ticket-bot load profile (rate/think-time), floor-staff task list, year-timelapse clock speed, SMTP capture inbox | finance pipeline status + bot rate control + captured-mail list |

Common upgrades for every worker: `GET /s/<sim>/state` incl. `last_payload` + `events_total` +
`uptime_s`; `POST /s/<sim>/event` accepts `{event,status,extra,delay_ms}`; per-sim `enabled` toggle;
aggregated `/metrics` for telemetry polling.

## 6. Migration plan (M0–M6, future ACT slices)

| Step | Action | Acceptance |
|---|---|---|
| M0 | Snapshot baseline: `docker ps -a`, `unittest discover`, current sim `/state` dumps | baseline captured, 530 tests green |
| M1 | New `multi_server.py` + Dockerfile in `dev_and_test/services/sim_base/` (SimRegistry, router, workers, metrics) | `py_compile` OK; unit tests for registry/router (new `test_sim_registry.py`) |
| M2 | `docker-compose.sim.consolidated.yml` override with 6 `fcms-sim-*` services (ports 9101–9106 + compat) | `docker compose config -q`; profile `sim-consolidated` up → 6 healthy |
| M3 | Shadow run: legacy 33 + consolidated 6 side by side; contract diff script compares `/state` shapes | parity report: 38/38 endpoints answer, shapes equal |
| M4 | Flip consumers: `integrations.json`, `cinema_control_lib.php`, registry v2 (+legacy view), ContainerControl tree; optionally JSONL persistence | Sim Deck + GUI list 6 groups; existing tests updated; 530 green |
| M5 | Retire legacy fleet from default profile (files kept; profile `sim-legacy`), keep compat ports during grace period | `docker compose --profile sim up` starts 6 only |
| M6 | Docs + final regression: `quality_gate.sh`, `code_audit`, e2e, `verify_rev*`, remove legacy port aliases when unused | full suite green, docs synced |

## 7. Risks & rollback

- **Risk:** consumers hard-code `:900x` endpoints → mitigated by compat ports + `/s/<name>/` aliases.
- **Risk:** single-process failure takes 6 sims down → healthcheck restarts; heavy scenario loops
  bounded; optional `FCMS_SIMS` env lets an operator disable one worker.
- **Rollback:** M5 keeps all legacy files/profile; flip profile back (`sim-legacy`) — no data migration involved.

## 8. Status

Blueprint only. **This audit changed no compose, code, or container files.** Implementation is
planned in report 06 timeline (phase P1).


