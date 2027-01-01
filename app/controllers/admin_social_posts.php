<?php

/**
 * Rev. 108: Controller admin_social_posts — social media composer/scheduler.
 * RBAC: marketing.manage. Output: views/admin_social_posts.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_ads_lib.php';

$erfolg = [];
$fehler = [];
$platforms = ['instagram_feed', 'instagram_story', 'instagram_reels', 'facebook_post', 'facebook_event', 'tiktok', 'youtube_shorts'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if (($_POST['aktion'] ?? '') === 'create') {
        $platform = (string)($_POST['platform'] ?? 'instagram_feed');
        if (!in_array($platform, $platforms, true)) {
            $platform = 'instagram_feed';
        }
        $caption = trim((string)($_POST['caption'] ?? ''));
        if ($caption === '') {
            $fehler[] = __t('Caption erforderlich.', 'Caption required.');
        } else {
            try {
                pdo()->prepare(
                    'INSERT INTO social_posts (campaign_id, platform, caption, hashtags, media_path, aspect_ratio, scheduled_at, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    ($_POST['campaign_id'] ?? '') !== '' ? (int)$_POST['campaign_id'] : null,
                    $platform,
                    $caption,
                    (string)($_POST['hashtags'] ?? ''),
                    (string)($_POST['media_path'] ?? ''),
                    in_array($_POST['aspect_ratio'] ?? '1:1', ['9:16', '1:1', '4:5', '16:9'], true) ? $_POST['aspect_ratio'] : '1:1',
                    ($_POST['scheduled_at'] ?? '') ?: null,
                    'draft',
                ]);
                if (function_exists('audit')) {
                    audit('social_post_create', 'social_posts', 'platform=' . $platform);
                }
                // Rev. 124: return to the hub tab when embedded, else the standalone page.
                umleitung(!empty($GLOBALS['mkt_hub_tab'])
                    ? seite('admin_marketing', ['tab' => (string)$GLOBALS['mkt_hub_tab'], 'created' => 1])
                    : seite('admin_social_posts') . '&created=1');
            } catch (Throwable $e) {
                $fehler[] = $e->getMessage();
            }
        }
    }
}

if (isset($_GET['created'])) {
    $erfolg[] = __t('Social-Post erstellt.', 'Social post created.');
}

$posts = [];
try {
    $posts = pdo()->query('SELECT * FROM social_posts ORDER BY post_id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $posts = [];
}
$renderView = true;
