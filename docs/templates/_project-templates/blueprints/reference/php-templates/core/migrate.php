<?php

/**
 * __PROJECT_NAME__ - forward-only SQL migrations (target: dev_and_test/tes_seed/migrate.php).
 *
 * Replaces the AI_CINEHAUS_Cinemasystem "one big file + guarded ALTERs" approach:
 *  - applies database/migrations/NNNN_<name>.sql in lexical order, each exactly once
 *  - bookkeeping table schema_migrations (filename + sha256 checksum + applied_at)
 *  - refuses to continue when an already applied file was edited (checksum mismatch)
 *  - finally (re)creates the application user with DML-only rights (AI_CINEHAUS_Cinemasystem rule)
 *
 * Runs with privileged credentials:
 *   MIGRATE_DB_USER (default root) / MIGRATE_DB_PASS (default APP_DB_ROOT_PASS)
 * Usage:  php dev_and_test/tes_seed/migrate.php [--status]
 * Note:   MariaDB commits DDL implicitly - keep every migration small and re-runnable
 *         (CREATE TABLE IF NOT EXISTS, INSERT IGNORE).
 * Format: statements end with ";" at the END OF A LINE; full-line "--" comments are ignored.
 *         (Each statement is executed separately so that every error is reported.)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require __DIR__ . '/../src/bootstrap.php';

$dir = APP_ROOT . '/database/migrations';
$user = env('MIGRATE_DB_USER', 'root');
$pass = env('MIGRATE_DB_PASS', env('APP_DB_ROOT_PASS'));

try {
    $db = pdo($user, $pass);
} catch (PDOException $e) {
    fwrite(STDERR, '[migrate] cannot connect as ' . $user . ': ' . $e->getMessage() . "\n");
    exit(1);
}

/**
 * Split a migration file into single statements (";" at line end, "--" comment lines dropped).
 * @return list<string>
 */
function migration_statements(string $sql): array
{
    $lines = preg_split('/\R/', $sql) ?: [];
    $kept = array_filter($lines, static fn(string $line): bool => !str_starts_with(ltrim($line), '--'));
    $parts = preg_split('/;\s*(?:\R|$)/', implode("\n", $kept)) ?: [];
    return array_values(array_filter(array_map('trim', $parts), static fn(string $s): bool => $s !== ''));
}

$db->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        filename   VARCHAR(190) NOT NULL PRIMARY KEY,
        checksum   CHAR(64)     NOT NULL,
        applied_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$applied = [];
foreach ($db->query('SELECT filename, checksum FROM schema_migrations') as $row) {
    $applied[(string)$row['filename']] = (string)$row['checksum'];
}

$files = glob($dir . '/[0-9][0-9][0-9][0-9]_*.sql') ?: [];
sort($files, SORT_STRING);

if (in_array('--status', $argv, true)) {
    foreach ($files as $file) {
        $name = basename($file);
        printf("%-8s %s\n", isset($applied[$name]) ? 'applied' : 'pending', $name);
    }
    exit(0);
}

$count = 0;
foreach ($files as $file) {
    $name = basename($file);
    $sql = (string)file_get_contents($file);
    $sum = hash('sha256', $sql);

    if (isset($applied[$name])) {
        if (!hash_equals($applied[$name], $sum)) {
            fwrite(STDERR, "[migrate] {$name} was modified after it was applied - create a new migration instead.\n");
            exit(1);
        }
        continue;
    }

    try {
        foreach (migration_statements($sql) as $statement) {
            $db->exec($statement);
        }
        $db->prepare('INSERT INTO schema_migrations (filename, checksum) VALUES (?, ?)')->execute([$name, $sum]);
        echo "[migrate] applied {$name}\n";
        $count++;
    } catch (PDOException $e) {
        fwrite(STDERR, "[migrate] FAILED {$name}: " . $e->getMessage() . "\n");
        exit(1);
    }
}

// Application user: DML only (no DDL) - schema changes always go through this script.
$appUser = env('APP_DB_USER');
$appPass = env('APP_DB_PASS');
$dbName  = env('APP_DB_NAME');
if ($appUser !== '' && $appPass !== '' && $dbName !== '' && $appUser !== $user) {
    $identifier = '/^[A-Za-z0-9_]{1,64}$/';
    if (preg_match($identifier, $appUser) !== 1 || preg_match($identifier, $dbName) !== 1) {
        fwrite(STDERR, "[migrate] APP_DB_USER / APP_DB_NAME must match [A-Za-z0-9_].\n");
        exit(1);
    }
    $quotedPass = $db->quote($appPass);
    $db->exec("CREATE USER IF NOT EXISTS '{$appUser}'@'%' IDENTIFIED BY {$quotedPass}");
    $db->exec("ALTER USER '{$appUser}'@'%' IDENTIFIED BY {$quotedPass}");
    $db->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `{$dbName}`.* TO '{$appUser}'@'%'");
    echo "[migrate] ensured DML-only user {$appUser}\n";
}

echo "[migrate] done ({$count} new migration(s)).\n";
exit(0);
