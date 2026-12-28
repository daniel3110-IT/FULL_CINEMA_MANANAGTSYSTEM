#!/usr/bin/env python3
"""Scenario-based company simulation for Nextcloud test data (Dev/Test only).

Builds a coherent fictional company: master data (employees, projects, customers)
linked across Word protocols, PowerPoint summaries, an Excel invoice list with
real formulas and .eml mail threads.

Usage:  python3 simulate_company.py [OUTPUT_DIR]
Deps :  pip install faker python-docx openpyxl python-pptx   (workstation only)
Doc  :  ../nextcloud-test-data.md  (Route B — company simulation)
"""
import os
import random
import sys
from email.message import EmailMessage

from docx import Document
from faker import Faker
import openpyxl
from pptx import Presentation

fake = Faker("de_DE")
base_dir = sys.argv[1] if len(sys.argv) > 1 else "./Nextcloud_Firmen_Simulation"

# --- 1. master data of the fictional company ---------------------------------
mitarbeiter = [
    {"name": fake.name(), "rolle": "Projektleitung", "mail": fake.email()}
    for _ in range(4)
]
projekte = [
    "Cloud-Migration 2026",
    "Relaunch Kundenportal",
    "Einführung ERP-System",
    "Marketing-Kampagne Q3",
]
kunden = [fake.company() for _ in range(5)]

FOLDERS = [
    "01_Vertrieb_Angebote",
    "02_Projekte_Laufend",
    "03_Buchhaltung_Umsaetze",
    "04_Kommunikation_Mails",
]
for folder in FOLDERS:
    os.makedirs(os.path.join(base_dir, folder), exist_ok=True)


def slug(name: str) -> str:
    return name.replace(" ", "_")


# --- 2. per project: Word protocol + PowerPoint + mail thread ----------------
for projekt in projekte:
    proj_folder = os.path.join(base_dir, "02_Projekte_Laufend", slug(projekt))
    os.makedirs(proj_folder, exist_ok=True)
    leiter = random.choice(mitarbeiter)
    kunde = random.choice(kunden)

    # A) Word: realistic meeting protocol
    doc = Document()
    doc.add_heading(f"Status-Protokoll: {projekt}", level=1)
    doc.add_paragraph(
        f"Kunde: {kunde}\nProjektleitung: {leiter['name']}\nDatum:"
        f" {fake.date_this_year().strftime('%d.%m.%Y')}"
    )
    doc.add_heading("1. Aktueller Stand", level=2)
    doc.add_paragraph(
        f'Das Projekt "{projekt}" für {kunde} befindet sich im Zeitplan. '
        f"Die Abstimmung mit der Fachabteilung ({fake.city()}) wurde erfolgreich"
        " abgeschlossen."
    )
    doc.add_heading("2. Nächste Schritte & Risiken", level=2)
    doc.add_paragraph(
        f"- Freigabe des Budgets durch {fake.name()} bis Ende der Woche.\n"
        f"- Technische Prüfung der Schnittstellen durch "
        f"{random.choice(mitarbeiter)['name']}.\n"
        f"- Bemerkung: {fake.sentence()}"
    )
    doc.save(os.path.join(proj_folder, f"Protokoll_{slug(projekt)}.docx"))

    # B) PowerPoint: management summary (2 slides)
    prs = Presentation()
    slide1 = prs.slides.add_slide(prs.slide_layouts[0])
    slide1.shapes.title.text = projekt
    slide1.placeholders[1].text = f"Kunde: {kunde} | Lead: {leiter['name']}"

    slide2 = prs.slides.add_slide(prs.slide_layouts[1])
    slide2.shapes.title.text = "Meilensteine & Budgetstatus"
    slide2.placeholders[1].text = (
        f"• Kickoff abgeschlossen ({kunde})\n"
        f"• Geschätztes Volumen: {random.randint(15, 120)}.000 €\n"
        f"• Verantwortlich: {leiter['name']}"
    )
    prs.save(os.path.join(proj_folder, f"Praesentation_{slug(projekt)}.pptx"))

    # C) mail thread: request + reply as .eml files
    empfaenger = random.choice([m for m in mitarbeiter if m != leiter])
    msg1 = EmailMessage()
    msg1["Subject"] = f"Rückfrage zu {projekt} ({kunde})"
    msg1["From"] = leiter["mail"]
    msg1["To"] = empfaenger["mail"]
    msg1.set_content(
        f"Hallo {empfaenger['name'].split()[0]},\n\n"
        f"kannst du mir bitte bis morgen die aktuellen Zahlen für \"{projekt}\" "
        f"schicken? Der Kunde ({kunde}) hat nach dem aktuellen Stand gefragt.\n\n"
        f"Viele Grüße\n{leiter['name']}"
    )
    with open(
        os.path.join(base_dir, "04_Kommunikation_Mails", f"01_Anfrage_{projekt[:10].strip()}.eml"),
        "wb",
    ) as fh:
        fh.write(msg1.as_bytes())

    msg2 = EmailMessage()
    msg2["Subject"] = f"AW: Rückfrage zu {projekt} ({kunde})"
    msg2["From"] = empfaenger["mail"]
    msg2["To"] = leiter["mail"]
    msg2.set_content(
        f"Hallo {leiter['name'].split()[0]},\n\n"
        f"anbei die Info: Wir liegen aktuell bei {random.randint(60, 95)}% Fertigstellung. "
        f"Die Unterlagen habe ich im Ordner \"{projekt}\" abgelegt.\n\n"
        f"Beste Grüße\n{empfaenger['name']}"
    )
    with open(
        os.path.join(base_dir, "04_Kommunikation_Mails", f"02_Antwort_{projekt[:10].strip()}.eml"),
        "wb",
    ) as fh:
        fh.write(msg2.as_bytes())

# --- 3. Excel: invoice list with real formulas -------------------------------
wb = openpyxl.Workbook()
ws = wb.active
ws.title = "Rechnungsausgang_2026"
ws.append([
    "Rechnungs-Nr.",
    "Kunde",
    "Projekt",
    "Netto (€)",
    "MwSt (19%)",
    "Brutto (€)",
    "Status",
])

for idx in range(2, 22):
    netto = round(random.uniform(1200.0, 28500.0), 2)
    ws.append([
        f"RE-2026-{1000 + idx}",
        random.choice(kunden),
        random.choice(projekte),
        netto,
        f"=D{idx}*0.19",
        f"=D{idx}+E{idx}",
        random.choice(["Bezahlt", "Offen", "In Prüfung"]),
    ])

ws.append(["GESAMT", "", "", "=SUM(D2:D21)", "=SUM(E2:E21)", "=SUM(F2:F21)", ""])
wb.save(
    os.path.join(base_dir, "03_Buchhaltung_Umsaetze", "Umsatzuebersicht_2026.xlsx")
)

print(f'Simulation erfolgreich in "{base_dir}" erstellt!')

