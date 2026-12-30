<?php

/**
 * Front controller: every request goes through index.php?seite=…
 *
 * PHP-8.5-Modernisierung (Rev. 3; Version gepinnt per Rev. 46 H-8):
 *  - Routen als backed enum `Seite` (statt Array-Whitelist)
 *  - `match` for the page-title mapping
 *  - `Seite::tryFrom()` guards against unknown values (whitelist retained)
 */

declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/includes/integrations.php';   // Rev. 39: Integration-Flags (§5.2)
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/app_mode.php';   // Rev. 83: container app-mode allowlist (ADR-01)
require __DIR__ . '/includes/i18n.php';   // Rev. 17: Sprachumschalter DE/EN
require __DIR__ . '/includes/security.php';   // Rev. 29: security headers (early, before output)
sec_heads_anwenden();

// Session hardening (httponly, SameSite, timeout) BEFORE any session use.
session_start_secure();

// Rev. 17: set language switch (?sprache=de|en) and redirect to the same page
// (without the parameter) back – PRG pattern, clean URLs.
if (isset($_GET['sprache'])) {
    i18n_sprache_setzen((string)$_GET['sprache']);
    $paramKopie = $_GET;
    unset($paramKopie['sprache']);
    $zielUrl = (string)$_SERVER['SCRIPT_NAME']
        . ($paramKopie !== [] ? '?' . http_build_query($paramKopie) : '');
    header('Location: ' . $zielUrl);
    exit;
}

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
    // Rev. 65 (OT-003): the public "Kollektionen"/"Klassiker" routes were removed —
    // Classics & Film Collections live exclusively in the Management-Interface
    // Filmarchiv (admin_films_archive).

    public function titel(): string
    {
        return match ($this) {
            self::Home               => 'Home – CINEHAUS',
            self::Program       => 'Filmprogramm – CINEHAUS',
            self::Archive             => 'Filmarchiv – CINEHAUS',
            self::SeatingChart           => 'SeatingChart – CINEHAUS',
            self::Reservation       => 'Reservation – CINEHAUS',
            self::Screening        => 'Vorstellungen – CINEHAUS',
            self::Seats              => 'Sitzplätze wählen – CINEHAUS',
            self::ReservationTicket       => 'Ticket reservieren – CINEHAUS',
            self::WriteReview => 'Rezension schreiben – CINEHAUS',
            self::Reviews     => 'Rezensionen lesen – CINEHAUS',
            self::Imprint          => 'Imprint – CINEHAUS',
            self::Privacy        => 'Privacy – CINEHAUS',
            self::Faq             => 'FAQ / Wissensbasis – CINEHAUS',
            self::Gastronomie     => 'Gastronomie & Restaurant – CINEHAUS',
            self::Bar             => 'Bar & Lounge – CINEHAUS',
            self::Register       => 'Register – CINEHAUS',
            self::Login              => 'Anmelden – CINEHAUS',
            self::Logout             => 'Abmelden – CINEHAUS',
            self::Account              => 'Mein Account – CINEHAUS',
            self::Specials           => 'Specials – CINEHAUS',
            self::Deals              => 'Deals – CINEHAUS',
            self::Vouchers         => 'Vouchers – CINEHAUS',
            self::Snacks             => 'Snacks & Getränke – CINEHAUS',
            self::Shop               => 'Shop – CINEHAUS',
            self::Combo              => 'Combo-Builder – CINEHAUS',
            self::Film               => 'Filmdetails – CINEHAUS',
            self::Accessibility   => 'Accessibility – CINEHAUS',
            self::Gallery            => 'Fotogalerie – CINEHAUS',
            self::Galerie            => 'Galerie – CINEHAUS',
            self::Gruppenkino        => 'Gruppenkino – CINEHAUS',
            self::AdminSnacks        => 'Admin-Interface: Snacks – CINEHAUS',
            self::AdminSpecials      => 'Admin-Interface: Specials & Deals – CINEHAUS',
            self::AdminVouchers    => 'Admin-Interface: Vouchers – CINEHAUS',
            self::AdminFilms         => 'Admin-Interface: Filme – CINEHAUS',
            self::AdminFilmsArchive  => 'Admin-Interface: Filmarchiv – CINEHAUS',
            self::AdminSchedule      => 'Admin-Interface: Kinoplan – CINEHAUS',
            self::AdminReservations => 'Admin-Interface: Reservierungen – CINEHAUS',
            self::AdminUsers      => 'Admin-Interface: Benutzer – CINEHAUS',
            self::AdminGuestbook    => 'Admin-Interface: Gästebuch – CINEHAUS',
            self::AdminEmployees   => 'Admin-Interface: Mitarbeiter – CINEHAUS',
            self::Management         => 'Management-Interface – CINEHAUS',
            self::FacilityMap        => 'Lageplan & Grundrisse – CINEHAUS',
            self::AdminNextcloud     => 'Admin-Interface: Nextcloud – CINEHAUS',
            self::AdminApiView       => 'Admin-Interface: API-Ansicht – CINEHAUS',
            self::AdminContainers    => 'Admin-Interface: Container-Status (Dev) – CINEHAUS',
            self::AdminPos           => 'Kassensystem – CINEHAUS',
            self::AdminPosBon        => 'Kassensystem: Bon – CINEHAUS',
            self::AdminPosConfig     => 'Admin-Interface: POS-Konfiguration – CINEHAUS',
            self::Kiosk              => 'Self-Service Kiosk – CINEHAUS',
            self::AdminExternalLinks => 'Admin-Interface: Externe Links – CINEHAUS',
            self::AdminSaasLinks     => 'Management-Interface: Externe Systeme – CINEHAUS',
            self::AdminPortale       => 'Management-Interface: Externe Portale – CINEHAUS',
            self::AdminAccounting    => 'Management-Interface: Buchungen / Rechnungswesen – CINEHAUS',
            self::AdminTimeTracking     => 'Management-Interface: Zeiterfassung – CINEHAUS',
            self::AdminAccountingConfig => 'Admin-Interface: Externe Buchhaltung – CINEHAUS',
            self::AdminStatistics   => 'Admin-Interface: Statistiken – CINEHAUS',
            self::News               => 'News – CINEHAUS',
            self::AdminNews          => 'Admin-Interface: News – CINEHAUS',
            self::AdminAi            => 'Admin-Interface: KI – CINEHAUS',
            self::AdminKnowledge        => 'Admin-Interface: Wissen – CINEHAUS',
            self::AdminApi           => 'Admin-Interface: API & Sync – CINEHAUS',
            self::AdminSystem        => 'Admin-Interface: System – CINEHAUS',
            self::AdminPanel         => 'Admin-Interface – CINEHAUS',
            self::AdminTimeline      => 'Admin-Interface: Vorführungs-Zeitplan – CINEHAUS',
            self::AdminGallery       => 'Admin-Interface: Fotogalerie – CINEHAUS',
            // Rev. 103: Galerie subcategories.
            self::GalleryVectorMap   => 'Galerie: Interaktiver Kino-Lageplan (Vector Map) – CINEHAUS',
            self::GalleryVectorCraft => 'Galerie: VectorCraft Technik-Grafiken – CINEHAUS',
            self::GalleryPhotoCraft  => 'Galerie: PhotoCraft Kino-Impressionen – CINEHAUS',
            self::AdminPricingRules  => 'Admin-Interface: Preisregeln – CINEHAUS',
            self::AdminLoyalty       => 'Admin-Interface: Treuepunkte – CINEHAUS',
            self::AdminLoyaltyTiers  => 'Management-Interface: Treue-Stufen & Prämien – CINEHAUS',
            self::AdminCollections   => 'Management-Interface: Film-Kollektionen – CINEHAUS',
            self::AdminWebhooks      => 'Admin-Interface: Webhook-Queue – CINEHAUS',
            self::AdminScan          => 'Admin-Interface: Ticket-Scan – CINEHAUS',
            self::CinemaControl      => 'CinemaControlSystem Center – CINEHAUS',
            self::Sso                => 'SSO – CINEHAUS',
            self::SsoCallback        => 'SSO-Anmeldung – CINEHAUS',
            self::AdminSso           => 'Admin-Interface: SSO / Authentik – CINEHAUS',
            self::AdminErpSync        => 'Admin-Interface: ERP-Sync – CINEHAUS',
            self::AdminShifts         => 'Management-Interface: Schichtplan – CINEHAUS',
            self::AdminSetup          => 'Admin-Interface: Setup & Demo-Daten – CINEHAUS',
            self::AdminRestaurant     => 'Management-Interface: Restaurant & Menüs – CINEHAUS',
            self::AdminBar            => 'Management-Interface: Bar & Lounge – CINEHAUS',
            self::AdminFloors         => 'Management-Interface: Etagen-Board – CINEHAUS',
            self::AdminTalk           => 'Management-Interface: Nextcloud Talk – CINEHAUS',
            self::AdminAiChat         => 'Management-Interface: Management-KI – CINEHAUS',
            self::ChatMgmtSend        => 'CINEHAUS – Management-KI',
            self::ChatMgmtStatus      => 'CINEHAUS – Management-KI',
            self::AdminReceipts        => 'Admin-Interface: Belege / PDF-Vorschau – CINEHAUS',
            self::ChatStatus         => 'CINEHAUS – Chat',
            self::ChatSend           => 'CINEHAUS – Chat',
            self::ChatSuggestions    => 'CINEHAUS – Chat',
            self::ChatContact        => 'CINEHAUS – Chat',
            self::MemberArea  => 'Mein CineClub – CINEHAUS',
            self::AdminIam           => 'Management: IAM & Staff – CINEHAUS',
            self::AdminServices      => 'Management: Connected Services – CINEHAUS',
            self::AdminFanshop       => 'Management: Fan-Shop – CINEHAUS',
            self::AdminTemplates     => 'Management: Document Templates – CINEHAUS',
            self::AdminHalltech      => 'Management: Hall Tech – CINEHAUS',
            self::AdminImdb          => 'Management: IMDb Catalog – CINEHAUS',
            self::AdminOrganizations => 'Management: Organizations – CINEHAUS',
            self::Fanshop            => 'Fan-Shop – CINEHAUS',
            self::ApiRev85           => 'API – CINEHAUS',
            // Rev. 89: Management Center modules.
            self::MyAccount          => 'Mein Konto – CINEHAUS',
            // Rev. 101: employee profile page.
            self::EmployeeProfile    => 'Mein Profil – CINEHAUS',
            self::AdminLauncher      => 'Management Center: Services – CINEHAUS',
            self::AdminSimContainers => 'Management Center: Simulation & Test Containers – CINEHAUS',
            // Rev. 94: Groups & Roles manager.
            self::AdminGroupsRoles   => 'Management Center: Gruppen & Rollen – CINEHAUS',
            // Rev. 107: Digital Signage + craft generators.
            self::Display            => 'Kino-Display – CINEHAUS',
            self::ApiPublicDisplay   => 'Kino-Display API – CINEHAUS',
            self::NewsRss            => 'News RSS – CINEHAUS',
            self::AdminSignage       => 'Management Center: Kino-Display (Signage) – CINEHAUS',
            self::AdminCraft         => 'Management Center: VectorCraft & PhotoCraft – CINEHAUS',
            // Rev. 108: Cinema Marketing System titles.
            self::AdminMarketing       => 'Management Center: Marketing – CINEHAUS',
            self::AdminCampaigns       => 'Management Center: Kampagnen – CINEHAUS',
            self::AdminAds             => 'Management Center: Anzeigen – CINEHAUS',
            self::AdminSocialPosts     => 'Management Center: Social Media – CINEHAUS',
            self::AdminEmailCampaigns  => 'Management Center: E-Mail-Kampagnen – CINEHAUS',
            self::AdminMessenger       => 'Management Center: Messenger Broadcasts – CINEHAUS',
            self::AdminPromoCodes      => 'Management Center: Promo-Codes – CINEHAUS',
            self::AdminTemplateEditor  => 'Management Center: Template-Editor – CINEHAUS',
            self::AdminSimMarketing    => 'Management Center: Marketing-Simulation – CINEHAUS',
            self::AdminEventMarketing  => 'Management Center: Event-Marketing – CINEHAUS',
            self::AdminFacility        => 'Management Center: Haustechnik – CINEHAUS',
            self::AdminMaintenance     => 'Management Center: Wartung – CINEHAUS',
            self::AdminEquipment       => 'Management Center: Ausstattung – CINEHAUS',
            self::AdminParking         => 'Management Center: Parkplatzverwaltung – CINEHAUS',
            self::AdminSiteMap         => 'Management Center: Geländeplan – CINEHAUS',
            self::AdminFloorPlans      => 'Management Center: Grundrisse – CINEHAUS',
            // Rev. 112: POS & Display registries.
            self::AdminPosRegistry     => 'Management Center: Kassen-Registry – CINEHAUS',
            self::AdminDisplayRegistry => 'Management Center: Display-Registry – CINEHAUS',
            // Rev. 113 (Slice P5): extension modules on/off.
            self::AdminModuleConfig    => 'Management Center: Modul-Konfiguration – CINEHAUS',
            // Rev. 114: POS pairing entry, device API, Device Registration, Display Configurator.
            self::Pos                   => 'POS-Terminal – CINEHAUS',
            self::ApiDevicePublic       => 'Geräte-API – CINEHAUS',
            self::AdminDeviceRegistration => 'Management Center: Geräte-Registrierung – CINEHAUS',
            self::AdminDisplayConfig      => 'Management Center: Display-Konfigurator – CINEHAUS',
        };
    }
}

