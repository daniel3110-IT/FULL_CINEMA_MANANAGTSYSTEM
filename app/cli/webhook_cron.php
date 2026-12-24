<?php

/**
 * CLI: Webhook-Versandlauf (Rev. 9, Phase P14 – ERP/CRM-/Kassen-Sync).
 *
 * Aufruf (z. B. per Cron alle 5 Minuten):
 *   php app/cli/webhook_cron.php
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
    exit("Nur über die Kommandozeile aufrufbar: php cli/webhook_cron.php\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/webhooks.php';

$seit = trim(konfiguration('webhook_last_run'));
if ($seit === '' || strtotime($seit) === false) {
    $seit = date('Y-m-d H:i:s', time() - 86400);   // Erstlauf: letzter Tag
}

$webhooks = pdo()->query('SELECT ID, URL FROM Webhook WHERE Aktiv = 1')->fetchAll(PDO::FETCH_ASSOC);
if ($webhooks === []) {
    echo "Keine aktiven Webhook-Ziele konfiguriert – Nichts zu tun.\n";
    exit(0);
}

$stmt = pdo()->prepare(
    'SELECT r.ID_Reservierung, r.ID_Auffuehrung, r.Anzahl, r.Status, r.GesamtPreis, r.GeaendertAm,
            a.Datum, a.Uhrzeit, f.Titel
     FROM Reservierung r
     LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = r.ID_Auffuehrung
     LEFT JOIN Film f ON f.ID_Film = a.ID_Film
     WHERE r.GeaendertAm > ?
     ORDER BY r.GeaendertAm
     LIMIT 200'
);
$stmt->execute([$seit]);
$reservierungen = $stmt->fetchAll(PDO::FETCH_ASSOC);

$gesendet = 0;
$fehler   = 0;
foreach ($reservierungen as $res) {
    $payload = ['reservation' => [
        'ID_Reservierung' => (int)$res['ID_Reservierung'],
        'ID_Auffuehrung'  => $res['ID_Auffuehrung'] === null ? null : (int)$res['ID_Auffuehrung'],
        'Film'            => $res['Titel'] ?? null,
        'Datum'           => $res['Datum'] ?? null,
        'Uhrzeit'         => $res['Uhrzeit'] ?? null,
        'Anzahl'          => $res['Anzahl'] === null ? null : (int)$res['Anzahl'],
        'Status'          => $res['Status'],
        'GesamtPreis'     => $res['GesamtPreis'] === null ? null : (float)$res['GesamtPreis'],
        'GeaendertAm'     => $res['GeaendertAm'],
    ]];
    // Rev. 46 (M-2): stornierte Buchungen bekommen ihr eigenes Event.
    $event = (string)$res['Status'] === 'storniert' ? 'reservierung_storniert' : 'reservierung_geaendert';
    foreach ($webhooks as $w) {
        $ergebnis = webhook_zustellen((int)$w['ID'], (string)$w['URL'], $event, $payload, (int)$res['ID_Reservierung']);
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
    'INSERT INTO `Konfiguration` (`Schlüssel`, `Wert`) VALUES (?, ?)
     ON DUPLICATE KEY UPDATE `Wert` = VALUES(`Wert`)'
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
