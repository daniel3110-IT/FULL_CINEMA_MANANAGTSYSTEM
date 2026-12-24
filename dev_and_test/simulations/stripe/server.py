#!/usr/bin/env python3
"""Stripe-Simulator (Rev. 24): fiktiver PaymentIntent-/Checkout-artiger Fluss.

Nachbildet: intent anlegen → client_secret-artige Referenz → bestätigung.
Alles FIKTIV – nie für echte Zahlungen; Karten folgen erkennbaren
Sandbox-Konventionen (siehe _common/fake_data.py).
"""

import os
import secrets
import sys

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "_common"))

from http.server import ThreadingHTTPServer  # noqa: E402
import http_base  # noqa: E402


class StripeSimulator(http_base.BasisHandler):
    DIENST = "stripe"

    def zahlung_verarbeiten(self, nutzung: dict) -> dict:
        resultat = super().zahlung_verarbeiten(nutzung | {"anbieter": "stripe"})
        if resultat.get("transaktion_id"):
            # Stil-Analogie zu stripe: pi_... mit client_secret-Referenz.
            resultat["client_secret"] = (
                f"{resultat['transaktion_id']}_secret_{secrets.token_hex(12)}"
            )
            resultat["flow"] = "payment_intent → confirm → succeeds (simuliert, sofort)"
        return resultat


if __name__ == "__main__":
    port = int(os.environ.get("SIM_PORT", "8082"))
    print(f"[cinehaus-sim:stripe] horche auf :{port}", flush=True)
    ThreadingHTTPServer(("0.0.0.0", port), StripeSimulator).serve_forever()