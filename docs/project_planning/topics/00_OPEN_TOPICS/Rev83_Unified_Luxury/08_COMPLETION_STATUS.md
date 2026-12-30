# Rev. 83 — Completion Status & Open Backlog (living document)

> **Updated:** 2026-12-24 · **Wave:** Rev. 83 · **Tier:** T3 · **Language:** English
> **Verification (2026-12-24, shell restored):** `bash dev_and_test/tests/verify_rev83.sh` →
> **PASS=11 FAIL=0** — `unittest test_rev83_*.py` **56 OK** · `code_audit.py` **clean (0 findings)** ·
> `php_lint_fallback.py app` OK · `py_compile` OK · `bash -n` all scripts OK · YAML (dev apps + prod
> apps + internal contract) OK. Fixed by that run: `chat.js` merge-conflict markers (P0) + 28 audit
> findings (24 long-lines, 4 secret-pattern false positives).
> **Still environment-skips (operator on Dev host):** `php -l` (no PHP CLI here) ·
> `docker compose config` (no Docker on this workstation) · HTTP smokes (no running stack).

## 1. Slice status matrix

| Slice | Topic | State |
|---|---|---|
| S0 | Spec/audit docs + register/ledger | CODE DONE |
| S1 | P0 `tokens.css` conflict repair + hygiene test | CODE DONE |
| S2 | Boutique Cinema tokens (dark obsidian/champagne + alabaster light + glass) | CODE DONE |
| S3 | Display typography (done) · icon wave · seat-map re-color | WIP |
| S4 | Public pages polish | TODO |
| S5 | Admin-Suite shell (2 areas) | TODO |
| S6 | POS dark flip (done) · touch UI · Bar/Concessions · scan | WIP |
| S7 | Control web shell + Python GUI theme | WIP (GUI palette aligned; control shell polish pending) |
| S8 | cinewebadmin guard · app-mode allowlist · kiosk flag · per-app cookies (done) · SSO POST redemption + id_token verify | WIP |
| S9 | MariaDB isolation (`erp-db`, db-debug override, DML grants, backup convergence) | CODE DONE |
| S10 | 5-container compose (apps file done) · folded into S12–S15 | WIP |
| S11 | Data gateway foundation + internal API contract + core-api mode | CODE DONE |
| S12 | Catalog/program via gateway (incl. per-app cookies) | CODE DONE |
| S13 | Booking reads via gateway (screening/seat context/occupied seats wired); checkout writes pending S16 | WIP |
| S14 | Member reads via gateway; account bookings + mutations pending | WIP |
| S15 | POS showtimes provider + endpoint + POS-API call-site wired; admin panel/statistics providers pending | WIP |
| S16 | 🔒 Final DB lockdown | BLOCKED (writes stay local) |
| S17 | Real Dolibarr client + products sync CLI + `admin_erp_sync` monitor + erp-db provision alignment; dolibarr-sim pending | WIP |
| S18 | Public FAQ / knowledge base (DE/EN) | CODE DONE |
| S19 | Weather provider (sim-first) + endpoint; Open-Air page + Events/Rental manager pending spec | WIP |
| S20 | Shift Scheduling re-added (guarded `Schicht` + CRUD) + payroll export CLI; partner/QR manager pending | WIP |
| S21 | Operator onboarding/demo-cleanup wizard | WIP (read-only dashboard `admin_setup`; web actions CLI-only by design) |
| S22 | CinemaControlSystem rename + `.env` editor + console + batch + DB tab | WIP (`env_editor.py` + `db_admin.py` foundations done; GUI integration + rename pending) |
| S23 | Truth-sync (tenant docs, theming, AGENT.md §9.3 + route counts, Rev-71 note, Snack.NameEn column); Snack page wiring + governance doc pending | WIP |
| S24 | This document written · live regression = operator | WIP |
| Deploy | Prod 5-container Docker stack (VM: public/admin/pos/control + core-api + MariaDB) | CODE DONE (`docker-compose.prod.apps.yml` + preflight + `docs/guides/operations/prod_5container_deploy.md`; human-executed, first boot UNVERIFIED) |

## 2. New routes (enum now 77 cases)

| Route | Module | Guard |
|---|---|---|
| `admin_erp_sync` | Website-Admin (S17) | RBAC group (Rev. 92): `ist_webadmin()` / `mgmt` / `erp.manage` |
| `faq` | Public (S18) | public allowlist; DE/EN via `WikiArtikel` |
| `admin_shifts` | Internal Management (S20) | `employees.manage` (mgmt short-circuit), Management nav |

## 3. Internal API surface (canonical contract: `docs/reference/openapi/cinehaus-internal-api-v1.yaml`)

`internal/v1/health` · `catalog/{films, films/{id}, screenings, programme}` ·
`booking/{screening, screenings, occupied}` · `member/{profile, bookings}` ·
`pos/showtimes` · `weather/current` — all `X-Service-Token` gated, served only in mode `api`/`all`.

