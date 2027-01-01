<?php

/**
 * Rev. 108: Controller admin_campaigns — campaign CRUD + scheduling.
 * RBAC: marketing.manage. Output: views/admin_campaigns.php. (No A/B testing.)
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_lib.php';

$erfolg = [];
$fehler = [];
$statusFilter = isset($_GET['status']) ? (string)$_GET['status'] : null;
$page = max(1, (int)($_GET['page'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'create') {
        $res = marketing_create_campaign([
            'name' => (string)($_POST['name'] ?? ''),
            'description' => (string)($_POST['description'] ?? ''),
            'status' => (string)($_POST['status'] ?? 'draft'),
            'start_date' => (string)($_POST['start_date'] ?? ''),
            'end_date' => (string)($_POST['end_date'] ?? ''),
            'priority' => (int)($_POST['priority'] ?? 0),
            'target_channel' => array_map('strval', (array)($_POST['channels'] ?? [])),
            'target_audience' => [
                'genre' => (string)($_POST['target_genre'] ?? ''),
                'event_type' => (string)($_POST['target_event_type'] ?? ''),
            ],
        ]);
        if ($res['ok']) {
            // Rev. 124: return to the hub tab when embedded, else the standalone page.
            umleitung(!empty($GLOBALS['mkt_hub_tab'])
                ? seite('admin_marketing', ['tab' => (string)$GLOBALS['mkt_hub_tab'], 'created' => 1])
                : seite('admin_campaigns') . '&created=1');
        }
        $fehler[] = (string)$res['error'];
    }

    if ($aktion === 'update') {
        $res = marketing_update_campaign((int)($_POST['campaign_id'] ?? 0), [
            'status' => (string)($_POST['status'] ?? 'draft'),
            'priority' => (int)($_POST['priority'] ?? 0),
            'start_date' => (string)($_POST['start_date'] ?? ''),
            'end_date' => (string)($_POST['end_date'] ?? ''),
        ]);
        if ($res['ok']) {
            // Rev. 124: return to the hub tab when embedded, else the standalone page.
            umleitung(!empty($GLOBALS['mkt_hub_tab'])
                ? seite('admin_marketing', ['tab' => (string)$GLOBALS['mkt_hub_tab'], 'updated' => 1])
                : seite('admin_campaigns') . '&updated=1');
        }
        $fehler[] = (string)$res['error'];
    }
}

if (isset($_GET['created'])) {
    $erfolg[] = __t('Kampagne erstellt.', 'Campaign created.');
}
if (isset($_GET['updated'])) {
    $erfolg[] = __t('Kampagne aktualisiert.', 'Campaign updated.');
}

$campaigns = marketing_list_campaigns($statusFilter, $page, 20);
$renderView = true;
