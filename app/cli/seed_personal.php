<?php

/**
 * CLI: staff & demo personal seeding (Rev. 30.1, client order).
 *
 * Call:  php app/cli/seed_personal.php
 *
 * Creates (IDEMPOTENT – fixed ID ranges, cleanup → re-insert):
 *   110–117  8 test customers     password: Kunde#2026x   (test1@example.org …)
 *   120–123  4 employees (staff)  SHARED password: Personal#26
 *            (usernames: kasse, einlass, service, buchhaltung – two of them
 *             WITHOUT email to demo the username-only staff login)
 *            + `Mitarbeiter` directory entries P-000101–P-000104
 *   130      admin demo account   email admin@cinehaus.local, password: Admin#2026!
 *            (role mgmt; `Mitarbeiter` entry P-000001 role 'admin' –
 *             "admins are employees too"). If the account already exists
 *             (e.g. created via seed_mgmt.php), the password is NOT changed.
 *   140–141  2 member accounts    password: Kunde#2026x
 *            (Mitgliedschaft jahr/monat + `MitgliedAbo` history rows)
 *
 * All accounts are FICTIONAL demo data; logins are documented in
 * test_credentials.md (committed on purpose). Rotate before production.
 * New code convention: native PDO via pdo() (AGENT.md rule 3).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_personal.php\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/auth.php';   // passwort_hashen()

// Rev. 30.3 (client order): strong demo passwords – 11 characters with
// upper case, lower case, digits and a special character. Documented in
// test_credentials.md (fictional demo data, committed on purpose).
$PW_KUNDE    = 'Kunde#2026x';   // customers + members
$PW_PERSONAL = 'Personal#26';   // shared password for ALL employee accounts
$PW_ADMIN    = 'Admin#2026!';   // admin demo account (admin@cinehaus.local)

// --- 1) Clean up old demo personal data (FK-safe order) ---------
$emails = [
    'test1@example.org', 'test2@example.org', 'test3@example.org', 'test4@example.org',
    'test5@example.org', 'test6@example.org', 'test7@example.org', 'test8@example.org',
    'kasse@cinehaus.local', 'service@cinehaus.local', 'admin@cinehaus.local',
    'mitglied@example.org', 'mitglied.monat@example.org',
];
$emailsSql = "'" . implode("','", $emails) . "'";

pdo()->beginTransaction();
try {
    $cleanup = [
        'DELETE FROM AenderungsLog WHERE ID_Benutzer BETWEEN 110 AND 141',
        "DELETE FROM LoginVersuch WHERE Email IN ($emailsSql)",
        'DELETE FROM MitgliedAbo WHERE ID_Benutzer BETWEEN 110 AND 141',
        'DELETE FROM Mitarbeiter WHERE ID_Benutzer BETWEEN 110 AND 141',
        'DELETE FROM Benutzer WHERE ID_Benutzer BETWEEN 110 AND 141',
    ];
    foreach ($cleanup as $sql) {
        pdo()->query($sql);
    }
    pdo()->commit();
} catch (PDOException $e) {
    pdo()->rollBack();
    fwrite(STDERR, 'seed_personal: Cleanup fehlgeschlagen: ' . $e->getMessage() . "\n");
    exit(1);
}

// --- 2) 8 Testkunden (IDs 110–117, Passwort "Kunde#2026x") --------------------
$hashKunde    = passwort_hashen($PW_KUNDE);
$hashPersonal = passwort_hashen($PW_PERSONAL);
$hashAdmin    = passwort_hashen($PW_ADMIN);

$insBen = pdo()->prepare(
    'INSERT INTO Benutzer (ID_Benutzer, Email, Name, PassHash, Rolle, Aktiv)
     VALUES (?, ?, ?, ?, ?, 1)'
);
for ($i = 1; $i <= 8; $i++) {
    $insBen->execute([
        109 + $i,                      // IDs 110–117
        'test' . $i . '@example.org',
        'Test Kunde ' . $i,
        $hashKunde,
        'kunde',
    ]);
}
printf("8 Testkunden angelegt (IDs 110–117, Login: test1@example.org … test8@example.org, Passwort: %s).\n", $PW_KUNDE);

// --- 3) Admin-Demo-Konto (ID 130) – E-Mail admin@cinehaus.local --------------
$adminId = null;
$pruef = pdo()->prepare('SELECT ID_Benutzer FROM Benutzer WHERE Email = ?');
$pruef->execute(['admin@cinehaus.local']);
$vorhanden = $pruef->fetch();
if ($vorhanden !== false) {
    // Bestandskonto (z. B. via seed_mgmt.php erstellt): Passwort NICHT antasten.
    $adminId = (int)$vorhanden['ID_Benutzer'];
    echo "Admin-Konto admin@cinehaus.local existiert bereits (ID {$adminId}) – Passwort unverändert.\n";
} else {
    $insBen->execute([130, 'admin@cinehaus.local', 'Admin-Interface', $hashAdmin, 'mgmt']);
    $adminId = 130;
    printf("Admin-Demo-Konto angelegt (ID 130, Login: admin@cinehaus.local, Passwort: %s).\n", $PW_ADMIN);
}

// Per client request, admin is ALSO an employee → directory entry P-000001
// (skip if the number is already assigned).
$pnFrei = pdo()->prepare('SELECT ID_Mitarbeiter FROM Mitarbeiter WHERE PersonalNummer = ?');
$pnFrei->execute(['P-000001']);
if ($pnFrei->fetch() === false) {
    $hatAdmin = pdo()->prepare('SELECT ID_Mitarbeiter FROM Mitarbeiter WHERE ID_Benutzer = ?');
    $hatAdmin->execute([$adminId]);
    if ($hatAdmin->fetch() === false) {
        pdo()->prepare(
            'INSERT INTO Mitarbeiter (ID_Benutzer, PersonalNummer, Rolle, ID_ErstelltVon)
             VALUES (?, ?, ?, ?)'
        )->execute([$adminId, 'P-000001', 'admin', null]);
    }
}

// --- 4) 4 Mitarbeiter-Konten (IDs 120–123, GEMEINSAMES Passwort) -------------
// Two accounts deliberately WITHOUT email → demo of username-only login for
// staff (Rev. 30: `Benutzer.Email` is optional for staff).
$mitarbeiterKonten = [
    // [ID, Benutzername, E-Mail (nullable), Abteilung, PersonalNummer, Rollen-IDs]
    [120, 'kasse',       'kasse@cinehaus.local',   'Kasse',       'P-000101', [3]],
    [121, 'einlass',     null,                     'Einlass',     'P-000102', [4]],
    [122, 'service',     'service@cinehaus.local', 'Service',     'P-000103', [5]],
    [123, 'buchhaltung', null,                     'Buchhaltung', 'P-000104', [8]],
];
$insRolle = pdo()->prepare(
    'INSERT IGNORE INTO MitarbeiterRolle (ID_Benutzer, ID_Rolle, Quelle)
     VALUES (?, ?, \'lokal\')'
);
foreach ($mitarbeiterKonten as [$id, $username, $email, $abteilung, $pn, $rollen]) {
    $insBen->execute([$id, $email, $username, $hashPersonal, 'mitarbeiter']);
    pdo()->prepare(
        'INSERT INTO Mitarbeiter (ID_Benutzer, PersonalNummer, Rolle, Abteilung, ID_ErstelltVon)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([$id, $pn, 'mitarbeiter', $abteilung, $adminId]);
    // Rev. 39 (I-03/T-406): Rollen 1..8 – Kasse/Einlass/Bar/Buchhaltung.
    foreach ($rollen as $rollenId) {
        $insRolle->execute([$id, $rollenId]);
    }
}
printf("4 Mitarbeiter-Konten angelegt (IDs 120–123, Logins: kasse · einlass · service · buchhaltung, gemeinsames Passwort: %s).\n", $PW_PERSONAL);

// --- 5) 2 Mitglieder-Konten (IDs 140–141, Passwort "test") -------------------
$pdo = pdo();
$mitglieder = [
    [140, 'mitglied@example.org',       'Member Annual',  'jahr',  -365, 365,
        konfiguration('mitglied_preis_jahr', '49.00')],
    [141, 'mitglied.monat@example.org', 'Member Monthly', 'monat',  -15,  15,
        konfiguration('mitglied_preis_monat', '4.90')],
];
foreach ($mitglieder as [$id, $email, $name, $typ, $vonTage, $bisTage, $preis]) {
    $seit = date('Y-m-d', strtotime($vonTage . ' day'));
    $bis  = date('Y-m-d', strtotime($bisTage . ' day'));
    $insBen->execute([$id, $email, $name, $hashKunde, 'kunde']);
    $pdo->prepare(
        'UPDATE Benutzer SET Mitgliedschaft = ?, MitgliedSeit = ?, MitgliedBis = ?
          WHERE ID_Benutzer = ?'
    )->execute([$typ, $seit, $bis, $id]);
    $pdo->prepare(
        'INSERT INTO MitgliedAbo (ID_Benutzer, Typ, Status, StartDatum, GueltigBis, Preis, TransaktionId)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$id, $typ, 'aktiv', $seit, $bis, (float)$preis, 'SEED-PERSONAL-' . $id]);
}
echo "2 Mitglieder-Konten angelegt (IDs 140–141: Mitglied Jahres-/Monats-Abo mit MitgliedAbo-Historie).\n";

// --- 6) Zusammenfassung -------------------------------------------------------
echo "\n--- seed_personal abgeschlossen ---\n";
echo "Kunden    (Passwort {$PW_KUNDE}): test1@example.org … test8@example.org\n";
echo "                                   mitglied@example.org · mitglied.monat@example.org\n";
echo "Personal  (Passwort {$PW_PERSONAL}, gemeinsam): kasse · einlass · service · buchhaltung\n";
echo "Admin     (Passwort {$PW_ADMIN} bei Neuanlage): admin@cinehaus.local\n";
echo "          Rotate before production! Zugangsdaten: test_credentials.md\n";
