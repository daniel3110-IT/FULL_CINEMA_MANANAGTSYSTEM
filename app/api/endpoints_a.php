<?php

/**
 * API dispatcher part A: public catalogue endpoints (health … reservierung).
 * Extracted from app/api/index.php (Phase II S3-006 split) — the switch
 * cases call api_out()/api_fehler() (never return); unmatched endpoints
 * fall through to the next dispatcher part.
 */

declare(strict_types=1);

function api_dispatch_a(string $endpunkt, string $ip, string $v1Arg): void
{
    switch ($endpunkt) {
    case '':
    case 'health':
        api_loggen($ip, 'health', true);
        api_out(200, ['status' => 'ok', 'version' => 'v1', 'created_at' => date('c')]);
        // no break needed (api_out exits).

    case 'filme':
        api_loggen($ip, 'filme', true);
        $zeilen = pdo()->query(
            'SELECT film_id, title, genre, age_rating, duration, price, loge_price, format, language, premiere_date
             FROM films WHERE is_active = 1 ORDER BY title'
        )->fetchAll(PDO::FETCH_ASSOC);
        api_out(200, ['filme' => $zeilen]);

    // Rev. 15: film detail of individual active films (incl. poster/trailer for
    // externe Systeme/Partner-Seiten). ?id=<film_id>
    case 'film':
        $filmId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($filmId === false) {
            api_loggen($ip, 'film', false);
            api_fehler(400, api_t(
                'Parameter id fehlt oder ist ungültig (Ganzzahl > 0).',
                'Parameter id missing or invalid (integer > 0).'
            ));
        }
        $stmt = pdo()->prepare(
            'SELECT film_id, title, genre, age_rating, duration, price, loge_price, description,
                    format, language, premiere_date, trailer_url, trailer_en_url, poster_url
             FROM films WHERE film_id = ? AND is_active = 1'
        );
        $stmt->execute([$filmId]);
        $film = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        if ($film === null) {
            api_loggen($ip, 'film', false);
            api_fehler(404, api_t('Film nicht gefunden oder nicht aktiv.', 'Film not found or inactive.'));
        }
        // poster resolution as on the web (central logic from includes/poster.php).
        require_once __DIR__ . '/../includes/poster.php';
        $film['PosterAufgeloest'] = poster_pfad($film);
        // Rev. 46 (M-5): Cast/Crew personalities of the film (read-only).
        require_once __DIR__ . '/../includes/personalities.php';
        $film['persoenlichkeiten'] = film_persoenlichkeiten((int)$film['film_id'], false);
        api_loggen($ip, 'film', true);
        api_out(200, ['film' => $film]);

    // Rev. 44: film archive with filters (classics / film series / genre / year).
    // GET api/index.php?endpunkt=archiv&suche=…&genre=…&typ=classic&reihe=1&jahr=1999
    case 'archiv':
    case 'archive':
        require_once __DIR__ . '/../includes/archive_filters.php';
        if ($v1Arg !== '') {
            $_GET['reihe'] = $v1Arg;   // Rev. 45 (G7-06): /v1/archiv/{reihe} → Filter wie ?reihe=
        }
        $filter = archiv_filter();
        $zeilen = archiv_filme($filter);
        api_loggen($ip, 'archiv', true);
        api_out(200, ['filter' => $filter, 'anzahl' => count($zeilen), 'archiv' => $zeilen]);

    // Rev. 15: halls incl. capacity + couple seats (POS/inventory).
    // Rev. 84 (S3c): public bar menu + live occupancy (read-only).
    case 'bar':
        api_loggen($ip, 'bar', true);
        try {
            $getraenke = pdo()->query(
                'SELECT id, category, name, name_en, tasting_notes, tasting_notes_en,
                        glass_icon, film_pairing, abv, price
                   FROM bar_drinks WHERE is_active = 1
                  ORDER BY category, sort_order, id'
            )->fetchAll(PDO::FETCH_ASSOC);
            $ladung = (int)pdo()->query(
                "SELECT (SELECT COUNT(*) FROM table_reservations
                          WHERE area IN ('bar','lounge') AND status <> 'cancelled'
                            AND slot_start BETWEEN NOW() - INTERVAL 30 MINUTE
                                              AND NOW() + INTERVAL 3 HOUR)
                      + (SELECT COUNT(*) FROM bar_preorders
                          WHERE status IN ('requested','prepared')
                            AND created_at > NOW() - INTERVAL 3 HOUR)"
            )->fetchColumn();
        } catch (Throwable) {
            $getraenke = [];
            $ladung = 0;
        }
        $lebhaft = max(1, (int)konfiguration('bar_occupancy_lively', '6'));
        $peak    = max($lebhaft, (int)konfiguration('bar_occupancy_peak', '12'));
        $level   = $ladung >= $peak ? 'peak' : ($ladung >= $lebhaft ? 'lively' : 'quiet');
        api_out(200, ['getraenke' => $getraenke, 'auslastung' => ['level' => $level, 'load' => $ladung]]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 84 (S2c): public gastronomy menu (read-only; reservations stay on
    // the CSRF-protected web flow — this API is GET-only by design).
    case 'gastronomie':
        api_loggen($ip, 'gastronomie', true);
        try {
            $speisen = pdo()->query(
                'SELECT id, category, name, name_en, description, description_en,
                        dietary, allergens, price, in_seat
                   FROM menu_items WHERE is_active = 1
                  ORDER BY category, sort_order, id'
            )->fetchAll(PDO::FETCH_ASSOC);
            $plaene = pdo()->query(
                'SELECT id, kind, title, title_en, description, description_en,
                        courses, price, valid_from, valid_to
                   FROM menu_plans WHERE is_active = 1 ORDER BY kind, id'
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            $speisen = [];
            $plaene = [];
        }
        api_out(200, ['speisekarte' => $speisen, 'menueplaene' => $plaene]);
        // no break needed (api_out ends the request, return type never).

    case 'saele':
        api_loggen($ip, 'saele', true);
        $zeilen = pdo()->query(
            'SELECT s.hall_id, s.name, s.type,
                    COUNT(p.hall_id) AS Plaetze,
                    COALESCE(SUM(p.seat_type = \'paar\'), 0) AS Paarsitze
             FROM halls s
             LEFT JOIN seats p ON p.hall_id = s.hall_id
             GROUP BY s.hall_id, s.name, s.type
             ORDER BY s.hall_id'
        )->fetchAll(PDO::FETCH_ASSOC);
        api_out(200, ['saele' => $zeilen]);

    // Rev. 15: active specials/deals incl. number of upcoming screenings.
    case 'specials':
        api_loggen($ip, 'specials', true);
        $zeilen = pdo()->query(
            "SELECT sp.id, sp.name, sp.description, sp.category,
                    (SELECT COUNT(*) FROM screenings a
                      WHERE a.special_id = sp.id AND a.date >= CURDATE()) AS VorstellungenZukunft
             FROM specials sp
             WHERE sp.is_active = 1
             ORDER BY sp.category, sp.name"
        )->fetchAll(PDO::FETCH_ASSOC);
        api_out(200, ['specials' => $zeilen]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 15: voucher status overview (GDPR-safe: NO codes, no
    // customer references – only type/value/status/timestamp).
    case 'vouchers':
        api_loggen($ip, 'vouchers', true);
        $zeilen = pdo()->query(
            'SELECT id, type, value, status, redeemed_at, created_at
             FROM vouchers ORDER BY id'
        )->fetchAll(PDO::FETCH_ASSOC);
        api_out(200, ['vouchers' => $zeilen]);
        // no break needed (api_out ends the request, return type never).

    case 'vorstellungen':
        $von  = api_datum('von', date('Y-m-d'));
        $bis  = api_datum('bis', date('Y-m-d', strtotime($von . ' +14 day')));
        api_loggen($ip, 'vorstellungen', true);
        $stmt = pdo()->prepare(
            'SELECT a.screening_id, a.date, a.screening_time, s.name AS halls, s.type AS SaalTyp,
                    f.film_id, f.title, f.age_rating
             FROM screenings a
             LEFT JOIN films f ON f.film_id = a.film_id
             LEFT JOIN halls s ON s.hall_id = a.hall_id
             WHERE a.date BETWEEN ? AND ?
             ORDER BY a.date, a.screening_time'
        );
        $stmt->execute([$von, $bis]);
        api_out(200, ['von' => $von, 'bis' => $bis, 'vorstellungen' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        // no break needed (api_out ends the request, return type never).

    case 'reservierungen':
        $von = api_datum('von', date('Y-m-d', strtotime('-30 day')));
        $bis = api_datum('bis', date('Y-m-d'));
        api_loggen($ip, 'reservierungen', true);
        $stmt = pdo()->prepare(
            'SELECT r.reservation_id, a.date, a.screening_time, f.title,
                    r.quantity, r.status, r.total_price, r.updated_at
             FROM reservations r
             LEFT JOIN screenings a ON a.screening_id = r.screening_id
             LEFT JOIN films f ON f.film_id = a.film_id
             WHERE r.updated_at BETWEEN ? AND ?
             ORDER BY r.updated_at DESC
             LIMIT 1000'
        );
        // Rev. P2 (B-09): GeaendertAm is DATETIME – the date-only upper bound
        // would lose the entire end day. 23:59:59 includes it.
        $stmt->execute([$von . ' 00:00:00', $bis . ' 23:59:59']);
        api_out(200, ['von' => $von, 'bis' => $bis, 'reservierungen' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 45 (G7-06): Einzelreservierung (DSGVO-minimiert) – GET /v1/reservierung/{id}
    case 'reservierung':
        $resId = filter_var(
            $v1Arg !== '' ? $v1Arg : ($_GET['id'] ?? 0),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($resId === false) {
            api_loggen($ip, 'reservierung', false);
            api_fehler(400, api_t(
                'Parameter id fehlt oder ist ungültig (Ganzzahl > 0).',
                'Parameter id missing or invalid (integer > 0).'
            ));
        }
        api_loggen($ip, 'reservierung', true);
        $stmt = pdo()->prepare(
            'SELECT r.reservation_id, a.date, a.screening_time, f.title, r.quantity, r.status,
                    r.total_price, r.updated_at
               FROM reservations r
               LEFT JOIN screenings a ON a.screening_id = r.screening_id
               LEFT JOIN films f ON f.film_id = a.film_id
              WHERE r.reservation_id = ?'
        );
        $stmt->execute([$resId]);
        $zeile = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        if ($zeile === null) {
            api_loggen($ip, 'reservierung', false);
            api_fehler(404, api_t('Reservierung nicht gefunden.', 'Reservation not found.'));
        }
        api_out(200, ['reservierung' => $zeile]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 45 (G7-06): KI-Status (Betriebs-Transparenz, keine Secrets) – GET /v1/ki/status
    }
}
