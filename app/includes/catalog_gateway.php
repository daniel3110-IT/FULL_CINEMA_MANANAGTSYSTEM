<?php

/**
 * Rev. 83 (S12): catalog/programme data provider — the first module migrated
 * onto the data gateway (strangler pattern, ADR-Rev83-01, target architecture §3).
 *
 * CINEHAUS_DATA_MODE=direct  → the same SQL runs locally via pdo() (dev monolith).
 * CINEHAUS_DATA_MODE=service → core-api internal REST (internal/v1/catalog/…),
 *                              contract: docs/05_openapi/cinehaus-internal-api-v1.yaml
 *
 * Contract: every function returns ['ok'=>bool,'data'=>mixed,'error'=>string,'code'=>int]
 * and NEVER throws. Read-only module (the catalogue has no write paths).
 */

declare(strict_types=1);

require_once __DIR__ . '/data_gateway.php';

/**
 * Run a local (direct-mode) query closure inside the standard envelope.
 * @return array{ok:bool,data:mixed,error:string,code:int}
 */
function catalog_direkt(callable $fn): array
{
    try {
        return ['ok' => true, 'data' => $fn(), 'error' => '', 'code' => 0];
    } catch (Throwable $e) {
        error_log('[catalog_gateway] ' . $e->getMessage());
        return ['ok' => false, 'data' => null, 'error' => 'catalog query failed', 'code' => 500];
    }
}

/** Active films for the programme page (ordered by title). */
function catalog_filme(): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/catalog/films');
    }
    return catalog_direkt(static fn (): array => pdo()->query(
        'SELECT film_id, title, title_en, genre, age_rating, duration, price, loge_price,
                description, description_en, format, language, premiere_date, poster_url
         FROM films WHERE is_active = 1 ORDER BY title'
    )->fetchAll(PDO::FETCH_ASSOC));
}

/** Single film by id (any Aktiv state — the detail page reads archive films too). */
function catalog_film(int $filmId): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/catalog/films/' . $filmId);
    }
    return catalog_direkt(static function () use ($filmId): ?array {
        $stmt = pdo()->prepare('SELECT * FROM films WHERE film_id = ?');
        $stmt->execute([$filmId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    });
}

/** Upcoming screenings of one film (lounge halls only with a Special reference). */
function catalog_vorstellungen(int $filmId): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/catalog/screenings?film=' . $filmId);
    }
    return catalog_direkt(static function () use ($filmId): array {
        $stmt = pdo()->prepare(
            'SELECT a.screening_id, a.film_id, a.date, a.screening_time,
                    s.name AS SaalName, s.type AS SaalTyp, sp.name AS SpecialName
             FROM screenings a
             LEFT JOIN halls s ON s.hall_id = a.hall_id
             LEFT JOIN specials sp ON sp.id = a.special_id
             WHERE a.film_id = ? AND a.date >= CURDATE()
               AND (s.type IS NULL OR s.type <> \'lounge\' OR a.special_id IS NOT NULL)
             ORDER BY a.date, a.screening_time'
        );
        $stmt->execute([$filmId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });
}

/**
 * Upcoming programme slots (all films), optionally filtered to one Special.
 * Rev. 104: $tage > 0 limits the window to the next N days. The seed calendar
 * spans a full year — without the window the programme page rendered 34 MB.
 */
function catalog_programm_vorstellungen(?int $specialId = null, int $tage = 0): array
{
    if (gateway_aktiv()) {
        $query = [];
        if ($specialId !== null) {
            $query[] = 'special=' . $specialId;
        }
        if ($tage > 0) {
            $query[] = 'days=' . $tage;
        }
        return gateway_request(
            'GET',
            'internal/v1/catalog/programme' . ($query !== [] ? '?' . implode('&', $query) : '')
        );
    }
    return catalog_direkt(static function () use ($specialId, $tage): array {
        $sql = 'SELECT a.screening_id, a.film_id, a.date, a.screening_time,
                       s.name AS SaalName, sp.name AS SpecialName
                FROM screenings a
                LEFT JOIN halls s ON s.hall_id = a.hall_id
                LEFT JOIN specials sp ON sp.id = a.special_id
                WHERE a.date >= CURDATE()';
        if ($tage > 0) {
            $sql .= ' AND a.date <= DATE_ADD(CURDATE(), INTERVAL ' . (int)$tage . ' DAY)';
        }
        if ($specialId !== null) {
            $stmt = pdo()->prepare($sql . ' AND a.special_id = ? ORDER BY a.date, a.screening_time');
            $stmt->execute([$specialId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return pdo()->query($sql . ' ORDER BY a.date, a.screening_time')->fetchAll(PDO::FETCH_ASSOC);
    });
}
