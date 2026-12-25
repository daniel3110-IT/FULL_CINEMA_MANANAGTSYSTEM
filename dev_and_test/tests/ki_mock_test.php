<?php

/**
 * KI-Tests ohne echtes Modell (Rev. 45, G6-09 / G8-06).
 *
 * 1) Provider-Mock: ki_chat() / ki_embedding() mit KINO_KI_MOCK=1
 *    (deterministisch, schreibt KiLog-Eintrag mit Modell "mock").
 * 2) Bild-Fallback: ImageBridge::generate() mit comfyui_provider = "none"
 *    → offline SVG-Platzhalter (Datei + Sidecar).
 *
 * Aufruf (im Container, dev_and_test/tests/ per docker cp nach /tmp/tests kopiert):
 *   docker exec -e KINO_ROOT=/var/www/html cinehaus-web php /tmp/tests/ki_mock_test.php
 *
 * Exit: 0 = alles OK, 1 = mindestens ein Fehler.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(2);
}

// Rev. P2 fix: dev_and_test/tests -> zwei Ebenen hoch zum Repo-Root (vorher
// zeigte der Fallback auf dev_and_test/app, das es nicht gibt).
$root = getenv('KINO_ROOT') ?: dirname(__DIR__, 2) . '/app';
require $root . '/db.php';
require $root . '/includes/ai.php';
require $root . '/includes/image_bridge.php';

putenv('KINO_KI_MOCK=1');

$fehler = 0;
$pruefe = static function (string $name, bool $ok, string $detail = '') use (&$fehler): void {
    printf("%s %s%s\n", $ok ? 'OK  ' : 'FAIL', $name, $detail !== '' ? ' – ' . $detail : '');
    if (!$ok) {
        $fehler++;
    }
};

// --- 1) Provider-Mock: Chat -------------------------------------------------
$vorher = (int)pdo()->query('SELECT COUNT(*) AS n FROM ai_logs')->fetch(PDO::FETCH_ASSOC)['n'];
$r = ki_chat(
    [
        ['role' => 'system', 'content' => 'Du bist ein Test-Bot.'],
        ['role' => 'user', 'content' => 'Ping aus dem Mock-Test'],
    ],
    'playground'
);
$pruefe('Mock-Chat liefert Antwort', str_starts_with($r['antwort'], 'MOCK-Antwort: Ping'), $r['antwort']);
$pruefe(
    'Mock-Chat Token-Zähler > 0',
    $r['tokens_in'] > 0 && $r['tokens_out'] > 0,
    $r['tokens_in'] . '/' . $r['tokens_out']
);
$nachher = (int)pdo()->query('SELECT COUNT(*) AS n FROM ai_logs')->fetch(PDO::FETCH_ASSOC)['n'];
$pruefe('Mock-Chat schreibt KiLog', $nachher === $vorher + 1, "$vorher → $nachher");
$letzter = pdo()->query('SELECT model, error_message FROM ai_logs ORDER BY ai_log_id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$pruefe('KiLog: Modell=mock, kein Fehler', $letzter['model'] === 'mock' && $letzter['error_message'] === null);

// --- 2) Provider-Mock: Embedding -------------------------------------------
$v1 = ki_embedding('Cinehaus Test');
$v2 = ki_embedding('Cinehaus Test');
$v3 = ki_embedding('Anderer Text');
$pruefe('Mock-Embedding: 8 Dimensionen', count($v1) === 8, 'count=' . count($v1));
$pruefe('Mock-Embedding deterministisch', $v1 === $v2);
$pruefe('Mock-Embedding unterscheidet Texte', $v1 !== $v3);
$pruefe('Mock-Embedding Werte in [0,1]', min($v1) >= 0.0 && max($v1) <= 1.0);

// --- 3) Bild-Fallback (provider=none) --------------------------------------
$provider = strtolower(trim(konfiguration('comfyui_provider', 'auto')));
if ($provider === 'none') {
    $tmp = sys_get_temp_dir() . '/cinehaus_imgtest_' . getmypid();
    @mkdir($tmp, 0775, true);
    $b = (new ImageBridge())->generate('Testbild', $tmp, 'mocktest');
    $pfad = (string)($b['path'] ?? '');
    $pruefe(
        'Bild-Fallback: ok + provider svg',
        $b['ok'] === true && ($b['provider'] ?? '') === 'svg',
        (string)($b['provider'] ?? '')
    );
    $pruefe(
        'Bild-Fallback: SVG-Datei geschrieben',
        $pfad !== '' && is_file($pfad) && str_ends_with($pfad, '.svg'),
        $pfad
    );
    $pruefe(
        'Bild-Fallback: Datei enthält <svg',
        is_file($pfad) && str_contains((string)file_get_contents($pfad), '<svg')
    );
} else {
    $pruefe('Bild-Fallback', false, "comfyui_provider ist '$provider' (erwartet 'none' für diesen Test)");
}

echo $fehler === 0 ? "KI-TESTS GRÜN\n" : "KI-TESTS: $fehler FEHLER\n";
exit($fehler === 0 ? 0 : 1);
