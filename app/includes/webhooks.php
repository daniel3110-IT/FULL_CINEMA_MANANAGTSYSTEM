<?php

/**
 * Webhooks (Rev. 9, Phase P14): ausgehende, HMAC-signierte POSTs an externe
 * Systeme (ERP/CRM/Kasse). Admin-Interface: „Admin-Interface → API & Sync" (admin_api);
 * dispatch runs via CLI dev_and_test/tes_seed/webhook_cron.php (e.g. cron every 5 minutes).
 *
 * Sicherheit:
 * - Secret only as env variable (webhook_secret_env) – never in the DB.
 * - Signature header X-Cinehaus-Signatur: HMAC-SHA256 over the JSON body.
 * - Receiver verifies the signature and discards unknown events.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** HMAC secret from env (null if not configured → unsigned POSTs). */
function webhook_geheimnis(): ?string
{
    $env = trim(konfiguration('webhook_secret_env', 'KINO_WEBHOOK_SECRET'));
    if ($env === '') {
        return null;
    }
    $wert = getenv($env);
    return (is_string($wert) && $wert !== '') ? $wert : null;
}

/** Signature for a JSON body (empty if no secret is configured). */
function webhook_signieren(string $body): string
{
    $geheimnis = webhook_geheimnis();
    return $geheimnis === null ? '' : hash_hmac('sha256', $body, $geheimnis);
}

/**
 * Rev. P2 (S-08): eingehende webhooks-Signatur pruefen (konstantzeitlich).
 * Receivers compare the header X-Cinehaus-Signatur with this function.
 * Without a configured secret, false is deliberately returned (fail-closed).
 */
function webhook_pruefen(string $body, string $signatur): bool
{
    $geheimnis = webhook_geheimnis();
    if ($geheimnis === null) {
        return false;
    }
    $erwartet = hash_hmac('sha256', $body, $geheimnis);
    return hash_equals($erwartet, $signatur);
}

/**
 * Send a signed JSON payload to a webhook url.
 * @return array{ok:bool,status:int,info:string}
 */
function webhook_senden(string $url, string $event, array $daten): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'info' => 'PHP-Curl-Erweiterung fehlt.'];
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return ['ok' => false, 'status' => 0, 'info' => 'Ungültige webhooks-url.'];
    }
    $body = json_encode($daten + ['event' => $event, 'created_at' => date('c')], JSON_UNESCAPED_UNICODE);
    $header = ['Content-Type: application/json', 'X-Cinehaus-event: ' . $event];
    $signatur = webhook_signieren((string)$body);
    if ($signatur !== '') {
        $header[] = 'X-Cinehaus-Signatur: ' . $signatur;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => $header,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        // Rev. P2 (Q-8): Verbindungs-Timeout getrennt vom Gesamt-Timeout.
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $roh   = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $fehler = curl_error($ch);
    // Rev. P2 (Q-3): curl_close() entfernt (PHP 8.5 deprecated, seit 8.0 wirkungslos).
    if ($roh === false) {
        error_log('webhooks-Verbindungsfehler (' . $url . '): ' . $fehler);
        return ['ok' => false, 'status' => $status, 'info' => 'Verbindungsfehler: ' . $fehler];
    }
    return [
        'ok'     => $status >= 200 && $status < 300,
        'status' => $status,
        'info'   => 'HTTP ' . $status,
    ];
}

/** Zustellung im webhook_logs festhalten (darf nie brechen). */
function webhook_log(?int $idWebhook, ?int $idReservierung, bool $ok, string $info): void
{
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO webhook_logs (webhook_id, reservation_id, success, info) VALUES (?, ?, ?, ?)'
        );
        $nullWebhook = $idWebhook;
        $nullRes     = $idReservierung;
        $okInt = (int)$ok;
        $stmt->execute([$nullWebhook, $nullRes, $okInt, $info]);
    } catch (PDOException) {
        error_log('webhook_logs-Eintrag fehlgeschlagen: ' . $info);
    }
}

// ---------------------------------------------------------------------------
// Rev. 46 (M-2): retry queue + event broadcast
// ---------------------------------------------------------------------------

