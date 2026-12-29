<?php

/**
 * Rev. 108: Cinema Marketing core library — campaigns + ads.
 * Server-side truth for the Marketing Management Suite (RBAC marketing.manage).
 * All DB access via pdo()->prepare(); writes call audit(); errors never throw.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Safe JSON decode to array (returns [] on error). */
function marketing_json_array(?string $raw): array
{
    if ($raw === null || $raw === '') {
        return [];
    }
    $v = json_decode($raw, true);
    return is_array($v) ? $v : [];
}

/** List campaigns with optional status filter. @return array<int,array<string,mixed>> */
function marketing_list_campaigns(?string $status = null, int $page = 1, int $perPage = 20): array
{
    $perPage = max(1, min(100, $perPage));
    $offset = max(0, ($page - 1) * $perPage);
    try {
        if ($status !== null && $status !== '') {
            $stmt = pdo()->prepare(
                'SELECT * FROM marketing_campaigns WHERE status = ? ORDER BY priority DESC, campaign_id DESC LIMIT ? OFFSET ?'
            );
            $stmt->bindValue(1, $status);
            $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
            $stmt->bindValue(3, $offset, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = pdo()->prepare(
                'SELECT * FROM marketing_campaigns ORDER BY priority DESC, campaign_id DESC LIMIT ? OFFSET ?'
            );
            $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
            $stmt->bindValue(2, $offset, PDO::PARAM_INT);
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/** Create a campaign. @return array{ok:bool,data:mixed,error:string} */
function marketing_create_campaign(array $data): array
{
    $name = trim((string)($data['name'] ?? ''));
    if ($name === '') {
        return ['ok' => false, 'data' => null, 'error' => 'name required'];
    }
    $start = ($data['start_date'] ?? '') ?: null;
    $end = ($data['end_date'] ?? '') ?: null;
    if ($start && $end && $start > $end) {
        return ['ok' => false, 'data' => null, 'error' => 'start_date after end_date'];
    }
    $status = in_array($data['status'] ?? 'draft', ['draft', 'active', 'paused', 'completed'], true)
        ? $data['status'] : 'draft';
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO marketing_campaigns (name, description, status, start_date, end_date, priority, target_channel, target_audience)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            mb_substr($name, 0, 120),
            (string)($data['description'] ?? ''),
            $status,
            $start,
            $end,
            (int)($data['priority'] ?? 0),
            json_encode($data['target_channel'] ?? []),
            json_encode($data['target_audience'] ?? []),
        ]);
        $id = (int)pdo()->lastInsertId();
        if (function_exists('audit')) {
            audit('marketing_campaign_create', 'marketing_campaigns', 'id=' . $id . ' name=' . $name);
        }
        return ['ok' => true, 'data' => ['campaign_id' => $id], 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'data' => null, 'error' => $e->getMessage()];
    }
}

/** Update campaign status/dates/priority. @return array{ok:bool,data:mixed,error:string} */
function marketing_update_campaign(int $id, array $data): array
{
    $allowed = ['draft', 'active', 'paused', 'completed'];
    $status = in_array($data['status'] ?? '', $allowed, true) ? $data['status'] : 'draft';
    try {
        $stmt = pdo()->prepare(
            'UPDATE marketing_campaigns SET status = ?, priority = ?, start_date = ?, end_date = ? WHERE campaign_id = ?'
        );
        $stmt->execute([
            $status,
            (int)($data['priority'] ?? 0),
            ($data['start_date'] ?? '') ?: null,
            ($data['end_date'] ?? '') ?: null,
            $id,
        ]);
        if (function_exists('audit')) {
            audit('marketing_campaign_update', 'marketing_campaigns', 'id=' . $id . ' status=' . $status);
        }
        return ['ok' => true, 'data' => ['campaign_id' => $id], 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'data' => null, 'error' => $e->getMessage()];
    }
}

/** List ads (filter by channel/enabled). @return array<int,array<string,mixed>> */
function marketing_list_ads(?string $channel = null, ?string $enabled = null, int $page = 1): array
{
    $perPage = 30;
    $offset = max(0, ($page - 1) * $perPage);
    try {
        $sql = 'SELECT * FROM marketing_ads WHERE 1=1';
        $params = [];
        if ($enabled !== null && $enabled !== '') {
            $sql .= ' AND enabled = ?';
            $params[] = (int)$enabled;
        }
        $sql .= ' ORDER BY priority DESC, ad_id DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($channel !== null && $channel !== '') {
            $rows = array_values(array_filter($rows, static function (array $r) use ($channel): bool {
                return in_array($channel, marketing_json_array($r['assign_channel'] ?? ''), true);
            }));
        }
        return $rows;
    } catch (Throwable) {
        return [];
    }
}
