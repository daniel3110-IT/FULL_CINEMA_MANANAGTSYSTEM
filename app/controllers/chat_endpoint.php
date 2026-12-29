<?php

/**
 * Controller: chat_endpoint (G8-02 Phase 3) – Logik/State/Endpunkt (kein View).
 * KI-Chat-Endpunkte (Rev. 9, Phase P12 – Doku: docs/02_architecture_and_design/03_booking_admin_flows.md Kap. 5).
 * Pure JSON without page layout (pattern like the logout special case in index.php).
 *
 * - chat_status (GET): {aktiv, csrf} – decides whether the widget appears.
 * - chat_send  (POST): {frage, csrf} → {antwort} or {fehler}.
 *   Ablauf: CSRF → Rate-Limit (20/10 min je Session) → Verlauf (letzte 10)
 *   → Tageskontext (heutige Vorstellungen) → ki_chat() → Persistenz.
 */

declare(strict_types=1);

/**
 * Rev. 47 (H-4): $roh (requested route) comes from the front controller
 * (app/index.php) – it is the switch value for the three JSON endpoints below.
 *
 * @var string $roh
 */
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/rag.php';

while (ob_get_level() > 0) {
    ob_end_clean();   // Puffer verwerfen: hier startet JSON statt HTML.
}
header('Content-Type: application/json; charset=utf-8');

/** Send JSON output with status code and end the request. */
function chat_antwort(int $httpCode, array $daten): never
{
    http_response_code($httpCode);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Rev. 46 (H-5): stable error code per HTTP status (mirrors api/index.php). */
function chat_error_code(int $status): string
{
    return match ($status) {
        400     => 'bad_request',
        401     => 'unauthorized',
        403     => 'forbidden',
        404     => 'not_found',
        405     => 'method_not_allowed',
        422     => 'unprocessable',
        429     => 'rate_limited',
        502     => 'bad_gateway',
        503     => 'service_unavailable',
        default => $status >= 500 ? 'server_error' : 'error',
    };
}

/**
 * Rev. 46 (H-5): unified error envelope {error:{code,message}}; the legacy
 * `fehler` key stays while existing chat.js instances read it.
 */
function chat_fehler(int $httpCode, string $meldung, ?string $errorCode = null): never
{
    chat_antwort($httpCode, [
        'error'  => ['code' => $errorCode ?? chat_error_code($httpCode), 'message' => $meldung],
        'fehler' => $meldung,
    ]);
}

if ($roh === 'chat_status') {
    chat_antwort(200, ['aktiv' => ki_aktiv(), 'csrf' => csrf_token()]);
}

// ---------------------------- chat_vorschlaege (Rev. 25) ----------------------
// Configurable quick questions for the chat widget's prompt chips
// (Quelle: Konfiguration.ki_chat_vorschlaege, gepflegt unter Admin-Interface → System).
// Empty/invalid configuration → empty list; chat.js then falls back to its
// built-in default chips.
if ($roh === 'chat_vorschlaege') {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        chat_fehler(405, 'Dieser Endpunkt erwartet einen GET-Request.');
    }
    $rohVorschlaege = trim(konfiguration('ki_chat_vorschlaege', ''));
    $liste = $rohVorschlaege !== '' ? json_decode($rohVorschlaege, true) : null;
    $vorschlaege = [];
    if (is_array($liste)) {
        foreach ($liste as $eintrag) {
            if (is_string($eintrag) && trim($eintrag) !== '') {
                $vorschlaege[] = mb_substr(trim($eintrag), 0, 120);
            }
        }
    }
    chat_antwort(200, ['vorschlaege' => $vorschlaege]);
}

