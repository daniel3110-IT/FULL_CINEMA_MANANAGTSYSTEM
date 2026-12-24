<?php
/**
 * Child probe for api_bruteforce_test.php (Rev. 46, K-2).
 *
 * Simulates ONE API request in its own PHP process (app/api/index.php exits
 * after each response) and prints the resulting HTTP status + JSON body:
 *   php dev_and_test/tests/api_probe.php <endpoint> <token> <ip>
 * Output format (two lines):
 *   STATUS=<code>
 *   <json body>
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(2);
}

$endpoint = (string)($argv[1] ?? 'health');
$token    = (string)($argv[2] ?? '');
$ip       = (string)($argv[3] ?? '127.0.0.1');

ob_start();
register_shutdown_function(static function (): void {
    $body = (string)ob_get_contents();
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    fwrite(STDOUT, 'STATUS=' . (int)http_response_code() . "\n" . $body . "\n");
});

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR']    = $ip;
$_GET['endpunkt']          = $endpoint;
// Rev. 52 (S-03): token only via the X-API-Token header (no query token anymore).
$_SERVER['HTTP_X_API_TOKEN'] = $token;

require dirname(__DIR__, 2) . '/app/api/index.php';
