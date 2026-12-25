<?php

/**
 * Rev. 60A (T2.5): POS atomic checkout — mirrors the insert shape of
 * controllers/seats.php (Reservierung + Res_beinh_Platz), reuses the existing
 * Sitzsperre seat-lock and writes KassenTransaktion + KassenZahlung in ONE transaction.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/seats_lock.php';
require_once __DIR__ . '/pricing_rules.php';
require_once __DIR__ . '/pos_tariff.php';   // Rev. 68 (Slice 1): per-seat tariff factors
require_once __DIR__ . '/pos_snacks.php';   // Rev. 69 (Slice 1): POS snack cart helpers
require_once __DIR__ . '/pos_receipt_pdf.php';   // Rev. 69 (Slice 3): POS receipt PDF
require_once __DIR__ . '/query_cache.php';
require_once __DIR__ . '/pos_payment.php';
require_once __DIR__ . '/pos_payment_client.php';   // Rev. 61: simulator container gateway
require_once __DIR__ . '/pos_session.php';

/**
 * @param list<string> $sitze seat keys "Reihe-Spalte"
 * @param array<string,string> $tarife optional seat-key => tariff key map (Rev. 68)
 * @param array<int,int> $snacks optional snack cart map Snack-ID => quantity (Rev. 69)
 * @return array{ok: bool, fehler?: string, summe: float, rueckgeld: float,
 *               zahlung_id?: int, transaktion_id?: int, reservierung_id?: int}
 */
