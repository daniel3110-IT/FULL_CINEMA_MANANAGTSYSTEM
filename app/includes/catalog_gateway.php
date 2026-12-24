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
        'SELECT ID_Film, Titel, TitelEn, Genre, FSK, Laenge, Preis, LogenPreis,
                Beschreibung, BeschreibungEn, Format, Sprache, Premiere, PosterUrl
         FROM Film WHERE Aktiv = 1 ORDER BY Titel'
    )->fetchAll(PDO::FETCH_ASSOC));
}

/** Single film by id (any Aktiv state — the detail page reads archive films too). */
function catalog_film(int $filmId): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/catalog/films/' . $filmId);
    }
    return catalog_direkt(static function () use ($filmId): ?array {
        $stmt = pdo()->prepare('SELECT * FROM Film WHERE ID_Film = ?');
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
            'SELECT a.ID_Auffuehrung, a.ID_Film, a.Datum, a.Uhrzeit,
                    s.Name AS SaalName, s.Typ AS SaalTyp, sp.Name AS SpecialName
             FROM Auffuehrung a
             LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
             LEFT JOIN Special sp ON sp.ID = a.ID_Special
             WHERE a.ID_Film = ? AND a.Datum >= CURDATE()
               AND (s.Typ IS NULL OR s.Typ <> \'lounge\' OR a.ID_Special IS NOT NULL)
             ORDER BY a.Datum, a.Uhrzeit'
        );
        $stmt->execute([$filmId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });
}

/** Upcoming programme slots (all films), optionally filtered to one Special. */
function catalog_programm_vorstellungen(?int $specialId = null): array
{
    if (gateway_aktiv()) {
        return gateway_request(
            'GET',
            'internal/v1/catalog/programme' . ($specialId !== null ? '?special=' . $specialId : '')
        );
    }
    return catalog_direkt(static function () use ($specialId): array {
        $sql = 'SELECT a.ID_Auffuehrung, a.ID_Film, a.Datum, a.Uhrzeit,
                       s.Name AS SaalName, sp.Name AS SpecialName
                FROM Auffuehrung a
                LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
                LEFT JOIN Special sp ON sp.ID = a.ID_Special
                WHERE a.Datum >= CURDATE()';
        if ($specialId !== null) {
            $stmt = pdo()->prepare($sql . ' AND a.ID_Special = ? ORDER BY a.Datum, a.Uhrzeit');
            $stmt->execute([$specialId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return pdo()->query($sql . ' ORDER BY a.Datum, a.Uhrzeit')->fetchAll(PDO::FETCH_ASSOC);
    });
}
