# 06 — OpenLDAP Directory Overview

> Source of truth: LDIF files under `dev_and_test/docker_containers/ldap/`
> (`bootstrap/00_structure.ldif`, `generated/15_departments_01.ldif`,
> `generated/16_roles_01.ldif`, `generated/43_role_groups_01.ldif`,
> `generated/00_structure.ldif`) + DB role/department seeds
> (`app/sql/cinehausdb.sql`). Base DN: `dc=cinehaus,dc=local`.

## Directory tree (OUs)

```
dc=cinehaus,dc=local
├── ou=people,dc=cinehaus,dc=local        # user accounts (staff + admin + service bind)
├── ou=groups,dc=cinehaus,dc=local        # functional groups (admins, projectionists, ...)
├── ou=roles,dc=cinehaus,dc=local         # 18 operational roles + top-level role groups
├── ou=departments,dc=cinehaus,dc=local   # 6 departments (areas)
└── ou=services,dc=cinehaus,dc=local      # service accounts (svc_webapp, svc_nextcloud)
```

## Contents at a glance

| Branch | Count | Document |
|---|---|---|
| `ou=departments` | 6 | `07_ldap_departments.md` |
| `ou=roles` (operational roles) | 18 | `08_ldap_roles.md` |
| `ou=roles` (top-level role groups, Rev. 103) | 11 | `09_ldap_groups.md` |
| `ou=groups` (functional groups) | 5 | `09_ldap_groups.md` |
| `ou=services` (service accounts) | 2 | `09_ldap_groups.md` |
| `ou=people` (seed test users) | 9 | `09_ldap_groups.md` |

## Object classes used

- Entries: `top` + `groupOfUniqueNames` (core schema; no nis/posix needed).
- Users/service: `top` + `inetOrgPerson`.
- Memberships: `uniqueMember: uid=<user>,ou=people,dc=cinehaus,dc=local`.

## App / Nextcloud mapping (important)

- **Role `cn` = app `roles.key_name` = Nextcloud group.** LDAP `cn` values match the
  DB `roles.key_name` and `departments.key_name` 1:1 (Rev. 85 permission union).
- Permissions per role come from DB `role_permissions` (union with
  `department_permissions`); see `app/includes/auth.php` `rechte_laden()`.
- `ou=roles` carries BOTH the 18 operational roles (`16_roles_01.ldif`, incl.
  `grounds_landscaping` + `warehouse_logistics` Rev. 108) and the 11 top-level
  role groups (`43_role_groups_01.ldif`, Rev. 103).

## Bootstrapping order

1. `bootstrap/00_structure.ldif` — base OUs + initial functional groups + webapp bind
2. `bootstrap/10_test_users.ldif` — 9 seed staff accounts
3. `generated/00_structure.ldif` — generated OUs incl. `ou=services`
4. `generated/15_departments_01.ldif` — 6 departments
5. `generated/16_roles_01.ldif` — 18 operational roles (incl. Rev. 108 `grounds_landscaping`, `warehouse_logistics`)
6. `generated/43_role_groups_01.ldif` — 11 top-level role groups
7. `generated/30_role_members_*`, `31_dept_members_*`, `41_staff3000_*`, … — memberships / large staff set

> Note: `40_prod_`/DSGVO — only Dev/Test data; no real personal data (AGENTS.md §2e).
