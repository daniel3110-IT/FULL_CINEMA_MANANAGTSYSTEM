"""Chehaus branding assets: VectorCraft icons/mascots, PhotoCraft layouts,
PDFCraft templates (all German, brand colors #0b0e14/#e50914/#f5c518)."""
from __future__ import annotations

from pathlib import Path

from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import getSampleStyleSheet
from reportlab.platypus import Paragraph, SimpleDocTemplate, Spacer

ICON_COLORS = {
    "Marketing": "#e50914", "Events": "#f5c518", "Technik": "#1f9bd1",
    "Verwaltung": "#8e44ad", "Gastronomie": "#2ea36b", "Bar": "#d35400",
    "Snacks": "#c0392b", "Shop": "#16a085",
}

ICON_SHAPES = {
    "Marketing": '<polygon points="40,52 70,40 70,88 40,76" fill="#fff"/>'
                 '<rect x="78" y="44" width="10" height="40" rx="3" fill="#fff"/>',
    "Events": '<rect x="38" y="38" width="84" height="68" rx="8" fill="#fff"/>'
              '<rect x="38" y="38" width="84" height="18" rx="8" fill="#0b0e14"/>'
              '<circle cx="58" cy="72" r="7" fill="#0b0e14"/>'
              '<circle cx="80" cy="72" r="7" fill="#0b0e14"/>',
    "Technik": '<rect x="40" y="52" width="80" height="40" rx="6" fill="#fff"/>'
               '<circle cx="60" cy="72" r="9" fill="#0b0e14"/>'
               '<circle cx="100" cy="72" r="9" fill="#0b0e14"/>',
    "Verwaltung": '<path d="M38 48 h36 l10 12 h38 v44 h-84 z" fill="#fff"/>',
    "Gastronomie": '<rect x="46" y="36" width="8" height="60" rx="4" fill="#fff"/>'
                   '<circle cx="90" cy="60" r="20" fill="#fff"/>'
                   '<circle cx="90" cy="60" r="10" fill="#0b0e14"/>',
    "Bar": '<polygon points="44,36 96,36 78,64 78,92 92,92 92,100 48,100 '
           '48,92 66,92 66,64" fill="#fff"/>',
    "Snacks": '<rect x="44" y="50" width="52" height="46" rx="6" fill="#fff"/>'
              '<circle cx="58" cy="40" r="10" fill="#fff"/>'
              '<circle cx="76" cy="34" r="9" fill="#fff"/>',
    "Shop": '<rect x="42" y="54" width="76" height="44" rx="6" fill="#fff"/>'
            '<path d="M56 54 q24 -26 48 0" stroke="#fff" stroke-width="6" '
            'fill="none"/>',
}

MASCOT_POSES = {
    "Basis": '<circle cx="80" cy="100" r="22" fill="#fff" opacity="0.9"/>',
    "Winken": '<path d="M112 84 q22 -12 18 -34" stroke="#fff" stroke-width="8" '
              'fill="none" stroke-linecap="round"/>',
    "Popcorn": '<circle cx="52" cy="40" r="12" fill="#f5c518"/>'
               '<circle cx="72" cy="30" r="12" fill="#f5c518"/>'
               '<circle cx="92" cy="36" r="12" fill="#f5c518"/>',
    "Feiern": '<circle cx="40" cy="30" r="5" fill="#f5c518"/>'
              '<circle cx="120" cy="34" r="5" fill="#e50914"/>',
}

LAYOUTS = {
    "Social_Media_Banner": (1000, 500,
                            "Sondervorstellung – Jetzt Tickets sichern"),
    "Menue_Board": (800, 1200,
                    "CINEHAUS Speisekarte – Gastronomie · Bar · Snacks"),
    "Event_Header": (1440, 400,
                     "Filmpremiere im CINEHAUS – Einladung"),
    "Plakat_A2": (600, 850,
                  "Sommeropenair – Klassiker unter Sternen"),
}

