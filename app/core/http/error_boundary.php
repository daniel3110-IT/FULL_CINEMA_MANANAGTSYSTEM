<?php

/**
 * Error boundary + correlation id (Phase II S1-007, F-143).
 * One stable correlation id per request; the id is logged and rendered so a
 * failed page can be correlated with the server log without leaking details.
 */

declare(strict_types=1);

/** Correlation id of the current request (X-Correlation-Id or generated). */
function correlation_id(): string
{
    static $id = null;
    if ($id === null) {
        $vorhanden = (string)($_SERVER['HTTP_X_CORRELATION_ID'] ?? '');
        $id = preg_match('/^[A-Za-z0-9._-]{8,64}$/', $vorhanden) === 1
            ? $vorhanden
            : bin2hex(random_bytes(8));
    }
    return $id;
}

/** Render a minimal error page with correlation id (never leaks internals). */
function error_boundary_render(Throwable $e, string $kontext = 'web'): void
{
    $cid = correlation_id();
    error_log('[correlation ' . $cid . '] ' . $kontext . ': ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('X-Correlation-Id: ' . $cid);
    }
    if (PHP_SAPI === 'cli') {
        return;
    }
    $titel = function_exists('__t')
        ? __t('Etwas ist schiefgelaufen', 'Something went wrong')
        : 'Something went wrong';
    echo '<main class="ch-container ch-stack"><h1 class="ch-title">'
        . htmlspecialchars($titel, ENT_QUOTES, 'UTF-8') . '</h1>'
        . '<p class="ch-muted">Correlation ID: <code>'
        . htmlspecialchars($cid, ENT_QUOTES, 'UTF-8') . '</code></p>'
        . '<p><a class="ch-btn ch-btn--primary" href="">'
        . (function_exists('__t') ? htmlspecialchars(__t('Erneut versuchen', 'Retry'), ENT_QUOTES, 'UTF-8') : 'Retry')
        . '</a></p></main>';
}
