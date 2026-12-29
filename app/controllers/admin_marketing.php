<?php

/**
 * Rev. 108: Controller admin_marketing (Marketing dashboard).
 * RBAC: marketing.manage (route_guard + defense-in-depth). Output: views/admin_marketing.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_ads_lib.php';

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

$renderView = true;
