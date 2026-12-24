<?php

/**
 * Controller: chat_mgmt_endpoint (Rev. 84 S6d) — JSON endpoints of the
 * RBAC-scoped management AI widget (chat_mgmt_status / chat_mgmt_send).
 *
 * STRICTLY management-only (Rolle mgmt / ai.manage); context retrieval is
 * permission-filtered in includes/mgmt_ai.php. CSRF on send; audit on write.
 *
 * @var string $roh requested route (chat_mgmt_status|chat_mgmt_send)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/mgmt_ai.php';

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');

/** Send JSON output with status code and end the request. */
function mgmt_chat_out(int $httpCode, array $daten): never
{
    http_response_code($httpCode);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE);
    exit;
}

$mgmtBenutzer = function_exists('benutzer') ? benutzer() : null;
$mgmtRolle    = is_array($mgmtBenutzer) ? (string)($mgmtBenutzer['Rolle'] ?? '') : '';
$mgmtDarf     = $mgmtRolle === 'mgmt'
    || (function_exists('hat_recht') && hat_recht('ai.manage'));
if (!$mgmtDarf) {
    mgmt_chat_out(403, ['error' => ['code' => 'forbidden',
        'message' => 'Management AI requires a management account.']]);
}

if (($roh ?? '') === 'chat_mgmt_status') {
    mgmt_chat_out(200, [
        'aktiv' => integration_enabled('llm') && ki_aktiv(),
        'csrf'  => csrf_token(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mgmt_chat_out(405, ['error' => ['code' => 'method_not_allowed',
        'message' => 'POST required.']]);
}
csrf_verify($_POST['csrf_token'] ?? null);
$frage = trim((string)($_POST['nachricht'] ?? $_POST['frage'] ?? ''));
if ($frage === '' || mb_strlen($frage) > 2000) {
    mgmt_chat_out(422, ['error' => ['code' => 'unprocessable',
        'message' => 'Message empty or too long.']]);
}
if (!integration_enabled('llm') || !ki_aktiv()) {
    mgmt_chat_out(503, ['error' => ['code' => 'service_unavailable',
        'message' => 'AI integration is switched off.']]);
}

$kontext = mgmt_ai_kontext($frage);
$nachrichten = [
    ['role' => 'system', 'content' => mgmt_ai_systemprompt($kontext['kontext'])],
    ['role' => 'user', 'content' => $frage],
];
try {
    $res = ki_chat($nachrichten, 'mgmt_chat');
    if (function_exists('audit')) {
        audit('mgmt_ai_frage', 'chat', mb_substr($frage, 0, 80));
    }
    mgmt_chat_out(200, [
        'antwort' => (string)($res['antwort'] ?? ''),
        'quellen' => $kontext['quellen'],
    ]);
} catch (Throwable $e) {
    error_log('[chat_mgmt] ' . $e->getMessage());
    mgmt_chat_out(502, ['error' => ['code' => 'bad_gateway',
        'message' => 'AI provider unreachable.']]);
}
