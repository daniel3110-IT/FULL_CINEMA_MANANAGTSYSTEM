"""Seed Invoice Ninja invoices with German 19% / 7% VAT line items."""
from __future__ import annotations

from generators import config
from generators.domain_models import Invoice

from .client import InvoiceNinjaClient


def _invoice_payload(invoice: Invoice, ninja_client_id: str) -> dict:
    line_items = []
    for line in invoice.lines:
        rate = round(line.vat_rate * 100, 2)
        line_items.append({
            "product_key": line.description[:24],
            "notes": line.description,
            "quantity": line.quantity,
            "cost": line.unit_price,
            "tax_name1": f"MwSt. {round(line.vat_rate * 100)}%",
            "tax_rate1": rate,
        })
    return {
        "client_id": ninja_client_id,
        "number": invoice.invoice_number,
        "date": invoice.issue_date,
        "due_date": invoice.due_date,
        "currency_id": "1",  # EUR
        "line_items": line_items,
        "terms": (
            f"Zahlbar innerhalb von 30 Tagen netto. IBAN: {config.CINEMA_IBAN}"
        ),
        "footer": (
            f"{config.CINEMA_NAME} · {config.CINEMA_STREET} · "
            f"{config.CINEMA_ZIP} {config.CINEMA_CITY} · "
            f"USt-IdNr.: {config.CINEMA_VAT_ID}"
        ),
    }


def seed_invoices(
    client: InvoiceNinjaClient,
    invoices: list[Invoice],
    client_id_map: dict[int, str],
) -> dict:
    """Creates invoices; returns local->ninja ID mappings for payments."""
    rows: list[dict] = []
    id_map: dict[int, str] = {}
    for invoice in invoices:
        ninja_client_id = client_id_map.get(invoice.client_id)
        if not ninja_client_id:
            rows.append({
                "local_id": invoice.id,
                "number": invoice.invoice_number,
                "ok": False,
                "error": "no client mapping",
            })
            continue
        payload = _invoice_payload(invoice, ninja_client_id)
        result = client.create_invoice(payload)
        ninja_id = client.extract_id(result["data"]) if result["ok"] else None
        rows.append({
            "local_id": invoice.id,
            "ninja_id": ninja_id,
            "number": invoice.invoice_number,
            "total_gross": invoice.total_gross,
            "ok": bool(ninja_id),
            "error": result.get("error"),
        })
        if ninja_id:
            id_map[invoice.id] = ninja_id
    return {"invoices": rows, "id_map": id_map}