// Rev. 87: split-stack root landing — a bare "/" (no ?seite=) resolves to the
// container's own entry route instead of 404: admin → admin_panel, pos →
// admin_pos, control → cinema_control; public/monolith keep "home".
$roh     = isset($_GET['seite']) ? (string)$_GET['seite'] : modus_start_route();
// Rev. 30.1: legacy (German) route aliases – old bookmarks/links keep working
// after the English file/route rename (client order: English file names).
$altRouten = [
    'kinoprogramm' => 'program', 'saalplan' => 'seating_chart', 'reservierung' => 'reservation',
    'archiv' => 'archive',
    'auffuehrung' => 'screening', 'sitze' => 'seats', 'reserv_ticket' => 'reservation_ticket',
    'rezension_schreiben' => 'write_review', 'rezension_lesen' => 'reviews',
    'registrieren' => 'register', 'konto' => 'account', 'gutscheine' => 'vouchers',
    'kombi' => 'combo', 'barrierefreiheit' => 'accessibility', 'impressum' => 'imprint',
    'datenschutz' => 'privacy',
    // Rev. 84 (S2): public gastronomy route aliases.
    'restaurant' => 'gastronomie',
    // Rev. 84 (S3): public bar & lounge route alias.
    'lounge-bar' => 'bar',
    // Rev. 105: 'galerie' is now its own unified Gallery route (was an alias to
    // the photo gallery before); the photo gallery keeps its 'gallery' route.
    'admin_galerie' => 'admin_gallery',
    // Rev. 103: Galerie subcategory short aliases (Vector Map / VectorCraft / PhotoCraft).
    'vectormap' => 'gallery_vector_map', 'vectorcraft' => 'gallery_vectorcraft',
    'photocraft' => 'gallery_photocraft',
    'admin_filme_archiv' => 'admin_films_archive',
    'admin_films_archiv' => 'admin_films_archive',   // Rev. 70: legacy alias
    'admin_filme' => 'admin_films', 'admin_kinoplan' => 'admin_schedule',
    'admin_reservierungen' => 'admin_reservations', 'admin_benutzer' => 'admin_users',
    'admin_gaestebuch' => 'admin_guestbook', 'admin_gutscheine' => 'admin_vouchers',
    'admin_statistiken' => 'admin_statistics', 'admin_ki' => 'admin_ai',
    'admin_wissen' => 'admin_knowledge', 'admin_zeitplan' => 'admin_timeline',
    'admin_belege' => 'admin_receipts', 'admin_mitarbeiter' => 'admin_employees',
    // Rev. 48.7: legacy/alias routes for the renamed Admin-Interface dashboard
    // (old bookmarks/links keep working – router resolves them to admin_panel).
    'admin' => 'admin_panel', 'admin_interface' => 'admin_panel',
    'admin-interface' => 'admin_panel', 'management_interface' => 'admin_panel',
    'management-interface' => 'admin_panel',
    // Rev. 63: legacy/alias routes for the member center
    'mitgliederbereich' => 'member', 'cineclub' => 'member',
    // Rev. 101: legacy/alias routes for the employee profile page.
    // "Mein Konto" (my_account) and "Mein Profil" are ONE merged page now —
    // old bookmarks and the self-service forms keep landing on employee_profile.
    'profile' => 'employee_profile', 'mein_profil' => 'employee_profile',
    'my_account' => 'employee_profile', 'mein_konto' => 'employee_profile',
    // Rev. 65 (OT-003): collection/classics public aliases removed together with
    // the public routes — managed exclusively in the Filmarchiv.
];
if (isset($altRouten[$roh])) {
    $roh = $altRouten[$roh];
}
// Rev. 42 (F-COD-01): Required by admin_panel_shell.php – was never assigned
$panelAktiv = $roh;
$seite   = Seite::tryFrom($roh);   // null bei unbekannten Werten → 404
$gueltig = $seite !== null;
// Rev. 83 (ADR-Rev83-01): per-container route allowlist (CINEHAUS_APP_MODE).
// 'all' (default) enforces nothing; public/admin/pos/control serve their scope only.
if ($gueltig && !modus_erlaubt_route($roh)) {
    $gueltig = false;
}
// Rev. 39 (I-02): expose the current route for the RBAC mapping in auth.php.
$GLOBALS['CINEHAUS_SEITE'] = $gueltig ? $seite->value : '';
// Rev. 46 (K-3): central route guard for ALL routes BEFORE any output
// (Single Source of Truth: seiten_recht_map(); unbekannte admin_*-Routen → 403).
if ($gueltig) {
    route_guard($roh);
}
// Rev. 113 (wave refactor_media_data_separation, Slice P5): extension-module
// route gate — routes of a DEACTIVATED module answer 404 (module_registry.php).
// Active only when the `modules` table exists (legacy DBs keep full access).
if ($gueltig && is_file(__DIR__ . '/modules/module_registry.php')) {
    require_once __DIR__ . '/modules/module_registry.php';
    if (module_db_rows() !== [] && !module_route_allowed($roh)) {
        $gueltig = false;
    }
}
// Rev. 41: current route for layout/active states (header, admin panel).
$aktiv = $gueltig ? $seite->value : '';

