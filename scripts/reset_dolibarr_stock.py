#!/usr/bin/env python3
"""Maintenance: reset the German catalog stock to the defined seed levels.

Compares live stock_reel with the initial stock from the German catalog and
books one verified correction movement per product (input: qty>0/type=3,
output: qty<0/type=1, both confirmed against the Dolibarr API).
"""
from __future__ import annotations

import sys
import time
from pathlib import Path

SCRIPT_DIR = Path(__file__).resolve().parent
ROOT = SCRIPT_DIR.parent
sys.path.insert(0, str(ROOT))
sys.path.insert(0, str(SCRIPT_DIR))

from config_env import setting, stack_env  # noqa: E402
from seed_dolibarr_catalog_data import CATALOG  # noqa: E402
from seeds.dolibarr.client import DolibarrClient  # noqa: E402


def stock_of(client: DolibarrClient, pid: int) -> float:
    res = client.request("GET", f"products/{pid}")
    return float(res["data"].get("stock_reel") or 0.0)


def main() -> int:
    client = DolibarrClient(setting("dolibarr_url"),
                            stack_env("DOLIBARR_API_KEY"), timeout=(5, 40))
    products = {p.get("ref"): p for p in
                client.request("GET", "products?limit=2000")["data"] or []
                if p.get("ref")}
    warehouses = client.request("GET", "warehouses")["data"] or []
    wh = next((w for w in warehouses if w.get("ref") == "LG-HAUPT"),
              warehouses[0])
    wid = int(wh["id"])
    fixed = 0
    for _scope, spec in CATALOG.items():
        for entries in spec["categories"].values():
            for ref, _label, _gross, _vat, target, _desc in entries:
                prod = products.get(ref)
                if not prod:
                    continue
                pid = int(prod["id"])
                current = stock_of(client, pid)
                delta = target - current
                if abs(delta) < 0.001:
                    continue
                payload = {"product_id": pid, "warehouse_id": wid,
                           "label": f"Bestandskorrektur {ref}"}
                if delta > 0:
                    payload.update({"qty": delta, "type": 3})
                else:
                    payload.update({"qty": delta, "type": 1})
                res = client.request("POST", "stockmovements", json=payload)
                ok = False
                for _ in range(10):
                    if abs(stock_of(client, pid) - target) < 0.001:
                        ok = True
                        break
                    time.sleep(0.3)
                if ok:
                    fixed += 1
                else:
                    print(f"FIX_FAIL {ref} delta={delta} res={res.get('error')}")
    print(f"RESET_STOCK fixed={fixed}")
    print("RESET_STOCK_DONE")
    return 0


if __name__ == "__main__":
    sys.exit(main())
