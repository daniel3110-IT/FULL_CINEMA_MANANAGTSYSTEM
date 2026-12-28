# 03 — DEVOPS, INFRASTRUCTURE & BUILD AUDIT

> **Roles:** *Lead Senior DevOps Engineer & Architect* (+ *QE & Release Lead* for the gates)
> **Verified state 2026-12-19 on the audit host:** `php` ✗ · `docker` ✗ · `podman` ✗ · `mariadb` ✗ · `composer` ✗ · `node` ✗ · `python3` ✓
> **Consequence:** every runtime-dependent statement is explicitly `UNVERIFIED (host gate)` — never claim them as done.

---

## 0. Runtime execution log — Rev. 52 (2026-12-20)

> The host-state header above is the **2026-12-19 snapshot**. Rev. 52 ran on a host with **PHP 8.5.4**, **Docker** (13-container `dev_and_test/docker_containers` stack, `web` healthy on `127.0.0.1:8081`) and **MariaDB 11.4**.

| DV | Status | Evidence |
|---|---|---|
| DV-1 | ◐ **CLOSED FOR P1** | all P1 runtime gates executed on the live stack (`00` §0): smoke `59 OK / 0 Fehler`, core-only `21/0`, RBAC `32/0`, booking-form `9/0`, `php -l` sweep OK |
| DV-2 | ✅ FIXED — evidence corrected | `.github/workflows/ci.yml` **did not exist at all** (the 4 red static tests failed with `FileNotFoundError`, not the cited `ci.yml:28-30`). New workflow: `static-checks` (py_compile · bash -n · `code_audit.py` · `unittest discover`), `php-gates` (`php -l` sweep · `phpstan analyse` · php 8.5), `runtime-gates` (mariadb:11.4 service · schema imported **twice** for idempotency · `php -S` · core-only + booking-form + `checkout_chain_test.php` + smoke). `pytest` → **123 passed, 3 skipped** |
| DV-3 | ✅ FIXED | (a) vhost deny block (S-01); (b) prod Stalwart `stalwart_data:/var/lib/stalwart` + `stalwart_config:/etc/stalwart`; (c) prod Stalwart ports prefixed `127.0.0.1:` |
| DV-7 | ◐ PARTIAL | `*.bak` files are no longer tracked; the three compose variants still exist |
| DV-10 | ✅ FIXED | `coturn` removed from `docker_proxy.py` (ALLOWED_SERVICES + CONTAINER_TARGETS); runtime confirmed there is no `cinehaus-coturn` container |
| DV-12 | ◐ PARTIAL | `smoke.sh` now honours `KINO_DB_HOST`/`KINO_DB_PORT` and prints the real DB error once instead of swallowing it; the default BASE is still the legacy path |
| **N-05** | ✅ FIXED | `smoke.sh:136` connected without `-h/-P` and hid stderr → 16-17 false `LEER`. Fixed + dev compose `db` publishes `127.0.0.1:3306`. **Operational note:** the repo-root `.env` and `dev_and_test/docker_containers/.env` carry **different** `KINO_DB_PASS` values — for the Docker stack, source the latter (otherwise `Access denied for user 'cinehaus_app'@'172.19.0.1'`, grant is `'cinehaus_app'@'%'`) |
| **N-04** | ✅ FIXED | see DV-2 |
| **N-06** | ℹ️ NOTE | git history was re-initialised (`9c5a8f9 "Rename Project"`, `cb7c74d "Initial commit"`); baseline HEAD `65809c2` is gone, working tree clean |

**Runtime facts recorded:** `integrations.json` flags `ldap/nextcloud/payment_sim/mail_sim/llm/office = true`, `talk = false`; `web` mounts `../../kino:/var/www/html` (live source) and the dev vhost read-only; `web` networks = `ch_core` (172.20.0.4), `ch_edge` (172.21.0.5), `cinehaus_integration` (172.19.0.10), `extra_hosts: host.docker.internal:host-gateway`; log noise: `Access denied for user 'nextcloud_app'@'172.19.0.8'` every ~5 s and `cinehaus-nextcloud` stuck at `health: starting` → **N-02 (open, P2)**.

## 1. What exists and works (reuse, don't rebuild)

