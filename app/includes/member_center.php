<?php

/**
 * Rev. 63: Member center server-side helpers (S6–S10).
 *
 * Server-side truth for the member area expansion:
 *   - loyalty tiers (TreueStufe): lookup + persist Benutzer.LoyaltyTier
 *   - member identity: MitgliederID (CH-M-000001) + signed QR member pass
 *   - watchlist (Merkliste) + movie journal (FilmJournal) read helpers
 *
 * Contract-first: every function returns plain arrays/scalars so future REST
 * endpoints (api v2) and views share the same logic. No HTML here.
 * Degrades gracefully (empty result) when the Rev. 63 tables are not migrated.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/secrets.php';

/**
 * Active loyalty tiers ordered by MinPunkte (cached per request).
 * @return list<array<string,mixed>>
 */
function treue_stufen(): array
{
    static $stufen = null;
    if ($stufen !== null) {
        return $stufen;
    }
    try {
        $stufen = pdo()->query(
            'SELECT ID_Stufe, Schluessel, Bezeichnung, MinPunkte, RabattProzent, Vorteile
               FROM TreueStufe WHERE Aktiv = 1 ORDER BY MinPunkte ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $stufen = [];
    }
    return $stufen;
}

/**
 * Tier row matching a points balance (falls back to the lowest tier).
 * @return array<string,mixed>|null
 */
function treue_stufe_fuer_punkte(int $punkte): ?array
{
    $treffer = null;
    foreach (treue_stufen() as $stufe) {
        if ($punkte >= (int)$stufe['MinPunkte']) {
            $treffer = $stufe;
        }
    }
    return $treffer ?? (treue_stufen()[0] ?? null);
}

/**
 * Recompute Benutzer.LoyaltyTier from TreuePunkteGuthaben and persist it.
 * Returns the tier key ('' when the tier table is missing).
 */
function treue_stufe_aktualisieren(int $benutzerId): string
{
    try {
        $stmt = pdo()->prepare('SELECT TreuePunkteGuthaben FROM Benutzer WHERE ID_Benutzer = ?');
        $stmt->execute([$benutzerId]);
        $punkte = (int)$stmt->fetchColumn();
        $stufe = treue_stufe_fuer_punkte($punkte);
        if ($stufe === null) {
            return '';
        }
        pdo()->prepare('UPDATE Benutzer SET LoyaltyTier = ? WHERE ID_Benutzer = ?')
            ->execute([$stufe['Schluessel'], $benutzerId]);
        return (string)$stufe['Schluessel'];
    } catch (PDOException) {
        return '';
    }
}

/** Human-readable member number derived from the user ID: CH-M-000001. */
function mitgliedsnummer(int $benutzerId): string
{
    return 'CH-M-' . str_pad((string)$benutzerId, 6, '0', STR_PAD_LEFT);
}

/** Signing material for the member QR pass (binary) or null when unset. */
function mitglied_qr_schluessel(): ?string
{
    return secret_schluessel();
}

/** Deterministic signed member QR payload (hex). Fail-open to a plain hash. */
function mitglied_qr_berechnen(string $mitgliederId): string
{
    $key = mitglied_qr_schluessel();
    if ($key !== null) {
        return hash_hmac('sha256', 'CH-MEMBER|' . $mitgliederId, $key);
    }
    return hash('sha256', 'CH-MEMBER|' . $mitgliederId);
}

/**
 * Ensure MitgliederID + QrMitgliederCode exist for a user (idempotent).
 * @return array{mitglieder_id:string, qr_code:string}
 */
function mitglied_identitaet_sichern(int $benutzerId): array
{
    $mitgliederId = mitgliedsnummer($benutzerId);
    $qr = mitglied_qr_berechnen($mitgliederId);
    try {
        pdo()->prepare(
            'UPDATE Benutzer
                SET MitgliederID = COALESCE(MitgliederID, ?),
                    QrMitgliederCode = COALESCE(QrMitgliederCode, ?)
              WHERE ID_Benutzer = ?'
        )->execute([$mitgliederId, $qr, $benutzerId]);
    } catch (PDOException) {
        // Rev. 63 columns not migrated → identity helpers are a no-op.
    }
    return ['mitglieder_id' => $mitgliederId, 'qr_code' => $qr];
}

/**
 * Watchlist films for a member (most recent first).
 * @return list<array<string,mixed>>
 */
function merkliste_filme(int $benutzerId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT m.ID_Merkliste, m.ID_Film, m.Benachrichtigen, m.HinzugefuegtAm,
                    f.Titel, f.Genre, f.FSK, f.Premiere, f.PosterUrl, f.is_classic
               FROM Merkliste m
               JOIN Film f ON f.ID_Film = m.ID_Film
              WHERE m.ID_Benutzer = ?
              ORDER BY m.HinzugefuegtAm DESC'
        );
        $stmt->execute([$benutzerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}

/**
 * Personal cinema statistics from the movie journal.
 * @return array{filme:int, bewertung_schnitt:float, top_genre:string}
 */
function journal_statistik(int $benutzerId): array
{
    $stats = ['filme' => 0, 'bewertung_schnitt' => 0.0, 'top_genre' => ''];
    try {
        $stmt = pdo()->prepare(
            'SELECT COUNT(*) AS n, AVG(Bewertung) AS avg_b
               FROM FilmJournal WHERE ID_Benutzer = ?'
        );
        $stmt->execute([$benutzerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $stats['filme'] = (int)($row['n'] ?? 0);
        $stats['bewertung_schnitt'] = round((float)($row['avg_b'] ?? 0), 2);

        $stmt = pdo()->prepare(
            'SELECT f.Genre, COUNT(*) AS n
               FROM FilmJournal j JOIN Film f ON f.ID_Film = j.ID_Film
              WHERE j.ID_Benutzer = ?
              GROUP BY f.Genre ORDER BY n DESC LIMIT 1'
        );
        $stmt->execute([$benutzerId]);
        $stats['top_genre'] = (string)($stmt->fetchColumn() ?: '');
    } catch (PDOException) {
        // Journal not migrated yet → zeroed stats.
    }
    return $stats;
}

/**
 * Rev. 63: CineClub tier discount on the pure ticket sum (open question 1).
 * Opt-in via admin toggle `loyalty_tier_rabatt_aktiv` — DEFAULT OFF, so the
 * existing pricing chain is unchanged until an admin enables it.
 * Server-side truth only (never trust client-calculated prices).
 */
function treue_rabatt_betrag(float $summe, ?int $benutzerId): float
{
    if ($benutzerId === null || $summe <= 0.0) {
        return 0.0;
    }
    if (konfiguration('loyalty_tier_rabatt_aktiv', '0') !== '1') {
        return 0.0;
    }
    try {
        $stmt = pdo()->prepare('SELECT LoyaltyTier FROM Benutzer WHERE ID_Benutzer = ?');
        $stmt->execute([$benutzerId]);
        $stufe = (string)($stmt->fetchColumn() ?: '');
        $pct = 0.0;
        foreach (treue_stufen() as $s) {
            if ((string)$s['Schluessel'] === $stufe) {
                $pct = (float)$s['RabattProzent'];
                break;
            }
        }
        if ($pct <= 0.0) {
            return 0.0;
        }
        return round($summe * $pct / 100, 2);
    } catch (PDOException) {
        return 0.0;
    }
}
