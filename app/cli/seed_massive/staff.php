<?php

/**
 * seed_massive module: staff & LDAP directory (Rev. 71).
 *
 * 800 staff accounts in ID band 80000–84999 (Rolle 'mitarbeiter'),
 * distributed over the eight PersonalRolle entries via MitarbeiterRolle
 * (MOD(id, 8) + 1 → roles 1..8) — matches SPEC_rbac_roles_and_ldap.md §2.
 */

declare(strict_types=1);

const SEED_MASSIVE_STAFF_BASE = 80000;
const SEED_MASSIVE_STAFF_COUNT = 800;

/**
 * Insert 800 staff accounts + MitarbeiterRolle bindings. Returns the count.
 */
function seed_massive_staff(PDO $pdo, bool $dryRun): int
{
    if ($dryRun) {
        echo '[seed_massive] staff: planned ' . SEED_MASSIVE_STAFF_COUNT
            . " (band 80000–" . (SEED_MASSIVE_STAFF_BASE + SEED_MASSIVE_STAFF_COUNT - 1) . ")\n";
        return SEED_MASSIVE_STAFF_COUNT;
    }
    $vornamen = ['Ada', 'Bodo', 'Cem', 'Dana', 'Emil', 'Frida', 'Gerd', 'Hedi',
                 'Igor', 'Jule', 'Karlo', 'Lena', 'Milo', 'Nora', 'Oskar', 'Pia'];
    $nachnamen = ['Auer', 'Brand', 'Conrad', 'Dorn', 'Engel', 'Frank', 'Gast',
                  'Held', 'Imhof', 'Jäger', 'Kern', 'Lutz', 'Maurer', 'Neff'];
    $hash = passwort_hashen('Personal#2026x');
    $done = 0;
    $batch = [];
    $params = [];

    for ($i = 0; $i < SEED_MASSIVE_STAFF_COUNT; $i++) {
        $id = SEED_MASSIVE_STAFF_BASE + $i;
        $name = $vornamen[mt_rand(0, count($vornamen) - 1)] . ' '
            . $nachnamen[mt_rand(0, count($nachnamen) - 1)];
        $email = 'staff' . $id . '@example.org';
        $batch[] = '(?,?,?,?,?,?)';
        array_push($params, $id, $email, $name, $hash, 'mitarbeiter', 1);
        if (count($batch) === SEED_MASSIVE_CHUNK) {
            $done += seed_massive_flush($pdo, $batch, $params);
            $batch = [];
            $params = [];
        }
    }
    if ($batch !== []) {
        $done += seed_massive_flush($pdo, $batch, $params);
    }

    // Role bindings: roles 1..8 by modulo (idempotent via INSERT IGNORE).
    try {
        $pdo->exec(
            'INSERT IGNORE INTO MitarbeiterRolle (ID_Benutzer, ID_Rolle)
             SELECT ID_Benutzer, MOD(ID_Benutzer - 80000, 8) + 1
               FROM Benutzer
              WHERE ID_Benutzer BETWEEN 80000 AND 80799'
        );
    } catch (Throwable) {
        echo "[seed_massive] staff: MitarbeiterRolle binding skipped (schema?)\n";
    }
    return $done;
}
