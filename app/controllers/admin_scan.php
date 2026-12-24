<?php

/**
 * Controller: admin_scan (Rev. 54) — QR e-ticket validation for staff.
 * Accepts a signed QR payload (Reservierung.QrHash) and switches the
 * reservation to status abgeholt (collected). Logic: includes/qr_ticket.php.
 * Rights: mgmt OR permission tickets.scan (route_guard in index.php).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/qr_ticket.php';

$fehler = [];
$erfolg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $payload = trim((string)($_POST['qr_payload'] ?? ''));
    $key = qr_hmac_schluessel();

    if ($key === null) {
        $fehler[] = 'QR signing key (KINO_SECRET_KEY) is not configured.';
    } elseif ($payload === '') {
        $fehler[] = 'Please paste the QR payload.';
    } else {
        $daten = qr_payload_pruefen($payload, $key);
        if ($daten === false) {
            $fehler[] = 'Invalid QR code (signature mismatch or older than 24 hours).';
        } else {
            $resId = (int)($daten['r'] ?? 0);
            try {
                $stmt = pdo()->prepare(
                    'SELECT r.ID_Reservierung, r.ID_Auffuehrung, r.Status, r.BuchungsNummer,
                            r.Anzahl, r.Name, a.Datum, a.Uhrzeit, f.Titel
                       FROM Reservierung r
                       LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = r.ID_Auffuehrung
                       LEFT JOIN Film f ON f.ID_Film = a.ID_Film
                      WHERE r.ID_Reservierung = ?'
                );
                $stmt->execute([$resId]);
                $res = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!is_array($res)) {
                    $fehler[] = 'Reservation not found.';
                } elseif ((string)$res['Status'] === 'abgeholt') {
                    $fehler[] = 'This ticket was already redeemed (status: abgeholt).';
                } elseif ((string)$res['Status'] === 'storniert') {
                    $fehler[] = 'This reservation was cancelled (storniert).';
                } else {
                    pdo()->prepare('UPDATE Reservierung SET Status = ? WHERE ID_Reservierung = ?')
                        ->execute(['abgeholt', $resId]);
                    audit('ticket_scan', 'Reservierung#' . $resId, 'QR e-ticket redeemed at door');
                    $erfolg = $res;
                }
            } catch (PDOException $e) {
                $fehler[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

$letzte = [];
try {
    $letzte = pdo()->query(
        'SELECT ID_Reservierung, BuchungsNummer, Status, QrHash
           FROM Reservierung
          WHERE QrHash IS NOT NULL
          ORDER BY ID_Reservierung DESC
          LIMIT 10'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException) {
    // QrHash column missing (schema not migrated) -> list stays empty.
}

$renderView = true;
