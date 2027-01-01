<?php

/**
 * Database connection (singleton, PDO) + shared helpers.
 *
 * The connection is built on PDO (mysql DSN, ERRMODE_EXCEPTION, utf8mb4).
 * Since G3-01 (Rev. 45) the whole codebase uses `pdo()` directly with prepared
 * statements (`pdo()->prepare(...)->execute([...])`, `PDO::FETCH_ASSOC`,
 * `fetchAll()`, `lastInsertId()`, `rowCount()`); the former mysqli
 * compatibility shim was removed.
 * Recommended pattern: see dev_and_test/tes_seed/backup.php.
 */

declare(strict_types=1);

/** Single PDO connection for the entire request. */
function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $config = require dirname(__DIR__) . '/config.php';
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

/** Hidden CSRF form field for POST forms (HTML-safe; pairs with csrf_verify()). */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Verify the CSRF token of a form POST; abort on failure. */
function csrf_verify(?string $token): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $expected = (string)($_SESSION['csrf_token'] ?? '');
    if ($expected === '' || !is_string($token) || $token === '' || !hash_equals($expected, $token)) {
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
    $wert = $cache[$schluessel] ?? $default;
    // Rev. 113 (2026-12-29): read-time migration for the cinema address
    // relocation — legacy seed values from pre-relocation DBs are mapped to
    // the new address (Altenhöferallee, 60438 Frankfurt-Nord-West).
    return konfiguration_adresse_aktuell($schluessel, $wert);
}

/**
 * Rev. 113: map legacy cinema-address seed values to the relocated site.
 *
 * Databases seeded before the relocation still hold the old address rows
 * (Kinoweg/Kinogasse 1, Nidderau/Innenstadt) because INSERT IGNORE never
 * overwrites existing rows. Every exact legacy SEED value is answered with
 * the new address; any custom admin value passes through unchanged. The
 * persistent fix stays database/migrations/rev113_address_altenhoeferallee.sql
 * (or saving the field once in Admin → System, which writes the new value).
 */
function konfiguration_adresse_aktuell(string $schluessel, string $wert): string
{
    $alt = [
        'firma_strasse' => [
            'Kinoweg 1'   => 'Altenhöferallee',
            'Kinogasse 1' => 'Altenhöferallee',
        ],
        'firma_ort' => [
            '61194 Nidderau'          => '60438 Frankfurt-Nord-West',
            '60311 Frankfurt am Main' => '60438 Frankfurt-Nord-West',
        ],
        'standort_info_text' => [
            'CINEHAUS Neubau im Gewerbegebiet zwischen Frankfurt am Main und Bad Homburg – '
                . 'nicht in der Innenstadt, dafür kostenloser Kundenparkplatz direkt vor dem Haus.'
                => 'CINEHAUS Frankfurt – Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).',
            'CINEHAUS Frankfurt – Kinogasse 1, 60311 Frankfurt am Main (Innenstadt). RMV S-/U-Bahn '
                . '≤ 3 Gehminuten, 8 ZOB-Busbuchten, Taxi & Kiss & Ride, Besucher-Parkhaus L1–L5 '
                . '(680 Plätze) + Tiefgarage V-UG1/V-UG2 (240 Plätze).'
                => 'CINEHAUS Frankfurt – Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).',
        ],
    ];
    $karte = $alt[$schluessel] ?? null;
    if ($karte === null) {
        return $wert;
    }
    return $karte[trim($wert)] ?? $wert;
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
 * Rev. 116: the sprite URL carries ?v=filemtime — app/.htaccess serves SVGs with a
 * 7-day Cache-Control, so the unversioned sprite kept stale icons in the browser
 * (menu, submenu and category icons stayed empty after the sprite was extended).
 */
function icon(string $name): string
{
    static $spriteVersion = null;
    if ($spriteVersion === null) {
        $spriteVersion = (int)(@filemtime(__DIR__ . '/../assets/img/icons/sprite.svg') ?: 1);
    }
    return '<svg class="ch-icon" aria-hidden="true" focusable="false">'
         . '<use href="assets/img/icons/sprite.svg?v=' . $spriteVersion . '#icon-'
         . htmlspecialchars($name, ENT_QUOTES) . '"></use>'
         . '</svg>';
}
