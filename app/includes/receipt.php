<?php

/**
 * Receipt orchestration (Rev. 24): after every reservation,
 *  1) Kunden-/Buchungsnummern gesetzt,
 *  2) the payment is executed (when a provider is active),
 *  3) invoice + booking confirmation generated as PDF (app/receipts/, gitignored),
 *  4) a confirmation email with PDF attachments sent (if configured).
 *
 * The run must NEVER break the booking → everything in try/catch, errors only in the return array.
 */

declare(strict_types=1);

require_once __DIR__ . '/numbers.php';
require_once __DIR__ . '/tax_calculator.php';   // Rev. 84 fix: VAT single source
require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/mail.php';

/** Company data for receipts from the configuration. */
function beleg_firmen_daten(): array
{
    return [
        'name'     => konfiguration('firma_name', 'CINEHAUS'),
        'strasse'  => konfiguration('firma_strasse', ''),
        'ort'      => konfiguration('firma_ort', ''),
        'land'     => konfiguration('firma_land', 'DE'),
        'ust_id'   => konfiguration('firma_ust_id', ''),
        'steuernr' => konfiguration('firma_steuernr', ''),
        'iban'     => konfiguration('firma_konto_iban', ''),
    ];
}

/** Storage directory for generated PDFs (under app/, folder gitignored). */
function beleg_verzeichnis(): string
{
    $pfad = __DIR__ . '/../receipts';
    if (!is_dir($pfad)) {
        mkdir($pfad, 0o775, true);
    }
    return $pfad;
}

/** Base header of every template (company block + title). Returns [writer, y "from top"]. */
function beleg_kopf(PdfWriter $w, string $titel, string $zeile1): array
{
    $firma = beleg_firmen_daten();
    $y = 60.0;   // Punkte „von oben“ gerechnet
    $w->text(50, PdfWriter::yObenNachPdf($y), $firma['name'], 18, true);
    $y += 22;
    foreach (array_filter([$firma['strasse'], $firma['ort']]) as $zeile) {
        $w->text(50, PdfWriter::yObenNachPdf($y), (string)$zeile, 10);
        $y += 13;
    }
    if ($firma['ust_id'] !== '') {
        $w->text(50, PdfWriter::yObenNachPdf($y), 'USt-IdNr.: ' . $firma['ust_id'], 10);
        $y += 13;
    } elseif ($firma['steuernr'] !== '') {
        $w->text(50, PdfWriter::yObenNachPdf($y), 'Steuernummer: ' . $firma['steuernr'], 10);
        $y += 13;
    }
    $y += 14;
    $w->linie(50, PdfWriter::yObenNachPdf($y), 545, PdfWriter::yObenNachPdf($y));
    $y += 26;
    $w->text(50, PdfWriter::yObenNachPdf($y), $titel, 16, true);
    $y += 20;
    $w->text(50, PdfWriter::yObenNachPdf($y), $zeile1, 11);
    return [$w, $y];
}

/** Output amount lines right-aligned, one below the other. */
function beleg_betraege_block(PdfWriter $w, float &$y, array $zeilen): void
{
    foreach ($zeilen as $label => $wert) {
        $fett = in_array($label, ['Gesamt', 'Brutto'], true);
        $w->text(300, PdfWriter::yObenNachPdf($y), (string)$label, 11, $fett);
        $w->text(470, PdfWriter::yObenNachPdf($y), (string)$wert, 11, $fett);
        $y += 16;
    }
}

/** Build booking confirmation PDF; returns PDF bytes. */
function pdf_buchungsbestaetigung(array $r, array $zahlen): string
{
    $w = new PdfWriter();
    [$w, $y] = beleg_kopf(
        $w,
        'Buchungsbestätigung',
        'Vorgang: ' . (string)($r['booking_number'] ?? '(ohne Nummer)') . '   Datum: ' . date('d.m.Y')
    );
    $y += 10;
    $zeilen = [
        'Kunde'            => (string)($r['name'] ?? 'Gast'),
        'E-Mail'           => (string)($r['mail'] ?? '-'),
        'Kundennummer'     => (string)($zahlen['kunden_nummer'] ?? '-'),
        'Film/Vorstellung' => (string)($r['films'] ?? 'Allgemeines Ticket'),
        'Anzahl Tickets'   => (string)(int)($r['quantity'] ?? 0),
        'status'           => (string)($zahlen['zahlungs_status'] ?? 'reserviert'),
    ];
    foreach ($zeilen as $label => $wert) {
        $w->text(50, PdfWriter::yObenNachPdf($y), $label . ':', 11);
        $w->text(180, PdfWriter::yObenNachPdf($y), $wert, 11);
        $y += 16;
    }
    $y += 8;
    beleg_betraege_block($w, $y, ['Gesamt' => number_format((float)($r['total_price'] ?? 0), 2, ',', '.') . ' EUR']);
    $y += 20;
    $w->text(
        50,
        PdfWriter::yObenNachPdf(min($y, 760)),
        'Vielen Dank für Ihre Reservierung. Bitte bewahren Sie diese Bestätigung auf.',
        9
    );
    // Rev. 26: location/parking note (new build commercial area, parking directly in front of the house).
    $standortHinweis = trim(konfiguration('standort_info_text', ''));
    if ($standortHinweis !== '') {
        $w->text(50, PdfWriter::yObenNachPdf(min($y + 12, 772)), 'Hinweis: ' . $standortHinweis, 9);
    }
    return $w->bauen();
}

