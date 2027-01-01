<?php

/**
 * HTTP request helpers (Phase II F-137, slice S1-A).
 * Small stdlib wrappers so core/module code never reads superglobals directly.
 */

declare(strict_types=1);

/** Uppercase HTTP method of the current request. */
function request_method(): string
{
    return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

/** Single request header value (empty string when absent). */
function request_header(string $name): string
{
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    if (isset($_SERVER[$key])) {
        return (string)$_SERVER[$key];
    }
    if (strtoupper($name) === 'CONTENT-TYPE') {
        return (string)($_SERVER['CONTENT_TYPE'] ?? '');
    }
    return '';
}

/** Does the client prefer a JSON response (Accept or Content-Type)? */
function request_is_json(): bool
{
    $accept = strtolower(request_header('Accept'));
    $ctype = strtolower(request_header('Content-Type'));
    return str_contains($accept, 'application/json')
        || str_contains($ctype, 'application/json');
}