// Rev. 58 (perf): panel/HTML responses are live data — never cached by the
// browser (static assets use ?v=filemtime instead, Rev. 57).
if ($gueltig && (str_starts_with($roh, 'admin_') || $roh === 'management'
                 || $roh === 'my_account' || $roh === 'employee_profile')) {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}

http_response_code($gueltig ? 200 : 404);
$titel = $gueltig ? $seite->titel() : 'Seite nicht gefunden – CINEHAUS';

// Buffer output so pages can redirect via umleitung()/header(),
// even when markup has already been sent.
ob_start();

// Logout runs BEFORE the layout so a real HTTP redirect is possible.
if ($gueltig && $seite === Seite::Logout) {
    include __DIR__ . '/pages/logout.php';   // leitet per umleitung() um und exitet
}

// AI chat endpoints (Rev. 9/10, P12): pure JSON without page layout – end the request.
if ($gueltig && ($roh === 'chat_status' || $roh === 'chat_send' || $roh === 'chat_kontakt'
                 || $roh === 'chat_vorschlaege')) {
    include __DIR__ . '/pages/chat_endpoint.php';
    exit;
}

// Rev. 84 (S6d): management AI chat endpoints — pure JSON, RBAC-gated inside
// the controller (management-only; zero context for other roles).
if ($gueltig && ($roh === 'chat_mgmt_send' || $roh === 'chat_mgmt_status')) {
    include __DIR__ . '/pages/chat_mgmt_endpoint.php';
    exit;
}