/** Backoff in minutes for the given attempt counter (capped at 120 min). */
function webhook_backoff_minuten(int $versuch): int
{
    $stufen = [5, 15, 45, 120];
    return $stufen[min(max(0, $versuch), count($stufen) - 1)];
}

/** Queue a (failed) delivery for retry with exponential backoff. */
function webhook_einreihen(int $idWebhook, string $event, array $daten, int $versuche = 0): void
{
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO webhook_queue (webhook_id, event, payload, attempts, next_attempt_at)
             VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))'
        );
        $stmt->execute([
            $idWebhook,
            $event,
            (string)json_encode($daten, JSON_UNESCAPED_UNICODE),
            $versuche,
            webhook_backoff_minuten($versuche),
        ]);
    } catch (PDOException) {
        error_log('webhook_queue-Eintrag fehlgeschlagen: ' . $event);
    }
}

/**
 * Deliver one event to one webhook; logs the attempt and queues it on failure.
 * @param array<string,mixed> $daten
 * @return array{ok:bool,status:int,info:string}
 */
function webhook_zustellen(
    int $idWebhook,
    string $url,
    string $event,
    array $daten,
    ?int $idReservierung = null
): array {
    $ergebnis = webhook_senden($url, $event, $daten);
    webhook_log($idWebhook, $idReservierung, $ergebnis['ok'], $ergebnis['info'] . ' [' . $event . ']');
    if (!$ergebnis['ok']) {
        webhook_einreihen($idWebhook, $event, $daten);
    }
    return $ergebnis;
}

/**
 * Broadcast an event to every active webhook target (Rev. 46: film_geaendert
 * and other change hooks). Failed deliveries land in webhook_queue.
 * @param array<string,mixed> $daten
 * @return int number of successful deliveries
 */
function webhook_ereignis(string $event, array $daten): int
{
    $ok = 0;
    try {
        $ziele = pdo()->query('SELECT id, url FROM webhooks WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return 0;
    }
    foreach ($ziele as $w) {
        $r = webhook_zustellen((int)$w['id'], (string)$w['url'], $event, $daten);
        if ($r['ok']) {
            $ok++;
        }
    }
    return $ok;
}

/**
 * Retry due queue entries (exponential backoff, max attempts then dropped).
 * @return array{ok:int,failed:int}
 */
function webhook_queue_abarbeiten(int $maxVersuche = 5): array
{
    $ok = 0;
    $fehlgeschlagen = 0;
    try {
        $stmt = pdo()->prepare(
            'SELECT q.id, q.webhook_id, q.event, q.payload, q.attempts, w.url
               FROM webhook_queue q
               JOIN webhooks w ON w.id = q.webhook_id AND w.is_active = 1
              WHERE q.next_attempt_at <= NOW() AND q.attempts < ?
              ORDER BY q.next_attempt_at
              LIMIT 50'
        );
        $stmt->execute([$maxVersuche]);
        $faellig = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return ['ok' => 0, 'failed' => 0];
    }
    foreach ($faellig as $q) {
        $daten = json_decode((string)$q['payload'], true);
        $daten = is_array($daten) ? $daten : [];
        $ergebnis = webhook_senden((string)$q['url'], (string)$q['event'], $daten);
        webhook_log(
            (int)$q['webhook_id'],
            null,
            $ergebnis['ok'],
            $ergebnis['info'] . ' [Retry ' . $q['event'] . ']'
        );
        if ($ergebnis['ok']) {
            pdo()->prepare('DELETE FROM webhook_queue WHERE id = ?')->execute([(int)$q['id']]);
            $ok++;
        } else {
            $versuche = (int)$q['attempts'] + 1;
            if ($versuche >= $maxVersuche) {
                pdo()->prepare('DELETE FROM webhook_queue WHERE id = ?')->execute([(int)$q['id']]);
            } else {
                pdo()->prepare(
                    'UPDATE webhook_queue SET attempts = ?, next_attempt_at = DATE_ADD(NOW(), INTERVAL ? MINUTE)
                      WHERE id = ?'
                )->execute([$versuche, webhook_backoff_minuten($versuche), (int)$q['id']]);
            }
            $fehlgeschlagen++;
        }
    }
    return ['ok' => $ok, 'failed' => $fehlgeschlagen];
}