// ---------------------------- chat_kontakt -----------------------------------
// Handover from the same conversation (Rev. 10): "Talk to a human" –
// name + email + request land in KontaktAnfrage and are moderated in the
// guestbook admin interface. Deliberately runs ALSO at ki_aktiv=0
// (human support is AI-independent); spam limit: 5 per session/10 min.
if ($roh === 'chat_kontakt') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        chat_fehler(405, 'Dieser Endpunkt erwartet einen POST-Request.');
    }
    $eingabe   = json_decode((string)file_get_contents('php://input'), true);
    $name      = trim((string)(is_array($eingabe) ? ($eingabe['name'] ?? '') : ''));
    $email     = trim((string)(is_array($eingabe) ? ($eingabe['email'] ?? '') : ''));
    $nachricht = trim((string)(is_array($eingabe) ? ($eingabe['nachricht'] ?? '') : ''));
    $csrf      = (string)(is_array($eingabe) ? ($eingabe['csrf'] ?? '') : '');

    if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), $csrf)) {
        chat_fehler(400, 'Ungültige Formularübersicht (CSRF). Bitte Seite neu laden.');
    }
    if (
        mb_strlen($name) < 2 || mb_strlen($name) > 150
        || mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || mb_strlen($nachricht) < 5 || mb_strlen($nachricht) > 1000
    ) {
        chat_fehler(422, 'Bitte Name, gültige E-Mail-Adresse und eine Nachricht (5–1000 Zeichen) angeben.');
    }

    $sid = session_id();
    $stmt = pdo()->prepare(
        'SELECT COUNT(*) AS n FROM contact_requests
         WHERE session_id = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)'
    );
    $stmt->execute([$sid]);
    if ((int)($stmt->fetch(PDO::FETCH_ASSOC) ?: null)['n'] >= 5) {
        chat_fehler(429, 'Zu viele Anfragen in kurzer Zeit – bitte später erneut versuchen.');
    }

    $stmt = pdo()->prepare(
        'INSERT INTO contact_requests (session_id, name, email, message) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$sid, $name, $email, $nachricht]);

    chat_antwort(200, ['hinweis' => 'Danke! Deine Anfrage liegt dem Team vor – eine Antwort erfolgt meist am nächsten Tag.']);
}

// ------------------------------ chat_send ----------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chat_fehler(405, 'Dieser Endpunkt erwartet einen POST-Request.');
}
$eingabe = json_decode((string)file_get_contents('php://input'), true);
$frage   = trim((string)(is_array($eingabe) ? ($eingabe['frage'] ?? '') : ''));
$csrf    = (string)(is_array($eingabe) ? ($eingabe['csrf'] ?? '') : '');
// Rev. 43: optional explicit locale from client (falls back to session)
$localeClient = is_array($eingabe) ? ($eingabe['locale'] ?? null) : null;

if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), $csrf)) {
    chat_fehler(400, 'Ungültige Formularübersicht (CSRF). Bitte Seite neu laden.');
}
if ($frage === '' || mb_strlen($frage) > 500) {
    chat_fehler(422, 'Bitte eine Frage mit 1 bis 500 Zeichen senden.');
}
if (!ki_aktiv()) {
    chat_fehler(503, 'Der Kinobot ist derzeit deaktiviert.');
}

$sid = session_id();
// Account binding (P12): logged-in conversations belong to the user account,
// so they are also found via member_id in addition to the session.
$uid = benutzer_id();

