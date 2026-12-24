<?php

/**
 * Rev. 83 (S13): booking/seats data provider — READ paths of the booking module
 * on the data gateway (strangler pattern, ADR-Rev83-01).
 *
 * direct  → same SQL via pdo() (dev monolith).
 * service → core-api internal REST (internal/v1/booking/…).
 * Contract: docs/05_openapi/cinehaus-internal-api-v1.yaml · NEVER throws ·
 *           returns ['ok'=>bool,'data'=>mixed,'error'=>string,'code'=>int].
 * NOTE: the checkout transaction (writes) stays local until the S16 lockdown.
 */

declare(strict_types=1);

require_once __DIR__ . '/data_gateway.php';
require_once __DIR__ . '/catalog_gateway.php';   // reuse catalog_direkt() envelope helper

/** Screening context for the seat page (hall, type, special, film title). */
function booking_vorstellung(int $auffuehrungId): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/booking/screening?auffuehrung=' . $auffuehrungId);
    }
    return catalog_direkt(static function () use ($auffuehrungId): ?array {
        $stmt = pdo()->prepare(
            'SELECT a.Datum, a.Uhrzeit, a.ID_Special, s.ID_Saal, s.Name AS SaalName, s.Typ AS SaalTyp, f.Titel
             FROM Auffuehrung a
             LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
             LEFT JOIN Film f ON f.ID_Film = a.ID_Film
             WHERE a.ID_Auffuehrung = ?'
        );
        $stmt->execute([$auffuehrungId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    });
}

/** ALL screenings of one film (screening page — incl. past dates). */
function booking_film_vorstellungen(int $filmId): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/booking/screenings?film=' . $filmId);
    }
    return catalog_direkt(static function () use ($filmId): array {
        $stmt = pdo()->prepare(
            'SELECT a.ID_Auffuehrung, a.Datum, a.Uhrzeit, s.ID_Saal, s.Name AS SaalName
             FROM Auffuehrung a
             LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
             WHERE a.ID_Film = ?
             ORDER BY a.Datum, a.Uhrzeit'
        );
        $stmt->execute([$filmId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });
}

/** Occupied seats of one screening (data behind the double-booking guard). */
function booking_belegte_sitze(int $auffuehrungId): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/booking/occupied?auffuehrung=' . $auffuehrungId);
    }
    return catalog_direkt(static function () use ($auffuehrungId): array {
        $stmt = pdo()->prepare(
            'SELECT Reihe, Spalte FROM Res_beinh_Platz WHERE ID_Auffuehrung = ?'
        );
        $stmt->execute([$auffuehrungId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });
}
