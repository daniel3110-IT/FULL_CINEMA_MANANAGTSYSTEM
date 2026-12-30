"""PPTX generation (python-pptx) — 4-slide German project kickoff deck."""
from __future__ import annotations

from datetime import datetime, timedelta
from pathlib import Path

from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.util import Inches, Pt

from .. import config
from ..domain_models import CinemaEvent, Company

INK = RGBColor(0x0B, 0x0E, 0x14)
MUTED = RGBColor(0x9A, 0xA3, 0xB5)
ACCENT = RGBColor(0xE5, 0x09, 0x14)


class PPTXGenerator:
    """Creates a 4-slide German kickoff pitch deck (Projekt-Kickoff)."""

    def __init__(self, output_dir: Path) -> None:
        self.output_dir = Path(output_dir)
        self.output_dir.mkdir(parents=True, exist_ok=True)

    def _textbox(self, slide, left, top, width, height, text, size, color,
                 bold=False):
        box = slide.shapes.add_textbox(left, top, width, height)
        frame = box.text_frame
        frame.word_wrap = True
        paragraph = frame.paragraphs[0]
        paragraph.text = text
        paragraph.font.size = Pt(size)
        paragraph.font.bold = bold
        paragraph.font.color.rgb = color
        return box

    def _bullet_slide(self, prs, title: str, bullets: list[str]):
        slide = prs.slides.add_slide(prs.slide_layouts[1])
        slide.shapes.title.text = title
        frame = slide.placeholders[1].text_frame
        frame.text = bullets[0]
        for bullet in bullets[1:]:
            frame.add_paragraph().text = bullet
        return slide

    def generate_projekt_kickoff(
        self, event: CinemaEvent, company: Company
    ) -> Path:
        """Creates the 4-slide kickoff deck for a corporate event."""
        prs = Presentation()
        prs.slide_width = Inches(13.333)
        prs.slide_height = Inches(7.5)
        event_dt = datetime.fromisoformat(event.date)

        # Slide 1 — title
        slide = prs.slides.add_slide(prs.slide_layouts[6])  # blank
        self._textbox(slide, Inches(0.7), Inches(2.2), Inches(12), Inches(1.6),
                      event.title, 40, INK, bold=True)
        self._textbox(slide, Inches(0.7), Inches(3.9), Inches(12), Inches(1.0),
                      f"Projekt-Kickoff mit {company.name}", 22, MUTED)
        self._textbox(slide, Inches(0.7), Inches(5.0), Inches(12), Inches(0.8),
                      f"{config.CINEMA_NAME} · {config.CINEMA_CITY} · "
                      f"{event_dt.strftime('%d.%m.%Y')}", 14, ACCENT)

        # Slide 2 — initial situation
        self._bullet_slide(prs, "Ausgangslage und Ziele", [
            f"Veranstaltung: {event.title}",
            f"Datum: {event_dt.strftime('%d. %B %Y')}",
            f"Ort: {config.CINEMA_NAME}, {event.hall}",
            f"Erwartete Gäste: {event.capacity} Personen",
            "Ziel: Exklusives Kinoerlebnis mit Catering und Technik",
        ])

        # Slide 3 — agenda
        self._bullet_slide(prs, "Programmablauf", [
            "18:00 Uhr — Empfang und Begrüßungssekt",
            "18:30 Uhr — Vorstellung des Veranstalters",
            "19:00 Uhr — Filmvorführung",
            "21:00 Uhr — Nachgespräch bei Getränken",
            "22:00 Uhr — Ende der Veranstaltung",
        ])

        # Slide 4 — next steps
        next_check = (event_dt - timedelta(days=21)).strftime("%d.%m.%Y")
        self._bullet_slide(prs, "Nächste Schritte", [
            f"Vertragsunterzeichnung bis {next_check}",
            "Catering-Menüauswahl bis 14 Tage vor dem Termin",
            "Technische Probe bis 7 Tage vor dem Termin",
            "Finaler Ablaufplan bis 3 Tage vor dem Termin",
            f"Veranstaltungstag: {event_dt.strftime('%d.%m.%Y')}",
        ])

        filepath = self.output_dir / f"KICKOFF-{event.id:04d}.pptx"
        prs.save(str(filepath))
        return filepath
