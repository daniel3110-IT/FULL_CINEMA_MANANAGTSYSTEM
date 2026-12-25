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
            'SELECT id, key_name, label, min_points, discount_percent, perks
               FROM loyalty_tiers WHERE is_active = 1 ORDER BY min_points ASC'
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
        if ($punkte >= (int)$stufe['min_points']) {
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
        $stmt = pdo()->prepare('SELECT loyalty_points_balance FROM members WHERE member_id = ?');
        $stmt->execute([$benutzerId]);
        $punkte = (int)$stmt->fetchColumn();
        $stufe = treue_stufe_fuer_punkte($punkte);
        if ($stufe === null) {
            return '';
        }
        pdo()->prepare('UPDATE members SET loyalty_tier = ? WHERE member_id = ?')
            ->execute([$stufe['key_name'], $benutzerId]);
        return (string)$stufe['key_name'];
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
            'UPDATE members
                SET membership_id = COALESCE(membership_id, ?),
                    qr_membership_code = COALESCE(qr_membership_code, ?)
              WHERE member_id = ?'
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
            'SELECT m.id, m.film_id, m.notify, m.added_at,
                    f.title, f.genre, f.age_rating, f.premiere_date, f.poster_url, f.is_classic
               FROM watchlist m
               JOIN films f ON f.film_id = m.film_id
              WHERE m.member_id = ?
              ORDER BY m.added_at DESC'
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
            'SELECT COUNT(*) AS n, AVG(rating) AS avg_b
               FROM film_journal WHERE member_id = ?'
        );
        $stmt->execute([$benutzerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $stats['filme'] = (int)($row['n'] ?? 0);
        $stats['bewertung_schnitt'] = round((float)($row['avg_b'] ?? 0), 2);

        $stmt = pdo()->prepare(
            'SELECT f.genre, COUNT(*) AS n
               FROM film_journal j JOIN films f ON f.film_id = j.film_id
              WHERE j.member_id = ?
              GROUP BY f.genre ORDER BY n DESC LIMIT 1'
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
        $stmt = pdo()->prepare('SELECT loyalty_tier FROM members WHERE member_id = ?');
        $stmt->execute([$benutzerId]);
        $stufe = (string)($stmt->fetchColumn() ?: '');
        $pct = 0.0;
        foreach (treue_stufen() as $s) {
            if ((string)$s['key_name'] === $stufe) {
                $pct = (float)$s['discount_percent'];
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
