<?php

/**
 * Page "api_device_public" (Rev. 114): PUBLIC, unauthenticated device API
 * for the multi-instance POS / Display pairing flow. Dispatched before the
 * layout so the response is pure JSON; NO login, session or RBAC required.
 *
 * Actions (?action=):
 *   register   POST  {device_type: POS|DISPLAY}  -> create pending device + key
 *   status     GET   ?key=<registration_key>     -> poll approval status
 *   heartbeat  POST  {device_id: pos-0001}       -> update last_seen_at (15s)
 *   config     GET   ?device=disp-0001           -> resolved display config
 *
 * Privacy boundary: never returns customer data — only device metadata and
 * the public display configuration (scenes/layout/modules/orientation).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/device_registry.php';

/** Emit a JSON response and terminate. */
function dp_json(array $data, int $code = 200): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Decode a JSON request body (falls back to $_POST). */
function dp_body(): array
{
    $raw = (string)file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json)) {
        return $json;
    }
    return $_POST;
}

$action = (string)($_GET['action'] ?? '');

try {
    // --- register: create a pending device request with pairing key ----------
    if ($action === 'register') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            dp_json(['ok' => false, 'error' => 'method_not_allowed'], 405);
        }
        $body = dp_body();
        $type = (string)($body['device_type'] ?? 'DISPLAY');
        $result = device_register_pending($type);
        dp_json([
            'ok' => true,
            'registration_key' => $result['registration_key'],
            'device_type' => $result['device_type'],
        ]);
    }

    // --- status: poll approval status for a registration key -----------------
    if ($action === 'status') {
        $key = trim((string)($_GET['key'] ?? ''));
        if ($key === '') {
            dp_json(['ok' => false, 'error' => 'missing_key'], 400);
        }
        $result = device_status_by_key($key);
        dp_json($result, $result['ok'] ? 200 : 404);
    }

    // --- heartbeat: 15s client ping -> last_seen_at ---------------------------
    if ($action === 'heartbeat') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            dp_json(['ok' => false, 'error' => 'method_not_allowed'], 405);
        }
        $body = dp_body();
        $deviceId = trim((string)($body['device_id'] ?? ''));
        if ($deviceId === '') {
            dp_json(['ok' => false, 'error' => 'missing_device_id'], 400);
        }
        $ok = device_heartbeat($deviceId);
        dp_json(['ok' => $ok]);
    }

    // --- config: resolved display config (master config wins when assigned) ---
    if ($action === 'config') {
        $deviceId = trim((string)($_GET['device'] ?? ''));
        if ($deviceId === '') {
            dp_json(['ok' => false, 'error' => 'missing_device'], 400);
        }
        $device = device_find_by_id($deviceId);
        if ($device === null || (string)$device['device_type'] !== 'DISPLAY') {
            dp_json(['ok' => false, 'error' => 'unknown_display'], 404);
        }
        $cfg = display_config_load($deviceId);
        $orientation = (int)($cfg['orientation'] ?? 0);
        $scenes = $cfg['scenes'] ?? [];
        $masterId = $cfg['active_master_config_id'] ?? null;
        $source = 'individual';
        if ($masterId !== null) {
            $master = master_config_find((int)$masterId);
            if ($master !== null) {
                $orientation = (int)$master['orientation'];
                $scenes = $master['scenes'];
                $source = 'master';
            }
        }
        dp_json([
            'ok' => true,
            'display_id' => $deviceId,
            'orientation' => $orientation,
            'config_source' => $source,
            'active_master_config_id' => $masterId !== null ? (int)$masterId : null,
            'scenes' => $scenes,
        ]);
    }

    dp_json(['ok' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    error_log('api_device_public: ' . $e->getMessage());
    dp_json(['ok' => false, 'error' => 'server_error'], 500);
}
