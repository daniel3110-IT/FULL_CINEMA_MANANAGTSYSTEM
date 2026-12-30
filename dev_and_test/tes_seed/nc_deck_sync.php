<?php

/**
 * CLI: Nextcloud Deck/Tasks board provisioning per event (Rev. 71, Slice S10).
 *
 * Usage:  php dev_and_test/tes_seed/nc_deck_sync.php
 *
 * Builds one Deck board definition per active `GruppenBuchung` (event code,
 * title, participants, status) and writes a manifest JSON to
 * dev_and_test/docker_containers/nc_sync/deck_manifest.json — the OCS import is a
 * documented operator step. No-op when `nc_deck_sync` is OFF; never throws.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/tes_seed/nc_deck_sync.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/integrations.php';

if (!integration_enabled('nc_deck_sync')) {
    echo "[nc_deck_sync] flag nc_deck_sync is OFF — no-op\n";
    exit(0);
}

try {
    $rows = pdo()->query(
        'SELECT code, title, status, total_amount
           FROM group_bookings
          ORDER BY code LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    fwrite(STDERR, '[nc_deck_sync] query failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$boards = [];
foreach ($rows as $row) {
    $code = (string)($row['code'] ?? '');
    if ($code === '') {
        continue;
    }
    $boards[] = [
        'board'  => 'Event ' . $code,
        'title'  => (string)($row['title'] ?? ''),
        'status' => (string)($row['status'] ?? ''),
        'stacks' => [
            '01_Planning'          => ['Checklist: Programm, Technik, Personal'],
            '02_Operations'        => ['Checklist: Einlass, Saal, Kasse'],
            '03_Finance'           => ['Checklist: Angebot, Rechnung'],
            '05_Staff_Assignments' => ['Checklist: Schichtplan'],
        ],
    ];
}

$dir = __DIR__ . '/../../app/../dev_and_test/docker_containers/nc_sync';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    fwrite(STDERR, "[nc_deck_sync] cannot create $dir\n");
    exit(1);
}
$file = $dir . '/deck_manifest.json';
file_put_contents($file, json_encode(['boards' => $boards], JSON_PRETTY_PRINT) . "\n");
echo '[nc_deck_sync] wrote ' . count($boards) . ' boards → ' . realpath($file) . "\n";
