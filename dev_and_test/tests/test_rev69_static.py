#!/usr/bin/env python3
"""
Static wiring tests for Rev. 69 — POS / Booking / PDF / Accounting overhaul (Slice 1).

No PHP runtime / database required — asserts cross-file consistency:

  Slice 1  POS snacks in the cart (server-validated), standalone snack sale,
           cash payment modal (tendered input, quick cash, change preview),
           Belege & Transaktionen line items (seats + snacks + payment).

Run:  python3 -m unittest discover -s dev_and_test/tests \
          -p 'test_rev69_static.py' -v
"""

from __future__ import annotations

import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
KINO = ROOT / "app"


def read(rel: str) -> str:
    return (KINO / rel).read_text(encoding="utf-8")


class Rev69PosSnacksTest(unittest.TestCase):
    """Slice 1 — POS snacks cart + server-side pricing."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.pos_snacks = read("includes/pos_snacks.php")
        cls.booking = read("includes/pos_booking.php")
        cls.ctrl = read("controllers/admin_pos.php")
        cls.api = read("controllers/admin_pos_api.php")
        cls.view = read("views/admin_pos.php")
        cls.js = read("assets/js/pos_workspace.js")

    def test_pos_snacks_helper_exists(self) -> None:
        self.assertIn("function pos_snacks_bereinigen(", self.pos_snacks)
        self.assertIn("function pos_snacks_positionen(", self.pos_snacks)
        self.assertIn("snack_bestellung_pruefen(", self.pos_snacks)
        self.assertIn("SNACK_MAX_MENGE", self.pos_snacks)

    def test_booking_accepts_snacks_and_writes_res_position(self) -> None:
        self.assertIn("array $snacks = []", self.booking)
        self.assertIn("pos_snacks_positionen($snacks)", self.booking)
        self.assertIn("INSERT INTO Res_position (ID_Reservierung, ID_Snack, Anzahl, Einzelpreis)", self.booking)
        self.assertIn("'combo'", self.booking)

    def test_standalone_snack_sale_exists(self) -> None:
        self.assertIn("function pos_snack_verkauf_abschliessen(", self.booking)
        start = self.booking.index("function pos_snack_verkauf_abschliessen(")
        chunk = self.booking[start:]
        self.assertIn("'snack'", chunk)
        self.assertIn("VALUES (NULL, ?, ?, ?, 0, ?, NULL)", chunk)
        self.assertIn("INSERT INTO KassenZahlung", chunk)

    def test_controller_branches_snack_only_and_combo(self) -> None:
        self.assertIn("pos_snacks_bereinigen($_POST['snacks']", self.ctrl)
        self.assertIn("pos_snack_verkauf_abschliessen(", self.ctrl)
        self.assertIn("$snacks", self.ctrl)
        start = self.ctrl.index("pos_buchung_abschliessen(")
        chunk = self.ctrl[start:start + 400]
        self.assertIn("$snacks", chunk)

    def test_api_preis_endpoint_handles_snacks(self) -> None:
        self.assertIn("pos_snacks_bereinigen($quelle['snacks']", self.api)
        self.assertIn("'snackLines'", self.api)
        self.assertIn("'snackSumme'", self.api)
        self.assertIn("'ticketSumme'", self.api)
        # snack-only: no screening required when snacks exist
        self.assertIn("$screeningId > 0 && $saalplan === null", self.api)

    def test_view_has_snack_add_buttons_and_snack_cart(self) -> None:
        # Rev. 84 (fixture sync): the concessions view moved to the partial
        # views/_pos_snacks.php (admin_pos split for the 350-line cap).
        self.assertIn("data-snack-add=", read("views/_pos_snacks.php"))
        self.assertIn('id="pos-cart-snacks"', self.view)
        self.assertIn('id="pos-payform-snacks"', self.view)
        self.assertIn("'snacksMeta'", self.view)

    def test_js_sends_snack_inputs(self) -> None:
        self.assertIn("snacks[' + id + ']", self.js)
        self.assertIn("data-snack-add", self.js)
        self.assertIn("snackIds", self.js)


class Rev69PosCashPaymentTest(unittest.TestCase):
    """Slice 1 — Barzahlung cash-payment simulation modal."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.view = read("views/admin_pos.php")
        cls.bar = read("views/_pos_bar_modal.php")
        cls.js = read("assets/js/pos_workspace.js")
        cls.css = read("assets/css/pos_workspace.css")

    def test_bar_modal_partial_fields(self) -> None:
        for needle in ('id="pos-bar-modal"', 'id="pos-gegeben"', 'id="pos-bar-rueckgeld"',
                       'id="pos-bar-summe"', 'id="pos-bar-submit"', "data-quick-cash"):
            self.assertIn(needle, self.bar, f"bar modal must contain {needle}")
        self.assertIn("amount_given", self.bar)
        self.assertIn("Rückgeld", self.bar)

    def test_view_includes_bar_modal_partial(self) -> None:
        self.assertIn("_pos_bar_modal.php", self.view)
        self.assertNotIn('<label class="ch-pos-label" for="pos-gegeben">', self.view)

    def test_js_opens_modal_for_bar_payment(self) -> None:
        self.assertIn("openModal('pos-bar-modal')", self.js)
        self.assertIn("updateBarPreview", self.js)
        self.assertIn("data-quick-cash", self.js)
        self.assertIn("pos-bar-submit", self.js)

    def test_css_has_bar_modal_styles(self) -> None:
        self.assertIn(".ch-pos-barmodal", self.css)
        self.assertIn(".ch-pos-quickcash", self.css)


