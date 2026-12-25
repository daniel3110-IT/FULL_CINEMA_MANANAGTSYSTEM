<?php

/**
 * Rev. 63: Member-area actions (S6–S10) — shared server-side service.
 *
 * Single source of truth for the member features: used by the session API
 * (app/api/v2.php) and the member-center controller (controllers/member.php).
 * Every mutation is validated server-side, parameterised and audit-logged.
 * All functions return plain arrays: ['ok' => bool, 'msg' => string, ...].
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/member_center.php';
require_once __DIR__ . '/member_profile_lib.php';  // Rev. 63: journal/insights helpers

/**
 * Loyalty overview: tier + points + next tier + rewards + own vouchers + history.
 * Rev. 65 (OT-001): no longer selects the denormalised Benutzer.LoyaltyTier column
 * (the tier is derived from points via treue_stufe_fuer_punkte()) — fixes the
 * PDOException "Unknown column 'LoyaltyTier'" on pre-Rev. 63 databases.
 * Optional Rev. 63 tables degrade gracefully (empty lists) on older schemas.
 */
function member_loyalty_uebersicht(int $benutzerId): array
{
    // Rev. 66: defensive PDO handling — TreuePunkteGuthaben/MitgliedBis are
    // added by app/sql/11_slice01_schema_sync.sql on legacy databases.
    try {
        $stmt = pdo()->prepare(
            'SELECT loyalty_points_balance, member_until FROM members WHERE member_id = ?'
        );
        $stmt->execute([$benutzerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        error_log('[member_actions] loyalty base degrade: ' . $e->getMessage());
        $row = [];
    }
    $punkte = (int)($row['loyalty_points_balance'] ?? 0);
    $stufe = treue_stufe_fuer_punkte($punkte) ?? [];
    $naechste = null;
    foreach (treue_stufen() as $s) {
        if ((int)$s['min_points'] > $punkte) {
            $naechste = [
                'schluessel'  => $s['key_name'],
                'bezeichnung' => $s['label'],
                'fehlend'     => (int)$s['min_points'] - $punkte,
            ];
            break;
        }
    }
    $praemien = [];
    $meine = [];
    $historie = [];
    try {
        $praemien = pdo()->query(
            'SELECT reward_id, name, description, points_cost, type, value
               FROM loyalty_rewards WHERE is_active = 1 ORDER BY points_cost'
        )->fetchAll(PDO::FETCH_ASSOC);
        $stmt = pdo()->prepare(
            'SELECT mp.code, mp.status, mp.valid_until, p.name
               FROM member_rewards mp JOIN loyalty_rewards p ON p.reward_id = mp.reward_id
              WHERE mp.member_id = ? ORDER BY mp.id DESC LIMIT 20'
        );
        $stmt->execute([$benutzerId]);
        $meine = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = pdo()->prepare(
            'SELECT points, source, note, created_at FROM loyalty_points
              WHERE member_id = ? ORDER BY id DESC LIMIT 20'
        );
        $stmt->execute([$benutzerId]);
        $historie = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Rev. 63 tables not migrated yet → keep the page usable (empty lists).
        error_log('[member_actions] loyalty overview degrade: ' . $e->getMessage());
    }
    return [
        'tier'            => $stufe['key_name'] ?? 'bronze',
        'bezeichnung'     => $stufe['label'] ?? 'Bronze',
        'vorteile'        => json_decode((string)($stufe['perks'] ?? '[]'), true) ?: [],
        'punkte'          => $punkte,
        'naechste_stufe'  => $naechste,
        'praemien'        => $praemien,
        'vouchers'        => $meine,
        'historie'        => $historie,
        'mitglied_bis'    => $row['member_until'] ?? null,
    ];
}

/**
 * Redeem points for a reward (Feature 1). Transactional: conditional balance
 * deduction + redeem ledger row + MitgliedPraemie voucher + tier refresh.
 */
function member_praemie_einloesen(int $benutzerId, int $praemieId): array
{
    if ($praemieId < 1) {
        return ['ok' => false, 'msg' => 'Ungültige Prämie.'];
    }
    try {
        pdo()->beginTransaction();
        $stmt = pdo()->prepare(
            'SELECT reward_id, name, points_cost FROM loyalty_rewards WHERE reward_id = ? AND is_active = 1'
        );
        $stmt->execute([$praemieId]);
        $praemie = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($praemie === false) {
            pdo()->rollBack();
            return ['ok' => false, 'msg' => 'Prämie nicht gefunden.'];
        }
        $kosten = (int)$praemie['points_cost'];
        // Atomic conditional deduction: no negative balance even under concurrency.
        $stmt = pdo()->prepare(
            'UPDATE members SET loyalty_points_balance = loyalty_points_balance - ?
              WHERE member_id = ? AND loyalty_points_balance >= ?'
        );
        $stmt->execute([$kosten, $benutzerId, $kosten]);
        if ($stmt->rowCount() < 1) {
            pdo()->rollBack();
            return ['ok' => false, 'msg' => 'Nicht genug Punkte für diese Prämie.'];
        }
        pdo()->prepare(
            'INSERT INTO loyalty_points (member_id, points, source, note) VALUES (?, ?, ?, ?)'
        )->execute([$benutzerId, -$kosten, 'redeem', 'Prämie: ' . (string)$praemie['name']]);
        $code = 'CH-LOY-' . strtoupper(bin2hex(random_bytes(4)));
        pdo()->prepare(
            'INSERT INTO member_rewards (member_id, reward_id, code, status, valid_until)
             VALUES (?, ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 180 DAY))'
        )->execute([$benutzerId, $praemieId, $code, 'offen']);
        treue_stufe_aktualisieren($benutzerId);
        pdo()->commit();
        audit('praemie_eingeloest', $code, (string)$praemie['name']);
        return ['ok' => true, 'msg' => 'Prämie eingelöst.', 'code' => $code];
    } catch (PDOException) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        return ['ok' => false, 'msg' => 'Einlösen fehlgeschlagen – bitte später erneut.'];
    }
}

