# Rev. 92 — Role Mapping & Access Permission Matrix (60 → 16)

> Binding reference for the consolidated RBAC. Every new role carries the **UNION**
> of all permissions from the sub-roles it replaces (old role IDs from the Rev. 85
> 60-role catalogue in `app/sql/cinehausdb.sql`).
> Permission engine: `app/includes/auth.php` (`hat_recht()`, `rechte_laden()` = role
> permissions UNION department permissions; `mgmt` short-circuit unchanged).

## 1. Old → New mapping (60 → 16)

| New ID | New role key | Dept | Replaces (old role_id: key) |
|---:|---|---:|---|
| 1 | cinema_management | 1 | 1 super_admin · 2 cinema_management · 3 duty_shift_supervisor |
| 2 | program_booking | 1 | 6 scheduling_planning · 7 film_distributor_liaison |
| 3 | finance_controlling | 1 | 8 accounting_finance · 9 cash_vault_control · 10 audit_revenue_assurance · 11 procurement_purchasing · 12 inventory_stock_control |
| 4 | admin_it_compliance | 1 | 4 administration · 5 staff_trainer_onboarding · 13 data_privacy_compliance · 14 it_support |
| 5 | marketing_crm_pr | 2 | 15 marketing_campaigns · 16 digital_performance_marketing · 17 loyalty_crm_manager · 18 pr_press_sponsorship · 24 content_social_media |
| 6 | events_b2b_vip | 2 | 19 live_events_premieres · 20 b2b_corporate_events · 21 school_education_coordinator · 22 artist_vip_relations · 23 accreditation_guestlist_desk |
| 7 | customer_support | 2 | 25 customer_care_support |
| 8 | boxoffice_sales | 3 | 26 ticketing_boxoffice · 27 voucher_gift_desk · 28 merch_fan_shop |
| 9 | usher_guest_service | 3 | 29 guest_service_ushers · 30 accessibility_inclusion_guide · 31 vip_inseat_service · 32 cloakroom_lost_found · 33 youth_protection_compliance |
| 10 | concessions_bar | 4 | 38 popcorn_nachos_production · 39 bar_cocktail_lounge · 40 cafe_dessert_gelato · 41 concessions_counter |
| 11 | restaurant_catering | 4 | 34 restaurant_dining_service · 36 event_banquet_catering |
| 12 | kitchen_stewarding | 4 | 35 kitchen_hot_food · 37 backshop_bakery · 42 stewarding_dishwashing |
| 13 | entertainment_host | 5 | 43 kids_birthday_animation · 44 arcade_vr_esports · 45 photo_souvenir_point |
| 14 | projection_media_tech | 6 | 46 projection_cinema_tech · 47 premium_format_imax_3d · 48 film_print_archive_courier · 49 stage_live_event_tech · 50 digital_signage_media_ops |
| 15 | facility_logistics | 6 | 51 warehouse_logistics · 53 cleaning_housekeeping · 54 waste_disposal_recycling · 55 facility_building_tech · 56 refrigeration_dispensing_tech · 57 upholstery_seating_carpentry · 58 parking_exterior_grounds |
| 16 | safety_security_haccp | 6 | 52 quality_hygiene_officer · 59 fire_safety_first_aid · 60 security_access_control |

> `super_admin` is no longer a role key. The `uid=super_admin` account remains the
> root admin and a `uniqueMember` of all 16 roles and all 6 departments.
> `cinema_management` (role 1) is the consolidated admin role → `mgmt` short-circuit
> in `auth_ldap.php` / `iam_sync_lib.php`.

## 2. Consolidated permission sets (role_permissions seed)