/** Rechnungs-PDF (§14-UStG-feldcomplete) bauen; liefert PDF-Bytes. */
function pdf_rechnung(array $r, array $re, array $zahlen): string
{
    $w = new PdfWriter();
    $firma = beleg_firmen_daten();
    [$w, $y] = beleg_kopf(
        $w,
        'Rechnung Nr. ' . (string)$re['rechnungs_nummer'],
        'Rechnungsdatum: ' . date('d.m.Y', strtotime((string)$re['date']))
    );
    $y += 6;
    $empfaenger = [
        (string)($r['name'] ?? 'Gast'),
        (string)($zahlen['kunden_nummer'] ?? ''),
        'Buchung: ' . (string)($r['booking_number'] ?? '-'),
    ];
    foreach ($empfaenger as $zeile) {
        if ($zeile !== '') {
            $w->text(50, PdfWriter::yObenNachPdf($y), $zeile, 10);
            $y += 13;
        }
    }
    $y += 12;
    $leistung = sprintf(
        '%s – %d Ticket(s), Leistungstag: %s',
        (string)($r['films'] ?? 'Kinobesuch'),
        (int)($r['quantity'] ?? 0),
        !empty($r['Vorstellung_datum']) ? date('d.m.Y', strtotime((string)$r['Vorstellung_datum'])) : date('d.m.Y')
    );
    $w->text(50, PdfWriter::yObenNachPdf($y), $leistung, 11);
    $y += 24;
    $w->text(50, PdfWriter::yObenNachPdf($y), 'Position', 10, true);
    $w->text(470, PdfWriter::yObenNachPdf($y), 'amount', 10, true);
    $y += 6;
    $w->linie(50, PdfWriter::yObenNachPdf($y), 545, PdfWriter::yObenNachPdf($y));
    $y += 14;
    $w->text(50, PdfWriter::yObenNachPdf($y), $leistung, 10);
    $w->text(470, PdfWriter::yObenNachPdf($y), number_format((float)$re['gross_amount'], 2, ',', '.') . ' EUR', 10);
    $y += 26;
    $satz = konfiguration('ust_satz_prozent', '19');
    beleg_betraege_block($w, $y, [
        'Netto'   => number_format((float)$re['net_amount'], 2, ',', '.') . ' EUR',
        'USt.'    => number_format((float)$re['tax_amount'], 2, ',', '.') . ' EUR (' . $satz . ' %)',
        'Brutto'  => number_format((float)$re['gross_amount'], 2, ',', '.') . ' EUR',
        'Zahlart' => (string)($zahlen['zahlungs_anbieter'] ?? 'Bar/Kasse') . ' (' . (string)($zahlen['zahlungs_status'] ?? 'offen') . ')',
    ]);
    $y += 18;
    if ($firma['iban'] !== '') {
        $w->text(50, PdfWriter::yObenNachPdf(min($y, 770)), 'Bankverbindung: IBAN ' . $firma['iban'], 9);
    }
    return $w->bauen();
}

/**
 * Complete receipt run after a successful booking (never throws).
 *
 * @return array{ok:bool, buchungs_nummer:?string, rechnungs_nummer:?string,
 *               zahlung:string, pdf_bestaetigung:?string, pdf_rechnung:?string,
 *               mail:array{ok:bool,detail:string}, fehler:list<string>}
 */
