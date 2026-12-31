<?php

/**
 * Unified JSON envelope helpers (Phase II S1-007, F-145).
 * Success: {"data": ...} · Error: {"error": {"code": ..., "message": ...}}.
 */

declare(strict_types=1);

/** Emit a success envelope and end the request. */
function json_envelope_ok(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Emit an error envelope and end the request. */
function json_envelope_error(int $status, string $code, string $message): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['error' => ['code' => $code, 'message' => $message]],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}
