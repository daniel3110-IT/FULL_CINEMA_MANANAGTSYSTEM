<?php

/**
 * REST-API v2 (Rev. 63) — session-authenticated member API (contract-first).
 *
 * Call:  /app/api/v2.php?pfad=members/2001/loyalty
 *        or PATH_INFO: /app/api/v2.php/members/2001/loyalty
 *        GET group-bookings/GRP-1A2B3C
 *
 * Auth:  session cookie (current logged-in member — no API token needed).
 * CSRF:  every POST needs the session CSRF token in header `X-CSRF-Token`
 *        (or JSON body field `csrf_token`).
 * Scope: member features + group bookings. Ownership: {id} MUST equal the
 *        session user (403 otherwise) — server-side truth, never trust the path.
 * Envelope: success = JSON object; error = {error:{code,message}}.
 * Existing v1 (app/api/index.php, token API) stays untouched.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/member_center.php';
require_once __DIR__ . '/../includes/member_actions.php';
require_once __DIR__ . '/../includes/group_booking.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
session_start_secure();

/** JSON output + end request. */
function v2_out(int $status, array $daten): never
{
    http_response_code($status);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Error envelope {error:{code,message}}. */
function v2_fehler(int $status, string $code, string $meldung): never
{
    v2_out($status, ['error' => ['code' => $code, 'message' => $meldung]]);
}

/** Action result: 200 when ok, 400 + error envelope otherwise. */
function v2_aktion(array $r): never
{
    if (!empty($r['ok'])) {
        v2_out(200, $r);
    }
    v2_out(400, [
        'ok'    => false,
        'error' => [
            'code'    => 'action_failed',
            'message' => (string)($r['msg'] ?? 'Aktion fehlgeschlagen.'),
        ],
    ]);
}

// --- Path + method -----------------------------------------------------------
$pfad = trim((string)($_GET['pfad'] ?? ''), '/');
if ($pfad === '' && isset($_SERVER['PATH_INFO'])) {
    $pfad = trim((string)$_SERVER['PATH_INFO'], '/');
}
$methode = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($pfad === '' || $pfad === 'health') {
    v2_out(200, ['status' => 'ok', 'version' => 'v2', 'zeit' => date('c')]);
}

// --- Session auth + CSRF for writes -------------------------------------------
$sessionId = benutzer_id();
if ($sessionId === null) {
    v2_fehler(401, 'unauthorized', 'Anmeldung erforderlich.');
}
// Rev. 80: member-center endpoints require an ACTIVE CineClub membership
// (strict gate — same rule as requireCineClub() on the member route; staff
// without an active membership is blocked server-side, not only in the UI).
if (!hat_aktive_mitgliedschaft((int)$sessionId)) {
    v2_fehler(403, 'forbidden', 'Der Mitgliederbereich ist nur für aktive Mitglieder verfügbar.');
}

$body = [];
if ($methode === 'POST') {
    $roh = file_get_contents('php://input');
    if (is_string($roh) && trim($roh) !== '') {
        $dekodiert = json_decode($roh, true);
        if (is_array($dekodiert)) {
            $body = $dekodiert;
        }
    }
    if ($body === []) {
        $body = $_POST;
    }
}
// Rev. 63: CSRF required for EVERY state-changing request (POST and DELETE).
if ($methode === 'POST' || $methode === 'DELETE') {
    $csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? ''));
    if ($csrf === '' || !hash_equals((string)csrf_token(), $csrf)) {
        v2_fehler(403, 'csrf_failed', 'CSRF-Token fehlt oder ist ungültig.');
    }
}

/** Ownership check: path id must equal the session user (server-side truth). */
$selbst = static function (int $id) use ($sessionId): void {
    if ($id !== $sessionId) {
        v2_fehler(403, 'forbidden', 'Zugriff nur auf das eigene Konto erlaubt.');
    }
};

