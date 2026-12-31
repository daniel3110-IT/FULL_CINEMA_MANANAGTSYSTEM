# simulations/ — CINEHAUS test simulator system (Rev. 24)

Central, reusable environment for **ephemeral test simulations** of
services used by the cinema website: payment providers and mail delivery.
Each service is a standalone, dependency-free mock container
(Python stdlib, no pip in the image).

> **Rev. 112 — Simulation & Plugin Controller Protocol:** see
> [`SIMULATION_CONTROLLER_PROTOCOL.md`](SIMULATION_CONTROLLER_PROTOCOL.md)
> (max 10 events per cycle, group-first, load → configure → activate one
> function at a time).

## Structure

```
simulations/
  README.md                  this document
  simctl.sh                  helper script (start/stop/status/list/logs/clean)
  _common/
    fake_data.py             shared fake data (Luhn-valid cards, accounts, txn IDs)
  paypal/                    Dockerfile · server.py     port 8081
  stripe/                    Dockerfile · server.py     port 8082
  credit_card/               Dockerfile · server.py     port 8083
  mail/                      Dockerfile · server.py     HTTP 8084 + SMTP 2525
  _data_store/            (gitignored) local runtime artifacts
```

Conventions: container name is always `cinehaus-sim-<service>`, build context is
always the `simulations/` directory (so `_common/` can be included in the image).

## Usage

```bash
# Start a single simulator (ephemeral: --rm, deletes itself on stop)
bash dev_and_test/simulations/simctl.sh start stripe      # → http://localhost:8082
bash dev_and_test/simulations/simctl.sh start paypal      # → http://localhost:8081
bash dev_and_test/simulations/simctl.sh start credit_card # → http://localhost:8083
bash dev_and_test/simulations/simctl.sh start mail        # → http://localhost:8084 (web/API), SMTP :2525

# Status / logs / stops
bash dev_and_test/simulations/simctl.sh status|logs <service>|--all
bash dev_and_test/simulations/simctl.sh stop <service>|--all
bash dev_and_test/simulations/simctl.sh clean             # force-delete leftover containers
```

In the web UI the same is available under **Administration → System → Simulations**
(role `mgmt` only; services are whitelist-based, every call is audit-logged). Without
Docker access for the webserver, `simctl.sh` remains the fallback on the host.

## POS card-terminal simulation (Rev. 60A/60C)

`pos_terminal_state.json` drives the Kassensystem card payment outcome (Dev/Test only):

```json
{"karte": "ok"}
```

- Outcomes — `karte`: `ok` · `reject` · `timeout` · `bar`: `ok` · `reject` (default `ok` when the file is missing).
- Read by `app/includes/pos_payment.php` (`pos_terminal_zustand('karte'|'bar')` → `pos_zahlung_karte()` / `pos_zahlung_bar()`).
- Toggled by the Control Center GUI (sidebar panel "POS-Simulation" — Bar & Karte) or headless:
  `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --set-pos-karte reject` ·
  `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --set-pos-bar reject`
- Scenarios & DB inspection: `dev_and_test/credentials/05_pos_simulation.md`.

## API shape (payment simulators, uniform)

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/health` | liveness (`{"status":"ok"}`) |
| GET | `/api/fake_data` | all generated fake test data (card/account/txn samples) |
| POST | `/api/zahlung` | `{"betrag":42.5,"waehrung":"EUR","anbieter":"stripe"?, "karte"?}` → `{"transaktion_id","status":"bestätigt\|fehlgeschlagen","grund"?}` |

The `mail` simulator additionally:

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/send` | `{"an","von","betreff","text","anlage_b64"?}` — capture a mail |
| GET | `/api/mails` | list of captured mails (metadata) |
| GET | `/api/mails/<id>` | complete mail (incl. attachment base64) |
| DELETE | `/api/mails` | empty the mailbox |
| – | SMTP :2525 | real SMTP intake (EHLO/AUTH LOGIN accepted, DATA captured) |

## Fake test data

All data is **fictional** and follows recognizable sandbox conventions
(official role models: Stripe test cards such as `4242 4242 4242 4242`,
PayPal sandbox accounts, Luhn-valid card numbers). It is regenerated on
every container start and documented in the intentionally committed
file **`test_credentials.md`** ("Payment simulators" section plus snapshots
added by the CLI seeder) — since everything there is fictional, the file
may live in the repo. The values exist for local simulation only and are
never valid for real transactions.

## Gastro simulation bundle (Rev. 122)

`sim-bundle-gastro` (`docker-compose.sim-bundles.yml`, profile `sim`) serves the
Gastronomie Management simulator functions on ports 9035–9037:

| Function | Port | Scenario |
|---|---|---|
| `sim-gastro-floor` | 9035 (health) | Table & reservation life cycle (F-036 S1) |
| `sim-gastro-kds` | 9036 | KDS & counter order flow + BarPreorder pickups (F-036 S2) |
| `sim-gastro-stock` | 9037 | Inventory & stock depletion (F-036 S3) |

Container health: inherited `HEALTHCHECK` of the `sim_bundle` image (`wget` on
`http://127.0.0.1:${SIM_HEALTH_PORT}/health`). Registered in the ContainerControl
registry (`dev_and_test/cinema_containercontrol_py/container_registry.json` +
`app/cache/container_registry.json`) and in `sim_state.json` (bundle 11/11).
CLI: `python3 dev_and_test/cinema_containercontrol_py/cli.py healthcheck sim-bundle-gastro`.