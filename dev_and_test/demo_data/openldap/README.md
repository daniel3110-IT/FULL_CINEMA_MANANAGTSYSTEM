# demo_data/openldap — Demo Directory Accounts

> Dev/Test only. Canonical files stay in their runtime home (no duplication).

| Need | Canonical path |
|---|---|
| LDIF templates + generated bootstrap | `dev_and_test/docker_containers/ldap/` |
| Demo staff accounts generator | `dev_and_test/tes_seed/seed_ldap_users.py` |
| Generated LDIF output | `dev_and_test/tes_seed/generated/ldap_staff.ldif` |
| Demo credentials (fictional) | `dev_and_test/credentials/01_ldap_accounts.md` |

## Profiles

- `profiles/minimal_cinema.env` — `LDAP_MODE=off` (local auth only)
- `profiles/standard_cinema.env` — dev stack LDAP (container `ldap`)
- `profiles/full_enterprise.env` — external LDAP + SSO/Authentik presets

Never copy real directory dumps into this folder. The `homeDirectory`
attribute (`/home/<uid>`) in generated LDIFs is POSIX schema data inside the
LDAP tree, not a host path.