| Role | Permissions (union) |
|---|---|
| 1 cinema_management | ai.use, bar.manage, bookings.cancel, bookings.create, bookings.view, concessions.use, dashboard.view, emergency.trigger, employees.view, films.manage, floors.manage, floors.view, halls.view, hardware.manage, links.use, management.view, planner.gantt, pos.manage, pos.use, restaurant.manage, screenings.manage, screenings.view, shift.handover, stats.view, talk.use, timetracking.manage, timetracking.view, vouchers.redeem |
| 2 program_booking | ai.use, b2b.manage, chaos.inject, emergency.trigger, events.manage, films.manage, floors.view, guestbook.moderate, halls.status, hardware.manage, links.use, news.manage, planner.gantt, rss.manage, screenings.manage, screenings.view, sops.view, specials.manage, stats.view, talk.use, timetracking.view |
| 3 finance_controlling | accounting.export, accounting.manage, accounting.view, auditor.readonly, erp.manage, exports.csv, invoices.view, links.use, members.view, payments.view, pos.manage, receipts.preview, services.manage, snacks.manage, stats.view, timetracking.manage, timetracking.view |
| 4 admin_it_compliance | api.manage, auditor.readonly, bar.manage, bar.preorders, bookings.checkin, bookings.view, concessions.use, employees.manage, employees.view, floors.view, iam.manage, knowledge.manage, links.use, lounge.packages, restaurant.manage, services.manage, snacks.manage, system.manage, talk.use, tickets.scan, timetracking.view |
| 5 marketing_crm_pr | bookings.view, gallery.manage, links.use, loyalty.manage, news.manage, specials.manage, stats.view |
| 6 events_b2b_vip | b2b.manage, bookings.checkin, bookings.view, links.use, organization.manage, screenings.manage, specials.manage, tickets.scan |
| 7 customer_support | bookings.view, guestbook.moderate, links.use |
| 8 boxoffice_sales | bookings.view, fanshop.manage, fanshop.use, links.use, pos.use, vouchers.redeem |
| 9 usher_guest_service | auditor.readonly, bar.preorders, bookings.checkin, bookings.view, links.use, restaurant.manage, tickets.scan |
| 10 concessions_bar | bar.manage, concessions.use, links.use, pos.use, snacks.manage |
| 11 restaurant_catering | b2b.manage, links.use, pos.use, restaurant.manage |
| 12 kitchen_stewarding | links.use, restaurant.manage, snacks.manage |
| 13 entertainment_host | bookings.view, fanshop.use, gallery.manage, links.use, pos.use, specials.manage |
| 14 projection_media_tech | cinema_control, films.manage, gallery.manage, halltech.manage, hardware.manage, links.use, specials.manage |
| 15 facility_logistics | bar.manage, erp.manage, floors.manage, floors.view, hardware.manage, links.use, snacks.manage |
| 16 safety_security_haccp | auditor.readonly, emergency.trigger, floors.manage, links.use, restaurant.manage, tickets.scan |

> The union is derived 1:1 from the live pre-migration DB (60 roles, incl. the
> blanket `links.use` grant): 156 role_permissions rows total.

Department-level rights (`department_permissions`, unchanged): D1 management.view,
employees.view · D2 news.manage, bookings.view · D3 bookings.view, tickets.scan ·
D4 restaurant.manage, snacks.manage · D5 specials.manage, fanshop.use ·
D6 hardware.manage, floors.view.

## 3. Legacy groups removed (ou=groups, 10)

`admins` · `theater_management` · `program_planning` · `box_office` · `admission` ·
`concessions_bar` · `projectionists` · `marketing_events` · `accounting` · `service_staff`

Removed from: LDIF template `00_structure.ldif.tpl` (OU + entries) · `ldap_client.php`
search bases · `auth_ldap.php` + `iam_sync_lib.php` admin checks · `nc-provision.sh`
(group list, admin mirror, groupfolders) · e2e auth test expectations · credentials docs.

> Note: `concessions_bar` now exists ONLY as a consolidated **role** CN under
> `ou=roles` (new role 10) — the legacy `ou=groups` entry with the same CN is gone.

## 4. QA account seed fix

Before (bug): `for cn in QA_ROLES["qa01"] + QA_ROLES["qa02"]` assigned everything to
uid=qa01 (qa01 had 8 roles, qa02 had 0). After (fix): per-account iteration →
qa01: 3 roles · qa02: 4 roles.

