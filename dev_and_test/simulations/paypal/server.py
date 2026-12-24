#!/usr/bin/env python3
"""PayPal-Simulator (Rev. 24): fiktiver orders-v2-artiger Zahlungsfluss.

Fluss-Nachbildingung: create → (approve-URL wird mitgeteilt) → capture.
Für die Kinoseite reicht der合一-Endpunkt /api/zahlung; 'approve_url' ist
Doku-/Testzweck beigefügt. Alles FIKTIV – nie für echte Zahlungen.
"""

import os
import sys

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "_common"))

from http.server import ThreadingHTTPServer  # noqa: E402
import http_base  # noqa: E402


class PayPalSimulator(http_base.BasisHandler):
    DIENST = "paypal"

    def zahlung_verarbeiten(self, nutzung: dict) -> dict:
        resultat = super().zahlung_verarbeiten(nutzung | {"anbieter": "paypal"})
        if resultat.get("status") == "bestätigt":
            # Stil-Analogie zu orders-v2: Links-Array mit Approve-/Capture-Step.
            resultat["approve_url"] = (
                f"https://sandbox.example/paypal/checkout/{resultat['transaktion_id']}"
            )
            resultat["flow"] = "create → approve → capture (simuliert, sofort capture)"
        return resultat


if __name__ == "__main__":
    port = int(os.environ.get("SIM_PORT", "8081"))
    print(f"[cinehaus-sim:paypal] horche auf :{port}", flush=True)
    ThreadingHTTPServer(("0.0.0.0", port), PayPalSimulator).serve_forever()