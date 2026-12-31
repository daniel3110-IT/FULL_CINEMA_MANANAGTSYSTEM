#!/usr/bin/env python3
"""Route, persona and probe inventory for the Phase I/II audit runner.

Data module only (stdlib). Imported by audit_e2e_screenshots.py.
"""
from __future__ import annotations

VIEWPORTS = {
    "V1": {"w": 1920, "h": 1080, "dpr": 1.0, "touch": False, "label": "desktop_1920x1080_1x"},
    "V2": {"w": 2560, "h": 1440, "dpr": 1.5, "touch": False, "label": "hidpi_2560x1440_1_5x"},
    "V3": {"w": 1024, "h": 768, "dpr": 1.0, "touch": False, "label": "tablet_1024x768"},
    "V4": {"w": 390, "h": 844, "dpr": 2.0, "touch": True, "label": "mobile_390x844_2x"},
    "V5": {"w": 1080, "h": 1920, "dpr": 1.0, "touch": True, "label": "pos_portrait_1080x1920"},
    "V6": {"w": 1920, "h": 1080, "dpr": 1.0, "touch": True, "label": "pos_landscape_1920x1080"},
}

PUBLIC_ROUTES = [
    "home", "program", "archive", "film", "screening", "seats", "seating_chart",
    "reservation", "reservation_ticket", "reviews", "write_review", "news", "faq",
    "specials", "deals", "vouchers", "snacks", "shop", "combo", "gastronomie",
    "bar", "galerie", "gallery", "gruppenkino", "accessibility", "fanshop",
    "member", "imprint", "privacy", "login", "register",
]

ADMIN_ROUTES = [
    "management", "facility_map", "admin_films_archive", "admin_snacks",
    "admin_specials", "admin_vouchers", "admin_films", "admin_schedule",
    "admin_reservations", "admin_users", "admin_guestbook", "admin_employees",
    "admin_nextcloud", "admin_api_view", "admin_containers", "admin_pos",
    "admin_pos_config", "admin_external_links", "admin_saas_links",
    "admin_portale", "admin_accounting", "admin_time_tracking",
    "admin_accounting_config", "admin_statistics", "admin_news", "admin_ai",
    "admin_knowledge", "admin_api", "admin_panel", "admin_timeline",
    "admin_gallery", "gallery_vector_map", "gallery_vectorcraft",
    "gallery_photocraft", "admin_pricing_rules", "admin_loyalty",
    "admin_loyalty_tiers", "admin_collections", "admin_webhooks", "admin_scan",
    "admin_receipts", "admin_system", "admin_sso", "admin_erp_sync",
    "admin_shifts", "admin_setup", "admin_restaurant", "admin_bar",
    "admin_floors", "admin_talk", "admin_ai_chat", "admin_iam",
    "admin_services", "admin_fanshop", "admin_templates", "admin_halltech",
    "admin_imdb", "admin_organizations", "admin_launcher",
    "admin_sim_containers", "admin_groups_roles", "admin_signage",
    "admin_craft", "admin_marketing", "admin_campaigns", "admin_ads",
    "admin_social_posts", "admin_email_campaigns", "admin_messenger",
    "admin_promo_codes", "admin_template_editor", "admin_sim_marketing",
    "admin_event_marketing", "admin_facility", "admin_maintenance",
    "admin_equipment", "admin_parking", "admin_site_map", "admin_floor_plans",
    "admin_pos_registry", "admin_display_registry", "admin_module_config",
    "admin_device_registration", "admin_display_config",
]

CORE_PUBLIC = ["home", "program", "film", "seats", "snacks", "combo", "gastronomie", "login"]
CORE_PUBLIC_RBAC = ["home", "specials", "deals", "register", "member", "my_account"]
CORE_ADMIN = ["management", "admin_films", "admin_schedule", "admin_users",
              "admin_pos_config", "admin_system", "admin_sim_containers",
              "admin_statistics", "admin_accounting", "admin_reservations"]
RBAC_SUBSET = ["management", "admin_films", "admin_users", "admin_system",
               "admin_pos", "admin_accounting", "admin_sim_containers",
               "admin_statistics", "admin_pos_config", "admin_erp_sync"]

SURFACES = {
    "public": {"port": 8081, "routes": PUBLIC_ROUTES},
    "mgmt": {"port": 8098, "routes": ADMIN_ROUTES},
    "pos": {"port": 8099, "routes": ["pos", "kiosk"]},
    "control": {"port": 8100, "routes": ["cinema_control"]},
    "display": {"port": 8101, "routes": ["display"]},
}