class Rev69PosBelegeTest(unittest.TestCase):
    """Slice 1 — Belege & Transaktionen line items (tickets + snacks + payment)."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.ctrl = read("controllers/admin_pos.php")
        cls.modal = read("views/_pos_receipts_modal.php")
        cls.view = read("views/admin_pos.php")

    def test_query_includes_reservation_id_and_cash_fields(self) -> None:
        self.assertIn("t.reservation_id", self.ctrl)
        self.assertIn("z.amount_given, z.change_returned", self.ctrl)

    def test_batch_line_items_loaded(self) -> None:
        self.assertIn("$belegDetails", self.ctrl)
        self.assertIn("FROM Res_beinh_Platz", self.ctrl)
        self.assertIn("FROM Res_position rp", self.ctrl)
        self.assertIn("JOIN Snack s ON s.ID = rp.snack_id", self.ctrl)

    def test_modal_renders_details(self) -> None:
        self.assertIn("$belegDetails", self.modal)
        self.assertIn("ch-pos-belege__detail", self.modal)
        self.assertIn("snacks", self.modal)
        self.assertIn("Sitze", self.modal)

    def test_view_includes_belege_partial(self) -> None:
        self.assertIn("_pos_receipts_modal.php", self.view)


class Rev69PosLightThemeTest(unittest.TestCase):
    """Slice 2 — POS light theme + AA-contrast legibility tokens."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.header = read("includes/header.php")
        cls.tokens = read("assets/css/tokens.css")
        cls.ws_css = read("assets/css/pos_workspace.css")

    def test_pos_shell_renders_light_theme(self) -> None:
        start = self.header.index("$posSeite")
        chunk = self.header[start:start + 900]
        # Rev. 84 (fixture sync): Rev. 83 S6 moved the POS to the dark default
        # theme — the former data-theme="light" flip was dropped.
        self.assertNotIn('data-theme="light"', chunk)

    def test_light_block_has_pos_contrast_tokens(self) -> None:
        idx = self.tokens.index(':root[data-theme="light"]')
        light = self.tokens[idx:]
        for needle in ("--ch-pos-pay-ink:", "--ch-pos-pay-bar-bg:", "--ch-pos-pay-karte-bg:",
                       "--ch-color-success: #0b7a45", "--ch-color-error: #b3261e"):
            self.assertIn(needle, light, f"light theme must define {needle}")

    def test_pay_buttons_use_dedicated_surface_tokens(self) -> None:
        self.assertIn("--ch-pos-pay-bar-bg", self.ws_css)
        self.assertIn("--ch-pos-pay-karte-bg", self.ws_css)
        self.assertIn("--ch-pos-pay-ink", self.ws_css)
        self.assertIn("--ch-pos-pay-bar-bg: var(--ch-color-success)", self.tokens)

    def test_modal_tables_boosted_legibility(self) -> None:
        self.assertIn(".ch-pos-zreport .ch-pos-table th", self.ws_css)


