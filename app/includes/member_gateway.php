<?php

/**
 * Rev. 83 (S14): member/account data provider — read paths of the member centre
 * on the data gateway (strangler pattern, ADR-Rev83-01).
 *
 * direct  → same SQL via pdo(); service → core-api internal REST (internal/v1/member/…).
 * NEVER throws · returns ['ok'=>bool,'data'=>mixed,'error'=>string,'code'=>int].
 * OWNERSHIP: callers pass the SESSION user's id (never a request parameter);
 * internal endpoints are token-gated and served on the internal network only.
 * Mutations (watchlist/journal/seat prefs/checkout) stay local until S16.
 */

declare(strict_types=1);

require_once __DIR__ . '/data_gateway.php';
require_once __DIR__ . '/catalog_gateway.php';   // reuse catalog_direkt() envelope helper

/** Core account row of one member (profile + membership + loyalty points). */
function member_stammdaten(int $benutzerId): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/member/profile?benutzer=' . $benutzerId);
    }
    return catalog_direkt(static function () use ($benutzerId): ?array {
        $stmt = pdo()->prepare(
            'SELECT member_id, email, name, role, is_active, auth_source,
                    member_until, loyalty_points_balance
             FROM members WHERE member_id = ?'
        );
        $stmt->execute([$benutzerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    });
}

/** Own bookings of one member (newest screening first). */
function member_eigene_buchungen(int $benutzerId): array
{
    if (gateway_aktiv()) {
        return gateway_request('GET', 'internal/v1/member/bookings?benutzer=' . $benutzerId);
    }
    return catalog_direkt(static function () use ($benutzerId): array {
        $stmt = pdo()->prepare(
            'SELECT r.reservation_id, r.screening_id, r.quantity, r.total_price, r.status,
                    a.date, a.screening_time, f.title
             FROM reservations r
             LEFT JOIN screenings a ON a.screening_id = r.screening_id
             LEFT JOIN films f ON f.film_id = a.film_id
             WHERE r.member_id = ?
             ORDER BY a.date DESC, a.screening_time DESC'
        );
        $stmt->execute([$benutzerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });
}
