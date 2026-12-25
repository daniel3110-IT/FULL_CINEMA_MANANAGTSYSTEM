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
            $stmt = pdo()->prepare('INSERT INTO webhooks (url, event) VALUES (?, ?)');
            $stmt->execute([$url, $event]);
            audit('webhook_hinzugefuegt', '#' . (int)pdo()->lastInsertId(), $url);
            umleitung(seite('admin_api') . '&webhook=1');   // PRG
        }
    }

    if ($aktion === 'webhook_umschalten') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('UPDATE webhooks SET is_active = 1 - is_active WHERE id = ?');
        $stmt->execute([$id]);
        audit('webhook_umschalten', '#' . $id, '');
        umleitung(seite('admin_api') . '&webhook=1');
    }

    if ($aktion === 'webhook_loeschen') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('DELETE FROM webhooks WHERE id = ?');
        $stmt->execute([$id]);
        audit('webhook_geloescht', '#' . $id, '');
        umleitung(seite('admin_api') . '&webhook=1');
    }

    if ($aktion === 'test_senden') {
        $rest = pdo()->query('SELECT id, url FROM webhooks WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
        if ($rest === []) {
            $fehler[] = __t('Kein aktives Webhook-Ziel – bitte zuerst ein Ziel anlegen.', 'No active webhook target – please create a target first.');
        } else {
            $payload = ['reservation' => [
                'reservation_id' => 0, 'Test' => true, 'status' => 'reserviert',
                'Hinweis' => 'Test-Payload aus Admin-Interface → API & Sync',
            ]];
            foreach ($rest as $w) {
                $ergebnis = webhook_senden((string)$w['url'], 'reservierung_geaendert', $payload);
                webhook_log((int)$w['id'], null, $ergebnis['ok'], $ergebnis['info']);
                if ($ergebnis['ok']) {
                    $erfolg[] = 'Ziel #' . (int)$w['id'] . ': ' . $ergebnis['info'];
                } else {
                    $fehler[] = 'Ziel #' . (int)$w['id'] . ': ' . $ergebnis['info'];
                }
            }
            audit('webhook_test_gesendet', 'webhooks', count($rest) . ' Ziel(e)');
        }
    }
}

$webhooks = pdo()->query(
    'SELECT w.id, w.url, w.event, w.is_active, w.created_at,
            (SELECT COUNT(*) FROM webhook_logs l WHERE l.webhook_id = w.id AND l.success = 1) AS ok_laeufe,
            (SELECT COUNT(*) FROM webhook_logs l WHERE l.webhook_id = w.id AND l.success = 0) AS fehler_laeufe
     FROM webhooks w ORDER BY w.id'
)->fetchAll(PDO::FETCH_ASSOC);

$apiLetzteZugriffe = pdo()->query(
    'SELECT created_at, ip_address, endpoint, success FROM api_access_logs ORDER BY id DESC LIMIT 15'
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: display flag from the query string (view reads no request data).
$webhookHinweis = isset($_GET['webhook']);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
