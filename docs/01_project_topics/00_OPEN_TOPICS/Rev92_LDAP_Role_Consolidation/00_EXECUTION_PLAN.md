# Rev. 92 — LDAP Role Architecture Consolidation (60 → 16 Roles)

> Wave register · **ACT executed** 2026-12-25 · Project FULL_CINEMA_MANANAGTSYSTEM.
> Scope: consolidate the 60 granular LDAP roles (`ou=roles`) into 16 consolidated
> operational roles across the 6 existing departments (`ou=departments`), remove the
> 10 deprecated legacy groups (`ou=groups`), fix the QA account seed bug, and update
> every access-control, seed, sync and provisioning reference.
> Companion: [`01_role_mapping_and_permission_matrix.md`](01_role_mapping_and_permission_matrix.md).

## 1. Objectives (as approved in PLAN mode)

1. Consolidate LDAP roles `ou=roles` from **60 → 16** (mapped to the 6 departments).
2. Remove the **10 deprecated legacy groups** (`ou=groups`): admins, theater_management,
   program_planning, box_office, admission, concessions_bar, projectionists,
   marketing_events, accounting, service_staff — from LDIF templates, seeds, checks.
3. Fix the QA seed bug in `generate_ldap_staff.py` (qa01 got both QA role lists).
4. Full-stack update: RBAC checks, SQL seeds, import/sync scripts, NC/Mail/Docker
   integrations, and documentation.
5. `super_admin` (uid) remains root admin = member of all 16 roles + all 6 departments;
   `cinema_management` keeps full `mgmt` administrative access.

## 2. Target 16 roles (by department)

| Dept | Roles |
|---:|---|
| 1 `dept_executive_admin_backoffice` | cinema_management, program_booking, finance_controlling, admin_it_compliance |
| 2 `dept_marketing_events_b2b` | marketing_crm_pr, events_b2b_vip, customer_support |
| 3 `dept_front_of_house_service` | boxoffice_sales, usher_guest_service |
| 4 `dept_gastronomy_hospitality` | concessions_bar, restaurant_catering, kitchen_stewarding |
| 5 `dept_entertainment_leisure` | entertainment_host |
| 6 `dept_tech_facility_safety` | projection_media_tech, facility_logistics, safety_security_haccp |

Full old→new mapping + permission unions: see `01_role_mapping_and_permission_matrix.md`.

## 3. Files changed (file-by-file execution plan — all executed)

| # | File | Change |
|---:|---|---|
| 1 | `dev_and_test/tools_dev/generate_ldap_staff.py` | ROLES_BY_DEPT → 16 roles; QA_ROLES rewritten; QA membership split fix; remarks Rev. 92 |
| 2 | `dev_and_test/docker_containers/ldap/templates/00_structure.ldif.tpl` | Removed ou=groups OU + all 10 legacy groups; ou=roles description 16 roles |
| 3 | `app/sql/cinehausdb.sql` | roles seed 60→16 (IDs 1–16); legacy role purge; role_permissions consolidated unions; departments unchanged |
| 4 | `app/includes/auth_ldap.php` | Admin check: `admins`/`super_admin` → `cinema_management` |
| 5 | `app/includes/iam_sync_lib.php` | Same admin check update |
| 6 | `app/includes/ldap_client.php` | Removed `ou=groups` from `gruppen()`, `gruppenVon()`, `gruppeDn()` (3 places) |
| 7 | `dev_and_test/docker_containers/bin/nc-provision.sh` | ldapBaseGroups → base DN; NC groups → 16 roles; admin mirror from ou=roles cn=cinema_management; groupfolders mapped to new roles |
| 8 | `dev_and_test/e2e/test_all_services_auth.py` | Legacy group expectations mapped to the 16 consolidated role CNs |
| 9 | `dev_and_test/credentials/01_ldap_accounts.md` | Rewritten: 16-role table, QA split, DIT without ou=groups, verify counts 16/6/253 |
| 10 | `dev_and_test/credentials/02_app_accounts.md` | super_admin row: role cinema_management (was group admins) |
| 11 | `app/pages/admin_iam.php` | Docblock: 16-role registry |
| 12 | `docs/README.md` | Rev. 92 index note |
| 13 | `app/includes/external_links.php` | Role catalog fallback → 16 role keys (was admins + 8 legacy) |
| 14 | `app/includes/sso_config.php` | Authentik default role map → 16 role keys (cinema_management → mgmt) |
| 15 | `dev_and_test/docker_containers/bin/apply-ldap-acl.sh` | ACL group cn=admins/ou=groups → cn=cinema_management/ou=roles |
| 16 | `dev_and_test/tests/test_rev85_static.py` | Assertions updated to the 16-role SQL/LDIF state |
| 17 | `dev_and_test/tests/test_rev82_sso_static.py` | Role-map assertion: admins → cinema_management |
| 18 | `app/includes/auth.php` · `admin_pos.php` | Comments: Kasse role → boxoffice_sales |
| 19 | `dev_and_test/docker_containers/bin/ldap-reset.sh` | Volume names fixed to compose project `cinemagsys-dev` (cinemagsys-dev_cinemagsys_ldap_data/_config) |
| 20 | `dev_and_test/docker_containers/authentik/blueprints/00_ldap_source.yaml` | `additional_group_dn: ou=groups` → `ou=roles` + comment |
| 21 | `dev_and_test/credentials/credentials.json` | 16 role groups; users → super_admin/qa01/qa02 + staff_band; rbac_accounts remapped + note |
| 22 | `app/sql/cinehausdb.sql` (2nd pass) | union = exact live-DB union (adds links.use ×16, restaurant.manage 1+4); legacy Rev.39 seed + per-ID permission blocks removed; cinema_management key-collision guard |
| 23 | `dev_and_test/tests/test_rev84_{gastronomy,ai_rbac,bar,modes}.py` | Exact-string assertions updated to the 16-role union seed format |
| 24 | Live DB (`cinemagsys`) | Root import of `app/sql/cinehausdb.sql` executed → roles=16, role_permissions=156, departments=6 |

