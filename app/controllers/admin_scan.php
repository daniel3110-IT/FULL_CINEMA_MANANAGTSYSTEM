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
                    'SELECT r.reservation_id, r.screening_id, r.status, r.booking_number,
                            r.quantity, r.name, a.date, a.screening_time, f.title
                       FROM reservations r
                       LEFT JOIN screenings a ON a.screening_id = r.screening_id
                       LEFT JOIN films f ON f.film_id = a.film_id
                      WHERE r.reservation_id = ?'
                );
                $stmt->execute([$resId]);
                $res = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!is_array($res)) {
                    $fehler[] = 'Reservation not found.';
                } elseif ((string)$res['status'] === 'abgeholt') {
                    $fehler[] = 'This ticket was already redeemed (status: abgeholt).';
                } elseif ((string)$res['status'] === 'storniert') {
                    $fehler[] = 'This reservation was cancelled (storniert).';
                } else {
                    pdo()->prepare('UPDATE reservations SET status = ? WHERE reservation_id = ?')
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
        'SELECT reservation_id, booking_number, status, qr_hash
           FROM reservations
          WHERE qr_hash IS NOT NULL
          ORDER BY reservation_id DESC
          LIMIT 10'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException) {
    // QrHash column missing (schema not migrated) -> list stays empty.
}

$renderView = true;
