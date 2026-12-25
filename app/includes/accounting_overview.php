<?php

/**
 * Rev. 69 (Slice 5): accounting aggregates for Management -> Buchungen / Rechnungswesen.
 *
 * - accounting_alle_buchungen(): unified booking list (web guest / web member / POS).
 * - accounting_mitglied_umsatz(): CINEHAUS membership revenue (monthly + annual, member-attributed).
 *
 * Read-only helpers; every query degrades gracefully (empty/zeroed) when optional
 * tables are not migrated.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/**
 * Unified booking list: website guest + website member + POS transactions (newest first).
 * @return list<array<string,mixed>>
 */
function accounting_alle_buchungen(int $limit = 150): array
{
    $zeilen = [];

    // Website bookings = reservations that have no POS transaction (guest or member).
    try {
        $web = pdo()->query(
            "SELECT r.reservation_id, r.booking_number, r.name, r.mail, r.quantity,
                    r.total_price, r.status,
                    re.id, re.invoice_number, re.date, re.pdf_path, re.status AS RechnungStatus,
                    CASE WHEN r.member_id IS NULL THEN 'guest' ELSE 'member' END AS kundentyp
               FROM reservations r
               LEFT JOIN invoices re ON re.reservation_id = r.reservation_id
              WHERE r.screening_id IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM pos_transactions kt WHERE kt.reservation_id = r.reservation_id)
              ORDER BY r.reservation_id DESC
              LIMIT " . max(1, $limit)
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $web = [];
    }
    foreach ($web as $w) {
        $zeilen[] = [
            'quelle' => (string)$w['kundentyp'] === 'member' ? 'web_member' : 'web_guest',
            'zeit' => !empty($w['date']) ? ((string)$w['date'] . ' 00:00:00') : '',
            'buchung' => (string)($w['booking_number'] ?? ('#' . (int)$w['reservation_id'])),
            'kunde' => trim((string)($w['name'] ?? '') . ' ' . (string)($w['mail'] ?? '')),
            'typ' => 'web',
            'zahlungsart' => '',
            'betrag' => (float)($w['total_price'] ?? 0),
            'status' => (string)($w['RechnungStatus'] ?? $w['status'] ?? ''),
            'pdf_link' => (!empty($w['pdf_path']) && !empty($w['id']))
                ? '../receipt_preview.php?id=' . (int)$w['id']
                : '',
        ];
    }

    // POS transactions (tickets, snacks, combos).
    try {
        $pos = pdo()->query(
            'SELECT t.transaction_id, t.type, t.gross_amount, t.created_at,
                    z.payment_method, z.id, z.status, r.booking_number
               FROM pos_transactions t
               JOIN pos_payments z ON z.transaction_id = t.transaction_id
               LEFT JOIN reservations r ON r.reservation_id = t.reservation_id
              ORDER BY t.transaction_id DESC
              LIMIT ' . max(1, $limit)
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $pos = [];
    }
    foreach ($pos as $p) {
        $zeilen[] = [
            'quelle' => 'pos',
            'zeit' => (string)($p['created_at'] ?? ''),
            'buchung' => (string)($p['booking_number'] ?? ('POS#' . (int)$p['transaction_id'])),
            'kunde' => 'Kassensystem',
            'typ' => (string)$p['type'],
            'zahlungsart' => (string)$p['payment_method'],
            'betrag' => (float)$p['gross_amount'],
            'status' => (string)$p['status'],
            'pdf_link' => '../pos_bon_pdf.php?zahlung=' . (int)$p['id'],
        ];
    }

    usort($zeilen, static fn(array $a, array $b): int => strcmp($b['zeit'], $a['zeit']));
    return array_slice($zeilen, 0, max(1, $limit));
}

/**
 * CINEHAUS membership program revenue analytics (monthly + annual recurring).
 *
 * @return array{aktive_mitglieder:int, abos_monat:int, abos_jahr:int,
 *               monat_summe:float, jahr_summe:float, mrr:float, arr:float,
 *               mitglied_gesamt_umsatz:float, mitglied_snack_umsatz:float,
 *               mitglied_ticket_umsatz:float}
 */
function accounting_mitglied_umsatz(): array
{
    $out = [
        'aktive_mitglieder' => 0,
        'abos_monat' => 0,
        'abos_jahr' => 0,
        'monat_summe' => 0.0,
        'jahr_summe' => 0.0,
        'mrr' => 0.0,
        'arr' => 0.0,
        'mitglied_gesamt_umsatz' => 0.0,
        'mitglied_snack_umsatz' => 0.0,
        'mitglied_ticket_umsatz' => 0.0,
    ];

    // Active subscriptions (aktiv / gekuendigt = still paid until period end).
    try {
        $stmt = pdo()->query(
            "SELECT type, COUNT(*) AS n, COALESCE(SUM(price), 0) AS s
               FROM subscriptions
              WHERE status IN ('aktiv', 'gekuendigt') AND valid_until >= CURDATE()
              GROUP BY type"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ((string)$row['type'] === 'monat') {
                $out['abos_monat'] = (int)$row['n'];
                $out['monat_summe'] = round((float)$row['s'], 2);
            } elseif ((string)$row['type'] === 'jahr') {
                $out['abos_jahr'] = (int)$row['n'];
                $out['jahr_summe'] = round((float)$row['s'], 2);
            }
        }
        $countStmt = pdo()->query(
            "SELECT COUNT(DISTINCT member_id) FROM subscriptions
              WHERE status IN ('aktiv', 'gekuendigt') AND valid_until >= CURDATE()"
        );
        $out['aktive_mitglieder'] = (int)$countStmt->fetchColumn();
    } catch (PDOException) {
        // MitgliedAbo not migrated — zeroed analytics.
    }
    $out['mrr'] = round($out['monat_summe'] + $out['jahr_summe'] / 12.0, 2);
    $out['arr'] = round($out['monat_summe'] * 12.0 + $out['jahr_summe'], 2);

    // Member-attributed booking revenue (bookings by users with a membership).
    try {
        $stmt = pdo()->query(
            "SELECT COALESCE(SUM(r.total_price), 0)
               FROM reservations r
               JOIN members b ON b.member_id = r.member_id
              WHERE b.membership_type IN ('monat', 'jahr')"
        );
        $out['mitglied_gesamt_umsatz'] = round((float)$stmt->fetchColumn(), 2);
    } catch (PDOException) {
        $out['mitglied_gesamt_umsatz'] = 0.0;
    }
    try {
        $stmt = pdo()->query(
            "SELECT COALESCE(SUM(rp.quantity * rp.unit_price), 0)
               FROM reservation_items rp
               JOIN reservations r ON r.reservation_id = rp.reservation_id
               JOIN members b ON b.member_id = r.member_id
              WHERE b.membership_type IN ('monat', 'jahr')"
        );
        $out['mitglied_snack_umsatz'] = round((float)$stmt->fetchColumn(), 2);
    } catch (PDOException) {
        $out['mitglied_snack_umsatz'] = 0.0;
    }
    $out['mitglied_ticket_umsatz'] = round(
        max(0.0, $out['mitglied_gesamt_umsatz'] - $out['mitglied_snack_umsatz']),
        2
    );

    return $out;
}
