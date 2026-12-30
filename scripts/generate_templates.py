#!/usr/bin/env python3
"""Generate Chehaus branding assets + 80 German department files.

Output root: ../00_AI_PROJECT_TEMPLATES
  01_Chehaus_Branding/{VectorCraft_Icons,VectorCraft_Maskottchen,
                      PhotoCraft_Layouts,PDFCraft_Vorlagen}
  02_Nextcloud_Abteilungen/{Marketing,Events,Technik,Verwaltung} (20 files each)
"""
from __future__ import annotations

import shutil
import sys
import unicodedata
from pathlib import Path

from docx import Document
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill
from pptx import Presentation
from pptx.util import Inches, Pt
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import getSampleStyleSheet
from reportlab.platypus import Paragraph, SimpleDocTemplate, Spacer

PROJECT_ROOT = Path(__file__).resolve().parent.parent
TEMPLATES_ROOT = Path(
    __import__("os").environ.get(
        "CINEMA_TEMPLATES_ROOT", PROJECT_ROOT.parent / "00_AI_PROJECT_TEMPLATES")
)

HEADER_FILL = PatternFill(start_color="0b0e14", end_color="0b0e14",
                          fill_type="solid")

ICON_COLORS = {
    "Marketing": "#e50914", "Events": "#f5c518", "Technik": "#1f9bd1",
    "Verwaltung": "#8e44ad", "Gastronomie": "#2ea36b", "Bar": "#d35400",
    "Snacks": "#c0392b", "Shop": "#16a085",
}

ICON_SHAPES = {
    "Marketing": '<polygon points="40,52 70,40 70,88 40,76" fill="#fff"/>'
                 '<rect x="78" y="44" width="10" height="40" rx="3" fill="#fff"/>'
                 '<path d="M92 52 q14 12 0 24" stroke="#fff" stroke-width="4" '
                 'fill="none"/>',
    "Events": '<rect x="38" y="38" width="84" height="68" rx="8" fill="#fff"/>'
              '<rect x="38" y="38" width="84" height="18" rx="8" fill="#0b0e14"/>'
              '<circle cx="58" cy="72" r="7" fill="#0b0e14"/>'
              '<circle cx="80" cy="72" r="7" fill="#0b0e14"/>'
              '<circle cx="102" cy="72" r="7" fill="#0b0e14"/>',
    "Technik": '<rect x="40" y="52" width="80" height="40" rx="6" fill="#fff"/>'
               '<circle cx="60" cy="72" r="9" fill="#0b0e14"/>'
               '<circle cx="100" cy="72" r="9" fill="#0b0e14"/>'
               '<rect x="74" y="40" width="12" height="16" fill="#fff"/>',
    "Verwaltung": '<path d="M38 48 h36 l10 12 h38 v44 h-84 z" fill="#fff"/>'
                  '<rect x="38" y="60" width="84" height="8" fill="#0b0e14"/>',
    "Gastronomie": '<rect x="46" y="36" width="8" height="60" rx="4" fill="#fff"/>'
                   '<rect x="46" y="36" width="20" height="18" rx="4" fill="#fff"/>'
                   '<circle cx="90" cy="60" r="20" fill="#fff"/>'
                   '<circle cx="90" cy="60" r="10" fill="#0b0e14"/>',
    "Bar": '<polygon points="44,36 96,36 78,64 78,92 92,92 92,100 48,100 '
           '48,92 66,92 66,64" fill="#fff"/>',
    "Snacks": '<rect x="44" y="50" width="52" height="46" rx="6" fill="#fff"/>'
              '<circle cx="58" cy="40" r="10" fill="#fff"/>'
              '<circle cx="76" cy="34" r="9" fill="#fff"/>'
              '<circle cx="92" cy="44" r="8" fill="#fff"/>',
    "Shop": '<rect x="42" y="54" width="76" height="44" rx="6" fill="#fff"/>'
            '<path d="M56 54 q24 -26 48 0" stroke="#fff" stroke-width="6" '
            'fill="none"/>',
}

