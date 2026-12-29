# 08 — OpenLDAP Roles (Berufe)

> Source: `generated/16_roles_01.ldif` (`cn=<role>,ou=roles,dc=cinehaus,dc=local`)
> + DB `roles` seed (`app/sql/cinehausdb.sql`, Rev. 92 consolidated: 60 → 16 roles;
>   Rev. 108 added `grounds_landscaping` + `warehouse_logistics` → 18).
> The LDAP `cn` = DB `roles.key_name` = Nextcloud group.

## The 18 operational roles

| # | LDAP `cn` | Deutsch | English | Department |
|---|---|---|---|---|
| 1 | `cinema_management` | Kinoleitung | Cinema Management | Führung & Verwaltung |
| 2 | `program_booking` | Programm & Buchung | Program & Booking | Führung & Verwaltung |
| 3 | `finance_controlling` | Finanzen & Controlling | Finance & Controlling | Führung & Verwaltung |
| 4 | `admin_it_compliance` | Verwaltung, IT & Compliance | Administration, IT & Compliance | Führung & Verwaltung |
| 5 | `marketing_crm_pr` | Marketing, CRM & PR | Marketing, CRM & PR | Marketing, Events & B2B |
| 6 | `events_b2b_vip` | Events, B2B & VIP | Events, B2B & VIP | Marketing, Events & B2B |
| 7 | `customer_support` | Kundenservice | Customer Support | Marketing, Events & B2B |
| 8 | `boxoffice_sales` | Kasse & Verkauf | Box Office & Sales | Einlass & Gästeservice |
| 9 | `usher_guest_service` | Einlass & Gästeservice | Usher & Guest Service | Einlass & Gästeservice |
| 10 | `concessions_bar` | Theke & Bar | Concessions & Bar | Gastronomie & Hospitality |
| 11 | `restaurant_catering` | Restaurant & Catering | Restaurant & Catering | Gastronomie & Hospitality |
| 12 | `kitchen_stewarding` | Küche & Stewarding | Kitchen & Stewarding | Gastronomie & Hospitality |
| 13 | `entertainment_host` | Entertainment & Animation | Entertainment Host | Entertainment & Freizeit |
| 14 | `projection_media_tech` | Vorführung & Medientechnik | Projection & Media Tech | Technik, Facility & Sicherheit |
| 15 | `facility_logistics` | Facility & Logistik | Facility & Logistics | Technik, Facility & Sicherheit |
| 16 | `safety_security_haccp` | Sicherheit, HSE & HACCP | Safety, Security & HACCP | Technik, Facility & Sicherheit |
| 17 | `grounds_landscaping` | Gärtner & Geländepflege | Grounds & Landscaping | Technik, Facility & Sicherheit |
| 18 | `warehouse_logistics` | Lager & Logistik | Warehouse & Logistics | Technik, Facility & Sicherheit |

## LDAP entry shape

```ldif
dn: cn=marketing_crm_pr,ou=roles,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: marketing_crm_pr
description: Operational role (Rev. 92 consolidated)
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
```

## Role → key permissions (DB `role_permissions`, excerpt)

| Role | Notable permissions |
|---|---|
| cinema_management | `dashboard.view`, `films.manage`, `screenings.manage`, `pos.manage`, `stats.view`, `marketing.manage`, `facility.manage` (mgmt short-circuit) |
| program_booking | `films.manage`, `screenings.manage`, `events.manage`, `specials.manage`, `planner.gantt` |
| finance_controlling | `accounting.*`, `payments.view`, `receipts.preview`, `erp.manage` |
| admin_it_compliance | `iam.manage`, `system.manage`, `api.manage`, `services.manage`, `tickets.scan` |
| marketing_crm_pr | `marketing.manage`, `events.market`, `maps.view`, `loyalty.manage`, `news.manage`, `gallery.manage` |
| events_b2b_vip | `marketing.manage`, `events.market`, `b2b.manage`, `organization.manage` |
| customer_support | `bookings.view`, `guestbook.moderate`, `links.use` |
| boxoffice_sales | `pos.use`, `vouchers.redeem`, `fanshop.use`, `fanshop.manage` |
| usher_guest_service | `bookings.checkin`, `tickets.scan`, `bar.preorders`, `auditor.readonly` |
| concessions_bar | `bar.manage`, `concessions.use`, `pos.use`, `snacks.manage` |
| restaurant_catering | `restaurant.manage`, `pos.use`, `b2b.manage` |
| kitchen_stewarding | `restaurant.manage`, `snacks.manage` |
| entertainment_host | `bookings.view`, `specials.manage`, `gallery.manage`, `fanshop.use`, `pos.use` |
| projection_media_tech | `cinema_control`, `films.manage`, `halltech.manage`, `hardware.manage`, `gallery.manage` |
| facility_logistics | `facility.manage`, `maintenance.manage`, `equipment.manage`, `parking.manage`, `floors.manage`, `maps.view` |
| safety_security_haccp | `facility.manage`, `maintenance.manage`, `emergency.trigger`, `tickets.scan`, `floors.manage` |
| grounds_landscaping | `facility.manage`, `maintenance.manage`, `maps.view`, `floors.view`, `links.use` |
| warehouse_logistics | `facility.manage`, `maintenance.manage`, `equipment.manage`, `maps.view`, `floors.view`, `links.use` |

> Role permission sets are the consolidated **union** of the former 60 sub-roles
> (Rev. 92). `mgmt` role (global admin) short-circuits every permission check.
> Full approvals: `app/includes/auth.php` → `seiten_recht_map()` and DB `role_permissions`.