| Account | Roles (16-role keys) |
|---|---|
| qa01 | cinema_management, finance_controlling, admin_it_compliance |
| qa02 | cinema_management, boxoffice_sales, restaurant_catering, projection_media_tech |
| super_admin | all 16 roles + all 6 departments (root admin) |

## 5. External services (Nextcloud / Mail / Docker)

| Integration | Before | After |
|---|---|---|
| Nextcloud `ldapBaseGroups` | `ou=groups,dc=cinehaus,dc=local` | `dc=cinehaus,dc=local` (16 roles + 6 departments) |
| NC group list (occ group:add) | 8 legacy names | 16 consolidated role names |
| NC admin mirror | `ou=groups` `(cn=admins)` | `ou=roles` `(cn=cinema_management)` |
| NC group folders | theater_management, program_planning, projectionists, marketing_events, accounting, box_office | cinema_management, program_booking, projection_media_tech, marketing_crm_pr, finance_controlling, boxoffice_sales |
| Mail group sync (`mail_group_sync.php`) | department mail lists unchanged — no role CNs referenced | unchanged |
| Docker compose / integrations.json | no role CNs referenced | unchanged |
| LDAP ACL (`05_acl.ldif.tpl`) | svc_webapp write / svc_nextcloud read / super_admin manage — OU-agnostic (`to *`) | unchanged (still valid for ou=roles/departments) |
| Authentik LDAP source (`00_ldap_source.yaml`) | `additional_group_dn: "ou=groups"` | `additional_group_dn: "ou=roles"` (16 role groups) |
| Authentik SSO role map (`sso_config.php`) | 8 legacy group names → mgmt/mitarbeiter | 16 role keys → mgmt/mitarbeiter (`cinema_management` → `mgmt`) |
| `apply-ldap-acl.sh` | ACL group `cn=admins,ou=groups` | ACL group `cn=cinema_management,ou=roles` |
| `credentials.json` (machine-readable) | legacy groups + old test-user groups | 16 role keys; users super_admin/qa01/qa02 + staff_band; rbac_accounts remapped |

> Live Nextcloud note: `user_ldap` is installed but currently **disabled** (only
> NCAdmin/admin exist) — no stale `ou=groups` LDAP config to clean; running the
> updated `nc-provision.sh` later configures the new group base automatically.

## 6. Full-systems audit (Rev. 92)

All app surfaces share the same auth/RBAC engine (`app/includes/auth.php` —
permission keys, `hat_recht()`/`requireRecht()`/`route_guard()`); no role CNs
are hardcoded in routes or controllers:

| System / surface | Role/group handling | Status |
|---|---|---|
| Cinema Website (public-web :8081) | login via `auth_ldap.php` (`ldap_anmeldung`) → groups → `roles.key_name` | updated (admin check `cinema_management`) |
| Management Center (admin-suite :8098) | same engine; `seiten_recht_map()` permission keys unchanged | unchanged keys, new union seeds |
| POS Kiosk (pos-kiosk :8099) | `admin_pos` → `pos.use` (roles 1, 8, 10, 11, 13); kiosk allowlist role-free | OK |
| CinemaControl Web Shell (cinema-control :8100) | `cinema_control` → role 14 `projection_media_tech` + `mgmt` short-circuit | OK |
| Core API (core-api :8097) | service tokens + same permission engine | OK |
| IAM sync (`iam_sync_lib.php`, `cli/iam_sync.php`) | LDAP groups → `member_roles(source='ldap')`; admin = `cinema_management` | updated |
| `ldap_client.php` | group lookups over `ou=roles` + `ou=departments` only | updated (ou=groups removed) |
| JS assets / views / controllers | no legacy role/group CNs (grep-clean) | verified |
| ContainerControl GUI (Rust) · simulators | no role CNs referenced | verified |
| Live DB (`cinemagsys`) | imported: roles=16, role_permissions=156, departments=6 | verified |
| Live LDAP (`cinemagsys-ldap`) | re-bootstrapped: ou=roles=16, ou=departments=6, ou=groups=0 | verified |


