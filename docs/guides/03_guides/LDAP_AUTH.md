# LDAP authentication guide (Rev. 45)

> **Scope:** OpenLDAP login for the website (LDAP-first), phpLDAPadmin/ACL setup,
> Nextcloud mapping, troubleshooting.
> **Source:** `LDAP_AUTH_FIX.md` (ROOT, Rev. 44) · verified against
> `app/includes/auth_ldap.php`, `app/pages/login.php`, `dev_and_test/docker_containers/bin/*` on 15.12.2026.
> **Test accounts (canonical):** [`dev_and_test/credentials/01_ldap_accounts.md`](../../../dev_and_test/credentials/01_ldap_accounts.md)
> (Rev. 60C; RBAC binding: `03_rbac_matrix.md`).

## 1. Scope / feature flag

- LDAP integration is controlled by `integration_enabled('ldap')`
  (`app/includes/integrations.php`; resolution: `dev_and_test/docker_containers/integrations.json` →
  `CINEHAUS_INTEGRATION_LDAP=1` → default **OFF**).
- Consumers: `app/pages/login.php` (Z.33), `app/includes/auth_ldap.php` (Z.38),
  `app/includes/ldap_client.php` (Z.56), `dev_and_test/tes_seed/iam_sync.php`, `dev_and_test/tes_seed/ldap_probe.php`.

## 2. Login flow — LDAP-first, local fallback, break-glass

`app/pages/login.php` (Z.30–71) + `app/includes/auth_ldap.php` (Z.5–20, Z.33–62):

1. Empty password/identifier is rejected immediately.
2. Flag OFF, LDAP not configured or unreachable (3 s timeout) → `null`
   ("not responsible") → the **local password path** continues.
3. Person lookup by `uid`/`mail` (resolver in `ldap_client.php`: `findePerson()`,
   `loginVarianten()`); accepts `flastname`, `f.lastname` or the e-mail address.
   No LDAP account found → `null` → local path (local customers).
4. Bind with the user's password (fresh connection):
   - OK → JIT provisioning: user created/updated by `LdapUid`,
     `AuthQuelle='ldap'`, `PassHash='!ldap'` (no local password; an existing local
     hash is kept if present), `MitarbeiterRolle` synced from LDAP groups
     (`Quelle='ldap'`); role `mgmt` if group `admins`, otherwise `mitarbeiter`.
   - Wrong password → definitive rejection (`['ok'=>false]`) → **no local fallback**
     for LDAP accounts.
5. Local path (only when LDAP is not responsible): `email OR name` lookup,
   `password_verify()` against `Benutzer.PassHash`; generic error message
   (no user enumeration).
6. **Break-glass:** local `mgmt` accounts with their own password hash stay usable
   as long as their `AuthQuelle='lokal'` — even when LDAP is off.
7. `AuthQuelle='ldap'` accounts have no usable local hash (`PassHash='!ldap'`),
   so they cannot bypass LDAP via the local path.

## 3. LDAP ACLs & phpLDAPadmin configuration

- **phpLDAPadmin config:** `dev_and_test/docker_containers/phpldapadmin/config.php` (+ `Dockerfile`,
  baked into `osixia/phpldapadmin:0.9.0`; service `lam` builds from `./phpldapadmin`).
  Two login servers are configured: *Login per uid* (`login.attr = uid`,
  service bind `cn=svc_webapp,ou=services,dc=cinehaus,dc=local`) and
  *Login per DN* (fallback/root). Host = `ldap` (service DNS, not `localhost`),
  port `389`, base `dc=cinehaus,dc=local`.
- **ACLs:** group `cn=admins,ou=groups,dc=cinehaus,dc=local` (`groupOfUniqueNames`)
  gets full read/write **before** the general `to *` rule; `attrs=children` for add,
  `to *` for modify/delete, userPassword rule for password changes, final fallback
  `by self write by users read by anonymous auth`. Full `olcAccess` set:
  see `LDAP_AUTH_FIX.md` §5.
- **Apply (idempotent, backup + live verification):**
  `bash dev_and_test/docker_containers/bin/apply-ldap-acl.sh --yes`
  (detects `olcDatabase={1}mdb,cn=config`, backs up `olcAccess` to
  `dev_and_test/docker_containers/ldap/acl/`, replaces atomically, verifies bind + write as `uid=admin`).
