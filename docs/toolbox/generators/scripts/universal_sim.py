#!/usr/bin/env python3
"""All-in-one universal project simulation (Dev/Test only).

One command builds a complete digital universe for a project profile:
SQLite DB + SQL dump · NoSQL JSON/NDJSON · PNG icons · invoice PDFs + XRechnung
XMLs · Word contracts + Excel overview + .eml mails · per-customer JSON/YAML/
Markdown files — plus an optional local FastAPI REST server (--serve).

Usage:  python universal_sim.py --projekt saas|shop|klinik --anzahl 5 [--serve]
Deps :  pip install faker pillow reportlab python-docx openpyxl fastapi uvicorn
Doc  :  ../universal-all-in-one.md
"""
import argparse
from email.message import EmailMessage
import json
import os
import random
import sqlite3

from docx import Document
from faker import Faker
from fastapi import FastAPI
from fastapi.staticfiles import StaticFiles
import openpyxl
from PIL import Image, ImageDraw
from reportlab.lib.pagesizes import A4
from reportlab.pdfgen import canvas
import uvicorn

fake = Faker("de_DE")

# PROJECT PROFILES — adapt freely per software project
PROFILE = {
    "saas": {
        "titel": "B2B Cloud & SaaS Software",
        "leistungen": [
            "Enterprise Cloud-Lizenz",
            "API-Flatrate Pro",
            "Dedicated Server Setup",
            "24/7 SLA Support",
        ],
        "preis_min_max": (150.0, 3200.0),
    },
    "shop": {
        "titel": "E-Commerce & Hardware-Handel",
        "leistungen": [
            "Workstation Pro i9",
            "34 Zoll Curved Monitor",
            "Mechanische Tastatur",
            "Dockingstation Thunderbolt",
        ],
        "preis_min_max": (79.0, 2490.0),
    },
    "klinik": {
        "titel": "Gesundheitswesen & Praxis-Software",
        "leistungen": [
            "Diagnostik-Paket Basis",
            "Laboranalyse Komplett",
            "Telemedizin-Beratung",
            "Vorsorge-Checkup",
        ],
        "preis_min_max": (65.0, 950.0),
    },
}


