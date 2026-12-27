<?php

/**
 * Controller: admin_employees (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_employees.php.
 * Admin-Interface: Mitarbeiter (Rev. 30, client order "Neu_Kunde_Anfforderung").
 *
 * - mgmt role only (administrators). Employees are created/modified ONLY by
 *   administrators (client request R3).
 * - Rollen-Hierarchie (includes/auth.php): mgmt ⊇ mitarbeiter ⊇ kunde.
 *   administrators are employees too (table `Mitarbeiter`,
 *   Rolle 'admin') – Kundenauftrag: "admins are employees too".
 * - Login without email: username + password suffice (email optional,
 *   Rev. 30: `Benutzer.Email` nullable).
 * - New PDO (project rule for new code): pdo()->prepare()->execute([...]).
 * - Everything is audited (AenderungsLog); your own account is protected.
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/employee_ldap_admin.php';   // Rev. 99: OpenLDAP employee admin

$fehler = [];
$erfolg = [];
$meineId = benutzer_id();

/** Next free employee number in the pattern P-###### (from the LDAP employeeNumber values). */
function naechste_personalnummer(): string
{
    // Rev. 99: the employees table was removed — the sequence is derived from
    // the OpenLDAP employeeNumber values (P-###### only; CH-EMP-* seeds ignored).
    $max = 0;
    try {
        $res = (new LdapClient())->benutzer('(objectClass=inetOrgPerson)', 500);
        foreach ((array)($res['data'] ?? []) as $zeile) {
            if (preg_match('/^P-(\d+)$/', (string)($zeile['employeenumber'] ?? ''), $treffer) === 1) {
                $max = max($max, (int)$treffer[1]);
            }
        }
    } catch (Throwable) {
        // LDAP offline → start at P-000001 (core-first)
    }
    return 'P-' . str_pad((string)($max + 1), 6, '0', STR_PAD_LEFT);
}

