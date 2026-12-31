<?php

/**
 * Rev. 121 (F-036): Gastronomy Dev/Test simulation runner.
 *
 * Integrates the Gastronomie Management simulation scenarios into the EXISTING
 * dev_and_test/simulations framework as a plain PHP CLI script — no new Docker
 * container, no background service, no network calls (AGENTS.md §2e).
 *
 * Scenarios (see gastro_sim_scenarios.json):
 *   1 table_lifecycle      — table reservations, walk-ins, occupancy states,
 *                            bill-ready triggers + linked KDS orders
 *   2 kds_orders           — incoming KDS orders (new/preparing/ready/bumped),
 *                            rush flagging + bar preorder pickups
 *   3 inventory_depletion  — recipe lines, stock rows, simulated consumption
 *                            triggering low-stock / critical thresholds
 *
 * Usage (from the repo root):
 *   php dev_and_test/simulations/gastro_sim_runner.php --scenario=table_lifecycle --count=6
 *   php dev_and_test/simulations/gastro_sim_runner.php --scenario=kds_orders --count=8
 *   php dev_and_test/simulations/gastro_sim_runner.php --scenario=inventory_depletion --count=6
 *   php dev_and_test/simulations/gastro_sim_runner.php --all
 *
 * Dev/Test only: the environment guard below blocks production/staging/unset-
 * unknown environments. All DB writes are DML via pdo()->prepare().
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/simulations/gastro_sim_runner.php\n");
}

// --- Strict Dev/Test-only environment guard (AGENTS.md §2e) ----------------
$simEnv = strtolower(trim((string)(
    getenv('APP_ENV') ?: getenv('KINO_ENV') ?: getenv('CINEHAUS_ENV') ?: ''
)));
$simAllowedEnv = ['', 'dev', 'development', 'test', 'testing', 'local', 'docker-dev', 'quickdev'];
if (!in_array($simEnv, $simAllowedEnv, true)) {
    fwrite(STDERR, "[gastro-sim] Refusing to run: environment '" . $simEnv
        . "' is not a Dev/Test environment (APP_ENV=dev|test required).\n");
    exit(2);
}

require __DIR__ . '/../../app/db.php';

$simConfigFile = __DIR__ . '/gastro_sim_scenarios.json';
$simConfig = is_file($simConfigFile)
    ? json_decode((string)file_get_contents($simConfigFile), true)
    : null;
if (!is_array($simConfig)) {
    $simConfig = [];
}
$simMarkerEmail = (string)($simConfig['marker_email'] ?? 'sim-gastro@cinehaus.local');

// --- CLI options ------------------------------------------------------------
$simScenario = '';
$simCount = 0;
$simAll = false;
foreach (array_slice($argv, 1) as $simArg) {
    if ($simArg === '--all') {
        $simAll = true;
    } elseif ($simArg === '--help' || $simArg === '-h') {
        echo "Usage: php gastro_sim_runner.php --scenario=<table_lifecycle|kds_orders|inventory_depletion>|--all [--count=N]\n";
        exit(0);
    } elseif (str_starts_with($simArg, '--scenario=')) {
        $simScenario = substr($simArg, 11);
    } elseif (str_starts_with($simArg, '--count=')) {
        $simCount = max(1, (int)substr($simArg, 8));
    }
}

require_once __DIR__ . '/gastro_sim_lib.php';
require_once __DIR__ . '/gastro_sim_scenarios.php';

// --- Main dispatch -----------------------------------------------------------
$simScenarioCfg = (array)($simConfig['scenarios'] ?? []);
$simRun = static function (string $name) use ($simCount, $simScenarioCfg, $simMarkerEmail): void {
    $cfg = (array)($simScenarioCfg[$name] ?? []);
    $cnt = $simCount > 0 ? $simCount : max(1, (int)($cfg['count'] ?? 5));
    if ($name === 'table_lifecycle') {
        sim_scenario_table_lifecycle($cnt, $cfg, $simMarkerEmail);
    } elseif ($name === 'kds_orders') {
        sim_scenario_kds_orders($cnt, $cfg, $simMarkerEmail);
    } elseif ($name === 'inventory_depletion') {
        sim_scenario_inventory_depletion($cnt, $cfg, $simMarkerEmail);
    }
};
$simAllScenarios = ['table_lifecycle', 'kds_orders', 'inventory_depletion'];
if ($simAll) {
    foreach ($simAllScenarios as $simName) {
        $simRun($simName);
    }
    exit(0);
}
if ($simScenario === '' || !in_array($simScenario, $simAllScenarios, true)) {
    fwrite(STDERR, "Unknown or missing --scenario. Use --help for usage.\n");
    exit(1);
}
$simRun($simScenario);
