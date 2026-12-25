# Slice 02b — Dedicated POS Payment Simulator Container (`cinehaus-pos-simulator`) — Rev. 61

> **Workstream:** Dev/Test only — Production stays simulator-free
> **PLAN:** `qwen/qwen3.6-plus` → **ACT:** `deepseek/deepseek-v4.1-flash-1214`
> **Status:** implemented in code (see §8 file map) — gates UNVERIFIED (host shell hung)
> Active roles: Discovery & Domain Analyst · System Architect · Infrastructure Architect ·
> Backend Developer · Frontend Developer · Security Auditor · FinOps Controller

## 1. Scope & Non-Goals

**In scope:** an isolated Docker container simulating a card terminal (`Karte`) and a cash
drawer / change calculator (`Bar`) via HTTP/JSON; PHP gateway client; Admin POS config
integration; control GUI integration; Dev/Test vs. Production boundary.

**Non-goals:** real ZVT-OPI protocol; fiscal/TSE certification (documented limitation);
replacing the existing paypal/stripe/credit_card/mail simulators (ports 8181–8184).

## 2. Architecture

```mermaid
flowchart TD
    KAS["Kassensystem (admin_pos)"]
    ADM["Admin-Interface (admin_pos_config)"]
    GUI["cinehaus_control_gui.py"]
    SIM["cinehaus-pos-simulator (Docker, profile sim)"]
    DB[("MariaDB cinemagsys")]

    KAS -->|"POST /api/v1/payments/card/authorize"| SIM
    KAS -->|"POST /api/v1/payments/cash/settle"| SIM
    KAS -->|"GET /health"| SIM
    ADM -->|"GET /health + POST config/reset"| SIM
    GUI -->|"compose start/stop/restart"| SIM
    GUI -->|"GET /health"| SIM
    KAS -->|"seat locks / bookings"| DB
```

### 2.1 Payment state machine

```mermaid
stateDiagram-v2
    [*] --> INITIATED: cashier selects payment
    INITIATED --> WAITING: Bar or Karte chosen
    WAITING --> APPROVED: bar settled | card approved
    WAITING --> DECLINED: bar rejected | card declined
    WAITING --> TIMEOUT: no response (5 s limit)
    WAITING --> CANCELLED: cashier aborts
    APPROVED --> SETTLED: booking commit + receipt
    DECLINED --> WAITING: retry (seat holds stay active)
    TIMEOUT --> WAITING: retry (seat holds stay active)
    CANCELLED --> [*]: holds released after TTL
```

### 2.2 Edge-case matrix

| Case | Rule / expected |
|---|---|
| Simulator container stopped | `file_get_contents` fails → `terminal_offline` → gateway falls back to the local helpers (core-first) |
| Card timeout (no answer > 5 s) | `stream_context` timeout → `terminal_offline` → local fallback; booking stays consistent |
| Duplicate POST (same `idempotency_key`) | Simulator returns the cached response (5 min) |
| Cash < amount due | Simulator returns `rejected` `INSUFFICIENT_TENDER`; no drawer event, no booking |
| Bar preset `declined` | Simulator returns `DRAWER_ERROR` (simulated drawer malfunction) |
| `pos_sim` flag OFF or `POS_SIM_BASE_URL` empty | `pos_zahlung_gateway()` → local `pos_zahlung_bar/karte` (file simulator) |
| Production | `services/` + `sim` profile not deployed; no network call |

## 3. Container Specification

### 3.1 Files (repo root)

```
services/pos_payment_simulator/
├── Dockerfile          # python:3.12-alpine, non-root (possim), HEALTHCHECK, no pip
├── server.py           # stdlib-only microservice (ThreadingHTTPServer)
└── requirements.txt    # empty — zero dependencies
```

### 3.2 Compose service (appended to `dev_and_test/docker_containers/docker-compose.yml`)

```yaml
  pos-simulator:
    build: ../../services/pos_payment_simulator
    container_name: cinehaus-pos-simulator
    restart: "no"
    profiles: ["sim"]
    networks: [ch_core, ch_edge]
    logging: *dev-logging
    ports:
      - "127.0.0.1:9090:9090"          # loopback only (dev laptop)
    environment:
      SIM_PRESET: ${POS_SIM_PRESET:-auto}
      SIM_DELAY_MIN_MS: "200"
      SIM_DELAY_MAX_MS: "1500"
    healthcheck:
      test: ["CMD", "wget", "-qO-", "http://localhost:9090/health"]
      interval: 10s
      timeout: 3s
      retries: 3
      start_period: 5s
```

