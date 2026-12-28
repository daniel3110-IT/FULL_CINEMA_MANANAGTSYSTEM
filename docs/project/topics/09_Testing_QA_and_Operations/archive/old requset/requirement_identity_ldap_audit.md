# Requirement — Identity & LDAP Audit (credential matrix, admin accounts, addon logins)

> Status: NOT IMPLEMENTED · Roadmap (16.12.2026, Phase 05) · Workstream 5
> Source: Master planning Phase 3 · Authoritative reference: `test_credentials.md`

## Goal

Audit and fix the full identity chain across OpenLDAP, phpLDAPadmin, Nextcloud
and connected addons: prove person-independent administrative accounts, verify
the Nextcloud admin login, diagnose LDAP logins for Nextcloud/addons, and
deliver a tested credential matrix in `test_credentials.md`.

## Architecture (as built)

| Layer | Component | Reference |
|---|---|---|
| Directory | OpenLDAP `dc=cinehaus,dc=local`, `ou=people`, `ou=groups`, `ou=services` | `docker_containers/ldap/templates/*.ldif.tpl` |
| Admin UI | phpLDAPadmin `:8085`, Bind DN `cn=admin,dc=cinehaus,dc=local` | `docker_containers/phpldapadmin/config.php` |
| Webapp auth | `includes/auth.php`, `includes/auth_ldap.php` (JIT provisioning) | `archive/architecture_v2/06_integration_decoupling_rev39.md` §3 |
| Groupware | Nextcloud `:8080`, LDAP sync via `bin/nc-provision.sh` | `docker_containers/bin/nc-provision.sh` |
| Service accounts | `cn=svc_webapp`, `cn=svc_nextcloud` in `ou=services` (Rev. 49: `svc_mailcow` entfernt) | rendered from `.env` by `bin/ldap-render.sh` |

## Business rules (draft)

- All administrative accounts are **person-independent** system accounts
  (LDAP master, Nextcloud admin, application break-glass admin) and never
  require a pre-created employee profile.
- The LDAP master admin (`cn=admin,dc=cinehaus,dc=local`) authenticates
  directly; documents use the full DN (typing `admin` yields error 34).
- Service accounts stay in `ou=services` — never in `ou=people`, so they do not
  appear in user searches of LDAP/Nextcloud.
- `test_credentials.md` stays fictional and committed (AGENT.md §10); real
  local secrets live only in `docker/dev/.env`.
- Every documented test account is verified against every deployed system
  before it is marked as verified.

## Functional requirements

| # | Requirement |
|---|---|
| FR-1 | Verify person-independent admin accounts (LDAP master, NC admin, break-glass admin) |
| FR-2 | Add Nextcloud admin credentials to `test_credentials.md` and verify the login |
| FR-3 | Test phpLDAPadmin login with the central LDAP admin account |
| FR-4 | Document the phpLDAPadmin procedure (Bind DN format, connection parameters) |
| FR-5 | Diagnose LDAP login failures: bind DN, search filter, base DN, group mapping, TLS |
| FR-6 | Reproduce/fix LDAP logins for Nextcloud and connected addons |
| FR-7 | Test every account in `test_credentials.md` across all deployed systems |
| FR-8 | Update `test_credentials.md` with verified status notes |

## Non-functional requirements

| # | Requirement |
|---|---|
| NFR-1 | Verification is non-destructive: no credential rotation, no volume reset without an ADR |
| NFR-2 | `test_credentials.md` contains no real secrets (fictional values only) |
| NFR-3 | LDAP documentation conforms to `docs/architecture/guidelines/` structure (tables, English) |
| NFR-4 | `code_audit.py` exit 0 (no secret pattern committed) |

## Acceptance criteria

- Admin accounts proven person-independent: bind succeeds with no employee record.
- Nextcloud admin login works with the documented credential; row added to the matrix.
- phpLDAPadmin login with `cn=admin,dc=cinehaus,dc=local` documented and verified.
- LDAP accounts log into Nextcloud (and addons in scope); root cause of any failure documented.
- Full credential matrix lists each account × each system with verified status.
- `python3 tools/code_audit.py` exit 0; doc links resolve.

## Implementation plan (draft)

1. Inventory every account in `test_credentials.md`; map to LDAP DN/group and DB row.
2. Verify LDAP master bind (`ldapwhoami -D cn=admin,dc=cinehaus,dc=local`).
3. Verify phpLDAPadmin login path and document Bind DN + connection parameters.
4. Add Nextcloud admin credentials; verify login; document in the matrix.
5. Inspect Nextcloud `user_ldap` config (bind DN, base DN, filter, group mapping, TLS mode).
6. Reproduce failing LDAP logins; fix config; re-test; record root cause.
7. Re-test every account across OpenLDAP, phpLDAPadmin, Nextcloud, webapp, addons.
8. Update `test_credentials.md`; run gates; update the docs index.

## Verification gates

| Gate | Expectation |
|---|---|
| `ldapwhoami` with master DN | success, no error 34 |
| `ldapsearch` with `svc_nextcloud` | 0 entries of `ou=services` in people searches |
| Nextcloud admin + LDAP user login | both succeed |
| phpLDAPadmin login (master DN) | succeeds |
| `python3 tools/code_audit.py` | exit 0 |

## Roles & FinOps

- Lead: `security/senior-security-engineer.md`
- Support: `devops/senior-devops.md`, `engineering/senior-software-engineer.md`
- Tier: Low (audit + documentation) · High-End: **No** · Cost ceiling: ≈ $0.5 (FINOPS report §5)

## Risks & open questions

- Stale `ldap_data`/`ldap_config` volumes hide LDIF changes → reset only via
  `bash docker_containers/bin/ldap-reset.sh --yes` (documented consequence).
- Open: which addons are in scope beyond Nextcloud (Collabora/Talk)? (Rev. 49: Mailcow entfernt)
- Open: should Nextcloud admin be a local NC account or an LDAP `admins` member?
