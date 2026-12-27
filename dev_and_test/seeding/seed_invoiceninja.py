"""CINEHAUS – seeding module: Invoice Ninja v5 records (Rev. 106).

~180 billing records via the Invoice Ninja API (v1, X-API-TOKEN header):
clients, products, quotes, draft/sent/paid/overdue invoices, payments and
vendor expenses aligned with Dolibarr + Nextcloud finance files. Graceful
skip when unreachable / no API token configured.
"""
from __future__ import annotations

import seed_common as C

NAME = "invoice_ninja_records"
TARGET = 180
BASE = "http://localhost:8093/api/v1"


def _api(token: str, path: str, payload: dict) -> bool:
    st, _ = C.http_json(BASE + path, "POST", payload,
                        headers={"X-API-TOKEN": token, "Accept": "application/json"})
    return 200 <= st < 300


def invoice_payload(idx: int) -> tuple[str, dict]:
    status = ["draft", "sent", "paid", "partial", "overdue"][idx % 5]
    if idx < 40:
        return "/clients", {"name": f"Billing Client {idx:02d}", "contacts": []}
    if idx < 70:
        return "/products", {"product_key": f"IN-PROD-{idx:03d}",
                             "description": f"Cinema service {idx:03d}",
                             "cost": 25.0 + idx}
    if idx < 140:
        return "/invoices", {"client_id": 1, "status_id": idx % 5,
                             "invoice_number": f"IN-2026-{idx:04d}",
                             "date": "2026-12-01", "due_date": "2026-12-31",
                             "po_number": f"INV-2026-{idx:04d}",
                             "line_items": [{"quantity": 1, "cost": 120.0 + idx}]}
    if idx < 160:
        return "/quotes", {"client_id": 1, "po_number": f"QUOTE-2026-{idx:04d}",
                           "line_items": [{"quantity": 1, "cost": 300.0}]}
    return "/expenses", {"vendor_id": 1, "amount": 55.0 + idx,
                         "public_notes": f"Vendor expense {idx:03d} "
                                         f"({status})"}


def run(dry_run: bool, state: dict) -> dict:
    mod = state["modules"].setdefault(NAME, {"next_index": 0})
    start = int(mod.get("next_index", 0))
    token = C.env_get("INVOICE_NINJA_API_TOKEN", "")
    created = skipped = 0
    for idx in range(start, TARGET):
        if dry_run or not token:
            skipped += 1
        else:
            path, payload = invoice_payload(idx)
            ok = _api(token, path, payload)
            created += 1 if ok else 0
            skipped += 0 if ok else 1
        mod["next_index"] = idx + 1
        if not dry_run and (idx + 1) % 40 == 0:
            C.save_checkpoint(state)
    return C.module_result(NAME, TARGET, created, skipped, dry_run)
