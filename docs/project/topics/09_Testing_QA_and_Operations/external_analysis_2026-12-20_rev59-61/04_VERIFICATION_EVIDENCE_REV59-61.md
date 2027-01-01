# Verification Evidence — Rev. 59–61

## 1. Status

**ALL automated gates are UNVERIFIED.** The host terminal integration hung in every
AI session (commands submitted, no output returned). Every change was verified by
**read-back** (targeted `read_files` line-range checks) — never by executing tests.

## 2. One-command runner (recommended first step for the reviewer)

```bash
bash dev_and_test/tests/verify_rev59_61.sh
```

Runner behaviour (`dev_and_test/tests/verify_rev59_61.sh`):

| Step | Command | Expected |
|---|---|---|
| static gate | `python3 dev_and_test/tools_dev/code_audit.py` | exit 0 |
| static gate | `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` | 0 findings |
| unit tests | `python3 -m unittest discover -s dev_and_test/tests -p 'test_pos_payment_simulator.py'` | 10 ok |
| GUI model | `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check` | exit 0, `pos-simulation` line shows `bar=ok · karte=ok` |
| quality gate | `bash dev_and_test/tests/quality_gate.sh` (if present) | green |
| schema | `sudo -n mariadb -u root < app/sql/cinehausdb.sql` | idempotent, 0 errors |
| container | `cd dev_and_test/docker_containers && docker compose --profile sim up -d --build pos-simulator` | healthy |
| container | `curl -fsS http://127.0.0.1:9090/health` | `{"status":"healthy",...}` |
| container | POST `card/authorize` (1299 cents) | contains `"status": "approved"` |
| container | POST `cash/settle` (due 1299, tendered 2000) | contains `"change_cents": 701` |

Switches: `SKIP_DOCKER=1` (skip container checks), `SKIP_DB=1` (skip schema import).
Static-only run: `SKIP_DOCKER=1 SKIP_DB=1 bash dev_and_test/tests/verify_rev59_61.sh`.
Exit code 0 = all green; 1 = at least one FAIL (result list names the failing check).

## 3. Manual smoke checklist (after gates)

| Slice | Check | Expected |
|---|---|---|
| S1 | open Management-Interface | `<aside>` sidebar visible with KI-Leiste placeholder; nav groups collapsible; "Was ist jetzt zu tun?" is first section |
| S1 | `?seite=admin_statistics` | filter bar (`q/von/bis/status`) works; charts collapsible; 2nd load < 60 s served from cache |
| S1 | `?seite=admin_receipts&vorschau=<ID>` | preview + layout controls persist + change rendering; page switcher visible |
| S2 | login `kasse` / `Personal#26` → `?seite=admin_pos` | 200, standalone muted UI, no site header/footer |
| S2 | seat select → reserve → bar pay | `Sitzsperre` row created then removed; `KassenTransaktion` + `KassenZahlung` + `Reservierung` rows exist; redirect to `admin_pos_bon` |
| S2 | `kunde` / anonymous → `admin_pos` | 403 |
| S3 | `?seite=admin_external_links` as mgmt | CRUD works incl. `${VAR}` validation |
| S3 | `?seite=admin_saas_links` as `lbergmann` | only group-matching links visible; `kunde` → 403 |
| S4 | `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --set-pos-bar reject` | JSON now `{"karte":"ok","bar":"reject",...}`; POS bar payment rejected with simulation message |
| S5 | `--profile sim up` + health + card + cash curl | see §2 table |

## 4. Static read-back evidence already captured (samples)

| File | Checked |
|---|---|
| `app/includes/pos_booking.php` L90–171 | gateway return keys (`rueckgeld`/`terminal_ref`/`fehler`) match all downstream uses |
| `app/controllers/admin_pos_config.php` (full) | braces/if-blocks balanced; actions registered |
| `app/views/admin_pos_config.php` L70–112 | main section closes before new test card; PHP tags balanced |
| `services/pos_payment_simulator/server.py` L1–246 | Python syntax inspected; handler + main closed |
| `dev_and_test/tools_dev/stack_registry.json` | JSON structure + commas valid incl. `pos-simulator` |
| `dev_and_test/credentials/credentials.json` | valid incl. per-type `outcomes` block |
| `dev_and_test/docker_containers/integrations.example.json` | valid incl. `"pos_sim": true` |

## 5. Known non-execution warnings

- `php -l` on the host is **UNVERIFIED** (php CLI missing or shell dead) — use `php_lint_fallback.py`.
- Container checks need Docker Engine on the reviewer host.
- Schema import needs a local MariaDB with root access.
