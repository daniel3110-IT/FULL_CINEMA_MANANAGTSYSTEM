<?php

/**
 * PDF preview viewer for generated receipts (Rev. 26, client request).
 *
 * Standalone endpoint (not via the page router): returns the
 * PDF of an invoice generated under app/receipts/ inline with a Passer header,
 * so the admin panel (?seite=admin_receipts) can embed the preview.
 *
 * Security: mgmt role only; filename exclusively from the DB value
 * (Rechnung.PdfPfad) with whitelist check (receipts/*.pdf) — no path injection.
 */

declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/includes/auth.php';

session_start_secure();

$rechnungId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($rechnungId === false) {
    http_response_code(400);
    exit('Ungültige Rechnungs-ID.');
}

// Rev. P2 (B-13): RBAC permission instead of hard mgmt role. admin_receipts is on
// 'receipts.preview' gemappt; mgmt short-circuited via Regel R-1.
// Rev. 69 (Slice 3): members may view the PDFs of their OWN bookings (auth-scoped).
$darfSehen = hat_recht('receipts.preview');
if (!$darfSehen && benutzer_id() !== null) {
    $eigStmt = pdo()->prepare(
        'SELECT 1 FROM Rechnung re
           JOIN Reservierung r ON r.ID_Reservierung = re.ID_Reservierung
          WHERE re.ID_Rechnung = ? AND r.ID_Benutzer = ?'
    );
    $eigStmt->execute([$rechnungId, (int)benutzer_id()]);
    $darfSehen = $eigStmt->fetchColumn() !== false;
}
if (!$darfSehen) {
    http_response_code(403);
    exit('Zugriff verweigert: Berechtigung receipts.preview erforderlich.');
}

$stmt = pdo()->prepare('SELECT RechnungsNummer, PdfPfad FROM Rechnung WHERE ID_Rechnung = ?');
$stmt->execute([$rechnungId]);
$zeile = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
if ($zeile === null || empty($zeile['PdfPfad'])) {
    http_response_code(404);
    exit('Kein PDF für diese Rechnung hinterlegt (Rev. 26: Beleg muss erzeugt sein).');
}

// whitelist: relative path MUST start with 'receipts/' and end with .pdf;
// the resolved path must lie within app/ (no path traversal).
$relPfad = (string)$zeile['PdfPfad'];
$datei   = realpath(__DIR__ . '/' . $relPfad);
if (
    $datei === false
    || !str_starts_with($relPfad, 'receipts/')
    || !str_ends_with($relPfad, '.pdf')
    || !str_starts_with((string)$datei, __DIR__ . '/receipts/')
) {
    http_response_code(403);
    exit('Datei nicht innerhalb von app/receipts/ gefunden oder unzulässig.');
}

if (!function_exists('audit')) {
    // audit() comes from auth.php (already included); fallback only for completeness.
} else {
    audit('beleg_vorschau_angezeigt', 'Rechnung#' . $rechnungId, (string)$zeile['RechnungsNummer']);
}

// Rev. 69 (Slice 3): optional download via ?dl=1 (default inline preview).
$disposition = isset($_GET['dl']) ? 'attachment' : 'inline';
header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="Beleg_' . preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$zeile['RechnungsNummer']) . '.pdf"');
header('Content-Length: ' . (string)filesize($datei));
header('X-Frame-Options: SAMEORIGIN');
readfile($datei);
exit;