| Asset | Path | State |
|---|---|---|
| CI workflow (2 jobs) | `.github/workflows/ci.yml` (54 ln) | ✅ `static-checks`: `py_compile`, `bash -n`, `code_audit.py`, python unittests · `php-gates`: PHP 8.5 `php -l` sweep over `kino/**/*.php`, PHPStan level 5 (`phpstan.neon`) |
| Quality gate orchestrator | `dev_and_test/tests/quality_gate.sh` | `php -l` sweep + `bash -n` + `py_compile` + `code_audit.py` + PHPStan (phar/vendor detection) |
| Static test suite | `dev_and_test/tests/test_*.py` (10 files) | ✅ runnable on Python-only hosts (prior cycle: 120 tests green — re-run in P2) |
| Runtime suites | `smoke.sh`, `api_smoke.php`, `api_bruteforce_test.php`, `checkout_chain_test.php`, `e2e_core_only.sh`, `e2e_rbac.sh`, `e2e_admin_shell.sh`, `e2e_rev16/23/32.sh`, `restore_test.sh`, `health_probe.sh`, `ki_mock_test.php` | written, **never run on this host** |
| E2E (Playwright) | `dev_and_test/e2e/test_all_services_auth.py` (32 KB), `conftest.py` (JSON result capture) | written, host-gated; artifacts gitignored |
| Dev stack | `dev_and_test/docker_containers/docker-compose.yml` (10 services + profiles `tools`, `identity`, `nextcloud`, `office`, `mail`), `bin/preflight.sh`, `initdb/05_cinehausdb.sh`, LDAP render/reset/ACL scripts | written, host-gated |
| Prod stack | `docker-compose.yml` — web `127.0.0.1:8090:80` (`:22`), db internal-only, `cinehausdb.sql` initdb mount (`:70`), healthchecks, log rotation, no resource caps (Rev 47) | defects in §2 (DV-3, B-19) |
| Production Dockerfile | `Dockerfile` — `php:8.5-apache` (`:4`), `pdo_mysql`/`ldap`/`intl` compiled (`:11-15`), upload limits, vhost copy | ✅ (needs the vhost file fix, S-01 in `07`) |
| Control Center | `dev_and_test/tools_dev/cinehaus_control_gui.py`, `stack_model.py`, `stack_executor.py`, `stack_registry.json`, `docker_proxy.py` (read-only, token + whitelist + rate limit) | ✅ |
| Simulators | `dev_and_test/simulations/` (paypal, stripe, credit_card, mail) + `simctl.sh` | ✅ ephemeral, stdlib only |
| Health/secret hygiene | `.env` gitignored ✔; `kino/config.php` has no fallback secrets ✔; Docker proxy read-only (POST → 405) ✔ | keep |

---

## 2. Findings

| # | Sev | Finding | Evidence | Fix |
|---|:--:|---|---|---|
| DV-1 | 🔴 | **No runtime gate has ever run** — ~15 host gates open since Rev 46 (`php -l`, PHPStan, DB imports, smoke, e2e_*, api_bruteforce, restore, health, preflight, LDAP live audit) | re-verified: no `php`/`docker`/`mariadb` on this host | `05` P2-1/P2-2: `verify_all.sh` + CI runtime job; P2-3 host runbook |
| DV-2 | 🔴 | **CI has no runtime stage** — `ci.yml:28-30` explicitly defers all PHP/DB suites to a manual host → booking regressions (B-01) are invisible to CI | `.github/workflows/ci.yml` | add the `runtime-gates` job (YAML spec §3) |
| DV-3 | 🔴 | **Prod stack defects:** (a) web vhost exposes `sql/`, `backups/`, `receipts/` — S-01 in `07`; (b) Stalwart binds `./data/stalwart-mail:/opt/stalwart` (`docker-compose.yml:107`) but v1.3.1 stores data in `/var/lib/stalwart` + `/etc/stalwart` → **no persistence** (B-19 in `02`); (c) Stalwart ports on all interfaces (`:101-105`, S-06 in `07`) | paths | vhost `<DirectoryMatch>` deny block; named volumes `stalwart_data`/`stalwart_config`; loopback port prefix |
| DV-4 | 🟠 | **LAMP vhost template wrong DB name:** `docker/local-apache/cinehaus.local.conf:31` sets `KINO_DB_NAME cinehausdb` (real: `cinemagsys`) → fresh LAMP install following the template fails; header still says PHP 8.3 (`:2`) | file | fix value + header; note that `.env` may override |
| DV-5 | 🟠 | **Image pin/comment drift:** dev compose runs `nextcloud:35-apache` (`:268`) while its header says "Nextcloud 30-apache" (`:10`) and `docs/archive/flach/SECURITY_AUDIT.md:45` says `nextcloud:29-apache` | paths | update comments + audit doc; keep one pinned tag |
| DV-6 | 🟠 | **Collabora runs `cap_add: SYS_ADMIN` + `seccomp:unconfined`** (dev compose `:341-344`) — upstream requirement, but must be listed in the threat model (`07`) and excluded from prod | file | document; never add to prod compose |
| DV-7 | 🟠 | **Three compose variants + 2 tracked `.bak`** (root, dev); no CI validation of the prod file; `preflight.sh:104-114` checks `docker compose config -q` for the dev file only | paths | delete `.bak`; add `docker compose -f docker-compose.yml config -q` to CI `runtime-gates` |
| DV-8 | 🟡 | **PHPStan baseline missing** — first CI run may be red; `phpstan.neon:7-9` documents baseline generation but no `phpstan-baseline.neon` is committed | `phpstan.neon`, `ci.yml:53-54` | generate once on a PHP host, commit baseline, then burn it down |
| DV-9 | 🟡 | `.env.example` German-only (English mandate) and still documents removed concepts; `dev_and_test/docker_containers/.env.example` is a second template | paths | translate, prune, cross-reference |
| DV-10 | 🟡 | **Dead target:** `docker_proxy.py:49,64` still whitelists/targets `coturn` (removed Rev 51) → `admin_containers` permanently shows a `not_found` row | paths | remove from `ALLOWED_SERVICES`, `CONTAINER_TARGETS`, `stack_registry.json` |
| DV-11 | 🟡 | **Backup/restore:** `cli/backup.php` rotates 14 dumps into `kino/backups/` (inside the web root, see S-01); `restore_test.sh` never executed; no offsite/volume snapshot automation | paths | move dumps outside the web root (or rely on the vhost deny), schedule on host, record a restore drill |
| DV-12 | 🟡 | **Observability gaps:** Apache → stdout ✔ (`cinehaus-dev.conf:108-109`), log rotation ✔, `KiLog`/`ApiZugriff` ✔ — but no `/healthz` with DB+integration status, no structured logs, no metrics; `smoke.sh:23` default BASE is the legacy path `RecodeKI_WebsieteKino` | files | add `/healthz` (F-08, `09`), structured log wrapper, fix smoke default |
| ✅ | — | Secrets handling: no fallback secrets in code; `.env(.bak)` and `.docker_proxy_token` ignored; `docker_proxy.py` read-only + token + 60 req/min rate limit; simulators ephemeral | verified | keep |