DEPARTMENT_FILES = {
    "Marketing": [
        "docx Marketingstrategie_2026.docx",
        "docx Social_Media_Konzept.docx",
        "docx Presseverteiler_Pflege.docx",
        "docx Kampagnenplan_Fruehjahr.docx",
        "xlsx Marketingbudget_2026.xlsx",
        "xlsx Social_Media_Kalender_Q1.xlsx",
        "xlsx Reichweiten_Tracking.xlsx",
        "xlsx Newsletter_Kennzahlen.xlsx",
        "pptx Kampagnen_Pitch_Fruehjahr.pptx",
        "pptx Jahresrueckblick_Marketing.pptx",
        "pptx Social_Media_Workshop.pptx",
        "pptx Marken_Update_Praesentation.pptx",
        "pdf Pressemitteilung_Filmpremiere.pdf",
        "pdf Flyer_Sommerprogramm_Entwurf.pdf",
        "pdf Sponsoring_Angebot.pdf",
        "pdf Kooperationsvereinbarung_Kinopartner.pdf",
        "txt Social_Media_Redaktionsplan.txt",
        "txt Pressetexte_Archiv.txt",
        "txt Hashtag_Katalog.txt",
        "txt Newsletter_Textentwuerfe.txt",
    ],
    "Events": [
        "docx Veranstaltungskonzept_Sommeropenair.docx",
        "docx Ablaufplan_Premiere_Altona.docx",
        "docx Briefing_Moderation.docx",
        "docx Nachbereitung_Filmreihe.docx",
        "xlsx Veranstaltungskalender_2026.xlsx",
        "xlsx Ticketing_Uebersicht.xlsx",
        "xlsx Gaesteliste_Corporate_Events.xlsx",
        "xlsx Budget_Open_Air.xlsx",
        "pptx Kickoff_Sommeropenair.pptx",
        "pptx Eventpraesentation_Kundenabend.pptx",
        "pptx Sicherheitsbriefing_Grossevents.pptx",
        "pptx Sponsoren_Praesentation.pptx",
        "pdf Einladung_Filmpremiere.pdf",
        "pdf Saalplan_Bestuhlung.pdf",
        "pdf Event_Checkliste_Spieltag.pdf",
        "pdf Buehnenprogramm_Flyer.pdf",
        "txt Moderationsnotizen.txt",
        "txt Protokollnotizen_Eventteam.txt",
        "txt Catering_Wuensche_Events.txt",
        "txt Gaestebetreuung_Leitfaden.txt",
    ],
    "Technik": [
        "docx Technisches_Konzept_Saal1.docx",
        "docx Wartungshandbuch_Projektoren.docx",
        "docx Einweisung_Tonanlage.docx",
        "docx Notfallplan_Technik.docx",
        "xlsx Wartungsplan_2026.xlsx",
        "xlsx Geraeteinventar_Technik.xlsx",
        "xlsx Schichtplan_Technik.xlsx",
        "xlsx Ersatzteilliste_Lager.xlsx",
        "pptx Technik_Schulung_Projektion.pptx",
        "pptx Umbau_Saal2_Praesentation.pptx",
        "pptx Digital_Signage_Konzept.pptx",
        "pptx Sicherheit_Technik_Briefing.pptx",
        "pdf Schaltplan_Tonverkabelung.pdf",
        "pdf Pruefprotokoll_Notlicht.pdf",
        "pdf Anleitung_Projektor_Reset.pdf",
        "pdf Technischer_Steckbrief_IMAX.pdf",
        "txt Technik_Logbuch.txt",
        "txt Fehlerberichte_Archiv.txt",
        "txt Wartungshinweise_Kurz.txt",
        "txt Ansprechpartner_Dienstleister.txt",
    ],
    "Verwaltung": [
        "docx Dienstvereinbarung_Notizen.docx",
        "docx Handbuch_Kassenabrechnung.docx",
        "docx Urlaubsregelung_Zusammenfassung.docx",
        "docx Datenschutz_Leitfaden.docx",
        "xlsx Dienstplan_Januar_2026.xlsx",
        "xlsx Personalkosten_Uebersicht.xlsx",
        "xlsx Reisekosten_2026.xlsx",
        "xlsx Inventar_Buero.xlsx",
        "pptx Onboarding_Neue_Mitarbeitende.pptx",
        "pptx Jahresabschluss_Zahlen.pptx",
        "pptx Schulung_Datenschutz.pptx",
        "pptx Betriebsversammlung_Jahresrueckblick.pptx",
        "pdf Monatsbericht_Januar_2026.pdf",
        "pdf Kassenbericht_Woche05.pdf",
        "pdf Mietvertrag_Auszug.pdf",
        "pdf Versicherung_Uebersicht.pdf",
        "txt Telefonliste_Intern.txt",
        "txt Rundmail_Vorlagen.txt",
        "txt Sitzungsnotizen_Verwaltung.txt",
        "txt Ablage_Leitfaden.txt",
    ],
}

