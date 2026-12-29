<?php

/**
 * Rev. 108: Controller admin_event_marketing — event marketing + Nextcloud linkage.
 * Links film events to campaigns, ads, social/email/WhatsApp and NC folders.
 * RBAC: marketing.manage. Output: views/admin_event_marketing.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_ads_lib.php';

$erfolg = [];
$fehler = [];
$eventTypes = ['horror_night', 'halloween', 'classic', 'sneak_preview', 'cult_marathon', 'kids_matinee', 'premiere', 'special'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if (($_POST['aktion'] ?? '') === 'create') {
        $name = trim((string)($_POST['event_name'] ?? ''));
        $type = (string)($_POST['event_type'] ?? 'special');
        if (!in_array($type, $eventTypes, true)) {
            $type = 'special';
        }
        if ($name === '') {
            $fehler[] = __t('Event-Name erforderlich.', 'Event name required.');
        } else {
            try {
                pdo()->prepare(
                    'INSERT INTO event_marketing_links (event_name, event_type, film_id, screening_date, campaign_id, nextcloud_folder_path)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    mb_substr($name, 0, 120),
                    $type,
                    ($_POST['film_id'] ?? '') !== '' ? (int)$_POST['film_id'] : null,
                    ($_POST['screening_date'] ?? '') ?: null,
                    ($_POST['campaign_id'] ?? '') !== '' ? (int)$_POST['campaign_id'] : null,
                    (string)($_POST['nextcloud_folder_path'] ?? ''),
                ]);
                if (function_exists('audit')) {
                    audit('event_marketing_create', 'event_marketing_links', 'event=' . $name);
                }
                umleitung(seite('admin_event_marketing') . '&created=1');
            } catch (Throwable $e) {
                $fehler[] = $e->getMessage();
            }
        }
    }
}

if (isset($_GET['created'])) {
    $erfolg[] = __t('Event-Marketing-Eintrag erstellt.', 'Event marketing entry created.');
}

$typeFilter = isset($_GET['type']) ? (string)$_GET['type'] : null;
$links = [];
try {
    if ($typeFilter !== null && $typeFilter !== '') {
        $stmt = pdo()->prepare('SELECT * FROM event_marketing_links WHERE event_type = ? ORDER BY screening_date ASC LIMIT 100');
        $stmt->execute([$typeFilter]);
        $links = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } else {
        $links = pdo()->query('SELECT * FROM event_marketing_links ORDER BY screening_date ASC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable) {
    $links = [];
}
$ncEnabled = marketing_nextcloud_sync_enabled();
$renderView = true;