## 4. Verification

```bash
# 1) LDAP generator (16 roles, 0 legacy groups)
python3 dev_and_test/tools_dev/generate_ldap_staff.py
# expected: roles=16 emp=250 ...
grep -c '^dn: cn=' dev_and_test/docker_containers/ldap/generated/16_roles_*.ldif   # 16
grep -c 'ou=groups' dev_and_test/docker_containers/ldap/templates/*.ldif.tpl      # 0

# 2) LDAP render + (operator) reset + counts
bash dev_and_test/docker_containers/bin/ldap-render.sh
docker exec cinehaus-ldap ldapsearch -x -H ldap://localhost -D cn=admin,dc=cinehaus,dc=local -w "$LDAP_ADMIN_PASS" \
  -b ou=roles,dc=cinehaus,dc=local dn | grep -c '^dn:'        # 16
docker exec cinehaus-ldap ldapsearch -x -H ldap://localhost -D cn=admin,dc=cinehaus,dc=local -w "$LDAP_ADMIN_PASS" \
  -b ou=departments,dc=cinehaus,dc=local dn | grep -c '^dn:'  # 6

# 3) SQL (operator): idempotent import
sudo mariadb -u root < app/sql/cinehausdb.sql
# SELECT COUNT(*) FROM roles;     -> 16
# SELECT COUNT(*) FROM departments; -> 6

# 4) Syntax gates
python3 -m py_compile dev_and_test/tools_dev/generate_ldap_staff.py
bash -n dev_and_test/docker_containers/bin/nc-provision.sh
python3 dev_and_test/tools_dev/code_audit.py
```

## 5. Constants

| Fact | Value |
|---|---|
| LDAP roles after consolidation | 16 (was 60) |
| Departments | 6 (unchanged) |
| Legacy ou=groups groups | 0 (was 10) |
| People | 253 (unchanged) |
| QA1 roles | cinema_management, finance_controlling, admin_it_compliance |
| QA2 roles | cinema_management, boxoffice_sales, restaurant_catering, projection_media_tech |
| super_admin | uniqueMember of all 16 roles + all 6 departments |

## 6. Verification results (ACT, 2026-12-25)

| Check | Result |
|---|---|
| `python3 dev_and_test/tools_dev/generate_ldap_staff.py` | `ok: roles=16 emp=250 role_memberships=750 dept_memberships=513` |
| generated `16_roles_01.ldif` | 16 role DNs (was 60; stale chunks removed) |
| generated `15_departments_01.ldif` | 6 department DNs (unchanged) |
| QA split in `30_role_members_*.ldif` | qa01 = 3 rows, qa02 = 4 rows (bug fixed) |
| legacy grep in `ldap/templates/*` | 0 hits (ou=groups, admins, theater_management, …) |
| `bash ldap-render.sh` | exit 0; rendered `00_structure.ldif` has 0 legacy references |
| `python3 -m unittest test_rev85_static.py` | 9 tests OK |
| `python3 -m py_compile` (touched py) | ok |
| union diff vs pre-migration live DB | ALL_MATCH — 156 role_permissions rows (links.use on all 16, restaurant.manage 1+4) |
| live DB import (`docker exec -i cinemagsys-db mariadb -uroot < app/sql/cinehausdb.sql`) | exit 0 → roles=16 · role_permissions=156 · departments=6 |
| live DB query spot: pos.use / cinema_control / links.use / talk.use | 1,8,10,11,13 / 14 / 16 roles / 1,2,4 |
| `credentials.json` | valid JSON, 16 role groups |
| rev84 gastronomy/bar/ai-rbac talk + rev85 static tests | OK |
| `bash -n nc-provision.sh / apply-ldap-acl.sh` | ok |
| `python3 dev_and_test/tools_dev/code_audit.py` | exit 1 — 2 pre-existing findings (`app/views/login.php` long lines, untouched) |
| `php_lint_fallback.py app` | 4 pre-existing findings (`nextcloud_client.php`, `accounting_timelog_export.php`, untouched) |
| full unittest discovery | 70 failures + 4 errors — pre-existing baseline drift (tests still expect pre-Rev91 German table names); no new failures introduced by Rev. 92 (rev82 SSO assertion updated) |

> LIVE VERIFIED 2026-12-25 (host Docker via flatpak-spawn): `ldap-reset.sh --yes` removed the
> volumes `cinemagsys-dev_cinemagsys_ldap_data/_config`, rebuilt `cinemagsys-dev-ldap` (new
> generated LDIFs) and re-bootstrapped → ou=roles=16 · ou=departments=6 · ou=groups removed
> (0) · ou=people=262 · ou=services=2; qa01=3 roles · qa02=4 roles · super_admin uniqueMember
> of all 16 roles + 6 departments; svc_webapp/svc_nextcloud read 16 roles; super_admin bind OK.