// Rate-Limit: maximal 20 Nutzerfragen je Session/Konto in 10 min (login_attempts-Analogie).
$stmt = pdo()->prepare(
    "SELECT COUNT(*) AS n FROM chat_messages
     WHERE (session_id = ? OR member_id = ?) AND role = 'user'
       AND created_at > (NOW() - INTERVAL 10 MINUTE)"
);
$stmt->execute([$sid, $uid]);
$zeileChatLimit = $stmt->fetch(PDO::FETCH_ASSOC);
if ((int)(is_array($zeileChatLimit) ? ($zeileChatLimit['n'] ?? 0) : 0) >= 20) {
    chat_fehler(429, 'Zu viele Nachrichten in kurzer Zeit – bitte eine Minute Pause.');
}
// Rev. P2 (S-04): persistente IP-Rate-Limitierung ueber ApiZugriff – bleibt
// also persist after a session reset (Session_ID changes otherwise).
$ipChat = (string)($_SERVER['REMOTE_ADDR'] ?? '?');
try {
    $stmtIpChat = pdo()->prepare(
        "SELECT COUNT(*) AS n FROM api_access_logs
          WHERE ip_address = ? AND endpoint = 'chat_send'
            AND created_at > (NOW() - INTERVAL 10 MINUTE)"
    );
    $stmtIpChat->execute([$ipChat]);
    $zeileIpChat = $stmtIpChat->fetch(PDO::FETCH_ASSOC);
    if ((int)(is_array($zeileIpChat) ? ($zeileIpChat['n'] ?? 0) : 0) >= 40) {
        chat_fehler(429, 'Zu viele Nachrichten von dieser Adresse – bitte eine Minute Pause.');
    }
} catch (Throwable) {
    // ApiZugriff-Tabelle fehlt → IP-Limit ueberspringen.
}
try {
    pdo()->prepare('INSERT INTO api_access_logs (ip_address, endpoint, success) VALUES (?, ?, ?)')
        ->execute([$ipChat, 'chat_send', 1]);
} catch (Throwable) {
    // Log-Tabelle fehlt → ignorieren.
}

// History of the last 10 messages of this session/account (oldest first).
$verlauf = [];
$stmt = pdo()->prepare(
    'SELECT role, content FROM chat_messages
     WHERE session_id = ? OR member_id = ?
     ORDER BY chat_id DESC LIMIT 10'
);
$stmt->execute([$sid, $uid]);
foreach (array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC)) as $zeile) {
    if ($zeile['role'] !== 'system') {
        $verlauf[] = ['role' => (string)$zeile['role'], 'content' => (string)$zeile['content']];
    }
}

// Day context: today's screenings (compact so the prompt stays small).
$programmZeilen = [];
$rest = pdo()->query(
    'SELECT f.title, a.screening_time, s.name AS Saalname
     FROM screenings a
     LEFT JOIN films f ON f.film_id = a.film_id
     LEFT JOIN halls s ON s.hall_id = a.hall_id
     WHERE a.date = CURDATE()
     ORDER BY a.screening_time
     LIMIT 20'
);
while ($zeile = $rest->fetch(PDO::FETCH_ASSOC)) {
    $titelFilm = (string)($zeile['title'] ?? '');
    if ($titelFilm === '') {
        $titelFilm = 'Special-Vorstellung';
    }
    $saalName = (string)($zeile['Saalname'] ?? '');
    $programmZeilen[] = sprintf(
        '- %s Uhr: „%s"%s',
        date('H:i', strtotime((string)$zeile['screening_time'])),
        $titelFilm,
        $saalName !== '' ? ' (Saal ' . $saalName . ')' : ''
    );
}
$programmText = $programmZeilen === []
    ? 'Heute sind aktuell keine Vorstellungen hinterlegt.'
    : "Aktuelles Programm für heute:\n" . implode("\n", $programmZeilen);

// Rev. 43: read active locale from session for locale-aware RAG & system prompt
// Prefer explicit client locale if provided, otherwise fall back to session
$locale = (is_string($localeClient) && in_array($localeClient, ['de', 'en'], true))
    ? $localeClient
    : ((string)($_SESSION['sprache'] ?? 'de'));
if (!in_array($locale, ['de', 'en'], true)) {
    $locale = 'de';
}

// Rev. 108: deterministic FAQ fast path (top-20 intents, DE/EN) BEFORE the AI
// call — recurring questions (hours, parking, vouchers, …) answer instantly
// and cost zero tokens. No match → regular AI + RAG flow continues below.
if (is_file(__DIR__ . '/../includes/chat_intelligence.php')) {
    require_once __DIR__ . '/../includes/chat_intelligence.php';
    $schnellAntwort = chat_intelligence_antwort($frage, $locale);
    if ($schnellAntwort !== null) {
        foreach ([['user', $frage], ['assistant', $schnellAntwort['reply']]] as [$rolle, $inhalt]) {
            pdo()->prepare(
                'INSERT INTO chat_messages (session_id, member_id, role, content) VALUES (?, ?, ?, ?)'
            )->execute([$sid, $uid, $rolle, $inhalt]);
        }
        chat_antwort(200, [
            'antwort' => $schnellAntwort['reply'],
            'quellen' => $schnellAntwort['quellen'],
        ]);
    }
}