/** Add a film to the watchlist (idempotent via UNIQUE Benutzer+Film). */
function member_merkliste_hinzufuegen(int $benutzerId, int $filmId): array
{
    $stmt = pdo()->prepare('SELECT COUNT(*) FROM films WHERE film_id = ? AND is_active = 1');
    $stmt->execute([$filmId]);
    if ((int)$stmt->fetchColumn() < 1) {
        return ['ok' => false, 'msg' => 'Film nicht gefunden.'];
    }
    $stmt = pdo()->prepare(
        'INSERT IGNORE INTO watchlist (member_id, film_id, notify) VALUES (?, ?, 1)'
    );
    $stmt->execute([$benutzerId, $filmId]);
    return [
        'ok'  => true,
        'msg' => $stmt->rowCount() > 0 ? 'Zur Merkliste hinzugefügt.' : 'Bereits auf der Merkliste.',
    ];
}

/** Remove a film from the watchlist. */
function member_merkliste_entfernen(int $benutzerId, int $filmId): array
{
    pdo()->prepare('DELETE FROM watchlist WHERE member_id = ? AND film_id = ?')
        ->execute([$benutzerId, $filmId]);
    return ['ok' => true, 'msg' => 'Von der Merkliste entfernt.'];
}

/** Saved seat preferences of a member (joined with Saal name). */
function member_sitzpraeferenzen(int $benutzerId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT sp.id, sp.hall_id, sp.seat_row, sp.seat_column, sp.note,
                    s.name AS SaalName
               FROM seat_preferences sp JOIN halls s ON s.hall_id = sp.hall_id
              WHERE sp.member_id = ? ORDER BY sp.hall_id'
        );
        $stmt->execute([$benutzerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}

/** Save / update a seat preference (validates the seat exists in the hall). */
function member_sitzpraeferenz_speichern(
    int $benutzerId,
    int $saalId,
    int $reihe,
    int $spalte,
    string $notiz = ''
): array {
    $stmt = pdo()->prepare(
        'SELECT COUNT(*) FROM seats WHERE hall_id = ? AND seat_row = ? AND seat_column = ?'
    );
    $stmt->execute([$saalId, $reihe, $spalte]);
    if ((int)$stmt->fetchColumn() < 1) {
        return ['ok' => false, 'msg' => 'Dieser Sitzplatz existiert im gewählten Saal nicht.'];
    }
    $notiz = mb_substr(trim($notiz), 0, 120);
    pdo()->prepare(
        'INSERT INTO seat_preferences (member_id, hall_id, seat_row, seat_column, note)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE seat_row = VALUES(seat_row), seat_column = VALUES(seat_column),
                                 note = VALUES(note)'
    )->execute([$benutzerId, $saalId, $reihe, $spalte, $notiz !== '' ? $notiz : null]);
    return ['ok' => true, 'msg' => 'Sitzpräferenz gespeichert.'];
}

/** Remove a saved seat preference (ownership-scoped, Rev. 67 / WP1). */
function member_sitzpraeferenz_entfernen(int $benutzerId, int $sitzpraeferenzId): array
{
    if ($sitzpraeferenzId < 1) {
        return ['ok' => false, 'msg' => 'Ungültige Sitzpräferenz.'];
    }
    $stmt = pdo()->prepare(
        'DELETE FROM seat_preferences WHERE id = ? AND member_id = ?'
    );
    $stmt->execute([$sitzpraeferenzId, $benutzerId]);
    if ($stmt->rowCount() < 1) {
        return ['ok' => false, 'msg' => 'Sitzpräferenz nicht gefunden.'];
    }
    return ['ok' => true, 'msg' => 'Sitzpräferenz entfernt.'];
}
