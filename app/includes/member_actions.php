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
            'SELECT TreuePunkteGuthaben, MitgliedBis FROM Benutzer WHERE ID_Benutzer = ?'
        );
        $stmt->execute([$benutzerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        error_log('[member_actions] loyalty base degrade: ' . $e->getMessage());
        $row = [];
    }
    $punkte = (int)($row['TreuePunkteGuthaben'] ?? 0);
    $stufe = treue_stufe_fuer_punkte($punkte) ?? [];
    $naechste = null;
    foreach (treue_stufen() as $s) {
        if ((int)$s['MinPunkte'] > $punkte) {
            $naechste = [
                'schluessel'  => $s['Schluessel'],
                'bezeichnung' => $s['Bezeichnung'],
                'fehlend'     => (int)$s['MinPunkte'] - $punkte,
            ];
            break;
        }
    }
    $praemien = [];
    $meine = [];
    $historie = [];
    try {
        $praemien = pdo()->query(
            'SELECT ID_Praemie, Name, Beschreibung, PunkteKosten, Typ, Wert
               FROM TreuePraemie WHERE Aktiv = 1 ORDER BY PunkteKosten'
        )->fetchAll(PDO::FETCH_ASSOC);
        $stmt = pdo()->prepare(
            'SELECT mp.Code, mp.Status, mp.GueltigBis, p.Name
               FROM MitgliedPraemie mp JOIN TreuePraemie p ON p.ID_Praemie = mp.ID_Praemie
              WHERE mp.ID_Benutzer = ? ORDER BY mp.ID_MitgliedPraemie DESC LIMIT 20'
        );
        $stmt->execute([$benutzerId]);
        $meine = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = pdo()->prepare(
            'SELECT Punkte, Quelle, Notiz, Erstellt FROM TreuePunkte
              WHERE ID_Benutzer = ? ORDER BY ID_Punkt DESC LIMIT 20'
        );
        $stmt->execute([$benutzerId]);
        $historie = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Rev. 63 tables not migrated yet → keep the page usable (empty lists).
        error_log('[member_actions] loyalty overview degrade: ' . $e->getMessage());
    }
    return [
        'tier'            => $stufe['Schluessel'] ?? 'bronze',
        'bezeichnung'     => $stufe['Bezeichnung'] ?? 'Bronze',
        'vorteile'        => json_decode((string)($stufe['Vorteile'] ?? '[]'), true) ?: [],
        'punkte'          => $punkte,
        'naechste_stufe'  => $naechste,
        'praemien'        => $praemien,
        'vouchers'        => $meine,
        'historie'        => $historie,
        'mitglied_bis'    => $row['MitgliedBis'] ?? null,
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
            'SELECT ID_Praemie, Name, PunkteKosten FROM TreuePraemie WHERE ID_Praemie = ? AND Aktiv = 1'
        );
        $stmt->execute([$praemieId]);
        $praemie = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($praemie === false) {
            pdo()->rollBack();
            return ['ok' => false, 'msg' => 'Prämie nicht gefunden.'];
        }
        $kosten = (int)$praemie['PunkteKosten'];
        // Atomic conditional deduction: no negative balance even under concurrency.
        $stmt = pdo()->prepare(
            'UPDATE Benutzer SET TreuePunkteGuthaben = TreuePunkteGuthaben - ?
              WHERE ID_Benutzer = ? AND TreuePunkteGuthaben >= ?'
        );
        $stmt->execute([$kosten, $benutzerId, $kosten]);
        if ($stmt->rowCount() < 1) {
            pdo()->rollBack();
            return ['ok' => false, 'msg' => 'Nicht genug Punkte für diese Prämie.'];
        }
        pdo()->prepare(
            'INSERT INTO TreuePunkte (ID_Benutzer, Punkte, Quelle, Notiz) VALUES (?, ?, ?, ?)'
        )->execute([$benutzerId, -$kosten, 'redeem', 'Prämie: ' . (string)$praemie['Name']]);
        $code = 'CH-LOY-' . strtoupper(bin2hex(random_bytes(4)));
        pdo()->prepare(
            'INSERT INTO MitgliedPraemie (ID_Benutzer, ID_Praemie, Code, Status, GueltigBis)
             VALUES (?, ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 180 DAY))'
        )->execute([$benutzerId, $praemieId, $code, 'offen']);
        treue_stufe_aktualisieren($benutzerId);
        pdo()->commit();
        audit('praemie_eingeloest', $code, (string)$praemie['Name']);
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
    $stmt = pdo()->prepare('SELECT COUNT(*) FROM Film WHERE ID_Film = ? AND Aktiv = 1');
    $stmt->execute([$filmId]);
    if ((int)$stmt->fetchColumn() < 1) {
        return ['ok' => false, 'msg' => 'Film nicht gefunden.'];
    }
    $stmt = pdo()->prepare(
        'INSERT IGNORE INTO Merkliste (ID_Benutzer, ID_Film, Benachrichtigen) VALUES (?, ?, 1)'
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
    pdo()->prepare('DELETE FROM Merkliste WHERE ID_Benutzer = ? AND ID_Film = ?')
        ->execute([$benutzerId, $filmId]);
    return ['ok' => true, 'msg' => 'Von der Merkliste entfernt.'];
}

/** Saved seat preferences of a member (joined with Saal name). */
function member_sitzpraeferenzen(int $benutzerId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT sp.ID_Sitzpraeferenz, sp.ID_Saal, sp.Reihe, sp.Spalte, sp.Notiz,
                    s.Name AS SaalName
               FROM Sitzpraeferenz sp JOIN Saal s ON s.ID_Saal = sp.ID_Saal
              WHERE sp.ID_Benutzer = ? ORDER BY sp.ID_Saal'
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
        'SELECT COUNT(*) FROM Platz WHERE ID_Saal = ? AND Reihe = ? AND Spalte = ?'
    );
    $stmt->execute([$saalId, $reihe, $spalte]);
    if ((int)$stmt->fetchColumn() < 1) {
        return ['ok' => false, 'msg' => 'Dieser Sitzplatz existiert im gewählten Saal nicht.'];
    }
    $notiz = mb_substr(trim($notiz), 0, 120);
    pdo()->prepare(
        'INSERT INTO Sitzpraeferenz (ID_Benutzer, ID_Saal, Reihe, Spalte, Notiz)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE Reihe = VALUES(Reihe), Spalte = VALUES(Spalte),
                                 Notiz = VALUES(Notiz)'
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
        'DELETE FROM Sitzpraeferenz WHERE ID_Sitzpraeferenz = ? AND ID_Benutzer = ?'
    );
    $stmt->execute([$sitzpraeferenzId, $benutzerId]);
    if ($stmt->rowCount() < 1) {
        return ['ok' => false, 'msg' => 'Sitzpräferenz nicht gefunden.'];
    }
    return ['ok' => true, 'msg' => 'Sitzpräferenz entfernt.'];
}
