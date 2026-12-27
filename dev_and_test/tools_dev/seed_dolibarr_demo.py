#!/usr/bin/env python3
"""seed_dolibarr_demo.py — Rev. 108: auto-configure Dolibarr (vertical seed).

Seeds the Dolibarr ERP/CRM (profile: erp) with realistic cinema master data via
the REST API (idempotent, skip-if-exists): company, 8 products, 3 contacts and
a warehouse. The API key is written into `llx_user.api_key` on the dedicated
erp-db (dev only) and used as DOLAPIKEY — no manual UI step needed.

Usage:  python3 dev_and_test/tools_dev/seed_dolibarr_demo.py
"""
from __future__ import annotations

import json
import os
import subprocess
import sys
import urllib.error
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
ENV = ROOT / "dev_and_test/docker_containers/.env"


def env_get(key: str, default: str = "") -> str:
    if ENV.exists():
        for line in ENV.read_text(encoding="utf-8").splitlines():
            if line.startswith(key + "="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return os.environ.get(key, default)


DOLI_URL = env_get("CINEHAUS_URL_DOLIBARR", "http://localhost:8092").rstrip("/")
ADMIN_LOGIN = env_get("DOLIBARR_ADMIN_LOGIN", "admin")
DB_USER = env_get("ERP_DB_USER", "erp_app")
DB_PASS = env_get("ERP_DB_USER_PASS", "erp-app-dev")
DB_NAME = env_get("DOLIBARR_DB_NAME", "dolibarr")
DB_PREFIX = env_get("DOLIBARR_DB_PREFIX", "llx_")
API_KEY = env_get("DOLIBARR_API_KEY", "cinehaus-dolibarr-demo-key")

COMPANY = {
    "name": "CINEHAUS Kino GmbH", "client": 1, "supplier": 1, "status": 1,
    "address": "Kinoallee 1", "zip": "60311", "town": "Frankfurt am Main",
    "phone": "+49 69 123456", "email": "office@cinehaus.local",
}
PRODUCTS = [
    ("POP-S", "Popcorn klein", 2.50), ("POP-M", "Popcorn mittel", 4.50),
    ("POP-L", "Popcorn groß", 5.90), ("COLA-05", "Cola 0,5 l", 3.50),
    ("NACHO-L", "Nachos groß mit 2 Dips", 7.50), ("MENU-DUO", "Kino-Menü Duo", 12.90),
    ("TICKET-STD", "Kinoticket Standard", 8.50), ("TICKET-LOGE", "Kinoticket Loge", 15.00),
]
CONTACTS = [
    ("Bergmann", "Lena", "lena.bergmann@cinehaus.local", "Kinoleitung"),
    ("Schultz", "Miriam", "miriam.schultz@cinehaus.local", "Programm & Booking"),
    ("Sommer", "Evelyn", "evelyn.sommer@cinehaus.local", "Buchhaltung"),
]
WAREHOUSE = ("Lager Foyer", "Zentrales Lager hinter der Concession")


def ensure_api_key() -> bool:
    """Write a deterministic API key for the admin user into llx_user.api_key."""
    sql = (f"UPDATE `{DB_PREFIX}user` SET `api_key`='{API_KEY}' "
           f"WHERE `login`='{ADMIN_LOGIN}';")
    cmd = ["docker", "exec", "-e", f"MYSQL_PWD={DB_PASS}", "cinemagsys-erp-db",
           "mariadb", "-u", DB_USER, DB_NAME, "-e", sql]
    try:
        res = subprocess.run(cmd, capture_output=True, text=True, timeout=30, check=False)
        return res.returncode == 0
    except Exception:  # noqa: BLE001
        return False


def api(method: str, path: str, payload: dict | None = None):
    url = f"{DOLI_URL}/api/index.php/{path.lstrip('/')}"
    data = json.dumps(payload).encode("utf-8") if payload is not None else None
    req = urllib.request.Request(url, data=data, method=method)
    req.add_header("DOLAPIKEY", API_KEY)
    req.add_header("Accept", "application/json")
    if data is not None:
        req.add_header("Content-Type", "application/json")
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            body = r.read().decode("utf-8", "replace")
            try:
                return int(r.status), json.loads(body)
            except Exception:  # noqa: BLE001
                return int(r.status), body
    except urllib.error.HTTPError as e:
        try:
            return int(e.code), json.loads(e.read().decode("utf-8", "replace"))
        except Exception:  # noqa: BLE001
            return int(e.code), {}
    except Exception:  # noqa: BLE001
        return 0, {}


def list_items(endpoint: str) -> list:
    st, data = api("GET", f"{endpoint}?limit=500")
    return data if isinstance(data, list) else []


def main() -> int:
    print(f"[dolibarr] Ziel: {DOLI_URL} · Admin={ADMIN_LOGIN}", flush=True)
    if not ensure_api_key():
        print("[dolibarr] WARN: API-Key konnte nicht gesetzt werden (erp-db / Profil 'erp' läuft?).", flush=True)
    st, _ = api("GET", "status")
    if st not in (200, 401, 403):
        print(f"[dolibarr] Dolibarr nicht erreichbar (HTTP {st}) – Profil 'erp' starten.", flush=True)
        return 1

    existing = list_items("thirdparties")
    if any(isinstance(x, dict) and x.get("name") == COMPANY["name"] for x in existing):
        print("[dolibarr] Firma vorhanden – übersprungen.", flush=True)
    else:
        st, _ = api("POST", "thirdparties", COMPANY)
        print(f"[dolibarr] Firma '{COMPANY['name']}' -> HTTP {st}", flush=True)

    products = list_items("products")
    refs = {x.get("ref") for x in products if isinstance(x, dict)}
    created = 0
    for ref, label, price in PRODUCTS:
        if ref in refs:
            continue
        st, _ = api("POST", "products", {"ref": ref, "label": label, "type": 0, "status": 1, "price": price})
        if st in (200, 201):
            created += 1
    print(f"[dolibarr] Produkte: {created} neu, {len(PRODUCTS) - created} vorhanden.", flush=True)

    contacts = list_items("contacts")
    mails = {x.get("email") for x in contacts if isinstance(x, dict)}
    c_new = 0
    for lastname, firstname, email, poste in CONTACTS:
        if email in mails:
            continue
        st, _ = api("POST", "contacts", {"lastname": lastname, "firstname": firstname,
                                         "email": email, "poste": poste, "status": 1})
        if st in (200, 201):
            c_new += 1
    print(f"[dolibarr] Kontakte: {c_new} neu.", flush=True)

    warehouses = list_items("warehouses")
    if any(isinstance(x, dict) and x.get("label") == WAREHOUSE[0] for x in warehouses):
        print("[dolibarr] Lager vorhanden – übersprungen.", flush=True)
    else:
        st, _ = api("POST", "warehouses", {"label": WAREHOUSE[0], "description": WAREHOUSE[1]})
        print(f"[dolibarr] Lager '{WAREHOUSE[0]}' -> HTTP {st}", flush=True)

    print("[dolibarr] Fertig: Firma, Produkte, Kontakte und Lager konfiguriert.", flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())

