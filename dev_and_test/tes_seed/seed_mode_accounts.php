<?php

/**
 * CLI: dev/sim fixture accounts (Rev. 84 S5e, D6).
 *
 * Creates two isolated FICTIONAL accounts (ID band 88001–88002 — unused by
 * every other seeder; the synthetic band ends at 79999):
 *   88001 dev@cinehaus.local  AccountMode dev — developer fixture account
 *   88002 sim@cinehaus.local  AccountMode sim — staff training sandbox
 *
 * Usage: php dev_and_test/tes_seed/seed_mode_accounts.php
 * The demo passwords are fictional and documented in test_credentials.md.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/tes_seed/seed_mode_accounts.php\n");
}

require __DIR__ . '/../../app/db.php';

$konten = [
    [88001, 'dev@cinehaus.local', 'Dev Fixture (dev)', 'dev', 'Dev#88!fixture'],
    [88002, 'sim@cinehaus.local', 'Sim Training (sim)', 'sim', 'Sim#88!training'],
];

foreach ($konten as [$id, $email, $name, $modus, $passwort]) {
    $hash = password_hash($passwort, PASSWORD_ARGON2ID);
    try {
        $stmt = pdo()->prepare(
            "INSERT INTO members (member_id, email, name, password_hash, role, is_active, account_mode)
             VALUES (?, ?, ?, ?, 'mitarbeiter', 1, ?)
             ON DUPLICATE KEY UPDATE email = VALUES(email), name = VALUES(name),
                 password_hash = VALUES(password_hash), account_mode = VALUES(account_mode), is_active = 1"
        );
        $stmt->execute([$id, $email, $name, $hash, $modus]);
        echo "[seed_mode_accounts] {$modus}: {$email} (#{$id})\n";
    } catch (Throwable $e) {
        fwrite(STDERR, '[seed_mode_accounts] error: ' . $e->getMessage() . "\n");
        exit(1);
    }
}
echo "[seed_mode_accounts] done — fictional demo passwords in test_credentials.md (Rev. 84)\n";
