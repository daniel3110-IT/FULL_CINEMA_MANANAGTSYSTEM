<?php

/**
 * AI concierge endpoint (v1) – POST-only JSON API backed by the LlmBridge.
 *
 *   POST api/ai.php            Header: X-API-Token (or ?token=)
 *   Body: {"message": "...", "history": [{"role":"user","content":"..."}],
 *          "context": "movies|faq|booking"}   (optional)
 *
 * Response 200: {"reply":"...","provider":"lmstudio","model":"..."}
 * Response 503: {"error":{"message":"...","code":503}} (no provider reachable)
 *
 * Error details are logged server-side only (same policy as includes/ai.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ai.php';        // Rev. 45: konfiguration()/pdo() + ki_mock_aktiv()
require_once __DIR__ . '/../includes/llm_bridge.php';

header('Content-Type: application/json; charset=utf-8');

/** Emit JSON and terminate. */
function ai_out(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    ai_out(405, ['error' => ['message' => 'POST required.', 'code' => 405]]);
}

// --- Auth: same token policy as the REST API (env var, never the DB). ---
$tokenEnv = trim((string)(getenv('KINO_API_TOKEN_ENV') ?: 'KINO_API_TOKEN'));
$expected = (string)getenv($tokenEnv);
// Rev. 52 (S-03): token only via header (no ?token= anymore, cf. api/index.php).
$provided = (string)($_SERVER['HTTP_X_API_TOKEN'] ?? '');
if ($provided === '' && isset($_GET['token'])) {
    error_log('KI-API: ?token= Query-Authentifizierung abgelehnt (nur Header X-API-Token).');
}
if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
    ai_out(401, ['error' => ['message' => 'Invalid or missing API token.', 'code' => 401]]);
}

// --- Rev. 45 (G9-04): Rate-Limit je IP + Idempotency-Key ----------------------
$ip        = (string)($_SERVER['REMOTE_ADDR'] ?? '?');
$apiBasis  = 'ki_concierge_ai';   // beginnt mit ki_ → zählt fürs KI-Rate-Limit

/** Log access (must never break the endpoint). */
function ai_api_log(string $ip, string $endpunkt, bool $ok): void
{
    try {
        pdo()->prepare('INSERT INTO api_access_logs (ip_address, endpoint, success) VALUES (?, ?, ?)')
            ->execute([$ip, $endpunkt, $ok ? 1 : 0]);
    } catch (Throwable) {
        // Log-Tabelle fehlt → ignorieren
    }
}

/** Gespeicherte Antwort zu einem Idempotency-Key holen (max. 24 h alt). */
function ai_idem_holen(string $key): ?array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT status, response_body FROM api_idempotency
              WHERE key_name = ? AND created_at > (NOW() - INTERVAL 1 DAY)'
        );
        $stmt->execute([$key]);
        $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($zeile) ? $zeile : null;
    } catch (Throwable) {
        return null;
    }
}

/** Antwort zu einem Idempotency-Key speichern (idempotent). */
function ai_idem_speichern(string $key, string $endpunkt, int $status, array $daten): void
{
    try {
        pdo()->prepare(
            'INSERT INTO api_idempotency (key_name, endpoint, status, response_body)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), response_body = VALUES(response_body)'
        )->execute([$key, $endpunkt, $status, json_encode($daten, JSON_UNESCAPED_UNICODE)]);
    } catch (Throwable) {
        // Table missing → skip idempotency
    }
}

// Rate-Limit: max. N KI-Aufrufe pro Minute je IP (Konfiguration ai_rate_limit_pro_min, Default 60).
$rateLimit = max(1, (int)konfiguration('ai_rate_limit_pro_min', '60'));

// Rev. P2 (S-04): progressive lock – whoever repeatedly hits the per-minute limit
// is locked for 15 minutes. Marker endpoint 'ai_ip_lock' deliberately does
// NOT start with 'ki_', so it does not count toward the per-minute limit itself.
try {
    $stmtLock = pdo()->prepare(
        "SELECT COUNT(*) AS n FROM api_access_logs
          WHERE ip_address = ? AND endpoint = 'ai_ip_lock'
            AND created_at > (NOW() - INTERVAL 10 MINUTE)"
    );
    $stmtLock->execute([$ip]);
    if ((int)$stmtLock->fetchColumn() >= 5) {
        header('Retry-After: 900');
        ai_out(403, ['error' => ['message' => 'IP temporarily locked after repeated rate-limit violations.', 'code' => 403]]);
    }
} catch (Throwable) {
    // Keine Log-Tabelle → Sperre ueberspringen
}

