<?php
/**
 * Rev. 85 seed orchestrator (max-size deterministic Dev/Test data).
 * Usage: php dev_and_test/tes_seed/seed_rev85.php [--only=a,b] [--reset] [--dry-run]
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only: php dev_and_test/tes_seed/seed_rev85.php\\n"); }
require __DIR__ . '/../../app/db.php';
try {
    pdo()->prepare('SELECT 1')->execute();
} catch (Throwable $t) {
    fwrite(STDERR, 'DB: ' . $t->getMessage() . "\n");
    exit(1);
}
$only = []; $reset = false; $dry = false;
foreach (array_slice($argv ?? [], 1) as $a) {
    if (str_starts_with($a, '--only=')) { $only = array_map('trim', explode(',', substr($a, 7))); }
    if ($a === '--reset') { $reset = true; }
    if ($a === '--dry-run') { $dry = true; }
}
putenv('REV85_RESET=' . ($reset ? '1' : '0'));
putenv('REV85_DRY=' . ($dry ? '1' : '0'));
$mods = ['ldap_staff.php', 'customers_orgs.php', 'fnb_catalog.php', 'fanshop.php',
         'movies_imdb.php', 'news_events.php', 'hall_tech.php'];
$fail = 0;
foreach ($mods as $m) {
    $key = basename($m, '.php');
    if ($only !== [] && !in_array($key, $only, true)) { continue; }
    $path = __DIR__ . '/seed_rev85/' . $m;
    if (!is_file($path)) { echo "skip $m (missing)\\n"; continue; }
    echo "\\n=== seed_rev85/$m ===\\n";
    $lines = []; $code = 0;
    exec(PHP_BINARY . ' ' . escapeshellarg($path) . ' 2>&1', $lines, $code);
    echo implode("\\n", $lines) . "\\n";
    if ($code !== 0) { $fail++; fwrite(STDERR, "$m failed (exit $code)\\n"); break; }
}
echo "\\n--- seed_rev85 done (fail=$fail) ---\\n";
exit($fail > 0 ? 1 : 0);
