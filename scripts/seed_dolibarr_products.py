#!/usr/bin/env python3
"""Phase 4: German Dolibarr product seeding for the 4 web portal scopes.

Creates the category trees CineHouse_Restaurant / CineHouse_Bar /
CineHouse_Snacks (CineHouse_Shop already exists) with the exact web-scope
subcategory names, upserts all products (net price, 7% / 19% VAT) and
books the initial stock into the main warehouse. Idempotent by REF.
"""
from __future__ import annotations

import sys
from pathlib import Path

SCRIPT_DIR = Path(__file__).resolve().parent
ROOT = SCRIPT_DIR.parent
sys.path.insert(0, str(ROOT))
sys.path.insert(0, str(SCRIPT_DIR))

from config_env import setting, stack_env  # noqa: E402
from seed_dolibarr_catalog_data import CATALOG  # noqa: E402
from seeds.dolibarr.client import DolibarrClient  # noqa: E402


def list_all(client: DolibarrClient, endpoint: str) -> list:
    res = client.request("GET", endpoint)
    return res["data"] if res["ok"] and isinstance(res["data"], list) else []


def ensure_category(client, categories: list, label: str,
                    parent_id: int = 0) -> int | None:
    """Return category id for label/parent, creating it when missing."""
    for cat in categories:
        if (str(cat.get("label")) == label
                and int(cat.get("fk_parent") or 0) == parent_id):
            return int(cat["id"])
    payload = {"label": label, "type": 0}
    if parent_id:
        payload["fk_parent"] = parent_id
    res = client.request("POST", "categories", json=payload)
    cid = DolibarrClient.extract_id(res["data"]) if res["ok"] else None
    if cid:
        categories.append({"id": cid, "label": label, "fk_parent": parent_id})
    return cid


def upsert_product(client, by_ref: dict, ref: str, payload: dict):
    """Create or update a product by REF; returns (id, created)."""
    existing = by_ref.get(ref)
    if existing:
        res = client.request("PUT", f"products/{existing['id']}", json=payload)
        return (int(existing["id"]), False) if res["ok"] else (None, False)
    res = client.request("POST", "products", json=payload)
    pid = DolibarrClient.extract_id(res["data"]) if res["ok"] else None
    if pid:
        by_ref[ref] = {"id": pid, "ref": ref}
    return pid, True


def main() -> int:
    key = stack_env("DOLIBARR_API_KEY")
    base = setting("dolibarr_url")
    if not key:
        print("ERROR DOLIBARR_API_KEY missing")
        return 1
    client = DolibarrClient(base, key, timeout=(3, 20))

    categories = list_all(client, "categories?limit=500")
    products = list_all(client, "products?limit=2000")
    by_ref = {p.get("ref"): p for p in products if p.get("ref")}
    warehouses = list_all(client, "warehouses")
    wh = next((w for w in warehouses if w.get("ref") == "LG-HAUPT"),
              warehouses[0] if warehouses else None)
    warehouse_id = int(wh["id"]) if wh else 0

    stats = {"created": 0, "updated": 0, "linked": 0, "stocked": 0,
             "failed": 0}
    for _scope, spec in CATALOG.items():
        parent_id = ensure_category(client, categories, spec["parent"])
        if not parent_id:
            print(f"CATEGORY_FAIL {spec['parent']}")
            stats["failed"] += 1
            continue
        for cat_label, entries in spec["categories"].items():
            cat_id = ensure_category(client, categories, cat_label, parent_id)
            if not cat_id:
                print(f"SUBCATEGORY_FAIL {cat_label}")
                stats["failed"] += 1
                continue
            for ref, label, gross, vat, stock, desc in entries:
                payload = {
                    "ref": ref, "label": label, "type": 0, "status": 1,
                    "price": round(gross / (1 + vat / 100.0), 2),
                    "tva_tx": float(vat), "description": desc,
                    "seuil_stock_alerte": 10,
                }
                pid, created = upsert_product(client, by_ref, ref, payload)
                if not pid:
                    print(f"PRODUCT_FAIL {ref}")
                    stats["failed"] += 1
                    continue
                stats["created" if created else "updated"] += 1
                link = client.request(
                    "POST", f"categories/{cat_id}/objects/product/{pid}")
                if link["ok"]:
                    stats["linked"] += 1
                if created and warehouse_id and stock:
                    move = client.request("POST", "stockmovements", json={
                        "product_id": pid, "warehouse_id": warehouse_id,
                        "qty": stock, "type": 3,
                        "label": f"Erstbestand CINEHAUS ({ref})",
                    })
                    if move["ok"]:
                        stats["stocked"] += 1
                    else:
                        print(f"STOCK_FAIL {ref}: {move.get('error')}")

    print("SEED_DOLIBARR_PRODUCTS "
          + " ".join(f"{k}={v}" for k, v in stats.items()))
    print("SEED_DOLIBARR_PRODUCTS_DONE")
    return 0 if stats["failed"] == 0 else 2


if __name__ == "__main__":
    sys.exit(main())