---

## 3. Target verification architecture (build in P2)

```
local dev (any OS)                    CI (GitHub Actions)                  host (PHP 8.5 / Docker)
┌─────────────────────┐   push   ┌──────────────────────────────┐   once   ┌──────────────────────┐
│ verify_all.sh       │ ───────► │ job 1: static-checks         │ ───────► │ full stack up        │
│  - static gates     │          │ job 2: php-gates (lint+stan) │          │ smoke/e2e/api/restore│
│  - if php: lint     │          │ job 3: runtime-gates (NEW)   │          │ LDAP live audit      │
│  - if docker: stack │          │   mariadb:11 + schema import │          │ preflight.sh         │
│  - DOM assertions   │          │   php -S + booking form POST │          │ (WP-3.0, G-2)        │
└─────────────────────┘          └──────────────────────────────┘          └──────────────────────┘
```

### 3.1 `dev_and_test/bin/verify_all.sh` (new) — single entry point
1. **Always:** `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'`, `python3 dev_and_test/tools_dev/code_audit.py`, `py_compile`, `bash -n`.
2. **If `php` exists:** `php -l` sweep over `kino/`, then `php dev_and_test/tests/test_dom_render.php` (new DOM check, `08` §4.4).
3. **If `docker` exists:** `preflight.sh`, `docker compose -f docker-compose.yml config -q` (prod) and `docker compose config -q` (dev), optional stack up + `smoke.sh` + `e2e_core_only.sh`.
4. Exit non-zero on any failure; print one summary table with `PASS / FAIL / SKIP (host gate: <command>)`.

### 3.2 CI `runtime-gates` job (new, `.github/workflows/ci.yml`)
```yaml
  runtime-gates:
    runs-on: ubuntu-latest
    services:
      mariadb:
        image: mariadb:11
        env:
          MARIADB_ROOT_PASSWORD: ci_root
          MARIADB_DATABASE: cinemagsys
        ports: ["3306:3306"]
        options: >-
          --health-cmd="healthcheck.sh --connect --innodb_initialized"
          --health-interval=5s --health-timeout=5s --health-retries=30
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with: { php-version: "8.5", extensions: "pdo_mysql,curl,mbstring,gd,intl,ldap,simplexml" }
      - name: Import schema (idempotent, run twice)
        run: |
          for i in 1 2; do
            mysql -h127.0.0.1 -uroot -pci_root < kino/sql/cinehausdb.sql
          done
      - name: Start app
        env: { KINO_DB_HOST: "127.0.0.1", KINO_DB_USER: "root", KINO_DB_PASS: "ci_root",
               KINO_DB_NAME: "cinemagsys", KINO_API_TOKEN: "ci-token", KINO_KI_MOCK: "1" }
        run: php -S 127.0.0.1:8081 -t kino >/tmp/php.log 2>&1 &
      - name: Runtime suites
        run: |
          bash dev_and_test/tests/smoke.sh http://127.0.0.1:8081
          bash dev_and_test/tests/e2e_core_only.sh
          php dev_and_test/tests/checkout_chain_test.php
          bash dev_and_test/tests/e2e_booking_form.sh      # NEW: real form POST (B-01)
```
> Until B-02 is fixed, the import step must also load `03_archive_migration.sql`, `09_castcrew_migration.sql` and the seeds (`04–07`, `10`), twice each (idempotency check).

---

## 4. Definition of Done (hardening — see `06`)

- A task that touched runtime behaviour is DONE only when the CI runtime job is green **or** the host gate was executed and its command + output recorded.
- "Host gate open" **blocks** DONE — it never counts as done (the prior cycle's headline failure mode).
- Every Phase-1 task in `05` lists its exact acceptance command and the expected exit code.


