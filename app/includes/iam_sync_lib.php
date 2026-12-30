<?php

/**
 * IAM synchronization – library (Rev. 45, extracted from dev_and_test/tes_seed/iam_sync.php).
 *
 * Wird genutzt von:
 *   - dev_and_test/tes_seed/iam_sync.php (Cron/CLI: --pull/--push [--dry-run])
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
        pdo()->query('SELECT role_id, key_name FROM roles')
            ->fetchAll(PDO::FETCH_ASSOC) as $z
    ) {
        $map[(int)$z['role_id']] = (string)$z['key_name'];
    }
    return $map;
}

/**
 * PULL: LDAP groups → member_roles(source='ldap') for LDAP accounts.
 * @return array{changed:int,users:int}
 */
function iam_pull(LdapClient $ldap, bool $dry): array
{
    $map = rollen_map();
    $schluesselZuId = array_flip($map);
    $stmt = pdo()->query(
        "SELECT member_id, ldap_uid, role FROM members
         WHERE ldap_uid IS NOT NULL AND ldap_uid <> '' AND is_active = 1"
    );
    $changed = 0;
    $users = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $users++;
        $userId = (int)$b['member_id'];
        $treffer = $ldap->findePerson((string)$b['ldap_uid']);
        if (!$treffer['ok'] || $treffer['data'] === null) {
            continue;
        }
        $gruppen = $ldap->gruppenVon((string)$treffer['data']['dn']);
        // Rev. 92: 16-role DIT — cinema_management is the consolidated admin
        // role (replaces the revoked `admins` group + former super_admin role).
        $istAdmin = in_array('cinema_management', $gruppen, true);
        $soll = [];
        foreach ($gruppen as $g) {
            if (isset($schluesselZuId[$g])) {
                $soll[] = (int)$schluesselZuId[$g];
            }
        }
        sort($soll);

        $ist = [];
        $q = pdo()->prepare(
            "SELECT role_id FROM member_roles WHERE member_id = ? AND source='ldap'"
        );
        $q->execute([$userId]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $z) {
            $ist[] = (int)$z['role_id'];
        }
        sort($ist);

        $neueRolle = $istAdmin ? 'mgmt' : 'mitarbeiter';
        if ($soll === $ist && (string)$b['role'] === $neueRolle) {
            continue;
        }
        $changed++;
        printf(
            "PULL %-18s Rollen %s → %s · Rolle %s → %s\n",
            (string)$b['ldap_uid'],
            implode(',', $ist) ?: '-',
            implode(',', $soll) ?: '-',
            (string)$b['role'],
            $neueRolle
        );
        if ($dry) {
            continue;
        }
        pdo()->beginTransaction();
        pdo()->prepare("DELETE FROM member_roles WHERE member_id=? AND source='ldap'")
            ->execute([$userId]);
        $ins = pdo()->prepare(
            "INSERT IGNORE INTO member_roles (member_id, role_id, source) VALUES (?, ?, 'ldap')"
        );
        foreach ($soll as $rid) {
            $ins->execute([$userId, $rid]);
        }
        pdo()->prepare('UPDATE members SET role = ? WHERE member_id = ?')
            ->execute([$neueRolle, $userId]);
        pdo()->commit();
    }
    return ['changed' => $changed, 'users' => $users];
}

/**
 * PUSH: lokale Personal-Konten → LDAP (nur ldap_sync_pending=1).
 * Conflicts: uid exists with a different mail → audit_log iam_conflict.
 * @return array{created:int,updated:int,conflicts:int,pending:int}
 */
function iam_push(LdapClient $ldap, bool $dry): array
{
    $res = ['created' => 0, 'updated' => 0, 'conflicts' => 0, 'pending' => 0];
    $stmt = pdo()->query(
        "SELECT member_id, name, email, role, ldap_uid FROM members
         WHERE ldap_sync_pending = 1 AND is_active = 1 AND role IN ('mgmt','mitarbeiter')"
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $res['pending']++;
        $uid = trim((string)($b['ldap_uid'] ?? ''));
        $name = trim((string)$b['name']);
        if ($uid === '' && $name !== '') {
            $uid = strtolower(preg_replace('/[^a-z0-9.]+/i', '.', $name) ?? '');
            $uid = trim($uid, '.');
        }
        if ($uid === '') {
            $res['conflicts']++;
            continue;
        }
        $mail = (string)($b['email'] ?? '');
        $treffer = $ldap->findePerson($uid);
        if ($treffer['ok'] && $treffer['data'] !== null) {
            $vorhandeneMail = (string)($treffer['data']['mail'] ?? '');
            if ($mail !== '' && $vorhandeneMail !== '' && $vorhandeneMail !== $mail) {
                $res['conflicts']++;
                printf("CONFLICT %-18s mail %s ≠ LDAP %s\n", $uid, $mail, $vorhandeneMail);
                if (!$dry) {
                    pdo()->prepare(
                        'INSERT INTO audit_log (action, object, detail) VALUES (?, ?, ?)'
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
                    'UPDATE members SET ldap_uid = ?, ldap_sync_pending = 0 WHERE member_id = ?'
                )->execute([$uid, (int)$b['member_id']]);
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
                'UPDATE members SET ldap_uid = ?, ldap_sync_pending = 0 WHERE member_id = ?'
            )->execute([$uid, (int)$b['member_id']]);
        }
    }
    return $res;
}

// Rev. 49: Mailcow-Alias-Sync (iam_mailcow / iam_mailcow_post) komplett
// removed – Mailcow is no longer part of the system.