### 3.3 Environment variables

| File | Variable | Purpose |
|---|---|---|
| `dev_and_test/docker_containers/.env.example` | `POS_SIM_PORT`, `POS_SIM_PRESET` | container port + startup preset (`auto`) |
| root `.env.example` | `POS_SIM_BASE_URL` | PHP gateway target (empty in Production) |
| root `.env.example` | `CINEHAUS_INTEGRATION_POS_SIM=0` (comment) | integration flag (json → env → OFF) |

## 4. HTTP/JSON API Contract (port 9090)

| Method | Path | Purpose |
|---|---|---|
| GET | `/health` | `{status, preset, transactions}` |
| GET | `/api/v1/simulator/config` | current preset + delay window |
| POST | `/api/v1/simulator/config` | `{"preset": "auto|approved|declined|timeout|insufficient_funds|random_realistic"}` |
| GET | `/api/v1/simulator/transactions` | last 50 simulated transactions |
| POST | `/api/v1/simulator/reset` | clears transaction log + idempotency cache |
| POST | `/api/v1/payments/card/authorize` | Karte |
| POST | `/api/v1/payments/cash/settle` | Bar |

### 4.1 `card/authorize`

Request: `transaction_id`, `idempotency_key`, `amount_cents`, `currency` (`EUR`),
`terminal_id` (`TERM-01`), `simulated_outcome` (`auto|approved|declined|insufficient_funds|timeout`),
`delay_ms`.

Response (approved): `{status: "approved", auth_code, masked_pan, scheme, terminal_receipt_text, timestamp}`.
Response (declined): `{status: "declined", auth_code: "", error_code, error_message}`.
Response (timeout): `{status: "timeout", error_message}`.

### 4.2 `cash/settle`

Request: `transaction_id`, `idempotency_key`, `amount_due_cents`, `amount_tendered_cents`,
`register_id` (`KASSE-01`), `simulate_drawer_jam`.

Response (settled): `{status: "settled", change_cents, change_breakdown: [{denomination, count}], drawer_opened, receipt_text, timestamp}`.
Response (rejected): `{status: "rejected", error_code: "INSUFFICIENT_TENDER|DRAWER_ERROR", error_message}`.

## 5. PHP Integration

### 5.1 `app/includes/pos_payment_client.php` (new)

- `final class PosPaymentClient` — `health()`, `authorizeCard()`, `settleCash()`,
  `setPreset()`, `getTransactions()`, `reset()`; JSON over `file_get_contents` stream
  context (timeout 5000 ms, `ignore_errors`), returns `['status' => 'terminal_offline']`
  on transport failure.
- `pos_zahlung_gateway(string $art, float $summe, float $gegeben): array` — dispatch:
  - `integration_enabled('pos_sim')` **and** `POS_SIM_BASE_URL` set → HTTP call.
  - `settled` / `approved` → gateway result; `terminal_offline` → local fallback
    (`pos_zahlung_bar` / `pos_zahlung_karte`, file simulator); other → error return.
  - flag OFF / URL empty → local helpers (unchanged behaviour).

### 5.2 `app/includes/pos_booking.php` (modified)

- Requires `pos_payment_client.php`.
- Payment validation now: `$zahlung = pos_zahlung_gateway($zahlungsart, $summe, $gegeben);`
  (single call site; server-side sums unchanged).

## 6. Admin-Interface POS Configuration (`admin_pos_config`)

- `pos_config.json` extended: `simulator_mode` (`disabled|dev_simulator|manual_offline`),
  `simulator_url` (`http://127.0.0.1:9090`), `register_id` (`KASSE-01`), `terminal_id` (`TERM-01`).
- New POST actions (CSRF + `audit('pos_simulator_test', …)`):
  - `sim_test_health` → `PosPaymentClient::health()`
  - `sim_test_payment` → `authorizeCard('ADMIN-TEST-…', 1)` (1-cent test)
  - `sim_preset` → `setPreset(<select>)`
- View: simulator settings row inside the main form + new card
  "Zahlungssimulator-Container — Test & Status" with buttons and a JSON `<pre>` result.

