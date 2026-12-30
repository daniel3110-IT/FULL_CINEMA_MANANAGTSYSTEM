<?php

/**
 * CLI: create or promote a management account (Rev. 4).
 *
 * Invocation (on the webserver, with DB access from config.php):
 *   php dev_and_test/tes_seed/seed_mgmt.php weise@kino.de  SicheresPasswort123
 *
 * - creates the user (role 'mgmt') if it does not exist.
 * - promotes existing accounts to 'mgmt' and activates them.
 * - password is NEVER stored in plaintext (argon2id hash).
 *
 * Note: deliberately do not make this script callable via the web
 * (no route in index.php; CLI only).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_mgmt.php <email> <passwort>\n");
}

/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
$argc = count($argv);

if ($argc < 3) {
    fwrite(STDERR, "Verwendung: php cli/seed_mgmt.php <email> <passwort>\n");
    exit(1);
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/auth.php';

$email   = trim((string)$argv[1]);
$passwort = (string)$argv[2];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Ungültige E-Mail-Adresse.\n");
    exit(1);
}
if (mb_strlen($passwort) < 10) {
    fwrite(STDERR, "Passwort zu kurz (mind. 10 Zeichen).\n");
    exit(1);
}

$hash = passwort_hashen($passwort);

// Does the account already exist?
$stmt = pdo()->prepare('SELECT member_id FROM members WHERE email = ?');
$stmt->execute([$email]);
$existiert = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);

if ($existiert !== null) {
    $id = (int)$existiert['member_id'];
    $stmt = pdo()->prepare('UPDATE members SET role = ' . "'mgmt'" . ', is_active = 1 WHERE member_id = ?');
    $stmt->execute([$id]);
    printf("Benutzer #%d (%s) ist jetzt Management.\n", $id, $email);
} else {
    $stmt = pdo()->prepare(
        'INSERT INTO members (email, name, password_hash, role, is_active) VALUES (?, NULL, ?, ' . "'mgmt'" . ', 1)'
    );
    $stmt->execute([$email, $hash]);
    printf("Management-Konto #%d (%s) wurde angelegt.\n", (int)pdo()->lastInsertId(), $email);
}

echo "Fertig. Anmeldung: " . seite('login') . "\n";