// --- Member routes: loyalty + digital pass ------------------------------------
$m = [];
if ($methode === 'GET' && preg_match('#^members/(\d+)/loyalty$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_out(200, member_loyalty_uebersicht($sessionId));
}
if ($methode === 'POST' && preg_match('#^members/(\d+)/loyalty/redeem$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_aktion(member_praemie_einloesen($sessionId, (int)($body['id_praemie'] ?? 0)));
}
if ($methode === 'GET' && preg_match('#^members/(\d+)/tier$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    $u = member_loyalty_uebersicht($sessionId);
    v2_out(200, [
        'schluessel'     => $u['tier'],
        'bezeichnung'    => $u['bezeichnung'],
        'vorteile'       => $u['vorteile'],
        'punkte'         => $u['punkte'],
        'naechste_stufe' => $u['naechste_stufe'],
    ]);
}
if ($methode === 'GET' && preg_match('#^members/(\d+)/digital-pass$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_out(200, member_digital_pass($sessionId));
}

// --- Member routes: watchlist / seat prefs / journal / stats ------------------
if ($methode === 'GET' && preg_match('#^members/(\d+)/watchlist$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_out(200, ['watchlist' => merkliste_filme($sessionId)]);
}
if ($methode === 'POST' && preg_match('#^members/(\d+)/watchlist/(\d+)$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_aktion(member_merkliste_hinzufuegen($sessionId, (int)$m[2]));
}
if ($methode === 'DELETE' && preg_match('#^members/(\d+)/watchlist/(\d+)$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_aktion(member_merkliste_entfernen($sessionId, (int)$m[2]));
}
if ($methode === 'GET' && preg_match('#^members/(\d+)/seat-preferences$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_out(200, ['seat_preferences' => member_sitzpraeferenzen($sessionId)]);
}
if ($methode === 'POST' && preg_match('#^members/(\d+)/seat-preferences$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_aktion(member_sitzpraeferenz_speichern(
        $sessionId,
        (int)($body['id_saal'] ?? 0),
        (int)($body['reihe'] ?? 0),
        (int)($body['spalte'] ?? 0),
        (string)($body['notiz'] ?? '')
    ));
}
if ($methode === 'DELETE' && preg_match('#^members/(\d+)/seat-preferences/(\d+)$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_aktion(member_sitzpraeferenz_entfernen($sessionId, (int)$m[2]));
}
if ($methode === 'GET' && preg_match('#^members/(\d+)/journal$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_out(200, ['journal' => member_journal_eintraege($sessionId)]);
}
if ($methode === 'POST' && preg_match('#^members/(\d+)/journal/(\d+)$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    $bew = null;
    if (isset($body['bewertung']) && $body['bewertung'] !== '' && $body['bewertung'] !== null) {
        $bew = (int)$body['bewertung'];
    }
    v2_aktion(member_journal_speichern(
        $sessionId,
        (int)$m[2],
        (string)($body['besucht_am'] ?? date('Y-m-d')),
        $bew,
        (string)($body['notiz'] ?? '')
    ));
}
if ($methode === 'GET' && preg_match('#^members/(\d+)/stats$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_out(200, member_statistik($sessionId));
}
if ($methode === 'GET' && preg_match('#^members/(\d+)/recommendations$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_out(200, ['empfehlungen' => member_empfehlungen($sessionId)]);
}
if ($methode === 'GET' && preg_match('#^members/(\d+)/release-alerts$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    v2_out(200, ['alerts' => member_release_alerts($sessionId)]);
}

// --- Extended master data (profile preferences, validated) --------------------
if ($methode === 'POST' && preg_match('#^members/(\d+)/profile$#', $pfad, $m)) {
    $selbst((int)$m[1]);
    $r = member_praeferenzen_speichern($sessionId, $body);
    if (empty($r['ok'])) {
        v2_fehler(422, 'validation_failed', (string)($r['msg'] ?? 'Ungültige Eingabe.'));
    }
    v2_out(200, $r);
}

// --- Group booking routes -----------------------------------------------------
if ($methode === 'POST' && $pfad === 'group-bookings') {
    v2_aktion(gruppe_erstellen(
        $sessionId,
        (int)($body['id_auffuehrung'] ?? 0),
        (int)($body['anzahl'] ?? 0),
        (string)($body['titel'] ?? '')
    ));
}
if ($methode === 'GET' && preg_match('#^group-bookings/([A-Za-z0-9-]{4,20})$#', $pfad, $m)) {
    $d = gruppe_details((string)$m[1]);
    if ($d === null) {
        v2_fehler(404, 'not_found', 'Gruppe nicht gefunden.');
    }
    v2_out(200, $d);
}
if ($methode === 'GET' && preg_match('#^group-bookings/([A-Za-z0-9-]{4,20})/status$#', $pfad, $m)) {
    $d = gruppe_details((string)$m[1]);
    if ($d === null) {
        v2_fehler(404, 'not_found', 'Gruppe nicht gefunden.');
    }
    v2_out(200, [
        'code'          => $d['gruppe']['code'],
        'status'        => $d['gruppe']['status'],
        'anzahl'        => $d['anzahl'],
        'bezahlt'       => $d['bezahlt'],
        'aller_bezahlt' => $d['aller_bezahlt'],
        'offen_betrag'  => $d['offen_betrag'],
    ]);
}
if ($methode === 'POST' && preg_match('#^group-bookings/([A-Za-z0-9-]{4,20})/join$#', $pfad, $m)) {
    v2_aktion(gruppe_beitreten($sessionId, (string)$m[1]));
}
if ($methode === 'POST'
    && preg_match('#^group-bookings/([A-Za-z0-9-]{4,20})/reserve-seats$#', $pfad, $m)) {
    v2_aktion(gruppe_sitze_reservieren($sessionId, (string)$m[1]));
}
if ($methode === 'POST'
    && preg_match('#^group-bookings/([A-Za-z0-9-]{4,20})/pay-share$#', $pfad, $m)) {
    v2_aktion(gruppe_anteil_zahlen($sessionId, (string)$m[1]));
}

// --- Fallback -----------------------------------------------------------------
v2_fehler(404, 'not_found', 'Unbekannter Endpunkt. Siehe docs/01_project_topics/_New_Topics.md §10.');

