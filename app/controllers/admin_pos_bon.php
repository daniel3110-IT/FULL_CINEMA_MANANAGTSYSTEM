<?php

/**
 * Controller: admin_pos_bon — POS receipt print view (Rev. 60A, T2.5).
 * Read-only: loads one KassenZahlung + transaction + booking number for print/reprint.
 */

declare(strict_types=1);

requireRolle('mgmt');

$zahlungId = filter_var($_GET['zahlung'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$bon = null;
$bonDaten = null;
if ($zahlungId !== false) {
    $stmt = pdo()->prepare(
        'SELECT z.id, z.payment_method, z.amount, z.amount_given, z.change_returned, z.terminal_ref,
                z.status, z.created_at,
                t.transaction_id, t.type, t.gross_amount, t.reservation_id,
                r.booking_number, s.pos_session_id, s.opening_balance
         FROM pos_payments z
         JOIN pos_transactions t ON t.transaction_id = z.transaction_id
         JOIN pos_sessions s ON s.pos_session_id = t.pos_session_id
         LEFT JOIN reservations r ON r.reservation_id = t.reservation_id
         WHERE z.id = ?'
    );
    $stmt->execute([$zahlungId]);
    $bon = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($bon !== null) {
        // Rev. 69 (Slice 3): line items + lazy receipt PDF (generate when missing).
        require_once __DIR__ . '/../includes/pos_receipt_pdf.php';
        $bonDaten = pos_bon_daten((int)$zahlungId);
        try {
            pos_bon_pdf_datei((int)$zahlungId);
        } catch (Throwable) {
            // best-effort
        }
    }
}

$renderView = true;
