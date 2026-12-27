# RBAC Cross-System Matrix (Rev. 103)

> **Status:** implemented · **Source of truth for:** LDAP-group → permission mapping across
> Management Center, Dolibarr ERP/CRM, Nextcloud 35 and Invoice Ninja · 2026-12-27

## 1. LDAP role groups (`ou=roles,dc=cinehaus,dc=local`)

| LDAP group | Legacy 16-role tier | Seeded users (of 3,000) |
|---|---|---:|
| `super_admin` | `admin_it_compliance` | 8 + root `uid=super_admin` |
| `cinema_management` | `cinema_management` | 30 |
| `shift_lead` | `usher_guest_service` | 120 |
| `projection_tech` | `projection_media_tech` | 50 |
| `ticketing_concessions` | `boxoffice_sales` / `usher_guest_service` / `concessions_bar` / `restaurant_catering` / `entertainment_host` (rotating) | 1,600 |
| `accounting_finance` | `finance_controlling` | 160 |
| `hr_scheduling` | `admin_it_compliance` | 120 |
| `marketing_events` | `marketing_crm_pr` / `events_b2b_vip` (alternating) | 240 |
| `it_support` | `admin_it_compliance` | 72 |
| `security_patrol` | `safety_security_haccp` | 180 |
| `cleaning_maintenance` | `facility_logistics` | 250 |
| `external_contractor` | `facility_logistics` | 170 |

Source: `dev_and_test/tools_dev/generate_ldap_staff_3000.py` (deterministic seed 103).

## 2. Deterministic group → permission rules

| LDAP group | Management Center | Dolibarr (`llx_user` / `llx_usergroup`) | Nextcloud group folders | Invoice Ninja |
|---|---|---|---|---|
| `super_admin` | `mgmt` short-circuit (all rights) | `admin=1` (unrestricted) + group `super_admin` | 01, 04, 05, 07 (rw) | full admin (OIDC claims) |
| `cinema_management` | Management Center modules (`management.view` etc.) | group `cinema_management`, employee | 01, 02, 04(rw), 05, 06, 07 | admin account |
| `shift_lead` | Management Center operational modules | group `shift_lead`, employee | 02, 03, 07 | standard |
| `projection_tech` | Management Center modules | group `projection_tech`, employee | 02, 03, 07 | standard |
| `ticketing_concessions` | Management Center modules | group `ticketing_concessions`, employee | 02, 07 | standard |
| `accounting_finance` | `accounting.view` etc. | group `accounting_finance`, employee | 04, 07 | finance user |
| `hr_scheduling` | HR modules | group `hr_scheduling`, employee | 05, 07 | standard |
| `marketing_events` | Management Center modules | group `marketing_events`, employee | 06, 07 | standard |
| `it_support` | System / IAM modules | group `it_support`, employee | 03, 07 | standard |
| `security_patrol` | Management Center modules | group `security_patrol`, employee | 07 | standard |
| `cleaning_maintenance` | Management Center modules | group `cleaning_maintenance`, employee | 07 | standard |
| `external_contractor` | Management Center modules | group `external_contractor`, employee | 07 | minimal |

## 3. Enforcement points (scripts)

| Concern | Script |
|---|---|
| LDAP users (3,000) + manager DNs | `dev_and_test/tools_dev/generate_ldap_staff_3000.py` |
| Dolibarr bulk import + `admin=1` + group mirroring | `dev_and_test/docker_containers/bin/dolibarr-rbac-sync.sh` |
| Nextcloud apps, skeleton off, 7 group folders, Talk rooms | `dev_and_test/docker_containers/bin/nc-galerie-provision.sh` |
| Nextcloud LDAP bulk registration | `dev_and_test/docker_containers/bin/nc-ldap-sync-3000.sh` |
| Invoice Ninja OIDC/LDAP fix | `dev_and_test/docker_containers/bin/invoice-ninja-sync.sh` |
| Seamless SSO orchestration | `dev_and_test/docker_containers/bin/sso-auto-login-provision.sh` |

## 4. SSO (auto-login) chain

1. Management Center session (LDAP account) → **Launcher** cards carry the signed
   hand-off token (CINEHAUS containers) or the `user_oidc` deep-link
   (`/apps/user_oidc/login/1?redirect_url=<app>` for the 8 Nextcloud apps —
   `app/includes/externe_portale.php`, `app/includes/service_launcher.php`).
2. Nextcloud: `user_oidc` provider `authentik`, `preferred_username = LDAP uid`,
   `allow_other_auth_backends=1` (prevents duplicate accounts).
3. Dolibarr: `ldap,dolibarr` auth in `conf.php` (LDAP bind `cn=svc_webapp`) +
   OIDC app `cinehaus-dolibarr` (blueprint 03).
4. Invoice Ninja: OIDC app `cinehaus-invoiceninja` (blueprint 04),
   Authentik LDAP source `00_ldap_source.yaml` federates OpenLDAP.

Verification: `bash dev_and_test/docker_containers/bin/sso-auto-login-provision.sh`
