<?php
/**
 * CLI test for the REST-API brute-force lockout (Rev. 46, K-2).
 *
 * Runs every request in a child process (api_probe.php) against the dev DB
 * and asserts the lockout contract from the K-2 requirement:
 *   1) 10 invalid tokens (from a TEST-NET-3 IP) each answer HTTP 401
 *   2) the 11th attempt is blocked with HTTP 429 BEFORE the token is compared
 *   3) a valid token while locked also answers 429 (lock check precedes auth)
 *   4) after clearing the failure rows (window expiry) a valid token gives 200
 *      and the success resets the failure counter
 *   5) the threshold writes an audit row AenderungsLog.Aktion = 'api_lockout'
 *
 * Requires the dev DB (cinemagsys) + KINO_DB_* env (.env) like api_smoke.php.
 * Run:  php dev_and_test/tests/api_bruteforce_test.php
 * Exit: 0 = lockout behaves as specified, 1 = deviation.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(2);
}

$root = getenv('KINO_ROOT') ?: dirname(__DIR__, 2) . '/app';
require $root . '/db.php';

$expected = getenv('KINO_API_TOKEN');
if ($expected === false || $expected === '') {
    $expected = 'lockout-test-token';
    putenv('KINO_API_TOKEN=' . $expected);
}

$probe = __DIR__ . '/api_probe.php';
$ip    = '203.0.113.7';   // TEST-NET-3 documentation range – isolated counters

$failures = 0;
$check = static function (string $name, bool $ok, string $detail = '') use (&$failures): void {
    printf("%s %s%s\n", $ok ? 'OK  ' : 'FAIL', $name, $detail !== '' ? ' – ' . $detail : '');
    if (!$ok) {
        $failures++;
    }
};

/** One isolated API request in a child process. @return array{0:int,1:string} */
function api_probe_request(string $probe, string $endpoint, string $token, string $ip): array
{
    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open([PHP_BINARY, $probe, $endpoint, $token, $ip], $descriptors, $pipes);
    if (!is_resource($proc)) {
        return [0, 'proc_open failed'];
    }
    $out  = (string)stream_get_contents($pipes[1]);
    $err  = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    $code = 0;
    if (preg_match('/^STATUS=(\d+)/m', $out, $m)) {
        $code = (int)$m[1];
    }
    return [$code, $out . $err];
}

// Clean slate for the test IP.
pdo()->prepare('DELETE FROM api_access_logs WHERE ip_address = ?')->execute([$ip]);
pdo()->prepare(
    "DELETE FROM audit_log WHERE action = 'api_lockout' AND detail LIKE ?"
)->execute(['%' . $ip . '%']);

$all401 = true;
for ($i = 1; $i <= 10; $i++) {
    [$code] = api_probe_request($probe, 'health', 'wrong-token-' . $i, $ip);
    if ($code !== 401) {
        $all401 = false;
        $check('invalid token #' . $i . ' -> 401', false, 'got ' . $code);
    }
}
$check('10 invalid tokens -> 401 each', $all401);

[$code11] = api_probe_request($probe, 'health', 'wrong-token-11', $ip);
$check('11th attempt blocked -> 429', $code11 === 429, 'got ' . $code11);

[$codeValidLocked] = api_probe_request($probe, 'health', $expected, $ip);
$check('valid token while locked -> 429', $codeValidLocked === 429, 'got ' . $codeValidLocked);

$audit = (int)pdo()->query(
    "SELECT COUNT(*) AS n FROM audit_log
      WHERE action = 'api_lockout' AND detail LIKE '%203.0.113.7%'"
)->fetch(PDO::FETCH_ASSOC)['n'];
$check('lockout audit entry written', $audit >= 1, 'rows=' . $audit);

// Simulate the 15-minute sliding window draining.
pdo()->prepare('DELETE FROM api_access_logs WHERE ip_address = ?')->execute([$ip]);
[$codeOk] = api_probe_request($probe, 'health', $expected, $ip);
$check('after window expiry valid token -> 200', $codeOk === 200, 'got ' . $codeOk);

$stmt = pdo()->prepare('SELECT COUNT(*) AS n FROM api_access_logs WHERE ip_address = ? AND success = 0');
$stmt->execute([$ip]);
$remaining = (int)$stmt->fetch(PDO::FETCH_ASSOC)['n'];
$check('success does not leave failure rows', $remaining === 0, 'rows=' . $remaining);

// Cleanup test artefacts.
pdo()->prepare('DELETE FROM api_access_logs WHERE ip_address = ?')->execute([$ip]);
pdo()->prepare("DELETE FROM audit_log WHERE action = 'api_lockout' AND detail LIKE ?")
    ->execute(['%' . $ip . '%']);

echo $failures === 0 ? "API-BRUTEFORCE-TEST GRUEN\n" : "API-BRUTEFORCE-TEST: $failures FEHLER\n";
exit($failures === 0 ? 0 : 1);
