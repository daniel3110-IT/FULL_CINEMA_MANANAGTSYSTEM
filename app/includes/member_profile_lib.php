<?php

/**
 * Rev. 63: Member profile & insights helpers — module split from
 * member_actions.php to keep both files under the ~350-line guardrail.
 * Contains: journal entries/save, chart datasets, recommendations, release
 * alerts, stats block, digital pass, profile preferences.
 * Included via member_actions.php — the function set is unchanged.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/member_center.php';

/** Personal movie journal timeline (newest first, max 50 entries). */
function member_journal_eintraege(int $benutzerId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT j.id, j.film_id, j.visited_at, j.rating, j.note, j.created_at,
                    f.title, f.genre, f.age_rating, f.poster_url
               FROM film_journal j JOIN films f ON f.film_id = j.film_id
              WHERE j.member_id = ?
              ORDER BY j.visited_at DESC, j.id DESC LIMIT 50'
        );
        $stmt->execute([$benutzerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}

/** Add a journal entry (private rating 1..5, validated server-side). */
function member_journal_speichern(
    int $benutzerId,
    int $filmId,
    string $besuchtAm,
    ?int $bewertung,
    string $notiz = ''
): array {
    $stmt = pdo()->prepare('SELECT COUNT(*) FROM films WHERE film_id = ?');
    $stmt->execute([$filmId]);
    if ((int)$stmt->fetchColumn() < 1) {
        return ['ok' => false, 'msg' => 'Film nicht gefunden.'];
    }
    $datum = DateTime::createFromFormat('Y-m-d', $besuchtAm);
    if ($datum === false || $datum->format('Y-m-d') !== $besuchtAm) {
        return ['ok' => false, 'msg' => 'Besuchsdatum muss JJJJ-MM-TT sein.'];
    }
    if ($datum > new DateTimeImmutable('today')) {
        return ['ok' => false, 'msg' => 'Das Besuchsdatum darf nicht in der Zukunft liegen.'];
    }
    if ($bewertung !== null && ($bewertung < 1 || $bewertung > 5)) {
        return ['ok' => false, 'msg' => 'Bewertung muss zwischen 1 und 5 Sternen liegen.'];
    }
    $notiz = mb_substr(trim($notiz), 0, 1000);
    pdo()->prepare(
        'INSERT INTO film_journal (member_id, film_id, visited_at, rating, note)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([$benutzerId, $filmId, $besuchtAm, $bewertung, $notiz !== '' ? $notiz : null]);
    return ['ok' => true, 'msg' => 'Journal-Eintrag gespeichert.'];
}

/** Genre preferences of a member (FavoritenGenres JSON + journal top genre). */
function member_genre_praeferenzen(int $benutzerId): array
{
    $stmt = pdo()->prepare('SELECT favorite_genres FROM members WHERE member_id = ?');
    $stmt->execute([$benutzerId]);
    $roh = (string)($stmt->fetchColumn() ?: '');
    $genres = json_decode($roh, true);
    $liste = [];
    if (is_array($genres)) {
        foreach ($genres as $g) {
            if (is_string($g) && trim($g) !== '') {
                $liste[] = trim($g);
            }
        }
    }
    $stats = journal_statistik($benutzerId);
    if ($stats['top_genre'] !== '') {
        $liste[] = $stats['top_genre'];
    }
    $liste = array_values(array_unique($liste));
    return array_slice($liste, 0, 4);
}

/** Personalised recommendations (genre match, never journal-watched films). */
function member_empfehlungen(int $benutzerId): array
{
    try {
        $genres = member_genre_praeferenzen($benutzerId);
        $sql = 'SELECT f.film_id, f.title, f.genre, f.age_rating, f.premiere_date, f.poster_url, f.is_classic
                  FROM films f
                 WHERE f.is_active = 1
                   AND f.film_id NOT IN (SELECT film_id FROM film_journal WHERE member_id = ?)';
        $params = [$benutzerId];
        if ($genres !== []) {
            $teile = [];
            foreach ($genres as $g) {
                $teile[] = 'f.genre LIKE ?';
                $params[] = '%' . $g . '%';
            }
            $sql .= ' AND (' . implode(' OR ', $teile) . ')';
        }
        $sql .= ' ORDER BY f.premiere_date DESC, f.film_id DESC LIMIT 8';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}

/** Release alerts: upcoming films on the watchlist or matching genre prefs. */
function member_release_alerts(int $benutzerId): array
{
    try {
        $genres = member_genre_praeferenzen($benutzerId);
        $sql = 'SELECT f.film_id, f.title, f.genre, f.age_rating, f.premiere_date, f.poster_url
                  FROM films f
                 WHERE f.is_active = 1 AND f.premiere_date > CURDATE()
                   AND (f.film_id IN (SELECT film_id FROM watchlist WHERE member_id = ?)';
        $params = [$benutzerId];
        if ($genres !== []) {
            $teile = [];
            foreach ($genres as $g) {
                $teile[] = 'f.genre LIKE ?';
                $params[] = '%' . $g . '%';
            }
            $sql .= ' OR ' . implode(' OR ', $teile);
        }
        $sql .= ') ORDER BY f.premiere_date ASC LIMIT 12';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}

/** Compact stats block for API + member-center header. */
function member_statistik(int $benutzerId): array
{
    $stats = journal_statistik($benutzerId);
    try {
        $stmt = pdo()->prepare('SELECT COUNT(*) FROM watchlist WHERE member_id = ?');
        $stmt->execute([$benutzerId]);
        $stats['merkliste'] = (int)$stmt->fetchColumn();
    } catch (PDOException) {
        $stats['merkliste'] = 0;   // Rev. 63 tables not migrated yet
    }
    $stmt = pdo()->prepare('SELECT loyalty_points_balance FROM members WHERE member_id = ?');
    $stmt->execute([$benutzerId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $stats['punkte'] = (int)($row['loyalty_points_balance'] ?? 0);
    // Rev. 65 (OT-001): tier derived from points — no LoyaltyTier column read.
    $stats['tier'] = (string)(treue_stufe_fuer_punkte($stats['punkte'])['key_name'] ?? 'bronze');
    return $stats;
}

/** Digital member pass payload (identity is ensured idempotently). */
function member_digital_pass(int $benutzerId): array
{
    $ident = mitglied_identitaet_sichern($benutzerId);
    $stmt = pdo()->prepare(
        'SELECT name, loyalty_points_balance, membership_type, member_until FROM members WHERE member_id = ?'
    );
    $stmt->execute([$benutzerId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    // Rev. 65 (OT-001): tier derived from points — no LoyaltyTier column read.
    $tier = treue_stufe_fuer_punkte((int)($row['loyalty_points_balance'] ?? 0));
    return [
        'mitglieder_id'  => $ident['mitglieder_id'],
        'qr_code'        => $ident['qr_code'],
        'tier'           => (string)($tier['key_name'] ?? 'bronze'),
        'mitgliedschaft' => (string)($row['membership_type'] ?? 'keine'),
        'gueltig_bis'    => $row['member_until'] ?? null,
    ];
}

/** Save member preferences / extended master data (validated server-side). */
function member_praeferenzen_speichern(int $benutzerId, array $daten): array
{
    $sprachen = ['DE', 'OV', 'OmU', 'Dubbed'];
    $sprache = (string)($daten['sprach_praeferenz'] ?? 'DE');
    if (!in_array($sprache, $sprachen, true)) {
        return ['ok' => false, 'msg' => 'Ungültige Sprachpräferenz.'];
    }
    $land = mb_substr(trim((string)($daten['land'] ?? 'DE')), 0, 60);
    if ($land === '') {
        $land = 'DE';
    }
    // Favoriten-Genres: comma list or JSON array -> clean JSON (max 10 x 30 chars)
    $roh = $daten['favoriten_genres'] ?? [];
    if (is_string($roh)) {
        $roh = explode(',', $roh);
    }
    $genres = [];
    if (is_array($roh)) {
        foreach ($roh as $g) {
            if (!is_string($g)) {
                continue;
            }
            $g = mb_substr(trim($g), 0, 30);
            if ($g !== '') {
                $genres[] = $g;
            }
        }
    }
    $genres = array_slice(array_values(array_unique($genres)), 0, 10);
    $saal = (int)($daten['bevorzugter_saal'] ?? 0);
    if ($saal > 0) {
        $stmt = pdo()->prepare('SELECT COUNT(*) FROM halls WHERE hall_id = ?');
        $stmt->execute([$saal]);
        if ((int)$stmt->fetchColumn() < 1) {
            return ['ok' => false, 'msg' => 'Der gewählte Saal existiert nicht.'];
        }
    }
    $plz = trim((string)($daten['plz'] ?? ''));
    if ($plz !== '' && preg_match('/^\d{4,10}$/', $plz) !== 1) {
        return ['ok' => false, 'msg' => 'PLZ muss numerisch sein (4 bis 10 Ziffern).'];
    }
    $nl = !empty($daten['newsletter_optin']) ? 1 : 0;
    $push = !empty($daten['push_optin']) ? 1 : 0;
    $genresJson = json_encode($genres, JSON_UNESCAPED_UNICODE) ?: '[]';
    pdo()->prepare(
        'UPDATE members SET country = ?, language_preference = ?, favorite_genres = ?,
                preferred_hall_id = ?, newsletter_opt_in = ?, push_opt_in = ?
          WHERE member_id = ?'
    )->execute([$land, $sprache, $genresJson, $saal > 0 ? $saal : null, $nl, $push, $benutzerId]);
    if ($plz !== '') {
        pdo()->prepare('UPDATE members SET postal_code = ? WHERE member_id = ?')
            ->execute([$plz, $benutzerId]);
    }
    audit('praeferenzen_geaendert', 'Benutzer #' . $benutzerId);
    return ['ok' => true, 'msg' => 'Profil-Präferenzen gespeichert.'];
}

/**
 * Chart datasets for the journal tab (T10.4): genre distribution (top 6)
 * and the last 12 months as a full axis (empty months included).
 * @return array{genre:list<array{label:string,wert:float}>, monate:list<array{label:string,wert:float}>}
 */
function member_journal_diagramme(int $benutzerId): array
{
    $genre = [];
    $monate = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT f.genre, COUNT(*) AS n
               FROM film_journal j JOIN films f ON f.film_id = j.film_id
              WHERE j.member_id = ?
              GROUP BY f.genre ORDER BY n DESC, f.genre LIMIT 6'
        );
        $stmt->execute([$benutzerId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
            $genre[] = ['label' => (string)$z['genre'], 'wert' => (float)$z['n']];
        }
        $stmt = pdo()->prepare(
            "SELECT DATE_FORMAT(visited_at, '%Y-%m') AS Monat, COUNT(*) AS n
               FROM film_journal WHERE member_id = ? GROUP BY Monat"
        );
        $stmt->execute([$benutzerId]);
        $roh = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
            $roh[(string)$z['Monat']] = (int)$z['n'];
        }
        for ($i = 11; $i >= 0; $i--) {
            $key = date('Y-m', strtotime('-' . $i . ' month'));
            $monate[] = [
                'label' => date('m/Y', strtotime($key . '-01')),
                'wert'  => (float)($roh[$key] ?? 0),
            ];
        }
    } catch (PDOException) {
        // Journal/tables missing -> empty datasets (charts render a hint).
    }
    return ['genre' => $genre, 'monate' => $monate];
}
