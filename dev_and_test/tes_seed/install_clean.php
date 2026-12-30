<?php

/**
 * CLI: CLEAN base installation (Rev. 70) — production-ready empty state.
 *
 * Mode A of the two-mode initialisation architecture:
 *   - applies the full DDL from app/sql/cinehausdb.sql (idempotent),
 *   - SKIPS all demo/test seed rows (films, halls, screenings, snacks, news,
 *     guestbook, pricing rules, ...),
 *   - keeps only system-level lookup data (configuration defaults, RBAC
 *     roles/permissions, seat classes, loyalty tiers/rewards),
 *   - creates the mandatory initial WEBSITE ADMIN account
 *     (role 'mgmt') from KINO_ADMIN_LOGIN + KINO_ADMIN_PASSWORD (env) or
 *     --login= / --password= CLI options.
 *
 * Mode B (Dev/Test demo data) is NOT this script — use:
 *   php dev_and_test/tes_seed/seed_all.php          (all account/demo seeders)
 *   bash dev_and_test/bin/demo.sh seed (containerised dev stack)
 *
 * Requirements:
 *   - DDL needs a privileged DB account: env KINO_DB_ROOT_USER (default 'root')
 *     and KINO_DB_ROOT_PASS (default empty). The DML-only app user
 *     (cinehaus_app) cannot run DDL by design.
 *   - The app DB user itself is provisioned by app/sql/00_setup_db_and_users.sql.
 *
 * Call:
 *   php dev_and_test/tes_seed/install_clean.php [--login=<email|username>] [--password=<pw>] [--skip-schema]
 *
 * Password policy: minimum 10 characters (Rev. 30.3). argon2id via
 * passwort_hashen() — the password is never stored in plain text.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Command line only: php cli/install_clean.php [--login=..] [--password=..]\n");
}

$cfg = require __DIR__ . '/../../app/config.php';
$dbHost = (string)($cfg['db']['host'] ?? '127.0.0.1');
$dbName = (string)($cfg['db']['name'] ?? 'cinemagsys');

/** @var list<string> $argv */
$argv = $_SERVER['argv'] ?? [];
$login = (string)(getenv('KINO_ADMIN_LOGIN') ?: '');
$password = (string)(getenv('KINO_ADMIN_PASSWORD') ?: '');
$skipSchema = false;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--login=')) {
        $login = substr($arg, 8);
    } elseif (str_starts_with($arg, '--password=')) {
        $password = substr($arg, 11);
    } elseif ($arg === '--skip-schema') {
        $skipSchema = true;
    }
}

$errors = [];
if (trim($login) === '') {
    $errors[] = 'KINO_ADMIN_LOGIN (or --login=) is required (email address or username).';
}
if (strlen($password) < 10) {
    $errors[] = 'KINO_ADMIN_PASSWORD (or --password=) is required, minimum 10 characters.';
}
if ($errors !== []) {
    fwrite(STDERR, "Clean install aborted:\n- " . implode("\n- ", $errors) . "\n");
    exit(1);
}

// Secure the initial admin password hash BEFORE touching the database.
$algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
$hash = password_hash($password, $algo);
if ($hash === false) {
    fwrite(STDERR, "Password hashing failed.\n");
    exit(1);
}

// Privileged connection (DDL) — root by default, overridable via env.
$rootUser = (string)(getenv('KINO_DB_ROOT_USER') ?: 'root');
$rootPass = (string)(getenv('KINO_DB_ROOT_PASS') ?: '');
try {
    $pdo = new PDO(
        "mysql:host={$dbHost};charset=utf8mb4",
        $rootUser,
        $rootPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Throwable $t) {
    fwrite(STDERR, "Privileged DB connection failed ({$rootUser}@{$dbHost}): " . $t->getMessage() . "\n"
        . "Set KINO_DB_ROOT_USER / KINO_DB_ROOT_PASS (the DML app user cannot run DDL).\n");
    exit(1);
}

/** System-level lookup tables kept on a clean install (no demo/test rows). */
const KEEP_SEED_TABLES = [
    'configurations', 'roles', 'role_permissions', 'seat_classes', 'loyalty_tiers', 'loyalty_rewards',
];

/**
 * Split a SQL script into single statements (quote/comment aware).
 * @return list<string>
 */
function sql_split_statements(string $sql): array
{
    $statements = [];
    $buf = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';
        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $buf .= $ch;
            }
            continue;
        }
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }
        if ($inSingle || $inDouble || $inBacktick) {
            $buf .= $ch;
            $quote = $inSingle ? "'" : ($inDouble ? '"' : '`');
            if ($ch === '\\' && $inSingle && $i + 1 < $len) {
                $buf .= $sql[++$i];           // backslash escape inside single quotes
            } elseif ($ch === $quote) {
                if ($next === $quote) {
                    $buf .= $sql[++$i];       // doubled quote escape
                } else {
                    $inSingle = $inDouble = $inBacktick = false;
                }
            }
            continue;
        }
        if ($ch === '-' && $next === '-') {
            $inLineComment = true;
            $i++;
            continue;
        }
        if ($ch === '#') {
            $inLineComment = true;
            continue;
        }
        if ($ch === '/' && $next === '*') {
            $inBlockComment = true;
            $i++;
            continue;
        }
        if ($ch === "'") {
            $inSingle = true;
            $buf .= $ch;
            continue;
        }
        if ($ch === '"') {
            $inDouble = true;
            $buf .= $ch;
            continue;
        }
        if ($ch === '`') {
            $inBacktick = true;
            $buf .= $ch;
            continue;
        }
        if ($ch === ';') {
            $trimmed = trim($buf);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buf = '';
            continue;
        }
        $buf .= $ch;
    }
    $trimmed = trim($buf);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}

