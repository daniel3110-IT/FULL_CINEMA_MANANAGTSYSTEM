<?php

/**
 * Rev. 69 (Slice 3): POS receipt PDF endpoint — inline preview or download.
 *
 * Standalone endpoint (not via the page router): streams the generated
 * Kassensystem_Bon-CINEHAUS_<id>.pdf from app/receipts/ (generates lazily
 * when missing). Auth: pos.use (Kasse role; mgmt short-circuits via R-1).
 * Path whitelist mirrors receipt_preview.php (no path injection).
 */

declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/pos_receipt_pdf.php';

session_start_secure();
if (!hat_recht('pos.use')) {
    http_response_code(403);
    exit('Zugriff verweigert: Berechtigung pos.use erforderlich.');
}

$zahlungId = filter_var($_GET['zahlung'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($zahlungId === false) {
    http_response_code(400);
    exit('Ungueltige Zahlungs-ID.');
}

$rel = pos_bon_pdf_datei($zahlungId);
if ($rel === null) {
    http_response_code(404);
    exit('Kein Beleg-PDF fuer diese Zahlung vorhanden.');
}

$datei = realpath(__DIR__ . '/' . $rel);
if (
    $datei === false
    || !str_starts_with($rel, 'receipts/')
    || !str_ends_with($rel, '.pdf')
    || !str_starts_with((string)$datei, __DIR__ . '/receipts/')
) {
    http_response_code(403);
    exit('Datei nicht innerhalb von app/receipts/ gefunden oder unzulaessig.');
}

$disposition = isset($_GET['dl']) ? 'attachment' : 'inline';
$dateiname = 'Kassensystem_Bon-CINEHAUS_' . (int)$zahlungId . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $dateiname . '"');
header('Content-Length: ' . (string)filesize($datei));
header('X-Frame-Options: SAMEORIGIN');
readfile($datei);
exit;