function beleg_nach_buchung(int $resId): array
{
    $ergebnis = ['ok' => false, 'buchungs_nummer' => null, 'rechnungs_nummer' => null,
                 'zahlung' => 'uebersprungen', 'pdf_bestaetigung' => null, 'pdf_rechnung' => null,
                 'mail' => ['ok' => false, 'detail' => 'nicht versendet'], 'fehler' => []];
    try {
        // 1) Reservierung inkl. Kontext laden
        $stmt = pdo()->prepare(
            'SELECT r.reservation_id, r.member_id, r.name, r.mail, r.quantity, r.total_price,
                    r.status, r.booking_number, b.customer_number,
                    f.title AS films, a.date AS Vorstellung_datum, a.screening_time
             FROM reservations r
             LEFT JOIN members b ON b.member_id = r.member_id
             LEFT JOIN screenings a ON a.screening_id = r.screening_id
             LEFT JOIN films f ON f.film_id = a.film_id
             WHERE r.reservation_id = ?'
        );
        $stmt->execute([$resId]);
        $r = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        if (!is_array($r)) {
            $ergebnis['fehler'][] = 'Reservierung #' . $resId . ' nicht gefunden.';
            return $ergebnis;
        }

        // 2) Set booking number (if still empty)
        if (empty($r['booking_number'])) {
            $bnr = buchungs_nummer_erzeugen();
            $upd = pdo()->prepare('UPDATE reservations SET `booking_number` = ? WHERE `reservation_id` = ?');
            $upd->execute([$bnr, $resId]);
            $r['booking_number'] = $bnr;
        }
        $kundenNummer = kunden_nummer_fuer((int)($r['member_id'] ?? 0));
        $r['customer_number'] = $kundenNummer;
        $ergebnis['buchungs_nummer'] = (string)$r['booking_number'];

        // 3) Execute payment (when provider active)
        $zahlung = zahlung_ausfuehren($resId, (float)($r['total_price'] ?? 0));
        $ergebnis['zahlung'] = $zahlung['status'];

        // 4) USt-Aufteilung + Rechnungssatz anlegen
        $betrag = (float)($r['total_price'] ?? 0);
        $ust    = ust_aufschluesselung($betrag);
        $bezahlt = $zahlung['status'] === 'bestätigt';
        $re = [
            'rechnungs_nummer'  => rechnungs_nummer_erzeugen(),
            'date'             => date('Y-m-d'),
            'net_amount'       => $ust['netto'],
            'tax_amount'         => $ust['ust'],
            'gross_amount'      => $ust['brutto'],
        ];
        $pdfPfadRel = null;
        if (konfiguration('beleg_pdf_aktiv', '1') === '1') {
            $zahlenKontext = [
                'kunden_nummer'     => $kundenNummer,
                'zahlungs_status'   => $zahlung['status'],
                'zahlungs_anbieter' => konfiguration('zahlung_anbieter', 'keine'),
            ];
            // Confirmation always, invoice also with active receipt mode.
            $pdfBestaetigung = pdf_buchungsbestaetigung($r, $zahlenKontext);
            $pdfRechnung     = pdf_rechnung($r, $re, $zahlenKontext);
            $dateiB = sprintf('%s/Bestaetigung_%s.pdf', beleg_verzeichnis(), preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$r['booking_number']));
            $dateiR = sprintf('%s/Rechnung_%s.pdf', beleg_verzeichnis(), $re['rechnungs_nummer']);
            file_put_contents($dateiB, $pdfBestaetigung);
            file_put_contents($dateiR, $pdfRechnung);
            $pdfPfadRel = 'receipts/Rechnung_' . $re['rechnungs_nummer'] . '.pdf';
            $ergebnis['pdf_bestaetigung'] = basename($dateiB);
            $ergebnis['pdf_rechnung']     = basename($dateiR);
        } else {
            $pdfBestaetigung = '';
            $pdfRechnung     = '';
        }
        $insert = pdo()->prepare(
            'INSERT INTO invoices (invoice_number, reservation_id, customer_number, type,
                                   net_amount, tax_amount, gross_amount, date, status, pdf_path)
             VALUES (?, ?, ?, \'rechnung\', ?, ?, ?, ?, ?, ?)'
        );
        $resStatus = $bezahlt ? 'bezahlt' : 'offen';
        // Typfolge: RechnungsNummer(s) Reservierung(i) KundenNummer(s|NULL)
        //           Netto(d) USt(d) Brutto(d) Datum(s) Status(s) PdfPfad(s|NULL)
        $insert->execute([
            $re['rechnungs_nummer'],
            $resId,
            $kundenNummer,
            $re['net_amount'],
            $re['tax_amount'],
            $re['gross_amount'],
            $re['date'],
            $resStatus,
            $pdfPfadRel,
        ]);
        $ergebnis['rechnungs_nummer'] = $re['rechnungs_nummer'];

        // 5) Confirmation email (optionally with PDF attachments)
        if (konfiguration('beleg_mail_aktiv', '1') === '1' && !empty($r['mail'])) {
            $textrad = "Ihre Reservierung #" . $r['booking_number'] . " ist bestätigt.\n\n"
                . 'Film: ' . (string)($r['films'] ?? '-') . "\n"
                . 'Tickets: ' . (int)($r['quantity']) . "\n"
                . 'Gesamtbetrag: ' . number_format($betrag, 2, ',', '.') . " EUR\n"
                . 'Rechnungsnummer: ' . $re['rechnungs_nummer'] . "\n"
                . ($kundenNummer !== null ? 'Kundennummer: ' . $kundenNummer . "\n" : '')
                . "\nVielen Dank, Ihr CINEHAUS-Team.";
            $anlagen = [];
            if ($pdfBestaetigung !== '') {
                $anlagen[] = ['name' => 'Buchungsbestaetigung.pdf', 'daten' => $pdfBestaetigung];
                $anlagen[] = ['name' => 'Rechnung_' . $re['rechnungs_nummer'] . '.pdf', 'daten' => $pdfRechnung];
            }
            $ergebnis['mail'] = mail_versenden(
                (string)$r['mail'],
                'CINEHAUS – Buchungsbestätigung ' . $r['booking_number'],
                $textrad,
                $anlagen
            );
        }
        $ergebnis['ok'] = true;
    } catch (Throwable $t) {
        $ergebnis['fehler'][] = mb_substr($t->getMessage(), 0, 250);
    }
    return $ergebnis;
}
