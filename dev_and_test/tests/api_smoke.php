<?php
/**
 * CLI-Smoke für die REST-API (Rev. 15): simuliert einen GET-Request gegen
 * app/api/index.php – Aufruf eines Endpunkts pro Prozess (api_out exitet):
 *   php dev_and_test/tests/api_smoke.php saele
 *   php dev_and_test/tests/api_smoke.php film?id=11
 * Erwartung: JSON-Antwort auf STDOUT; Exit-Code 0 bei HTTP 200.
 * Rev. 46 (K-2): Brute-Force-Lockout-Testfall siehe api_bruteforce_test.php
 * (10 ungültige Tokens → 401, 11. Versuch → 429, Erfolg setzt Zähler zurück).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Nur CLI.\n");
}

$endpunkt = (string)($argv[1] ?? 'health');

// Token simulieren (Env-Variable, deren Name per Konfiguration api_token_env).
putenv('KINO_API_TOKEN=_testtoken');
$erwarteterToken = '_testtoken';

// GET-Request simulieren (Argument z. B. "health" oder "film&id=11").
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR']    = '127.0.0.1';
$arg = str_replace('?', '&', $endpunkt);
parse_str(str_contains($arg, '=') ? 'endpunkt=' . $arg : $arg, $_GET);
if (!isset($_GET['endpunkt']) || $_GET['endpunkt'] === '') {
    $_GET['endpunkt'] = $endpunkt;
}
// Token simuliert per Header X-API-Token (Rev. 52 / S-03: kein Query-Token mehr).
$_SERVER['HTTP_X_API_TOKEN'] = $erwarteterToken;

chdir(dirname(__DIR__, 2) . '/app');
require dirname(__DIR__, 2) . '/app/api/index.php';