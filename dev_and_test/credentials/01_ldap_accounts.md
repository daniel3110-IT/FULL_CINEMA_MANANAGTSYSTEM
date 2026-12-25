# 01 · LDAP Accounts & Infrastructure — Rev. 85 (fictional Dev/Test data)

> Two-tier DIT (canonical English CNs): `ou=departments` (6 area groups) + `ou=roles` (60 roles).
> Base DN `dc=cinehaus,dc=local`; rendered via `bin/ldap-render.sh`; generator `dev_and_test/tools_dev/generate_ldap_staff.py`.
> All data is fictional — never production.

## Server & binds
| Item | Value |
|---|---|
| LDAP (compose) | `ldap://ldap:389` · phpLDAPadmin http://localhost:8085 |
| Base DN | `dc=cinehaus,dc=local` |
| Master bind | `cn=admin,dc=cinehaus,dc=local` · `LDAP_ADMIN_PASS` (.env) |
| Webapp service | `cn=svc_webapp,ou=services,...` · `LDAP_BIND_PASS` |
| Nextcloud ro bind | `cn=svc_nextcloud,ou=services,...` · `LDAP_NC_BIND_PASS` |

## DIT
```
dc=cinehaus,dc=local
├─ ou=people         253 people (super_admin, qa01, qa02, emp001..emp250)
├─ ou=departments    6 area groups (parent tier)
├─ ou=roles          60 operational role groups
├─ ou=services       svc_webapp (rw), svc_nextcloud (ro)
└─ ou=groups         DEPRECATED alias (one revision)
```

## Accounts (uniform fictional passwords)
| Role | uid | DN | mail | password |
|---|---|---|---|---|
| Super Admin | `super_admin` | `uid=super_admin,ou=people,dc=cinehaus,dc=local` | super_admin@cinehaus.local | `Admin#2026!` |
| QA 1 | `qa01` | `uid=qa01,ou=people,...` | qa01@cinehaus.local | `Staff#2026x` |
| QA 2 | `qa02` | `uid=qa02,ou=people,...` | qa02@cinehaus.local | `Staff#2026x` |
| Simulation | `emp001`..`emp250` | `uid=empNNN,ou=people,...` | empNNN@cinehaus.local | `Staff#2026x` |

- QA1 roles: cinema_management, accounting_finance, audit_revenue_assurance, it_support.
- QA2 roles: duty_shift_supervisor, ticketing_boxoffice, restaurant_dining_service, projection_cinema_tech.
- Each emp has 2-4 overlapping roles (deterministic, `random.Random(85)`), 455 dept memberships, 750 role memberships.

## Departments (ou=departments)
| cn | LabelDe | LabelEn | mail list |
|---|---|---|---|
| dept_executive_admin_backoffice | Führung & Verwaltung | Executive & Back Office | management@, accounting@ |
| dept_marketing_events_b2b | Marketing, Events & B2B | Marketing, Events & B2B | marketing@ |
| dept_front_of_house_service | Einlass & Gästeservice | Front of House & Guest Service | service@ |
| dept_gastronomy_hospitality | Gastronomie & Hospitality | Gastronomy & Hospitality | gastro@ |
| dept_entertainment_leisure | Entertainment & Freizeit | Entertainment & Leisure | entertainment@ |
| dept_tech_facility_safety | Technik, Facility & Sicherheit | Tech, Facility & Safety | tech-facility@ |

## Verify
```bash
python3 dev_and_test/tools_dev/generate_ldap_staff.py
bash dev_and_test/docker_containers/bin/ldap-render.sh && bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes
docker exec cinehaus-ldap ldapsearch -x -H ldap://localhost -D cn=admin,dc=cinehaus,dc=local -w "$LDAP_ADMIN_PASS" \
  -b ou=people,dc=cinehaus,dc=local dn | grep -c '^dn:'   # 253
docker exec cinehaus-ldap ldapsearch -x -H ldap://localhost -D cn=admin,dc=cinehaus,dc=local -w "$LDAP_ADMIN_PASS" \
  -b ou=roles,dc=cinehaus,dc=local dn | grep -c '^dn:'    # 60
```
