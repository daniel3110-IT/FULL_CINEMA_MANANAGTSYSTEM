<?php

/**
 * Controller: admin_webhooks (Rev. 53, P2-1) — Webhook retry queue management.
 * Logic/state only; output: app/views/admin_webhooks.php.
 * The delivery worker already exists: dev_and_test/tes_seed/webhook_cron.php (cron every
 * 5 minutes) processes the queue via webhook_queue_abarbeiten().
 * Rights: mgmt OR permission `webhooks.manage` (route_guard in index.php).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/webhooks.php';

$fehler = [];
$okMeldung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    try {
        if ($aktion === 'retry') {
            $id = (int)($_POST['queue_id'] ?? 0);
            if ($id > 0) {
                pdo()->prepare(
                    'UPDATE webhook_queue SET attempts = 0, next_attempt_at = NOW() WHERE id = ?'
                )->execute([$id]);
                audit('webhook_retry', 'WebhookQueue#' . $id, 'Manual retry scheduled');
                $okMeldung = 'Queue entry scheduled for immediate retry.';
            }
        } elseif ($aktion === 'run_now') {
            $ergebnis = webhook_queue_abarbeiten();
            $okMeldung = sprintf(
                'Worker run: %d delivered, %d still failing.',
                (int)($ergebnis['ok'] ?? 0),
                (int)($ergebnis['failed'] ?? 0)
            );
        } elseif ($aktion === 'clear') {
            pdo()->exec('DELETE FROM webhook_queue');
            audit('webhook_clear', 'webhook_queue', 'Queue cleared manually');
            $okMeldung = 'Webhook queue cleared.';
        }
    } catch (PDOException $e) {
        $fehler[] = 'Database error: ' . $e->getMessage();
    }
}

$queue = [];
$ziele = [];
$letzterLauf = '';
try {
    $queue = pdo()->query(
        'SELECT q.id, q.webhook_id, q.event, q.payload, q.attempts, q.next_attempt_at, w.url
           FROM webhook_queue q
           LEFT JOIN webhooks w ON w.id = q.webhook_id
          ORDER BY q.next_attempt_at ASC
          LIMIT 100'
    )->fetchAll(PDO::FETCH_ASSOC);
    $ziele = pdo()->query('SELECT id, url, is_active FROM webhooks ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $letzterLauf = trim(konfiguration('webhook_last_run'));
} catch (PDOException) {
    $fehler[] = 'Webhook tables are not available (schema not imported?).';
}

$renderView = true;
