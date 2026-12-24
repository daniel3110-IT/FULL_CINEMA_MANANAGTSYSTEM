#!/usr/bin/env python3
"""
CINEHAUS Simulatoren – gemeinsame Fake-Daten (Rev. 24).

Reines Python-Stdlib, keine externen Abhängigkeiten. Erzeugt beim Start eines
Simulator-Containers die fiktiven Testdaten:

- Kreditkarten: Luhn-konforme Nummern nach erkennbaren Sandbox-Konventionen
  (Vorbilder: offizielle Stripe/PayPal-Testkarten), inkl. bewusst scheiternder
  Karten für Fehlgeschlagen-Szenarien.
- PayPal-artige Sandbox-Konten (Käufer/Händler) mit .example-Domains.
- Transaktions-/Auftrags-IDs im Stil der jeweiligen Dienste.

WICHTIG: Alles ist FIKTIV und nur für lokale Simulationen gedacht.
Die erzeugten Zugangsdaten werden ausschließlich in test_credentials.md
(gitignored) abgelegt – niemals im Repository.
"""

from __future__ import annotations

import hashlib
import random
import secrets
import time
from typing import Any

# Konstanten, damit Läufe reproduzierbar prüfbar bleiben (Seed optional per Env).
KARTEN_MARKEN = ["Visa", "Mastercard", "Amex", "Debit (Girocard)"]


def luhn_pruefziffer(nummer_ohne_pruefung: str) -> str:
    """Luhn-Algorithmus (ISO/IEC 7812): Prüfziffer einer Kartennummer."""
    ziffern = [int(z) for z in reversed(nummer_ohne_pruefung)]
    summe = 0
    for i, z in enumerate(ziffern):
        if i % 2 == 1:
            z *= 2
            if z > 9:
                z -= 9
        summe += z
    return str((10 - summe % 10) % 10)


def karten_nummer(bin_vorne: str, laenge: int = 16) -> str:
    """Kartennummer mit gegebenem BIN-Bereich + Zufall, mit gültiger Luhn-Prüfziffer."""
    restlaenge = laenge - len(bin_vorne) - 1
    kern = bin_vorne + "".join(secrets.choice("0123456789") for _ in range(restlaenge))
    return kern + luhn_pruefziffer(kern)


def erzeuge_karten(anzahl: int = 12) -> list[dict[str, Any]]:
    """Fake-Kartendatensätze; einige sind bewusst 'fehlgeschlagen' (Szenario-Tests).

    Fest codierte Präfixe folgen bekannten Sandbox-Konventionen:
      4242…      → Zahlung erfolgreich (Stripe-Testkarten-Vorbild)
      4000…0002  → Guthaben nicht ausreichend (Szenario-Vorbild)
      5555…/37xx → Amex-Testbereiche (Vorbild)
    """
    fixpraefixe = [
        ("424242", 16, True),    # Erfolg
        ("555555", 16, True),    # Erfolg (Amex-Bereich)
        ("371234", 15, True),    # Erfolg (Amex 15-stellig)
        ("400000", 16, False),   # Ablehnung: Guthaben nicht ausreichend
        ("410000", 16, False),   # Ablehnung: Betrugsverdacht-Szenario
    ]
    karten: list[dict[str, Any]] = []
    for i in range(anzahl):
        prae, laenge, erfolg = fixpraefixe[i % len(fixpraefixe)]
        nummer = karten_nummer(prae, laenge)
        marke = "Amex" if len(nummer) == 15 or nummer.startswith(("51", "52", "53", "54", "55")) else \
            ("Mastercard" if nummer.startswith("5") else "Visa")
        karten.append({
            "nummer": " ".join(nummer[j:j + 4] for j in range(0, len(nummer), 4)),
            "marke": marke,
            "ablauf": f"{random.randint(1, 12):02d}/{random.randint(27, 34)}",
            "pruefcode": f"{secrets.randbelow(10000):04d}",
            "inhaber": secrets.choice(["Max Mustermann", "Erika Beispiel", "Jonas Kino", "Lisa Ley"]) ,
            "szenario": "ok" if erfolg else "fehlgeschlagen",
        })
    return karten


def erzeuge_paypal_konten() -> list[dict[str, Any]]:
    """Sandbox-artige Konten ( rein fiktiv, .example-Domains wie in Doku-Beispielen)."""
    id_stempel = secrets.token_hex(6).upper()
    return [
        {"rolle": "käufer", "konto": f"buyer-sandbox-{id_stempel.lower()}@sandbox.example",
         "Kennwort": "Simulation_Nur_Lokal!24", "saldo_eur": round(random.uniform(50, 500), 2)},
        {"rolle": "händler", "konto": f"merchant-cinehaus-{id_stempel.lower()}@sandbox.example",
         "Kennwort": "Simulation_Nur_Lokal!24", "saldo_eur": 0.0},
    ]


def erzeuge_transaktion_id(dienst: str) -> str:
    """Txn-ID im Stilverwandtern Stil des jeweiligen Dienstes (fiktiv)."""
    stempel = format(int(time.time()), "x")
    zufall = hashlib.sha1(secrets.token_bytes(16)).hexdigest()[:10].upper()
    prefix = {"paypal": "PAYID-", "stripe": "pi_", "credit_card": "AUTH-"}.get(dienst, "SIM-")
    return f"{prefix}{dienst[:2].upper()}-{stempel}{zufall}"


def fake_datensatz(dienst: str) -> dict[str, Any]:
    """Vollständiger Datensatz für GET /api/fake_data je Simulator-Dienst."""
    daten: dict[str, Any] = {
        "dienst": dienst,
        "hinweis": "FIKTIVE Simulationsdaten – nur lokal, nie für echte Zahlungen.",
        "erzeugt": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
    }
    if dienst in ("paypal", "stripe", "credit_card"):
        daten["karten"] = erzeuge_karten()
    if dienst == "paypal":
        daten["konten"] = erzeuge_paypal_konten()
    daten["beispiel_transaktionen"] = [erzeuge_transaktion_id(dienst) for _ in range(5)]
    return daten


if __name__ == "__main__":
    # Selbsttest/Ausgabe: python fake_data.py <dienst>
    import json
    import sys

    dienst = sys.argv[1] if len(sys.argv) > 1 else "stripe"
    print(json.dumps(fake_datensatz(dienst), indent=2, ensure_ascii=False))