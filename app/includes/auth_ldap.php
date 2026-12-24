<?php

/**
 * LDAP-Authentifizierung + JIT-Provisionierung (Rev. 39, AUDIT §6.4 / T-503).
 *
 * Ablauf (login.php ruft ldap_anmeldung() auf):
 *   1) leeres Passwort → sofort ablehnen (F-19: unauthenticated bind)
 *   2) LDAP flag OFF or server unreachable (3 s timeout) → null
 *      (caller keeps using the LOCAL password path)
 *   3) Search person by uid/mail; not found → null (local customers)
 *   4) Benutzer-Bind (frische Verbindung) → OK:
 *        - Benutzer per LdapUid JIT anlegen/aktualisieren
 *        - AuthQuelle='ldap', PassHash='!ldap' (kein lokales Passwort)
 *        - sync MitarbeiterRolle from groups (Quelle='ldap')
 *        - role: 'mgmt' if group admins, otherwise 'mitarbeiter'
 *      → ['ok'=>true, 'id'=>…, 'rolle'=>…]
 *   Bind wrong → ['ok'=>false] (NO local fallback for LDAP accounts)
 *
 * Break-glass (R-03): local mgmt accounts with their own hash remain usable,
 * as long as their AuthQuelle is 'lokal' – even when LDAP is off.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';
require_once __DIR__ . '/ldap_client.php';
require_once __DIR__ . '/../db.php';

/**
 * Check person in LDAP (without DB write access).
 * @return array{ok:bool,profil?:array<string,string>,gruppen?:list<string>,
 *               error?:string}|null
 */
function ldap_authentifizieren(string $kennung, string $passwort): ?array
{
    if (trim($passwort) === '' || trim($kennung) === '') {
        return ['ok' => false, 'error' => 'Leere Anmeldedaten'];
    }
    if (!ldap_ist_aktiv()) {                          // Rev. 81: auto (flag) oder manuell (Admin-UI)
        return null;                                  // Flag AUS → lokaler Pfad
    }
    $ldap = new LdapClient();
    if (!$ldap->isConfigured()) {
        return null;                                  // Extension/Pass fehlt
    }
    $treffer = $ldap->findePerson($kennung);
    if (!$treffer['ok']) {
        error_log('[auth_ldap] Suche fehlgeschlagen: ' . $treffer['error']);
        return null;                                  // nicht erreichbar → lokal
    }
    if ($treffer['data'] === null) {
        return null;                                  // kein LDAP-Konto → lokal
    }
    $dn = (string)$treffer['data']['dn'];
    if (!$ldap->pruefeBenutzerBind($dn, $passwort)) {
        return ['ok' => false, 'error' => 'Passwort falsch'];
    }
    return [
        'ok'      => true,
        'profil'  => $treffer['data'],
        'gruppen' => $ldap->gruppenVon($dn),
    ];
}

/**
 * Role key → PersonalRolle.ID_Rolle (existing only).
 * @param list<string> $gruppen
 * @return list<int>
 */
function ldap_rollen_ids(array $gruppen): array
{
    $ids = [];
    try {
        $stmt = pdo()->prepare('SELECT ID_Rolle FROM PersonalRolle WHERE Schluessel = ?');
        foreach (array_unique($gruppen) as $schluessel) {
            $stmt->execute([$schluessel]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                $ids[] = (int)$id;
            }
        }
    } catch (Throwable) {
        // Table missing → no roles; login stays possible (mgmt case).
    }
    return $ids;
}

/**
 * JIT-Provisionierung: Benutzer anlegen/aktualisieren + Rollen synchronisieren.
 *
 * @param array<string,string> $profil  uid, cn, givenname, sn, mail, dn
 * @param list<string> $gruppen
 * @return array{id:int,rolle:string}|null
 */