function pos_buchung_abschliessen(int $auffuehrungId, array $sitze, string $zahlungsart, float $gegeben, int $benutzerId, array $tarife = [], array $snacks = []): array
{
    if (!in_array($zahlungsart, ['bar', 'karte'], true)) {
        return ['ok' => false, 'fehler' => __t('Unbekannte Zahlungsart.', 'Unknown payment type.'), 'summe' => 0.0, 'rueckgeld' => 0.0];
    }
    if ($sitze === []) {
        return ['ok' => false, 'fehler' => __t('Keine Sitze ausgewählt.', 'No seats selected.'), 'summe' => 0.0, 'rueckgeld' => 0.0];
    }

    // Screening + hall
    $stmt = pdo()->prepare('SELECT a.screening_id, a.hall_id, a.date, a.screening_time FROM screenings a WHERE a.screening_id = ?');
    $stmt->execute([$auffuehrungId]);
    $vorstellung = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($vorstellung === null) {
        return ['ok' => false, 'fehler' => __t('Vorstellung nicht gefunden.', 'Screening not found.'), 'summe' => 0.0, 'rueckgeld' => 0.0];
    }
    $idSaal = (int)$vorstellung['hall_id'];

    // Seat catalogue + prices (server-side)
    $saalStmt = pdo()->prepare(
        'SELECT p.seat_row, p.seat_column, k.price, p.seat_type
         FROM seats p JOIN seat_classes k ON k.seat_class_id = p.seat_class_id
         WHERE p.hall_id = ?'
    );
    $saalStmt->execute([$idSaal]);
    $preise = [];
    $paarZuschlag = (float)konfiguration('paar_zuschlag', '0');
    while ($s = $saalStmt->fetch(PDO::FETCH_ASSOC)) {
        $preis = (float)$s['price'];
        if ((string)$s['seat_type'] === 'paar') {
            $preis += $paarZuschlag;
        }
        $preise[$s['seat_row'] . '-' . $s['seat_column']] = $preis;
    }

    // Already booked seats for this screening
    $belegtStmt = pdo()->prepare('SELECT seat_row, seat_column FROM reservation_seats WHERE screening_id = ?');
    $belegtStmt->execute([$auffuehrungId]);
    $belegt = [];
    while ($z = $belegtStmt->fetch(PDO::FETCH_ASSOC)) {
        $belegt[$z['seat_row'] . '-' . $z['seat_column']] = true;
    }

    // Own active holds (5-minute TTL, same rule as includes/seats_lock.php)
    $sperreStmt = pdo()->prepare(
        'SELECT seat_row, seat_column FROM seat_locks
         WHERE screening_id = ? AND member_id = ? AND created_at >= (NOW() - INTERVAL 5 MINUTE)'
    );
    $sperreStmt->execute([$auffuehrungId, $benutzerId]);
    $meineSperren = [];
    while ($z = $sperreStmt->fetch(PDO::FETCH_ASSOC)) {
        $meineSperren[$z['seat_row'] . '-' . $z['seat_column']] = true;
    }

    $gueltige = [];
    $summe = 0.0;
    $tagNr = (int)date('N', strtotime((string)$vorstellung['date']));
    foreach ($sitze as $schluessel) {
        if (!isset($preise[$schluessel])) {
            return ['ok' => false, 'fehler' => __t('Sitz existiert nicht im Saal: ', 'Seat does not exist in the hall: ') . $schluessel, 'summe' => 0.0, 'rueckgeld' => 0.0];
        }
        if (isset($belegt[$schluessel])) {
            return ['ok' => false, 'fehler' => __t('Sitz ist bereits belegt: ', 'Seat is already booked: ') . $schluessel, 'summe' => 0.0, 'rueckgeld' => 0.0];
        }
        if (!isset($meineSperren[$schluessel])) {
            return ['ok' => false, 'fehler' => __t('Sitzreservierung abgelaufen – bitte Saalplan neu laden.', 'Seat hold expired – please reload the seat map.'), 'summe' => 0.0, 'rueckgeld' => 0.0];
        }
        $basis = dynamischen_preis_berechnen($preise[$schluessel], $auffuehrungId, $tagNr, (string)$vorstellung['screening_time']);
        $summe += pos_tarif_preis($basis, (string)($tarife[$schluessel] ?? 'erwachsen'));
        $gueltige[$schluessel] = true;
    }

    // Rev. 69 (Slice 1): optional snack add-ons — validated server-side (DB prices).
    $snackInfo = pos_snacks_positionen($snacks);
    if ($snackInfo['fehler'] !== []) {
        return [
            'ok' => false,
            'fehler' => implode(' ', array_map('strval', $snackInfo['fehler'])),
            'summe' => 0.0,
            'rueckgeld' => 0.0,
        ];
    }
    $snackSumme = round((float)$snackInfo['summe'], 2);
    $summe = round($summe + $snackSumme, 2);

    // Rev. 97: cash tendered is optional — an empty numpad field defaults to the
    // exact total (no more "cash not sufficient" failures on missing input).
    if ($zahlungsart === 'bar' && $gegeben <= 0.0) {
        $gegeben = $summe;
    }
    $gegeben = round($gegeben, 2);

    // Payment validation (before the transaction) — Rev. 61: routes through the
    // cinehaus-pos-simulator container when the pos_sim flag is ON, else local helpers.
    $zahlung = pos_zahlung_gateway($zahlungsart, $summe, $gegeben);
    if (!$zahlung['ok']) {
        return ['ok' => false, 'fehler' => (string)($zahlung['fehler'] ?? 'Zahlung fehlgeschlagen.'), 'summe' => $summe, 'rueckgeld' => 0.0];
    }

    // Session: use the open one, otherwise open automatically (float 0)
    $session = pos_session_offen($benutzerId);
    $sessionId = $session !== null ? (int)$session['pos_session_id'] : pos_session_eroeffnen($benutzerId, 0.0);

    $b = benutzer();
    $name = trim((string)($b['name'] ?? '')) !== '' ? (string)$b['name'] : 'Kassensystem';
    $mail = trim((string)($b['email'] ?? '')) !== '' ? (string)$b['email'] : 'kasse@cinehaus.local';

    pdo()->beginTransaction();
    try {
        $resStmt = pdo()->prepare(
            'INSERT INTO reservations (screening_id, member_id, name, mail, quantity, total_price, voucher_id)
             VALUES (?, ?, ?, ?, ?, ?, NULL)'
        );
        $resStmt->execute([$auffuehrungId, $benutzerId, $name, $mail, count($gueltige), $summe]);
        $resId = (int)pdo()->lastInsertId();

        $platzStmt = pdo()->prepare(
            'INSERT INTO reservation_seats (reservation_id, screening_id, seat_row, seat_column) VALUES (?, ?, ?, ?)'
        );
        foreach (array_keys($gueltige) as $schluessel) {
            [$reihe, $spalte] = array_map('intval', explode('-', $schluessel));
            $platzStmt->execute([$resId, $auffuehrungId, $reihe, $spalte]);
        }

        // Rev. 69 (Slice 1): snack line items (snapshot unit price at sale time).
        if ($snackInfo['positionen'] !== []) {
            $rpStmt = pdo()->prepare(
                'INSERT INTO reservation_items (reservation_id, snack_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($snackInfo['positionen'] as $spos) {
                $rpStmt->execute([$resId, (int)$spos['id'], (int)$spos['quantity'], (float)$spos['unit_price']]);
            }
        }

        $trStmt = pdo()->prepare(
            'INSERT INTO pos_transactions (pos_session_id, reservation_id, member_id, type, gross_amount, currency)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $typ = $snackInfo['positionen'] !== [] ? 'combo' : 'ticket';
        $trStmt->execute([$sessionId, $resId, $benutzerId, $typ, $summe, 'EUR']);
        $transaktionId = (int)pdo()->lastInsertId();

        $zStmt = pdo()->prepare(
            'INSERT INTO pos_payments (transaction_id, payment_method, amount, amount_given, change_returned, terminal_ref, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        // Rev. 97: strict dot-decimal strings for DECIMAL inserts (never locale
        // commas — a comma string would fail the SQL insert or round wrong).
        $zStmt->execute([
            $transaktionId,
            $zahlungsart,
            number_format($summe, 2, '.', ''),
            $zahlungsart === 'bar' ? number_format($gegeben, 2, '.', '') : null,
            $zahlungsart === 'bar' ? number_format((float)$zahlung['rueckgeld'], 2, '.', '') : null,
            $zahlungsart === 'karte' ? (string)($zahlung['terminal_ref'] ?? '') : null,
            $zahlungsart === 'karte' ? 'simuliert' : 'bestaetigt',
        ]);
        $zahlungId = (int)pdo()->lastInsertId();

        pdo()->commit();
    } catch (Throwable $e) {
        pdo()->rollBack();
        $code = $e instanceof PDOException ? (int)($e->errorInfo[1] ?? 0) : 0;
        $fehler = $code === 1062
            ? __t('Mindestens ein Sitz wurde gerade belegt. Bitte neue Auswahl treffen.', 'At least one seat was just booked. Please choose again.')
            : __t('Buchung fehlgeschlagen – keine Änderung gespeichert.', 'Booking failed – no changes saved.');
        return ['ok' => false, 'fehler' => $fehler, 'summe' => $summe, 'rueckgeld' => 0.0];
    }

    sitz_entsperren($auffuehrungId, array_keys($gueltige));
    query_cache_invalidieren('stats');

    // Rev. 69 (Slice 3): persist the branded receipt PDF (best-effort, never breaks the sale).
    try {
        pos_bon_pdf_datei($zahlungId, true);
    } catch (Throwable) {
        // pos_bon_pdf_datei logs internally; the sale stays committed.
    }

    return [
        'ok' => true,
        'summe' => $summe,
        'rueckgeld' => $zahlungsart === 'bar' ? (float)$zahlung['rueckgeld'] : 0.0,
        'zahlung_id' => $zahlungId,
        'transaktion_id' => $transaktionId,
        'reservierung_id' => $resId,
        'snack_summe' => $snackSumme,
    ];
}

/**
 * Rev. 69 (Slice 1): standalone snack sale (no seats) — atomic transaction.
 *
 * A snack-only order is stored as an order row (Reservierung without screening)
 * so the Res_position line items stay attached to a persistent order record.
 *
 * @param array<int,int> $snacks Snack-ID => quantity
 * @return array{ok: bool, fehler?: string, summe: float, rueckgeld: float,
 *               zahlung_id?: int, transaktion_id?: int, reservierung_id?: int}
 */
function pos_snack_verkauf_abschliessen(array $snacks, string $zahlungsart, float $gegeben, int $benutzerId): array
{
    if (!in_array($zahlungsart, ['bar', 'karte'], true)) {
        return ['ok' => false, 'fehler' => __t('Unbekannte Zahlungsart.', 'Unknown payment type.'), 'summe' => 0.0, 'rueckgeld' => 0.0];
    }
    $snackInfo = pos_snacks_positionen($snacks);
    if ($snackInfo['fehler'] !== []) {
        return [
            'ok' => false,
            'fehler' => implode(' ', array_map('strval', $snackInfo['fehler'])),
            'summe' => 0.0,
            'rueckgeld' => 0.0,
        ];
    }
    if ($snackInfo['positionen'] === []) {
        return ['ok' => false, 'fehler' => __t('Keine Snacks ausgewählt.', 'No snacks selected.'), 'summe' => 0.0, 'rueckgeld' => 0.0];
    }
    $summe = round((float)$snackInfo['summe'], 2);

    // Rev. 97: same cash default as the seat checkout — empty means exact.
    if ($zahlungsart === 'bar' && $gegeben <= 0.0) {
        $gegeben = $summe;
    }
    $gegeben = round($gegeben, 2);

    $zahlung = pos_zahlung_gateway($zahlungsart, $summe, $gegeben);
    if (!$zahlung['ok']) {
        return ['ok' => false, 'fehler' => (string)($zahlung['fehler'] ?? 'Zahlung fehlgeschlagen.'), 'summe' => $summe, 'rueckgeld' => 0.0];
    }

    $session = pos_session_offen($benutzerId);
    $sessionId = $session !== null ? (int)$session['pos_session_id'] : pos_session_eroeffnen($benutzerId, 0.0);

    $b = benutzer();
    $name = trim((string)($b['name'] ?? '')) !== '' ? (string)$b['name'] : 'Kassensystem';
    $mail = trim((string)($b['email'] ?? '')) !== '' ? (string)$b['email'] : 'kasse@cinehaus.local';

    pdo()->beginTransaction();
    try {
        $resStmt = pdo()->prepare(
            'INSERT INTO reservations (screening_id, member_id, name, mail, quantity, total_price, voucher_id)
             VALUES (NULL, ?, ?, ?, 0, ?, NULL)'
        );
        $resStmt->execute([$benutzerId, $name, $mail, $summe]);
        $resId = (int)pdo()->lastInsertId();

        $rpStmt = pdo()->prepare(
            'INSERT INTO reservation_items (reservation_id, snack_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
        );
        foreach ($snackInfo['positionen'] as $spos) {
            $rpStmt->execute([$resId, (int)$spos['id'], (int)$spos['quantity'], (float)$spos['unit_price']]);
        }

        $trStmt = pdo()->prepare(
            'INSERT INTO pos_transactions (pos_session_id, reservation_id, member_id, type, gross_amount, currency)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $trStmt->execute([$sessionId, $resId, $benutzerId, 'snack', $summe, 'EUR']);
        $transaktionId = (int)pdo()->lastInsertId();

        $zStmt = pdo()->prepare(
            'INSERT INTO pos_payments (transaction_id, payment_method, amount, amount_given, change_returned, terminal_ref, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        // Rev. 97: strict dot-decimal strings (see seat checkout above).
        $zStmt->execute([
            $transaktionId,
            $zahlungsart,
            number_format($summe, 2, '.', ''),
            $zahlungsart === 'bar' ? number_format($gegeben, 2, '.', '') : null,
            $zahlungsart === 'bar' ? number_format((float)$zahlung['rueckgeld'], 2, '.', '') : null,
            $zahlungsart === 'karte' ? (string)($zahlung['terminal_ref'] ?? '') : null,
            $zahlungsart === 'karte' ? 'simuliert' : 'bestaetigt',
        ]);
        $zahlungId = (int)pdo()->lastInsertId();

        pdo()->commit();
    } catch (Throwable $e) {
        pdo()->rollBack();
        return [
            'ok' => false,
            'fehler' => __t('Verkauf fehlgeschlagen – keine Änderung gespeichert.', 'Sale failed – no changes saved.'),
            'summe' => $summe,
            'rueckgeld' => 0.0,
        ];
    }

    query_cache_invalidieren('stats');

    // Rev. 69 (Slice 3): persist the branded receipt PDF (best-effort, never breaks the sale).
    try {
        pos_bon_pdf_datei($zahlungId, true);
    } catch (Throwable) {
        // pos_bon_pdf_datei logs internally; the sale stays committed.
    }

    return [
        'ok' => true,
        'summe' => $summe,
        'rueckgeld' => $zahlungsart === 'bar' ? (float)$zahlung['rueckgeld'] : 0.0,
        'zahlung_id' => $zahlungId,
        'transaktion_id' => $transaktionId,
        'reservierung_id' => $resId,
    ];
}
