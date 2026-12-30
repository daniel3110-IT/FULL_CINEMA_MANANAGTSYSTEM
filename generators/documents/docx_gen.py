"""DOCX generation (python-docx) — German concepts, contracts, minutes."""
from __future__ import annotations

from datetime import datetime, timedelta
from pathlib import Path

from docx import Document

from .. import config
from ..domain_models import CinemaEvent, Company, Contact


class DOCXGenerator:
    """Creates German .docx business documents."""

    def __init__(self, output_dir: Path) -> None:
        self.output_dir = Path(output_dir)
        self.output_dir.mkdir(parents=True, exist_ok=True)

    def _save(self, doc: Document, filename: str) -> Path:
        filepath = self.output_dir / filename
        doc.save(str(filepath))
        return filepath

    # ------------------------------------------------------- concept paper
    def generate_veranstaltungskonzept(
        self, event: CinemaEvent, contact: Contact
    ) -> Path:
        """Event concept (Veranstaltungskonzept) for a booked event."""
        doc = Document()
        event_dt = datetime.fromisoformat(event.date)
        doc.add_heading("Veranstaltungskonzept", 0)
        doc.add_paragraph(f"{config.CINEMA_NAME} — {event.title}")
        doc.add_paragraph(f"Erstellt am: {datetime.now().strftime('%d.%m.%Y')}")
        doc.add_paragraph(
            f"Ansprechpartner: {contact.salutation} {contact.full_name} "
            f"({contact.position})"
        )
        doc.add_page_break()

        doc.add_heading("1. Ausgangslage und Zielsetzung", level=1)
        doc.add_paragraph(
            f"Im Rahmen der Veranstaltung „{event.title}“ am "
            f"{event_dt.strftime('%d. %B %Y')} im {event.hall} soll ein "
            "maßgeschneidertes Kinoerlebnis geschaffen werden. Ziel ist es, durch "
            "die exklusive Nutzung des Saals eine einzigartige Atmosphäre für die "
            "Gäste zu schaffen."
        )

        doc.add_heading("2. Veranstaltungsrahmen", level=1)
        table = doc.add_table(rows=5, cols=2)
        table.style = "Table Grid"
        rows = [
            ("Veranstaltung:", event.title),
            ("Datum:", event_dt.strftime("%d.%m.%Y")),
            ("Saal:", event.hall),
            ("Kapazität:", f"{event.capacity} Personen"),
            ("Eintrittspreis:", f"{event.ticket_price:.2f} EUR"),
        ]
        for i, (label, value) in enumerate(rows):
            table.rows[i].cells[0].text = label
            table.rows[i].cells[1].text = value

        doc.add_heading("3. Programmablauf", level=1)
        doc.add_paragraph("18:00 Uhr — Empfang und Begrüßungssekt")
        doc.add_paragraph("18:30 Uhr — Vorstellung des Veranstalters")
        doc.add_paragraph("19:00 Uhr — Filmvorführung")
        doc.add_paragraph("21:00 Uhr — Nachgespräch bei Getränken und Snacks")

        doc.add_heading("4. Catering-Konzept", level=1)
        doc.add_paragraph(
            "Das Catering wird durch unseren Partner durchgeführt. Folgende "
            "Optionen stehen zur Verfügung:\n"
            "• Begrüßungsgetränke (Sekt, Softdrinks)\n"
            "• Film-Snacks (Popcorn, Nachos, Getränke)\n"
            "• Nach dem Film: Buffet mit regionalen Spezialitäten"
        )

        doc.add_heading("5. Technische Ausstattung", level=1)
        doc.add_paragraph("• 4K-Projektion mit Dolby Atmos")
        doc.add_paragraph("• WLAN für Gäste")
        doc.add_paragraph("• Mikrofonanlage für Ansprachen")
        doc.add_paragraph("• Beamer und Leinwand für Präsentationen")

        doc.add_heading("6. Kostenübersicht", level=1)
        base = event.ticket_price * event.capacity
        doc.add_paragraph(f"Saalmiete: {base * 0.5:.2f} EUR")
        doc.add_paragraph(f"Catering: {base * 0.3:.2f} EUR")
        doc.add_paragraph(f"Technik: {base * 0.2:.2f} EUR")

        doc.add_page_break()
        doc.add_heading("Anlagen", level=1)
        doc.add_paragraph("• Grundriss Saal")
        doc.add_paragraph("• Catering-Speisekarte")
        doc.add_paragraph("• Technische Spezifikationen")
        return self._save(doc, f"VERANSTALTUNGSKONZEPT-{event.id:04d}.docx")

    # --------------------------------------------------- supplier contract
    def generate_lieferantenvertrag(
        self, company: Company, contact: Contact
    ) -> Path:
        """Supplier contract (Lieferantenvertrag) with a B2B partner."""
        doc = Document()
        doc.add_heading("LIEFERANTENVERTRAG", 0)
        doc.add_paragraph(
            f"zwischen {config.CINEMA_NAME}, {config.CINEMA_STREET}, "
            f"{config.CINEMA_ZIP} {config.CINEMA_CITY} "
            f"(nachfolgend „Auftraggeber“) und {company.name}, {company.street}, "
            f"{company.zip_code} {company.city} (nachfolgend „Auftragnehmer“)."
        )

        doc.add_heading("§ 1 Vertragsgegenstand", level=1)
        doc.add_paragraph(
            f"Der Auftragnehmer erbringt für den Auftraggeber Leistungen im "
            f"Bereich {company.industry}. Der konkrete Leistungsumfang ergibt sich "
            "aus den jeweiligen Einzelaufträgen."
        )

        doc.add_heading("§ 2 Vergütung", level=1)
        doc.add_paragraph(
            f"Die Vergütung erfolgt nach den vereinbarten Einzelpreisen. Rechnungen "
            f"sind innerhalb von {company.payment_terms_days} Tagen netto ohne "
            f"Abzug zahlbar. Die USt-IdNr. des Auftragnehmers lautet {company.vat_id}."
        )

        doc.add_heading("§ 3 Laufzeit", level=1)
        doc.add_paragraph(
            "Der Vertrag läuft auf unbestimmte Zeit und kann von beiden Seiten mit "
            "einer Frist von drei Monaten zum Quartalsende gekündigt werden."
        )

        doc.add_heading("§ 4 Haftung und Versicherung", level=1)
        doc.add_paragraph(
            "Der Auftragnehmer unterhält eine Betriebshaftpflichtversicherung mit "
            "einer Deckungssumme von mindestens 1.000.000 EUR pro Schadensfall."
        )

        doc.add_heading("§ 5 Datenschutz und Vertraulichkeit", level=1)
        doc.add_paragraph(
            "Beide Vertragspartner verpflichten sich zur Vertraulichkeit sowie zur "
            "Einhaltung der datenschutzrechtlichen Bestimmungen (DSGVO)."
        )

        doc.add_heading("§ 6 Schlussbestimmungen", level=1)
        doc.add_paragraph(
            "Änderungen und Ergänzungen bedürfen der Schriftform. Gerichtsstand ist "
            f"{config.CINEMA_CITY}. Sollten einzelne Bestimmungen unwirksam sein, "
            "bleibt der Vertrag im Übrigen wirksam."
        )
        doc.add_paragraph("")
        doc.add_paragraph(
            f"{config.CINEMA_CITY}, den {datetime.now().strftime('%d.%m.%Y')}"
        )
        doc.add_paragraph("")
        doc.add_paragraph("_____________________________")
        doc.add_paragraph(f"für {config.CINEMA_NAME}")
        doc.add_paragraph("")
        doc.add_paragraph("_____________________________")
        doc.add_paragraph(
            f"für {company.name} — {contact.salutation} {contact.full_name}, "
            f"{contact.position}"
        )
        return self._save(doc, f"VERTRAG-{company.id:04d}.docx")

    # ----------------------------------------------------------- minutes
    def generate_besprechungsprotokoll(
        self, event: CinemaEvent, contacts: list[Contact]
    ) -> Path:
        """Meeting minutes (Besprechungsprotokoll) for event preparation."""
        doc = Document()
        event_dt = datetime.fromisoformat(event.date)
        meeting_dt = event_dt - timedelta(days=14)
        doc.add_heading("BESPRECHUNGSPROTOKOLL", 0)
        doc.add_paragraph(f"Thema: Vorbereitung „{event.title}“")
        doc.add_paragraph(f"Datum: {meeting_dt.strftime('%d.%m.%Y')}")
        doc.add_paragraph(f"Ort: {config.CINEMA_NAME}, Besprechungsraum")
        doc.add_paragraph(
            "Teilnehmende: " + ", ".join(
                f"{c.full_name} ({c.position})" for c in contacts[:4]
            )
        )

        doc.add_heading("Tagesordnung", level=1)
        doc.add_paragraph("1. Projektstatus und Terminplan")
        doc.add_paragraph("2. Saal- und Technikplanung")
        doc.add_paragraph("3. Catering und Bewirtung")
        doc.add_paragraph("4. Marketing und Ticketvorverkauf")

        doc.add_heading("Beschlüsse und To-Dos", level=1)
        table = doc.add_table(rows=4, cols=3)
        table.style = "Table Grid"
        header = table.rows[0].cells
        header[0].text = "Aufgabe"
        header[1].text = "Verantwortlich"
        header[2].text = "Frist"
        todos = [
            ("Technik-Check durchführen", contacts[0].full_name, "5 Tage vor Termin"),
            ("Catering-Menü bestätigen", contacts[-1].full_name, "10 Tage vor Termin"),
            ("Plakataktion starten", "Marketing", "21 Tage vor Termin"),
        ]
        for i, (task, owner, due) in enumerate(todos, start=1):
            cells = table.rows[i].cells
            cells[0].text = task
            cells[1].text = owner
            cells[2].text = due

        doc.add_heading("Nächster Termin", level=1)
        doc.add_paragraph(
            f"Abschlussbesprechung am "
            f"{(event_dt - timedelta(days=3)).strftime('%d.%m.%Y')} um 10:00 Uhr."
        )
        return self._save(doc, f"PROTOKOLL-{event.id:04d}.docx")
