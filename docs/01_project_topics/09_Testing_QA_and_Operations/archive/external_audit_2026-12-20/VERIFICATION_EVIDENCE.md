# VERIFICATION_EVIDENCE — Captured results (Rev. 53-56, 20 Dec 2026)

> **Status:** captured · All results were produced in the live Docker dev stack (web container `cinehaus-web`, db container `cinehaus-db`).
> Commands were executed via the container shell; logs were written to `/tmp` during the session.

## 1. Gates per revision

| Rev. | php -l | code_audit.py | Schema import | smoke.sh | Route probes (mgmt 200 / anon 403) |
|---|---|---|---|---|---|
| 53 | 18 files, LINT_RC=0 | clean, exit 0 (after wrapping 44 long lines) | `cinehausdb.sql OK (Rev. 53)` | 42 OK, 0 errors | admin_pricing_rules, admin_loyalty, admin_webhooks: 200 / 403 |
| 54 | 5 files, LINT_RC=0 | clean, exit 0 | `cinehausdb.sql OK (Rev. 54)` | 42 OK, 0 errors | admin_scan: 200 / 403 |
| 55 | 9 files, LINT_RC=0 | clean, exit 0 | `cinehausdb.sql OK (Rev. 55)` | 42 OK, 0 errors | admin_analytics, admin_forecasting: 200 / 403 |
| 56 | 11 files, LINT_RC=0 | clean, exit 0 | `cinehausdb.sql OK (Rev. 56)` | 42 OK, 0 errors | admin_tenant, admin_shifts: 200 / 403 |

## 2. Selected captures (verbatim excerpts)

- Rev. 53 lint: `No syntax errors detected in includes/seats_lock.php` ... `LINT_RC=0`
- Rev. 53 API query token: HTTP 401 `{"error":{"code":"query_token_deprecated",...},"fehler":"...","code":401}`
- Rev. 54 schema check: `INDEX | 2` (index present, 2 columns), `FILM_COLS | LogenPreis=decimal,Preis=decimal`
- Rev. 55 CLI: `php cli/aggregate_kpi.php --all` -> `2026-12-20: 388 bookings, 12889.57 EUR revenue, 13.94% occupancy, 1831.90 EUR snacks`; `TagesKPI` rows: 276
- Rev. 55 route marker checks: `admin_analytics` contains `Kennzahlen`; `admin_forecasting` contains 5x `Prognose`
- Rev. 56 shift flow: POST `aktion=start` -> 200 + `Shift started` + `Aktiv seit`; POST `aktion=end` -> 200 + `Shift ended`
- Rev. 56 anon probes: `tenant_anon=403`, `shifts_anon=403`

## 3. Reproduce

```bash
# syntax (container)
docker exec cinehaus-web php -l index.php
# gate
python3 dev_and_test/tools_dev/code_audit.py
# schema (idempotent)
sudo mariadb -u root < kino/sql/cinehausdb.sql
# smoke
bash dev_and_test/tests/smoke.sh http://localhost:8081
# CLI analytics
php kino/cli/aggregate_kpi.php --all
```

## 4. Notes

- smoke baseline without DB client: 42 OK / 0 errors; with DB client: 47/49 (2 intentional seat-data deviations).
- AI forecasting POST path with a live LLM was not exercised in the dev stack (no provider configured); the graceful error branch was verified by code review only (`UNVERIFIED` end-to-end).
- All verification used fictional test data from `test_credentials.md`.
