#!/usr/bin/env python3
"""Universal adapters — push simulation_welt.json into target systems (Dev/Test only).

Adapters: universal CSV · Nextcloud folder + docx · Dolibarr REST push.
REST API credentials come from the environment — never hardcode keys.

Usage:  python3 push_to_target.py [WORLD_JSON] [OUT_DIR]
Deps :  pip install python-docx requests   (workstation only)
Doc  :  ../universal-simulation.md
"""
import csv
import json
import os
import sys

from docx import Document
import requests

WORLD_FILE = sys.argv[1] if len(sys.argv) > 1 else "simulation_welt.json"
OUT_DIR = sys.argv[2] if len(sys.argv) > 2 else "./export"
with open(WORLD_FILE, "r", encoding="utf-8") as fh:
    WORLD = json.load(fh)


# ADAPTER 1: universal CSV — works with most ERP/accounting software
# (Odoo, ERPNext, Lexoffice, sevDesk, ...)
def export_universal_csv(out_dir: str) -> None:
    os.makedirs(out_dir, exist_ok=True)
    with open(os.path.join(out_dir, "kunden_import.csv"), "w", newline="",
              encoding="utf-8") as fh:
        writer = csv.writer(fh, delimiter=";")
        writer.writerow(["Kundennummer", "Firma", "Strasse", "PLZ", "Stadt",
                         "Ansprechpartner", "Email"])
        for k in WORLD["kunden"]:
            writer.writerow([k["kunden_nr"], k["firma"], k["strasse"], k["plz"],
                             k["stadt"], k["ansprechpartner"], k["email"]])

    with open(os.path.join(out_dir, "rechnungen_import.csv"), "w", newline="",
              encoding="utf-8") as fh:
        writer = csv.writer(fh, delimiter=";")
        writer.writerow(["Rechnungsnummer", "Kundennummer", "Firma", "Datum",
                         "Position", "Menge", "Einzelpreis", "MwSt"])
        for k in WORLD["kunden"]:
            r = k["rechnung"]
            for p in r["positionen"]:
                writer.writerow([r["rechnungs_nr"], k["kunden_nr"], k["firma"],
                                 r["datum"], p["beschreibung"], p["menge"],
                                 p["einzelpreis"], p["mwst"]])
    print("Universal-CSVs erstellt (bereit für Import in beliebige Software).")


# ADAPTER 2: Nextcloud / file system — per-customer folder + Word project file
def export_nextcloud_files(out_dir: str) -> None:
    for k in WORLD["kunden"]:
        folder = os.path.join(out_dir,
                              k["firma"].replace("/", "_").replace(" ", "_"))
        os.makedirs(folder, exist_ok=True)
        doc = Document()
        doc.add_heading(f"{k['firma']} – {k['projekt']['titel']}", 0)
        doc.add_paragraph(
            f"Ansprechpartner: {k['ansprechpartner']} ({k['email']})")
        doc.add_paragraph(
            f"Rechnung: {k['rechnung']['rechnungs_nr']} vom"
            f" {k['rechnung']['datum']}")
        doc.add_paragraph(k["projekt"]["beschreibung"])
        doc.save(os.path.join(folder, f"Projektakte_{k['kunden_nr']}.docx"))
    print("Nextcloud-Ordnerstruktur mit Dateien erstellt.")


# ADAPTER 3: generic REST push — pattern for Dolibarr; adapt endpoints for
# Invoice Ninja (/api/v1/clients) or ERPNext (/api/resource/Customer)
def push_to_dolibarr(base_url: str, api_key: str) -> None:
    headers = {"DOLAPIKEY": api_key, "Content-Type": "application/json"}
    for k in WORLD["kunden"]:
        payload = {
            "name": k["firma"],
            "address": k["strasse"],
            "zip": k["plz"],
            "town": k["stadt"],
            "email": k["email"],
            "client": 1,
            "code_client": k["kunden_nr"],
        }
        res = requests.post(f"{base_url}/thirdparties", json=payload,
                            headers=headers)
        if res.status_code == 200:
            socid = res.json()
            lines = [
                {
                    "desc": p["beschreibung"],
                    "subprice": p["einzelpreis"],
                    "qty": p["menge"],
                    "tva_tx": p["mwst"],
                }
                for p in k["rechnung"]["positionen"]
            ]
            inv = requests.post(
                f"{base_url}/invoices",
                json={"socid": socid, "lines": lines},
                headers=headers,
            )
            if inv.status_code == 200:
                requests.post(
                    f"{base_url}/invoices/{inv.json()}/validate",
                    headers=headers,
                )
    print("Daten in Dolibarr eingespielt.")


def main() -> None:
    export_universal_csv(os.path.join(OUT_DIR, "csv"))
    export_nextcloud_files(os.path.join(OUT_DIR, "nextcloud"))
    # Dolibarr push stays opt-in — credentials only from the environment
    # (.env): DOLIBARR_URL + DOLIBARR_API_KEY (same names the repo's
    # scripts/seed_dolibarr_gastro.php uses).
    url = os.environ.get("DOLIBARR_URL")
    key = os.environ.get("DOLIBARR_API_KEY")
    if url and key:
        push_to_dolibarr(url, key)
    else:
        print("Dolibarr push skipped (DOLIBARR_URL / DOLIBARR_API_KEY not set).")


if __name__ == "__main__":
    main()
