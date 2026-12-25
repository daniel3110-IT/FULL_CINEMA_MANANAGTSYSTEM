# Completion Report — Website-Admin RBAC documentation alignment & main test account seed

> Rev. 93 · 2026-12-25 · Status: IMPLEMENTED

## 1. Summary

Rev. 92 made the former Website-Admin (Admin-Interface) route group RBAC-gated
(`ist_webadmin()` OR `mgmt` OR the mapped permission) and this behaviour is kept
(Option B). The ADR, credentials and related docs are aligned with that code, and the
documented main test account (`Test` / `test@example.org`) is seeded as an active
CineClub member with the highest tier — Platinum, 999999 loyalty points.

## 2. Changed files

| File | Change |
|---|---|
| `app/cli/seed_test_data.php` | ID 100 (main test account): `membership_type='jahr'`, `member_until='2050-12-31'`, `loyalty_points_balance=999999`, `loyalty_tier='platinum'`, active `subscriptions` row (`SEED-TEST-100`), `loyalty_points` ledger row; cleanup extended (`subscriptions`, `loyalty_points`) |
| `dev_and_test/credentials/02_app_accounts.md` | Website-Admin section rewritten (RBAC, `cinewebadmin` optional); main test account row (`kunde` + membership `jahr`, Platinum, 999999 points); Rev. 87 bullet updated |
| `dev_and_test/credentials/credentials.json` | `app.webadmin.scope` → optional legacy local account, RBAC since Rev 92; new `app.main_test_account` entry |
| `dev_and_test/credentials/env_test.example` | comment: local Website-Admin account optional (RBAC) |
| `docs/01_project_topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/05_DECISIONS_ADR.md` | ADR-Rev83-02 heading + revision block, status → superseded by Rev. 92; ADR-Rev83-03 note |
| `docs/01_project_topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/07_AUTH_DOMAINS_SPEC.md` | Rev. 92 revision note; identity-domain table, `route_guard()` text, test matrix |
| `docs/01_project_topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/03_TARGET_ARCHITECTURE.md` | admin-suite row + auth section |
| `docs/01_project_topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/00_EXECUTION_PLAN.md` | ADR-02 row marked revised by Rev. 92 |
| `docs/01_project_topics/00_OPEN_TOPICS/Rev83_Unified_Luxury/08_COMPLETION_STATUS.md` | `admin_erp_sync` guard row + browser commands |
| `docs/01_project_topics/00_OPEN_TOPICS/Rev87_Remediation/03_ldap_only_staff_model.md` | `cinewebadmin` break-glass + Admin panel alignment |
| `docs/operations/prod_5container_deploy.md` | account provisioning text, verification rows, security checklist |
| `docs/README.md` · `docs/04_status_and_history/current_state.md` | Rev. 93 entries |

## 3. Verification

- `python3 -c "import json; json.load(open('dev_and_test/credentials/credentials.json'))"` → OK.
- `python3 dev_and_test/tools_dev/code_audit.py` → `code_audit: clean – baseline-tolerated.` (exit 0).
- `python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_static.py'` → 56 tests, 3 **pre-existing** failures
  (`erp-provision.sh` expects `cinehaus-erp-db`, schema asserts `NameEn`/`Schicht` — HEAD also lacks them; unrelated).
- `test_rev86_sso_dev_autologin_static.py` → 5 **pre-existing** failures (Rev 87 removed the SSO dev fallback; HEAD also lacks the strings).
- `php -l app/cli/seed_test_data.php` + seed run against a live DB: **UNVERIFIED (host gate)** — this host has no php/mariadb/docker.

## 4. `/docs` synchronization

- `docs/README.md` → Rev. 93 additions section.
- `docs/04_status_and_history/current_state.md` → Rev. 93 row.
- Requirement folder: this report + `requirement_webadmin_rbac_and_main_test_account.md`.

## 5. Open items / follow-ups

- The local `cinewebadmin` account / `ensure_webadmin.php` / `KINO_WEBADMIN_*` plumbing is kept for
  compatibility but is no longer required; a later cleanup slice may remove it.
