<?php

/**
 * Archive filter (Rev. 44) – backend query builder for the public
 * Archiv-Seite (app/pages/archive.php).
 *
 * Filter (alle optional, GET-Parameter, parametrisiert/Prepared):
 *   search  – free text over title / TitelEn / film series name (LIKE %…%)
 *   genre  – Genre-Keyword, matcht Film.Genre per LIKE %keyword%
 *   typ    – alle | classic | serie | standard
 *   reihe  – ID_Reihe (zeigt alle Teile einer Franchise, ORDER BY series_order)
 *   jahr   – Erscheinungsjahr (exakt)
 *
 * Nur archivierte Filme (Aktiv = 0). Die Indizes IDX_Film_classic,
 * IDX_Film_serie, IDX_Film_jahr (Rev. 44) speed up the filters.
 */

declare(strict_types=1);

/** Curated genre keywords for the dropdown (matches via LIKE). */
function archiv_genre_liste(): array
{
    return ['Action', 'Abenteuer', 'Animation', 'Drama', 'Fantasy', 'Historie',
            'Horror', 'Komödie', 'Krimi', 'Krieg', 'Musical', 'Musik', 'Romanze',
            'Sci-Fi', 'Thriller', 'Familie', 'Western', 'Mystery'];
}

/** GET-Filter einlesen + normalisieren. @return array<string,mixed> */
function archiv_filter(): array
{
    $suche = trim((string)($_GET['suche'] ?? ''));
    $genre = trim((string)($_GET['genre'] ?? ''));
    $typ   = (string)($_GET['typ'] ?? 'alle');
    if (!in_array($typ, ['alle', 'classic', 'serie', 'standard'], true)) {
        $typ = 'alle';
    }
    $reihe = filter_var($_GET['reihe'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $jahr  = filter_var($_GET['jahr'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1900, 'max_range' => 2100]]);
    // Rev. 46 (M-5): cast/crew personality filter (FilmCastCrew.person_id).
    $person = filter_var($_GET['person'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return [
        'suche'  => $suche,
        'genre'  => in_array($genre, archiv_genre_liste(), true) ? $genre : '',
        'typ'    => $typ,
        'reihe'  => $reihe === false ? 0 : (int)$reihe,
        'jahr'   => $jahr === false ? 0 : (int)$jahr,
        'person' => $person === false ? 0 : (int)$person,
    ];
}

/** All film series for the dropdown. @return list<array<string,mixed>> */
function archiv_reihen(): array
{
    try {
        return pdo()->query(
            'SELECT fr.id, fr.name, COUNT(f.film_id) AS teile
               FROM film_series fr
               JOIN films f ON f.series_id = fr.id AND f.is_active = 0
              GROUP BY fr.id, fr.name
              ORDER BY fr.name'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/**
 * Fetch archived films by filter.
 * @param array<string,mixed> $f  Ergebnis von archiv_filter()
 * @return list<array<string,mixed>>
 */
function archiv_filme(array $f): array
{
    $where  = ['f.is_active = 0'];
    $params = [];

    if (($f['suche'] ?? '') !== '') {
        // G3-08: explicit escape char `!` (independent of sql_mode
        // NO_BACKSLASH_ESCAPES); `!`, `%` and `_` in the input are escaped.
        $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string)$f['suche']) . '%';
        $where[] = "(f.title LIKE ? ESCAPE '!' OR f.title_en LIKE ? ESCAPE '!' OR fr.name LIKE ? ESCAPE '!')";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }
    if (($f['genre'] ?? '') !== '') {
        $where[]  = "f.genre LIKE ? ESCAPE '!'";
        $params[] = '%' . $f['genre'] . '%';
    }
    if (($f['typ'] ?? 'alle') === 'classic') {
        $where[] = 'f.is_classic = 1';
    } elseif (($f['typ'] ?? 'alle') === 'serie') {
        $where[] = 'f.series_id IS NOT NULL';
    } elseif (($f['typ'] ?? 'alle') === 'standard') {
        $where[] = '(f.series_id IS NULL AND f.is_classic = 0)';
    }
    if (($f['reihe'] ?? 0) > 0) {
        $where[]  = 'f.series_id = ?';
        $params[] = (int)$f['reihe'];
    }
    if (($f['jahr'] ?? 0) > 0) {
        $where[]  = 'f.release_year = ?';
        $params[] = (int)$f['jahr'];
    }
    // Rev. 46 (M-5): personality filter — films with this cast/crew member.
    if (($f['person'] ?? 0) > 0) {
        $where[]  = 'EXISTS (SELECT 1 FROM film_cast_crew fc
                              WHERE fc.film_id = f.film_id AND fc.person_id = ?)';
        $params[] = (int)$f['person'];
    }

    $order = (($f['reihe'] ?? 0) > 0)
        ? 'f.series_order ASC, f.title ASC'
        : 'f.premiere_date DESC, f.title ASC';

    $sql = 'SELECT f.film_id, f.title, f.title_en, f.genre, f.age_rating, f.duration,
                   f.price, f.loge_price, f.description, f.format, f.language,
                   f.premiere_date, f.poster_url, f.is_classic, f.series_id,
                   f.series_order, f.release_year, f.director,
                   fr.name AS series_name
              FROM films f
              LEFT JOIN film_series fr ON fr.id = f.series_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ' . $order;

    try {
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('[archive_filters] ' . $e->getMessage());
        return [];
    }
}
