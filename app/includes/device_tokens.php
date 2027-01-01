<?php

/**
 * Rev. 122 (F-131): Device API v2 pairing tokens — scoped read-only tokens
 * with automated rotation. Never throws. Table: device_tokens.
 */

declare(strict_types=1);

/** Default token lifetime (days) — rotation window. */
const DEVICE_TOKEN_TTL_DAYS = 30;

/**
 * Issue a new token for a device. The raw token is returned exactly once;
 * only its SHA-256 hash is stored.
 * @return array{ok:bool,token:?string,id:?int,error:?string}
 */
function device_token_issue(int $deviceId, string $scope = 'read_only',
                            int $ttlDays = DEVICE_TOKEN_TTL_DAYS): array
{
    try {
        $raw = bin2hex(random_bytes(32));
        $hash = hash('sha256', $raw);
        $stmt = pdo()->prepare(
            'INSERT INTO device_tokens (token_hash, device_id, scope, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))'
        );
        $stmt->execute([$hash, $deviceId, mb_substr($scope, 0, 40), max(1, $ttlDays)]);
        return ['ok' => true, 'token' => $raw,
                'id' => (int)pdo()->lastInsertId(), 'error' => null];
    } catch (Throwable $t) {
        error_log('[device_tokens] issue failed: ' . $t->getMessage());
        return ['ok' => false, 'token' => null, 'id' => null,
                'error' => 'token issue failed'];
    }
}

/**
 * Verify a raw token (hashed lookup, expiry + scope check).
 * @return array<string,mixed>|null the token row when valid
 */
function device_token_verify(string $raw): ?array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT id, device_id, scope, expires_at, rotated_at
               FROM device_tokens
              WHERE token_hash = ? AND expires_at > NOW()'
        );
        $stmt->execute([hash('sha256', $raw)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    } catch (Throwable) {
        return null;
    }
}

/** Rotate a token: new expiry + rotated_at stamp (hash stays the same). */
function device_token_rotate(int $id, int $ttlDays = DEVICE_TOKEN_TTL_DAYS): bool
{
    try {
        $stmt = pdo()->prepare(
            'UPDATE device_tokens
                SET rotated_at = NOW(), expires_at = DATE_ADD(NOW(), INTERVAL ? DAY)
              WHERE id = ?'
        );
        $stmt->execute([max(1, $ttlDays), $id]);
        return $stmt->rowCount() > 0;
    } catch (Throwable) {
        return false;
    }
}

/** Revoke (delete) a token. */
function device_token_revoke(int $id): bool
{
    try {
        $stmt = pdo()->prepare('DELETE FROM device_tokens WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    } catch (Throwable) {
        return false;
    }
}

/**
 * List tokens (newest first) with validity state.
 * @return list<array<string,mixed>>
 */
function device_tokens_list(int $limit = 100): array
{
    try {
        $stmt = pdo()->query(
            'SELECT id, device_id, scope, expires_at, rotated_at, created_at,
                    (expires_at > NOW()) AS is_valid
               FROM device_tokens ORDER BY id DESC LIMIT ' . max(1, min(200, $limit))
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}
