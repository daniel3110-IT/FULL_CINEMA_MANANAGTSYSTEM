<?php

/**
 * Rev. 108: Cinema Marketing — ad tracking, context query, promo codes, stats.
 * Companion to marketing_lib.php. Errors never throw.
 */

declare(strict_types=1);

require_once __DIR__ . '/marketing_lib.php';

/** Record an impression for an ad on a channel (best-effort analytics). */
function marketing_track_impression(int $adId, string $channel): void
{
    $today = date('Y-m-d');
    try {
        pdo()->prepare(
            'INSERT INTO campaign_analytics (ad_id, channel, date, impressions, clicks, conversions, reach_estimate)
             VALUES (?, ?, ?, 1, 0, 0, 1)
             ON DUPLICATE KEY UPDATE impressions = impressions + 1, reach_estimate = reach_estimate + 1'
        )->execute([$adId, $channel, $today]);
        pdo()->prepare('UPDATE marketing_ads SET impression_count = impression_count + 1 WHERE ad_id = ?')
            ->execute([$adId]);
    } catch (Throwable) {
        // best-effort
    }
}

/** Record a click for an ad on a channel (best-effort analytics). */
function marketing_track_click(int $adId, string $channel): void
{
    $today = date('Y-m-d');
    try {
        pdo()->prepare(
            'INSERT INTO campaign_analytics (ad_id, channel, date, impressions, clicks, conversions, reach_estimate)
             VALUES (?, ?, ?, 0, 1, 0, 0)
             ON DUPLICATE KEY UPDATE clicks = clicks + 1'
        )->execute([$adId, $channel, $today]);
        pdo()->prepare('UPDATE marketing_ads SET click_count = click_count + 1 WHERE ad_id = ?')
            ->execute([$adId]);
    } catch (Throwable) {
        // best-effort
    }
}

/** Active ads for a channel/date (priority sorted). @return array<int,array<string,mixed>> */
function marketing_active_ads_for_context(string $channel, ?int $locationId = null, ?string $date = null): array
{
    $date = $date ?: date('Y-m-d');
    try {
        $stmt = pdo()->prepare(
            'SELECT * FROM marketing_ads
             WHERE enabled = 1
               AND (start_date IS NULL OR start_date <= ?)
               AND (end_date IS NULL OR end_date >= ?)
             ORDER BY priority DESC, ad_id DESC'
        );
        $stmt->execute([$date, $date]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_values(array_filter($rows, static function (array $r) use ($channel, $locationId): bool {
            $ch = marketing_json_array($r['assign_channel'] ?? '');
            if (!in_array($channel, $ch, true)) {
                return false;
            }
            if ($locationId !== null) {
                $loc = marketing_json_array($r['assign_location_ids'] ?? '');
                if ($loc !== [] && !in_array($locationId, $loc, true)) {
                    return false;
                }
            }
            return true;
        }));
    } catch (Throwable) {
        return [];
    }
}

/** Generate a random promo code (CH-MKT-XXXXXXXX). */
function marketing_generate_promo_code(string $prefix = 'CH-MKT'): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 8; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $prefix . '-' . $code;
}

/** Validate a promo code. @return array{valid:bool,type:string,value:float,remaining:int} */
function marketing_validate_promo_code(string $code): array
{
    $fail = ['valid' => false, 'type' => '', 'value' => 0.0, 'remaining' => 0];
    try {
        $stmt = pdo()->prepare('SELECT * FROM promo_codes WHERE code = ? AND active = 1 LIMIT 1');
        $stmt->execute([$code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($row === null) {
            return $fail;
        }
        $today = date('Y-m-d');
        if (!empty($row['valid_from']) && $row['valid_from'] > $today) {
            return $fail;
        }
        if (!empty($row['valid_until']) && $row['valid_until'] < $today) {
            return $fail;
        }
        $limit = $row['usage_limit'] === null ? PHP_INT_MAX : (int)$row['usage_limit'];
        $remaining = max(0, $limit - (int)$row['usage_count']);
        return [
            'valid' => $remaining > 0,
            'type' => (string)$row['type'],
            'value' => (float)$row['value'],
            'remaining' => $remaining,
        ];
    } catch (Throwable) {
        return $fail;
    }
}

/** Dashboard stats. @return array<string,int> */
function marketing_count_stats(): array
{
    $out = ['campaigns_total' => 0, 'active_campaigns' => 0, 'ads_total' => 0, 'impressions_week' => 0];
    try {
        $out['campaigns_total'] = (int)pdo()->query('SELECT COUNT(*) FROM marketing_campaigns')->fetchColumn();
        $out['active_campaigns'] = (int)pdo()->query(
            "SELECT COUNT(*) FROM marketing_campaigns WHERE status = 'active'"
        )->fetchColumn();
        $out['ads_total'] = (int)pdo()->query('SELECT COUNT(*) FROM marketing_ads')->fetchColumn();
        $week = date('Y-m-d', strtotime('-7 days'));
        $stmt = pdo()->prepare('SELECT COALESCE(SUM(impressions),0) FROM campaign_analytics WHERE date >= ?');
        $stmt->execute([$week]);
        $out['impressions_week'] = (int)$stmt->fetchColumn();
    } catch (Throwable) {
        // leave zeros
    }
    return $out;
}

/** Is Nextcloud marketing auto-sync enabled? */
function marketing_nextcloud_sync_enabled(): bool
{
    if (!function_exists('konfiguration')) {
        return false;
    }
    return konfiguration('nextcloud_aktiv', '0') === '1'
        && konfiguration('marketing_nextcloud_auto_sync', '0') === '1';
}
