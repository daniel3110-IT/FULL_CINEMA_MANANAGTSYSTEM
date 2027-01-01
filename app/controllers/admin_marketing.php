<?php

/**
 * Rev. 108: Controller admin_marketing (Marketing dashboard).
 * Rev. 124 (client order 2026-12-31): tabbed marketing hub — ONE view with
 * tab-separated areas: Übersicht · Kampagnen · Anzeigen · Social Media ·
 * E-Mail-Kampagnen · Messenger (existing area controllers re-used per ?tab=).
 * RBAC: marketing.manage (route_guard + defense-in-depth). Output: views/admin_marketing.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_ads_lib.php';

// Rev. 124: hub tabs → existing area controllers (whitelist, unknown → overview).
$mktTabMap = [
    'campaigns' => 'admin_campaigns',
    'ads'       => 'admin_ads',
    'social'    => 'admin_social_posts',
    'email'     => 'admin_email_campaigns',
    'messenger' => 'admin_messenger',
];
$mktTab = (string)($_GET['tab'] ?? 'overview');
if ($mktTab !== 'overview' && !isset($mktTabMap[$mktTab])) {
    $mktTab = 'overview';
}

$stats = marketing_count_stats();

// Recent marketing activity (audit log).
$activity = [];
try {
    $activity = pdo()->query(
        "SELECT created_at, action, object, detail FROM audit_log
          WHERE action LIKE '%marketing%' ORDER BY id DESC LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $activity = [];
}

// Upcoming scheduled items (social posts + emails + broadcasts).
$upcoming = [];
try {
    $upcoming = pdo()->query(
        "SELECT 'Social' AS kind, caption AS label, scheduled_at FROM social_posts
          WHERE scheduled_at IS NOT NULL ORDER BY scheduled_at ASC LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $upcoming = [];
}

// Rev. 124: area tab — run the area's own controller (same RBAC/CSRF/server-side
// truth). Its POST forms target the current URL; redirects return to the active tab.
if ($mktTab !== 'overview') {
    $GLOBALS['mkt_hub_tab'] = $mktTab;
    require __DIR__ . '/' . $mktTabMap[$mktTab] . '.php';
}

$renderView = true;
