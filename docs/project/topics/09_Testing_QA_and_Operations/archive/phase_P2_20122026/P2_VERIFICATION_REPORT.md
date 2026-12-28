# Phase P2 — Verification Report (2026-12-20)

> **Executor:** ACT-mode agent (`deepseek/deepseek-v4.1-flash-1214`)
> **Audit baseline:** `docs/reference/deepdrift_reports/Report_19122026/`
> **Evidence rule:** every gate below shows the command + exit code + key line.

## Gate results

| Gate | Command | Exit | Result |
|---|---|---|---|
| Static unit (all) | `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` | 0 | 155 tests OK |
| Phase P2 static | `python3 -m unittest discover -s dev_and_test/tests -p 'test_phase2_p2_regressions.py'` | 0 | 29 tests OK |
| Code audit | `python3 dev_and_test/tools_dev/code_audit.py` | 0 | `code_audit: clean – baseline-tolerated.` |
| Code audit baseline | `… code_audit.py --update-baseline` | 0 | 465 pre-existing findings recorded; 0 P2-regression rules |
| Shell syntax (nc-provision) | `bash -n dev_and_test/docker_containers/bin/nc-provision.sh` | 0 | OK |
| Shell syntax (e2e booking) | `bash -n dev_and_test/tests/e2e_booking_form.sh` | 0 | OK |
| PHP lint (`php -l`) — live container | Docker API exec in `cinehaus-web`: `php -l /var/www/html/<file>` over 22 modified files | 0 | **22/22 OK**, "No syntax errors detected" |
| Smoke (live stack) | `bash dev_and_test/tests/smoke.sh http://localhost:8081` | 0 | **42 OK, 0 Fehler** (DB subset skipped — no `mariadb` client on the host) |
| E2E core-only (live) | `bash dev_and_test/tests/e2e_core_only.sh` | 0 | **PASS=21 FAIL=0** |
| E2E RBAC (live) | `bash dev_and_test/tests/e2e_rbac.sh` | 0 | **PASS=32 FAIL=0** |
| E2E booking form (live, PRG) | `bash dev_and_test/tests/e2e_booking_form.sh` | 0 | **PASS=9 FAIL=0** — POST 302→200 "Reservierung gespeichert" |

### Notes
- `pytest` is not installed on this host (`No module named pytest`), so the
  unittest runner from `05_MASTER_IMPLEMENTATION_PLAN_PHASES.md` was used.
- The widened `code_audit.py` finds 465 pre-existing style findings
  (long-line=430, sql-interpolation=5, strict-types=30). They are recorded in
  `dev_and_test/tools_dev/code_audit_baseline.txt`; the new P2 regression
  rules (`cbc-encrypt`, `curl-close`, `emulate-prepares`, `curl-timeout`)
  have **0** findings and are not baselined.

## Live Docker stack verification (2026-12-20)

The Cline shell has no `docker`/`php` binary; the live stack was verified through
the Docker Engine API over `/var/run/docker.sock` (Engine 29.1.3, API 1.52)
plus host `curl` against `http://localhost:8081`.

- Container inventory: 13 running (`cinehaus-web`, `cinehaus-db`,
  `cinehaus-nextcloud(-db)`, ldap/lam/collabora/redis/stalwart, 4 simulators).
- `php -l` inside `cinehaus-web` (mounts `kino/` live): 22/22 modified files OK.
- e2e results as in the gate table; probe booking rows cleaned up afterwards
  (0 remaining `Reservierung` rows for `booking-form-test@example.org`).

### N-02 (Nextcloud) — live root cause and repair

Observed state before the fix: `cinehaus-nextcloud` running but
`health=unhealthy`, `GET http://localhost:8080/status.php` → **500**;
`occ status` → `SQLSTATE[HY000] [1045] Access denied for user
'nextcloud_app'@'172.19.0.8' (using password: YES)`.

Root cause: the persisted `nextcloud_data` volume carried a **stale
`config.php`** from the pre-Rev-45 shared-MariaDB setup:
`dbtype=mysql`, `dbhost=db`, `dbuser=nextcloud_app`, `pwlen=18`,
`installed=true`. Nextcloud was connecting to the MariaDB `db` (MySQL error
1045), never to the dedicated PostgreSQL `nextcloud-db` (which had 0 tables).

Live repair (executed):
1. Backup + move `config/config.php` → `config.php.stale-mariadb.bak` (as www-data).
2. `occ maintenance:install -n --admin-user NCAdmin --admin-pass … --data-dir
   /var/www/html/data --database pgsql --database-name nextcloud_db
   --database-user nextcloud_app --database-host nextcloud-db --database-pass …`
   → exit 0, PostgreSQL `nextcloud_db` now has **139 tables**, new `config.php` (pgsql).
3. `occ config:system:set trusted_domains 0..4` from `NEXTCLOUD_TRUSTED_DOMAINS`.
4. Container restart (before-starting hook `50-cinehaus-custom.sh` runs hardening/apps).

After the repair: `occ status` → `installed: true` (35.0.4),
`GET http://localhost:8080/status.php` → **200**, container **running / healthy**.

Code fix folded back into `dev_and_test/docker_containers/bin/nc-provision.sh`:
- 5.5 — idempotent PostgreSQL role/password/DB sync (socket, no password needed).
- 5.6 — stale-config detection (`dbtype != pgsql` or `dbhost != nextcloud-db`)
  → backup + PostgreSQL `occ maintenance:install` + trusted domains.

## Manual re-run runbook (optional — all gates already executed above)

```bash
# from the repo root
php -l kino/api/index.php && php -l kino/includes/mail.php && php -l kino/includes/rag.php \
  && php -l kino/receipt_preview.php && php -l kino/includes/members.php \
  && php -l kino/controllers/chat_endpoint.php && php -l kino/api/ai.php \
  && php -l kino/includes/auth.php && php -l kino/includes/webhooks.php \
  && php -l kino/includes/secrets.php && php -l kino/db.php && php -l kino/includes/ai.php \
  && php -l kino/controllers/seats.php && php -l kino/views/seats.php \
  && php -l kino/includes/footer.php && php -l kino/includes/header.php \
  && php -l kino/includes/i18n.php && php -l kino/cli/backup.php \
  && php -l kino/includes/nextcloud_client.php && php -l kino/includes/tmdb_client.php \
  && php -l kino/includes/docker_client.php && php -l kino/includes/image_bridge.php

bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_core_only.sh
bash dev_and_test/tests/e2e_rbac.sh
bash dev_and_test/tests/e2e_booking_form.sh   # now follows the PRG redirect (-L)
```

> Watch: UI-7 PRG changes the booking POST response from inline 200 to 302→GET.
> `e2e_booking_form.sh` was updated to use `-L` (POST→GET on 302). Re-verify.
> Watch: Q-5 `PDO::ATTR_EMULATE_PREPARES => false` — re-run the e2e suites to
> confirm no type-coercion regressions.

## Recommended Git cleanup (for the human owner — NOT executed by the AI)

Per the preserved rule, the AI performs no Git writes. The Phase P1 leftover
tracked artifacts were listed in `05_MASTER…` P1-9; verify first, then:

```bash
git ls-files | grep -E '(\.bak$|^Films/|stalwart_service\.py$|olcAccess-backup)'
# then, for each confirmed path:
# git rm --cached <path>
```