- **Reset caveat:** `bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes` deletes the
  `ldap_config` volume → run `apply-ldap-acl.sh --yes` again afterwards.
- Rebuild: `cd dev_and_test/docker_containers && docker compose --profile identity up -d --build ldap lam`.

## 4. Nextcloud group filter

Configured by `dev_and_test/docker_containers/bin/nc-provision.sh` (Nextcloud LDAP login filter accepts
`uid`, full mail **and** `flastname@domain`):

```bash
CFG=s01   # check config id: occ ldap:show-config
occ ldap:set-config $CFG ldapUserFilter   "(objectClass=inetOrgPerson)"
occ ldap:set-config $CFG ldapLoginFilter  "(&(objectClass=inetOrgPerson)(|(uid=%uid)(mail=%uid)(mail=%uid@cinehaus.local)))"
occ ldap:set-config $CFG ldapExpertUsernameAttr uid
occ ldap:set-config $CFG ldapEmailAttribute     mail
occ ldap:set-config $CFG ldapUserDisplayName    cn
occ ldap:test-config $CFG
```

LDAP group names correspond to `PersonalRolle` keys (= `cn` = Nextcloud group).

## 5. Demo passwords are fictional (dev only)

> **Secret note (B-16/M-18):** Every password mentioned in `LDAP_AUTH_FIX.md`
> (e.g. the `Admin#2026!` / `Personal#26` / `LDAP#Admin2026x` examples) and in
> `test_credentials.md` is a **demo/dev placeholder (fictional)** — never a
> production secret. Real values live only in `dev_and_test/docker_containers/.env` / `.env`
> (gitignored; e.g. `LDAP_ADMIN_PASS`, `LDAP_BIND_PASS`) or in the host env.

## 6. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| `Invalid DN syntax (34)` for user | phpLDAPadmin in DN mode with a short name; use the **"Login per uid"** server or supply the full DN |
| `Failed to Authenticate … Invalid Username or Password` | anonymous search blocked by ACLs or wrong bind account → verify service bind / `apply-ldap-acl.sh` |
| `Unable to connect to LDAP server` | `lam` must reach `ldap:389` over `ch_integration`; `ldap` must be healthy (`depends_on: service_healthy`); half-initialized volume → `bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes`, then run `apply-ldap-acl.sh --yes` again |
| `uid=admin` can log in but cannot change entries | `cn=admins` lacks write (osixia default ACL) → apply `apply-ldap-acl.sh --yes` |
| Website/Nextcloud identifiers inconsistent | filter must accept `uid`, full mail and `flastname@domain` → see §4 and `LDAP_AUTH_FIX.md` §7 |
| After `ldap-reset.sh`: no admin write | config volume deleted → re-run `apply-ldap-acl.sh --yes` |

## 7. Verification checklist

```bash
# 1) containers healthy + shared network
cd dev_and_test/docker_containers && docker compose --profile identity up -d --build ldap lam
docker compose ps

# 2) bind as staff admin (expect: dn:uid=admin,ou=people,dc=cinehaus,dc=local)
docker exec cinehaus-ldap ldapwhoami -x -H ldap://localhost \
  -D "uid=admin,ou=people,dc=cinehaus,dc=local" -w "<LDAP_ADMIN_DEMO_PASS>"

# 3) apply ACL + write test (admins group)
bash dev_and_test/docker_containers/bin/apply-ldap-acl.sh --yes

# 4) Nextcloud
docker compose exec -T -u 33 nextcloud php occ ldap:test-config s01
```

## 8. References

- `LDAP_AUTH_FIX.md` (ROOT, Rev. 44 — full root-cause and ACL details)
- `docs/archive/architecture_v2/06_integration_decoupling_rev39.md`
- `dev_and_test/docker_containers/phpldapadmin/config.php`, `dev_and_test/docker_containers/bin/apply-ldap-acl.sh`,
  `dev_and_test/docker_containers/bin/nc-provision.sh`, `dev_and_test/docker_containers/bin/ldap-reset.sh`
- `app/includes/auth_ldap.php`, `app/includes/ldap_client.php`, `app/pages/login.php`
