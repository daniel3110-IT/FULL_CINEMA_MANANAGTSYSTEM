<?php

/**
 * Page "health" (Phase II, F-158): public health probe for the web surfaces.
 * Dispatched before the layout so the response is pure JSON; no auth,
 * no session, no HTML — the standard payload for container/monitoring probes.
 */

declare(strict_types=1);

require_once __DIR__ . '/../core/http/health_check.php';

while (ob_get_level() > 0) {
    ob_end_clean();
}
$snapshot = health_snapshot('web');
http_response_code($snapshot['status'] === 'ok' ? 200 : 503);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
header('X-Correlation-Id: ' . (string)$snapshot['correlation_id']);
echo json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
