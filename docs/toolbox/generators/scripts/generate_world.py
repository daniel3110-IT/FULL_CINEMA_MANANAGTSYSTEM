#!/usr/bin/env python3
"""Universal simulation data core (Dev/Test only).

Generates ONE consistent fictional company world (service catalogue, customers,
projects, invoices with line items) as simulation_welt.json — independent of any
target software. Target adapters consume the JSON afterwards.

Usage:  python3 generate_world.py [NUM_CLIENTS] [OUT_FILE]
Deps :  pip install faker   (workstation only)
Doc  :  ../universal-simulation.md
"""
import json
import random
import sys

from faker import Faker

fake = Faker("de_DE")


def create_simulation_world(num_clients: int = 5) -> dict:
    world = {"kunden": [], "produkte": []}

    # 1. product / service catalogue
    leistungen = [
        ("IT-Systemberatung", 145.00),
        ("Cloud-Server Setup", 890.00),
        ("Wartungspauschale Monat", 320.00),
        ("Individuelle Schnittstellen-Entwicklung", 160.00),
        ("Schulung & Workshop", 1100.00),
    ]
    for name, preis in leistungen:
        world["produkte"].append({
            "sku": f"ART-{random.randint(1000, 9999)}",
            "name": name,
            "preis_netto": preis,
            "mwst": 19.0,
        })

    # 2. customers incl. project and invoice
    for i in range(1, num_clients + 1):
        firma = fake.company()
        projekt_name = f"Projekt {fake.bs().capitalize()}"

        pos_liste = []
        for prod in random.sample(world["produkte"], k=random.randint(1, 3)):
            menge = random.randint(1, 8)
            pos_liste.append({
                "sku": prod["sku"],
                "beschreibung": prod["name"],
                "menge": menge,
                "einzelpreis": prod["preis_netto"],
                "mwst": prod["mwst"],
                "gesamt_netto": round(menge * prod["preis_netto"], 2),
            })

        kunde_obj = {
            "kunden_nr": f"KD-{202600 + i}",
            "firma": firma,
            "strasse": fake.street_address(),
            "plz": fake.postcode(),
            "stadt": fake.city(),
            "land": "DE",
            "ansprechpartner": fake.name(),
            "email": fake.company_email(),
            "projekt": {
                "titel": projekt_name,
                "status": random.choice(["In Arbeit", "Abgeschlossen", "Planung"]),
                "beschreibung": fake.text(max_nb_chars=350),
            },
            "rechnung": {
                "rechnungs_nr": f"RE-2026-{5000 + i}",
                "datum": str(fake.date_this_year()),
                "status": random.choice(["Bezahlt", "Offen"]),
                "positionen": pos_liste,
            },
        }
        world["kunden"].append(kunde_obj)

    return world


def main() -> None:
    num = int(sys.argv[1]) if len(sys.argv) > 1 else 8
    out = sys.argv[2] if len(sys.argv) > 2 else "simulation_welt.json"
    world = create_simulation_world(num)
    with open(out, "w", encoding="utf-8") as fh:
        json.dump(world, fh, ensure_ascii=False, indent=2)
    print(f"Universelle Simulationswelt in '{out}' gespeichert!")


if __name__ == "__main__":
    main()