class Rev69PdfReceiptTest(unittest.TestCase):
    """Slice 3 — POS receipt PDF + unified booking PDF access."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.pdf = read("includes/pos_receipt_pdf.php")
        cls.booking = read("includes/pos_booking.php")
        cls.endpoint = read("pos_bon_pdf.php")
        cls.bon_ctrl = read("controllers/admin_pos_bon.php")
        cls.bon_view = read("views/admin_pos_bon.php")
        cls.belege = read("views/_pos_receipts_modal.php")
        cls.rec_ctrl = read("controllers/admin_receipts.php")
        cls.rec_view = read("views/admin_receipts.php")
        cls.preview = read("receipt_preview.php")
        cls.member_ctrl = read("controllers/member.php")
        cls.member_view = read("views/member.php")

    def test_pdf_builder_branded_items_vat_payment_qr(self) -> None:
        self.assertIn("function pos_bon_pdf_bauen(", self.pdf)
        self.assertIn("function pos_bon_daten(", self.pdf)
        self.assertIn("function pos_bon_qr_matrix(", self.pdf)
        self.assertIn("CINEHAUS", self.pdf)
        self.assertIn("'Kassensystem - Kassenbon'", self.pdf)
        # Rev. 71 Slice 1 (e9d087d): country-aware VAT via ust_aufschluesselung()
        # in includes/tax_calculator.php (single source of truth) — never the
        # legacy umsatzsteuer_aufteilen() wrapper.
        self.assertIn("tax_calculator.php", self.pdf)
        self.assertIn("ust_aufschluesselung(", self.pdf)
        self.assertNotIn("umsatzsteuer_aufteilen", self.pdf)
        self.assertIn("Zahlungsart:", self.pdf)
        self.assertIn("Rueckgeld:", self.pdf)
        self.assertIn("pos_bon_pdf_datei(", self.pdf)
        self.assertIn("Kassensystem_Bon-CINEHAUS_", self.pdf)

    def test_legacy_vat_wrapper_delegates_to_single_source(self) -> None:
        """Rev. 24 helper survives as a thin wrapper — no second VAT formula."""
        tax = read("includes/tax_calculator.php")
        numbers = read("includes/numbers.php")
        self.assertIn("function ust_aufschluesselung(float $brutto)", tax)
        self.assertIn("function umsatzsteuer_aufteilen(float $brutto)", numbers)
        self.assertIn("require_once __DIR__ . '/tax_calculator.php'", numbers)
        self.assertIn("ust_aufschluesselung($brutto)", numbers)
        # the rate must come from the Konfiguration (ust_satz_prozent), never be hard-coded
        self.assertNotIn("0.19", numbers)
        self.assertNotIn("19.0", numbers)

    def test_pos_checkout_persists_pdf(self) -> None:
        self.assertIn("pos_receipt_pdf.php", self.booking)
        self.assertGreaterEqual(self.booking.count("pos_bon_pdf_datei($zahlungId, true)"), 2)

    def test_pdf_endpoint_gated_and_whitelisted(self) -> None:
        self.assertIn("hat_recht('pos.use')", self.endpoint)
        self.assertIn("str_starts_with($rel, 'receipts/')", self.endpoint)
        self.assertIn("Content-Type: application/pdf", self.endpoint)
        self.assertIn("'attachment'", self.endpoint)

    def test_bon_view_links_pdf(self) -> None:
        self.assertIn("../pos_bon_pdf.php?zahlung=", self.bon_view)
        self.assertIn("pos_bon_daten(", self.bon_ctrl)

    def test_belege_modal_links_pdf(self) -> None:
        self.assertIn("pos_bon_pdf.php?zahlung=", self.belege)

    def test_admin_receipts_lists_pos_receipts(self) -> None:
        self.assertIn("$posBelege", self.rec_ctrl)
        self.assertIn("$posBelege", self.rec_view)
        self.assertIn("pos_bon_pdf.php?zahlung=", self.rec_view)

    def test_receipt_preview_member_own_and_download(self) -> None:
        self.assertIn("Rev. 69 (Slice 3): members may view the PDFs of their OWN bookings", self.preview)
        self.assertIn("r.member_id = ?", self.preview)
        self.assertIn("isset($_GET['dl'])", self.preview)

    def test_member_portal_has_belege_tab(self) -> None:
        self.assertIn("'receipts'", self.member_ctrl)
        self.assertIn("'receipts'", self.member_view)
        self.assertTrue((KINO / "views/member/receipts.php").exists())


class Rev69BookingParityTest(unittest.TestCase):
    """Slice 4 — website booking parity: guest checkout, tariffs, snacks in every mode."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.ctrl = read("controllers/seats.php")
        cls.view = read("views/seats.php")
        cls.seats_js = read("assets/js/seats.js")
        cls.combo_js = read("assets/js/combo.js")

    def test_guest_checkout_allowed(self) -> None:
        self.assertIn("Rev. 69 (Slice 4): guest checkout", self.ctrl)
        self.assertNotIn("umleitung(seite('login', ['redirect' => 'seats']))", self.ctrl)

    def test_web_tariffs_server_validated(self) -> None:
        self.assertIn("$webTarife = pos_tarife();", self.ctrl)
        self.assertIn("unset($webTarife['gutschein']);", self.ctrl)
        self.assertIn("array_intersect_key($tarifeRohe, $webTarife)", self.ctrl)
        self.assertIn("pos_tarif_preis($basisPreis, $tarifKey)", self.ctrl)

    def test_snacks_in_every_mode(self) -> None:
        self.assertIn("snack_bestellung_pruefen($mengen, $modusKombi)", self.ctrl)
        self.assertIn("$snackGruppiert = snacks_aktive_gruppieren();", self.ctrl)
        self.assertIn('id="kombi-snacks"', self.view)

    def test_tariff_ui_rendered(self) -> None:
        self.assertIn('id="sitze-konditionen"', self.view)
        self.assertIn('data-tarife=', self.view)
        self.assertIn("tarife[' + schluessel + ']", self.seats_js)
        self.assertIn("tarifeRendern", self.seats_js)

    def test_combo_js_tariff_aware(self) -> None:
        self.assertIn("tarife['", self.combo_js)
        self.assertIn("replace(',', '.')", self.combo_js)


