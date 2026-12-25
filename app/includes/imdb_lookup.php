<?php

/**
 * Rev. 85 (S10): ImdbLookupService - local ImdbRecord dataset + instant movie search.
 * NO invented IMDb API (D-85-07). Optional live enrichment stays behind a flag and
 * is NOT called here (external API = §2c cost gate).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/i18n.php';

/** Look up one ImdbRecord by IMDb id (returns [] when missing). */
function imdb_lookup_by_id(string $imdbId, ?string $locale = null): array
{
    try {
        $stmt = pdo()->prepare('SELECT * FROM imdb_records WHERE imdb_id = ? LIMIT 1');
        $stmt->execute([$imdbId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return [];
        }
        $loc = $locale ?? i18n_sprache();
        return [
            'imdbId' => (string)$row['imdb_id'],
            'title' => $loc === 'en'
                ? ((string)($row['title_en'] ?: $row['title_de']))
                : (string)$row['title_de'],
            'year' => (int)($row['year'] ?? 0),
            'rated' => (string)($row['rated'] ?? ''),
            'runtimeMin' => (int)($row['runtime_min'] ?? 0),
            'rating' => (float)($row['rating'] ?? 0),
            'poster' => (string)($row['poster_url'] ?? ''),
        ];
    } catch (Throwable) {
        return [];
    }
}

/**
 * Instant live movie search: bilingual Film + ImdbRecord match.
 * @return list<array<string,mixed>>
 */
function movie_search_instant(string $q, ?string $locale = null, int $limit = 20): array
{
    $q = trim($q);
    if ($q === '' || mb_strlen($q) > 80) {
        return [];
    }
    $loc = $locale ?? i18n_sprache();
    $limit = max(1, min(50, $limit));
    $like = '%' . $q . '%';
    try {
        $stmt = pdo()->prepare(
            'SELECT f.`film_id` AS id, f.`title` AS titel, f.`title_en` AS titelEn,
                    f.`release_year` AS jahr, f.`age_rating` AS fsk, f.`imdb_id` AS imdbId
               FROM `films` f
              WHERE f.`title` LIKE ? OR f.`title_en` LIKE ? OR f.`original_title` LIKE ?
              ORDER BY f.`film_id` DESC
              LIMIT ' . $limit
        );
        $stmt->execute([$like, $like, $like]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[] = [
                'id' => (int)$r['id'],
                'title' => $loc === 'en' ? ((string)($r['titelEn'] ?: $r['titel'])) : (string)$r['titel'],
                'year' => (int)($r['jahr'] ?? 0),
                'fsk' => (int)($r['fsk'] ?? 0),
                'imdbId' => (string)($r['imdbId'] ?? ''),
            ];
        }
        return $out;
    } catch (Throwable) {
        return [];
    }
}
