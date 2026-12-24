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
            'SELECT ID_Benutzer, Email, Name, Rolle, Aktiv, AuthQuelle,
                    MitgliedBis, TreuePunkteGuthaben
             FROM Benutzer WHERE ID_Benutzer = ?'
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
            'SELECT r.ID_Reservierung, r.ID_Auffuehrung, r.Anzahl, r.GesamtPreis, r.Status,
                    a.Datum, a.Uhrzeit, f.Titel
             FROM Reservierung r
             LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = r.ID_Auffuehrung
             LEFT JOIN Film f ON f.ID_Film = a.ID_Film
             WHERE r.ID_Benutzer = ?
             ORDER BY a.Datum DESC, a.Uhrzeit DESC'
        );
        $stmt->execute([$benutzerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });
}