// Rev. 72 (Slice 3): LDAP SSO bridge endpoints — pure JSON/redirect, no layout.
if ($gueltig && $roh === 'sso') {
    include __DIR__ . '/pages/sso.php';
    exit;
}

// Rev. 82: Authentik OIDC callback — pure redirect/error page, no layout.
if ($gueltig && $roh === 'sso_callback') {
    include __DIR__ . '/pages/sso_callback.php';
    exit;
}

// Rev. 68 (Slice 1): Kassensystem JSON API (AJAX: showtimes, seatmap, prices) —
// dispatched BEFORE the layout so the response is pure JSON (no HTML output).
if ($gueltig && $roh === 'admin_pos' && isset($_GET['api'])) {
    include __DIR__ . '/pages/admin_pos_api.php';
    exit;
}

// Rev. 68 (Slice 2): accounting CSV export — dispatched BEFORE the layout so
// the response is a pure CSV download (no HTML around it).
// Rev. 72 (Slice 6): + ?export=buchungen (filtered unified bookings CSV).
if ($gueltig && $roh === 'admin_accounting' && (isset($_GET['csv']) || isset($_GET['export']))) {
    include __DIR__ . '/pages/admin_accounting.php';
    exit;
}

// Rev. 72 (Slice 5): statistics CSV export — pure CSV before the shell.
if ($gueltig && $roh === 'admin_statistics' && isset($_GET['csv'])) {
    include __DIR__ . '/pages/admin_statistics.php';
    exit;
}

