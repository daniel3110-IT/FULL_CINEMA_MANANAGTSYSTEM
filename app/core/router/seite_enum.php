<?php

/**
 * Route enum Seite — Phase II router split (S1-005, extracted from index.php).
 * Backed enum: every routable page (140 cases). HTML titles live in route_metadata.php.
 */

declare(strict_types=1);

/** All routable pages with their HTML title. Rename = touch only here. */
enum Seite: string
{
    case Home                = 'home';
    case Program        = 'program';
    case Archive              = 'archive';
    case SeatingChart            = 'seating_chart';
    case Reservation        = 'reservation';
    case Screening         = 'screening';
    case Seats               = 'seats';
    case ReservationTicket        = 'reservation_ticket';
    case WriteReview  = 'write_review';
    case Reviews      = 'reviews';
    case Imprint           = 'imprint';
    case Privacy          = 'privacy';
    // Rev. 83 (S18): public FAQ / knowledge base (active WikiArtikel, DE/EN).
    case Faq              = 'faq';
    // Rev. 84 (S2): public gastronomy & restaurant (alias: restaurant → gastronomie).
    case Gastronomie      = 'gastronomie';
    // Rev. 84 (S3): public luxury bar & lounge (alias: lounge-bar → bar).
    case Bar              = 'bar';
    // Rev. 4: Konten (FR-2/FR-3)
    case Register         = 'register';
    case Login                = 'login';
    case Logout               = 'logout';
    case Account                = 'account';
    // Rev. 8: Phase 2 – Specials/Deals, Vouchers, Snacks & Combo-Builder
    case Specials             = 'specials';
    case Deals                = 'deals';
    case Vouchers           = 'vouchers';
    case Snacks               = 'snacks';
    // Rev. 98: public cinema merchandise & gift shop (Gastronomie & Shop -> Shop).
    case Shop                 = 'shop';
    case Combo                = 'combo';
    // Rev. 8: Phase 3 – Filmdetails & Accessibility
    case Film                 = 'film';
    case Accessibility     = 'accessibility';
    // Rev. 48 (M1): public photo gallery (Fotogalerie)
    case Gallery              = 'gallery';
    // Rev. 105: unified public Gallery (5 subcategories incl. interactive 2D floor plan).
    case Galerie              = 'galerie';
    // Rev. 80: public Gruppenkino — universal access (guest, logged-in, POS).
    case Gruppenkino          = 'gruppenkino';
    // Rev. 48.1: Film archive direct nav entry
    case AdminFilmsArchive    = 'admin_films_archive';
    // Rev. 8: Phase 4 – Erweiterter Management-Bereich
    case AdminSnacks          = 'admin_snacks';
    case AdminSpecials        = 'admin_specials';
    case AdminVouchers      = 'admin_vouchers';
    // Rev. 4: Management (FR-4) – zentraler Guard: route_guard()/seiten_recht_map() (Rev. 46 K-3)
    case AdminFilms           = 'admin_films';
    case AdminSchedule        = 'admin_schedule';
    case AdminReservations  = 'admin_reservations';
    case AdminUsers        = 'admin_users';
    case AdminGuestbook      = 'admin_guestbook';
    // Rev. 30: staff/employee management (mgmt only) + management interface (staff).
    case AdminEmployees     = 'admin_employees';
    case Management           = 'management';
    // Rev. 108+: employee-visible site & floor plan (Management Center → Start).
    case FacilityMap          = 'facility_map';
    // Rev. 31: Nextcloud-Konfiguration (nur mgmt) + Live-API-Ansicht (mgmt).
    case AdminNextcloud       = 'admin_nextcloud';
    case AdminApiView         = 'admin_api_view';
    // Rev. 41: read-only container status (dev/simulation, mgmt only).
    case AdminContainers      = 'admin_containers';
    // Rev. 48.6: standalone "Kasse & Verkauf" window (own browser tab, no sidebar shell).
    // Rev. 60A: named "Kassensystem" (T2.1) + receipt print view + admin configuration.
    case AdminPos             = 'admin_pos';
    case AdminPosBon          = 'admin_pos_bon';
    case AdminPosConfig       = 'admin_pos_config';
    // Rev. 97: standalone customer self-service kiosk (was the POS kiosk tab).
    case Kiosk                = 'kiosk';
    // Rev. 60B: external SaaS link registry (admin CRUD + management view).
    case AdminExternalLinks   = 'admin_external_links';
    case AdminSaasLinks       = 'admin_saas_links';
    // Rev. 72 (Slice 2): "Externe Portale" — Management-Interface, LDAP-only.
    case AdminPortale         = 'admin_portale';
    // Rev. 67 (WP3): accounting subpage — Tagesabschluss + Kassenbuch (Admin/Buchhaltung).
    case AdminAccounting      = 'admin_accounting';
    // Rev. 73: employee time tracking (Management) + external accounting config (Admin).
    case AdminTimeTracking      = 'admin_time_tracking';
    case AdminAccountingConfig  = 'admin_accounting_config';
    // Rev. 16: Statistik-Dashboard (Counter + SVG-Diagramme)
    case AdminStatistics     = 'admin_statistics';
    // Rev. 17: News (public + Admin Interface/CMS)
    case News                 = 'news';
    case AdminNews            = 'admin_news';
    // Rev. 9 (P10): KI-Einstellungen
    case AdminAi              = 'admin_ai';
    // Rev. 9 (P11): knowledge base/wiki for the cinema bot (RAG)
    case AdminKnowledge          = 'admin_knowledge';
    // Rev. 9 (P13/P14): REST-API + Webhooks (ERP/CRM/Kassen-Sync)
    case AdminApi             = 'admin_api';
    // Rev. 25: classic Admin Interface + screening timeline (bar view).
    case AdminPanel           = 'admin_panel';
    case AdminTimeline        = 'admin_timeline';
    // Rev. 48 (M1): photo gallery admin CRUD (mgmt)
    case AdminGallery         = 'admin_gallery';
    // Rev. 103: Management Center Galerie subcategories — Vector Map, VectorCraft, PhotoCraft.
    case GalleryVectorMap     = 'gallery_vector_map';
    case GalleryVectorCraft   = 'gallery_vectorcraft';
    case GalleryPhotoCraft    = 'gallery_photocraft';
    // Rev. 53: SaaS extensions — dynamic pricing, loyalty, webhook queue (mgmt)
    case AdminPricingRules    = 'admin_pricing_rules';
    case AdminLoyalty         = 'admin_loyalty';
    // Rev. 63: CineClub tier/reward catalog + curated collections admin (mgmt)
    case AdminLoyaltyTiers    = 'admin_loyalty_tiers';
    case AdminCollections     = 'admin_collections';
    case AdminWebhooks        = 'admin_webhooks';
    case AdminScan            = 'admin_scan';
    // Rev. 71: standalone Cinema Control Center (admin-only, own dark shell).
    case CinemaControl        = 'cinema_control';
    // Rev. 26: receipts overview with PDF preview (mgmt).
    case AdminReceipts          = 'admin_receipts';
    // Rev. 23: System – Allgemeine Einstellungen (globale Schalter, RSS-Quellen)
    case AdminSystem          = 'admin_system';
    // Rev. 9 (P12): technical chat endpoints of the widget (no menu link)
    case ChatStatus           = 'chat_status';
    case ChatSend             = 'chat_send';
    // Rev. 52 (B-06): configurable prompt chips of the chat widget
    case ChatSuggestions      = 'chat_vorschlaege';
    // Rev. 10: Handover „Mit einem Menschen sprechen" (Kontaktanfrage)
    case ChatContact          = 'chat_kontakt';
    // Rev. 72 (Slice 3): LDAP SSO bridge endpoints (JSON/redirect, no layout)
    case Sso                  = 'sso';
    // Rev. 82: Authentik OIDC callback (redirect, no layout) + SSO admin page.
    case SsoCallback          = 'sso_callback';
    case AdminSso             = 'admin_sso';
    // Rev. 83 (S17): ERP sync monitor (Website-Admin section, webadmin-only).
    case AdminErpSync         = 'admin_erp_sync';
    // Rev. 83 (S20, ADR-04b): shift scheduling re-added (internal management).
    case AdminShifts          = 'admin_shifts';
    // Rev. 83 (S21): operator setup & demo-data wizard (Website-Admin).
    case AdminSetup           = 'admin_setup';
    // Rev. 84 (S2c/S3c/S5d): gastronomy, bar and floor-board management.
    case AdminRestaurant      = 'admin_restaurant';
    case AdminBar             = 'admin_bar';
    case AdminFloors          = 'admin_floors';
    // Rev. 120 (F-035): Gastronomie Management Control Center extension.
    case AdminGastroControl   = 'admin_gastro_control';
    case GastroKdsApi         = 'gastro_kds_api';
    case GastroInventoryApi   = 'gastro_inventory_api';
    case GastroPosHandoffApi  = 'gastro_pos_handoff_api';
    // Rev. 84 (S6): Nextcloud Talk page + management AI chat (internal mgmt).
    case AdminTalk            = 'admin_talk';
    case AdminAiChat          = 'admin_ai_chat';
    // Rev. 84 (S6d): JSON endpoints of the management AI widget (no layout).
    case ChatMgmtSend         = 'chat_mgmt_send';
    case ChatMgmtStatus       = 'chat_mgmt_status';
    // Rev. 63: member center (S6–S10)
    case MemberArea    = 'member';
    // Rev. 85: new management modules + public fan-shop.
    case AdminIam           = 'admin_iam';
    case AdminServices      = 'admin_services';
    case AdminFanshop       = 'admin_fanshop';
    case AdminTemplates     = 'admin_templates';
    case AdminHalltech      = 'admin_halltech';
    case AdminImdb          = 'admin_imdb';
    case AdminOrganizations = 'admin_organizations';
    case Fanshop            = 'fanshop';
    case ApiRev85           = 'api_rev85';
    // Rev. 89: Management Center modules — "Mein Konto" employee self-service
    // hub, unified app launcher and the Simulation & Test Containers subpage.
    case MyAccount          = 'my_account';
    // Rev. 101: dedicated employee profile page (comprehensive staff overview).
    case EmployeeProfile    = 'employee_profile';
    case AdminLauncher      = 'admin_launcher';
    case AdminSimContainers = 'admin_sim_containers';
    // Rev. 94: dark-mode Groups & Roles manager (Management Center).
    case AdminGroupsRoles   = 'admin_groups_roles';
    // Rev. 107: Digital Signage kiosk display (public, zero-auth) + public API.
    case Display            = 'display';
    case ApiPublicDisplay   = 'api_public_display';
    // Rev. 107: public localized RSS feed of the internal cinema news.
    case NewsRss            = 'news_rss';
    // Rev. 107: protected Signage admin + VectorCraft/PhotoCraft generator API.
    case AdminSignage       = 'admin_signage';
    case AdminCraft         = 'admin_craft';
    // Rev. 108: Cinema Marketing System routes (RBAC: marketing.manage / facility.manage).
    case AdminMarketing        = 'admin_marketing';
    case AdminCampaigns        = 'admin_campaigns';
    case AdminAds              = 'admin_ads';
    case AdminSocialPosts      = 'admin_social_posts';
    case AdminEmailCampaigns   = 'admin_email_campaigns';
    case AdminMessenger        = 'admin_messenger';
    case AdminPromoCodes       = 'admin_promo_codes';
    case AdminTemplateEditor   = 'admin_template_editor';
    case AdminSimMarketing     = 'admin_sim_marketing';
    case AdminEventMarketing   = 'admin_event_marketing';
    // Rev. 108+: Facility management routes (RBAC: facility.manage / maps.view).
    case AdminFacility         = 'admin_facility';
    case AdminMaintenance      = 'admin_maintenance';
    case AdminEquipment        = 'admin_equipment';
    case AdminParking          = 'admin_parking';
    case AdminSiteMap          = 'admin_site_map';
    case AdminFloorPlans       = 'admin_floor_plans';
    // Rev. 112: POS & Display 1:n registries (kiosk lock, live preview, offline fallback).
    case AdminPosRegistry      = 'admin_pos_registry';
    case AdminDisplayRegistry  = 'admin_display_registry';
    // Rev. 113 (wave refactor_media_data_separation, Slice P5): extension-module toggle.
    case AdminModuleConfig     = 'admin_module_config';
    // Rev. 114: public POS pairing entry (/pos) + public device JSON API.
    case Pos                   = 'pos';
    case ApiDevicePublic       = 'api_device_public';
    // Rev. 114: Device Registration (System & Infrastruktur) + Display Configurator.
    case AdminDeviceRegistration = 'admin_device_registration';
    case AdminDisplayConfig      = 'admin_display_config';
    // Rev. F069: dynamic hall & venue management (CRUD, status, sort_order lanes).
    case AdminHalls              = 'admin_halls';
    // Rev. 122 (Roadmap 04, F-103..F-136): Integration / IAM / ERP / Mail admin.
    case AdminIntegrations       = 'admin_integrations';        // F-119
    case AdminDolibarrSync       = 'admin_dolibarr_sync';       // F-110
    case AdminInvoiceninjaSync   = 'admin_invoiceninja_sync';   // F-112
    case AdminMailTemplates      = 'admin_mail_templates';      // F-115
    case AdminMailOutbox         = 'admin_mail_outbox';         // F-116
    case AdminIamRoles           = 'admin_iam_roles';           // F-103
    case AdminSsoTelemetry       = 'admin_sso_telemetry';       // F-106
    case AdminNcStatus           = 'admin_nc_status';           // F-107
    case AdminFanshopMirror      = 'admin_fanshop_mirror';      // F-111
    case AdminInvoiceTrigger     = 'admin_invoice_trigger';     // F-113
    case AdminMailboxLifecycle   = 'admin_mailbox_lifecycle';   // F-114
    case AdminErpCache           = 'admin_erp_cache';           // F-118
    case AdminDeviceTokens       = 'admin_device_tokens';       // F-131
    // Rev. 65 (OT-003): the public "Kollektionen"/"Klassiker" routes were removed —
    // Classics & Film Collections live exclusively in the Management-Interface
    // Filmarchiv (admin_films_archive).
    // Phase II F-158: public health probe (JSON, no layout, no auth).
    case Health               = 'health';
}
