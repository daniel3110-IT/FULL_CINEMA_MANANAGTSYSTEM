"""Seed Invoice Ninja clients from generated German companies and B2C bookers."""
from __future__ import annotations

from generators.domain_models import B2CCustomer, Company

from .client import InvoiceNinjaClient


def _company_payload(company: Company) -> dict:
    return {
        "name": company.name,
        "address1": company.street,
        "city": company.city,
        "postal_code": company.zip_code,
        "country_id": "276",  # Germany
        "phone": company.phone,
        "email": company.email,
        "website": company.website,
        "vat_number": company.vat_id,
        "currency_id": "1",  # EUR
        "notes": f"Branche: {company.industry} | Lokale ID {company.id}",
        "contacts": [{
            "email": company.email,
            "phone": company.phone,
        }],
    }


def _b2c_payload(customer: B2CCustomer) -> dict:
    parts = customer.contact_name.split(" ", 1)
    return {
        "name": customer.company_name,
        "address1": customer.address,
        "phone": customer.phone,
        "currency_id": "1",
        "notes": f"Firmenkunde | Lokale ID {customer.id}",
        "contacts": [{
            "first_name": parts[0],
            "last_name": parts[1] if len(parts) > 1 else "",
            "email": customer.email,
            "phone": customer.phone,
        }],
    }


def seed_clients(
    client: InvoiceNinjaClient,
    companies: list[Company],
    b2c_customers: list[B2CCustomer],
) -> dict:
    """Creates clients in Invoice Ninja; returns local->ninja ID mappings."""
    clients: list[dict] = []
    id_map: dict[int, str] = {}

    for company in companies:
        result = client.create_client(_company_payload(company))
        ninja_id = client.extract_id(result["data"]) if result["ok"] else None
        clients.append({
            "local_id": company.id,
            "ninja_id": ninja_id,
            "name": company.name,
            "ok": bool(ninja_id),
            "error": result.get("error"),
        })
        if ninja_id:
            id_map[company.id] = ninja_id

    for customer in b2c_customers:
        result = client.create_client(_b2c_payload(customer))
        ninja_id = client.extract_id(result["data"]) if result["ok"] else None
        clients.append({
            "local_id": customer.id,
            "ninja_id": ninja_id,
            "name": customer.company_name,
            "ok": bool(ninja_id),
            "error": result.get("error"),
        })
        if ninja_id:
            id_map[customer.id] = ninja_id

    return {"clients": clients, "id_map": id_map}
