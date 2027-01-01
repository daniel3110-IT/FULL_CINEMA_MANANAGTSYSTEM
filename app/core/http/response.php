<?php

/**
 * HTTP response helpers (Phase II F-137, slice S1-A; foundation for F-143/F-145).
 * JSON emitters for plain endpoints; never emit HTML.
 */

declare(strict_types=1);

/** Emit a JSON response and terminate the request. */
function json_response(int $code, array $data): never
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

/**
 * Emit a problem-style error response and terminate.
 *
 * @param array<string,mixed> $extra additional top-level fields
 */
function json_problem(int $code, string $errorCode, string $message, array $extra = []): never
{
    $payload = ['error' => ['code' => $errorCode, 'message' => $message]];
    json_response($code, array_merge($payload, $extra));
}
