"""Dolibarr base configuration — EUR, German VAT rates, required modules.

Every step is best-effort: endpoint availability varies between Dolibarr
versions, so failures are recorded in the report but never abort the run.
The only hard requirement is that the API itself answers (/status).
"""
from __future__ import annotations

from .client import DolibarrClient

REQUIRED_MODULES = ("projet", "commande", "facture")
VAT_RATES = (
    ("19", 19.0, "MwSt. 19%"),
    ("7", 7.0, "MwSt. 7% (ermaessigt)"),
)


def configure_dolibarr(client: DolibarrClient) -> dict:
    """Attempts EUR / VAT / module setup; returns a per-step report."""
    steps: list[dict] = []

    status = client.status()
    steps.append({
        "step": "status",
        "ok": status["ok"],
        "detail": str(status.get("data"))[:120] if status["ok"] else status["error"],
    })

    company = client.request("GET", "setup/company")
    steps.append({
        "step": "company_info",
        "ok": company["ok"],
        "detail": str(company.get("data"))[:120] if company["ok"] else company["error"],
    })

    # German VAT rates: 19% standard, 7% reduced (culture / cinema tickets)
    for code, rate, label in VAT_RATES:
        res = client.request("POST", "setup/taxes", json={
            "code": code,
            "rate": rate,
            "label": label,
            "note": "seeded by cinema test-data pipeline",
        })
        steps.append({
            "step": f"vat_rate_{code}",
            "ok": res["ok"],
            "detail": res.get("error") or "created",
        })

    # Required modules (internal Dolibarr module names)
    for module in REQUIRED_MODULES:
        res = client.request("PUT", f"setup/modules/{module}", json={"value": 1})
        steps.append({
            "step": f"module_{module}",
            "ok": res["ok"],
            "detail": res.get("error") or "enabled",
        })

    hard_ok = bool(steps[0]["ok"])
    return {
        "configured": hard_ok,
        "steps": steps,
        "soft_failures": [s["step"] for s in steps if not s["ok"]],
    }
