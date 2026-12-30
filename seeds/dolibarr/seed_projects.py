"""Seed cinema events as Dolibarr projects and invoices."""
from __future__ import annotations

from generators.domain_models import CinemaEvent, Invoice

from .client import DolibarrClient


def seed_projects(
    client: DolibarrClient,
    events: list[CinemaEvent],
    invoices: list[Invoice],
    thirdparty_map: dict[int, int],
) -> dict:
    """Creates projects (EVT-xxxx) and invoices (RE-2026-xxxx) in Dolibarr."""
    projects: list[dict] = []
    for event in events:
        payload = {
            "ref": f"EVT-{event.id}",
            "title": event.title,
            "description": event.description,
            "date_start": client.to_epoch(event.date),
            "statut": 1,
        }
        result = client.create_project(payload)
        project_id = client.extract_id(result["data"]) if result["ok"] else None
        projects.append({
            "local_id": event.id,
            "dolibarr_id": project_id,
            "title": event.title,
            "ok": bool(project_id),
            "error": result.get("error"),
        })

    invoice_rows: list[dict] = []
    for invoice in invoices:
        socid = thirdparty_map.get(invoice.client_id)
        if not socid:
            invoice_rows.append({
                "local_id": invoice.id,
                "dolibarr_id": None,
                "ref": invoice.invoice_number,
                "ok": False,
                "error": "no thirdparty mapping (B2C client)",
            })
            continue
        payload = {
            "socid": socid,
            "ref": invoice.invoice_number,
            "date": client.to_epoch(invoice.issue_date),
            "date_lim_reglement": client.to_epoch(invoice.due_date),
            "note_public": (
                f"Rechnung aus dem CINEHAUS Testdatensatz "
                f"(Event-ID {invoice.event_id})"
            ),
            "lines": [
                {
                    "desc": line.description,
                    "qty": line.quantity,
                    "subprice": line.unit_price,
                    "tva_tx": round(line.vat_rate * 100, 2),
                    "product_type": 1,
                }
                for line in invoice.lines
            ],
        }
        result = client.create_invoice(payload)
        inv_id = client.extract_id(result["data"]) if result["ok"] else None
        invoice_rows.append({
            "local_id": invoice.id,
            "dolibarr_id": inv_id,
            "ref": invoice.invoice_number,
            "total_gross": invoice.total_gross,
            "ok": bool(inv_id),
            "error": result.get("error"),
        })

    return {"projects": projects, "invoices": invoice_rows}
