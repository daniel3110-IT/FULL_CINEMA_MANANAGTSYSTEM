<?php

/**
 * Rev. 53 (P3-3): Loyalty points engine.
 *
 * Default: 10 points per EUR 1 spent (configurable via Konfiguration
 * `loyalty_points_per_euro`); 100 points redeem for EUR 5.00 (configurable via
 * `loyalty_euro_per_100_points`). Points are granted after every successful
 * booking and tracked in table `TreuePunkte`; the balance lives denormalised
 * in `Benutzer.TreuePunkteGuthaben`.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Points granted per EUR 1 spent (configurable, minimum 1). */
function loyalty_punkte_pro_euro(): int
{
    return max(1, (int)konfiguration('loyalty_points_per_euro', '10'));
}

/** Grant points to a user (booking, bonus, signup, refund). */
function punkte_gutschrift(int $benutzerId, int $punkte, string $quelle, ?int $resId, ?string $notiz): void
{
    if ($punkte <= 0) {
        return;
    }
    try {
        pdo()->prepare(
            'INSERT INTO TreuePunkte (ID_Benutzer, Punkte, Quelle, ID_Reservierung, Notiz)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$benutzerId, $punkte, $quelle, $resId, $notiz]);
        pdo()->prepare(
            'UPDATE Benutzer SET TreuePunkteGuthaben = TreuePunkteGuthaben + ? WHERE ID_Benutzer = ?'
        )->execute([$punkte, $benutzerId]);
    } catch (PDOException) {
        // Loyalty table missing → booking must not break.
    }
}

/** Deduct points. Returns false when the balance is insufficient. */
function punkte_abzug(int $benutzerId, int $punkte, string $notiz): bool
{
    if ($punkte <= 0) {
        return true;
    }
    try {
        $stmt = pdo()->prepare('SELECT TreuePunkteGuthaben FROM Benutzer WHERE ID_Benutzer = ?');
        $stmt->execute([$benutzerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $balance = (int)($row['TreuePunkteGuthaben'] ?? 0);
        if ($balance < $punkte) {
            return false;
        }
        pdo()->prepare(
            'INSERT INTO TreuePunkte (ID_Benutzer, Punkte, Quelle, Notiz)
             VALUES (?, ?, \'redeem\', ?)'
        )->execute([$benutzerId, -$punkte, $notiz]);
        pdo()->prepare(
            'UPDATE Benutzer SET TreuePunkteGuthaben = TreuePunkteGuthaben - ? WHERE ID_Benutzer = ?'
        )->execute([$punkte, $benutzerId]);
        return true;
    } catch (PDOException) {
        return false;
    }
}

/** Points earned for a booking amount. */
function punkte_berechnen(float $betrag): int
{
    return (int)floor($betrag * loyalty_punkte_pro_euro());
}

/** Current points balance of a user. */
function punkte_guthaben(int $benutzerId): int
{
    try {
        $stmt = pdo()->prepare('SELECT TreuePunkteGuthaben FROM Benutzer WHERE ID_Benutzer = ?');
        $stmt->execute([$benutzerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['TreuePunkteGuthaben'] ?? 0);
    } catch (PDOException) {
        return 0;
    }
}

/** EUR value of a points amount (default: 100 points = EUR 5.00). */
function loyalty_punkte_wert_in_euro(int $punkte): float
{
    $rate = (float)konfiguration('loyalty_euro_per_100_points', '5.00');
    return round($punkte * $rate / 100.0, 2);
}

/** Recent point transactions of a user (newest first). */
function punkte_historie(int $benutzerId, int $limit = 50): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT ID_Punkt, Punkte, Quelle, ID_Reservierung, Notiz, Erstellt
               FROM TreuePunkte WHERE ID_Benutzer = ?
              ORDER BY Erstellt DESC, ID_Punkt DESC LIMIT ?'
        );
        $stmt->execute([$benutzerId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}
