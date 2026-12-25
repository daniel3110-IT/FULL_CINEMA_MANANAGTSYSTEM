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
            'SELECT a.date, a.screening_time, a.special_id, s.hall_id, s.name AS SaalName, s.type AS SaalTyp, f.title
             FROM screenings a
             LEFT JOIN halls s ON s.hall_id = a.hall_id
             LEFT JOIN films f ON f.film_id = a.film_id
             WHERE a.screening_id = ?'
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
            'SELECT a.screening_id, a.date, a.screening_time, s.hall_id, s.name AS SaalName
             FROM screenings a
             LEFT JOIN halls s ON s.hall_id = a.hall_id
             WHERE a.film_id = ?
             ORDER BY a.date, a.screening_time'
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
            'SELECT seat_row, seat_column FROM reservation_seats WHERE screening_id = ?'
        );
        $stmt->execute([$auffuehrungId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });
}
