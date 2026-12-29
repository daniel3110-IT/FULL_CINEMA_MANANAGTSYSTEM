# Simulation & Plugin Controller Protocol (Rev. 112)

Binding operating rules for anyone (human or AI agent) running simulations in
this repository. Applies to the simulator fleet, `simctl.sh`, the Management
Center page `admin_sim_containers` and the ContainerControl GUI.

## 1. Core constraints

| # | Rule |
|---|---|
| 1 | **Strict event limit** — never more than **10 simulation events (functions)** per cycle/scenario. The limit applies to **functions**, NOT containers. |
| 2 | **One container, many functions** — a single simulation container may simulate several functions of the group event simultaneously (`controller.container_hosts_multiple_functions = true`). |
| 3 | **Group-first** — bundle multiple interconnected functions into **one group event** instead of firing many single, isolated events. |
| 4 | Group events count against the 10-event (function) budget; a group event may cover several functions. |
| 5 | **Configurable in the Management Center** — the event budget is displayed/configurable in the website (System & Infrastruktur → Simulation & Test-Container); stored in `sim_state.json` → `controller.max_events_per_cycle`. |
| 6 | **Individual + parallel selection** — each function can be selected individually and may run in parallel with the others inside the same or different containers. |

## 2. Plugin & function management workflow

For every function needed by a group event, in this exact order:

1. **Load & Configure** — load the plugin that implements the function and apply its configuration parameters.
2. **Sequential activation** — enable and verify **one function at a time**; never switch all functions on in one go. Continue until every required function of the group event is active.
3. **State tracking** — record per function: `Plugin Loaded -> Configured -> ACTIVE` before moving to the next function.

## 3. Execution protocol (per simulation)

1. **Define the group event** — combine the required actions (stay within the 10-event limit).
2. **List required functions** — all functions the group event needs.
3. **Iterative plugin setup** — for each function: load → configure → activate → confirm ready.
4. **Run simulation** — execute the group event only after every function is confirmed active.

## 4. Output format

```
Active Group Event: <name/id> (Count: X/10)
Plugin Status:
  <Function 1>: Plugin Loaded -> Configured -> ACTIVE
  <Function 2>: Plugin Loaded -> Configured -> ACTIVE
Simulation Output: <result of the combined group event>
```

## 5. Container count & bundle plan (Rev. 112)

**Inventory:** 39 simulation containers (34 `sim-*` services in
`docker-compose.sim.yml` + `cinemagsys-pos-simulator` + 4 host mocks
paypal/stripe/credit_card/mail).

**Target:** at most **10** simulation containers — functions are bundled:
one container can run **several to all functions of its bundle in parallel**.

| # | Bundle | Group | Functions |
|---|---|---|---|
| 1 | `sim-bundle-hardware` | hardware | 6 |
| 2 | `sim-bundle-pos` | pos | 5 |
| 3 | `sim-bundle-gate` | gate | 3 |
| 4 | `sim-bundle-chaos` | chaos | 4 |
| 5 | `sim-bundle-foyer` | foyer | 6 |
| 6 | `sim-bundle-a11y` | a11y | 3 |
| 7 | `sim-bundle-data` | data | 6 |
| 8 | `sim-bundle-transit` | transit | 1 |
| 9 | `sim-bundle-payment` | payment | 4 |
| 10 | `sim-bundle-mail` | mail | 1 |

Authoritative mapping: `dev_and_test/simulations/sim_state.json` →
`container_bundles.bundles` (10 bundles · 39 functions total).

**Bundle containers:** `dev_and_test/docker_containers/docker-compose.sim-bundles.yml`
— 10 bundle services (`sim-bundle-*`), built from the `sim_bundle` multiplexer
(`dev_and_test/services/sim_bundle/server.py`, one container serves several
functions in parallel). Old per-function DNS names stay resolvable (network aliases).

```bash
docker compose -f docker-compose.sim-bundles.yml --profile "*" up -d
python3 main.py --start-bundle sim-bundle-pos
python3 main.py --start-all-bundles
```

## 6. Mapping to the existing simulator infrastructure

| Protocol concept | CINEHAUS artefact |
|---|---|
| Group event | A scenario profile in `dev_and_test/simulations/sim_state.json` (e.g. `weekend_rush`, `pos_stress_test`, `low_traffic`, `full_test_suite`) |
| Function / plugin | One simulator service from `dev_and_test/docker_containers/docker-compose.sim.yml` (grouped: hardware · pos · gate · chaos · foyer · a11y · data · transit) |
| Activation step | `simctl.sh fleet up <group>` · `simctl.sh start <service>` · Management Center `admin_sim_containers` container actions |
| Event budget | `controller.max_events_per_cycle = 10` in `sim_state.json` |
| Auto-stop | `auto_stop_min` per profile in `sim_state.json` |

**Configuration rule (unchanged):** simulation configuration (profiles, load,
mock datasets, auto-stop) is edited only via the Management Center website —
the runtime (website + `simctl.sh` + ContainerControl) consumes the saved state.