## 4. Gateway providers (direct ↔ service)

`data_gateway.php` (foundation) · `catalog_gateway.php` · `booking_gateway.php` ·
`member_gateway.php` · `admin_gateway.php` (POS) — flip per container via `CINEHAUS_DATA_MODE=service`
(+ `CINEHAUS_CORE_API_URL`, `CINEHAUS_SERVICE_TOKEN`).

## 5. Open backlog (next sessions, in recommended order)

**Ready to deploy:** the production 5-container Docker stack + runbook + preflight exist
(`docker-compose.prod.apps.yml`, `scripts/prod_5container_preflight.sh`,
`docs/guides/operations/prod_5container_deploy.md`) — human-executed, AI-free (§2e).

1. **S16 write-gateway wave** (checkout + member + POS mutations as internal POST endpoints) → unblocks DB lockdown.
2. **S3 / S6 / S7 UI polish** (icons, seat-map re-color via `generate_halls.php`, POS Bar/Concessions touch UI, control shell, Python GUI theme).
3. **S19 Open-Air page + Events/Rental manager** (needs product spec: open-air screening marker, hall/asset model).
4. **S20 Partner/QR manager + payroll export** (DATEV exports already exist in accounting).
5. **S22 CinemaControlSystem** (rename pkg + `.env` editor + collapsible console + batch groups + DB health/backup tab + Dev-only remote context).
6. **S21 operator wizard** (wraps `demo.sh`/`install_clean.php`, auto-backup, cinewebadmin provisioning/rotation).
7. **S23 remainder** (Snack DE/EN column, route-count truth-sync, LANGUAGE_AND_RBAC_GOVERNANCE doc).
8. **S24** live regression sweep + release checklist.

## 6. Operator verification — ONE COMMAND (fully automated, Rev. 83)

```bash
bash dev_and_test/tests/verify_rev83.sh                 # ALL gates + PASS/FAIL summary (auto-skips absent tools)
bash dev_and_test/bin/rev83_setup.sh --yes --seed       # setup: db up → schema → DML grants → cinewebadmin → seed → gates
bash dev_and_test/bin/rev83_setup.sh                    # same as PLAN ONLY (dry-run default)
```

- `verify_rev83.sh` runs: unittest (`test_rev83_*.py`) · `code_audit.py` · `php_lint_fallback.py app` ·
  `py_compile` · `bash -n` on all new scripts · YAML checks (apps compose + internal contract) ·
  auto-detected: `php -l`, `docker compose config`, route smoke (home + faq), internal-API health
  (needs exported `CINEHAUS_SERVICE_TOKEN`). Force skips: `SKIP_DOCKER=1 SKIP_HTTP=1 SKIP_PHP=1`.
- `rev83_setup.sh` is idempotent, dry-run by default (`require_dry_run`), with the same `cinehaus-dev`
  PROD GUARD as `demo.sh`. Options: `--yes` · `--seed` · `--skip-gates`. `cinewebadmin` is provisioned
  automatically when `KINO_WEBADMIN_PASSWORD` is set in `dev_and_test/docker_containers/.env`.

Manual reference (unchanged):

```bash
python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_*.py'   # 47 static tests
python3 dev_and_test/tools_dev/code_audit.py
python3 dev_and_test/tools_dev/php_lint_fallback.py app
# schema (guarded, idempotent — adds the Schicht table)
mariadb -u root < app/sql/cinehausdb.sql
# internal API smoke (token from CINEHAUS_SERVICE_TOKENS)
curl -s -H 'X-Service-Token: <tok>' 'http://127.0.0.1:8081/api/internal.php?pfad=internal/v1/weather/current'
# browser: ?seite=faq · ?seite=admin_shifts (mgmt) · ?seite=admin_erp_sync (mgmt / RBAC, Rev. 92) · ?seite=admin_setup (mgmt / RBAC, Rev. 92)
# compose checks
cd dev_and_test/docker_containers && docker compose config >/dev/null && echo main-ok
docker compose -f docker-compose.apps.yml config >/dev/null && echo apps-ok
```

## 7. Guardrails honoured

Single schema file (guarded additions only) · no new dependencies · English code/docs, DE-primary
bilingual UI · secrets only in `.env` (fictional dev credentials in the credentials suite) ·
no Git commands · Dev/Test only · all new files ≤350 lines · diff-only edits.

## 8. Rev. 84 note (2026-12-24)

- Section 5 item 4 (S20 payroll export) completed in Rev. 84 S4c: `cli/payroll_export.php` now splits night/weekend/holiday surcharges and cost centers; CSV/DATEV timelog exports extended (`accounting_timelog_export.php`).
- Token base canvas updated per approved decision D1 (Rev. 84) — the Rev. 83 token assertions in `test_rev83_static.py` were updated accordingly.
- Wave register: `docs/project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md`.