// Rev. 102 (Slice 3): "Mein Profil" modal — AJAX body fragment (pure HTML,
// no layout/shell). Same controller + validation as the full profile page.
if ($gueltig && $roh === 'employee_profile' && isset($_GET['modal'])) {
    include __DIR__ . '/pages/employee_profile_modal.php';
    exit;
}

// Rev. 102 (Slice 5): Simulation & Test Container JSON API (logs/status) —
// dispatched before the layout so the response is pure JSON. Server-side RBAC
// (containers.manage) is enforced inside the included page.
if ($gueltig && $roh === 'admin_sim_containers' && isset($_GET['api'])) {
    include __DIR__ . '/pages/admin_sim_containers_api.php';
    exit;
}

// Rev. 107: public localized RSS feed (raw XML, no layout, no auth).
if ($gueltig && $roh === 'news_rss') {
    include __DIR__ . '/pages/news_rss.php';
    exit;
}

// Rev. 107: public unauthenticated Digital Signage API (JSON, no layout).
if ($gueltig && $roh === 'api_public_display') {
    include __DIR__ . '/pages/api_public_display.php';
    exit;
}

// Rev. 107: standalone zero-auth kiosk display shell (own HTML document, no
// header/nav/footer) — /display (and ?seite=display).
if ($gueltig && $roh === 'display') {
    include __DIR__ . '/pages/display.php';
    exit;
}

