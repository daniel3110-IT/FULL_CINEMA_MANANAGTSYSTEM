<?php

/**
 * REST API v1 (Rev. 9, Phase P13) – neutral JSON interface for external
 * Systeme (ERP, CRM, Kasse). Bewusst EIGENER Router: keine Sessions, kein
 * page layout, no web frontend – access only with API token.
 *
 * Invocation (query param or PATH_INFO, "v1/…" is normalized):
 *   GET api/index.php?endpunkt=filme
 *   GET api/index.php?endpunkt=vorstellungen&von=2026-12-12&bis=2026-12-26
 *
 * Sicherheit:
 * - token via header "X-API-Token" (or ?token=); value comes from an env var
 *   (name via config api_token_env, default KINO_API_TOKEN) – never in the DB.
 * - Rate-Limit: 300 Anfragen/Minute je IP (Tabelle ApiZugriff).
 * - brute-force lockout (Rev. 46, K-2): 10 invalid tokens in 15 minutes lock
 *   the IP for 15 minutes (sliding window, 429 + Retry-After).
 * - error format (Rev. 46, H-5): {error:{code,message}}; the v1 legacy keys
 *   {fehler, code} remain for existing clients. Personal data only
 *   in the "benutzer" endpoint (GDPR: only with legal basis/data processing agreement).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/integrations.php';   // Rev. 39: Integration-Flags (§5.2)

header('Content-Type: application/json; charset=utf-8');

/** JSON-Ausgabe + Request beenden. */
function api_out(int $code, array $daten): never
{
    http_response_code($code);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Rev. 46 (H-5): stable machine-readable error code per HTTP status. */
function api_error_code(int $status): string
{
    return match ($status) {
        400     => 'bad_request',
        401     => 'unauthorized',
        403     => 'forbidden',
        404     => 'not_found',
        405     => 'method_not_allowed',
        429     => 'rate_limited',
        502     => 'bad_gateway',
        503     => 'service_unavailable',
        default => $status >= 500 ? 'server_error' : 'error',
    };
}

/**
 * Einheitliches Fehlerformat (Rev. 46, H-5): {error:{code,message}}.
 * The legacy v1 keys `fehler` + `code` stay unchanged for existing clients.
 */
function api_fehler(int $code, string $meldung, ?string $errorCode = null): never
{
    api_out($code, [
        'error'  => ['code' => $errorCode ?? api_error_code($code), 'message' => $meldung],
        'fehler' => $meldung,
        'code'   => $code,
    ]);
}

/** Zugriff protokollieren (darf nie brechen). */
function api_loggen(string $ip, string $endpunkt, bool $erfolg): void
{
    try {
        $stmt = pdo()->prepare('INSERT INTO api_access_logs (ip_address, endpoint, success) VALUES (?, ?, ?)');
        $ok = (int)$erfolg;
        $stmt->execute([$ip, $endpunkt, $ok]);
    } catch (PDOException) {
        // Kein Log-Tabelle → still ignorieren.
    }
}

// ------------------- Brute-force lockout (Rev. 46, K-2) ----------------------
const API_LOCK_THRESHOLD = 10;    // failed tokens within the window ...
const API_LOCK_WINDOW    = 15;    // ... this many minutes (sliding window)
const API_LOCK_SECONDS   = 900;   // Retry-After header value (= 15 min lock)

/**
 * Locked out after too many failed tokens? (sliding window)
 *
 * Rev. 47 (H-4): impure on purpose – the failed-token counter changes between
 * the pre-check and the post-check of the same request.
 *
 * @phpstan-impure
 */
function api_locked(string $ip): bool
{
    try {
        $stmt = pdo()->prepare(
            'SELECT COUNT(*) AS n FROM api_access_logs
              WHERE ip_address = ? AND success = 0 AND created_at > (NOW() - INTERVAL ? MINUTE)'
        );
        $stmt->execute([$ip, API_LOCK_WINDOW]);
        // Rev. P2 (Q-2): null-safe access to COUNT(*) – no ['n'] on null.
        $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)(is_array($zeile) ? ($zeile['n'] ?? 0) : 0) >= API_LOCK_THRESHOLD;
    } catch (PDOException) {
        return false;   // log table missing → lockout unavailable, API keeps running
    }
}

/** A valid token resets the failure counter of the IP. */
function api_reset_failures(string $ip): void
{
    try {
        pdo()->prepare('DELETE FROM api_access_logs WHERE ip_address = ? AND success = 0')->execute([$ip]);
    } catch (PDOException) {
        // log table missing → nothing to reset
    }
}