// Knowledge base (P11/RAG): verified article hits as additional context;
// the hit titles travel back as source chips (modern chat UI, Rev. 10).
// If RAG fails silently on errors, the bot answers with programme context only.
// Rev. 43: locale-aware RAG — filters KB by active language.
$rag     = rag_kontext_mit_quellen($frage, $locale);
$ragText = $rag['kontext'];

// Prompt: Systemrolle (Verhalten + Programm + Wissen) + Verlauf + aktuelle Frage.
// Rev. 43: locale-aware system prompts — DE vs EN instructions.
$verhalten = trim(ki_config('ki_system_prompt'));
if ($verhalten === '') {
    $verhalten = ($locale === 'en')
        ? 'You are the assistant of the cinema "CINEHAUS". Answer briefly, friendly, and in English.'
        : 'Du bist der Assistent des Kinos "CINEHAUS". Antworte kurz, freundlich und auf Deutsch.';
}
$kontext = $verhalten . "\n\n" . $programmText;
if ($ragText !== '') {
    $kontext .= "\n\n" . $ragText;
}
// Hint for the bot: knowledge source(s) may appear in the chat as chips.
$nachrichten = [['role' => 'system', 'content' => $kontext]];
foreach ($verlauf as $eintrag) {
    $nachrichten[] = $eintrag;
}
$nachrichten[] = ['role' => 'user', 'content' => $frage];

try {
    $ergebnis = ki_chat($nachrichten, 'chat');
} catch (RuntimeException $ex) {
    // Rev. 46 (H-6): the root cause is always logged server-side; staff users
    // additionally see the runtime detail in their chat widget (never guests).
    error_log('Kinobot-Fehler: ' . $ex->getMessage());
    $meldung = 'Der Kinobot konnte gerade nicht antworten. Bitte später erneut versuchen.';
    if (ist_personal()) {
        $meldung .= ' [Admin-Diagnose: ' . $ex->getMessage() . ']';
    }
    chat_fehler(502, $meldung);
}

// Persist both messages (widget history; account binding when logged in).
foreach ([['user', $frage], ['assistant', $ergebnis['antwort']]] as [$rolle, $inhalt]) {
    $stmt = pdo()->prepare(
        'INSERT INTO chat_messages (session_id, member_id, role, content) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$sid, $uid, $rolle, $inhalt]);
}

// Rev. 46 (H-9): optional, structured intent object (whitelist) for
// cards/chips in the widget – no autonomous booking, only handover links.
$frageKlein = mb_strtolower($frage);
$enthaelt = static function (array $woerter) use ($frageKlein): bool {
    foreach ($woerter as $w) {
        if (str_contains($frageKlein, $w)) {
            return true;
        }
    }
    return false;
};
$aktion = null;
if ($enthaelt(['kombi', 'combo', 'paket', 'popcorn', 'nachos', 'menü', 'menu'])) {
    $aktion = [
        'typ'   => 'kombi_vorschlag',
        'label' => ($locale === 'en') ? 'Open combo builder' : 'Kombi-Builder öffnen',
        'url'   => seite('combo'),
    ];
} elseif ($enthaelt(['reservier', 'ticket', 'karte', 'buchen', 'buchung', 'vorstellung', 'sitz', 'saalplan', 'seat', 'book'])) {
    $aktion = [
        'typ'   => 'reservierung_start',
        'label' => ($locale === 'en') ? 'Start booking' : 'Jetzt reservieren',
        'url'   => seite('program'),
    ];
}

$antwortDaten = [
    'antwort' => $ergebnis['antwort'],
    'quellen' => $rag['quellen'],   // Artikel-Titel der RAG-Treffer (leer = keine)
];
if ($aktion !== null) {
    $antwortDaten['aktion'] = $aktion;
}
chat_antwort(200, $antwortDaten);
