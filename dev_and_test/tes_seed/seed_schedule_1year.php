<?php

/**
 * CLI: 1-year all-auditorium screening schedule generator (Rev. 97).
 *
 * Call:  php dev_and_test/tes_seed/seed_schedule_1year.php [--tage=365] [--dry-run]
 *
 * Generates 365 days forward across all halls, mixing active + archive films
 * with realistic daily showtimes (matinee → evening) and zero overlap per hall.
 * Idempotent: hall/date combinations that already have screenings are skipped.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/tes_seed/seed_schedule_1year.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/schedule_generator.php';

try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB connection failed: ' . $t->getMessage() . "\n");
    exit(1);
}

$optionen = ['tage' => 365, 'trocken' => false, 'ab_datum' => date('Y-m-d')];
foreach (array_slice($argv ?? [], 1) as $arg) {
    if ($arg === '--dry-run') {
        $optionen['trocken'] = true;
    } elseif (str_starts_with($arg, '--tage=')) {
        $optionen['tage'] = max(1, (int)substr($arg, 7));
    } elseif (str_starts_with($arg, '--ab=')) {
        $optionen['ab_datum'] = substr($arg, 5);
    }
}

$stats = schedule_1year_generieren($optionen);
printf(
    "Schedule seed complete: %d days, %d halls, %d screenings %s, %d hall-days skipped.%s\n",
    $stats['tage'],
    $stats['hallen'],
    $stats['angelegt'],
    $stats['trocken'] ? 'would be created (dry-run)' : 'created',
    $stats['uebersprungen'],
    $stats['trocken'] ? ' [DRY RUN – nothing written]' : ''
);
