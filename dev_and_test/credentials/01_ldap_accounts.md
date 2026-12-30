# 01 · LDAP Accounts & Infrastructure — Rev. 92 (fictional Dev/Test data)

> Two-tier DIT (canonical English CNs): `ou=departments` (6 area groups) + `ou=roles` (16 consolidated roles).
> The former legacy `ou=groups` tier (10 deprecated groups) was removed in Rev. 92.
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
├─ ou=roles          16 consolidated operational role groups
└─ ou=services       svc_webapp (rw), svc_nextcloud (ro)
```

## Accounts (uniform fictional passwords)
| Role        | uid                | mail                       | password      | DN                                             |
| ----------- | ------------------ | -------------------------- | ------------- | ---------------------------------------------- |
| Super Admin | `super_admin`      | super_admin@cinehaus.local | `Admin#2026!` | uid=super_admin,ou=people,dc=cinehaus,dc=local |
| QA 1        | `qa01`             | qa01@cinehaus.local        | `Staff#2026x` | uid=qa01,ou=people,...                         |
| QA 2        | `qa02`             | qa02@cinehaus.local        | `Staff#2026x` | uid=qa02,ou=people,...                         |
| Simulation  | `emp001`..`emp250` | empNNN@cinehaus.local      | `Staff#2026x` | uid=empNNN,ou=people,...                       |

- `super_admin` (root admin) is a `uniqueMember` of **all 16 roles** and **all 6 departments**.
- QA1 roles: cinema_management, finance_controlling, admin_it_compliance.
- QA2 roles: cinema_management, boxoffice_sales, restaurant_catering, projection_media_tech.
- Each emp has 2-4 overlapping roles (deterministic, `random.Random(85)`).

## Consolidated roles (ou=roles, Rev. 92 — 60 → 16)

| ID | cn (role key) | Dept | Replaces |
|---:|---|---:|---|
| 1 | `cinema_management` | 1 | super_admin, cinema_management, duty_shift_supervisor |
| 2 | `program_booking` | 1 | scheduling_planning, film_distributor_liaison |
| 3 | `finance_controlling` | 1 | accounting_finance, cash_vault_control, audit_revenue_assurance, procurement_purchasing, inventory_stock_control |
| 4 | `admin_it_compliance` | 1 | administration, staff_trainer_onboarding, data_privacy_compliance, it_support |
| 5 | `marketing_crm_pr` | 2 | marketing_campaigns, digital_performance_marketing, loyalty_crm_manager, pr_press_sponsorship, content_social_media |
| 6 | `events_b2b_vip` | 2 | live_events_premieres, b2b_corporate_events, school_education_coordinator, artist_vip_relations, accreditation_guestlist_desk |
| 7 | `customer_support` | 2 | customer_care_support |
| 8 | `boxoffice_sales` | 3 | ticketing_boxoffice, voucher_gift_desk, merch_fan_shop |
| 9 | `usher_guest_service` | 3 | guest_service_ushers, accessibility_inclusion_guide, vip_inseat_service, cloakroom_lost_found, youth_protection_compliance |
| 10 | `concessions_bar` | 4 | popcorn_nachos_production, concessions_counter, bar_cocktail_lounge, cafe_dessert_gelato |
| 11 | `restaurant_catering` | 4 | restaurant_dining_service, event_banquet_catering |
| 12 | `kitchen_stewarding` | 4 | kitchen_hot_food, backshop_bakery, stewarding_dishwashing |
| 13 | `entertainment_host` | 5 | kids_birthday_animation, arcade_vr_esports, photo_souvenir_point |
| 14 | `projection_media_tech` | 6 | projection_cinema_tech, premium_format_imax_3d, film_print_archive_courier, stage_live_event_tech, digital_signage_media_ops |
| 15 | `facility_logistics` | 6 | warehouse_logistics, cleaning_housekeeping, waste_disposal_recycling, facility_building_tech, refrigeration_dispensing_tech, upholstery_seating_carpentry, parking_exterior_grounds |
| 16 | `safety_security_haccp` | 6 | quality_hygiene_officer, fire_safety_first_aid, security_access_control |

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
  -b ou=roles,dc=cinehaus,dc=local dn | grep -c '^dn:'    # 16
docker exec cinehaus-ldap ldapsearch -x -H ldap://localhost -D cn=admin,dc=cinehaus,dc=local -w "$LDAP_ADMIN_PASS" \
  -b ou=departments,dc=cinehaus,dc=local dn | grep -c '^dn:'  # 6
```

