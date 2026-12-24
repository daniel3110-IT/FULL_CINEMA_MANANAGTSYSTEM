# Rev. 85 — 03b_ROLE_REGISTRY.md (Deliverable 4: 60-Role Bilingual Registry + Permission Union)

> PersonalRolle IDs 1-60 · Schluessel = LDAP cn (ou=roles) · ID_Department FK (1-6).
> LabelDe/LabelEn/DescriptionDe/DescriptionEn stored in DB (bilingual role pickers / permission matrix).
> Effective permission = UNION(role Rechte via RolleRecht) ∪ UNION(parent department Rechte via DepartmentRecht).
> mgmt short-circuit (super_admin) overrides all. Keys grounded in existing seiten_recht_map() + new Rev85 keys.

## Dept 1 — dept_executive_admin_backoffice (14 roles)
| ID | cn | LabelEn | LabelDe | Core permissions (RolleRecht) |
|---|---|---|---|---|
| 1 | super_admin | Super Admin | Super-Admin | * (Rolle='mgmt' short-circuit; all services root) |
| 2 | cinema_management | Cinema Management | Kinoleitung | management.view,stats.view,screenings.manage,employees.view |
| 3 | duty_shift_supervisor | Duty Shift Supervisor | Schichtleitung | pos.manage,shift.handover,employees.view,floors.view |
| 4 | administration | Administration | Verwaltung | employees.manage,iam.manage,employees.view |
| 5 | staff_trainer_onboarding | Staff Trainer & Onboarding | Schulung & Onboarding | employees.view,knowledge.manage |
| 6 | scheduling_planning | Scheduling & Planning | Programmplanung | screenings.manage,planner.gantt,films.manage |
| 7 | film_distributor_liaison | Film Distributor Liaison | Verleih-Koordination | films.manage,stats.view |
| 8 | accounting_finance | Accounting & Finance | Buchhaltung & Finanzen | accounting.view,accounting.manage,receipts.preview |
| 9 | cash_vault_control | Cash Vault Control | Tresor & Kassenkontrolle | pos.manage,accounting.view |
| 10 | audit_revenue_assurance | Audit & Revenue Assurance | Revision & Erlössicherung | auditor.readonly,stats.view |
| 11 | procurement_purchasing | Procurement & Purchasing | Einkauf & Beschaffung | services.manage,erp.manage |
| 12 | inventory_stock_control | Inventory & Stock Control | Bestand & Lagerkontrolle | snacks.manage,erp.manage |
| 13 | data_privacy_compliance | Data Privacy & Compliance | Datenschutz & Compliance | system.manage,auditor.readonly |
| 14 | it_support | IT Support | IT-Support | system.manage,services.manage,api.manage |

## Dept 2 — dept_marketing_events_b2b (11 roles)
| ID | cn | LabelEn | LabelDe | Core permissions |
|---|---|---|---|---|
| 15 | marketing_campaigns | Marketing Campaigns | Marketing-Kampagnen | news.manage,specials.manage |
| 16 | digital_performance_marketing | Digital Performance Marketing | Digitales Performance-Marketing | news.manage,stats.view |
| 17 | loyalty_crm_manager | Loyalty & CRM Manager | Treue- & CRM-Management | loyalty.manage,bookings.view |
| 18 | pr_press_sponsorship | PR, Press & Sponsorship | PR, Presse & Sponsoring | news.manage,gallery.manage |
| 19 | live_events_premieres | Live Events & Premieres | Live-Events & Premieren | specials.manage,screenings.manage |
| 20 | b2b_corporate_events | B2B Corporate Events | B2B-Firmenevents | b2b.manage,organization.manage |
| 21 | school_education_coordinator | School & Education Coordinator | Schul- & Bildungskoordination | b2b.manage,organization.manage |
| 22 | artist_vip_relations | Artist & VIP Relations | Künstler- & VIP-Betreuung | bookings.view,specials.manage |
| 23 | accreditation_guestlist_desk | Accreditation & Guestlist Desk | Akkreditierung & Gästeliste | bookings.checkin,tickets.scan |
| 24 | content_social_media | Content & Social Media | Content & Social Media | news.manage,gallery.manage |
| 25 | customer_care_support | Customer Care & Support | Kundenservice & Support | bookings.view,guestbook.moderate |

## Dept 3 — dept_front_of_house_service (8 roles)
| ID | cn | LabelEn | LabelDe | Core permissions |
|---|---|---|---|---|
| 26 | ticketing_boxoffice | Ticketing & Box Office | Kasse & Ticketing | pos.use,bookings.view |
| 27 | voucher_gift_desk | Voucher & Gift Desk | Gutschein- & Geschenkservice | vouchers.redeem,bookings.view |
| 28 | merch_fan_shop | Merch & Fan Shop | Merch & Fan-Shop | fanshop.manage,fanshop.use |
| 29 | guest_service_ushers | Guest Service & Ushers | Einlass & Gästebetreuung | tickets.scan,bookings.checkin |
| 30 | accessibility_inclusion_guide | Accessibility & Inclusion Guide | Barrierefreiheit & Inklusion | tickets.scan,bookings.view |
| 31 | vip_inseat_service | VIP In-Seat Service | VIP-Platzservice | restaurant.manage,bar.preorders |
| 32 | cloakroom_lost_found | Cloakroom & Lost & Found | Garderobe & Fundsachen | bookings.view |
| 33 | youth_protection_compliance | Youth Protection Compliance | Jugendschutz-Compliance | tickets.scan,auditor.readonly |

