#!/usr/bin/env python3
"""Phase 4: Mixed-cart & POS sales simulator for CINEHAUS (German).

Simulates cinema visitors buying mixed baskets across Gastronomie, Bar,
Snacks and Shop in one checkout. Creates walk-in invoices via the Dolibarr
REST API and books the real stock deduction. CLI: --orders N.
"""
from __future__ import annotations

import argparse
import json
import random
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

SCRIPT_DIR = Path(__file__).resolve().parent
ROOT = SCRIPT_DIR.parent
sys.path.insert(0, str(ROOT))
sys.path.insert(0, str(SCRIPT_DIR))

from config_env import setting, stack_env  # noqa: E402
from seed_dolibarr_catalog_data import CATALOG  # noqa: E402
from seeds.dolibarr.client import DolibarrClient  # noqa: E402

SCOPE_LABELS = {"restaurant": "Gastronomie", "bar": "Bar",
                "snacks": "Snacks", "shop": "Shop"}
LOG_PATH = ROOT / "dev_and_test" / "demo_data" / "sim_orders_log.jsonl"


def list_all(client: DolibarrClient, endpoint: str) -> list:
    res = client.request("GET", endpoint)
    return res["data"] if res["ok"] and isinstance(res["data"], list) else []


def find_or_create_walkin(client: DolibarrClient, thirdparties: list) -> int:
    for tp in thirdparties:
        if "Laufkunde" in str(tp.get("name", "")):
            return int(tp["id"])
    res = client.request("POST", "thirdparties", json={
        "name": "Laufkunde (Ladenkasse CINEHAUS)", "client": 1,
        "country_code": "DE", "town": "Hamburg",
    })
    tid = DolibarrClient.extract_id(res["data"]) if res["ok"] else None
    if tid:
        thirdparties.append({"id": tid, "name": "Laufkunde"})
    return int(tid or 0)


def load_scope_products(client: DolibarrClient) -> dict:
    """Map scope -> sellable products (refs from the German catalog)."""
    products = {p.get("ref"): p for p in
                list_all(client, "products?limit=2000") if p.get("ref")}
    scopes = {}
    for scope, spec in CATALOG.items():
        items = []
        for entries in spec["categories"].values():
            for ref, label, _gross, vat, _stock, _desc in entries:
                prod = products.get(ref)
                if prod:
                    items.append({
                        "id": int(prod["id"]), "ref": ref, "label": label,
                        "price": float(prod.get("price") or 0.0),
                        "tva_tx": float(prod.get("tva_tx") or vat),
                    })
        scopes[scope] = items
    return scopes


def build_cart(scope_products: dict) -> list:
    """Build one realistic mixed basket across all four categories."""
    cart = []
    for scope, items in scope_products.items():
        if not items:
            continue
        picks = random.sample(items, k=min(len(items),
                                           random.randint(1, 2)))
        for item in picks:
            qty = 1 if scope == "shop" else random.randint(1, 3)
            cart.append({"scope": scope, "product": item, "qty": qty})
    return cart


def current_stock(client: DolibarrClient, pid: int) -> float | None:
    res = client.request("GET", f"products/{pid}")
    if res["ok"] and isinstance(res["data"], dict):
        return float(res["data"].get("stock_reel") or 0.0)
    return None


def deduct_stock(client: DolibarrClient, pid: int, wid: int, qty: int,
                 label: str) -> bool:
    """Book a confirmed stock decrease (qty<0, type=1), verify by polling."""
    before = current_stock(client, pid)
    res = client.request("POST", "stockmovements", json={
        "product_id": pid, "warehouse_id": wid,
        "qty": -abs(qty), "type": 1, "label": label,
    })
    if not res["ok"]:
        return False
    for _ in range(10):
        after = current_stock(client, pid)
        if (before is not None and after is not None
                and after == before - abs(qty)):
            return True
        time.sleep(0.3)
    return False


def main() -> int:
    parser = argparse.ArgumentParser(
        description="CINEHAUS Misch-Simulator (Gastronomie/Bar/Snacks/Shop)")
    parser.add_argument("--orders", type=int, default=15,
                        help="Anzahl zu simulierender Mischbestellungen")
    parser.add_argument("--seed", type=int, default=None)
    args = parser.parse_args()
    if args.seed is not None:
        random.seed(args.seed)

    key = stack_env("DOLIBARR_API_KEY")
    if not key:
        print("ERROR DOLIBARR_API_KEY missing")
        return 1
    client = DolibarrClient(setting("dolibarr_url"), key, timeout=(3, 25))

    thirdparties = list_all(client, "thirdparties?limit=500")
    socid = find_or_create_walkin(client, thirdparties)
    warehouses = list_all(client, "warehouses")
    wh = next((w for w in warehouses if w.get("ref") == "LG-HAUPT"),
              warehouses[0] if warehouses else None)
    warehouse_id = int(wh["id"]) if wh else 0
    scope_products = load_scope_products(client)
    missing = [s for s, items in scope_products.items() if not items]
    if not socid or missing:
        print(f"ERROR setup incomplete socid={socid} missing={missing}")
        return 1

    now = int(datetime.now(timezone.utc).timestamp())
    LOG_PATH.parent.mkdir(parents=True, exist_ok=True)
    created = stock_ok = 0
    with LOG_PATH.open("a", encoding="utf-8") as logfile:
        for index in range(1, args.orders + 1):
            cart = build_cart(scope_products)
            order_no = f"MISCH-{datetime.now():%Y%m%d}-{index:03d}"
            line_payload = [{
                "fk_product": line["product"]["id"], "qty": line["qty"],
                "subprice": line["product"]["price"],
                "tva_tx": line["product"]["tva_tx"], "product_type": 0,
                "desc": line["product"]["label"],
            } for line in cart]
            res = client.request("POST", "invoices", json={
                "socid": socid, "date": now, "type": 0,
                "note_public": f"Mischbestellung {order_no} – Ladenkasse",
                "lines": line_payload,
            })
            inv_id = DolibarrClient.extract_id(res["data"]) if res["ok"] else None
            if not inv_id:
                print(f"ORDER_FAIL {order_no}: {res.get('error')}")
                continue
            client.request("POST", f"invoices/{inv_id}/validate",
                           json={"idwarehouse": 0})
            created += 1
            for line in cart:
                if deduct_stock(client, line["product"]["id"], warehouse_id,
                                line["qty"], f"Verkauf {order_no}"):
                    stock_ok += 1
            entry = {
                "order_no": order_no, "invoice_id": inv_id,
                "timestamp": datetime.now(timezone.utc).isoformat(),
                "lines": [{
                    "scope": SCOPE_LABELS[line["scope"]],
                    "ref": line["product"]["ref"],
                    "label": line["product"]["label"],
                    "qty": line["qty"],
                    "net": line["product"]["price"],
                } for line in cart],
            }
            logfile.write(json.dumps(entry, ensure_ascii=False) + "\n")
            print(f"{order_no}: Rechnung #{inv_id} mit {len(cart)} Positionen")

    print(f"SIMULATE_ORDERS done orders={created} stock_moves_ok={stock_ok}")
    print("SIMULATE_ORDERS_DONE")
    return 0 if created == args.orders else 2


if __name__ == "__main__":
    sys.exit(main())
