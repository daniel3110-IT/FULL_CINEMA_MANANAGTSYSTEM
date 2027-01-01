<?php

/**
 * Rev. 122 (F-110/F-112/F-113): ERP sync log helper — never throws.
 * Table: sync_logs (see app/sql/cinehausdb.sql, Rev. 122 block).
 */

declare(strict_types=1);

/** Record one sync event. @param array<string,mixed> $details */
function sync_log_write(
    string $integration,
    string $entityType,
    ?string $entityId,
    string $action,
    string $status,
    array $details = [],
    ?string $error = null,
    ?int $durationMs = null
): void {
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO sync_logs
                (integration, entity_type, entity_id, action, status,
                 details_json, error_message, duration_ms)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            mb_substr($integration, 0, 40),
            mb_substr($entityType, 0, 60),
            $entityId !== null ? mb_substr($entityId, 0, 80) : null,
            mb_substr($action, 0, 40),
            in_array($status, ['success', 'failed', 'partial', 'skipped'], true) ? $status : 'failed',
            $details !== [] ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            $error !== null ? mb_substr($error, 0, 1000) : null,
            $durationMs,
        ]);
    } catch (Throwable $t) {
        // Sync logging must never break the caller — log to server error log.
        error_log('[sync_log] insert failed: ' . $t->getMessage());
    }
}

/**
 * Recent sync log rows for one integration (newest first).
 * @return list<array<string,mixed>>
 */
function sync_log_recent(string $integration, int $limit = 50): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT id, integration, entity_type, entity_id, action, direction,
                    status, details_json, error_message, duration_ms, created_at
               FROM sync_logs WHERE integration = ?
              ORDER BY id DESC LIMIT ' . max(1, min(200, $limit))
        );
        $stmt->execute([$integration]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/**
 * Per-entity-type status summary (last status + counters).
 * @return list<array{entity_type:string,total:int,ok:int,failed:int,last_status:string}>
 */
function sync_log_summary(string $integration): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT entity_type,
                    COUNT(*) AS total,
                    SUM(status = \'success\') AS ok,
                    SUM(status = \'failed\') AS failed,
                    SUBSTRING_INDEX(GROUP_CONCAT(status ORDER BY id DESC), \',\', 1) AS last_status
               FROM sync_logs WHERE integration = ?
              GROUP BY entity_type ORDER BY entity_type'
        );
        $stmt->execute([$integration]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[] = [
                'entity_type' => (string)$r['entity_type'],
                'total'       => (int)$r['total'],
                'ok'          => (int)$r['ok'],
                'failed'      => (int)$r['failed'],
                'last_status' => (string)$r['last_status'],
            ];
        }
        return $out;
    } catch (Throwable) {
        return [];
    }
}
