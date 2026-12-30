"""CINEHAUS – seeding module: Dolibarr ERP/CRM records (Rev. 106).

~220 business records via the Dolibarr REST API (:8092, DOLAPIKEY):
  - 60 B2B customers (cinema partners, B2B event clients)
  - 40 film distributor suppliers
  - 50 products (tickets, concessions, venue rental)
  - 30 event projects
  - 20 employee profiles (Rev. 30: admins are employees too)
  - 20 accounting/journal entries
Graceful skip when Dolibarr is unreachable or the API key is missing.
"""
from __future__ import annotations

import urllib.parse

import seed_common as C

NAME = "dolibarr_records"
TARGET = 220
BASE = "http://localhost:8092/api/index.php"


def _api(key: str, path: str, payload: dict) -> bool:
    st, _ = C.http_json(BASE + path, "POST", payload,
                        headers={"DOLAPIKEY": key, "Accept": "application/json"})
    return 200 <= st < 300


def run(dry_run: bool, state: dict) -> dict:
    mod = state["modules"].setdefault(NAME, {"next_index": 0})
    start = int(mod.get("next_index", 0))
    key = C.env_get("DOLIBARR_API_KEY", "")
    created = skipped = 0

    for idx in range(start, TARGET):
        if dry_run or not key:
            skipped += 1
        else:
            ok = False
            if idx < 60:
                ok = _api(key, "/thirdparties", {
                    "name": f"Cinema Partner {idx:02d} GmbH",
                    "client": 1, "code_client": f"CU{idx:04d}",
                    "email": f"partner{idx:02d}@example.com"})
            elif idx < 100:
                ok = _api(key, "/thirdparties", {
                    "name": f"Filmverleih Distributor {idx:02d} AG",
                    "fournisseur": 1, "code_fournisseur": f"SU{idx:04d}"})
            elif idx < 150:
                ok = _api(key, "/products", {
                    "label": f"Cinema Product {idx:03d}",
                    "ref": f"PROD{idx:04d}", "type": idx % 2, "price": 12.5})
            elif idx < 180:
                ok = _api(key, "/projects", {
                    "ref": f"PRJ{idx:04d}", "title": f"Cinema Event Project {idx:03d}",
                    "socid": 1, "statut": 1})
            elif idx < 200:
                ok = _api(key, "/users", {
                    "login": f"emp{idx:03d}", "lastname": f"Employee{idx:03d}",
                    "firstname": "Cinema", "employee": 1, "admin": 1 if idx == 180 else 0})
            else:
                ok = _api(key, "/accounting/misc", {
                    "label": f"Journal entry {idx:03d}", "amount": 100.0 + idx})
            created += 1 if ok else 0
            skipped += 0 if ok else 1
        mod["next_index"] = idx + 1
        if not dry_run and (idx + 1) % 50 == 0:
            C.save_checkpoint(state)
    return C.module_result(NAME, TARGET, created, skipped, dry_run)
