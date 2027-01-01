#!/usr/bin/env python3
"""Audit data definitions: systems, accounts, routes (stdlib only)."""
from __future__ import annotations

# --- Target systems (all 8) ------------------------------------------------
SYSTEMS = {
    "01_public_web": {"port": 8081, "name": "Public Web (Cinema Main Page, Memberclub, Customer Account, Visitor Interactive Map)", "kind": "cinema"},
    "02_management": {"port": 8098, "name": "Management Center (all menus/submenus, Employee Interactive Map)", "kind": "cinema"},
    "03_pos_kiosk": {"port": 8099, "name": "POS Kiosk", "kind": "cinema"},
    "04_cinemacontrol_web": {"port": 8100, "name": "CinemaControl WEB", "kind": "cinema"},
    "05_kino_display": {"port": 8101, "name": "Kino-Display", "kind": "cinema"},
    "06_nextcloud": {"port": 8080, "name": "Nextcloud", "kind": "external"},
    "07_invoice_ninja": {"port": 8093, "name": "Invoice Ninja", "kind": "external"},
    "08_dolibarr": {"port": 8092, "name": "Dolibarr", "kind": "external"},
}

# --- Accounts ---------------------------------------------------------------
LDAP_ACCOUNTS = {
    "super_admin": {"login": "super_admin", "password": "Admin#2026!", "role": "mgmt (all 16 LDAP roles)"},
    "qa01": {"login": "qa01", "password": "Staff#2026x", "role": "mitarbeiter (cinema_management, finance_controlling, admin_it_compliance)"},
    "qa02": {"login": "qa02", "password": "Staff#2026x", "role": "mitarbeiter (cinema_management, boxoffice_sales, restaurant_catering, projection_media_tech)"},
}

APP_ACCOUNTS = {
    "Test": {"login": "Test", "email": "test@example.org", "password": "Kunde#2026x", "role": "kunde + Platinum membership (main test account, ID 100)"},
    "test1": {"login": "test1", "email": "test1@example.org", "password": "Kunde#2026x", "role": "kunde (non-member)"},
    "mitglied": {"login": "mitglied", "email": "mitglied@example.org", "password": "Kunde#2026x", "role": "kunde + active membership"},
    "anna.beispiel": {"login": "anna.beispiel", "email": "anna.beispiel@example.org", "password": "Kunde#2026x", "role": "kunde (seed 100-105)"},
    "eva.testadmin": {"login": "eva.testadmin", "email": "eva.testadmin@example.org", "password": "Kunde#2026x", "role": "kunde (seed 105, mgmt flag)"},
}

THIRD_PARTY_ACCOUNTS = {
    "06_nextcloud": [
        {"login": "NCAdmin", "password": "Nc7#vQ2pL!9x", "note": "Nextcloud admin (NEXTCLOUD_ADMIN_USER/PASS from stack .env)"},
        {"login": "super_admin", "password": "Admin#2026!", "note": "LDAP account (if LDAP login enabled)"},
    ],
    "07_invoice_ninja": [
        {"login": "admin@cinehaus.local", "password": "admin@cinehaus.local", "note": "try default INVOICE_NINJA_ADMIN_EMAIL (password unknown in .env)"},
    ],
    "08_dolibarr": [
        {"login": "admin", "password": "dolibarr", "note": "DOLIBARR_ADMIN_LOGIN/PASSWORD default from .env.example"},
    ],
}

# --- Route inventory (actual Seite enum, app/core/router/seite_enum.php) ---
PUBLIC_ROUTES = [
    "home", "program", "archive", "seating_chart", "reservation", "screening", "seats",
    "reservation_ticket", "write_review", "reviews", "imprint", "privacy", "faq",
    "gastronomie", "bar", "register", "login", "account", "specials", "deals",
    "vouchers", "snacks", "shop", "combo", "film", "accessibility", "gallery",
    "galerie", "gruppenkino", "news", "member", "fanshop", "my_account",
    "employee_profile", "display", "health",
]

CUSTOMER_ROUTES = [
    "home", "program", "archive", "film", "screening", "seats", "seating_chart",
    "reservation", "reservation_ticket", "reviews", "write_review", "news", "faq",
    "specials", "deals", "vouchers", "snacks", "shop", "combo", "gastronomie", "bar",
    "galerie", "gallery", "gruppenkino", "accessibility", "fanshop", "member",
    "account", "my_account", "employee_profile", "imprint", "privacy",
]

ADMIN_ROUTES = [
    "management", "facility_map", "admin_films_archive", "admin_snacks", "admin_specials",
    "admin_vouchers", "admin_films", "admin_schedule", "admin_reservations", "admin_users",
    "admin_guestbook", "admin_employees", "admin_nextcloud", "admin_api_view",
    "admin_containers", "admin_pos", "admin_pos_bon", "admin_pos_config", "admin_external_links",
    "admin_saas_links", "admin_portale", "admin_accounting", "admin_time_tracking",
    "admin_accounting_config", "admin_statistics", "admin_news", "admin_ai", "admin_knowledge",
    "admin_api", "admin_panel", "admin_timeline", "admin_gallery", "gallery_vector_map",
    "gallery_vectorcraft", "gallery_photocraft", "admin_pricing_rules", "admin_loyalty",
    "admin_loyalty_tiers", "admin_collections", "admin_webhooks", "admin_scan", "admin_receipts",
    "admin_system", "admin_sso", "admin_erp_sync", "admin_shifts", "admin_setup",
    "admin_restaurant", "admin_bar", "admin_floors", "admin_gastro_control", "admin_talk",
    "admin_ai_chat", "admin_iam", "admin_services", "admin_fanshop", "admin_templates",
    "admin_halltech", "admin_imdb", "admin_organizations", "admin_launcher",
    "admin_sim_containers", "admin_groups_roles", "admin_signage", "admin_craft",
    "admin_marketing", "admin_campaigns", "admin_ads", "admin_social_posts",
    "admin_email_campaigns", "admin_messenger", "admin_promo_codes", "admin_template_editor",
    "admin_sim_marketing", "admin_event_marketing", "admin_facility", "admin_maintenance",
    "admin_equipment", "admin_parking", "admin_site_map", "admin_floor_plans",
    "admin_pos_registry", "admin_display_registry", "admin_module_config",
    "admin_device_registration", "admin_display_config", "admin_halls", "admin_integrations",
    "admin_dolibarr_sync", "admin_invoiceninja_sync", "admin_mail_templates",
    "admin_mail_outbox", "admin_iam_roles", "admin_sso_telemetry", "admin_nc_status",
    "admin_fanshop_mirror", "admin_invoice_trigger", "admin_mailbox_lifecycle",
    "admin_erp_cache", "admin_device_tokens",
]

POS_ROUTES = ["pos", "kiosk", "login"]
CONTROL_ROUTES = ["cinema_control", "login"]
DISPLAY_ROUTES = ["display"]
