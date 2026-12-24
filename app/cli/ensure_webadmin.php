<?php

/**
 * CLI: provision/rotate the dedicated Website-Admin account `cinewebadmin`
 * (Rev. 83, ADR-Rev83-02).
 *
 * Usage:
 *   php app/cli/ensure_webadmin.php --login=cinewebadmin --password=<min10chars>
 *   KINO_WEBADMIN_LOGIN=cinewebadmin KINO_WEBADMIN_PASSWORD='...' php app/cli/ensure_webadmin.php
 *
 * Creates or updates ONE local account (AuthQuelle='lokal', Rolle='mgmt',
 * Aktiv=1, argon2id hash). This account is the ONLY identity admitted to the
 * Website-Admin route group (auth.php: webadmin_seiten()/ist_webadmin()).
 * LDAP-bound accounts are never touched. CLI only; audit-logged.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php app/cli/ensure_webadmin.php [--login=..] [--password=..]\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/auth.php';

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
        'SELECT ID_Benutzer, AuthQuelle FROM Benutzer
          WHERE LOWER(Name) = LOWER(?) OR (Email IS NOT NULL AND LOWER(Email) = LOWER(?))
          ORDER BY ID_Benutzer LIMIT 1'
    );
    $stmt->execute([$login, $login]);
    $treffer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($treffer !== null && (string)$treffer['AuthQuelle'] === 'ldap') {
        fwrite(STDERR, "refusing to touch an LDAP-bound account ('{$login}')\n");
        exit(1);
    }
    if ($treffer === null) {
        $ins = pdo()->prepare(
            "INSERT INTO Benutzer (Name, Email, PassHash, Rolle, Aktiv, AuthQuelle)
             VALUES (?, ?, ?, 'mgmt', 1, 'lokal')"
        );
        $ins->execute([$login, $login, $hash]);
        $id = (int)pdo()->lastInsertId();
        audit('webadmin', $login, 'Website-Admin-Konto angelegt (#' . $id . ')');
        echo "[ensure_webadmin] created #{$id} ({$login})\n";
    } else {
        $upd = pdo()->prepare(
            "UPDATE Benutzer SET PassHash = ?, Rolle = 'mgmt', Aktiv = 1, AuthQuelle = 'lokal'
              WHERE ID_Benutzer = ?"
        );
        $upd->execute([$hash, (int)$treffer['ID_Benutzer']]);
        audit('webadmin', $login, 'Website-Admin-Konto aktualisiert (Passwort/Rolle)');
        echo '[ensure_webadmin] updated #' . (int)$treffer['ID_Benutzer'] . " ({$login})\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[ensure_webadmin] DB error: ' . $e->getMessage() . "\n");
    exit(1);
}