## 7. Control GUI (`cinehaus_control_gui.py`) + Registry

- `stack_registry.json`: new service `pos-simulator` — profile `sim`, tier `tool`,
  `default_on: false`, `ram_mb: 64`, endpoint `localhost:9090`, `group: "tools"`
  (appears in group 3 "Tools & Simulation" with standard Start/Stop/Restart row).
- Sidebar POS-Simulation panel: quick buttons **Sim ▶** / **Sim ■** calling
  `service_action("pos-simulator", "start"|"stop")`.
- The existing file-based outcome toggles (Bar/Karte → `pos_terminal_state.json`)
  remain as the offline file simulator fallback.

## 8. Dev/Test vs. Production Boundary

| Environment | Container | Code path |
|---|---|---|
| Dev/Test, flag `pos_sim` + URL | `cinehaus-pos-simulator` (profile `sim`) | `PosPaymentClient` HTTP |
| Dev/Test, flag OFF / URL empty | possibly stopped | local `pos_zahlung_*` helpers |
| Production | not deployed (no `services/`, no `sim` profile) | local helpers; no network calls |

## 9. File Change Map (executed)

| File | Action |
|---|---|
| `services/pos_payment_simulator/server.py` | NEW — stdlib HTTP microservice |
| `services/pos_payment_simulator/Dockerfile` | NEW — python:3.12-alpine, non-root, healthcheck |
| `services/pos_payment_simulator/requirements.txt` | NEW — empty (zero deps) |
| `dev_and_test/docker_containers/docker-compose.yml` | ADD `pos-simulator` service (profile `sim`) |
| `dev_and_test/docker_containers/.env.example` | ADD `POS_SIM_PORT`, `POS_SIM_PRESET` |
| `.env.example` | ADD `POS_SIM_BASE_URL`, `CINEHAUS_INTEGRATION_POS_SIM` |
| `dev_and_test/tools_dev/stack_registry.json` | ADD `pos-simulator` entry (group `tools`) |
| `app/includes/pos_payment_client.php` | NEW — client + `pos_zahlung_gateway()` |
| `app/includes/pos_booking.php` | MODIFY — gateway call |
| `app/controllers/admin_pos_config.php` | EXTEND — simulator settings + test actions |
| `app/views/admin_pos_config.php` | EXTEND — settings fields + test card |
| `dev_and_test/tools_dev/cinehaus_control_gui.py` | EXTEND — Sim ▶/■ quick buttons |
| `docs/03_guides/GUIDE_Test_Environment.md` | ADD start commands (4b) |
| `docs/01_project_topics/01_Vision_and_Concept/05_topic_intake_queue.md` | ADD §6 |
| `docs/01_project_topics/01_Vision_and_Concept/06_active_tasks_and_checklist.md` | ADD S5 tasks |
| `docs/01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` | ADD §16 |

## 10. Verification Commands

```bash
# Start + health
(cd dev_and_test/docker_containers && docker compose --profile sim up -d pos-simulator)
curl -s http://127.0.0.1:9090/health

# Card authorization
curl -s -X POST http://127.0.0.1:9090/api/v1/payments/card/authorize \
  -H "Content-Type: application/json" \
  -d '{"transaction_id":"TEST-001","idempotency_key":"uuid-1","amount_cents":1299,"currency":"EUR","terminal_id":"TERM-01"}'

# Cash settlement
curl -s -X POST http://127.0.0.1:9090/api/v1/payments/cash/settle \
  -H "Content-Type: application/json" \
  -d '{"transaction_id":"TEST-002","idempotency_key":"uuid-2","amount_due_cents":1299,"amount_tendered_cents":2000,"register_id":"KASSE-01"}'

# Preset switch + reset
curl -s -X POST http://127.0.0.1:9090/api/v1/simulator/config -d '{"preset":"declined"}'
curl -s -X POST http://127.0.0.1:9090/api/v1/simulator/reset

# Gates
python3 dev_and_test/tools_dev/code_audit.py
python3 dev_and_test/tools_dev/php_lint_fallback.py kino
python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check
python3 -m unittest discover -s dev_and_test/tests -p 'test_pos_payment_simulator.py' -v

# One-command runner (all gates + container checks; SKIP_DOCKER=1 / SKIP_DB=1 to skip)
bash dev_and_test/tests/verify_rev59_61.sh
```

