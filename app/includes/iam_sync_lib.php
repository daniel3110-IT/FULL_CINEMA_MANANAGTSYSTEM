<?php

/**
 * IAM synchronization – library (Rev. 45, extracted from app/cli/iam_sync.php).
 *
 * Wird genutzt von:
 *   - app/cli/iam_sync.php (Cron/CLI: --pull/--push [--dry-run])
 *   - app/pages/admin_nextcloud.php (Admin-Button „IAM-Sync starten", G7-05)
 *
 * Functions return structured results and write progress
 * (printf) to stdout – callers in web context use ob_start()/ob_end_clean().
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/ldap_client.php';

/** Role ID → key (for alias/name). @return array<int,string> */
function rollen_map(): array
{
    $map = [];
    foreach (
        pdo()->query('SELECT ID_Rolle, Schluessel FROM PersonalRolle')
            ->fetchAll(PDO::FETCH_ASSOC) as $z
    ) {
        $map[(int)$z['ID_Rolle']] = (string)$z['Schluessel'];
    }
    return $map;
}

/**
 * PULL: LDAP groups → MitarbeiterRolle(Quelle='ldap') for LDAP accounts.
 * @return array{changed:int,users:int}
 */
function iam_pull(LdapClient $ldap, bool $dry): array
{
    $map = rollen_map();
    $schluesselZuId = array_flip($map);
    $stmt = pdo()->query(
        "SELECT ID_Benutzer, LdapUid, Rolle FROM Benutzer
         WHERE LdapUid IS NOT NULL AND LdapUid <> '' AND Aktiv = 1"
    );
    $changed = 0;
    $users = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $users++;
        $userId = (int)$b['ID_Benutzer'];
        $treffer = $ldap->findePerson((string)$b['LdapUid']);
        if (!$treffer['ok'] || $treffer['data'] === null) {
            continue;
        }
        $gruppen = $ldap->gruppenVon((string)$treffer['data']['dn']);
        $istAdmin = in_array('admins', $gruppen, true);
        $soll = [];
        foreach ($gruppen as $g) {
            if (isset($schluesselZuId[$g])) {
                $soll[] = (int)$schluesselZuId[$g];
            }
        }
        sort($soll);

        $ist = [];
        $q = pdo()->prepare(
            "SELECT ID_Rolle FROM MitarbeiterRolle WHERE ID_Benutzer = ? AND Quelle='ldap'"
        );
        $q->execute([$userId]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $z) {
            $ist[] = (int)$z['ID_Rolle'];
        }
        sort($ist);

        $neueRolle = $istAdmin ? 'mgmt' : 'mitarbeiter';
        if ($soll === $ist && (string)$b['Rolle'] === $neueRolle) {
            continue;
        }
        $changed++;
        printf(
            "PULL %-18s Rollen %s → %s · Rolle %s → %s\n",
            (string)$b['LdapUid'],
            implode(',', $ist) ?: '-',
            implode(',', $soll) ?: '-',
            (string)$b['Rolle'],
            $neueRolle
        );
        if ($dry) {
            continue;
        }
        pdo()->beginTransaction();
        pdo()->prepare("DELETE FROM MitarbeiterRolle WHERE ID_Benutzer=? AND Quelle='ldap'")
            ->execute([$userId]);
        $ins = pdo()->prepare(
            "INSERT IGNORE INTO MitarbeiterRolle (ID_Benutzer, ID_Rolle, Quelle) VALUES (?, ?, 'ldap')"
        );
        foreach ($soll as $rid) {
            $ins->execute([$userId, $rid]);
        }
        pdo()->prepare('UPDATE Benutzer SET Rolle = ? WHERE ID_Benutzer = ?')
            ->execute([$neueRolle, $userId]);
        pdo()->commit();
    }
    return ['changed' => $changed, 'users' => $users];
}

/**
 * PUSH: lokale Personal-Konten → LDAP (nur LdapSyncOffen=1).
 * Conflicts: uid exists with a different mail → AenderungsLog iam_conflict.
 * @return array{created:int,updated:int,conflicts:int,pending:int}
 */
function iam_push(LdapClient $ldap, bool $dry): array
{
    $res = ['created' => 0, 'updated' => 0, 'conflicts' => 0, 'pending' => 0];
    $stmt = pdo()->query(
        "SELECT ID_Benutzer, Name, Email, Rolle, LdapUid FROM Benutzer
         WHERE LdapSyncOffen = 1 AND Aktiv = 1 AND Rolle IN ('mgmt','mitarbeiter')"
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $res['pending']++;
        $uid = trim((string)($b['LdapUid'] ?? ''));
        $name = trim((string)$b['Name']);
        if ($uid === '' && $name !== '') {
            $uid = strtolower(preg_replace('/[^a-z0-9.]+/i', '.', $name) ?? '');
            $uid = trim($uid, '.');
        }
        if ($uid === '') {
            $res['conflicts']++;
            continue;
        }
        $mail = (string)($b['Email'] ?? '');
        $treffer = $ldap->findePerson($uid);
        if ($treffer['ok'] && $treffer['data'] !== null) {
            $vorhandeneMail = (string)($treffer['data']['mail'] ?? '');
            if ($mail !== '' && $vorhandeneMail !== '' && $vorhandeneMail !== $mail) {
                $res['conflicts']++;
                printf("CONFLICT %-18s mail %s ≠ LDAP %s\n", $uid, $mail, $vorhandeneMail);
                if (!$dry) {
                    pdo()->prepare(
                        'INSERT INTO AenderungsLog (Aktion, Objekt, Detail) VALUES (?, ?, ?)'
                    )->execute(['iam_conflict', $uid, 'Mail ' . $mail . ' ≠ ' . $vorhandeneMail]);
                }
                continue;
            }
            $res['updated']++;
            if (!$dry) {
                $ldap->kontoAktualisieren((string)$treffer['data']['dn'], [
                    'cn' => $name, 'mail' => $mail,
                ]);
                pdo()->prepare(
                    'UPDATE Benutzer SET LdapUid = ?, LdapSyncOffen = 0 WHERE ID_Benutzer = ?'
                )->execute([$uid, (int)$b['ID_Benutzer']]);
            }
            continue;
        }
        $res['created']++;
        if ($dry) {
            continue;
        }
        $teile = explode(' ', $name, 2);
        $neu = $ldap->kontoAnlegen([
            'uid' => $uid, 'vorname' => $teile[0] ?? $uid,
            'nachname' => $teile[1] ?? $uid, 'mail' => $mail,
            // One-time password: must be changed on first login (policy).
            'passwort' => bin2hex(random_bytes(8)) . 'Aa1!',
        ]);
        if ($neu['ok']) {
            pdo()->prepare(
                'UPDATE Benutzer SET LdapUid = ?, LdapSyncOffen = 0 WHERE ID_Benutzer = ?'
            )->execute([$uid, (int)$b['ID_Benutzer']]);
        }
    }
    return $res;
}

// Rev. 49: Mailcow-Alias-Sync (iam_mailcow / iam_mailcow_post) komplett
// removed – Mailcow is no longer part of the system.
