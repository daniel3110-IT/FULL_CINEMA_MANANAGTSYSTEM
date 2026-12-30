<?php

/**
 * CLI: provision/rotate the dedicated Website-Admin account `cinewebadmin`
 * (Rev. 83, ADR-Rev83-02).
 *
 * Usage:
 *   php dev_and_test/tes_seed/ensure_webadmin.php --login=cinewebadmin --password=<min10chars>
 *   KINO_WEBADMIN_LOGIN=cinewebadmin KINO_WEBADMIN_PASSWORD='...' php dev_and_test/tes_seed/ensure_webadmin.php
 *
 * Creates or updates ONE local account (AuthQuelle='lokal', Rolle='mgmt',
 * Aktiv=1, argon2id hash). This account is the ONLY identity admitted to the
 * Website-Admin route group (auth.php: webadmin_seiten()/ist_webadmin()).
 * LDAP-bound accounts are never touched. CLI only; audit-logged.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/tes_seed/ensure_webadmin.php [--login=..] [--password=..]\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/auth.php';

$login = trim((string)(getenv('KINO_WEBADMIN_LOGIN') ?: 'cinewebadmin'));
$password = (string)(getenv('KINO_WEBADMIN_PASSWORD') ?: '');
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--login=')) {
        $login = trim(substr($arg, 8));
    } elseif (str_starts_with($arg, '--password=')) {
        $password = substr($arg, 11);
    }
}
if ($login === '') {
    fwrite(STDERR, "login must not be empty\n");
    exit(1);
}
if (strlen($password) < 10) {
    fwrite(STDERR, "KINO_WEBADMIN_PASSWORD (or --password=) is required, minimum 10 characters.\n");
    exit(1);
}

$hash = passwort_hashen($password);

try {
    $stmt = pdo()->prepare(
        'SELECT member_id, auth_source FROM members
          WHERE LOWER(name) = LOWER(?) OR (email IS NOT NULL AND LOWER(email) = LOWER(?))
          ORDER BY member_id LIMIT 1'
    );
    $stmt->execute([$login, $login]);
    $treffer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($treffer !== null && (string)$treffer['auth_source'] === 'ldap') {
        fwrite(STDERR, "refusing to touch an LDAP-bound account ('{$login}')\n");
        exit(1);
    }
    if ($treffer === null) {
        $ins = pdo()->prepare(
            "INSERT INTO members (name, email, password_hash, role, is_active, auth_source)
             VALUES (?, ?, ?, 'mgmt', 1, 'lokal')"
        );
        $ins->execute([$login, $login, $hash]);
        $id = (int)pdo()->lastInsertId();
        audit('webadmin', $login, 'Website-Admin-Konto angelegt (#' . $id . ')');
        echo "[ensure_webadmin] created #{$id} ({$login})\n";
    } else {
        $upd = pdo()->prepare(
            "UPDATE members SET password_hash = ?, role = 'mgmt', is_active = 1, auth_source = 'lokal'
              WHERE member_id = ?"
        );
        $upd->execute([$hash, (int)$treffer['member_id']]);
        audit('webadmin', $login, 'Website-Admin-Konto aktualisiert (Passwort/Rolle)');
        echo '[ensure_webadmin] updated #' . (int)$treffer['member_id'] . " ({$login})\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[ensure_webadmin] DB error: ' . $e->getMessage() . "\n");
    exit(1);
}