XLSX_ROWS = [
    ("Planung", 1, 1250.00, "offen"),
    ("Umsetzung", 2, 860.00, "läuft"),
    ("Kontrolle", 1, 240.00, "erledigt"),
    ("Sonstiges", 3, 120.00, "offen"),
]


def write_txt(path: Path, title: str, dept: str) -> None:
    path.write_text(
        f"{title}\n{'=' * 60}\n\n"
        f"CINEHAUS Kinobetrieb – Abteilung {dept}\n"
        "Stand: 12.02.2026 · Verantwortlich: Abteilungsleitung\n\n"
        "1. Ziel und Umfang\n"
        f"   Dieses Dokument fasst den aktuellen Arbeitsstand zum Thema "
        f"„{title}“ zusammen.\n\n"
        "2. Nächste Schritte\n"
        "   - Abstimmung im Team (KW 8)\n"
        "   - Freigabe durch die Geschäftsführung\n"
        "   - Umsetzung und Erfolgskontrolle\n",
        encoding="utf-8",
    )


def write_docx(path: Path, title: str, dept: str) -> None:
    doc = Document()
    doc.add_heading(title, 0)
    doc.add_paragraph(f"CINEHAUS – Abteilung {dept} · Stand: 12.02.2026")
    doc.add_heading("1. Ausgangslage", level=1)
    doc.add_paragraph(
        f"Das Dokument „{title}“ beschreibt die Planung, Umsetzung und "
        "Erfolgskontrolle für den Kinobetrieb der CINEHAUS in Hamburg-Altona."
    )
    doc.add_heading("2. Maßnahmen", level=1)
    for bullet in ("Bestandsaufnahme und Priorisierung",
                   "Ressourcen- und Budgetplanung",
                   "Umsetzung mit klaren Zwischenzielen",
                   "Erfolgskontrolle und Bericht an die Leitung"):
        doc.add_paragraph("• " + bullet)
    doc.add_heading("3. Verantwortlichkeiten", level=1)
    doc.add_paragraph(
        "Abteilungsleitung, Teamleitung und Geschäftsführung (Freigabe).")
    doc.save(str(path))


def write_xlsx(path: Path, title: str, dept: str) -> None:
    wb = Workbook()
    ws = wb.active
    ws.title = "Übersicht"
    ws["A1"] = title
    ws["A1"].font = Font(bold=True, size=14)
    ws["A2"] = f"CINEHAUS – Abteilung {dept}"
    headers = ["Position", "Menge", "Betrag (EUR)", "Status"]
    for col, header in enumerate(headers, start=1):
        cell = ws.cell(row=3, column=col, value=header)
        cell.font = Font(bold=True, color="FFFFFF")
        cell.fill = HEADER_FILL
    for row, (a, b, c, d) in enumerate(XLSX_ROWS, start=4):
        ws.cell(row=row, column=1, value=a)
        ws.cell(row=row, column=2, value=b)
        ws.cell(row=row, column=3, value=c)
        ws.cell(row=row, column=4, value=d)
    ws.cell(row=8, column=1, value="Summe")
    ws.cell(row=8, column=3, value="=SUM(C4:C7)")
    wb.save(str(path))


