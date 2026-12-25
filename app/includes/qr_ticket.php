<?php

/**
 * Rev. 53 (P3-2): QR e-ticket generation and validation.
 *
 * Flow: after a booking the seat controller calls qr_hash_fuer_reservierung()
 * which stores a signed JSON payload (HMAC-SHA256) in Reservierung.QrHash.
 * Staff can validate the ticket at `?seite=admin_scan` (admission/box office
 * permission `tickets.scan`): the payload is verified and the reservation is
 * switched to status `abgeholt`.
 *
 * Signing key: derived from KINO_SECRET_KEY via secret_schluessel()
 * (includes/secrets.php). Without a key no QR hash is created (fail-closed).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/secrets.php';

/** Raw HMAC key (binary) or null when KINO_SECRET_KEY is not configured. */
function qr_hmac_schluessel(): ?string
{
    return secret_schluessel();
}

/**
 * Build the signed QR payload for a reservation row.
 * @param array<string,mixed> $reservierung Row from Reservierung
 */
function qr_payload_erzeugen(array $reservierung, string $key): string
{
    $seats = [];
    try {
        $seatStmt = pdo()->prepare(
            'SELECT seat_row, seat_column FROM reservation_seats WHERE reservation_id = ?'
        );
        $seatStmt->execute([(int)$reservierung['reservation_id']]);
        while ($s = $seatStmt->fetch(PDO::FETCH_ASSOC)) {
            $seats[] = [(int)$s['seat_row'], (int)$s['seat_column']];
        }
    } catch (PDOException) {
        // seat table missing → payload without seats still verifies
    }

    $payload = json_encode([
        'r'     => (int)$reservierung['reservation_id'],
        'c'     => (string)($reservierung['booking_number'] ?? ''),
        's'     => (int)($reservierung['screening_id'] ?? 0),
        'seats' => $seats,
        't'     => time(),
    ], JSON_UNESCAPED_UNICODE);

    $hmac = hash_hmac('sha256', (string)$payload, $key);
    return json_encode(['p' => $payload, 'h' => $hmac], JSON_UNESCAPED_SLASHES);
}

/**
 * Validate a QR payload JSON string. Returns the decoded payload or false.
 * Rejects wrong HMAC and payloads older than 24 hours.
 * @return array<string,mixed>|false
 */
function qr_payload_pruefen(string $jsonInput, string $key): array|false
{
    $data = json_decode($jsonInput, true);
    if (!is_array($data) || !isset($data['p'], $data['h'])) {
        return false;
    }
    $expectedHmac = hash_hmac('sha256', (string)$data['p'], $key);
    if (!hash_equals($expectedHmac, (string)$data['h'])) {
        return false;
    }
    $payload = json_decode((string)$data['p'], true);
    if (!is_array($payload)) {
        return false;
    }
    $age = time() - (int)($payload['t'] ?? 0);
    if ($age > 86400) {
        return false;
    }
    return $payload;
}

/**
 * Create and store the QR hash for a reservation (idempotent).
 * Returns the stored payload or null when no key is configured / booking missing.
 */
function qr_hash_fuer_reservierung(int $resId): ?string
{
    $key = qr_hmac_schluessel();
    if ($key === null) {
        return null;
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT reservation_id, screening_id, booking_number, status
               FROM reservations WHERE reservation_id = ?'
        );
        $stmt->execute([$resId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($res)) {
            return null;
        }
        $qrJson = qr_payload_erzeugen($res, $key);
        pdo()->prepare('UPDATE reservations SET qr_hash = ? WHERE reservation_id = ?')->execute([$qrJson, $resId]);
        return $qrJson;
    } catch (PDOException) {
        // QrHash column not migrated yet → no e-ticket, booking unaffected.
        return null;
    }
}

/**
 * Deterministic SVG "QR-style" matrix derived from a SHA-256 hash.
 * (Project rule: no external libraries/CDNs — this is an offline visual code
 * carrying the ticket hash; the scan page validates the pasted payload.)
 */
function qr_svg_erzeugen(string $data, int $size = 150): string
{
    $hash = hash('sha256', $data);
    $gridSize = 21;
    $cellSize = max(1, (int)($size / $gridSize));
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size
        . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '">';
    $svg .= '<rect width="' . $size . '" height="' . $size . '" fill="white"/>';
    $bits = '';
    for ($i = 0; $i < strlen($hash); $i++) {
        $bits .= str_pad(decbin((int)hexdec($hash[$i])), 4, '0', STR_PAD_LEFT);
    }
    $len = strlen($bits);
    $bitIndex = 0;
    for ($row = 0; $row < $gridSize; $row++) {
        for ($col = 0; $col < $gridSize; $col++) {
            $isFinder = ($row < 7 && $col < 7)
                || ($row < 7 && $col >= $gridSize - 7)
                || ($row >= $gridSize - 7 && $col < 7);
            $isDark = $isFinder || ($bits[($bitIndex % $len)] === '1');
            if ($isDark) {
                $svg .= '<rect x="' . ($col * $cellSize) . '" y="' . ($row * $cellSize)
                    . '" width="' . $cellSize . '" height="' . $cellSize . '" fill="black"/>';
            }
            $bitIndex++;
        }
    }
    $svg .= '</svg>';
    return $svg;
}
