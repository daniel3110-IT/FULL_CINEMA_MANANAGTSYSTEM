"""EML generation (email stdlib) — German e-mail threads with timestamps."""
from __future__ import annotations

from datetime import datetime, timedelta
from email.message import EmailMessage
from email.policy import SMTP
from email.utils import format_datetime
from pathlib import Path

from .. import config
from ..domain_models import B2CCustomer, CinemaEvent, Company, Contact


class EMLGenerator:
    """Creates realistic German e-mail threads as .eml files."""

    def __init__(self, output_dir: Path) -> None:
        self.output_dir = Path(output_dir)
        self.output_dir.mkdir(parents=True, exist_ok=True)

    # ------------------------------------------------------------ helpers
    def _write(self, msg: EmailMessage, filename: str) -> Path:
        path = self.output_dir / filename
        path.write_bytes(msg.as_bytes())
        return path

    @staticmethod
    def _attach_summary(msg: EmailMessage, text: str, filename: str) -> None:
        msg.add_attachment(
            text.encode("utf-8"), maintype="text", subtype="plain", filename=filename
        )

    # -------------------------------------------------------------- threads
    def generate_kundenanfrage(
        self, customer: B2CCustomer, event: CinemaEvent
    ) -> Path:
        """Customer inquiry plus CINEHAUS reply as a quoted e-mail thread."""
        event_dt = datetime.fromisoformat(event.date)
        inquiry_dt = event_dt - timedelta(days=45)
        reply_dt = event_dt - timedelta(days=43)

        quoted = (
            "-----Ursprüngliche Nachricht-----\n"
            f"Von: {customer.email}\n"
            f"Gesendet: {inquiry_dt.strftime('%d.%m.%Y %H:%M')}\n"
            "An: events@cinehaus.de\n"
            "Betreff: Anfrage Firmenveranstaltung\n\n"
            "Sehr geehrte Damen und Herren,\n\n"
            "unsere Firma plant eine Firmenveranstaltung und wir sind auf Ihr Kino "
            "aufmerksam geworden. Könnten Sie uns ein Angebot für folgende "
            "Veranstaltung machen?\n\n"
            f"Veranstaltung: {event.title}\n"
            f"Gewünschter Termin: {event_dt.strftime('%d.%m.%Y')}\n"
            f"Erwartete Gäste: ca. {event.capacity} Personen\n"
            f"Saal: {event.hall}\n\n"
            "Mit freundlichen Grüßen\n"
            f"{customer.contact_name}\n{customer.company_name}\n"
        )

        msg = EmailMessage(policy=SMTP)
        msg["Subject"] = f"Re: Anfrage Firmenveranstaltung – {event.title}"
        msg["From"] = (
            f"{config.CINEMA_NAME} Veranstaltungsmanagement <events@cinehaus.de>"
        )
        msg["To"] = f"{customer.contact_name} <{customer.email}>"
        msg["Date"] = format_datetime(reply_dt)
        msg.set_content(
            f"Sehr geehrte(r) {customer.contact_name},\n\n"
            f"vielen Dank für Ihre Anfrage. Der {event.hall} ist für den gewünschten "
            "Termin verfügbar. Unser Angebot umfasst Saalmiete inklusive "
            "4K-Projektion und Dolby Atmos, Catering durch unseren Partner sowie "
            "technischen Support während der gesamten Veranstaltung.\n\n"
            "Das detaillierte Angebot senden wir Ihnen gesondert zu.\n\n"
            "Mit freundlichen Grüßen\n"
            f"{config.CINEMA_NAME} Veranstaltungsmanagement\n"
            f"{config.CINEMA_PHONE} · {config.CINEMA_EMAIL}\n\n"
            f"{quoted}",
            charset="utf-8",
        )
        self._attach_summary(
            msg,
            f"Angebotsübersicht – {event.title}\n"
            f"Termin: {event_dt.strftime('%d.%m.%Y')}\n"
            f"Saal: {event.hall} ({event.capacity} Plätze)\n"
            f"Eintritt: {event.ticket_price:.2f} EUR pro Person\n",
            "Angebotsuebersicht.txt",
        )
        return self._write(msg, f"EMAIL-ANFRAGE-{event.id:04d}.eml")

    def generate_lieferantenkoordination(
        self, company: Company, contact: Contact, event: CinemaEvent
    ) -> Path:
        """Supplier coordination mail (catering / technology) with deadline."""
        event_dt = datetime.fromisoformat(event.date)
        sent_dt = event_dt - timedelta(days=10)
        deadline = (event_dt - timedelta(days=3)).strftime("%d.%m.%Y")
        msg = EmailMessage(policy=SMTP)
        msg["Subject"] = (
            f"Koordination: {event.title} am {event_dt.strftime('%d.%m.%Y')}"
        )
        msg["From"] = f"{config.CINEMA_NAME} Events <events@cinehaus.de>"
        msg["To"] = f"{contact.salutation} {contact.full_name} <{contact.email}>"
        msg["Date"] = format_datetime(sent_dt)
        msg.set_content(
            f"Sehr geehrte(r) {contact.salutation} {contact.last_name},\n\n"
            f"für die Veranstaltung „{event.title}“ am "
            f"{event_dt.strftime('%d.%m.%Y')} im {event.hall} möchten wir die "
            f"Zusammenarbeit mit {company.name} final abstimmen.\n\n"
            f"Bitte bestätigen Sie uns bis {deadline}:\n"
            "• Anlieferzeit und Aufbau\n"
            "• Anzahl des eingesetzten Personals\n"
            "• Ansprechpartner vor Ort\n\n"
            "Vielen Dank und freundliche Grüße\n"
            f"{config.CINEMA_NAME} Veranstaltungsmanagement",
            charset="utf-8",
        )
        self._attach_summary(
            msg,
            f"Einsatzplan {company.name}\n"
            f"Veranstaltung: {event.title}\n"
            f"Datum: {event_dt.strftime('%d.%m.%Y')}\n"
            f"Ort: {event.hall}, {config.CINEMA_NAME}, {config.CINEMA_CITY}\n",
            "Einsatzplan.txt",
        )
        return self._write(msg, f"EMAIL-LIEFERANT-{company.id:04d}.eml")
