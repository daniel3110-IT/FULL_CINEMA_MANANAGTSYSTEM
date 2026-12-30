"""PDF generation (reportlab) — German quotes, booking confirmations, overviews."""
from __future__ import annotations

from pathlib import Path

from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import mm
from reportlab.platypus import Paragraph, SimpleDocTemplate, Spacer, Table, TableStyle

from .. import config
from ..domain_models import B2CCustomer, CinemaEvent, Company, Contact, Invoice


def _money(value: float) -> str:
    """German money formatting: 1.234,56 EUR sign style."""
    formatted = f"{value:,.2f}".replace(",", "X").replace(".", ",").replace("X", ".")
    return formatted + " €"


class PDFGenerator:
    """Creates German PDF business documents with CINEHAUS letterhead."""

    def __init__(self, output_dir: Path) -> None:
        self.output_dir = Path(output_dir)
        self.output_dir.mkdir(parents=True, exist_ok=True)
        self.styles = getSampleStyleSheet()
        self.small = ParagraphStyle(
            "Small", parent=self.styles["Normal"], fontSize=8, leading=10,
            textColor=colors.HexColor("#555555"),
        )
        self.heading = ParagraphStyle(
            "HeadingDE", parent=self.styles["Heading2"], fontSize=14, leading=18,
            textColor=colors.HexColor("#0b0e14"),
        )

    # -------------------------------------------------------------- helpers
    def _letterhead(self) -> Table:
        left = Paragraph(
            f"<b>{config.CINEMA_NAME}</b><br/>{config.CINEMA_STREET}<br/>"
            f"{config.CINEMA_ZIP} {config.CINEMA_CITY}",
            self.styles["Normal"],
        )
        right = Paragraph(
            f"Tel.: {config.CINEMA_PHONE}<br/>E-Mail: {config.CINEMA_EMAIL}<br/>"
            f"USt-IdNr.: {config.CINEMA_VAT_ID}",
            self.small,
        )
        table = Table([[left, right]], colWidths=[95 * mm, 75 * mm])
        table.setStyle(TableStyle([
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("LINEBELOW", (0, 0), (-1, -1), 1.2, colors.HexColor("#e50914")),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 8),
        ]))
        return table

    def _build(self, story: list, filename: str) -> Path:
        filepath = self.output_dir / filename
        doc = SimpleDocTemplate(
            str(filepath), pagesize=A4,
            rightMargin=22 * mm, leftMargin=22 * mm,
            topMargin=18 * mm, bottomMargin=18 * mm,
            title=filename,
        )
        doc.build(story)
        return filepath

    def _footer_note(self, story: list) -> None:
        story.append(Spacer(1, 20))
        story.append(Paragraph(
            f"{config.CINEMA_NAME} · {config.CINEMA_STREET} · "
            f"{config.CINEMA_ZIP} {config.CINEMA_CITY} · IBAN: {config.CINEMA_IBAN} · "
            f"BIC: {config.CINEMA_BIC}",
            self.small,
        ))

    # ------------------------------------------------------------ documents
    def generate_angebot(
        self, invoice: Invoice, contact: Contact, company: Company
    ) -> Path:
        """German quote (Angebot) with letterhead and position table."""
        story: list = [self._letterhead(), Spacer(1, 16)]
        story.append(Paragraph(f"<b>{company.name}</b>", self.styles["Normal"]))
        story.append(Paragraph(
            f"z. Hd. {contact.salutation} {contact.full_name}", self.styles["Normal"]))
        story.append(Paragraph(company.street, self.styles["Normal"]))
        story.append(Paragraph(
            f"{company.zip_code} {company.city}", self.styles["Normal"]))
        story.append(Spacer(1, 16))
        story.append(Paragraph(f"Angebot Nr. {invoice.invoice_number}", self.heading))
        story.append(Paragraph(
            f"Datum: {invoice.issue_date} · Gültig bis: {invoice.due_date}",
            self.styles["Normal"]))
        story.append(Spacer(1, 10))
        story.append(Paragraph(
            f"vielen Dank für Ihre Anfrage. Gerne bieten wir Ihnen die folgenden "
            f"Leistungen für Ihre Veranstaltung im {config.CINEMA_NAME} an:",
            self.styles["Normal"]))
        story.append(Spacer(1, 8))

        data = [["Pos.", "Beschreibung", "Menge", "Einzelpreis", "Netto"]]
        for i, line in enumerate(invoice.lines, start=1):
            data.append([str(i), line.description, str(line.quantity),
                         _money(line.unit_price), _money(line.total_net)])
        data.append(["", "", "", "Netto gesamt:", _money(invoice.total_net)])
        data.append(["", "", "", "MwSt. gesamt:", _money(invoice.total_vat)])
        data.append(["", "", "", "Brutto gesamt:", _money(invoice.total_gross)])
        table = Table(data, colWidths=[12 * mm, 78 * mm, 18 * mm, 30 * mm, 30 * mm])
        table.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (-1, 0), colors.HexColor("#0b0e14")),
            ("TEXTCOLOR", (0, 0), (-1, 0), colors.white),
            ("FONTNAME", (0, 0), (-1, 0), "Helvetica-Bold"),
            ("FONTNAME", (3, -3), (-1, -1), "Helvetica-Bold"),
            ("GRID", (0, 0), (-1, -4), 0.5, colors.grey),
            ("ALIGN", (2, 1), (-1, -1), "RIGHT"),
            ("FONTSIZE", (0, 0), (-1, -1), 8.5),
        ]))
        story.append(table)
        story.append(Spacer(1, 14))
        story.append(Paragraph("<b>Zahlungsbedingungen</b>", self.styles["Normal"]))
        story.append(Paragraph(
            f"Zahlbar innerhalb von {company.payment_terms_days} Tagen netto ohne "
            f"Abzug. Bitte geben Sie bei der Überweisung die Angebotsnummer an.",
            self.styles["Normal"]))
        story.append(Spacer(1, 12))
        story.append(Paragraph("Mit freundlichen Grüßen", self.styles["Normal"]))
        story.append(Paragraph(
            f"{config.CINEMA_NAME} Veranstaltungsmanagement", self.styles["Normal"]))
        self._footer_note(story)
        return self._build(story, f"ANGEBOT-{invoice.invoice_number}.pdf")

    def generate_buchungsbestaetigung(
        self, event: CinemaEvent, customer: B2CCustomer
    ) -> Path:
        """Booking confirmation (Buchungsbestätigung) for a corporate event."""
        story: list = [self._letterhead(), Spacer(1, 16)]
        story.append(Paragraph(f"<b>{customer.company_name}</b>", self.styles["Normal"]))
        story.append(Paragraph(customer.address, self.styles["Normal"]))
        story.append(Spacer(1, 16))
        story.append(Paragraph("Buchungsbestätigung", self.heading))
        story.append(Paragraph(
            f"Buchungsnummer: BB-{event.id}", self.styles["Normal"]))
        story.append(Spacer(1, 12))
        story.append(Paragraph(
            f"Sehr geehrte Damen und Herren,<br/><br/>"
            f"hiermit bestätigen wir Ihnen die Buchung der Veranstaltung "
            f"„{event.title}“. Die Details entnehmen Sie der folgenden Übersicht:",
            self.styles["Normal"]))
        story.append(Spacer(1, 10))
        data = [
            ["Veranstaltung", event.title],
            ["Datum", event.date],
            ["Saal", event.hall],
            ["Beginn", "19:00 Uhr, Einlass 18:30 Uhr"],
            ["Teilnehmer", f"bis zu {event.capacity} Personen"],
            ["Eintrittspreis", _money(event.ticket_price) + " pro Person"],
            ["Kontakt", f"{customer.contact_name} · {customer.email}"],
        ]
        table = Table(data, colWidths=[42 * mm, 126 * mm])
        table.setStyle(TableStyle([
            ("FONTNAME", (0, 0), (0, -1), "Helvetica-Bold"),
            ("LINEBELOW", (0, 0), (-1, -1), 0.4, colors.lightgrey),
            ("FONTSIZE", (0, 0), (-1, -1), 9.5),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ]))
        story.append(table)
        story.append(Spacer(1, 14))
        story.append(Paragraph(
            "Bitte teilen Sie uns bis 14 Tage vor der Veranstaltung die endgültige "
            "Personenzahl sowie eventuelle Catering-Wünsche mit. Wir freuen uns auf "
            f"Ihre Veranstaltung im {config.CINEMA_NAME}!", self.styles["Normal"]))
        story.append(Spacer(1, 12))
        story.append(Paragraph("Mit freundlichen Grüßen", self.styles["Normal"]))
        story.append(Paragraph(
            f"{config.CINEMA_NAME} Veranstaltungsmanagement", self.styles["Normal"]))
        self._footer_note(story)
        return self._build(story, f"BUCHUNG-{event.id:04d}.pdf")

    def generate_veranstaltungsuebersicht(self, events: list[CinemaEvent]) -> Path:
        """Event overview (Veranstaltungsübersicht) as a table document."""
        story: list = [self._letterhead(), Spacer(1, 16)]
        story.append(Paragraph("Veranstaltungsübersicht 2026", self.heading))
        story.append(Spacer(1, 10))
        data = [["Datum", "Veranstaltung", "Saal", "Plätze", "Preis", "Status"]]
        for ev in events:
            data.append([ev.date, ev.title, ev.hall, str(ev.capacity),
                         _money(ev.ticket_price), ev.status])
        table = Table(
            data, colWidths=[24 * mm, 62 * mm, 28 * mm, 16 * mm, 20 * mm, 18 * mm])
        table.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (-1, 0), colors.HexColor("#0b0e14")),
            ("TEXTCOLOR", (0, 0), (-1, 0), colors.white),
            ("FONTNAME", (0, 0), (-1, 0), "Helvetica-Bold"),
            ("GRID", (0, 0), (-1, -1), 0.4, colors.grey),
            ("FONTSIZE", (0, 0), (-1, -1), 7.5),
            ("ALIGN", (3, 1), (4, -1), "RIGHT"),
        ]))
        story.append(table)
        self._footer_note(story)
        return self._build(story, "VERANSTALTUNGSUEBERSICHT-2026.pdf")