def build_universe(profil_name: str = "saas", anzahl: int = 5):
    profil = PROFILE.get(profil_name, PROFILE["saas"])
    out_dir = f"./sim_{profil_name}"
    for d in ["sql", "nosql", "bilder", "rechnungen", "dokumente", "formate"]:
        os.makedirs(os.path.join(out_dir, d), exist_ok=True)

    universe = {"profil": profil["titel"], "datensaetze": []}

    # SQLite live DB + SQL dump header
    db_file = os.path.join(out_dir, "sql", "app.sqlite")
    if os.path.exists(db_file):
        os.remove(db_file)
    conn = sqlite3.connect(db_file)
    cur = conn.cursor()
    cur.execute("CREATE TABLE kunden (id TEXT PRIMARY KEY, firma TEXT, stadt TEXT,"
                " email TEXT, icon_url TEXT)")
    cur.execute("CREATE TABLE rechnungen (re_nr TEXT PRIMARY KEY, kunden_id TEXT,"
                " leistung TEXT, netto REAL, brutto REAL, pdf_url TEXT,"
                " xml_url TEXT)")
    sql_lines = [
        "CREATE TABLE kunden (id VARCHAR(20) PRIMARY KEY, firma VARCHAR(255),"
        " stadt VARCHAR(100), email VARCHAR(255), icon_url VARCHAR(255));",
        "CREATE TABLE rechnungen (re_nr VARCHAR(30) PRIMARY KEY, kunden_id"
        " VARCHAR(20), leistung VARCHAR(255), netto DECIMAL(10,2), brutto"
        " DECIMAL(10,2), pdf_url VARCHAR(255), xml_url VARCHAR(255));",
    ]

    # Excel overview sheet
    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "Gesamtuebersicht"
    ws.append(["Kunden-ID", "Firma", "Stadt", "Rechnung", "Leistung",
               "Netto (€)", "Brutto (€)"])

    for i in range(1, anzahl + 1):
        kd_id = f"KD-{profil_name.upper()}-{100 + i}"
        re_nr = f"RE-2026-{1000 + i}"
        firma = fake.company()
        stadt = fake.city()
        strasse = fake.street_address()
        plz = fake.postcode()
        email = fake.company_email()
        datum = str(fake.date_this_year())
        leistung = random.choice(profil["leistungen"])
        netto = round(random.uniform(*profil["preis_min_max"]), 2)
        mwst = round(netto * 0.19, 2)
        brutto = round(netto + mwst, 2)

        # 1. icon / image (PNG)
        icon_rel = f"bilder/{kd_id}.png"
        icon_abs = os.path.join(out_dir, icon_rel)
        farbe = (random.randint(35, 180), random.randint(60, 190),
                 random.randint(90, 220))
        img = Image.new("RGB", (256, 256), color=farbe)
        draw = ImageDraw.Draw(img)
        draw.rounded_rectangle((20, 20, 236, 236), radius=30, outline="white",
                               width=5)
        kuerzel = "".join([w[0] for w in firma.split()[:2]]).upper()
        draw.text((95, 115), f"{kuerzel}\n{kd_id}", fill="white")
        img.save(icon_abs)

        # 2. invoice PDF + XRechnung-style XML
        pdf_rel = f"rechnungen/{re_nr}.pdf"
        pdf_abs = os.path.join(out_dir, pdf_rel)
        c = canvas.Canvas(pdf_abs, pagesize=A4)
        w, h = A4
        c.drawImage(icon_abs, w - 115, h - 115, width=60, height=60)
        c.setFont("Helvetica-Bold", 16)
        c.drawString(50, h - 70, f"RECHNUNG {re_nr}")
        c.setFont("Helvetica", 10)
        c.drawString(50, h - 90, f"Projekt: {profil['titel']} | Datum: {datum}")
        c.drawString(50, h - 125, f"{firma} | {strasse}, {plz} {stadt}")
        c.line(50, h - 140, w - 50, h - 140)
        c.drawString(50, h - 170, f"Position 1: {leistung}")
        c.drawString(50, h - 195, f"Netto: {netto:.2f} EUR  |  MwSt (19%):"
                    f" {mwst:.2f} EUR")
        c.setFont("Helvetica-Bold", 12)
        c.drawString(50, h - 220, f"Rechnungsbetrag Brutto: {brutto:.2f} EUR")
        c.save()

        xml_rel = f"rechnungen/{re_nr}.xml"
        xml_content = f"""<?xml version="1.0" encoding="UTF-8"?>
<Invoice>
  <ID>{re_nr}</ID>
  <IssueDate>{datum}</IssueDate>
  <Customer><ID>{kd_id}</ID><Name>{firma}</Name><City>{stadt}</City></Customer>
  <Item><Description>{leistung}</Description><NetAmount>{netto:.2f}</NetAmount><TaxAmount>{mwst:.2f}</TaxAmount><GrossAmount>{brutto:.2f}</GrossAmount></Item>
</Invoice>"""
        with open(os.path.join(out_dir, xml_rel), "w", encoding="utf-8") as xf:
            xf.write(xml_content)

        # 3. local documents: Word contract + .eml mail per customer
        kd_folder = os.path.join(out_dir, "dokumente",
                                 firma.replace("/", "_").replace(" ", "_"))
        os.makedirs(kd_folder, exist_ok=True)

        doc = Document()
        doc.add_heading(f"Leistungsvereinbarung – {firma}", 0)
        doc.add_paragraph(
            f"Kundennummer: {kd_id}\nAnschrift: {strasse}, {plz} {stadt}\n"
            f"Datum: {datum}"
        )
        doc.add_paragraph(
            f"Gegenstand des Vertrags ist die Leistung '{leistung}' zum"
            f" vereinbarten Netto-Gesamtpreis von {netto:.2f} EUR"
            f" ({brutto:.2f} EUR brutto)."
        )
        doc.save(os.path.join(kd_folder, f"Vertrag_{re_nr}.docx"))

        msg = EmailMessage()
        msg["Subject"] = f"Ihre Rechnung {re_nr} – {leistung}"
        msg["From"] = "buchhaltung@beispiel-system.de"
        msg["To"] = email
        msg.set_content(
            f"Sehr geehrte Damen und Herren von {firma},\n\nanbei erhalten Sie"
            f" Ihre Rechnung {re_nr} über {brutto:.2f} EUR.\n\nMit"
            " freundlichen Grüßen\nIhr Team"
        )
        with open(os.path.join(kd_folder, f"Mail_{re_nr}.eml"), "wb") as mf:
            mf.write(msg.as_bytes())

        # 3b. extra text formats per customer: JSON · YAML · Markdown
        fmt_dir = os.path.join(out_dir, "formate")
        kd_data = {
            "kunden_id": kd_id, "firma": firma, "strasse": strasse,
            "plz": plz, "stadt": stadt, "email": email,
            "rechnung": re_nr, "leistung": leistung,
            "netto": netto, "brutto": brutto,
        }
        with open(os.path.join(fmt_dir, f"{kd_id}.json"), "w",
                  encoding="utf-8") as jf:
            json.dump(kd_data, jf, ensure_ascii=False, indent=2)
        yaml_text = "\n".join(
            f"{k}: {json.dumps(v, ensure_ascii=False)}"
            for k, v in kd_data.items()
        )
        with open(os.path.join(fmt_dir, f"{kd_id}.yaml"), "w",
                  encoding="utf-8") as yf:
            yf.write(yaml_text + "\n")
        md_text = (
            f"# Kunde {kd_id} — {firma}\n\n"
            f"- **Adresse:** {strasse}, {plz} {stadt}\n"
            f"- **E-Mail:** {email}\n"
            f"- **Rechnung:** {re_nr} — {leistung}\n"
            f"- **Netto / Brutto:** {netto:.2f} / {brutto:.2f} EUR\n"
        )
        with open(os.path.join(fmt_dir, f"{kd_id}.md"), "w",
                  encoding="utf-8") as mdf:
            mdf.write(md_text)

        ws.append([kd_id, firma, stadt, re_nr, leistung, netto, brutto])

        # 4. SQL (live + dump) and NoSQL universe entry
        cur.execute("INSERT INTO kunden VALUES (?, ?, ?, ?, ?)",
                    (kd_id, firma, stadt, email, f"/{icon_rel}"))
        cur.execute("INSERT INTO rechnungen VALUES (?, ?, ?, ?, ?, ?, ?)",
                    (re_nr, kd_id, leistung, netto, brutto, f"/{pdf_rel}",
                     f"/{xml_rel}"))

        firma_sql = firma.replace("'", "''")
        sql_lines.append(
            f"INSERT INTO kunden VALUES ('{kd_id}', '{firma_sql}', '{stadt}',"
            f" '{email}', '/{icon_rel}');"
        )
        sql_lines.append(
            f"INSERT INTO rechnungen VALUES ('{re_nr}', '{kd_id}',"
            f" '{leistung}', {netto}, {brutto}, '/{pdf_rel}', '/{xml_rel}');"
        )

        universe["datensaetze"].append({
            "kunden_id": kd_id,
            "firma": firma,
            "adresse": {"strasse": strasse, "plz": plz, "stadt": stadt},
            "email": email,
            "icon_url": f"/{icon_rel}",
            "rechnung": {
                "re_nr": re_nr,
                "datum": datum,
                "leistung": leistung,
                "netto": netto,
                "brutto": brutto,
                "pdf_url": f"/{pdf_rel}",
                "xml_url": f"/{xml_rel}",
            },
        })

    conn.commit()
    conn.close()
    wb.save(os.path.join(out_dir, "dokumente", "Uebersicht_Alle_Kunden.xlsx"))

    with open(os.path.join(out_dir, "sql", "dump.sql"), "w",
              encoding="utf-8") as f:
        f.write("\n".join(sql_lines))
    with open(os.path.join(out_dir, "nosql", "data.json"), "w",
              encoding="utf-8") as f:
        json.dump(universe, f, ensure_ascii=False, indent=2)
    with open(os.path.join(out_dir, "nosql", "stream.ndjson"), "w",
              encoding="utf-8") as f:
        for row in universe["datensaetze"]:
            f.write(json.dumps(row, ensure_ascii=False) + "\n")

    print(f"Universum '{profil_name}' erfolgreich unter '{out_dir}' erzeugt!")
    return out_dir, universe


