<?php

/**
 * Rev. 69 (Slice 3): POS receipt PDF generation ("Kassensystem_ Bon – CINEHAUS.pdf").
 *
 * Builds a print-ready, light-theme A4 receipt with CINEHAUS branding, cinema
 * details, itemized tickets/seats, snacks/beverages, VAT breakdown, payment
 * method (incl. tendered/change for cash) and a transaction QR-style code.
 * Stored next to the web-booking receipts in app/receipts/ (gitignored).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/numbers.php';
require_once __DIR__ . '/tax_calculator.php';   // Rev. 84 fix: VAT single source
require_once __DIR__ . '/receipt.php';   // beleg_firmen_daten(), beleg_verzeichnis()

/** Load every figure needed for one POS receipt (null when unknown). */
function pos_bon_daten(int $zahlungId): ?array
{
    $stmt = pdo()->prepare(
        'SELECT z.id, z.payment_method, z.amount, z.amount_given, z.change_returned, z.terminal_ref,
                z.status, z.created_at,
                t.transaction_id, t.type, t.gross_amount, t.reservation_id,
                s.pos_session_id, s.opening_balance,
                r.booking_number, r.name AS KundenName, r.mail AS KundenMail, r.quantity AS TicketAnzahl
           FROM pos_payments z
           JOIN pos_transactions t ON t.transaction_id = z.transaction_id
           JOIN pos_sessions s ON s.pos_session_id = t.pos_session_id
           LEFT JOIN reservations r ON r.reservation_id = t.reservation_id
          WHERE z.id = ?'
    );
    $stmt->execute([$zahlungId]);
    $bon = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($bon === null) {
        return null;
    }
    $resId = (int)($bon['reservation_id'] ?? 0);
    $bon['film'] = null;
    $bon['sitze'] = [];
    $bon['snacks'] = [];
    if ($resId > 0) {
        $fStmt = pdo()->prepare(
            'SELECT f.title, a.date, a.screening_time, sa.name AS SaalName
               FROM reservations r
               LEFT JOIN screenings a ON a.screening_id = r.screening_id
               LEFT JOIN films f ON f.film_id = a.film_id
               LEFT JOIN halls sa ON sa.hall_id = a.hall_id
              WHERE r.reservation_id = ?'
        );
        $fStmt->execute([$resId]);
        $bon['film'] = $fStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $sStmt = pdo()->prepare(
            'SELECT seat_row, seat_column FROM reservation_seats WHERE reservation_id = ?'
            . ' ORDER BY seat_row, seat_column'
        );
        $sStmt->execute([$resId]);
        foreach ($sStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $bon['sitze'][] = $s['seat_row'] . '-' . $s['seat_column'];
        }

        $pStmt = pdo()->prepare(
            'SELECT s.name, rp.quantity, rp.unit_price
               FROM reservation_items rp JOIN snacks s ON s.id = rp.snack_id
              WHERE rp.reservation_id = ? ORDER BY s.name'
        );
        $pStmt->execute([$resId]);
        $bon['snacks'] = $pStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    return $bon;
}

/**
 * Deterministic 21x21 QR-style matrix for the receipt (visual code + payload).
 * @return list<list<bool>>
 */
function pos_bon_qr_matrix(string $payload): array
{
    $hash = hash('sha256', $payload, true);
    $size = 21;
    $matrix = [];
    for ($row = 0; $row < $size; $row++) {
        for ($col = 0; $col < $size; $col++) {
            $inFinder = ($col < 7 && $row < 7)
                || ($col >= $size - 7 && $row < 7)
                || ($col < 7 && $row >= $size - 7);
            if ($inFinder) {
                $lx = $col < 7 ? $col : $col - ($size - 7);
                $ly = $row < 7 ? $row : $row - ($size - 7);
                $matrix[$row][$col] = $lx === 0 || $lx === 6 || $ly === 0 || $ly === 6
                    || ($lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4);
                continue;
            }
            $byte = ord($hash[($col + $row * $size) % strlen($hash)]);
            $matrix[$row][$col] = (($byte >> (($col + $row) % 8)) & 1) === 1;
        }
    }
    return $matrix;
}

/** Build the POS receipt PDF bytes (light theme, branded). */
function pos_bon_pdf_bauen(array $d): string
{
    $w = new PdfWriter();
    $firma = beleg_firmen_daten();
    $breite = PdfWriter::SEITE_BREITE;
    $links = 50.0;
    $rechts = $breite - 50.0;

    // Light header band + CINEHAUS brand line
    $w->rechteck(0, PdfWriter::SEITE_HOEHE - 70, $breite, 70, [0.96, 0.965, 0.98]);
    $w->rechteck(0, PdfWriter::SEITE_HOEHE - 74, $breite, 4, [0.898, 0.035, 0.078]);
    $w->text($links, PdfWriter::yObenNachPdf(34), 'CINEHAUS', 22, true);
    $w->text(390, PdfWriter::yObenNachPdf(34), 'Kassensystem - Kassenbon', 11, true);

    // Cinema details (configurable via firma_* keys)
    $y = 98.0;
    foreach (array_filter([$firma['strasse'] ?? '', $firma['ort'] ?? '']) as $zeile) {
        $w->text($links, PdfWriter::yObenNachPdf($y), (string)$zeile, 9);
        $y += 12;
    }
    if (($firma['ust_id'] ?? '') !== '') {
        $w->text($links, PdfWriter::yObenNachPdf($y), 'USt-IdNr.: ' . $firma['ust_id'], 9);
        $y += 12;
    } elseif (($firma['steuernr'] ?? '') !== '') {
        $w->text($links, PdfWriter::yObenNachPdf($y), 'Steuernummer: ' . $firma['steuernr'], 9);
        $y += 12;
    }

    // Meta block (right column)
    $meta = [
        'Bon-Nr.'     => '#' . (int)$d['id'],
        'Transaktion' => '#' . (int)$d['transaction_id'],
        'date'       => date('d.m.Y H:i', strtotime((string)$d['created_at'])),
    ];
    if (!empty($d['booking_number'])) {
        $meta['Buchung'] = (string)$d['booking_number'];
    }
    $my = 98.0;
    foreach ($meta as $label => $wert) {
        $w->text(330, PdfWriter::yObenNachPdf($my), $label . ':', 9);
        $w->text(440, PdfWriter::yObenNachPdf($my), (string)$wert, 9, true);
        $my += 12;
    }

    $y = max($y, $my) + 6;
    $w->linie($links, PdfWriter::yObenNachPdf($y), $rechts, PdfWriter::yObenNachPdf($y));
    $y += 18;

    // Film / showtime / seats
    $film = $d['film'] ?? null;
    $titel = is_array($film) && !empty($film['title']) ? (string)$film['title'] : 'Snack-Verkauf';
    $w->text($links, PdfWriter::yObenNachPdf($y), $titel, 13, true);
    $y += 16;
    if (is_array($film) && !empty($film['date'])) {
        $zeile = date('d.m.Y', strtotime((string)$film['date']))
            . ' ' . substr((string)($film['screening_time'] ?? ''), 0, 5) . ' Uhr'
            . (!empty($film['SaalName']) ? ' - ' . (string)$film['SaalName'] : '');
        $w->text($links, PdfWriter::yObenNachPdf($y), $zeile, 10);
        $y += 13;
    }
    if (!empty($d['sitze'])) {
        $w->text($links, PdfWriter::yObenNachPdf($y), 'Sitze: ' . implode(', ', array_map('strval', $d['sitze'])), 10);
        $y += 13;
    }

    // Itemized lines: tickets + snacks
    $y += 8;
    $w->text($links, PdfWriter::yObenNachPdf($y), 'Position', 9, true);
    $w->text(440, PdfWriter::yObenNachPdf($y), 'amount', 9, true);
    $w->linie($links, PdfWriter::yObenNachPdf($y + 4), $rechts, PdfWriter::yObenNachPdf($y + 4));
    $y += 15;

    $snackSumme = 0.0;
    foreach ((array)$d['snacks'] as $sn) {
        $snackSumme += (int)$sn['quantity'] * (float)$sn['unit_price'];
    }
    $snackSumme = round($snackSumme, 2);
    $gesamt = round((float)$d['amount'], 2);
    $ticketSumme = round(max(0.0, $gesamt - $snackSumme), 2);

    if ($ticketSumme > 0.0) {
        $anzahl = !empty($d['sitze']) ? count($d['sitze']) : (int)($d['TicketAnzahl'] ?? 0);
        $w->text($links, PdfWriter::yObenNachPdf($y), 'Tickets (' . $anzahl . ' Stueck)', 10);
        $w->text(440, PdfWriter::yObenNachPdf($y), number_format($ticketSumme, 2, ',', '.') . ' EUR', 10);
        $y += 14;
    }
    foreach ((array)$d['snacks'] as $sn) {
        $zeileSum = (int)$sn['quantity'] * (float)$sn['unit_price'];
        $label = (int)$sn['quantity'] . 'x ' . (string)$sn['name']
            . ' (' . number_format((float)$sn['unit_price'], 2, ',', '.') . ' EUR)';
        $w->text($links, PdfWriter::yObenNachPdf($y), mb_substr($label, 0, 58), 10);
        $w->text(440, PdfWriter::yObenNachPdf($y), number_format($zeileSum, 2, ',', '.') . ' EUR', 10);
        $y += 14;
        if ($y > 560.0) {
            break;   // one-page receipt: cap very long snack lists
        }
    }

    // VAT breakdown
    $ust = ust_aufschluesselung($gesamt);
    $satz = (string)konfiguration('ust_satz_prozent', '19');
    $y += 6;
    $w->linie($links, PdfWriter::yObenNachPdf($y), $rechts, PdfWriter::yObenNachPdf($y));
    $y += 16;
    $w->text(330, PdfWriter::yObenNachPdf($y), 'Gesamt', 12, true);
    $w->text(440, PdfWriter::yObenNachPdf($y), number_format($gesamt, 2, ',', '.') . ' EUR', 12, true);
    $y += 15;
    $w->text(330, PdfWriter::yObenNachPdf($y), 'Netto', 9);
    $w->text(440, PdfWriter::yObenNachPdf($y), number_format((float)$ust['netto'], 2, ',', '.') . ' EUR', 9);
    $y += 12;
    $w->text(330, PdfWriter::yObenNachPdf($y), 'USt. (' . $satz . ' %)', 9);
    $w->text(440, PdfWriter::yObenNachPdf($y), number_format((float)$ust['ust'], 2, ',', '.') . ' EUR', 9);
    $y += 12;
    $w->text(330, PdfWriter::yObenNachPdf($y), 'Brutto', 9);
    $w->text(440, PdfWriter::yObenNachPdf($y), number_format((float)$ust['brutto'], 2, ',', '.') . ' EUR', 9);
    $y += 18;

    // Payment block (method, tendered/change for cash, terminal ref for card)
    $zahlartLabel = (string)$d['payment_method'] === 'bar' ? 'Barzahlung' : 'EC / Karte';
    $w->text($links, PdfWriter::yObenNachPdf($y), 'Zahlungsart: ' . $zahlartLabel, 10, true);
    $y += 13;
    if ((string)$d['payment_method'] === 'bar') {
        $gegebenTxt = 'Gegeben: ' . number_format((float)$d['amount_given'], 2, ',', '.') . ' EUR';
        $w->text($links, PdfWriter::yObenNachPdf($y), $gegebenTxt, 10);
        $rueckTxt = 'Rueckgeld: ' . number_format((float)$d['change_returned'], 2, ',', '.') . ' EUR';
        $w->text(280, PdfWriter::yObenNachPdf($y), $rueckTxt, 10);
        $y += 13;
    } elseif (!empty($d['terminal_ref'])) {
        $w->text($links, PdfWriter::yObenNachPdf($y), 'Terminal-Ref.: ' . (string)$d['terminal_ref'], 10);
        $y += 13;
    }
    $w->text($links, PdfWriter::yObenNachPdf($y), 'Status: ' . (string)$d['status'], 9);
    $y += 16;

    // Transaction QR-style code + payload (bottom-left)
    $payload = 'CINEHAUS|Z' . (int)$d['id'] . '|T' . (int)$d['transaction_id']
        . '|EUR' . number_format($gesamt, 2, '.', '');
    $matrix = pos_bon_qr_matrix($payload);
    $mod = 3.0;
    $top = max($y, 690.0);
    if ($top > 760.0) {
        $top = 760.0;
    }
    $qx = $links;
    foreach ($matrix as $row => $raster) {
        foreach ($raster as $col => $dunkel) {
            if (!$dunkel) {
                continue;
            }
            $w->rechteck(
                $qx + $col * $mod,
                PdfWriter::SEITE_HOEHE - ($top + ($row + 1) * $mod),
                $mod,
                $mod,
                [0.05, 0.05, 0.05]
            );
        }
    }
    $w->text(140, PdfWriter::yObenNachPdf($top + 12), 'Beleg-Code: ' . $payload, 8);
    $w->text(140, PdfWriter::yObenNachPdf($top + 26), 'Vielen Dank fuer Ihren Besuch!', 9, true);
    $w->text(140, PdfWriter::yObenNachPdf($top + 40), 'CINEHAUS - Kino & Erlebnis', 8);

    return $w->bauen();
}

/** Ensure the receipt PDF exists; returns the relative path (receipts/...pdf) or null. */
function pos_bon_pdf_datei(int $zahlungId, bool $neu = false): ?string
{
    if ($zahlungId < 1) {
        return null;
    }
    $dateiname = 'Kassensystem_Bon-CINEHAUS_' . $zahlungId . '.pdf';
    $ziel = beleg_verzeichnis() . '/' . $dateiname;
    if ($neu || !is_file($ziel)) {
        $daten = pos_bon_daten($zahlungId);
        if ($daten === null) {
            return null;
        }
        // Rev. 69 (live E2E hardening): degrade cleanly when receipts/ is not writable
        // (no PHP warning HTML before headers — the endpoint then answers 404 JSON/text).
        $verz = beleg_verzeichnis();
        if (!is_writable($verz)) {
            error_log('[pos_receipt_pdf] receipt directory not writable: ' . $verz);
            return null;
        }
        try {
            $bytes = pos_bon_pdf_bauen($daten);
            if (@file_put_contents($ziel, $bytes) === false) {
                error_log('[pos_receipt_pdf] write failed: ' . $ziel);
                return null;
            }
        } catch (Throwable $t) {
            error_log('[pos_receipt_pdf] PDF build failed: ' . $t->getMessage());
            return null;
        }
    }
    return is_file($ziel) ? 'receipts/' . $dateiname : null;
}

