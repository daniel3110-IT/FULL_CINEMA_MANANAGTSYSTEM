<?php

/**
 * CLI: Webhook-Versandlauf (Rev. 9, Phase P14 – ERP/CRM-/Kassen-Sync).
 *
 * Aufruf (z. B. per Cron alle 5 Minuten):
 *   php dev_and_test/tes_seed/webhook_cron.php
 *
 * - Finds reservations that have changed since the last run (configuration
 *   webhook_last_run) (column GeaendertAm, via guarded ALTER
 *   in cinehausdb.sql).
 * - Sendet je aktivem Webhook-Ziel einen HMAC-signierten JSON-POST
 *   (Events reservierung_geaendert / reservierung_storniert, siehe
 *   includes/webhooks.php). Rev. 46 (M-2): delivery failures land in the
 *   WebhookQueue (backoff 5/15/45/120 min) and are retried on every run;
 *   film_geaendert is triggered directly from the film admin interface.
 * - Each delivery lands in WebhookLog; at the end webhook_last_run
 *   is set to now.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php dev_and_test/tes_seed/webhook_cron.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/webhooks.php';

$seit = trim(konfiguration('webhook_last_run'));
if ($seit === '' || strtotime($seit) === false) {
    $seit = date('Y-m-d H:i:s', time() - 86400);   // Erstlauf: letzter Tag
}

$webhooks = pdo()->query('SELECT id, url FROM webhooks WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
if ($webhooks === []) {
    echo "Keine aktiven Webhook-Ziele konfiguriert – Nichts zu tun.\n";
    exit(0);
}

$stmt = pdo()->prepare(
    'SELECT r.reservation_id, r.screening_id, r.quantity, r.status, r.total_price, r.updated_at,
            a.date, a.screening_time, f.title
     FROM reservations r
     LEFT JOIN screenings a ON a.screening_id = r.screening_id
     LEFT JOIN films f ON f.film_id = a.film_id
     WHERE r.updated_at > ?
     ORDER BY r.updated_at
     LIMIT 200'
);
$stmt->execute([$seit]);
$reservierungen = $stmt->fetchAll(PDO::FETCH_ASSOC);

$gesendet = 0;
$fehler   = 0;
foreach ($reservierungen as $res) {
    $payload = ['reservation' => [
        'reservation_id' => (int)$res['reservation_id'],
        'screening_id'  => $res['screening_id'] === null ? null : (int)$res['screening_id'],
        'films'            => $res['title'] ?? null,
        'date'           => $res['date'] ?? null,
        'screening_time'         => $res['screening_time'] ?? null,
        'quantity'          => $res['quantity'] === null ? null : (int)$res['quantity'],
        'status'          => $res['status'],
        'total_price'     => $res['total_price'] === null ? null : (float)$res['total_price'],
        'updated_at'     => $res['updated_at'],
    ]];
    // Rev. 46 (M-2): stornierte Buchungen bekommen ihr eigenes Event.
    $event = (string)$res['status'] === 'storniert' ? 'reservierung_storniert' : 'reservierung_geaendert';
    foreach ($webhooks as $w) {
        $ergebnis = webhook_zustellen((int)$w['id'], (string)$w['url'], $event, $payload, (int)$res['reservation_id']);
        $ergebnis['ok'] ? $gesendet++ : $fehler++;
    }
}

// Rev. 46 (M-2): process due retry entries of the WebhookQueue.
$queueErgebnis = webhook_queue_abarbeiten();

// Update run marker (PRINCIPLE: even with 0 reservations, so the
// window start does not stall forever).
$schluessel = 'webhook_last_run';
$jetzt      = date('Y-m-d H:i:s');
$stmt = pdo()->prepare(
    'INSERT INTO `configurations` (`key_name`, `value`) VALUES (?, ?)
     ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
);
$stmt->execute([$schluessel, $jetzt]);

printf(
    "Webhook-Lauf: %d Zustellungen erfolgreich, %d Fehler (Geprüft ab %s, %d Reservierung(en)).\n",
    $gesendet,
    $fehler,
    $seit,
    count($reservierungen)
);
printf(
    "WebhookQueue: %d Retry(s) erfolgreich, %d weiterhin fehlgeschlagen.\n",
    $queueErgebnis['ok'],
    $queueErgebnis['failed']
);
