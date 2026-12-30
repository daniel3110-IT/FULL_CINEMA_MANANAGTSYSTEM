"""Seed Invoice Ninja payments for ~80% of invoices (realistic cash flow)."""
from __future__ import annotations

from generators.domain_models import Invoice, Payment

from .client import InvoiceNinjaClient


def seed_payments(
    client: InvoiceNinjaClient,
    invoices: list[Invoice],
    invoice_id_map: dict[int, str],
    payments: list[Payment],
    client_id_map: dict[int, str] | None = None,
) -> dict:
    """Creates payments for invoices that have one; leaves ~20% unpaid."""
    payment_by_invoice = {p.invoice_id: p for p in payments}
    rows: list[dict] = []
    paid = 0

    for invoice in invoices:
        ninja_invoice_id = invoice_id_map.get(invoice.id)
        if not ninja_invoice_id:
            continue
        payment = payment_by_invoice.get(invoice.id)
        if payment is None:
            rows.append({
                "invoice_local_id": invoice.id,
                "invoice_ninja_id": ninja_invoice_id,
                "ok": True,
                "status": "unpaid (kept open)",
            })
            continue
        payload = {
            "amount": payment.amount,
            "date": payment.payment_date,
            "type_id": "1",
            "transaction_reference": payment.reference,
            "notes": f"Zahlungsmethode: {payment.method}",
            "invoices": [{
                "invoice_id": ninja_invoice_id,
                "amount": payment.amount,
            }],
        }
        if client_id_map is not None:
            ninja_client_id = client_id_map.get(invoice.client_id)
            if ninja_client_id:
                payload["client_id"] = ninja_client_id
        result = client.create_payment(payload)
        rows.append({
            "invoice_local_id": invoice.id,
            "invoice_ninja_id": ninja_invoice_id,
            "amount": payment.amount,
            "date": payment.payment_date,
            "method": payment.method,
            "ok": result["ok"],
            "error": result.get("error"),
        })
        if result["ok"]:
            paid += 1

    return {"payments": rows, "paid_count": paid, "total_invoices": len(invoices)}
