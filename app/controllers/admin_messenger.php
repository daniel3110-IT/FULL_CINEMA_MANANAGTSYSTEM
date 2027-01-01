<?php

/**
 * Rev. 108: Controller admin_messenger — WhatsApp/messenger broadcasts.
 * RBAC: marketing.manage. Output: views/admin_messenger.php. (Opt-in, DSGVO.)
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_ads_lib.php';

$erfolg = [];
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if (($_POST['aktion'] ?? '') === 'create') {
        $text = trim((string)($_POST['message_text'] ?? ''));
        if ($text === '') {
            $fehler[] = __t('Nachrichtentext erforderlich.', 'Message text required.');
        } else {
            try {
                pdo()->prepare(
                    'INSERT INTO messenger_broadcasts (message_text, media_path, deep_link, target_audience, scheduled_at, status, opt_in_required)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    mb_substr($text, 0, 1000),
                    (string)($_POST['media_path'] ?? ''),
                    mb_substr((string)($_POST['deep_link'] ?? ''), 0, 255),
                    json_encode(['segment' => (string)($_POST['segment'] ?? 'opt_in')]),
                    ($_POST['scheduled_at'] ?? '') ?: null,
                    'draft',
                    isset($_POST['opt_in_required']) ? 1 : 0,
                ]);
                if (function_exists('audit')) {
                    audit('messenger_broadcast_create', 'messenger_broadcasts', 'len=' . strlen($text));
                }
                // Rev. 124: return to the hub tab when embedded, else the standalone page.
                umleitung(!empty($GLOBALS['mkt_hub_tab'])
                    ? seite('admin_marketing', ['tab' => (string)$GLOBALS['mkt_hub_tab'], 'created' => 1])
                    : seite('admin_messenger') . '&created=1');
            } catch (Throwable $e) {
                $fehler[] = $e->getMessage();
            }
        }
    }
}

if (isset($_GET['created'])) {
    $erfolg[] = __t('Broadcast erstellt.', 'Broadcast created.');
}

$broadcasts = [];
try {
    $broadcasts = pdo()->query('SELECT * FROM messenger_broadcasts ORDER BY broadcast_id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $broadcasts = [];
}
$renderView = true;
