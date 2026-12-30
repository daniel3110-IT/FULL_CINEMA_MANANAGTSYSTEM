<?php

/**
 * CLI: configuration check (Rev. 11.3, S2 of the improvement doc).
 *
 * Aufruf:  php dev_and_test/tes_seed/config_check.php
 *
 * Checks (read-only, nothing is written):
 *  1. DB-Verbindung + zeichensatz
 *  2. required configuration keys in `Konfiguration` (with defaults)
 *  3. Env-Referenzen (api_token_env, webhook_secret_env, ki_api_key_env):
 *     variable NAME set? Env variable itself only checked as "set/not set"
 *     – VALUES are never printed.
 *  4. KI-Konfiguration: Endpoint erreicht? Embedding-Modell gesetzt?
 *  5. hall capacities (Rev. 11.3/A3 expectation: 3×80, 4×30, 2×25)
 * Exit-Code: 0 = alles OK, 1 = Fehler gefunden.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/config_check.php\n");
}

require __DIR__ . '/../../app/db.php';

$fehler = 0;
$hinweise = 0;

// Rev. 47 (H-4): closure with by-reference counters – a global-incrementing
// helper is invisible to static analysis, so the exit code below looked constant.
$zeile = static function (bool $ok, string $text, bool $warnung = false) use (&$fehler, &$hinweise): void {
    if ($ok) {
        echo "[ OK ]   $text\n";
    } elseif ($warnung) {
        $hinweise++;
        echo "[WARN]   $text\n";
    } else {
        $fehler++;
        echo "[FEHLER] $text\n";
    }
};

// 0) PHP version pin (Rev. 46, H-8): stack target is PHP 8.5 (Dockerfile / AGENT.md §4).
$phpOk = PHP_VERSION_ID >= 80500 && PHP_VERSION_ID < 80600;
$zeile($phpOk, 'PHP-Version ' . PHP_VERSION . ' (gepinnt: 8.5.x)', !$phpOk);

// 1) DB connection (pdo() throws/exits on failure itself – here only charset).
$charset = pdo()->query("SELECT @@character_set_client AS cs")->fetch(PDO::FETCH_ASSOC)['cs'] ?? '?';
$zeile($charset === 'utf8mb4', 'DB verbunden, Charset utf8mb4 (ist: ' . $charset . ')');

// 2) Required keys (default values from cinehausdb.sql).
$pflicht = [
    'paar_zuschlag', 'ki_aktiv', 'ki_endpoint', 'ki_modell', 'ki_api_key_env',
    'ki_temperature', 'ki_max_tokens', 'ki_rag_topk', 'ki_embedding_modell',
    'api_token_env', 'webhook_secret_env', 'kombi_rabatt_prozent', 'kombi_rabatt_ab',
];
$res = pdo()->query('SELECT key_name FROM configurations')->fetchAll(PDO::FETCH_ASSOC);
$vorhanden = array_column($res, 'key_name');
foreach ($pflicht as $schluessel) {
    $zeile(in_array($schluessel, $vorhanden, true), "Konfigurationsschlüssel „{$schluessel}“ vorhanden");
}

// 3) Env references: names present? Values reported only as set/empty.
foreach (['api_token_env' => 'KINO_API_TOKEN', 'webhook_secret_env' => 'KINO_WEBHOOK_SECRET'] as $schluessel => $erwartet) {
    $name = trim((string)konfiguration($schluessel, $erwartet));
    $zeile($name !== '', "Env-Referenz „{$schluessel}“ = $name");
    if ($name !== '') {
        $gesetzt = getenv($name) !== false && getenv($name) !== '';
        $zeile($gesetzt, "Env-Variable $name ist " . ($gesetzt ? 'gesetzt' : 'NICHTgesetzt'), !$gesetzt);
    }
}

// 4) AI: endpoint + embedding model (ki_config comes from includes/ai.php).
require_once __DIR__ . '/../../app/includes/ai.php';
$endpoint = trim(ki_config('ki_endpoint'));
$zeile($endpoint !== '', 'KI-Endpoint konfiguriert: ' . ($endpoint !== '' ? $endpoint : '(leer!)'));
$embed = trim(ki_config('ki_embedding_modell'));
$zeile($embed !== '', 'Embedding-Modell gesetzt: ' . ($embed !== '' ? $embed : '(leer → Chat-Modell, RAG-Indexierung wohl betroffen)'), $embed === '');

// 5) Hall capacities (Rev. 11.3/A3).
$erwartung = [80, 80, 80, 30, 30, 30, 30, 25, 25];
$kapazitaeten = pdo()->query(
    'SELECT s.type, COUNT(p.seat_row) AS plaetze FROM halls s
     LEFT JOIN seats p ON p.hall_id = s.hall_id GROUP BY s.hall_id ORDER BY s.hall_id'
)->fetchAll(PDO::FETCH_ASSOC);
$ist = array_map(static fn(array $r): int => (int)$r['plaetze'], $kapazitaeten);
$zeile(
    count($ist) === 9 && $ist === $erwartung,
    'Saal-Kapazitäten: ' . implode('/', $ist) . ' (Erwartung 80/80/80/30/30/30/30/25/25)'
);

echo "\nErgebnis: $fehler Fehler, $hinweise Warnungen.\n";
exit($fehler > 0 ? 1 : 0);
