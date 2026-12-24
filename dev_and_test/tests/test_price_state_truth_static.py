"""Static regression guard (G8-04, Rev. 45): prices are computed server-side only.

Docs: docs/02_architecture_and_design/10_frontend_backend_contract.md §State-Wahrheit.
Rule: price, occupancy and permissions are always recalculated on the server; the
client may only send IDs/quantities. This test reads the booking handlers and fails
if a price ever comes from request data (POST/GET/REQUEST/COOKIE) or from a hidden
price input field.
"""
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
# Rev. 46: the app code lives in <repo>/app, this test lives in
# dev_and_test/tests — same layout-aware climb as code_audit.py.
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
PAGES = ROOT / "app" / "pages"


class PriceStateTruthTest(unittest.TestCase):
    """Server = single source of truth for prices (G8-04)."""

    def setUp(self) -> None:
        self.ticket = self._page_src("reservation_ticket")
        self.seats = self._page_src("seats")

    def _page_src(self, name: str) -> str:
        """Page-Wrapper + Controller + View zusammen (Rev. 45: Pilot-Split G8-02)."""
        teile: list[str] = []
        for rel in (f"pages/{name}.php", f"controllers/{name}.php", f"views/{name}.php"):
            p = ROOT / "app" / rel
            if p.is_file():
                teile.append(p.read_text(encoding="utf-8"))
        return "\n".join(teile)

    def test_no_price_from_request_data(self) -> None:
        pattern = re.compile(
            r"\$_(POST|GET|REQUEST|COOKIE)\s*\[\s*['\"][^'\"]*(preis|betrag|summe)",
            re.IGNORECASE,
        )
        for name, src in (("reservation_ticket.php", self.ticket), ("seats.php", self.seats)):
            with self.subTest(file=name):
                hit = pattern.search(src)
                self.assertIsNone(hit, f"{name}: Preis aus Request-Daten gelesen: {hit.group(0) if hit else ''}")

    def test_no_client_controlled_price_input(self) -> None:
        # Ein verstecktes Preis-Feld (name="preis"...) waere clientgesteuert.
        pattern = re.compile(r'name=["\'](preis|gesamtpreis|betrag|ticketpreis)["\']', re.IGNORECASE)
        for name, src in (("reservation_ticket.php", self.ticket), ("seats.php", self.seats)):
            with self.subTest(file=name):
                self.assertIsNone(pattern.search(src), f"{name}: clientgesteuertes Preis-Feld im Formular")

    def test_film_price_comes_from_db(self) -> None:
        self.assertIn("SELECT ID_Film, Titel, Preis FROM Film", self.ticket)
        self.assertRegex(self.ticket, r"\$preissumme\s*=\s*[^;]*\$film\['Preis'\]")

    def test_seat_price_comes_from_db(self) -> None:
        # Sitzpreis aus Platz-Klasse (k.Preis), Gesamtpreis serverseitig summiert.
        self.assertIn("k.Preis", self.seats)
        self.assertRegex(self.seats, r"\$gesamtPreis\s*=\s*\$gesamt\b")


if __name__ == "__main__":
    unittest.main()