## Dept 4 — dept_gastronomy_hospitality (9 roles)
| ID | cn | LabelEn | LabelDe | Core permissions |
|---|---|---|---|---|
| 34 | restaurant_dining_service | Restaurant Dining Service | Restaurant-Service | restaurant.manage,pos.use |
| 35 | kitchen_hot_food | Kitchen Hot Food | Küche & Warmküche | restaurant.manage |
| 36 | event_banquet_catering | Event Banquet Catering | Event- & Bankett-Catering | restaurant.manage,b2b.manage |
| 37 | backshop_bakery | Backshop & Bakery | Backshop & Bäckerei | snacks.manage,restaurant.manage |
| 38 | popcorn_nachos_production | Popcorn & Nachos Production | Popcorn- & Nachos-Produktion | snacks.manage |
| 39 | bar_cocktail_lounge | Bar & Cocktail Lounge | Bar & Cocktail-Lounge | bar.manage,pos.use |
| 40 | cafe_dessert_gelato | Café, Dessert & Gelato | Café, Dessert & Eis | snacks.manage,bar.manage |
| 41 | concessions_counter | Concessions Counter | Snack- & Getränketheke | concessions.use,pos.use |
| 42 | stewarding_dishwashing | Stewarding & Dishwashing | Stewarding & Spülküche | restaurant.manage |

## Dept 5 — dept_entertainment_leisure (3 roles)
| ID | cn | LabelEn | LabelDe | Core permissions |
|---|---|---|---|---|
| 43 | kids_birthday_animation | Kids Birthday & Animation | Kindergeburtstag & Animation | specials.manage,bookings.view |
| 44 | arcade_vr_esports | Arcade, VR & Esports | Arcade, VR & E-Sports | fanshop.use,pos.use |
| 45 | photo_souvenir_point | Photo & Souvenir Point | Foto- & Souvenir-Point | gallery.manage,fanshop.use |

## Dept 6 — dept_tech_facility_safety (15 roles)
| ID | cn | LabelEn | LabelDe | Core permissions |
|---|---|---|---|---|
| 46 | projection_cinema_tech | Projection & Cinema Tech | Vorführung & Kinotechnik | hardware.manage,cinema_control |
| 47 | premium_format_imax_3d | Premium Format IMAX & 3D | Premium-Formate IMAX & 3D | hardware.manage,halltech.manage |
| 48 | film_print_archive_courier | Film Print Archive & Courier | Filmarchiv & Kurier | films.manage |
| 49 | stage_live_event_tech | Stage & Live Event Tech | Bühnen- & Eventtechnik | hardware.manage,specials.manage |
| 50 | digital_signage_media_ops | Digital Signage & Media Ops | Digital Signage & Medienbetrieb | gallery.manage,hardware.manage |
| 51 | warehouse_logistics | Warehouse & Logistics | Lager & Logistik | snacks.manage,erp.manage |
| 52 | quality_hygiene_officer | Quality & Hygiene Officer | Qualität & Hygiene (HACCP) | auditor.readonly,restaurant.manage |
| 53 | cleaning_housekeeping | Cleaning & Housekeeping | Reinigung & Housekeeping | floors.view |
| 54 | waste_disposal_recycling | Waste Disposal & Recycling | Entsorgung & Recycling | floors.view |
| 55 | facility_building_tech | Facility & Building Tech | Gebäude- & Haustechnik | hardware.manage,floors.manage |
| 56 | refrigeration_dispensing_tech | Refrigeration & Dispensing Tech | Kühl- & Zapftechnik | hardware.manage,bar.manage |
| 57 | upholstery_seating_carpentry | Upholstery, Seating & Carpentry | Polsterei, Sitze & Schreinerei | hardware.manage |
| 58 | parking_exterior_grounds | Parking & Exterior Grounds | Parken & Außenanlagen | floors.view |
| 59 | fire_safety_first_aid | Fire Safety & First Aid | Brandschutz & Erste Hilfe | emergency.trigger,floors.manage |
| 60 | security_access_control | Security & Access Control | Security & Zutrittskontrolle | emergency.trigger,tickets.scan |

## Department-level inherited permissions (DepartmentRecht — union base)
| Dept | Inherited Rechte (granted to ALL its roles) |
|---|---|
| 1 executive_admin_backoffice | management.view, employees.view |
| 2 marketing_events_b2b | news.manage, bookings.view |
| 3 front_of_house_service | bookings.view, tickets.scan |
| 4 gastronomy_hospitality | restaurant.manage, snacks.manage |
| 5 entertainment_leisure | specials.manage, fanshop.use |
| 6 tech_facility_safety | hardware.manage, floors.view |

## Legacy 8-role remap (ou=groups alias -> new cn, D-85-02)
theater_management->cinema_management(2) · program_planning->scheduling_planning(6) ·
box_office->ticketing_boxoffice(26) · admission->guest_service_ushers(29) ·
concessions_bar->bar_cocktail_lounge(39)+concessions_counter(41) · projectionists->projection_cinema_tech(46) ·
marketing_events->marketing_campaigns(15) · accounting->accounting_finance(8) · admins->super_admin(1).