/** Audit entry without session context (the API is stateless). */
function api_audit(string $aktion, string $objekt, string $detail): void
{
    try {
        pdo()->prepare(
            'INSERT INTO audit_log (member_id, action, object, detail) VALUES (NULL, ?, ?, ?)'
        )->execute([$aktion, $objekt, $detail]);
    } catch (PDOException) {
        error_log('API-Audit fehlgeschlagen: ' . $aktion . ' / ' . $objekt);
    }
}

// ------------------------------ Auth + Lockout ------------------------------
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '?');

// Rev. 46 (K-2): lockout check BEFORE the token comparison. Blocked requests are
// not logged again, so the 15-minute window drains and the IP unlocks itself.
if (api_locked($ip)) {
    header('Retry-After: ' . API_LOCK_SECONDS);
    api_fehler(429, 'Zu viele ungültige Token-Versuche – Zugriff vorübergehend gesperrt.');
}

$tokenEnv   = trim(konfiguration('api_token_env', 'KINO_API_TOKEN'));
$erwartet   = $tokenEnv !== '' ? (string)getenv($tokenEnv) : '';
if ($erwartet === '') {
    api_fehler(503, 'Die REST-API ist nicht konfiguriert (Env-Variable ' . $tokenEnv . ' fehlt).');
}
// Rev. 52 (S-03): Token ausschliesslich per Header. Der frueher akzeptierte
// Query param ?token= ends up in access logs, proxies and browser history.
// A query attempt is logged and ends in the generic 401 (below),
// so the lockout counter keeps counting unchanged.
$token = (string)($_SERVER['HTTP_X_API_TOKEN'] ?? '');
// Rev. 53 (P1-4): query token is now rejected immediately with a specific
// error code and does NOT touch the lockout counter (previously it was only
// logged and then fell through to the generic 401, polluting the counter).
if (isset($_GET['token'])) {
    api_loggen($ip, 'query_token_deprecated', false);
    api_fehler(
        401,
        'API-Token must be sent via the X-API-Token header. Query parameter ?token= is no longer supported.',
        'query_token_deprecated'
    );
}
if ($token === '' || !hash_equals($erwartet, $token)) {
    // Rev. 46 (K-2): failed token counts toward the lockout; threshold hit →
    // audit + server log (the response stays the generic 401).
    api_loggen($ip, 'auth', false);
    if (api_locked($ip)) {
        api_audit(
            'api_lockout',
            'api_access_logs',
            'IP ' . $ip . ' nach ' . API_LOCK_THRESHOLD . ' Fehlversuchen gesperrt'
        );
        error_log('REST-API-Lockout: IP ' . $ip . ' nach ' . API_LOCK_THRESHOLD
            . ' ungültigen Tokens gesperrt.');
    }
    api_fehler(401, 'Ungültiger API-Token.');
}
// Rev. 46 (K-2): success resets the failure counter for this IP.
api_reset_failures($ip);

// ------------------------- Endpunkt bestimmen --------------------------------
$endpunkt = strtolower(trim((string)($_GET['endpunkt'] ?? '')));
if ($endpunkt === '' && isset($_SERVER['PATH_INFO'])) {
    $endpunkt = strtolower(trim((string)$_SERVER['PATH_INFO'], '/'));
}
if (str_starts_with($endpunkt, 'v1/')) {
    $endpunkt = substr($endpunkt, 3);   // /v1/filme → filme
}
// Rev. 45 (G7-06): map v1.x path variants BEFORE normalization:
//   /v1/archiv/{reihe} · /v1/archive/{reihe} → endpunkt=archiv, $v1Arg=reihe
//   /v1/reservierung/{id}                    → endpunkt=reservierung, $v1Arg=id
//   /v1/ki/status                            → endpunkt=ki_status
$v1Arg = '';
if (preg_match('#^(archiv|archive)/(\d+)$#', $endpunkt, $m1)) {
    $endpunkt = 'archiv';
    $v1Arg    = $m1[2];
} elseif (preg_match('#^reservierung/(\d+)$#', $endpunkt, $m2)) {
    $endpunkt = 'reservierung';
    $v1Arg    = $m2[1];   // Muster hat EINE Capture-Gruppe
} elseif ($endpunkt === 'ki/status') {
    $endpunkt = 'ki_status';
}
// Rev. 47 (H-4): keep the endpoint a plain string for the switch/audit below.
$endpunkt = strval(preg_replace('/[^a-z0-9_]/', '', $endpunkt) ?? '');