try {
    $stmt = pdo()->prepare(
        "SELECT COUNT(*) FROM api_access_logs
          WHERE ip_address = ? AND endpoint LIKE 'ki_%' AND created_at > (NOW() - INTERVAL 1 MINUTE)"
    );
    $stmt->execute([$ip]);
    if ((int)$stmt->fetchColumn() >= $rateLimit) {
        try {
            pdo()->prepare('INSERT INTO api_access_logs (ip_address, endpoint, success) VALUES (?, ?, ?)')
                ->execute([$ip, 'ai_ip_lock', 0]);
        } catch (Throwable) {
            // Marker insert must never break the request.
        }
        header('Retry-After: 60');
        ai_out(429, ['error' => ['message' => 'Rate limit exceeded (AI endpoint).', 'code' => 429]]);
    }
} catch (Throwable) {
    // No log / no table → skip rate limit
}

$idemKey = trim((string)($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ''));
if ($idemKey !== '' && strlen($idemKey) > 128) {
    ai_out(400, ['error' => ['message' => 'Idempotency-Key too long (max 128 chars).', 'code' => 400]]);
}
if ($idemKey !== '') {
    $vorher = ai_idem_holen($idemKey);
    if ($vorher !== null) {
        http_response_code((int)$vorher['status']);
        echo (string)$vorher['response_body'];
        exit;
    }
}

// --- Input validation ---
$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true);
if (!is_array($body)) {
    ai_out(400, ['error' => ['message' => 'Invalid JSON body.', 'code' => 400]]);
}
$message = trim((string)($body['message'] ?? ''));
if ($message === '' || mb_strlen($message) > 2000) {
    ai_out(400, ['error' => ['message' => 'Field "message" required (1..2000 chars).', 'code' => 400]]);
}
$history = is_array($body['history'] ?? null) ? $body['history'] : [];
$history = array_slice($history, -10); // cap context to 10 previous turns

$context = strtolower(trim((string)($body['context'] ?? 'movies')));
$systemPrompts = [
    'movies' => 'You are the CINEHAUS film concierge at Main-Taunus-Zentrum, '
        . 'Sulzbach. Recommend films, formats (IMAX, Dolby Atmos, 2D/3D, '
        . 'OV/OMU) and showtimes. Be concise and friendly.',
    'booking' => 'You are the CINEHAUS booking assistant at '
        . 'Main-Taunus-Zentrum, Sulzbach. Help with seat selection, tickets, '
        . 'payments and cancellations. Never invent prices; ask for '
        . 'missing details.',
    'faq' => 'You are the CINEHAUS help desk at Main-Taunus-Zentrum, '
        . 'Sulzbach. Answer FAQs: parking at the MTZ, opening hours, '
        . 'lounge packages, membership, food & drinks policy.',
];
$system = $systemPrompts[$context] ?? $systemPrompts['movies'];

$messages = [['role' => 'system', 'content' => $system]];
foreach ($history as $turn) {
    $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
    $content = trim((string)($turn['content'] ?? ''));
    if ($content !== '' && mb_strlen($content) <= 2000) {
        $messages[] = ['role' => $role, 'content' => $content];
    }
}
$messages[] = ['role' => 'user', 'content' => $message];

// --- Call the LLM abstraction layer (LM Studio → Ollama → cloud fallback) ---
$bridge = new LlmBridge();
$result = $bridge->chat($messages);

if (!$result['ok']) {
    ai_api_log($ip, $apiBasis, false);
    ai_out(503, ['error' => [
        'message' => 'AI concierge unavailable: no LLM provider reachable. '
            . 'Start LM Studio (:1234) or Ollama (:11434) on the host.',
        'code' => 503,
    ]]);
}

ai_api_log($ip, $apiBasis, true);
$antwortDaten = [
    'reply' => $result['reply'],
    'provider' => $result['provider'],
    'model' => $result['model'],
];
if ($idemKey !== '') {
    ai_idem_speichern($idemKey, $apiBasis, 200, $antwortDaten);
}
ai_out(200, $antwortDaten);
