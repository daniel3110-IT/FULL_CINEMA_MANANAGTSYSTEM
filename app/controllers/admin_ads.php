<?php

/**
 * Rev. 108: Controller admin_ads — ad/banner config, multi-cinema assignment.
 * RBAC: marketing.manage. Output: views/admin_ads.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_ads_lib.php';

$erfolg = [];
$fehler = [];
$channelFilter = isset($_GET['channel']) ? (string)$_GET['channel'] : null;
$enabledFilter = isset($_GET['enabled']) ? (string)$_GET['enabled'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'create') {
        $title = trim((string)($_POST['title'] ?? ''));
        $media = trim((string)($_POST['media_path'] ?? ''));
        $type = (string)($_POST['type'] ?? 'banner');
        if ($title === '' || $media === '') {
            $fehler[] = __t('Titel und Medienpfad sind erforderlich.', 'Title and media path are required.');
        } else {
            try {
                $stmt = pdo()->prepare(
                    'INSERT INTO marketing_ads (campaign_id, title, type, media_path, assign_channel, assign_location_ids,
                        start_date, end_date, enabled, priority, slot_weight)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    ($_POST['campaign_id'] ?? '') !== '' ? (int)$_POST['campaign_id'] : null,
                    mb_substr($title, 0, 120),
                    in_array($type, ['poster', 'banner', 'commercial', 'social', 'email_template', 'print_template'], true) ? $type : 'banner',
                    mb_substr($media, 0, 255),
                    json_encode(array_map('strval', (array)($_POST['channels'] ?? []))),
                    json_encode(array_map('intval', (array)($_POST['location_ids'] ?? []))),
                    ($_POST['start_date'] ?? '') ?: null,
                    ($_POST['end_date'] ?? '') ?: null,
                    isset($_POST['enabled']) ? 1 : 0,
                    (int)($_POST['priority'] ?? 0),
                    (int)($_POST['slot_weight'] ?? 1),
                ]);
                if (function_exists('audit')) {
                    audit('marketing_ad_create', 'marketing_ads', 'title=' . $title);
                }
                // Rev. 124: return to the hub tab when embedded, else the standalone page.
                umleitung(!empty($GLOBALS['mkt_hub_tab'])
                    ? seite('admin_marketing', ['tab' => (string)$GLOBALS['mkt_hub_tab'], 'created' => 1])
                    : seite('admin_ads') . '&created=1');
            } catch (Throwable $e) {
                $fehler[] = $e->getMessage();
            }
        }
    }
}

if (isset($_GET['created'])) {
    $erfolg[] = __t('Anzeige erstellt.', 'Ad created.');
}

$ads = marketing_list_ads($channelFilter, $enabledFilter);
$renderView = true;
