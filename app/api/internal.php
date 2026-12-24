<?php

/**
 * Rev. 83 (S11): internal service API — core-api side of the data gateway.
 *
 * Contract: docs/05_openapi/cinehaus-internal-api-v1.yaml
 * Call:     /api/internal.php?pfad=internal/v1/health  (or PATH_INFO)
 * Auth:     X-Service-Token must match an entry of CINEHAUS_SERVICE_TOKENS
 *           ("name:token,name2:token2"; token >= 16 chars). Fail closed:
 *           503 when no token store is configured, 401 on missing/bad token.
 * Scope:    served ONLY when CINEHAUS_APP_MODE is "api" (core-api container)
 *           or "all" (dev monolith) — other containers answer 404.
 * Envelope: success {"data": ...} · error {"error":{"code","message"}}.
 * Consumers: app/includes/data_gateway.php (gateway_request()) — never direct HTTP.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/app_mode.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

/** JSON output + end the request. */
function internal_out(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Error envelope {error:{code,message}}. */
function internal_fehler(int $status, string $code, string $message): never
{
    internal_out($status, ['error' => ['code' => $code, 'message' => $message]]);
}

/**
 * Configured service tokens ("name:token" pairs; tokens >= 16 chars only).
 * @return array<string,string>
 */
function internal_tokens(): array
{
    $raw = trim((string)(getenv('CINEHAUS_SERVICE_TOKENS') ?: ''));
    if ($raw === '') {
        return [];
    }
    $out = [];
    foreach (explode(',', $raw) as $pair) {
        $teile = explode(':', trim($pair), 2);
        if (count($teile) === 2 && trim($teile[0]) !== '' && strlen(trim($teile[1])) >= 16) {
            $out[trim($teile[0])] = trim($teile[1]);
        }
    }
    return $out;
}

/** Validate X-Service-Token; returns the caller name or aborts (401/503). */
function internal_autorisieren(): string
{
    $tokens = internal_tokens();
    if ($tokens === []) {
        internal_fehler(503, 'service_tokens_not_configured', 'CINEHAUS_SERVICE_TOKENS is not configured.');
    }
    $header = (string)($_SERVER['HTTP_X_SERVICE_TOKEN'] ?? '');
    if ($header === '') {
        internal_fehler(401, 'unauthorized', 'missing X-Service-Token header');
    }
    foreach ($tokens as $name => $token) {
        if (hash_equals($token, $header)) {
            return $name;
        }
    }
    internal_fehler(401, 'unauthorized', 'invalid service token');
}

// Container gate: the internal API is served by the core-api container only
// (mode "api") or by the dev monolith (mode "all").
if (!in_array(app_modus(), ['api', 'all'], true)) {
    internal_fehler(404, 'not_found', 'internal API is served by the core-api container only');
}

$pfad = trim((string)($_GET['pfad'] ?? ($_SERVER['PATH_INFO'] ?? '')), '/');
$methode = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$caller = internal_autorisieren();

// --- internal/v1/health ------------------------------------------------------
if ($methode === 'GET' && $pfad === 'internal/v1/health') {
    $dbOk = false;
    try {
        pdo()->query('SELECT 1');
        $dbOk = true;
    } catch (Throwable) {
        $dbOk = false;
    }
    internal_out($dbOk ? 200 : 503, ['data' => [
        'status' => $dbOk ? 'ok' : 'degraded',
        'db'     => $dbOk,
        'time'   => gmdate('c'),
        'module' => 'cinehaus-core-api',
        'caller' => $caller,
    ]]);
}

// --- internal/v1/catalog/... (Rev. 83 S12, contract-first) -------------------
if ($methode === 'GET' && $pfad === 'internal/v1/catalog/films') {
    try {
        $rows = pdo()->query(
            'SELECT ID_Film, Titel, TitelEn, Genre, FSK, Laenge, Preis, LogenPreis,
                    Beschreibung, BeschreibungEn, Format, Sprache, Premiere, PosterUrl
             FROM Film WHERE Aktiv = 1 ORDER BY Titel'
        )->fetchAll(PDO::FETCH_ASSOC);
        internal_out(200, ['data' => $rows]);
    } catch (Throwable $e) {
        error_log('[internal] catalog/films: ' . $e->getMessage());
        internal_fehler(500, 'catalog_error', 'catalog query failed');
    }
}

if ($methode === 'GET' && preg_match('#^internal/v1/catalog/films/(\d+)$#', $pfad, $m) === 1) {
    try {
        $stmt = pdo()->prepare('SELECT * FROM Film WHERE ID_Film = ?');
        $stmt->execute([(int)$m[1]]);
        internal_out(200, ['data' => $stmt->fetch(PDO::FETCH_ASSOC) ?: null]);
    } catch (Throwable $e) {
        error_log('[internal] catalog/film: ' . $e->getMessage());
        internal_fehler(500, 'catalog_error', 'catalog query failed');
    }
}

if ($methode === 'GET' && $pfad === 'internal/v1/catalog/screenings') {
    $filmId = filter_var($_GET['film'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($filmId === false) {
        internal_fehler(400, 'bad_request', 'query parameter "film" (positive int) required');
    }
    try {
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
        $stmt->execute([(int)$filmId]);
        internal_out(200, ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Throwable $e) {
        error_log('[internal] catalog/screenings: ' . $e->getMessage());
        internal_fehler(500, 'catalog_error', 'catalog query failed');
    }
}

if ($methode === 'GET' && $pfad === 'internal/v1/catalog/programme') {
    $specialId = filter_var($_GET['special'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    try {
        $sql = 'SELECT a.ID_Auffuehrung, a.ID_Film, a.Datum, a.Uhrzeit,
                       s.Name AS SaalName, sp.Name AS SpecialName
                FROM Auffuehrung a
                LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
                LEFT JOIN Special sp ON sp.ID = a.ID_Special
                WHERE a.Datum >= CURDATE()';
        if ($specialId !== false) {
            $stmt = pdo()->prepare($sql . ' AND a.ID_Special = ? ORDER BY a.Datum, a.Uhrzeit');
            $stmt->execute([(int)$specialId]);
        } else {
            $stmt = pdo()->query($sql . ' ORDER BY a.Datum, a.Uhrzeit');
        }
        internal_out(200, ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Throwable $e) {
        error_log('[internal] catalog/programme: ' . $e->getMessage());
        internal_fehler(500, 'catalog_error', 'catalog query failed');
    }
}

// --- internal/v1/booking/... (Rev. 83 S13, read paths) -----------------------
if ($methode === 'GET' && $pfad === 'internal/v1/booking/screening') {
    $auffuehrungId = filter_var($_GET['auffuehrung'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($auffuehrungId === false) {
        internal_fehler(400, 'bad_request', 'query parameter "auffuehrung" (positive int) required');
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT a.Datum, a.Uhrzeit, a.ID_Special, s.ID_Saal, s.Name AS SaalName, s.Typ AS SaalTyp, f.Titel
             FROM Auffuehrung a
             LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
             LEFT JOIN Film f ON f.ID_Film = a.ID_Film
             WHERE a.ID_Auffuehrung = ?'
        );
        $stmt->execute([(int)$auffuehrungId]);
        internal_out(200, ['data' => $stmt->fetch(PDO::FETCH_ASSOC) ?: null]);
    } catch (Throwable $e) {
        error_log('[internal] booking/screening: ' . $e->getMessage());
        internal_fehler(500, 'booking_error', 'booking query failed');
    }
}

if ($methode === 'GET' && $pfad === 'internal/v1/booking/screenings') {
    $filmId = filter_var($_GET['film'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($filmId === false) {
        internal_fehler(400, 'bad_request', 'query parameter "film" (positive int) required');
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT a.ID_Auffuehrung, a.Datum, a.Uhrzeit, s.ID_Saal, s.Name AS SaalName
             FROM Auffuehrung a
             LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
             WHERE a.ID_Film = ?
             ORDER BY a.Datum, a.Uhrzeit'
        );
        $stmt->execute([(int)$filmId]);
        internal_out(200, ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Throwable $e) {
        error_log('[internal] booking/screenings: ' . $e->getMessage());
        internal_fehler(500, 'booking_error', 'booking query failed');
    }
}

if ($methode === 'GET' && $pfad === 'internal/v1/booking/occupied') {
    $auffuehrungId = filter_var($_GET['auffuehrung'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($auffuehrungId === false) {
        internal_fehler(400, 'bad_request', 'query parameter "auffuehrung" (positive int) required');
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT Reihe, Spalte FROM Res_beinh_Platz WHERE ID_Auffuehrung = ?'
        );
        $stmt->execute([(int)$auffuehrungId]);
        internal_out(200, ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Throwable $e) {
        error_log('[internal] booking/occupied: ' . $e->getMessage());
        internal_fehler(500, 'booking_error', 'booking query failed');
    }
}

// --- internal/v1/member/... (Rev. 83 S14, read paths) -----------------------
if ($methode === 'GET' && $pfad === 'internal/v1/member/profile') {
    $benutzerId = filter_var($_GET['benutzer'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($benutzerId === false) {
        internal_fehler(400, 'bad_request', 'query parameter "benutzer" (positive int) required');
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT ID_Benutzer, Email, Name, Rolle, Aktiv, AuthQuelle,
                    MitgliedBis, TreuePunkteGuthaben
             FROM Benutzer WHERE ID_Benutzer = ?'
        );
        $stmt->execute([(int)$benutzerId]);
        internal_out(200, ['data' => $stmt->fetch(PDO::FETCH_ASSOC) ?: null]);
    } catch (Throwable $e) {
        error_log('[internal] member/profile: ' . $e->getMessage());
        internal_fehler(500, 'member_error', 'member query failed');
    }
}

if ($methode === 'GET' && $pfad === 'internal/v1/member/bookings') {
    $benutzerId = filter_var($_GET['benutzer'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($benutzerId === false) {
        internal_fehler(400, 'bad_request', 'query parameter "benutzer" (positive int) required');
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT r.ID_Reservierung, r.ID_Auffuehrung, r.Anzahl, r.GesamtPreis, r.Status,
                    a.Datum, a.Uhrzeit, f.Titel
             FROM Reservierung r
             LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = r.ID_Auffuehrung
             LEFT JOIN Film f ON f.ID_Film = a.ID_Film
             WHERE r.ID_Benutzer = ?
             ORDER BY a.Datum DESC, a.Uhrzeit DESC'
        );
        $stmt->execute([(int)$benutzerId]);
        internal_out(200, ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Throwable $e) {
        error_log('[internal] member/bookings: ' . $e->getMessage());
        internal_fehler(500, 'member_error', 'member query failed');
    }
}

// --- internal/v1/pos/... (Rev. 83 S15, read paths) ---------------------------
if ($methode === 'GET' && $pfad === 'internal/v1/pos/showtimes') {
    require_once __DIR__ . '/../includes/pos_showtimes.php';
    $datum = (string)($_GET['datum'] ?? 'heute');
    try {
        internal_out(200, ['data' => pos_showtimes_filme($datum)]);
    } catch (Throwable $e) {
        error_log('[internal] pos/showtimes: ' . $e->getMessage());
        internal_fehler(500, 'pos_error', 'showtime query failed');
    }
}

// --- internal/v1/weather/current (Rev. 83 S19, sim-first) --------------------
if ($methode === 'GET' && $pfad === 'internal/v1/weather/current') {
    require_once __DIR__ . '/../includes/weather.php';
    try {
        $w = wetter_aktuell();
        internal_out(200, ['data' => $w['data']]);
    } catch (Throwable $e) {
        error_log('[internal] weather/current: ' . $e->getMessage());
        internal_fehler(500, 'weather_error', 'weather query failed');
    }
}

// Module endpoints (/internal/v1/<module>/...) are frozen contract-first per slice.
internal_fehler(404, 'not_found', 'unknown internal path');
