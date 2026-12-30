"""XLSX generation (openpyxl) — German budgets and timesheets with formulas."""
from __future__ import annotations

from datetime import datetime, time as dt_time
from pathlib import Path

from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill

from .. import config
from ..domain_models import CinemaEvent, Contact

HEADER_FILL = PatternFill(start_color="0b0e14", end_color="0b0e14", fill_type="solid")
MONEY_FORMAT = '#,##0.00 "€"'


class XLSXGenerator:
    """Creates German .xlsx files with working Excel SUM formulas."""

    def __init__(self, output_dir: Path) -> None:
        self.output_dir = Path(output_dir)
        self.output_dir.mkdir(parents=True, exist_ok=True)

    # -------------------------------------------------------- calculation
    def generate_veranstaltungskalkulation(self, event: CinemaEvent) -> Path:
        """Event budget calculation (Veranstaltungskalkulation)."""
        wb = Workbook()
        ws = wb.active
        ws.title = "Kalkulation"

        ws.merge_cells("A1:E1")
        ws["A1"] = f"Veranstaltungskalkulation: {event.title}"
        ws["A1"].font = Font(bold=True, size=14)

        headers = ["Position", "Menge", "Einzelpreis (€)", "Gesamt (€)", "Bemerkung"]
        for col, header in enumerate(headers, start=1):
            cell = ws.cell(row=3, column=col, value=header)
            cell.font = Font(bold=True, color="FFFFFF")
            cell.fill = HEADER_FILL

        base = event.ticket_price * event.capacity
        costs = [
            ("Saalmiete", 1, round(base * 0.3, 2), "Grundmiete"),
            ("Projektionstechnik", 1, 250.0, "4K + Dolby Atmos"),
            ("Catering", event.capacity, 8.50, "Pro Person"),
            ("Personal (Service)", 4, 45.0, "Stundenlohn x 4 h"),
            ("Personal (Technik)", 2, 55.0, "Stundenlohn x 4 h"),
            ("Marketing", 1, 150.0, "Social Media + Flyer"),
            ("GEMA-Gebühren", 1, 80.0, "Musiknutzung"),
            ("Versicherung", 1, 60.0, "Haftpflicht"),
        ]

        row = 4
        for desc, qty, price, note in costs:
            ws.cell(row=row, column=1, value=desc)
            ws.cell(row=row, column=2, value=qty)
            ws.cell(row=row, column=3, value=price)
            ws.cell(row=row, column=4, value=f"=B{row}*C{row}")  # formula
            ws.cell(row=row, column=5, value=note)
            row += 1

        ws.cell(row=row, column=1, value="Gesamtkosten")
        ws.cell(row=row, column=4, value=f"=SUM(D4:D{row - 1})")  # SUM formula
        ws.cell(row=row, column=4).font = Font(bold=True)
        total_cost_row = row

        row += 2
        ws.cell(row=row, column=1, value="EINNAHMEN").font = Font(
            bold=True, color="006400")
        row += 1
        ws.cell(row=row, column=1, value="Ticketverkauf")
        ws.cell(row=row, column=2, value=event.capacity)
        ws.cell(row=row, column=3, value=event.ticket_price)
        ws.cell(row=row, column=4, value=f"=B{row}*C{row}")
        row += 1
        ws.cell(row=row, column=1, value="Catering-Verkauf")
        ws.cell(row=row, column=2, value=int(event.capacity * 0.7))
        ws.cell(row=row, column=3, value=12.0)
        ws.cell(row=row, column=4, value=f"=B{row}*C{row}")
        row += 1
        ws.cell(row=row, column=1, value="Gesamteinnahmen")
        ws.cell(row=row, column=4, value=f"=SUM(D{row - 2}:D{row - 1})")
        total_income_row = row

        row += 2
        ws.cell(row=row, column=1, value="GEWINN").font = Font(bold=True)
        ws.cell(row=row, column=4,
                value=f"=D{total_income_row}-D{total_cost_row}")
        ws.cell(row=row, column=4).font = Font(bold=True)

        for r in range(4, row + 1):
            for c in (2, 3, 4):
                ws.cell(row=r, column=c).number_format = MONEY_FORMAT

        filepath = self.output_dir / f"KALKULATION-{event.id:04d}.xlsx"
        wb.save(str(filepath))
        return filepath

    # ---------------------------------------------------------- timesheet
    def generate_stundennachweis(
        self, event: CinemaEvent, contacts: list[Contact]
    ) -> Path:
        """Shift / timesheet (Stundennachweis) with SUM hours column."""
        wb = Workbook()
        ws = wb.active
        ws.title = "Stundennachweis"

        event_dt = datetime.fromisoformat(event.date)
        ws.merge_cells("A1:F1")
        ws["A1"] = f"Stundennachweis: {event.title}"
        ws["A1"].font = Font(bold=True, size=14)
        ws["A2"] = f"Veranstaltungstag: {event_dt.strftime('%d.%m.%Y')}"
        ws["A3"] = f"Saal: {event.hall} · {config.CINEMA_NAME}"

        headers = ["Name", "Funktion", "Beginn", "Ende", "Stunden", "Stundensatz (€)"]
        for col, header in enumerate(headers, start=1):
            cell = ws.cell(row=5, column=col, value=header)
            cell.font = Font(bold=True, color="FFFFFF")
            cell.fill = HEADER_FILL

        row = 6
        for contact in contacts[:5]:
            ws.cell(row=row, column=1, value=contact.full_name)
            ws.cell(row=row, column=2, value=contact.position)
            ws.cell(row=row, column=3, value=dt_time(17, 0)).number_format = "HH:MM"
            ws.cell(row=row, column=4, value=dt_time(22, 0)).number_format = "HH:MM"
            ws.cell(row=row, column=5, value=f"=(D{row}-C{row})*24")
            ws.cell(row=row, column=6, value=45.0)
            row += 1

        ws.cell(row=row, column=1, value="Summe Stunden")
        ws.cell(row=row, column=5, value=f"=SUM(E6:E{row - 1})")
        ws.cell(row=row, column=1).font = Font(bold=True)
        ws.cell(row=row, column=5).font = Font(bold=True)

        filepath = self.output_dir / f"STUNDEN-{event.id:04d}.xlsx"
        wb.save(str(filepath))
        return filepath