// Rev. 114: standalone zero-auth POS terminal pairing shell (/pos).
if ($gueltig && $roh === 'pos') {
    include __DIR__ . '/pages/pos.php';
    exit;
}

// Rev. 114: PUBLIC device JSON API (register/status/heartbeat/config) —
// dispatched before the layout so the response is pure JSON, no token.
if ($gueltig && $roh === 'api_device_public') {
    include __DIR__ . '/pages/api_device_public.php';
    exit;
}

// Rev. 107: protected signage JSON API (screens/pairing/playlist/live ops).
if ($gueltig && $roh === 'admin_signage' && isset($_GET['api'])) {
    include __DIR__ . '/pages/admin_signage_api.php';
    exit;
}

// Rev. 107: protected VectorCraft & PhotoCraft generator JSON API.
if ($gueltig && $roh === 'admin_craft') {
    include __DIR__ . '/pages/admin_craft_api.php';
    exit;
}

// Navigation im Header anzeigen; reine Teilseiten brauchen kein eigenes Layout.
$navigation = true;

// Rev. 48.6 / Rev. 60A: the standalone Kassensystem views (sale + receipt print)
// are their own web-app views — no public site navigation, no Admin-Interface shell.
// Rev. 97: + standalone customer kiosk (fullscreen, no admin controls).
if ($roh === 'admin_pos' || $roh === 'admin_pos_bon' || $roh === 'kiosk') {
    $navigation = false;
}