function ldap_benutzer_provisionieren(array $profil, array $gruppen): ?array
{
    $uid = (string)($profil['uid'] ?? '');
    if ($uid === '') {
        return null;
    }
    $name = trim((string)($profil['cn'] ?? '')) ?: $uid;
    $mail = trim((string)($profil['mail'] ?? '')) ?: null;
    $istAdmin = in_array('admins', $gruppen, true);
    $rolle = $istAdmin ? 'mgmt' : 'mitarbeiter';

    try {
        // Rev. 52 (S-02): LDAP accounts are linked ONLY via LdapUid or via
        // an already LDAP-bound account (AuthQuelle='ldap').
        // Der fruehere Namens-/E-Mail-Abgleich (Name = uid ohne Punkt) konnte
        // take over a locally registered customer account, keep its PassHash
        // and simultaneously raise it to mgmt/mitarbeiter.
        $suche = pdo()->prepare(
            "SELECT ID_Benutzer, Name, Email, PassHash, Rolle, AuthQuelle, LdapUid
               FROM Benutzer
              WHERE LdapUid = ?
                 OR (AuthQuelle = 'ldap' AND Email IS NOT NULL AND Email = ?)
              ORDER BY (LdapUid = ?) DESC, ID_Benutzer
              LIMIT 1"
        );
        $suche->execute([$uid, $mail, $uid]);
        $treffer = $suche->fetch(PDO::FETCH_ASSOC);
        $istLdapKonto = is_array($treffer) && (
            (string)($treffer['LdapUid'] ?? '') === $uid
            || (string)($treffer['AuthQuelle'] ?? '') === 'ldap'
        );

        if ($istLdapKonto) {
            $benutzerId = (int)$treffer['ID_Benutzer'];
            // Break-glass: an existing local hash is preserved – but
            // only within a real LDAP account (AuthQuelle='ldap').
            $hatLokalPw = str_starts_with((string)($treffer['PassHash'] ?? ''), '$');
            $passHash   = $hatLokalPw ? (string)$treffer['PassHash'] : '!ldap';
            $authQuelle = $hatLokalPw ? 'lokal' : 'ldap';
            // Keep the existing display name/email, fill only missing values.
            $zielName = trim((string)($treffer['Name'] ?? '')) ?: $name;
            $zielMail = trim((string)($treffer['Email'] ?? '')) ?: $mail;
            pdo()->prepare(
                'UPDATE Benutzer SET Name = ?, Email = ?, Rolle = ?, Aktiv = 1,
                 AuthQuelle = ?, PassHash = ?, LdapUid = ? WHERE ID_Benutzer = ?'
            )->execute([$zielName, $zielMail, $rolle, $authQuelle, $passHash, $uid, $benutzerId]);
        } else {
            // No LDAP account present: create new. If the email collides with
            // a local customer account (UQ_Benutzer_Email), the INSERT
            // deliberately fails (1062 → catch below) instead of taking over the account.
            pdo()->prepare(
                'INSERT INTO Benutzer (Email, Name, PassHash, Rolle, Aktiv, LdapUid, AuthQuelle)
                 VALUES (?, ?, ?, ?, 1, ?, ?)'
            )->execute([$mail, $name, '!ldap', $rolle, $uid, 'ldap']);
            $benutzerId = (int)pdo()->lastInsertId();
        }

        // Roles: LDAP wins only for Quelle='ldap' (R-04, no split-brain).
        pdo()->prepare("DELETE FROM MitarbeiterRolle WHERE ID_Benutzer = ? AND Quelle = 'ldap'")
             ->execute([$benutzerId]);
        $ids = $istAdmin ? [] : ldap_rollen_ids($gruppen);
        $einfuegen = pdo()->prepare(
            "INSERT IGNORE INTO MitarbeiterRolle (ID_Benutzer, ID_Rolle, Quelle)
             VALUES (?, ?, 'ldap')"
        );
        foreach ($ids as $rollenId) {
            $einfuegen->execute([$benutzerId, $rollenId]);
        }
        // R-4: Without a group hit, access stays narrow (no default permission).
        return ['id' => $benutzerId, 'rolle' => $rolle];
    } catch (Throwable $t) {
        error_log('[auth_ldap] Provisionierung fehlgeschlagen: ' . $t->getMessage());
        return null;
    }
}

/**
 * Complete login attempt via LDAP (called from pages/login.php).
 * @return array{ok:bool,id?:int,rolle?:string,error?:string}|null
 *         null = "LDAP not responsible" → local path
 */
function ldap_anmeldung(string $kennung, string $passwort): ?array
{
    $auth = ldap_authentifizieren($kennung, $passwort);
    if ($auth === null) {
        return null;
    }
    if (($auth['ok'] ?? false) !== true) {
        return ['ok' => false,
                'error' => (string)($auth['error'] ?? 'LDAP-Login fehlgeschlagen')];
    }
    $prov = ldap_benutzer_provisionieren(
        (array)($auth['profil'] ?? []),
        (array)($auth['gruppen'] ?? [])
    );
    if ($prov === null) {
        return ['ok' => false, 'error' => 'LDAP-Konto konnte nicht provisioniert werden'];
    }
    return ['ok' => true, 'id' => $prov['id'], 'rolle' => $prov['rolle']];
}
