<?php

/**
 * Controller: admin_api (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_api.php.
 * Admin-Interface: REST-API & Sync (Rev. 9, Phase P13/P14).
 * - Shows the status of the external interface app/api/index.php
 *   (token only as env variable – the value itself is never in the DB).
 * - Manage webhooks (ERP/CRM/POS): create/activate/delete target URLs
 *   and send a test payload (HMAC-signed, see includes/webhooks.php).
 * - Dispatch run + CSV exports run via CLI (cron hints on the page).
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/webhooks.php';

$fehler = [];
$erfolg = [];

// Base URL of the REST API (DocumentRoot points to app/, api/ lies below).
$schema = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
$host   = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
$pfad   = rtrim((string)dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
$apiUrl = $schema . '://' . $host . $pfad . '/api/index.php';

$tokenEnv  = trim(konfiguration('api_token_env', 'KINO_API_TOKEN'));
$tokenBereit = $tokenEnv !== '' && (string)getenv($tokenEnv) !== '';
$secretBereit = webhook_geheimnis() !== null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'webhook_hinzufuegen') {
        $url = trim((string)($_POST['url'] ?? ''));
        if (
            !filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(substr($url, 0, 7), ['http://', 'https://'], true)
        ) {
            $fehler[] = __t('Bitte eine gültige http(s)-URL als Webhook-Ziel angeben.', 'Please enter a valid http(s) URL as webhook target.');
        } else {
            $event = 'reservierung_geaendert';
            $stmt = pdo()->prepare('INSERT INTO Webhook (URL, Event) VALUES (?, ?)');
            $stmt->execute([$url, $event]);
            audit('webhook_hinzugefuegt', '#' . (int)pdo()->lastInsertId(), $url);
            umleitung(seite('admin_api') . '&webhook=1');   // PRG
        }
    }

    if ($aktion === 'webhook_umschalten') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('UPDATE Webhook SET Aktiv = 1 - Aktiv WHERE ID = ?');
        $stmt->execute([$id]);
        audit('webhook_umschalten', '#' . $id, '');
        umleitung(seite('admin_api') . '&webhook=1');
    }

    if ($aktion === 'webhook_loeschen') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('DELETE FROM Webhook WHERE ID = ?');
        $stmt->execute([$id]);
        audit('webhook_geloescht', '#' . $id, '');
        umleitung(seite('admin_api') . '&webhook=1');
    }

    if ($aktion === 'test_senden') {
        $rest = pdo()->query('SELECT ID, URL FROM Webhook WHERE Aktiv = 1')->fetchAll(PDO::FETCH_ASSOC);
        if ($rest === []) {
            $fehler[] = __t('Kein aktives Webhook-Ziel – bitte zuerst ein Ziel anlegen.', 'No active webhook target – please create a target first.');
        } else {
            $payload = ['reservation' => [
                'ID_Reservierung' => 0, 'Test' => true, 'Status' => 'reserviert',
                'Hinweis' => 'Test-Payload aus Admin-Interface → API & Sync',
            ]];
            foreach ($rest as $w) {
                $ergebnis = webhook_senden((string)$w['URL'], 'reservierung_geaendert', $payload);
                webhook_log((int)$w['ID'], null, $ergebnis['ok'], $ergebnis['info']);
                if ($ergebnis['ok']) {
                    $erfolg[] = 'Ziel #' . (int)$w['ID'] . ': ' . $ergebnis['info'];
                } else {
                    $fehler[] = 'Ziel #' . (int)$w['ID'] . ': ' . $ergebnis['info'];
                }
            }
            audit('webhook_test_gesendet', 'Webhook', count($rest) . ' Ziel(e)');
        }
    }
}

$webhooks = pdo()->query(
    'SELECT w.ID, w.URL, w.Event, w.Aktiv, w.Erstellt,
            (SELECT COUNT(*) FROM WebhookLog l WHERE l.ID_Webhook = w.ID AND l.Erfolg = 1) AS ok_laeufe,
            (SELECT COUNT(*) FROM WebhookLog l WHERE l.ID_Webhook = w.ID AND l.Erfolg = 0) AS fehler_laeufe
     FROM Webhook w ORDER BY w.ID'
)->fetchAll(PDO::FETCH_ASSOC);

$apiLetzteZugriffe = pdo()->query(
    'SELECT Zeit, IP, Endpunkt, Erfolg FROM ApiZugriff ORDER BY ID DESC LIMIT 15'
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: display flag from the query string (view reads no request data).
$webhookHinweis = isset($_GET['webhook']);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
