<?php

/**
 * Rev. 122 (F-111/F-113): idempotency guard for ERP pushes — never throws.
 * Table: idempotency_keys (unique key_hash = sha256(source_type|source_id|integration)).
 */

declare(strict_types=1);

/** Deterministic hash for one push operation. */
function idempotency_key_hash(string $sourceType, string $sourceId, string $integration): string
{
    return hash('sha256', $sourceType . '|' . $sourceId . '|' . $integration);
}

/**
 * Try to claim an idempotent push. Returns:
 *   ['claimed'=>true, 'remote_id'=>null]   first push → caller may push
 *   ['claimed'=>false,'remote_id'=>?string] already pushed → skip (duplicate)
 * @return array{claimed:bool,remote_id:?string}
 */
function idempotency_key_claim(string $sourceType, string $sourceId, string $integration): array
{
    $hash = idempotency_key_hash($sourceType, $sourceId, $integration);
    try {
        $stmt = pdo()->prepare('SELECT remote_id FROM idempotency_keys WHERE key_hash = ?');
        $stmt->execute([$hash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            return ['claimed' => false,
                    'remote_id' => $row['remote_id'] !== null ? (string)$row['remote_id'] : null];
        }
        $ins = pdo()->prepare(
            'INSERT INTO idempotency_keys (key_hash, source_type, source_id, integration)
             VALUES (?, ?, ?, ?)'
        );
        $ins->execute([$hash, mb_substr($sourceType, 0, 40),
                       mb_substr($sourceId, 0, 80), mb_substr($integration, 0, 40)]);
        return ['claimed' => true, 'remote_id' => null];
    } catch (Throwable $t) {
        // On DB error: conservative — treat as already claimed (no duplicate push).
        error_log('[idempotency] claim failed: ' . $t->getMessage());
        return ['claimed' => false, 'remote_id' => null];
    }
}

/** Store the ERP-side entity ID for a previously claimed key. */
function idempotency_key_set_remote(string $sourceType, string $sourceId,
                                     string $integration, string $remoteId): void
{
    try {
        $stmt = pdo()->prepare(
            'UPDATE idempotency_keys SET remote_id = ? WHERE key_hash = ?'
        );
        $stmt->execute([mb_substr($remoteId, 0, 80),
                        idempotency_key_hash($sourceType, $sourceId, $integration)]);
    } catch (Throwable $t) {
        error_log('[idempotency] set_remote failed: ' . $t->getMessage());
    }
}

/** Release a claim (e.g. after a failed push so a retry is possible). */
function idempotency_key_release(string $sourceType, string $sourceId, string $integration): void
{
    try {
        $stmt = pdo()->prepare('DELETE FROM idempotency_keys WHERE key_hash = ?');
        $stmt->execute([idempotency_key_hash($sourceType, $sourceId, $integration)]);
    } catch (Throwable $t) {
        error_log('[idempotency] release failed: ' . $t->getMessage());
    }
}

/**
 * All claimed keys for an integration (newest first).
 * @return list<array<string,mixed>>
 */
function idempotency_keys_list(string $integration, int $limit = 100): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT id, key_hash, source_type, source_id, integration, remote_id, created_at
               FROM idempotency_keys WHERE integration = ?
              ORDER BY id DESC LIMIT ' . max(1, min(200, $limit))
        );
        $stmt->execute([$integration]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}
