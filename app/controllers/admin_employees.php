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

$fehler = [];
$erfolg = [];
$meineId = benutzer_id();

/** Next free employee number in the pattern P-######. */
function naechste_personalnummer(): string
{
    $n = (int)pdo()->query(
        "SELECT COALESCE(MAX(CAST(SUBSTRING(PersonalNummer, 3) AS UNSIGNED)), 0) + 1
           FROM Mitarbeiter WHERE PersonalNummer LIKE 'P-%'"
    )->fetchColumn();
    return 'P-' . str_pad((string)$n, 6, '0', STR_PAD_LEFT);
}

/** Rev. 39 (I-03): role catalogue (PersonalRolle) as id → key/name. */
function rollen_katalog(): array
{
    try {
        return pdo()->query(
            'SELECT ID_Rolle, Schluessel, Bezeichnung FROM PersonalRolle ORDER BY Sortierung'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/** Rev. 39: Rollen eines Mitarbeiters setzen (Quelle 'lokal', ersetzen). */
function rollen_setzen(int $benutzerId, array $rollenIds): void
{
    pdo()->prepare('DELETE FROM MitarbeiterRolle WHERE ID_Benutzer = ? AND Quelle = ?')
         ->execute([$benutzerId, 'lokal']);
    $einfuegen = pdo()->prepare(
        'INSERT IGNORE INTO MitarbeiterRolle (ID_Benutzer, ID_Rolle, Quelle) VALUES (?, ?, ?)'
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
        $stmt = pdo()->prepare('SELECT ID_Rolle FROM MitarbeiterRolle WHERE ID_Benutzer = ?');
        $stmt->execute([$benutzerId]);
        return array_map(
            static fn(array $z): int => (int)$z['ID_Rolle'],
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
        $abteilung = trim((string)($_POST['abteilung'] ?? '')) ?: null;
        $email     = trim((string)($_POST['email'] ?? '')) ?: null;   // OPTIONAL (Rev. 30)
        $rollen    = formular_rollen();                               // Rev. 39 (I-03)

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
        } else {
            // Benutzername/E-Mail eindeutig? (Login akzeptiert Username ODER E-Mail)
            $pruef = pdo()->prepare(
                'SELECT ID_Benutzer FROM Benutzer WHERE Name = ? OR (Email IS NOT NULL AND Email = ?)'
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
                    'INSERT INTO Benutzer (Email, Name, PassHash, Rolle, Aktiv) VALUES (?, ?, ?, ?, 1)'
                )->execute([$email, $name, passwort_hashen($passwort), $benutzerRolle]);
                $neueId = (int)pdo()->lastInsertId();

                $pn = trim((string)($_POST['personalnummer'] ?? ''));
                if ($pn === '') {
                    $pn = naechste_personalnummer();
                }
                pdo()->prepare(
                    'INSERT INTO Mitarbeiter (ID_Benutzer, PersonalNummer, Rolle, Abteilung, ID_ErstelltVon)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$neueId, $pn, $rolle, $abteilung, $meineId]);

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
            }
        }
    }

    // --- Status umschalten (aktivieren/deaktivieren) ------------------------
    if ($aktion === 'aktiv' && $zielId > 0 && $zielId !== $meineId) {
        pdo()->prepare('UPDATE Benutzer SET Aktiv = 1 - Aktiv WHERE ID_Benutzer = ?')
             ->execute([$zielId]);
        $zeile = pdo()->prepare('SELECT Name, Aktiv FROM Benutzer WHERE ID_Benutzer = ?');
        $zeile->execute([$zielId]);
        $b = $zeile->fetch();
        if ($b !== false) {
            audit('mitarbeiter_aktiv_geaendert', (string)$b['Name'], 'Aktiv=' . (int)$b['Aktiv']);
            $erfolg[] = __t('Status geändert.', 'Status changed.');
        }
    }

    // --- Rolle wechseln (admin ↔ mitarbeiter; beide Tabellen synchron) -----
    if ($aktion === 'rolle' && $zielId > 0 && $zielId !== $meineId) {
        $neu = ($_POST['rolle'] ?? '') === 'admin' ? 'admin' : 'mitarbeiter';
        $benutzerRolle = $neu === 'admin' ? 'mgmt' : 'mitarbeiter';
        pdo()->prepare('UPDATE Benutzer SET Rolle = ? WHERE ID_Benutzer = ?')
             ->execute([$benutzerRolle, $zielId]);
        pdo()->prepare('UPDATE Mitarbeiter SET Rolle = ? WHERE ID_Benutzer = ?')
             ->execute([$neu, $zielId]);
        audit('mitarbeiter_rolle_geaendert', '#' . $zielId, 'Neue Rolle: ' . $neu);
        $erfolg[] = __t('Rolle geändert.', 'Role changed.');
    }

    // --- Rev. 39 (I-03): Rollen 1..8 setzen (union, Quelle 'lokal') --------
    if ($aktion === 'rollen_setzen' && $zielId > 0) {
        $rollen = formular_rollen();
        $istAdmin = pdo()->prepare("SELECT Rolle FROM Benutzer WHERE ID_Benutzer = ?");
        $istAdmin->execute([$zielId]);
        $zeile = $istAdmin->fetch();
        if ($zeile === false) {
            $fehler[] = __t('Benutzer nicht gefunden.', 'User not found.');
        } elseif ((string)$zeile['Rolle'] === 'mgmt') {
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

    // --- Bestandskonto (mgmt/Mitarbeiter) ins Mitarbeiter-Verzeichnis aufnehmen
    if ($aktion === 'sync' && $zielId > 0) {
        $zeile = pdo()->prepare(
            "SELECT Name, Rolle FROM Benutzer
              WHERE ID_Benutzer = ? AND Rolle IN ('mgmt','mitarbeiter')"
        );
        $zeile->execute([$zielId]);
        $b = $zeile->fetch();
        if ($b === false) {
            $fehler[] = __t('Kein Personal-Konto gefunden.', 'No staff account found.');
        } else {
            $hat = pdo()->prepare('SELECT ID_Mitarbeiter FROM Mitarbeiter WHERE ID_Benutzer = ?');
            $hat->execute([$zielId]);
            if ($hat->fetch() !== false) {
                $fehler[] = __t('Steht bereits im Mitarbeiter-Verzeichnis.', 'Already in the staff directory.');
            } else {
                $rolle = $b['Rolle'] === 'mgmt' ? 'admin' : 'mitarbeiter';
                pdo()->prepare(
                    'INSERT INTO Mitarbeiter (ID_Benutzer, PersonalNummer, Rolle, ID_ErstelltVon)
                     VALUES (?, ?, ?, ?)'
                )->execute([$zielId, naechste_personalnummer(), $rolle, $meineId]);
                audit('mitarbeiter_sync', (string)$b['Name'], 'Bestandskonto aufgenommen (' . $rolle . ')');
                $erfolg[] = '„' . $b['Name'] . '“ ' . __t(
                    'ins Mitarbeiter-Verzeichnis aufgenommen.',
                    'added to the staff directory.'
                );
            }
        }
    }
}

// --- Ansicht: Verzeichnis + Bestandskonten ohne Eintrag ---------------------
$mitarbeiter = pdo()->query(
    'SELECT m.ID_Benutzer, m.PersonalNummer, m.Rolle, m.Abteilung, m.Erstellt,
            b.Name, b.Aktiv,
            erst.Name AS ErstelltVonName
       FROM Mitarbeiter m
       JOIN Benutzer b ON b.ID_Benutzer = m.ID_Benutzer
       LEFT JOIN Benutzer erst ON erst.ID_Benutzer = m.ID_ErstelltVon
      ORDER BY m.PersonalNummer'
)->fetchAll(PDO::FETCH_ASSOC);

$ohneEintrag = pdo()->query(
    "SELECT b.ID_Benutzer, b.Name, b.Rolle
       FROM Benutzer b
       LEFT JOIN Mitarbeiter m ON m.ID_Benutzer = b.ID_Benutzer
      WHERE b.Rolle IN ('mgmt','mitarbeiter') AND m.ID_Mitarbeiter IS NULL
      ORDER BY b.Name"
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: Rollen vorab laden (View fuehrt keine DB-Helfer aus).
$rollenKatalog = rollen_katalog();
$rollenJeNutzer = [];
foreach ($mitarbeiter as $mZeile) {
    $rollenJeNutzer[(int)$mZeile['ID_Benutzer']] = rollen_ids((int)$mZeile['ID_Benutzer']);
}

// Rev. 73: time tracking profile data per employee (last 7 days + this week's hours).
require_once __DIR__ . '/../includes/time_tracking.php';
$zeitProfil = [];
$wochenStart = date('Y-m-d', strtotime('monday this week'));
$wochenEnde = date('Y-m-d', strtotime('sunday this week'));
$letzteStart = date('Y-m-d', strtotime('-6 days'));
foreach ($mitarbeiter as $mZeile) {
    $uid = (int)$mZeile['ID_Benutzer'];
    $woche = time_tracking_entries($uid, $wochenStart, $wochenEnde, 100);
    $wochenStunden = 0.0;
    foreach ($woche as $wZ) {
        $wochenStunden = round($wochenStunden + time_tracking_net_hours($wZ), 2);
    }
    $zeitProfil[$uid] = [
        'offen'          => time_tracking_open_entry($uid),
        'eintraege'      => time_tracking_entries($uid, $letzteStart, null, 10),
        'wochen_stunden' => $wochenStunden,
        'name'           => (string)($mZeile['Name'] ?? ('#' . $uid)),
    ];
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
