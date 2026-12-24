#!/usr/bin/env python3
"""
CINEHAUS Simulatoren – gemeinsame HTTP-Basis (Rev. 24).

Stdlib-only. Stellt den Basis-Handler für alle Bezahlsimulator-Container bereit:
  GET  /api/health    → {"status":"ok","dienst":...}
  GET  /api/fake_data → generierte Fake-Daten (fake_data.py)
  POST /api/zahlung   → {"betrag","waehrung"[,"anbieter","karte"]} → Zahlungsresultat

Dienst-eigene server.py-Dateien erben von BasisHandler und können
zahlung_verarbeiten() überschreiben (z. B. PayPal-Approve-Flow,
Stripe-Checkout-Session-Details).
"""

from __future__ import annotations

import json
import os
import random
import sys
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from fake_data import fake_datensatz, erzeuge_transaktion_id  # noqa: E402

PORT = int(os.environ.get("SIM_PORT", "8080"))


class BasisHandler(BaseHTTPRequestHandler):
    """Gemeinsamer Request-Router für die Bezahlsimulatoren."""

    DIENST = "basis"          # von den kindklassen zu überschreiben
    SERVER_SIGNATUR = "cinehaus-sim"

    # ------------------------------------------------------------------ Helfer
    def _json(self, code: int, daten: dict) -> None:
        inhalt = json.dumps(daten, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(inhalt)))
        self.send_header("Access-Control-Allow-Origin", "*")
        self.end_headers()
        self.wfile.write(inhalt)

    def log_message(self, fmt, *args):  # kompakteres Logging ins Container-Log
        sys.stderr.write(f"[{self.SERVER_SIGNATUR}:{self.DIENST}] {fmt % args}\n")

    # ------------------------------------------------------- Zahlungsverarbeitung
    def zahlung_verarbeiten(self, nutzung: dict) -> dict:
        """Standard-Verhalten: Betrag prüfen, Szenario-Wurf nach Karten-Auswahl.

        Überschreibbar pro Dienst (Aufruf super() für Grundlogik).
        """
        try:
            betrag = float(nutzung.get("betrag", 0))
        except (TypeError, ValueError):
            return {"transaktion_id": None, "status": "fehlgeschlagen", "grund": "Ungültiger Betrag"}
        if betrag <= 0 or betrag > 10000:
            return {"transaktion_id": None, "status": "fehlgeschlagen", "grund": "Betrag außerhalb 0–10000"}

        karte = str(nutzung.get("karte", "")).replace(" ", "")
        if karte and not karte.isdigit():
            return {"transaktion_id": None, "status": "fehlgeschlagen", "grund": "Kartennummer ungültig"}

        # Ohne Karte: Zufallsentscheidung mit realistischer Erfolgsquote.
        erfolg = random.random() < 0.9 if not karte else True
        grund = None
        if karte == "4000000000000002" or karte.endswith("0002"):
            erfolg, grund = False, "Guthaben nicht ausreichend (Szenario-Karte)"
        elif not erfolg:
            grund = "Zufälliges Fehlszenario (Simulation)"

        resultat = {
            "transaktion_id": erzeuge_transaktion_id(self.DIENST),
            "status": "bestätigt" if erfolg else "fehlgeschlagen",
            "betrag": round(betrag, 2),
            "waehrung": str(nutzung.get("waehrung", "EUR")),
            "anbieter": str(nutzung.get("anbieter", self.DIENST)),
        }
        if grund:
            resultat["grund"] = grund
        return resultat

    # ------------------------------------------------------------------ Routing
    def do_GET(self):  # noqa: N802
        pfad = self.path.split("?", 1)[0]
        if pfad == "/api/health":
            self._json(200, {"status": "ok", "dienst": self.DIENST})
        elif pfad == "/api/fake_data":
            self._json(200, fake_datensatz(self.DIENST))
        else:
            self._json(404, {"fehler": "Unbekannter Pfad", "code": 404})

    def do_POST(self):  # noqa: N802
        pfad = self.path.split("?", 1)[0]
        laenge = int(self.headers.get("Content-Length", "0"))
        roh = self.rfile.read(laenge) if laenge else b"{}"
        try:
            nutzung = json.loads(roh.decode("utf-8") or "{}")
        except json.JSONDecodeError:
            self._json(400, {"fehler": "Ungültiges JSON", "code": 400})
            return
        if pfad == "/api/zahlung":
            self._json(200, self.zahlung_verarbeiten(nutzung))
        else:
            self._json(404, {"fehler": "Unbekannter Pfad", "code": 404})

    def do_OPTIONS(self):  # CORS-Preflight für Tests aus dem Browser
        self.send_response(204)
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Access-Control-Allow-Methods", "GET, POST, OPTIONS")
        self.send_header("Access-Control-Allow-Headers", "Content-Type")
        self.end_headers()


def main() -> None:
    """Fallback-Einstieg (direkt `python http_base.py`); normale Nutzung: server.py je Dienst."""
    dienst = os.environ.get("SIM_DIENST", "basis")

    class DynHandler(BasisHandler):
        DIENST = dienst

    port = int(os.environ.get("SIM_PORT", "8080"))
    server = ThreadingHTTPServer(("0.0.0.0", port), DynHandler)
    print(f"[{DynHandler.SERVER_SIGNATUR}:{dienst}] horche auf :{port}", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()