// -------------------- Rate-Limit (Rev. 9: 300 req/min/IP) --------------------
try {
    $stmt = pdo()->prepare(
        'SELECT COUNT(*) AS n FROM api_access_logs
         WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 MINUTE)'
    );
    $stmt->execute([$ip]);
    $ratenZeile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ((int)(is_array($ratenZeile) ? ($ratenZeile['n'] ?? 0) : 0) >= 300) {
        header('Retry-After: 60');
        api_fehler(429, 'Zu viele Anfragen – bitte später erneut versuchen.');
    }
} catch (PDOException) {
    // Log table missing (migration not applied) → skip rate limit.
}

/** Validate GET param as a date (YYYY-MM-DD), else default. */
function api_datum(string $param, string $default): string
{
    $wert = trim((string)($_GET[$param] ?? ''));
    $dt   = DateTime::createFromFormat('Y-m-d', $wert);
    return ($dt !== false && $dt->format('Y-m-d') === $wert) ? $wert : $default;
}

// ------------------------------ Endpunkte ------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_fehler(405, 'Dieser Endpunkt erwartet einen GET-Request.');
}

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
            api_fehler(400, 'Parameter id fehlt oder ist ungültig (Ganzzahl > 0).');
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
            api_fehler(404, 'Film nicht gefunden oder nicht aktiv.');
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
            api_fehler(400, 'Parameter id fehlt oder ist ungültig (Ganzzahl > 0).');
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
            api_fehler(404, 'Reservierung nicht gefunden.');
        }
        api_out(200, ['reservierung' => $zeile]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 45 (G7-06): KI-Status (Betriebs-Transparenz, keine Secrets) – GET /v1/ki/status
    case 'ki_status':
        api_loggen($ip, 'ki_status', true);
        $registryJson = json_decode(konfiguration('ai_provider', ''), true);
        $kiEndpoint   = trim(konfiguration('ki_endpoint', ''));
        api_out(200, [
            'aktiv'            => konfiguration('ki_aktiv', '1') === '1',
            'modell'           => konfiguration('ki_modell', ''),
            'embedding_modell' => konfiguration('ki_embedding_modell', ''),
            'endpoint_gesetzt' => $kiEndpoint !== '',
            'registry_bereiche' => is_array($registryJson) ? array_keys($registryJson) : [],
            'registry_quelle'  => is_array($registryJson)
                ? 'ai_provider'
                : ($kiEndpoint !== '' ? 'ki_* (Fallback)' : 'leer'),
        ]);
        // no break needed (api_out ends the request, return type never).

    case 'umsatz':
        $von = api_datum('von', date('Y-m-d', strtotime('-30 day')));
        $bis = api_datum('bis', date('Y-m-d'));
        api_loggen($ip, 'umsatz', true);
        $stmt = pdo()->prepare(
            "SELECT DATE(r.updated_at) AS Tag, COUNT(*) AS Buchungen,
                    COALESCE(SUM(r.total_price), 0) AS Umsatz,
                    COALESCE(SUM(r.status = 'storniert'), 0) AS Stornos
             FROM reservations r
             WHERE r.updated_at BETWEEN ? AND ?
             GROUP BY DATE(r.updated_at)
             ORDER BY Tag"
        );
        // Rev. P2 (B-09): DATETIME upper bound must include the end day.
        $stmt->execute([$von . ' 00:00:00', $bis . ' 23:59:59']);
        api_out(200, ['von' => $von, 'bis' => $bis, 'umsatz' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        // no break needed (api_out ends the request, return type never).

    case 'lager':
        api_loggen($ip, 'lager', true);
        $zeilen = pdo()->query(
            'SELECT id, category, name, size_label, volume_ml, weight_grams, price, is_active
             FROM snacks ORDER BY category, name'
        )->fetchAll(PDO::FETCH_ASSOC);
        api_out(200, ['snacks' => $zeilen]);

    // Rev. 24: payment transactions (CRM/ERP exchange, POS)
    case 'zahlungen':
        $von = api_datum('von', date('Y-m-d', strtotime('-30 day')));
        $bis = api_datum('bis', date('Y-m-d'));
        api_loggen($ip, 'zahlungen', true);
        $stmt = pdo()->prepare(
            'SELECT z.id, z.reservation_id, r.booking_number, z.provider, z.mode,
                    z.transaction_id, z.amount, z.currency, z.status, z.created_at
             FROM payments z
             LEFT JOIN reservations r ON r.reservation_id = z.reservation_id
             WHERE z.created_at BETWEEN ? AND ?
             ORDER BY z.created_at DESC
             LIMIT 1000'
        );
        // Rev. P2 (B-09): z.created_at is DATETIME – include the end day fully.
        $stmt->execute([$von . ' 00:00:00', $bis . ' 23:59:59']);
        api_out(200, ['von' => $von, 'bis' => $bis,
                      'zahlungen' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    // Rev. 24: invoices (receipt/confirmation data for CRM data exchange)
    case 'rechnungen':
        $von = api_datum('von', date('Y-m-d', strtotime('-90 day')));
        $bis = api_datum('bis', date('Y-m-d'));
        api_loggen($ip, 'rechnungen', true);
        $stmt = pdo()->prepare(
            'SELECT re.id, re.invoice_number, re.reservation_id, r.booking_number,
                    re.customer_number, re.type, re.net_amount, re.tax_amount, re.gross_amount,
                    re.date, re.status, re.pdf_path
             FROM invoices re
             LEFT JOIN reservations r ON r.reservation_id = re.reservation_id
             WHERE re.date BETWEEN ? AND ?
             ORDER BY re.date DESC
             LIMIT 1000'
        );
        $stmt->execute([$von, $bis]);
        api_out(200, ['von' => $von, 'bis' => $bis,
                      'rechnungen' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    // Rev. 27: Mitgliedschaften (CRM/Kassen-Export; ?status=alle|aktiv|gekuendigt)
    case 'mitglieder':
        $statusFilter = strtolower(trim((string)($_GET['status'] ?? 'aktiv')));
        if (!in_array($statusFilter, ['aktiv', 'gekuendigt', 'abgelaufen', 'alle'], true)) {
            $statusFilter = 'alle';
        }
        api_loggen($ip, 'mitglieder', true);
        $sql = 'SELECT a.id, a.member_id, b.customer_number, a.type, a.status,
                       a.start_date, a.valid_until, a.price, a.transaction_id
                FROM subscriptions a JOIN members b ON b.member_id = a.member_id';
        if ($statusFilter !== 'alle') {
            $sql .= ' WHERE a.status = ?';
        }
        $sql .= ' ORDER BY a.id DESC LIMIT 1000';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($statusFilter !== 'alle' ? [$statusFilter] : []);
        api_out(200, ['status_filter' => $statusFilter,
                      'mitglieder' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    // Rev. 29: security hardening status (operational transparency; no secrets)
    case 'security':
        api_loggen($ip, 'security', true);
        $headersAktiv = konfiguration('security_headers_aktiv', '1') === '1';
        api_out(200, [
            'version'      => 'rev29',
            'headers_suite' => $headersAktiv ? 'aktiv' : 'aus',
            'hsts'         => konfiguration('security_hsts_aktiv', '0') === '1',
            'csp'          => konfiguration('security_csp_aktiv', '0') === '1',
            'fest_integriert' => [
                'session_start_secure', 'csrf_token', 'login_versuch_limit',
                'audit_log', 'api_token_rate_limit',
            ],
        ]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 29: icon inventory (available sprite.svg names for widgets/integrations)
    case 'icons':
        api_loggen($ip, 'icons', true);
        $jsonPfad = __DIR__ . '/../assets/img/icons/icons.json';
        $namen = [];
        if (is_file($jsonPfad)) {
            $daten = json_decode((string)file_get_contents($jsonPfad), true);
            if (is_array($daten)) {
                $namen = array_keys($daten);
                sort($namen);
            }
        }
        api_out(200, ['anzahl' => count($namen), 'icons' => $namen]);
        // no break needed (api_out ends the request, return type never).

    case 'benutzer':
        // GDPR-compliant customer export – only with legal basis/data processing agreement.
        api_loggen($ip, 'benutzer', true);
        $zeilen = pdo()->query(
            'SELECT member_id, email, name, role, is_active, created_at,
                    membership_type, member_until
             FROM members ORDER BY member_id'
        )->fetchAll(PDO::FETCH_ASSOC);
        api_out(200, ['benutzer' => $zeilen]);
        // no break needed (api_out ends the request, return type never).

    // ---------------- Rev. 33: IAM (OpenLDAP) + Groupware (Nextcloud) --------
    case 'ldap_gruppen':
        require_once __DIR__ . '/../includes/ldap_client.php';
        $ldapR = (new LdapClient())->gruppen();
        api_loggen($ip, 'ldap_gruppen', $ldapR['ok']);
        if (!$ldapR['ok']) {
            api_fehler(503, 'LDAP nicht verfügbar: ' . $ldapR['error']);
        }
        api_out(200, ['gruppen' => $ldapR['data']]);
        // no break needed (api_out ends the request, return type never).

    case 'ldap_benutzer':
        require_once __DIR__ . '/../includes/ldap_client.php';
        $ldapB = (new LdapClient())->benutzer('(objectClass=inetOrgPerson)', 200);
        api_loggen($ip, 'ldap_benutzer', $ldapB['ok']);
        if (!$ldapB['ok']) {
            api_fehler(503, 'LDAP nicht verfügbar: ' . $ldapB['error']);
        }
        api_out(200, ['benutzer' => $ldapB['data']]);
        // no break needed (api_out ends the request, return type never).

    case 'nc_dateien':
        require_once __DIR__ . '/../includes/nextcloud_client.php';
        $pfad = trim((string)($_GET['pfad'] ?? 'Cinehaus'));
        $ncD  = (new NextcloudClient())->davListe($pfad);
        api_loggen($ip, 'nc_dateien', $ncD['ok']);
        if (!$ncD['ok']) {
            api_fehler(503, 'Nextcloud nicht verfügbar: ' . $ncD['error']);
        }
        api_out(200, ['pfad' => $pfad, 'dateien' => $ncD['data']]);
        // no break needed (api_out ends the request, return type never).

    case 'nc_kalender':
        require_once __DIR__ . '/../includes/nextcloud_client.php';
        $ncK = (new NextcloudClient())->kalenderListe();
        api_loggen($ip, 'nc_kalender', $ncK['ok']);
        if (!$ncK['ok']) {
            api_fehler(503, 'Nextcloud nicht verfügbar: ' . $ncK['error']);
        }
        api_out(200, ['kalender' => $ncK['data']]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 46 (M4): film ratings aggregate + approved reviews (read-only).
    // GET api/index.php?endpunkt=film_ratings&film=<film_id>
    case 'film_ratings':
        $filmId = filter_var($_GET['film'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($filmId === false) {
            api_loggen($ip, 'film_ratings', false);
            api_fehler(400, 'Parameter film fehlt oder ist ungültig (Ganzzahl > 0).');
        }
        $stmt = pdo()->prepare(
            "SELECT COUNT(*) AS anzahl, AVG(rating) AS durchschnitt
               FROM reviews
              WHERE film_id = ? AND status = 'approved' AND rating IS NOT NULL"
        );
        $stmt->execute([$filmId]);
        $agg = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $anzahl = (int)($agg['anzahl'] ?? 0);
        $schnitt = $anzahl > 0 ? round((float)$agg['durchschnitt'], 2) : null;
        $stmt = pdo()->prepare(
            "SELECT id AS ID_Bewertung, name, rating, text, created_at
               FROM reviews
              WHERE film_id = ? AND status = 'approved' AND rating IS NOT NULL
              ORDER BY id DESC LIMIT 100"
        );
        $stmt->execute([$filmId]);
        api_loggen($ip, 'film_ratings', true);
        api_out(200, [
            'film'         => (int)$filmId,
            'anzahl'       => $anzahl,
            'durchschnitt' => $schnitt,
            'bewertungen'  => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
        // no break needed (api_out ends the request, return type never).

    // Rev. 46 (M-5): Cast/Crew personalities (read-only; optional ?film=<id>).
    case 'persoenlichkeiten':
        api_loggen($ip, 'persoenlichkeiten', true);
        $filmFilter = filter_var($_GET['film'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        require_once __DIR__ . '/../includes/personalities.php';
        $liste = $filmFilter !== false
            ? film_persoenlichkeiten((int)$filmFilter, false)
            : alle_persoenlichkeiten(false);
        api_out(200, ['persoenlichkeiten' => $liste]);
        // no break needed (api_out ends the request, return type never).

    default:
        // Rev. 47 (H-4): $endpunkt is normalised to a non-empty string above, so
        // the fallback label is unreachable (phpstan: notIdentical.alwaysTrue).
        api_loggen($ip, $endpunkt, false);
        api_fehler(404, 'Unbekannter Endpunkt. Verfügbar: health, filme, film, vorstellungen, '
            . 'reservierungen, reservierung, umsatz, lager, saele, specials, vouchers, '
            . 'benutzer, zahlungen, rechnungen, mitglieder, security, icons, ki_status, '
            . 'ldap_gruppen, ldap_benutzer, nc_dateien, nc_kalender, archiv, persoenlichkeiten, '
            . 'film_ratings.');
}