PDF_VORLAGEN = {
    "Briefkopf_Vorlage.pdf": (
        "CINEHAUS – Briefkopf",
        ["CINEHAUS, Große Bergstraße 242, 22767 Hamburg",
         "info@cinehaus.de · +49 40 123 456 78 · www.cinehaus.de"]),
    "Event_Flyer_Vorlage.pdf": (
        "Filmpremiere im CINEHAUS",
        ["Datum: 20.03.2026 · Einlass 18:30 Uhr",
         "Saal 1 (IMAX) · Karten an der Kinokasse"]),
    "Checkliste_Vorlage.pdf": (
        "Veranstaltungs-Checkliste",
        ["Saal vorbereiten", "Technik prüfen", "Catering bereitstellen",
         "Einlass organisieren"]),
    "Gastro_Speisekarte_Vorlage.pdf": (
        "CINEHAUS Speisekarte",
        ["Chehaus Burger Menü – 13,90 €", "Flammkuchen Elsässer Art – 11,50 €",
         "Popcorn Süß Groß – 5,90 €"]),
}


def write_icons(root: Path) -> int:
    folder = root / "01_Chehaus_Branding" / "VectorCraft_Icons"
    folder.mkdir(parents=True, exist_ok=True)
    for name, shape in ICON_SHAPES.items():
        svg = (
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 144">'
            f'<title>CINEHAUS Symbol {name}</title>'
            f'<rect x="8" y="8" width="144" height="128" rx="20" '
            f'fill="{ICON_COLORS[name]}"/>'
            '<circle cx="80" cy="72" r="50" fill="#0b0e14" opacity="0.28"/>'
            f'{shape}</svg>')
        (folder / f"Symbol_{name}.svg").write_text(svg, encoding="utf-8")
    return len(ICON_SHAPES)


def write_mascots(root: Path) -> int:
    folder = root / "01_Chehaus_Branding" / "VectorCraft_Maskottchen"
    folder.mkdir(parents=True, exist_ok=True)
    for pose, extra in MASCOT_POSES.items():
        svg = (
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 160">'
            f'<title>Chehaus Maskottchen – {pose}</title>'
            '<rect x="44" y="64" width="72" height="72" rx="10" fill="#e50914"/>'
            '<path d="M44 78 l72 -14 v14 z" fill="#f5f8fa" opacity="0.85"/>'
            '<text x="80" y="112" text-anchor="middle" font-family="Arial" '
            'font-size="20" font-weight="bold" fill="#fff">C</text>'
            f'{extra}</svg>')
        (folder / f"Maskottchen_{pose}.svg").write_text(svg, encoding="utf-8")
    return len(MASCOT_POSES)


def write_layouts(root: Path) -> int:
    folder = root / "01_Chehaus_Branding" / "PhotoCraft_Layouts"
    folder.mkdir(parents=True, exist_ok=True)
    for name, (w, h, headline) in LAYOUTS.items():
        size = max(26, w // 22)
        svg = (
            f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}">'
            f'<title>{headline}</title>'
            f'<rect width="{w}" height="{h}" fill="#0b0e14"/>'
            f'<rect x="24" y="24" width="10" height="{h - 48}" rx="5" '
            'fill="#e50914"/>'
            f'<text x="56" y="{h // 2}" font-family="Arial, sans-serif" '
            f'font-size="{size}" font-weight="bold" fill="#eef1f8">'
            f'{headline}</text>'
            f'<text x="56" y="{h // 2 + size + 16}" font-family="Arial" '
            f'font-size="{max(18, w // 40)}" fill="#9aa3b5">'
            'CINEHAUS · Hamburg-Altona</text>'
            f'<circle cx="{w - 90}" cy="90" r="40" fill="none" '
            'stroke="#f5c518" stroke-width="10"/></svg>')
        (folder / f"{name}.svg").write_text(svg, encoding="utf-8")
    return len(LAYOUTS)


def write_pdf_vorlagen(root: Path) -> int:
    folder = root / "01_Chehaus_Branding" / "PDFCraft_Vorlagen"
    folder.mkdir(parents=True, exist_ok=True)
    styles = getSampleStyleSheet()
    for filename, (title, lines) in PDF_VORLAGEN.items():
        doc = SimpleDocTemplate(str(folder / filename), pagesize=A4)
        story = [Paragraph(f"<b>{title}</b>", styles["Heading1"]),
                 Spacer(1, 10)]
        for line in lines:
            story.append(Paragraph(line, styles["Normal"]))
            story.append(Spacer(1, 4))
        doc.build(story)
    return len(PDF_VORLAGEN)


def build_branding(root: Path) -> int:
    return (write_icons(root) + write_mascots(root)
            + write_layouts(root) + write_pdf_vorlagen(root))
