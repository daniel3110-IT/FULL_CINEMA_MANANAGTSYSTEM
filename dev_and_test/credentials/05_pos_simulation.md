# 05 · POS (Kassensystem) Simulation Scenarios (Rev. 60A/60C/61)

> Fictional Dev/Test data. Production never reads the simulator file.
>
> **Rev. 61 alternative:** the dedicated container `cinehaus-pos-simulator`
> (`services/pos_payment_simulator/`, profile `sim`, `http://127.0.0.1:9090`) provides the
> same Bar/Karte outcomes over HTTP/JSON when the `pos_sim` flag + `POS_SIM_BASE_URL` are set.
> The file-based state below remains the offline fallback. Details:
> `docs/project/topics/_project-templates/02b_pos_payment_simulator_container.md`.

## Terminal state file

`dev_and_test/simulations/pos_terminal_state.json`

```json
{"karte": "ok"}
```

- Allowed outcomes — `karte`: `ok` · `reject` · `timeout` · `bar`: `ok` · `reject` (default `ok` when the file is missing).
- Read by `app/includes/pos_payment.php` → `pos_terminal_zustand('karte'|'bar')`.
- Written atomically by the control GUI (POS-Simulation panel — Bar & Karte — or CLI):
  `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --set-pos-karte ok|reject|timeout`
  · `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --set-pos-bar ok|reject`
- PHP ignores the file in Production (only reached via the Karte helper path).

## Test accounts / access

| Item | Value |
|---|---|
| Cashier login | `kasse` / `Personal#26` (`box_office`, permission `pos.use`) |
| Route | `?seite=admin_pos` (standalone workspace, 403 for `kunde`/anonymous) |
| Receipt | `?seite=admin_pos_bon&zahlung=<ID_KassenZahlung>` |
| Admin config | `?seite=admin_pos_config` (mgmt / `pos.manage`) |

## Scenario matrix

| # | Scenario | Steps | Expected |
|---|---|---|---|
| 1 | Bar sale | Film → Uhrzeit → Saal → seats → `Sitze reservieren` → Bar, `Gegeben` ≥ Summe → `Zahlung abschließen` | Redirect to `admin_pos_bon`; Bon shows Rückgeld = Gegeben − Summe |
| 2 | Bar — insufficient cash | `Gegeben` < Summe | Error alert, no DB change, locks kept |
| 2b | Bar — simulated reject | GUI → Bar reject (`--set-pos-bar reject`); pay with Bar | Error 「Barzahlung abgelehnt (Simulation: kein Wechselgeld)」, no reservation rows |
| 3 | Karte — ok | state file `{"karte":"ok"}`; pay with Karte | Bon with `TerminalRef` (SIM-…), Status `simuliert` |
| 4 | Karte — reject | GUI → reject (or `--set-pos-karte reject`); pay with Karte | Error 「Karte abgelehnt (Terminal-Simulation)」, no reservation rows |
| 5 | Karte — timeout | GUI → timeout | Error 「Zeitüberschreitung (Simulation)」 |
| 6 | Double seat hold | Two sessions select the same seat | Second sees `already_locked`; seat rendered `gesperrt` |
| 7 | Hold expiry | Wait > 5 min between hold and payment | Checkout error 「Sitzreservierung abgelaufen – bitte Saalplan neu laden.」 |
| 8 | Session open/close | Kasse öffnen (Startbestand 50.00) → sales → `Tagesabschluss` | Summary Bar/Karte; expected drawer = Startbestand + Bar; session `geschlossen` |

## Database inspection

```sql
SELECT * FROM KassenSession ORDER BY ID_KassenSession DESC LIMIT 3;
SELECT * FROM KassenTransaktion ORDER BY ID_KassenTransaktion DESC LIMIT 5;
SELECT * FROM KassenZahlung ORDER BY ID_KassenZahlung DESC LIMIT 5;
SELECT * FROM Sitzsperre WHERE ID_Auffuehrung = <id>;
SELECT * FROM Res_beinh_Platz WHERE ID_Auffuehrung = <id> ORDER BY Reihe, Spalte;
```

## Reset after tests

```bash
python3 dev_and_test/tools_dev/cinehaus_control_gui.py --set-pos-karte ok
python3 dev_and_test/tools_dev/cinehaus_control_gui.py --set-pos-bar ok
```

(Booking rows created by tests are ordinary `Reservierung` rows in the dev DB — reseed
with `php dev_and_test/tes_seed/seed_all.php` / restore the snapshot when a clean state is needed.)