def start_local_webserver(out_dir, universe, port=8080):
    """Local HTTP + REST API server (loopback only) for own frontends."""
    app = FastAPI(title="Universal Projekt-Simulation Server")
    # Serve generated images, invoices, XMLs and documents directly
    app.mount("/bilder", StaticFiles(directory=os.path.join(out_dir, "bilder")),
              name="bilder")
    app.mount("/rechnungen",
              StaticFiles(directory=os.path.join(out_dir, "rechnungen")),
              name="rechnungen")
    app.mount("/dokumente",
              StaticFiles(directory=os.path.join(out_dir, "dokumente")),
              name="dokumente")

    @app.get("/api/all")
    def get_all():
        return universe

    @app.get("/api/kunden")
    def get_kunden():
        return [
            {
                "id": d["kunden_id"],
                "firma": d["firma"],
                "icon_url": d["icon_url"],
            }
            for d in universe["datensaetze"]
        ]

    print(f"Lokaler Webserver & API läuft auf: http://localhost:{port}/api/all")
    uvicorn.run(app, host="127.0.0.1", port=port)


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--projekt", default="saas",
                        help="Profil: saas, shop, klinik")
    parser.add_argument("--anzahl", type=int, default=5,
                        help="Anzahl der Datensätze")
    parser.add_argument("--serve", action="store_true",
                        help="Startet danach direkt den lokalen Webserver")
    args = parser.parse_args()

    folder, data = build_universe(args.projekt, args.anzahl)
    if args.serve:
        start_local_webserver(folder, data)


if __name__ == "__main__":
    main()


