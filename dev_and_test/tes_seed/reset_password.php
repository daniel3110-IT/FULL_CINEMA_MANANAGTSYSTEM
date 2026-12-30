<?php

/**
 * CLI: reset the password of an EXISTING account and clear its rate limit.
 *
 * Call:
 *   php dev_and_test/tes_seed/reset_password.php <email-or-username> <new-password> [--mgmt]
 *
 * Example (admin demo account):
 *   php dev_and_test/tes_seed/reset_password.php admin@cinehaus.local 'Admin#2026!' --mgmt
 *
 * Background: seed_personal.php and seed_mgmt.php deliberately do NOT change
 * the password of an already existing account (documented in test_credentials.md
 * and GUIDE_Test_Environment.md §7b.5). If the demo password was lost or an
 * account was created with an old password, this script closes exactly that gap.
 *
 * Additional behaviour:
 *   - removes rate-limit rows (LoginVersuch) for the account -> no lockout
 *     after too many failed attempts,
 *   - optionally (--mgmt) sets Rolle='mgmt' and Aktiv=1 (promotion like
 *     seed_mgmt.php, except the password is REALLY set here).
 *
 * Minimum 10 characters (Rev. 30.3 policy, same as seed_mgmt.php).
 * The password is never stored in plain text (argon2id via passwort_hashen()).
 * Code convention: native PDO via pdo() (AGENT.md rule 3).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Command line only: php cli/reset_password.php <login> <password> [--mgmt]\n");
}

/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
$args = array_slice($argv, 1);
$mgmt = false;
if (($pos = array_search('--mgmt', $args, true)) !== false) {
    unset($args[$pos]);
    $mgmt = true;
    $args = array_values($args);
}

if (count($args) < 2) {
    fwrite(STDERR, "Usage: php cli/reset_password.php <email-or-username> <new-password> [--mgmt]\n");
    exit(1);
}

$login    = trim((string)$args[0]);
$password = (string)$args[1];

if ($login === '') {
    fwrite(STDERR, "Login must not be empty.\n");
    exit(1);
}
if (mb_strlen($password) < 10) {
    fwrite(STDERR, "Password too short (min. 10 characters, Rev. 30.3 policy).\n");
    exit(1);
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/auth.php';   // passwort_hashen()

// Find the account – same lookup as pages/login.php (email OR username).
$stmt = pdo()->prepare('SELECT member_id, email, name, role, is_active FROM members WHERE email = ? OR name = ? LIMIT 1');
$stmt->execute([$login, $login]);
$b = $stmt->fetch();

if ($b === false) {
    fwrite(STDERR, sprintf(
        "No account found for '%s'. Run the seeds first (php dev_and_test/tes_seed/seed_all.php) "
        . "or seed_mgmt.php <email> <password> for a new management account.\n",
        $login
    ));
    exit(1);
}

$id   = (int)$b['member_id'];
$hash = passwort_hashen($password);

pdo()->beginTransaction();
try {
    if ($mgmt) {
        pdo()->prepare("UPDATE members SET password_hash = ?, role = 'mgmt', is_active = 1 WHERE member_id = ?")
             ->execute([$hash, $id]);
    } else {
        pdo()->prepare('UPDATE members SET password_hash = ?, is_active = 1 WHERE member_id = ?')
             ->execute([$hash, $id]);
    }

    // Clear the rate-limit lockout: failed attempts were logged UNDER THE
    // SUBMITTED string (pages/login.php) -> clean up both the stored email
    // and the submitted spelling.
    pdo()->prepare('DELETE FROM login_attempts WHERE email IN (?, ?)')
         ->execute([(string)$b['email'], $login]);

    pdo()->commit();
} catch (PDOException $e) {
    pdo()->rollback();
    fwrite(STDERR, 'Reset failed: ' . $e->getMessage() . "\n");
    exit(1);
}

printf(
    "Account #%d (%s, role %s%s) password reset. LoginVersuch rows cleaned.\n",
    $id,
    (string)$b['email'],
    (string)$b['role'],
    $mgmt ? ' -> mgmt' : ''
);
echo "Login: " . seite('login') . "\n";
