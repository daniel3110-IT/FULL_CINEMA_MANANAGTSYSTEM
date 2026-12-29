# 07 — OpenLDAP Departments (Bereiche)

> Source: `generated/15_departments_01.ldif` (`cn=dept_*,ou=departments,dc=cinehaus,dc=local`)
> + DB `departments` seed (`app/sql/cinehausdb.sql`). 6 departments (parent tier).

## The 6 areas

| # | LDAP `cn` (= `departments.key_name`) | Deutsch | English |
|---|---|---|---|
| 1 | `dept_executive_admin_backoffice` | Führung & Verwaltung | Executive & Back Office |
| 2 | `dept_marketing_events_b2b` | Marketing, Events & B2B | Marketing, Events & B2B |
| 3 | `dept_front_of_house_service` | Einlass & Gästeservice | Front of House & Guest Service |
| 4 | `dept_gastronomy_hospitality` | Gastronomie & Hospitality | Gastronomy & Hospitality |
| 5 | `dept_entertainment_leisure` | Entertainment & Freizeit | Entertainment & Leisure |
| 6 | `dept_tech_facility_safety` | Technik, Facility & Sicherheit | Tech, Facility & Safety |

## Department → roles (Berufe)

| Department | Roles assigned (LDAP `cn`) |
|---|---|
| Führung & Verwaltung | `cinema_management`, `program_booking`, `finance_controlling`, `admin_it_compliance` |
| Marketing, Events & B2B | `marketing_crm_pr`, `events_b2b_vip`, `customer_support` |
| Einlass & Gästeservice | `boxoffice_sales`, `usher_guest_service` |
| Gastronomie & Hospitality | `concessions_bar`, `restaurant_catering`, `kitchen_stewarding` |
| Entertainment & Freizeit | `entertainment_host` |
| Technik, Facility & Sicherheit | `projection_media_tech`, `facility_logistics`, `safety_security_haccp`, `grounds_landscaping`, `warehouse_logistics` |

## LDAP entry shape

```ldif
dn: cn=dept_marketing_events_b2b,ou=departments,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: dept_marketing_events_b2b
description: Area/Department group 2 (parent tier)
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
```

## Notes

- Department `key_name` is the LDAP `cn`; the app permission union adds
  `department_permissions` to the role permissions (`auth.php` → `rechte_laden()`).
- Department membership is also expressed via `31_dept_members_0*.ldif`.
- Each department can carry its own permission set (`department_permissions`), e.g.
  dept 2 → `marketing.manage`, `events.market`, `maps.view`; dept 6 →
  `facility.manage`, `maintenance.manage`, `equipment.manage`, `parking.manage`, `maps.view`.
