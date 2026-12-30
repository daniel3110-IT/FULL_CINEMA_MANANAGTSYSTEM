<?php

/**
 * CLI: Massive seed engine (Rev. 71, SPEC_massive_seed_data_engine.md).
 *
 * Usage:
 *   php dev_and_test/tes_seed/seed_massive.php --target=5000
 *   php dev_and_test/tes_seed/seed_massive.php --target=8000 --dry-run
 *   php dev_and_test/tes_seed/seed_massive.php --reset --target=5000
 *   php dev_and_test/tes_seed/seed_massive.php --only=customers,staff
 *
 * Fixed ID bands (never collide with existing test data):
 *   customers 50000–79999 · staff 80000–84999 · catalog 90000+
 * Deterministic PRNG (mt_srand(71)); chunked inserts (≤500 rows per batch).
 * Idempotent: INSERT IGNORE on fixed IDs — a re-run without --reset adds
 * nothing; --reset wipes only the own bands and reseeds.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/tes_seed/seed_massive.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/auth.php';

require_once __DIR__ . '/seed_massive/customers.php';
require_once __DIR__ . '/seed_massive/staff.php';
require_once __DIR__ . '/seed_massive/catalog.php';
require_once __DIR__ . '/seed_massive/concessions_erp.php';

// --- flags -------------------------------------------------------------------
$target = 5000;
$dryRun = false;
$reset = false;
$only = [];
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--target=')) {
        $target = max(5000, min(8000, (int)substr($arg, 9)));
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    } elseif ($arg === '--reset') {
        $reset = true;
    } elseif (str_starts_with($arg, '--only=')) {
        $only = array_values(array_filter(explode(',', substr($arg, 7))));
    }
}

mt_srand(71);
$pdo = pdo();

$module = $only !== [] ? $only : ['customers', 'staff', 'catalog', 'concessions', 'erp'];

echo '[seed_massive] target=' . $target
    . ' modules=' . implode(',', $module)
    . ' dry-run=' . ($dryRun ? 'yes' : 'no')
    . ' reset=' . ($reset ? 'yes' : 'no') . "\n";

/**
 * Wipe ONLY the seed engine's own fixed ID bands (explicit --reset path).
 */
function seed_massive_reset(PDO $pdo, int $target): void
{
    $maxCustomer = 50000 + $target - 1;
    $stmts = [
        'DELETE FROM reservations WHERE member_id BETWEEN 50000 AND ' . $maxCustomer,
        'DELETE FROM members WHERE member_id BETWEEN 50000 AND ' . $maxCustomer,
        'DELETE FROM member_roles WHERE member_id BETWEEN 80000 AND 84999',
        'DELETE FROM members WHERE member_id BETWEEN 80000 AND 84999',
        'DELETE FROM films WHERE film_id BETWEEN 90000 AND 90017',
    ];
    foreach ($stmts as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            echo '[seed_massive] reset skipped: ' . $e->getMessage() . "\n";
        }
    }
    echo '[seed_massive] bands reset (customers 50000–' . $maxCustomer . ', staff 80000–84999)' . "\n";
}

if ($reset && !$dryRun) {
    seed_massive_reset($pdo, $target);
}

$started = microtime(true);
$counts = [];
if (in_array('customers', $module, true)) {
    $counts['customers'] = seed_massive_customers($pdo, $target, $dryRun);
}
if (in_array('staff', $module, true)) {
    $counts['staff'] = seed_massive_staff($pdo, $dryRun);
}
if (in_array('catalog', $module, true) || in_array('erp', $module, true)) {
    $counts['catalog'] = seed_massive_catalog($pdo, $dryRun);
}
if (in_array('concessions', $module, true) || in_array('erp', $module, true)) {
    $counts['concessions'] = seed_massive_concessions_erp($pdo, $dryRun);
}

$secs = number_format(microtime(true) - $started, 1);
foreach ($counts as $name => $n) {
    echo "[seed_massive] $name: $n rows\n";
}
echo '[seed_massive] done in ' . $secs . "s\n";