// Rev. 38: admin subpages are embedded in the panel shell.
// Shell wrapper for all panel routes except: admin_panel (the dashboard itself),
// admin_containers (Dev-Separate-Seite), admin_pos (Rev. 48.6: standalone POS
// window) sowie JSON-Endpunkte.
// Rev. 57: admin_timeline, admin_statistics and the management landing page
// (`management`) now also run through the shell — management and
// admin interface thus share layout, sidebar mechanics and routing.
$adminShellRoutes = [
    'admin_films', 'admin_schedule', 'admin_specials',
    'admin_reservations', 'admin_vouchers', 'admin_receipts',
    'admin_snacks', 'admin_employees', 'admin_users',
    'admin_guestbook', 'admin_news',
    'admin_system', 'admin_ai', 'admin_knowledge',
    'admin_api', 'admin_nextcloud', 'admin_api_view',
    'admin_gallery',
    // Rev. 103: Galerie subcategories (Vector Map, VectorCraft, PhotoCraft) in the panel shell.
    'gallery_vector_map', 'gallery_vectorcraft', 'gallery_photocraft',
    'admin_films_archive',
    'admin_pricing_rules',
    'admin_loyalty',
    'admin_loyalty_tiers',
    'admin_collections',
    'admin_webhooks',
    'admin_scan',
    'admin_pos_config',
    'admin_external_links',
    'admin_saas_links',
    'admin_portale',   // Rev. 72 (Slice 2): Externe Portale (Management, LDAP-only)
    'admin_timeline',
    'admin_statistics',
    'management',
    'facility_map',
    'admin_accounting',
    // Rev. 73: time tracking + external accounting config render in the panel shell.
    'admin_time_tracking',
    'admin_accounting_config',
    'admin_sso',   // Rev. 82: SSO / Authentik configuration (mgmt-only)
    'admin_erp_sync',   // Rev. 83 (S17): ERP sync monitor (Website-Admin, webadmin-only)
    'admin_shifts',   // Rev. 83 (S20): shift scheduling (internal management)
    'admin_setup',   // Rev. 83 (S21): operator setup & demo-data wizard (Website-Admin)
    'admin_restaurant',   // Rev. 84 (S2c): gastronomy & restaurant management
    'admin_bar',   // Rev. 84 (S3c): bar & lounge management
    'admin_floors',   // Rev. 84 (S5d): multi-floor & zone operations board
    'admin_talk',   // Rev. 84 (S6b): Nextcloud Talk rooms (optional integration)
    'admin_ai_chat',   // Rev. 84 (S6d): embedded management AI chat (mgmt-only)
    // Rev. 89: Management Center modules in the unified panel shell.
    'my_account',            // employee self-service hub (Mein Konto)
    'employee_profile',      // Rev. 101: comprehensive employee profile page
    'admin_launcher',        // unified app launcher (RBAC-filtered deep-links)
    'admin_sim_containers',  // Simulation & Test Containers (admins only)
    // Rev. 94: dark-mode Groups & Roles manager.
    'admin_groups_roles',
    // Rev. 107: Digital Signage admin (screens, pairing, playlist, live ops).
    'admin_signage',
    // Rev. 108: Cinema Marketing System + facility management in the panel shell.
    'admin_marketing', 'admin_campaigns', 'admin_ads', 'admin_social_posts',
    'admin_email_campaigns', 'admin_messenger', 'admin_promo_codes',
    'admin_template_editor', 'admin_sim_marketing', 'admin_event_marketing',
    'admin_facility', 'admin_maintenance', 'admin_equipment', 'admin_parking',
    'admin_site_map', 'admin_floor_plans',
    // Rev. 112: POS & Display 1:n registries.
    'admin_pos_registry', 'admin_display_registry',
    // Rev. 113 (Slice P5): extension modules on/off.
    'admin_module_config',
    // Rev. 114: Device Registration + Display Configurator in the panel shell.
    'admin_device_registration', 'admin_display_config',
];
$inAdminShell = $gueltig && in_array($roh, $adminShellRoutes, true);

if ($inAdminShell) {
    // Rev. 46 (K-3): auth runs centrally via route_guard() (above) – layout only here.
    include __DIR__ . '/includes/header.php';
    include __DIR__ . '/includes/admin_panel_shell.php';
} else {
    include __DIR__ . '/includes/header.php';

    if ($gueltig) {
        include __DIR__ . '/pages/' . $roh . '.php';
    } else {
        echo '<section class="ch-stack"><h1 class="ch-title">404 – Seite nicht gefunden</h1>'
           . '<p><a href="' . e(seite('home')) . '">Zurück zur Startseite</a></p></section>';
    }
}

include __DIR__ . '/includes/footer.php';

ob_end_flush();
