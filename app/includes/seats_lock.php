<?php

/**
 * Rev. 53 (P1-2): Pessimistic seat locking — 5-minute hold during booking.
 *
 * Prevents the concurrent double-booking race: two users who load the seat map
 * at the same time both see a seat as available. With this hold, the first
 * selection reserves the seat in `Sitzsperre` for 5 minutes; the second user
 * sees it as locked. The hold is released automatically when the booking
 * succeeds (or after 5 minutes without a booking).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Lock given seats for this screening (INSERT IGNORE for idempotency).
 *  Rev. 72 (Slice 1): retry-safe — an active hold owned by the SAME user counts
 *  as locked (timestamp refreshed); only holds of OTHER users are conflicts.
 *  @param list<string> $sitze seat keys in "Reihe-Spalte" format
 *  @return array{locked: list<string>, already_locked: list<string>}
 */
function sitz_sperren(int $auffuehrungId, array $sitze, ?int $benutzerId): array
{
    sitzsperren_bereinigen(5);

    $locked = [];
    $alreadyLocked = [];
    $stmt = pdo()->prepare(
        'INSERT IGNORE INTO seat_locks (screening_id, seat_row, seat_column, member_id, created_at)
         VALUES (?, ?, ?, ?, NOW())'
    );
    // Rev. 72 (Slice 1): a Sitzsperre row may already exist from THIS cashier's
    // own active hold (5-minute TTL) — e.g. created by the no-JS `sitze_sperren`
    // action, a retry after a failed payment or a double click. The old code
    // reported that as "already locked" and blocked BOTH cash (bar) and card
    // (karte) checkout for the cashier's own seats. Own holds now count as
    // locked (Erstellt refreshed); only holds of OTHER users are conflicts.
    $halterStmt = pdo()->prepare(
        'SELECT member_id FROM seat_locks
          WHERE screening_id = ? AND seat_row = ? AND seat_column = ?
            AND created_at >= (NOW() - INTERVAL 5 MINUTE)'
    );
    $refreshStmt = pdo()->prepare(
        'UPDATE seat_locks SET created_at = NOW()
          WHERE screening_id = ? AND seat_row = ? AND seat_column = ? AND member_id = ?'
    );
    foreach ($sitze as $schluessel) {
        if (preg_match('/^(\d{1,3})-(\d{1,3})$/', (string)$schluessel, $m)) {
            $reihe = (int)$m[1];
            $spalte = (int)$m[2];
            $stmt->execute([$auffuehrungId, $reihe, $spalte, $benutzerId]);
            if ($stmt->rowCount() > 0) {
                $locked[] = $reihe . '-' . $spalte;
                continue;
            }
            $halterStmt->execute([$auffuehrungId, $reihe, $spalte]);
            $halter = $halterStmt->fetchColumn();
            $halterStmt->closeCursor();
            if ($benutzerId !== null && $halter !== false && (int)$halter === $benutzerId) {
                $refreshStmt->execute([$auffuehrungId, $reihe, $spalte, $benutzerId]);
                $locked[] = $reihe . '-' . $spalte;
            } else {
                $alreadyLocked[] = $reihe . '-' . $spalte;
            }
        }
    }
    return ['locked' => $locked, 'already_locked' => $alreadyLocked];
}

/** Release locks for specific seats (called after a successful booking). */
function sitz_entsperren(int $auffuehrungId, array $sitze): void
{
    if ($sitze === []) {
        return;
    }
    $conditions = [];
    $params = [$auffuehrungId];
    foreach ($sitze as $schluessel) {
        if (preg_match('/^(\d{1,3})-(\d{1,3})$/', (string)$schluessel, $m)) {
            $conditions[] = '(seat_row = ? AND seat_column = ?)';
            $params[] = (int)$m[1];
            $params[] = (int)$m[2];
        }
    }
    if ($conditions === []) {
        return;
    }
    $sql = 'DELETE FROM seat_locks WHERE screening_id = ? AND (' . implode(' OR ', $conditions) . ')';
    pdo()->prepare($sql)->execute($params);
}

/** Remove all locks older than $minuten minutes (default 5-minute hold). */
function sitzsperren_bereinigen(int $minuten = 5): void
{
    try {
        pdo()->prepare(
            'DELETE FROM seat_locks WHERE created_at < (NOW() - INTERVAL ? MINUTE)'
        )->execute([$minuten]);
    } catch (PDOException) {
        // Table missing (schema not imported yet) → locking is a no-op.
    }
}

/** Return associative array of "R-S" keys currently locked (excluding expired). */
function gesperrte_sitze_holen(int $auffuehrungId): array
{
    sitzsperren_bereinigen(5);
    try {
        $stmt = pdo()->prepare(
            'SELECT seat_row, seat_column FROM seat_locks WHERE screening_id = ?'
        );
        $stmt->execute([$auffuehrungId]);
    } catch (PDOException) {
        return [];
    }
    $result = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $result[(int)$row['seat_row'] . '-' . (int)$row['seat_column']] = true;
    }
    return $result;
}
