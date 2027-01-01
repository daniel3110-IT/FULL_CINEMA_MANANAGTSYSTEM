# 03 · LDAP-Only Staff & Group Management Model

Status: **implemented** (Rev. 87) · Scope: Auth model (Dev/Test)

## Principle

- **All staff, employees and admins authenticate exclusively via OpenLDAP**
  (synced with the Authentik IdP / LDAP source). No local DB staff login seeds
  remain.
- **Customers and members** keep local DB accounts (argon2id hashes,
  `Kunde#2026x` in seeds).
- **`cinewebadmin`** is an optional local break-glass account — the former Website-Admin
  exclusivity (ADR-Rev83-02) was revised by Rev. 92 (the Admin-Interface group follows
  RBAC). `KINO_WEBADMIN_LOGIN` / `KINO_WEBADMIN_PASSWORD` stay optional in `.env`.

## LDAP staff accounts (see `dev_and_test/credentials/01_ldap_accounts.md`)

| Group | Password | Role mapping |
|---|---|---|
| `super_admin` (group `admins`) | `Admin#2026!` | `mgmt` |
| `qa01`, `qa02`, `emp001`…`emp250` | `Staff#2026x` | `mitarbeiter` + role groups |

- DIT: `dc=cinehaus,dc=local` → `ou=people` (253), `ou=departments` (6),
  `ou=roles` (60 role groups), `ou=services` (`svc_webapp`, `svc_nextcloud`).
- LDAP groups map to CINEHAUS RBAC roles via `include/auth_ldap.php`
  (`ldap_rollen_ids()`, `PersonalRolle.Schluessel = LDAP cn`) and
  `sso_config.php` (`authentik_default_role_map()`); department permissions are
  inherited through `PersonalRolle → DepartmentRecht` (Rev. 85 union).
- JIT provisioning: first successful LDAP login creates/updates the `Benutzer`
  row (`AuthQuelle='ldap'`, `PassHash='!ldap'`, `LdapUid=<uid>`), band
  80000-80252 seeded by `dev_and_test/tes_seed/seed_rev85.php`.

## Removed legacy local staff seeds (Rev. 87)

- `kasse`, `einlass`, `service`, `buchhaltung` — `dev_and_test/tes_seed/seed_personal.php`
  (IDs 120–123 removed; cleanup still purges the band).
- `admin@cinehaus.local` — `dev_and_test/tes_seed/seed_personal.php` (ID 130 removed).
- `admin.haupt@cinehaus.local` (160) and `lbergmann`, `trauber`, `mschulz`,
  `rkuhn`, `esommer`, `dkrause` (170–175) — `dev_and_test/tes_seed/seed_bulk.php` (removed;
  cleanup still purges the band).
- `dev_and_test/credentials/02_app_accounts.md` — legacy staff table, second
  admin line and `admin@cinehaus.local` row removed; the doc now points to
  `01_ldap_accounts.md`.

## Root cause: Rev. 85 DIT groups were never found (fixed in Rev. 87)

`LdapClient::gruppenVon()` searched **only** `ou=groups,<base>` — the deprecated
legacy alias. The Rev. 85 two-tier DIT stores the 60 role groups under
`ou=roles` and the 6 department groups under `ou=departments`. Result: every
LDAP staff account authenticated successfully but got **zero roles**, and
`super_admin` never became `mgmt` (the admin check looked for a group `admins`
that does not exist in the Rev. 85 DIT).

Fixes in `app/includes/ldap_client.php`:
- `gruppenVon()` queries `ou=roles` + `ou=departments` + `ou=groups`
  (missing OUs are skipped, results deduped) → roles resolve again.
- `gruppen()` (admin overview) and `zuGruppe()` / `ausGruppe()` use the same
  three tiers via a new `gruppeDn()` resolver.
- `auth_ldap.php` + `iam_sync_lib.php`: `$istAdmin` accepts the
  `super_admin` role group (`in_array('super_admin', $gruppen)`) in addition to
  the legacy `admins` group — the generator (line 123 of
  `generate_ldap_staff.py`) adds the `super_admin` person to every role group
  incl. `super_admin`.

## Admin panel alignment

- Admin routes stay guarded by `seiten_recht_map()` + `route_guard()`;
  permissions come from `MitarbeiterRolle` (LDAP-synced, `Quelle='ldap'`) +
  department inheritance — no local-staff-only checks exist.
- The Website-Admin route group (`webadmin_seiten()`) follows RBAC since Rev. 92
  (ADR-Rev83-02 revised): `mgmt` (LDAP `super_admin`) and holders of the mapped
  permission (`seiten_recht_map()`) are admitted; the optional local
  `cinewebadmin` account is no longer required. Everything else in the Admin
  Suite (:8098) works with LDAP groups as before.

## Acceptance

```bash
# log in with a customer account (DB) and an LDAP staff account (uid) via POST index.php?seite=login
# after LDAP login: SELECT AuthQuelle, PassHash, LdapUid FROM Benutzer WHERE LdapUid='super_admin';
#   → AuthQuelle='ldap', PassHash='!ldap', Rolle='mgmt'
```
