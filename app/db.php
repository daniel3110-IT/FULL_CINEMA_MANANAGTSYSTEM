<?php

/**
 * Database connection (singleton, PDO) + shared helpers.
 *
 * The connection is built on PDO (mysql DSN, ERRMODE_EXCEPTION, utf8mb4).
 * Since G3-01 (Rev. 45) the whole codebase uses `pdo()` directly with prepared
 * statements (`pdo()->prepare(...)->execute([...])`, `PDO::FETCH_ASSOC`,
 * `fetchAll()`, `lastInsertId()`, `rowCount()`); the former mysqli
 * compatibility shim was removed.
 * Recommended pattern: see app/cli/backup.php.
 */

declare(strict_types=1);

/** Single PDO connection for the entire request. */
function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $config = require __DIR__ . '/config.php';
        $db = $config['db'];
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $db['host'], $db['name']);
        try {
            $pdo = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Rev. P2 (Q-5): echte serverseitige Prepares (kein Emulate).
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // Details only to the server log, never to the visitor.
            error_log('CINEHAUS DB-Verbindungsfehler: ' . $e->getMessage());
            if (PHP_SAPI !== 'cli') {
                http_response_code(500);
            }
            exit('Der Service ist derzeit nicht verfügbar. Bitte später erneut versuchen.');
        }
    }
    return $pdo;
}

/**
 * HTML escaping for ALL dynamic output (XSS protection).
 * Verwendung: echo e($row['title']);
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Create/return the CSRF token for the current session. */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Verify the CSRF token of a form POST; abort on failure. */
function csrf_verify(?string $token): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        exit('Ungültige Formularübersicht (CSRF). Bitte Seite neu laden und erneut versuchen.');
    }
}

/** Build a page URL: seite('reservation', ['film' => 3]) */
function seite(string $name, array $params = []): string
{
    $params = array_merge(['seite' => $name], $params);
    return 'index.php?' . http_build_query($params);
}

/**
 * Centrally managed configuration value (table Konfiguration, admin-editable).
 * e.g. konfiguration('paar_zuschlag') → 4.0
 */
function konfiguration(string $schluessel, string $default = '0'): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $abfrage = pdo()->query('SELECT key_name, value FROM configurations');
            foreach ($abfrage->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
                $cache[(string)$zeile['key_name']] = (string)$zeile['value'];
            }
        } catch (PDOException) {
            // Table not created yet (fresh instance) → use defaults.
        }
    }
    return $cache[$schluessel] ?? $default;
}

/**
 * Hall colour coding (Rev. 11.1, A3/design_analysis D4): maps German hall
 * colour names to hex values. Unknown names → neutral grey tone.
 */
function saal_farbe(string $name): string
{
    $farben = [
        'rot' => '#d32f2f', 'blau' => '#1976d2', 'grün' => '#388e3c', 'gruen' => '#388e3c',
        'gelb' => '#fbc02d', 'orange' => '#f57c00', 'türkis' => '#00acc1', 'turkis' => '#00acc1',
        'violett' => '#7b1fa2', 'gold' => '#b8860b', 'platin' => '#9e9e9e',
        'schwarz' => '#212121', 'weiss' => '#e0e0e0', 'weiß' => '#e0e0e0',
    ];
    $schluessel = mb_strtolower(trim($name));
    foreach ($farben as $nameTeil => $hex) {
        if (str_contains($schluessel, $nameTeil)) {
            return $hex;
        }
    }
    return '#757575';
}

/** Colour dot + hall name as a chip (self-contained, for program/combo/seats header). */
function saal_farbchip(string $name): string
{
    return '<span class="ch-saal-chip" style="display:inline-flex;align-items:center;gap:0.35em;">'
         . '<span aria-hidden="true" style="width:0.7em;height:0.7em;border-radius:50%;'
         . 'display:inline-block;background:' . e(saal_farbe($name)) . ';"></span>'
         . e($name) . '</span>';
}

/**
 * Inline icon from the generated sprite (Phase U4, assets/img/icons/sprite.svg).
 * Decorative -> aria-hidden; colour inherits via currentColor, size via .ch-icon (em).
 * Usage: <?= icon('film') ?> Programme
 */
function icon(string $name): string
{
    return '<svg class="ch-icon" aria-hidden="true" focusable="false">'
         . '<use href="assets/img/icons/sprite.svg#icon-' . htmlspecialchars($name, ENT_QUOTES) . '"></use>'
         . '</svg>';
}