/** Rev. 39 (I-03): role catalogue (PersonalRolle) as id → key/name. */
function rollen_katalog(): array
{
    try {
        return pdo()->query(
            'SELECT role_id, key_name, label FROM roles ORDER BY sort_order'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/** Rev. 39: Rollen eines Mitarbeiters setzen (Quelle 'lokal', ersetzen). */
function rollen_setzen(int $benutzerId, array $rollenIds): void
{
    pdo()->prepare('DELETE FROM member_roles WHERE member_id = ? AND source = ?')
         ->execute([$benutzerId, 'lokal']);
    $einfuegen = pdo()->prepare(
        'INSERT IGNORE INTO member_roles (member_id, role_id, source) VALUES (?, ?, ?)'
    );
    foreach (array_unique(array_map('intval', $rollenIds)) as $rollenId) {
        if ($rollenId >= 1 && $rollenId <= 8) {
            $einfuegen->execute([$benutzerId, $rollenId, 'lokal']);
        }
    }
}

/** Selection from the form (rollen[]) as an int list. */
function formular_rollen(): array
{
    return array_values(array_filter(array_map(
        'intval',
        (array)($_POST['rollen'] ?? [])
    ), static fn(int $id): bool => $id >= 1 && $id <= 8));
}

/** Rev. 39: current role IDs of a user (for the table selection). */
function rollen_ids(int $benutzerId): array
{
    try {
        $stmt = pdo()->prepare('SELECT role_id FROM member_roles WHERE member_id = ?');
        $stmt->execute([$benutzerId]);
        return array_map(
            static fn(array $z): int => (int)$z['role_id'],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    } catch (Throwable) {
        return [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');
    $zielId = (int)($_POST['id_benutzer'] ?? 0);

    // --- Mitarbeiter-Konto anlegen (Username + Passwort, E-Mail optional) ---
    if ($aktion === 'erstelle') {
        $name      = trim((string)($_POST['benutzername'] ?? ''));
        $passwort  = (string)($_POST['passwort'] ?? '');
        $rolle     = ($_POST['rolle'] ?? '') === 'admin' ? 'admin' : 'mitarbeiter';
        $email     = trim((string)($_POST['email'] ?? '')) ?: null;   // OPTIONAL (Rev. 30)
        $rollen    = formular_rollen();                               // Rev. 39 (I-03)
        $profilCheck = employee_profil_aus_post();                    // Rev. 99: Dolibarr + Standort
        $profilWerte = $profilCheck['werte'];

        if ($name === '' || mb_strlen($name) > 150) {
            $fehler[] = __t('Benutzername fehlt (oder ist zu lang).', 'Username missing (or too long).');
        } elseif (mb_strlen($passwort) < 8) {
            $fehler[] = __t(
                'Passwort bitte mindestens 8 Zeichen (Personal-Konto).',
                'Password must be at least 8 characters (staff account).'
            );
        } elseif ($rolle !== 'admin' && $rollen === []) {
            // R-4: mitarbeiter ⇔ at least one role (1..n).
            $fehler[] = __t('Bitte mindestens eine Rolle (1–8) auswählen.', 'Please select at least one role (1–8).');
        } elseif ($profilCheck['fehler'] !== []) {
            $fehler = array_merge($fehler, $profilCheck['fehler']);
        } else {
            // Benutzername/E-Mail eindeutig? (Login akzeptiert Username ODER E-Mail)
            $pruef = pdo()->prepare(
                'SELECT member_id FROM members WHERE name = ? OR (email IS NOT NULL AND email = ?)'
            );
            $pruef->execute([$name, (string)$email]);
            if ($pruef->fetch() !== false) {
                $fehler[] = __t(
                    'Benutzername oder E-Mail ist bereits vergeben.',
                    'Username or email is already taken.'
                );
            } else {
                $benutzerRolle = $rolle === 'admin' ? 'mgmt' : 'mitarbeiter';
                pdo()->prepare(
                    'INSERT INTO members (email, name, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)'
                )->execute([$email, $name, passwort_hashen($passwort), $benutzerRolle]);
                $neueId = (int)pdo()->lastInsertId();

                $pn = trim((string)($_POST['personalnummer'] ?? ''));
                if ($pn === '') {
                    $pn = naechste_personalnummer();
                }
                // Rev. 99: no `employees` row — the personal number travels to the
                // OpenLDAP entry as employeeNumber (provisioning below).
                if ($rolle !== 'admin' && $rollen !== []) {
                    rollen_setzen($neueId, $rollen);
                }
                audit('mitarbeiter_erstellt', $pn, 'Rolle: ' . $rolle
                    . ', Benutzer: ' . $name . ', Rollen: ' . implode(',', $rollen));
                $erfolg[] = __t(
                    'Mitarbeiter',
                    'Employee'
                ) . ' „' . $name . '“ (' . $pn . ') ' . __t(
                    'angelegt.',
                    'created.'
                );
                // Rev. 89: automated provisioning — create the linked OpenLDAP
                // account (incl. group membership for Authentik SSO) and the
                // Dolibarr ERP/CRM employee record (best effort, never throws).
                // Rev. 99: employee master data lives in OpenLDAP (NOT in the database):
                // the profile becomes inetOrgPerson + cineHausEmployee attributes.
                $provisioning = employee_provisioning_ausfuehren(
                    $name, $email, $passwort, $rolle, $rollen, $profilWerte, $pn, $neueId
                );
                if (($provisioning['ldap']['ok'] ?? false) === true) {
                    $erfolg[] = 'OpenLDAP: ' . $name . ' ✓';
                } elseif (($provisioning['ldap']['error'] ?? '') !== ''
                    && !str_starts_with((string)$provisioning['ldap']['error'], 'LDAP integration is off')) {
                    $erfolg[] = 'OpenLDAP: ' . (string)$provisioning['ldap']['error'];
                }
                if (($provisioning['dolibarr']['ok'] ?? false) === true) {
                    $erfolg[] = 'Dolibarr: ' . $name . ' ✓';
                } elseif ((string)($provisioning['dolibarr']['sync_status'] ?? '') === 'pending') {
                    $erfolg[] = 'Dolibarr: ' . __t(
                        'Sync ausstehend (ERP offline/aus) – manueller Retry im Verzeichnis.',
                        'sync pending (ERP offline/off) – manual retry in the directory.'
                    );
                } elseif (($provisioning['dolibarr']['error'] ?? '') !== ''
                    && !str_starts_with((string)$provisioning['dolibarr']['error'], 'Dolibarr integration is off')) {
                    $erfolg[] = 'Dolibarr: ' . (string)$provisioning['dolibarr']['error'];
                }
                audit('mitarbeiter_provisioning', $pn,
                    'ldap=' . (($provisioning['ldap']['ok'] ?? false) ? '1' : '0')
                    . ' dolibarr=' . (($provisioning['dolibarr']['ok'] ?? false) ? '1' : '0')
                    . ' sync=' . (string)($provisioning['dolibarr']['sync_status'] ?? ''));
            }
        }
    }

    // --- Status umschalten (aktivieren/deaktivieren) ------------------------
    if ($aktion === 'aktiv' && $zielId > 0 && $zielId !== $meineId) {
        pdo()->prepare('UPDATE members SET is_active = 1 - is_active WHERE member_id = ?')
             ->execute([$zielId]);
        $zeile = pdo()->prepare('SELECT name, is_active FROM members WHERE member_id = ?');
        $zeile->execute([$zielId]);
        $b = $zeile->fetch();
        if ($b !== false) {
            audit('mitarbeiter_aktiv_geaendert', (string)$b['name'], 'Aktiv=' . (int)$b['is_active']);
            $erfolg[] = __t('Status geändert.', 'Status changed.');
        }
    }

    // --- Rolle wechseln (admin ↔ mitarbeiter; members.role is the only source)
    if ($aktion === 'rolle' && $zielId > 0 && $zielId !== $meineId) {
        $neu = ($_POST['rolle'] ?? '') === 'admin' ? 'admin' : 'mitarbeiter';
        $benutzerRolle = $neu === 'admin' ? 'mgmt' : 'mitarbeiter';
        pdo()->prepare('UPDATE members SET role = ? WHERE member_id = ?')
             ->execute([$benutzerRolle, $zielId]);
        audit('mitarbeiter_rolle_geaendert', '#' . $zielId, 'Neue Rolle: ' . $neu);
        $erfolg[] = __t('Rolle geändert.', 'Role changed.');
    }

    // --- Rev. 39 (I-03): Rollen 1..8 setzen (union, Quelle 'lokal') --------
    if ($aktion === 'rollen_setzen' && $zielId > 0) {
        $rollen = formular_rollen();
        $istAdmin = pdo()->prepare("SELECT role FROM members WHERE member_id = ?");
        $istAdmin->execute([$zielId]);
        $zeile = $istAdmin->fetch();
        if ($zeile === false) {
            $fehler[] = __t('Benutzer nicht gefunden.', 'User not found.');
        } elseif ((string)$zeile['role'] === 'mgmt') {
            $erfolg[] = __t(
                'Globaler Admin hat automatisch alle Rechte – keine Rollen nötig.',
                'Global admin automatically has all rights – no roles needed.'
            );
        } elseif ($rollen === []) {
            $fehler[] = __t(
                'Mitarbeiter braucht mindestens eine Rolle (1–8).',
                'Staff member needs at least one role (1–8).'
            );
        } else {
            rollen_setzen($zielId, $rollen);
            audit('mitarbeiter_rollen_gesetzt', '#' . $zielId, implode(',', $rollen));
            $erfolg[] = __t('Rollen gespeichert', 'Roles saved') . ' (' . count($rollen) . ').';
        }
    }

    // --- Rev. 99: Dolibarr sync retry (manual trigger, reads the LDAP entry) --
    if ($aktion === 'dolibarr_retry' && $zielId > 0) {
        $retry = employee_dolibarr_retry(employee_member_ldap_uid($zielId));
        audit('mitarbeiter_dolibarr_retry', '#' . $zielId, $retry['ok'] ? 'OK' : 'FAIL: ' . $retry['error']);
        if ($retry['ok']) {
            $erfolg[] = __t('Dolibarr-Sync erfolgreich.', 'Dolibarr sync succeeded.');
        } else {
            $fehler[] = 'Dolibarr: ' . (string)$retry['error'];
        }
    }

}

// --- Ansicht: Mitarbeiter-Verzeichnis (members + OpenLDAP; no `employees` table) ---
$mitarbeiter = pdo()->query(
    "SELECT b.member_id, b.role, b.created_at, b.ldap_uid, b.name, b.is_active
       FROM members b
      WHERE b.role IN ('mgmt','mitarbeiter')
      ORDER BY b.name"
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: Rollen vorab laden (View fuehrt keine DB-Helfer aus).
$rollenKatalog = rollen_katalog();
// Rev. 99: form options for the Dolibarr profile + Standort groups (view stays DB-free).
$abteilungsGruppen = employee_abteilungsgruppen();
$standortOptionen  = employee_standort_optionen();

// Rev. 99: LDAP employee directory index (uid + employeeNumber → sync status).
// OpenLDAP is the employee master — the directory renders sync state from it.
$ldapIndex = employee_ldap_verzeichnis_index();
$ldapNachUid = $ldapIndex['nach_uid'];
$ldapNachNummer = $ldapIndex['nach_nummer'];
$vorgesetzteUids = $ldapIndex['vorgesetzte'];
$rollenJeNutzer = [];
foreach ($mitarbeiter as $mZeile) {
    $rollenJeNutzer[(int)$mZeile['member_id']] = rollen_ids((int)$mZeile['member_id']);
}

// Rev. 73: time tracking profile data per employee (last 7 days + this week's hours).
require_once __DIR__ . '/../includes/time_tracking.php';
$zeitProfil = [];
$wochenStart = date('Y-m-d', strtotime('monday this week'));
$wochenEnde = date('Y-m-d', strtotime('sunday this week'));
$letzteStart = date('Y-m-d', strtotime('-6 days'));
foreach ($mitarbeiter as $mZeile) {
    $uid = (int)$mZeile['member_id'];
    $woche = time_tracking_entries($uid, $wochenStart, $wochenEnde, 100);
    $wochenStunden = 0.0;
    foreach ($woche as $wZ) {
        $wochenStunden = round($wochenStunden + time_tracking_net_hours($wZ), 2);
    }
    $zeitProfil[$uid] = [
        'offen'          => time_tracking_open_entry($uid),
        'eintraege'      => time_tracking_entries($uid, $letzteStart, null, 10),
        'wochen_stunden' => $wochenStunden,
        'name'           => (string)($mZeile['name'] ?? ('#' . $uid)),
    ];
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