PERSONAS = {
    "super_admin": {"login": "super_admin", "password": "Admin#2026!"},
    "qa01": {"login": "qa01", "password": "Staff#2026x"},
    "qa02": {"login": "qa02", "password": "Staff#2026x"},
    "emp001": {"login": "emp001", "password": "Staff#2026x"},
    "Test": {"login": "Test", "email": "test@example.org", "password": "Kunde#2026x"},
    "test1": {"login": "test1", "email": "test1@example.org", "password": "Kunde#2026x"},
    "mitglied01": {"login": "mitglied01", "email": "mitglied01@example.org", "password": "Kunde#2026x"},
}

# Capture plan rows: (surface, persona|None, routes, viewports, tag)
CAPTURE_PLAN = [
    ("public", None, PUBLIC_ROUTES, ["V1", "V3", "V4"], "anon_all"),
    ("public", None, CORE_PUBLIC, ["V2"], "anon_hidpi"),
    ("public", "Test", PUBLIC_ROUTES[:12] + CORE_PUBLIC_RBAC, ["V1"], "test_member"),
    ("public", "test1", CORE_PUBLIC_RBAC, ["V1"], "test1_nonmember"),
    ("public", "super_admin", CORE_PUBLIC_RBAC, ["V1"], "staff_no_member_cta"),
    ("mgmt", "super_admin", ADMIN_ROUTES, ["V1"], "admin_all"),
    ("mgmt", "super_admin", CORE_ADMIN, ["V2", "V3", "V4"], "admin_responsive"),
    ("mgmt", "qa01", RBAC_SUBSET, ["V1"], "qa01_subset"),
    ("mgmt", "qa02", RBAC_SUBSET, ["V1"], "qa02_subset"),
    ("mgmt", "emp001", RBAC_SUBSET, ["V1"], "emp001_subset"),
    ("mgmt", "Test", RBAC_SUBSET, ["V1"], "kunde_denied"),
    ("pos", "super_admin", ["pos", "kiosk"], ["V5", "V6", "V1"], "pos_admin"),
    ("pos", "qa02", ["pos"], ["V1"], "pos_qa02"),
    ("control", "super_admin", ["cinema_control"], ["V1", "V3"], "control_admin"),
    ("control", "qa02", ["cinema_control"], ["V1"], "control_qa02"),
    ("control", "Test", ["cinema_control"], ["V1"], "control_kunde_denied"),
    ("display", None, ["display"], ["V1", "V5"], "display_anon"),
]

# RBAC negative probes: an authenticated forbidden route must NOT return 200.
RBAC_PROBES = [
    ("Test", "mgmt", ["admin_films", "admin_users", "admin_system", "admin_panel",
                      "admin_pos", "admin_sim_containers", "admin_accounting",
                      "admin_statistics"]),
    ("test1", "mgmt", ["admin_films", "admin_users", "admin_system"]),
    ("emp001", "mgmt", ["admin_system", "admin_users"]),
    ("qa01", "mgmt", ["admin_pos"]),
]

# Third-party surfaces (best-effort login via dev .env / LDAP creds).
THIRD_PARTY = [
    {"name": "nextcloud", "port": 8080, "user": "super_admin", "password": "Admin#2026!", "src": "ldap"},
    {"name": "authentik", "port": 9000, "user": "akadmin", "env_key": "AUTHENTIK", "src": "env"},
    {"name": "dolibarr", "port": 8092, "user": "admin", "env_key": "DOLIBARR", "src": "env"},
    {"name": "invoiceninja", "port": 8093, "user": "admin@example.com", "env_key": "INVOICE", "src": "env"},
    {"name": "stalwart", "port": 8091, "user": "admin", "env_key": "STALWART", "src": "env"},
    {"name": "phpmyadmin", "port": 8082, "user": "root", "env_key": "MYSQL", "src": "env"},
    {"name": "lam", "port": 8085, "user": "cn=admin,dc=cinehaus,dc=local", "password": "LDAP#Admin2026x", "src": "ldap"},
]

SIM_HEALTH_PORTS = [9033, 9006, 9011, 9012, 9017, 9022, 9013, 9034, 9090, 8184]
SIM_FUNCTION_PORTS = [
    9001, 9002, 9003, 9004, 9005, 9007, 9008, 9009, 9010, 9014, 9015, 9016,
    9018, 9019, 9020, 9021, 9023, 9024, 9025, 9026, 9027, 9028, 9029, 9030,
    9031, 9032, 2525,
]

