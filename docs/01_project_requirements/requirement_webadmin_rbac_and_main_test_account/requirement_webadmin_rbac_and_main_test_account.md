# Requirement — Website-Admin RBAC documentation alignment & main test account seed

> Status: IMPLEMENTED · 2026-12-25 · Rev. 93
> Source: client decision on the Rev. 92 Management Center redesign (Option B — keep the Rev. 92 RBAC)
> Main project: FULL_CINEMA_MANANAGTSYSTEM

## Goal

The Rev. 92 Admin-Interface change (RBAC: `ist_webadmin()` OR `mgmt` OR the mapped
permission in `seiten_recht_map()`) is the accepted behaviour, but
`dev_and_test/credentials/02_app_accounts.md`, the ADR and several docs still
describe the former `cinewebadmin`-only exclusivity (ADR-Rev83-02). Align the
documentation/ADR with the code and seed the documented main test account as a
Platinum member with the highest points (999999).

## Scope

| In scope | Out of scope |
|---|---|
| Documentation/ADR alignment for the Rev. 92 RBAC Website-Admin gate | No `route_guard()` code changes (Rev. 92 stays) |
| `dev_and_test/credentials/` (`02_app_accounts.md`, `credentials.json`, `env_test.example`) | No production credential changes |
| Main test account seed (`app/cli/seed_test_data.php`): membership + Platinum + 999999 points | SQL-only seed bundle (the main test account exists only in the PHP seeder) |

## Business rules

- Rev. 92 gate (`app/includes/auth.php` → `route_guard()`): `webadmin_seiten()` is admitted
  for `ist_webadmin()` **or** `hat_rolle('mgmt')` **or** the mapped permission
  (`seiten_recht_map()`); every other account fails closed (403).
- `cinewebadmin` is an optional legacy local break-glass account and is **no longer
  required** (ADR-Rev83-02 revised by Rev. 92).
- Main test account: `Test` / `test@example.org` / `Kunde#2026x` / role `kunde`, active
  membership (`jahr`, `member_until = 2050-12-31`), loyalty tier Platinum (min 4000 points),
  **999999 points**.

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | ADR-Rev83-02 marked revised (superseded by Rev. 92); Rev. 83/87/operations docs aligned | Must |
| FR-2 | `02_app_accounts.md` + `credentials.json` + `env_test.example` describe the RBAC access and the main test account membership | Must |
| FR-3 | `app/cli/seed_test_data.php` seeds the main test account as Platinum member with 999999 points (idempotent) | Must |

## Acceptance criteria

- `dev_and_test/credentials/02_app_accounts.md` no longer claims "sole identity admitted /
  LDAP-SSO staff are denied there".
- `credentials.json` → `app.webadmin.scope` documents the optional account and
  `app.main_test_account` exists.
- `seed_test_data.php` sets for `member_id = 100`: `membership_type='jahr'`,
  `loyalty_points_balance=999999`, `loyalty_tier='platinum'`, an active `subscriptions`
  row and a `loyalty_points` ledger row.
- Gates: `python3 dev_and_test/tools_dev/code_audit.py` → clean; `php -l app/cli/seed_test_data.php`
  (host gate).

## Activated roles & skills (TEMPLATE LIBRARY — `AI_PROJECT_TEMPLATES`)

| Role / Skill | Source | Reason |
|---|---|---|
| Senior Software Engineer | `roles/engineering/senior-software-engineer.md` | PHP seed + docs |
| Security & Hardening Auditor | `roles/quality-docs/security-hardening-auditor.md` | access-control alignment |
| Senior Documentation Specialist | `roles/quality-docs/senior-documentation-specialist.md` | ADR/credentials/docs sync |
| Senior Principal Software Architect | `roles/architecture/senior-principal-software-architect.md` | ADR-Rev83-02 vs Rev 92 decision |
| Lead Senior Audit Specialist | `roles/quality-docs/lead-senior-audit-specialist.md` | audit gate |
| Skills | `skills/debugging/SKILL.md` · `skills/testing/SKILL.md` · `skills/report-audit/SKILL.md` · `skills/spec-writing/SKILL.md` | verification + spec |
| Templates | `workflows/05-vertical-slice-protocol.md` · `workflows/03-testing-verification.md` | slice + verification |

Tier: 3 (`PROJECT_PROFILE.yaml`).
