#!/usr/bin/env python3
"""Quick random test files for Nextcloud (Dev/Test only).

Creates per loop iteration: 1 Word report, 1 Excel sheet, 1 PowerPoint deck,
1 .eml mail + 5 text-format test files — JSON, YAML, Markdown, TXT and CSV
with German random content (Faker de_DE).

Usage:  python3 generate_testfiles.py [OUTPUT_DIR] [COUNT]
Deps :  pip install faker python-docx openpyxl python-pptx   (workstation only)
Doc  :  ../nextcloud-test-data.md  (Route A — random variant)
"""
import csv
import json
import os
import sys
from email.message import EmailMessage

from docx import Document
from faker import Faker
import openpyxl
from pptx import Presentation

fake = Faker("de_DE")
output_dir = sys.argv[1] if len(sys.argv) > 1 else "./nextcloud_testdaten"
count = int(sys.argv[2]) if len(sys.argv) > 2 else 10
os.makedirs(output_dir, exist_ok=True)


def make_docx(index: int) -> None:
    doc = Document()
    doc.add_heading(f"Projektbericht: {fake.catch_phrase()}", 0)
    doc.add_paragraph(
        f"Autor: {fake.name()} | Firma: {fake.company()} | Datum: {fake.date()}"
    )
    doc.add_paragraph(fake.text(max_nb_chars=800))
    doc.save(os.path.join(output_dir, f"Bericht_{index}_{fake.last_name()}.docx"))


def make_xlsx(index: int) -> None:
    wb = openpyxl.Workbook()
    ws = wb.active
    ws.title = "Umsatzdaten"
    ws.append(["Kunde", "Stadt", "Umsatz (€)", "Datum"])
    for _ in range(15):
        ws.append([
            fake.company(),
            fake.city(),
            round(fake.pyfloat(left_digits=4, right_digits=2, positive=True), 2),
            str(fake.date_this_year()),
        ])
    wb.save(os.path.join(output_dir, f"Finanzen_{index}.xlsx"))


def make_pptx(index: int) -> None:
    prs = Presentation()
    slide = prs.slides.add_slide(prs.slide_layouts[0])
    slide.shapes.title.text = f"Präsentation: {fake.bs()}"
    slide.placeholders[1].text = f"Vorgestellt von {fake.name()}"
    prs.save(os.path.join(output_dir, f"Pitch_{index}.pptx"))


def make_eml(index: int) -> None:
    msg = EmailMessage()
    msg["Subject"] = f"Anfrage: {fake.catch_phrase()}"
    msg["From"] = fake.email()
    msg["To"] = "test@beispiel.de"
    msg.set_content(fake.text(max_nb_chars=400))
    with open(os.path.join(output_dir, f"Mail_{index}.eml"), "wb") as fh:
        fh.write(msg.as_bytes())


def make_json(index: int) -> None:
    data = {
        "id": f"KD-{index:03d}",
        "firma": fake.company(),
        "ansprechpartner": fake.name(),
        "email": fake.company_email(),
        "stadt": fake.city(),
        "umsatz_eur": round(fake.pyfloat(left_digits=4, right_digits=2, positive=True), 2),
        "datum": str(fake.date_this_year()),
    }
    with open(os.path.join(output_dir, f"Daten_{index}.json"), "w",
              encoding="utf-8") as fh:
        json.dump(data, fh, ensure_ascii=False, indent=2)


def make_yaml(index: int) -> None:
    lines = [
        f'id: "KD-{index:03d}"',
        f'firma: "{fake.company()}"',
        f'ansprechpartner: "{fake.name()}"',
        f'email: "{fake.company_email()}"',
        f'stadt: "{fake.city()}"',
        f'datum: "{fake.date_this_year()}"',
        "aktiv: true",
    ]
    with open(os.path.join(output_dir, f"Konfig_{index}.yaml"), "w",
              encoding="utf-8") as fh:
        fh.write("\n".join(lines) + "\n")


def make_md(index: int) -> None:
    text = (
        f"# Notiz {index}: {fake.catch_phrase()}\n\n"
        f"- **Autor:** {fake.name()}\n"
        f"- **Datum:** {fake.date_this_year()}\n\n"
        f"{fake.paragraph(nb_sentences=4)}\n"
    )
    with open(os.path.join(output_dir, f"Notiz_{index}.md"), "w",
              encoding="utf-8") as fh:
        fh.write(text)


def make_txt(index: int) -> None:
    with open(os.path.join(output_dir, f"Protokoll_{index}.txt"), "w",
              encoding="utf-8") as fh:
        fh.write(fake.text(max_nb_chars=500))


def make_csv(index: int) -> None:
    with open(os.path.join(output_dir, f"Liste_{index}.csv"), "w", newline="",
              encoding="utf-8") as fh:
        writer = csv.writer(fh, delimiter=";")
        writer.writerow(["Nr", "Firma", "Stadt", "Betrag"])
        for n in range(1, 8):
            writer.writerow([
                n, fake.company(), fake.city(),
                round(fake.pyfloat(left_digits=3, right_digits=2, positive=True), 2),
            ])


def main() -> None:
    for i in range(1, count + 1):
        make_docx(i)
        make_xlsx(i)
        make_pptx(i)
        make_eml(i)
        make_json(i)
        make_yaml(i)
        make_md(i)
        make_txt(i)
        make_csv(i)
    print(f"Testdaten erfolgreich erstellt: {output_dir} ({count} x 9 files)")


if __name__ == "__main__":
    main()
