<?php

/**
 * __PROJECT_NAME__ - application bootstrap (target: app/src/bootstrap.php).
 *
 * Consolidates the proven AI_CINEHAUS_Cinemasystem patterns from config.php, db.php and auth.php:
 *  - .env loader without a library; real environment variables always win
 *  - one PDO connection per request (native prepares, exceptions, utf8mb4) - NO mysqli shim
 *  - hardened session, CSRF token, HTML escaping, settings cache, audit log
 *
 * Security headers are intentionally NOT sent here - the vhost owns them (single source).
 */

declare(strict_types=1);

const APP_ROOT = __DIR__ . '/../..';

/** Load KEY=VALUE pairs from <project>/.env into getenv() unless already set. */
function env_load(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

/** Typed environment accessor with default. */
function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : (string)$value;
}

env_load(APP_ROOT . '/.env');
date_default_timezone_set(env('APP_TIMEZONE', 'Europe/Berlin'));

/**
 * Single PDO connection per credential set for the whole request.
 * Throws PDOException on failure (logged here); the front controller turns it into a 503 page,
 * so pages that do not need the database (home, static content) keep working.
 */
function pdo(?string $user = null, ?string $pass = null): PDO
{
    static $connections = [];
    $user ??= env('APP_DB_USER');
    $pass ??= env('APP_DB_PASS');
    if (isset($connections[$user])) {
        return $connections[$user];
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        env('APP_DB_HOST', '127.0.0.1'),
        env('APP_DB_PORT', '3306'),
        env('APP_DB_NAME')
    );
    try {
        $connections[$user] = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('[db] connection failed for user ' . $user . ': ' . $e->getMessage());
        throw $e;
    }
    return $connections[$user];
}

/** HTML-escape every dynamic value before output. */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Hardened session (idempotent). */
function session_start_secure(int $idleSeconds = 1800): void
{
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => ($_SERVER['HTTPS'] ?? '') !== '',
    ]);
    session_name(env('APP_SESSION_NAME', 'APPSESS'));
    session_start();
    $last = (int)($_SESSION['last_activity'] ?? 0);
    if ($last > 0 && (time() - $last) > $idleSeconds) {
        session_unset();
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
}

function csrf_token(): string
{
    session_start_secure();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

/** Abort with 400 when the submitted token does not match. */
function csrf_verify(?string $token): void
{
    session_start_secure();
    if (!is_string($token) || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(400);
        exit('Invalid form token. Please reload the page.');
    }
}

/** Admin-editable setting with per-request cache; missing table falls back to defaults. */
function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (pdo()->query('SELECT setting_key, setting_value FROM settings') as $row) {
                $cache[(string)$row['setting_key']] = (string)$row['setting_value'];
            }
        } catch (PDOException) {
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

/** Record a state change; never breaks the calling action. */
function audit(string $action, string $object = '', string $detail = ''): void
{
    try {
        pdo()->prepare('INSERT INTO audit_log (user_id, action, object, detail) VALUES (?, ?, ?, ?)')
            ->execute([$_SESSION['user_id'] ?? null, $action, $object, $detail]);
    } catch (PDOException $e) {
        error_log('[audit] failed: ' . $action . ' / ' . $e->getMessage());
    }
}

/** Build an internal URL: url('home', ['id' => 3]). */
function url(string $page, array $params = []): string
{
    return '/index.php?' . http_build_query(['page' => $page] + $params);
}

/** Discard buffered output, redirect, stop (PRG pattern). */
function redirect(string $location): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $location);
    exit;
}

/** Emit JSON and stop. */
function json_out(int $status, array $payload): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

require_once __DIR__ . '/integrations.php';
