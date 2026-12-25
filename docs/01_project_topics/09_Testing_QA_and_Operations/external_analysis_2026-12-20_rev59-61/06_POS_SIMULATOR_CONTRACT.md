# POS Simulator Container — HTTP/JSON Contract (Rev. 61)

Base URL (dev): `http://127.0.0.1:9090` · Container `cinehaus-pos-simulator` · profile `sim` · stdlib Python 3.12.

## Endpoints

| Method | Path | Purpose |
|---|---|---|
| GET | `/health` | `{"status":"healthy","preset":"auto","transactions":N}` |
| GET | `/api/v1/simulator/config` | current preset + delay window + available presets |
| POST | `/api/v1/simulator/config` | `{"preset":"auto|approved|declined|timeout|insufficient_funds|random_realistic"}` |
| GET | `/api/v1/simulator/transactions` | `{count, transactions:[last 50]}` |
| POST | `/api/v1/simulator/reset` | clears transactions + idempotency cache → `{status:"reset", cleared_transactions:N}` |
| POST | `/api/v1/payments/card/authorize` | Karte |
| POST | `/api/v1/payments/cash/settle` | Bar |

## `POST /api/v1/payments/card/authorize`

Request:
```json
{"transaction_id":"T-1","idempotency_key":"uuid","amount_cents":1299,"currency":"EUR",
 "terminal_id":"TERM-01","simulated_outcome":"auto","delay_ms":800}
```
Responses:
- approved: `{"status":"approved","auth_code":"AUTH-…","masked_pan":"**** **** **** 4242","scheme":"GIROCARD","terminal_receipt_text":"…","timestamp":"…"}`
- declined: `{"status":"declined","auth_code":"","error_code":"INSUFFICIENT_FUNDS|DECLINED","error_message":"Transaction declined"}`
- timeout: `{"status":"timeout","error_message":"No response from terminal within the timeout period"}`

## `POST /api/v1/payments/cash/settle`

Request:
```json
{"transaction_id":"T-2","idempotency_key":"uuid","amount_due_cents":1299,
 "amount_tendered_cents":2000,"register_id":"KASSE-01","simulate_drawer_jam":false}
```
Responses:
- settled: `{"status":"settled","change_cents":701,"change_breakdown":[{"denomination":"5 EUR","count":1},…],"drawer_opened":true,"receipt_text":"…","timestamp":"…"}`
- rejected: `{"status":"rejected","error_code":"INSUFFICIENT_TENDER|DRAWER_ERROR","error_message":"…"}`

## Presets

| Preset | Effect |
|---|---|
| `auto` | honour `simulated_outcome` from the request (default approved) |
| `approved` | every card call approved; cash always settles |
| `declined` | every card call declined; cash → `DRAWER_ERROR` |
| `timeout` | every card call timeout |
| `insufficient_funds` | every card call declined `INSUFFICIENT_FUNDS` |
| `random_realistic` | 85 % approved / 10 % declined / 5 % timeout |

## Behavioural guarantees

- **Idempotency:** same `idempotency_key` within 5 min → cached response, no double execution.
- **Latency simulation:** `SIM_DELAY_MIN_MS`..`SIM_DELAY_MAX_MS` (default 200–1500 ms).
- **Euro breakdown:** 500 EUR … 1 ct denominations.
- **Env:** `SIM_PRESET`, `SIM_DELAY_MIN_MS`, `SIM_DELAY_MAX_MS`, `SIM_PORT` (9090).

## PHP client mapping (`app/includes/pos_payment_client.php`)

| Method | Call |
|---|---|
| `health()` | GET `/health` |
| `authorizeCard($tx, $cents, …)` | POST card/authorize (fresh idempotency key) |
| `settleCash($tx, $due, $tendered, …)` | POST cash/settle |
| `setPreset($preset)` | POST simulator/config |
| `getTransactions()` / `reset()` | GET transactions / POST reset |

`pos_zahlung_gateway($art, $summe, $gegeben)` — used by `pos_booking.php`:
flag `pos_sim` ON + `POS_SIM_BASE_URL` set → HTTP; `terminal_offline` → local helpers
(`pos_payment.php` file simulator); flag OFF → local helpers.

## Activation (Dev/Test)

```bash
(cd dev_and_test/docker_containers && docker compose --profile sim up -d pos-simulator)
# flag pos_sim: integrations.json {"flags":{"pos_sim":true}} or CINEHAUS_INTEGRATION_POS_SIM=1
# root .env: POS_SIM_BASE_URL=http://127.0.0.1:9090
```
