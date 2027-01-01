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

/**
 * Phase II S5-002: bilingual API message — __t('DE','EN') when i18n is loaded,
 * German fallback for REST clients without a locale context.
 */
function api_t(string $de, string $en): string
{
    return function_exists('__t') ? __t($de, $en) : $de;
}

// ---------------------------------------------------------------------------
// Phase II F-158: unauthenticated health probe for container/monitoring.
// Runs before lockout/token checks so probes work even when the API token
// is not configured yet. Response: standard health snapshot (JSON).
// ---------------------------------------------------------------------------
$healthProbe = strtolower(trim((string)($_GET['endpunkt'] ?? '')));
if ($healthProbe === '' && isset($_SERVER['PATH_INFO'])) {
    $healthProbe = strtolower(trim((string)$_SERVER['PATH_INFO'], '/'));
}
if (str_starts_with($healthProbe, 'v1/')) {
    $healthProbe = substr($healthProbe, 3);
}
if ($healthProbe === 'health') {
    require_once __DIR__ . '/../core/http/health_check.php';
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $healthSnapshot = health_snapshot('api');
    header('X-Correlation-Id: ' . (string)$healthSnapshot['correlation_id']);
    api_out($healthSnapshot['status'] === 'ok' ? 200 : 503, $healthSnapshot);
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
    api_fehler(429, api_t(
        'Zu viele ungültige Token-Versuche – Zugriff vorübergehend gesperrt.',
        'Too many invalid token attempts – access temporarily locked.'
    ));
}

$tokenEnv   = trim(konfiguration('api_token_env', 'KINO_API_TOKEN'));
$erwartet   = $tokenEnv !== '' ? (string)getenv($tokenEnv) : '';
if ($erwartet === '') {
    api_fehler(503, api_t(
        'Die REST-API ist nicht konfiguriert (Env-Variable ', 'The REST API is not configured (env variable '
    ) . $tokenEnv . api_t(' fehlt).', ' missing).'));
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
    api_fehler(401, api_t('Ungültiger API-Token.', 'Invalid API token.'));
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
        api_fehler(429, api_t(
        'Zu viele Anfragen – bitte später erneut versuchen.',
        'Too many requests – please try again later.'
    ));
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
    api_fehler(405, api_t(
        'Dieser Endpunkt erwartet einen GET-Request.',
        'This endpoint expects a GET request.'
    ));
}

// Phase II S3-006 split: endpoint switch lives in endpoints_a.php + endpoints_b.php.
require_once __DIR__ . '/endpoints_a.php';
require_once __DIR__ . '/endpoints_b.php';
api_dispatch_a($endpunkt, $ip, $v1Arg);
api_dispatch_b($endpunkt, $ip, $v1Arg);
