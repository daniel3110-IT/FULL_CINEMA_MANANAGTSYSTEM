# 09 — OpenLDAP Groups, Service Accounts & Test Users

> Source: `bootstrap/00_structure.ldif`, `generated/43_role_groups_01.ldif`,
> `generated/00_structure.ldif`, `bootstrap/10_test_users.ldif`
> (base DN `dc=cinehaus,dc=local`).

## Functional groups (`ou=groups`) — 5

| Group `cn` | Description | Members (seed) |
|---|---|---|
| `admins` | Vollzugriff (Kino-Webapp Rolle mgmt, Nextcloud-Admin) | `admin`, `david.krause` |
| `theater_management` | Theaterleitung / Betriebsführung | `david.krause` |
| `projectionists` | Vorspann / Projection & Technik | `tim.rauber`, `robert.kuhn` |
| `service_staff` | Kasse, Einlass, Service & Konzession | `lena.bergmann`, `miriam.schultz`, `jonathan.krueger` |
| `marketing_events` | Marketing, Presse & Eventplanung | `evelyn.sommer`, `sophie.winter` |

## Top-level role groups (`ou=roles`, Rev. 103) — 11

`super_admin`, `shift_lead`, `projection_tech`, `accounting_finance`,
`hr_scheduling`, `marketing_events`, `it_support`, `security_patrol`,
`cleaning_maintenance`, `external_contractor`, `ticketing_concessions`

> These are coarse top-level groups inside `ou=roles` (Rev. 103
> `43_role_groups_01.ldif`), in addition to the 18 operational roles
> (`16_roles_01.ldif`, incl. Rev. 108 `grounds_landscaping` + `warehouse_logistics`).
> See `08_ldap_roles.md`.

## Service accounts (`ou=services`) — 2

| Account `cn` | Purpose |
|---|---|
| `svc_webapp` | Web app LDAP bind / account sync |
| `svc_nextcloud` | Nextcloud LDAP sync service account |

Plus the app bind identity `uid=webapp,ou=people,dc=cinehaus,dc=local`
(`title: Service Account`, `department: IT`) from `bootstrap/00_structure.ldif`.

## Test users (`ou=people`, seed) — 9

| `uid` | Notes |
|---|---|
| `admin` | Full admin (webapp mgmt + Nextcloud-Admin) |
| `david.krause` | Theaterleitung / management |
| `lena.bergmann` | Service staff (box office / service) |
| `miriam.schultz` | Service staff |
| `tim.rauber` | Projection / Technik |
| `robert.kuhn` | Projection / Technik |
| `evelyn.sommer` | Marketing & Events |
| `sophie.winter` | Marketing & Events |
| `jonathan.krueger` | Service staff |

> Dev/Test seed only — fictional credentials, see `dev_and_test/credentials/01_ldap_accounts.md`.
> A large generated staff set (3000) lives in `generated/41_staff3000_*.ldif`.

## Group membership mapping summary

| User | `ou=groups` memberships |
|---|---|
| `admin` | admins |
| `david.krause` | admins, theater_management |
| `tim.rauber`, `robert.kuhn` | projectionists |
| `lena.bergmann`, `miriam.schultz`, `jonathan.krueger` | service_staff |
| `evelyn.sommer`, `sophie.winter` | marketing_events |

## Related LDIF files

| File | Content |
|---|---|
| `bootstrap/00_structure.ldif` | OUs `people`/`groups` + groups + webapp bind |
| `bootstrap/10_test_users.ldif` | 9 seed users + group membership updates |
| `generated/15_departments_01.ldif` | 6 departments |
| `generated/16_roles_01.ldif` | 18 operational roles |
| `generated/43_role_groups_01.ldif` | 11 top-level role groups |
| `generated/30_role_members_0*.ldif` | role memberships |
| `generated/31_dept_members_0*.ldif` | department memberships |
| `generated/44_role_group_members_*.ldif` | role-group memberships |
| `generated/41_staff3000_*.ldif` | large generated staff set |
