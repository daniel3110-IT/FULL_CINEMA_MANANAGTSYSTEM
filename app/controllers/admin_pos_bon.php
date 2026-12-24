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
        'SELECT z.ID_KassenZahlung, z.Zahlungsart, z.Betrag, z.Gegeben, z.Rueckgeld, z.TerminalRef,
                z.Status, z.Zeit,
                t.ID_KassenTransaktion, t.Typ, t.BetragBrutto, t.ID_Reservierung,
                r.BuchungsNummer, s.ID_KassenSession, s.Startbestand
         FROM KassenZahlung z
         JOIN KassenTransaktion t ON t.ID_KassenTransaktion = z.ID_KassenTransaktion
         JOIN KassenSession s ON s.ID_KassenSession = t.ID_KassenSession
         LEFT JOIN Reservierung r ON r.ID_Reservierung = t.ID_Reservierung
         WHERE z.ID_KassenZahlung = ?'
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