class Rev69AccountingTest(unittest.TestCase):
    """Slice 5 — unified accounting + CINEHAUS membership revenue analytics."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.overview = read("includes/accounting_overview.php")
        cls.ctrl = read("controllers/admin_accounting.php")
        cls.view = read("views/admin_accounting.php")
        cls.mgl = read("views/_accounting_members.php")
        cls.buch = read("views/_accounting_bookings.php")

    def test_unified_booking_sources(self) -> None:
        self.assertIn("function accounting_alle_buchungen(", self.overview)
        self.assertIn("'web_member' : 'web_guest'", self.overview)
        self.assertIn("'quelle' => 'pos'", self.overview)
        self.assertIn("NOT EXISTS (SELECT 1 FROM KassenTransaktion kt", self.overview)
        self.assertIn("FROM KassenTransaktion t", self.overview)

    def test_membership_revenue_analytics(self) -> None:
        self.assertIn("function accounting_mitglied_umsatz(", self.overview)
        self.assertIn("FROM MitgliedAbo", self.overview)
        self.assertIn("Status IN ('aktiv', 'gekuendigt') AND GueltigBis >= CURDATE()", self.overview)
        self.assertIn("$out['mrr']", self.overview)
        self.assertIn("$out['arr']", self.overview)
        self.assertIn("mitglied_ticket_umsatz", self.overview)
        self.assertIn("mitglied_snack_umsatz", self.overview)

    def test_controller_wires_aggregates(self) -> None:
        self.assertIn("accounting_overview.php", self.ctrl)
        self.assertIn("accounting_alle_buchungen(150)", self.ctrl)
        self.assertIn("accounting_mitglied_umsatz()", self.ctrl)

    def test_accounting_view_sections(self) -> None:
        self.assertIn("_accounting_members.php", self.view)
        self.assertIn("_accounting_bookings.php", self.view)
        for needle in ("MRR", "ARR", "Aktive Mitglieder", "monatlich", "jährlich"):
            self.assertIn(needle, self.mgl)
        for needle in ("$quelleLabels", "Web (Gast)", "Web (Mitglied)", "Kassensystem", "pdf_link"):
            self.assertIn(needle, self.buch)


if __name__ == "__main__":
    unittest.main()

