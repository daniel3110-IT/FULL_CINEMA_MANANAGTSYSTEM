<?php

/**
 * CLI: staff & demo personal seeding (Rev. 30.1, client order).
 *
 * Call:  php app/cli/seed_personal.php
 *
 * Creates (IDEMPOTENT – fixed ID ranges, cleanup → re-insert):
 *   110–117  8 test customers     password: Kunde#2026x   (test1@example.org …)
 *   140–141  2 member accounts    password: Kunde#2026x
 *            (Mitgliedschaft jahr/monat + `MitgliedAbo` history rows)
 *
 * Rev. 87 (LDAP-only staff model): the former local staff seeds (IDs 120–123
 * kasse/einlass/service/buchhaltung) and the admin demo account (ID 130
 * admin@cinehaus.local) were REMOVED — all staff/employees authenticate
 * exclusively via LDAP (dev_and_test/credentials/01_ldap_accounts.md).
 * The cleanup below still purges those legacy IDs on a re-run.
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
// Rev. 87: no local staff passwords anymore — staff logs in via LDAP only.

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
        'DELETE FROM audit_log WHERE member_id BETWEEN 110 AND 141',
        "DELETE FROM login_attempts WHERE email IN ($emailsSql)",
        'DELETE FROM subscriptions WHERE member_id BETWEEN 110 AND 141',
        'DELETE FROM employees WHERE member_id BETWEEN 110 AND 141',
        'DELETE FROM members WHERE member_id BETWEEN 110 AND 141',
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

$insBen = pdo()->prepare(
    'INSERT INTO members (member_id, email, name, password_hash, role, is_active)
     VALUES (?, ?, ?, ?, ?, 1)'
);
for ($i = 1; $i <= 8; $i++) {
    $insBen->execute([
        109 + $i,                      // IDs 110–117
        'test' . $i . '@example.org',
        'test' . $i,                   // Rev. 94: username (Benutzername) — login by username OR email
        $hashKunde,
        'kunde',
    ]);
}
printf("8 Testkunden angelegt (IDs 110–117, Login: test1@example.org … test8@example.org, Passwort: %s).\n", $PW_KUNDE);

// --- 3) Rev. 87: legacy staff + admin demo seeds removed ---------------------
// The former seed sections (4 employees kasse/einlass/service/buchhaltung as
// IDs 120–123 and the admin demo account ID 130 admin@cinehaus.local) were
// deleted: staff/employees authenticate exclusively via LDAP now (see
// dev_and_test/credentials/01_ldap_accounts.md — LDAP staff band 80000-80252
// comes from app/cli/seed_rev85.php). The cleanup block above still removes
// any previously seeded legacy rows in the 110–141 band.

// --- 5) 2 Mitglieder-Konten (IDs 140–141, Passwort "test") -------------------
$pdo = pdo();
$mitglieder = [
    // Rev. 94: name = Benutzername (mitglied / mitglied.monat) — username OR email login.
    [140, 'mitglied@example.org',       'mitglied',       'jahr',  -365, 365,
        konfiguration('mitglied_preis_jahr', '49.00')],
    [141, 'mitglied.monat@example.org', 'mitglied.monat', 'monat',  -15,  15,
        konfiguration('mitglied_preis_monat', '4.90')],
];
foreach ($mitglieder as [$id, $email, $name, $typ, $vonTage, $bisTage, $preis]) {
    $seit = date('Y-m-d', strtotime($vonTage . ' day'));
    $bis  = date('Y-m-d', strtotime($bisTage . ' day'));
    $insBen->execute([$id, $email, $name, $hashKunde, 'kunde']);
    $pdo->prepare(
        'UPDATE members SET membership_type = ?, member_since = ?, member_until = ?
          WHERE member_id = ?'
    )->execute([$typ, $seit, $bis, $id]);
    $pdo->prepare(
        'INSERT INTO subscriptions (member_id, type, status, start_date, valid_until, price, transaction_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$id, $typ, 'aktiv', $seit, $bis, (float)$preis, 'SEED-PERSONAL-' . $id]);
}
echo "2 Mitglieder-Konten angelegt (IDs 140–141: Mitglied Jahres-/Monats-Abo mit MitgliedAbo-Historie).\n";

// --- 6) Zusammenfassung -------------------------------------------------------
echo "\n--- seed_personal abgeschlossen ---\n";
echo "Kunden    (Passwort {$PW_KUNDE}): test1@example.org … test8@example.org\n";
echo "                                   mitglied@example.org · mitglied.monat@example.org\n";
echo "Staff     : LDAP only (super_admin/qa01/qa02/emp001..emp250) — 01_ldap_accounts.md\n";
echo "          Rotate before production! Zugangsdaten: test_credentials.md\n";
