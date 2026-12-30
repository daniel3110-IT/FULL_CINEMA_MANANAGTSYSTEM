"""Central configuration for the cinema test-data seeding pipeline."""
from __future__ import annotations

import os
from pathlib import Path

# ---------------------------------------------------------------- project ----
PROJECT_ROOT = Path(__file__).resolve().parent.parent
DEMO_DATA_ROOT = Path(
    os.environ.get("CINEMA_DEMO_DATA_ROOT", PROJECT_ROOT / "dev_and_test" / "demo_data")
)
ASSETS_DIR = DEMO_DATA_ROOT / "assets"

# ------------------------------------------------------------ fixed facts ----
SEED_LOCALE = "de_DE"
SEED_RANDOM_STATE = 42

CINEMA_NAME = "CINEHAUS"
CINEMA_STREET = "Große Bergstraße 242"
CINEMA_ZIP = "22767"
CINEMA_CITY = "Hamburg"
CINEMA_PHONE = "+49 40 123 456 78"
CINEMA_EMAIL = "info@cinehaus.de"
CINEMA_WEBSITE = "www.cinehaus.de"
CINEMA_IBAN = "DE89 2004 1133 0456 7812 00"
CINEMA_BIC = "COBADEFFXXX"
CINEMA_VAT_ID = "DE987654321"

# ------------------------------------------------------ service endpoints ----
DOLIBARR_URL = os.environ.get("DOLIBARR_URL", "http://localhost:8092").rstrip("/")
DOLIBARR_API_KEY = os.environ.get("DOLIBARR_API_KEY", "")

INVOICENINJA_URL = os.environ.get("INVOICENINJA_URL", "http://localhost:8093").rstrip("/")
INVOICENINJA_TOKEN = os.environ.get("INVOICENINJA_TOKEN", "")

NEXTCLOUD_URL = os.environ.get("NEXTCLOUD_URL", "http://localhost:8080").rstrip("/")
NEXTCLOUD_USER = os.environ.get("NEXTCLOUD_USER", "admin")
NEXTCLOUD_PASSWORD = os.environ.get("NEXTCLOUD_PASSWORD", "")

# ---------------------------------------------------------------- ID bands ---
ID_BAND_PARTNERS = (1000, 1999)
ID_BAND_CONTACTS = (2000, 2999)
ID_BAND_PROJECTS = (3000, 3999)
ID_BAND_CLIENTS = (4000, 4999)
ID_BAND_INVOICES = (5000, 5999)
ID_BAND_PAYMENTS = (6000, 6999)

# ------------------------------------------------------------ seed volumes ---
COUNT_B2B_PARTNERS = 12
COUNT_B2C_CUSTOMERS = 8
COUNT_EVENTS = 15
COUNT_INVOICES = 20

# ------------------------------------------------------------- VAT rates ----
VAT_STANDARD = 0.19
VAT_REDUCED = 0.07
