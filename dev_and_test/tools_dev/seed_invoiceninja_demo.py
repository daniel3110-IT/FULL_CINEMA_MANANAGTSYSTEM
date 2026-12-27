#!/usr/bin/env python3
"""seed_invoiceninja_demo.py — Rev. 108: 50 demo invoices in Invoice Ninja.

Logs in via the Invoice Ninja v5 API (`/api/v1/login`), ensures a demo client
and creates up to 50 invoices (`DEMO-2026-0001` … `DEMO-2026-0050`) in a fully
idempotent way (existing invoice numbers are skipped).

Prerequisite: an Invoice Ninja admin account. Set in .env:
    INVOICE_NINJA_ADMIN_EMAIL=admin@cinehaus.local
    INVOICE_NINJA_ADMIN_PASSWORD=<password>
If the admin does not exist yet, create it once in the web UI (:8093).

Usage:  python3 dev_and_test/tools_dev/seed_invoiceninja_demo.py
"""
from __future__ import annotations

import datetime as dt
import json
import os
import sys
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
ENV = ROOT / "dev_and_test/docker_containers/.env"
TARGET = 50


def env_get(key: str, default: str = "") -> str:
    if ENV.exists():
        for line in ENV.read_text(encoding="utf-8").splitlines():
            if line.startswith(key + "="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return os.environ.get(key, default)


NINJA_URL = env_get("CINEHAUS_URL_INVOICE_NINJA", "http://localhost:8093").rstrip("/")
EMAIL = env_get("INVOICE_NINJA_ADMIN_EMAIL", "admin@cinehaus.local")
PASSWORD = env_get("INVOICE_NINJA_ADMIN_PASSWORD", "")
CLIENT_NAME = "CINEHAUS Kino GmbH"


def req(method: str, path: str, payload=None, token: str | None = None):
    data = json.dumps(payload).encode("utf-8") if payload is not None else None
    r = urllib.request.Request(f"{NINJA_URL}/api/v1/{path.lstrip('/')}", data=data, method=method)
    r.add_header("Content-Type", "application/json")
    r.add_header("Accept", "application/json")
    r.add_header("X-Requested-With", "XMLHttpRequest")
    if token:
        r.add_header("X-API-Token", token)
    try:
        with urllib.request.urlopen(r, timeout=30) as resp:
            body = resp.read().decode("utf-8", "replace")
            try:
                return int(resp.status), json.loads(body)
            except Exception:  # noqa: BLE001
                return int(resp.status), body
    except urllib.error.HTTPError as e:
        try:
            return int(e.code), json.loads(e.read().decode("utf-8", "replace"))
        except Exception:  # noqa: BLE001
            return int(e.code), {}
    except Exception:  # noqa: BLE001
        return 0, {}


def find_token(obj) -> str | None:
    if isinstance(obj, dict):
        if isinstance(obj.get("token"), str) and obj["token"]:
            return obj["token"]
        for v in obj.values():
            t = find_token(v)
            if t:
                return t
    elif isinstance(obj, list):
        for v in obj:
            t = find_token(v)
            if t:
                return t
    return None


def login() -> str | None:
    q = urllib.parse.urlencode({"email": EMAIL, "password": PASSWORD})
    st, data = req("POST", f"login?{q}", payload={})
    return find_token(data)


def ensure_client(token: str) -> int | None:
    st, data = req("GET", "clients?per_page=100&status=active", token=token)
    rows = data.get("data", []) if isinstance(data, dict) else []
    for c in rows if isinstance(rows, list) else []:
        if isinstance(c, dict) and c.get("name") == CLIENT_NAME:
            return int(c.get("id"))
    st, data = req("POST", "clients", payload={
        "name": CLIENT_NAME,
        "contacts": [{"first_name": "Lena", "last_name": "Bergmann",
                      "email": "lena.bergmann@cinehaus.local"}],
    }, token=token)
    if isinstance(data, dict) and isinstance(data.get("data"), dict):
        return int(data["data"].get("id")) if data["data"].get("id") else None
    return None


def existing_numbers(token: str) -> set[str]:
    nums: set[str] = set()
    st, data = req("GET", "invoices?per_page=500", token=token)
    rows = data.get("data", []) if isinstance(data, dict) else []
    for inv in rows if isinstance(rows, list) else []:
        if isinstance(inv, dict) and inv.get("number"):
            nums.add(str(inv["number"]))
    return nums


def main() -> int:
    print(f"[ninja] Ziel: {NINJA_URL} · Admin={EMAIL}", flush=True)
    if not PASSWORD:
        print("[ninja] INVOICE_NINJA_ADMIN_PASSWORD fehlt in .env – übersprungen.", flush=True)
        return 1
    token = login()
    if not token:
        print("[ninja] Login fehlgeschlagen. Admin in der Web-UI (:8093) anlegen und "
              "INVOICE_NINJA_ADMIN_EMAIL/PASSWORD in .env setzen.", flush=True)
        return 1
    client_id = ensure_client(token)
    if not client_id:
        print("[ninja] Client konnte nicht ermittelt/angelegt werden.", flush=True)
        return 1
    have = existing_numbers(token)
    today = dt.date.today()
    created = 0
    for i in range(1, TARGET + 1):
        number = f"DEMO-2026-{i:04d}"
        if number in have:
            continue
        day = today - dt.timedelta(days=(TARGET - i))
        st, _ = req("POST", "invoices", payload={
            "client_id": client_id,
            "number": number,
            "date": day.isoformat(),
            "due_date": (day + dt.timedelta(days=14)).isoformat(),
            "status_id": 1,
            "line_items": [{
                "product_key": "KINOTICKET",
                "notes": f"Kinoticket / Gastronomie – Demo #{i}",
                "cost": 8.50 if i % 2 else 12.90,
                "quantity": 1 if i % 2 else 2,
            }],
        }, token=token)
        if st in (200, 201):
            created += 1
    print(f"[ninja] Fertig: {created} neue Rechnungen, {len(have)} vorhanden "
          f"(Ziel {TARGET} · DEMO-2026-0001…{TARGET:04d}).", flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())
