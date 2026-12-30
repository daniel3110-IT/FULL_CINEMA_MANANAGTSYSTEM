"""Dolibarr supply seeding — warehouses, stock, supplier invoices (dev/test).

Idempotent: existing warehouses are reused; supplier invoices are skipped
when the ref_supplier already exists.
"""
from __future__ import annotations

from .client import DolibarrClient

WAREHOUSES = [
    ("LG-HAUPT", "Hauptlager", "Hamburg-Altona, Große Bergstraße 242"),
    ("LG-GASTRO", "Gastro-Lager", "Hamburg-Altona, Hinterhof"),
]

# (industry, ref_supplier, description, qty, subprice_net, vat_rate)
SUPPLIER_INVOICE_SPECS = [
    ("Filmverleih", "VRL-2026-0101", "Verleihkosten Spielfilm – Januar", 1, 1450.00, 7.0),
    ("Filmverleih", "VRL-2026-0102", "Verleihkosten Spielfilm – Februar", 1, 1650.00, 7.0),
    ("Catering", "CAT-2026-0201", "Wareneinkauf Popcorn & Getränke KW 5", 1, 880.50, 7.0),
    ("Catering", "CAT-2026-0202", "Süßwaren-Nachschub Februar", 1, 640.25, 7.0),
    ("Projektionstechnik", "TEC-2026-0301", "Wartung Projektionstechnik Q1", 1, 720.00, 19.0),
    ("Projektionstechnik", "TEC-2026-0302", "Ersatzlampe 4K-Projektor", 2, 310.00, 19.0),
]


def _warehouse_ids(client: DolibarrClient) -> dict:
    res = client.request("GET", "warehouses", params={"limit": 100})
    out = {}
    if res["ok"] and isinstance(res["data"], list):
        for wh in res["data"]:
            if isinstance(wh, dict) and wh.get("ref"):
                out[str(wh["ref"])] = int(wh.get("id", 0))
    return out


def seed_warehouses(client: DolibarrClient) -> dict:
    """Creates the two dev warehouses (idempotent)."""
    existing = _warehouse_ids(client)
    rows = []
    for ref, label, lieu in WAREHOUSES:
        if ref in existing and existing[ref]:
            rows.append({"ref": ref, "id": existing[ref], "ok": True,
                         "created": False})
            continue
        res = client.request("POST", "warehouses", json={
            "ref": ref, "label": label, "lieu": lieu, "statut": 1,
            "description": "CINEHAUS Dev/Test Lager (automatisch angelegt)",
        })
        wh_id = client.extract_id(res["data"]) if res["ok"] else None
        rows.append({"ref": ref, "id": wh_id, "ok": bool(wh_id),
                     "created": True, "error": res.get("error")})
    return {"warehouses": rows}


def seed_stock(client: DolibarrClient, warehouse_id: int) -> dict:
    """Opening stock for all GASTRO products."""
    prod_res = client.request("GET", "products", params={"limit": 1000})
    gastro = []
    if prod_res["ok"] and isinstance(prod_res["data"], list):
        for p in prod_res["data"]:
            if isinstance(p, dict) and str(p.get("ref", "")).startswith("GASTRO-"):
                gastro.append(p)
    gastro.sort(key=lambda p: str(p.get("ref")))

    rows = []
    for i, prod in enumerate(gastro):
        qty = 120 + (i * 7) % 280
        res = client.request("POST", "stockmovements", json={
            "product_id": int(prod["id"]),
            "warehouse_id": int(warehouse_id),
            "qty": qty,
            "type": 3,  # input (stock increase)
            "label": "Eröffnungsbestand (Dev/Test-Seed)",
        })
        rows.append({"ref": prod.get("ref"), "product_id": prod.get("id"),
                     "qty": qty, "ok": bool(res["ok"]),
                     "error": res.get("error")})
    return {"stock": rows}


def _supplier_map(client: DolibarrClient, industry_of: dict) -> dict:
    """industry -> thirdparty id for supplier partners (matched by name)."""
    res = client.request("GET", "thirdparties", params={"limit": 500})
    out = {}
    if res["ok"] and isinstance(res["data"], list):
        for tp in res["data"]:
            if not isinstance(tp, dict):
                continue
            name = str(tp.get("name", ""))
            if str(tp.get("fournisseur", "")) == "1" and name in industry_of:
                out[industry_of[name]] = int(tp.get("id", 0))
    return out


def _existing_supplier_refs(client: DolibarrClient) -> set:
    res = client.request("GET", "supplierinvoices", params={"limit": 500})
    refs = set()
    if res["ok"] and isinstance(res["data"], list):
        for inv in res["data"]:
            if isinstance(inv, dict):
                refs.add(str(inv.get("ref_supplier", "")))
    return refs


def seed_supplier_invoices(client: DolibarrClient, industry_of: dict) -> dict:
    """Creates 6 supplier invoices (Eingangsrechnungen), idempotent by ref."""
    sup_by_industry = _supplier_map(client, industry_of)
    have = _existing_supplier_refs(client)
    rows = []
    for industry, ref_sup, desc, qty, subprice, tva in SUPPLIER_INVOICE_SPECS:
        socid = sup_by_industry.get(industry)
        if not socid:
            rows.append({"ref_supplier": ref_sup, "ok": False,
                         "error": f"no supplier for {industry}"})
            continue
        if ref_sup in have:
            rows.append({"ref_supplier": ref_sup, "ok": True,
                         "created": False})
            continue
        res = client.request("POST", "supplierinvoices", json={
            "socid": socid,
            "ref_supplier": ref_sup,
            "date": "2026-02-15",
            "note": "CINEHAUS Dev/Test Seed – Eingangsrechnung",
        })
        inv_id = client.extract_id(res["data"]) if res["ok"] else None
        if not inv_id:
            rows.append({"ref_supplier": ref_sup, "ok": False,
                         "error": res.get("error")})
            continue
        lres = client.request("POST", f"supplierinvoices/{inv_id}/lines", json={
            "desc": desc,
            "description": desc,
            "qty": qty,
            "pu_ht": subprice,
            "tva_tx": tva,
            "product_type": 1,
        })
        rows.append({"ref_supplier": ref_sup, "id": inv_id,
                     "line_ok": bool(lres["ok"]),
                     "ok": bool(lres["ok"]),
                     "error": lres.get("error")})
    return {"supplier_invoices": rows}


def seed_supply(client: DolibarrClient, industry_of: dict) -> dict:
    """Full supply extras: warehouses -> stock -> supplier invoices."""
    wh = seed_warehouses(client)
    main_id = None
    for row in wh["warehouses"]:
        if row["ref"] == "LG-HAUPT" and row.get("id"):
            main_id = row["id"]
    stock = seed_stock(client, main_id) if main_id else {"stock": []}
    inv = seed_supplier_invoices(client, industry_of)
    return {"warehouses": wh["warehouses"], "stock": stock["stock"],
            "supplier_invoices": inv["supplier_invoices"]}
