#!/usr/bin/env python3
"""Kreditkarten-Simulator (Rev. 24): fiktiver Authorize-/Capture-Fluss.

Bilden den Teil ab, was ein Gateway für Karten (Mastercard, Debit/Visa …)
macht: Authorisierung + Capture in einem Schritt, inkl. Luhn-Plausibilität
der übermittelten Nummer und definierter Ablehnungs-Szenariokarten.
Alles FIKTIV – nie für echte Zahlungen.
"""

import os
import sys

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "_common"))

from http.server import ThreadingHTTPServer  # noqa: E402
import http_base  # noqa: E402
from fake_data import luhn_pruefziffer  # noqa: E402


class KreditkarteSimulator(http_base.BasisHandler):
    DIENST = "credit_card"

    def zahlung_verarbeiten(self, nutzung: dict) -> dict:
        karte = str(nutzung.get("karte", "")).replace(" ", "")
        if karte and len(karte) >= 13:
            # Luhn-Check der übermittelten Nummer (Akzeptanz wie echtes Gateway).
            erwartete_pz = luhn_pruefziffer(karte[:-1])
            if karte[-1] != erwartete_pz:
                return {
                    "transaktion_id": None, "status": "fehlgeschlagen",
                    "grund": "Kartennummer ungültig (Luhn-Prüfsumme)", "anbieter": "kreditkarte",
                }
        resultat = super().zahlung_verarbeiten(nutzung | {"anbieter": "gateway_kreditkarte"})
        if resultat.get("status") == "bestätigt":
            resultat["flow"] = "authorize → capture (simuliert, sofort)"
        return resultat


if __name__ == "__main__":
    port = int(os.environ.get("SIM_PORT", "8083"))
    print(f"[cinehaus-sim:credit_card] horche auf :{port}", flush=True)
    ThreadingHTTPServer(("0.0.0.0", port), KreditkarteSimulator).serve_forever()