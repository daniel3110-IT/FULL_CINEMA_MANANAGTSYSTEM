"""Seed German B2B partners (third parties) and contacts into Dolibarr."""
from __future__ import annotations

from generators.domain_models import Company, Contact

from .client import DolibarrClient


def _thirdparty_payload(company: Company) -> dict:
    return {
        "name": company.name,
        "email": company.email,
        "phone": company.phone,
        "address": company.street,
        "zip": company.zip_code,
        "town": company.city,
        "country_code": "DE",
        "url": company.website,
        "tva_intra": company.vat_id,
        "client": 1 if company.is_customer else 0,
        "fournisseur": 1 if company.is_supplier else 0,
        "note_private": (
            f"Seeded local ID {company.id} | Branche: {company.industry}"
        ),
    }


def seed_partners(
    client: DolibarrClient,
    companies: list[Company],
    contacts: list[Contact],
) -> dict:
    """Creates third parties + contacts; returns local->dolibarr ID mappings."""
    thirdparties: list[dict] = []
    id_map: dict[int, int] = {}

    for company in companies:
        result = client.create_thirdparty(_thirdparty_payload(company))
        dolibarr_id = client.extract_id(result["data"]) if result["ok"] else None
        thirdparties.append({
            "local_id": company.id,
            "dolibarr_id": dolibarr_id,
            "name": company.name,
            "ok": bool(dolibarr_id),
            "error": result.get("error"),
        })
        if dolibarr_id:
            id_map[company.id] = int(dolibarr_id)

    seeded_contacts: list[dict] = []
    for contact in contacts:
        tp_id = id_map.get(contact.company_id)
        if not tp_id:
            continue
        payload = {
            "socid": tp_id,
            "fk_soc": tp_id,
            "lastname": contact.last_name,
            "firstname": contact.first_name,
            "email": contact.email,
            "phone_mobile": contact.mobile,
            "phone_pro": contact.phone,
            "job": contact.position,
            "note_private": f"Seeded local contact ID {contact.id}",
        }
        result = client.create_contact(payload)
        cid = client.extract_id(result["data"]) if result["ok"] else None
        seeded_contacts.append({
            "local_id": contact.id,
            "dolibarr_id": cid,
            "name": contact.full_name,
            "company_local_id": contact.company_id,
            "ok": bool(cid),
            "error": result.get("error"),
        })

    return {
        "thirdparties": thirdparties,
        "contacts": seeded_contacts,
        "id_map": id_map,
    }