def write_pptx(path: Path, title: str, dept: str) -> None:
    prs = Presentation()
    slide = prs.slides.add_slide(prs.slide_layouts[0])
    slide.shapes.title.text = title
    slide.placeholders[1].text = f"CINEHAUS – Abteilung {dept}"
    agenda = prs.slides.add_slide(prs.slide_layouts[1])
    agenda.shapes.title.text = "Agenda"
    frame = agenda.placeholders[1].text_frame
    frame.text = "Ausgangslage"
    for item in ("Maßnahmen 2026", "Zeitplan und Meilensteine",
                 "Aufgabenverteilung"):
        frame.add_paragraph().text = item
    nxt = prs.slides.add_slide(prs.slide_layouts[1])
    nxt.shapes.title.text = "Nächste Schritte"
    frame3 = nxt.placeholders[1].text_frame
    frame3.text = "Abstimmung KW 8"
    for item in ("Freigabe durch die Geschäftsführung",
                 "Umsetzungsstart KW 10"):
        frame3.add_paragraph().text = item
    prs.save(str(path))


def write_pdf(path: Path, title: str, dept: str) -> None:
    styles = getSampleStyleSheet()
    doc = SimpleDocTemplate(str(path), pagesize=A4)
    story = [
        Paragraph(f"<b>{title}</b>", styles["Heading1"]),
        Paragraph(f"CINEHAUS – Abteilung {dept} · Stand: 12.02.2026",
                  styles["Normal"]),
        Spacer(1, 12),
        Paragraph("Dieses Dokument beschreibt den aktuellen Arbeitsstand "
                  "für den Kinobetrieb der CINEHAUS in Hamburg-Altona.",
                  styles["Normal"]),
        Spacer(1, 8),
    ]
    for bullet in ("Bestandsaufnahme und Zielsetzung",
                   "Maßnahmenplanung mit Terminen",
                   "Verantwortlichkeiten und Freigaben",
                   "Erfolgskontrolle und Berichtswesen"):
        story.append(Paragraph("• " + bullet, styles["Normal"]))
    doc.build(story)


WRITERS = {"docx": write_docx, "xlsx": write_xlsx, "pptx": write_pptx,
           "pdf": write_pdf, "txt": write_txt}


def _kebab(name: str) -> str:
    """app/media/marketing/README.md: kebab-case only, no spaces/umlauts."""
    stem, _dot, ext = name.rpartition(".")
    base = unicodedata.normalize("NFKD", stem).encode(
        "ascii", "ignore").decode()
    base = base.lower().replace("_", "-").replace(" ", "-")
    return f"{base}.{ext.lower()}"


def deploy_branding_copies(root: Path) -> int:
    """Deploy the 20 branding templates to app/media/marketing/branding_template.

    (Branding lives ONLY in app/media/marketing/branding_template — there is
    deliberately no copy in dev_and_test/tes_seed.)
    """
    src = root / "01_Chehaus_Branding"
    target = PROJECT_ROOT / "app" / "media" / "marketing" / "branding_template"
    count = 0
    for path in sorted(src.rglob("*")):
        if not path.is_file():
            continue
        dest = target / path.parent.name / _kebab(path.name)
        dest.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(path, dest)
        count += 1
    return count


def main() -> int:
    from generate_templates_branding import build_branding

    root = TEMPLATES_ROOT
    root.mkdir(parents=True, exist_ok=True)
    branding = build_branding(root)
    base = root / "02_Nextcloud_Abteilungen"
    created = 0
    for dept, entries in DEPARTMENT_FILES.items():
        folder = base / dept
        folder.mkdir(parents=True, exist_ok=True)
        for entry in entries:
            fmt, name = entry.split(" ", 1)
            title = name.rsplit(".", 1)[0].replace("_", " ")
            WRITERS[fmt](folder / name, title, dept)
            created += 1
    print(f"BRANDING_FILES {branding}")
    print(f"DEPARTMENT_FILES {created}")
    app_count = deploy_branding_copies(root)
    print(f"BRANDING_DEPLOYED app={app_count}")
    print("GENERATE_TEMPLATES_DONE")
    return 0


if __name__ == "__main__":
    sys.exit(main())