/** True when the statement is a demo/test seed INSERT that clean mode must skip. */
function sql_is_demo_seed(string $statement): bool
{
    if (!preg_match('/^(INSERT|REPLACE)\b/i', $statement)) {
        return false;
    }
    if (!preg_match('/^(?:INSERT|REPLACE)\s+(?:IGNORE\s+)?(?:INTO\s+)?`?([A-Za-z0-9_]+)`?/i', $statement, $m)) {
        return false; // unknown form — keep it (safer than dropping config data)
    }
    return !in_array($m[1], KEEP_SEED_TABLES, true);
}

// 1) Schema (DDL + system lookup data, demo seeds filtered out)
if (!$skipSchema) {
    $sqlFile = __DIR__ . '/../../app/sql/cinehausdb.sql';
    $sql = (string)file_get_contents($sqlFile);
    $statements = sql_split_statements($sql);
    $executed = 0;
    $skipped = 0;
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbName}`");
    foreach ($statements as $statement) {
        try {
            if (sql_is_demo_seed($statement)) {
                $skipped++;
                continue;
            }
            $pdo->exec($statement);
            $executed++;
        } catch (Throwable $t) {
            fwrite(STDERR, "Statement failed: " . substr($statement, 0, 160) . "\n  -> "
                . $t->getMessage() . "\n");
            exit(1);
        }
    }
    echo "Schema applied to `{$dbName}`: {$executed} statements executed, "
        . "{$skipped} demo/test seed statements skipped.\n";
} else {
    $pdo->exec("USE `{$dbName}`");
}

// 2) Initial website admin (the ONLY account a clean install creates)
$login = trim($login);
$isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;
try {
    $stmt = $pdo->prepare('SELECT member_id, email, name FROM members WHERE email = ? OR name = ? LIMIT 1');
    $stmt->execute([$login, $login]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing !== false) {
        $pdo->prepare("UPDATE members SET password_hash = ?, role = 'mgmt', is_active = 1 WHERE member_id = ?")
            ->execute([$hash, (int)$existing['member_id']]);
        echo "Admin account #{$existing['member_id']} ({$login}) updated (role mgmt, password reset).\n";
    } elseif ($isEmail) {
        $pdo->prepare(
            "INSERT INTO members (email, name, password_hash, role, is_active) VALUES (?, NULL, ?, 'mgmt', 1)"
        )
            ->execute([$login, $hash]);
        echo "Admin account #" . $pdo->lastInsertId() . " ({$login}) created (role mgmt).\n";
    } else {
        $pdo->prepare(
            "INSERT INTO members (email, name, password_hash, role, is_active) VALUES (NULL, ?, ?, 'mgmt', 1)"
        )
            ->execute([$login, $hash]);
        echo "Admin account #" . $pdo->lastInsertId() . " ({$login}) created (role mgmt, username login).\n";
    }
} catch (Throwable $t) {
    fwrite(STDERR, 'Admin bootstrap failed: ' . $t->getMessage() . "\n");
    exit(1);
}

echo "\nClean install done.\n";
echo "Next steps: log in via index.php?seite=login, then configure cinema master data\n"
    . " (owner, company, address, VAT rates, halls, films, screenings, snacks) in the admin UI.\n";
echo "Dev/Test demo data instead?  php dev_and_test/tes_seed/seed_all.php  (never run in production).\n";
