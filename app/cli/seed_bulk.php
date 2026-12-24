<?php

/**
 * CLI: bulk demo data (Rev. 31 – extension of the test datasets).
 *
 * Aufruf:  php app/cli/seed_bulk.php
 *
 * Erstellt (IDEMPOTENT – feste ID-Bereiche, Cleanup → Re-Insert):
 *   Benutzer 160      Admin-Konto „Admin Haupt“ (admin.haupt@cinehaus.local,
 *                     Passwort AdminHaupt#2026!, Rolle mgmt) + Mitarbeiter P-000002
 *   Benutzer 170–175  6 EMPLOYEES with names (shared password Personal#26,
 *                     directory entries P-000301–P-000306, departments)
 *   Benutzer 180–199  20 MITGLIEDER (Passwort Kunde#2026x) – Mitgliedschaft
 *                     each from next Monday to 31.12.2050
 *                     (+ MitgliedAbo-Historie)
 *   Reservierung 9500–9799   300 Buchungen (inkl. Sitzbelegung Res_beinh_Platz
 *                     and snack positions Res_position; status mix)
 *   Gutschein 8500–8549      50 Gutscheine (Betrag/Prozent, Status-Mix)
 *   Zahlung + Rechnung       20+20 receipts for selected bookings (simulation)
 *   gaestebuch 7500–7549     50 guestbook entries
 *   → ~470 records in total (order: 300–500).
 *
 * ID ranges deliberately OUTSIDE the existing seeds (100–105, 110–117,
 * 120–123, 130, 140–141, 201–220, Buchungen 9001–9099/9100–9179, Gutscheine
 * 8001–8003/8100–8114, guestbook 7001–7003/7100–7114) – a repeat run of
 * seed_all.php/seed_personal.php does NOT delete this data.
 *
 * Verteilung via mt_srand-Festwert (shuffle/array_rand) → weitgehend
 * reproducible records; individual values via random_int (CSPRNG).
 * Code convention: native PDO via pdo() (AGENT.md rule 3).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_bulk.php\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/auth.php';   // passwort_hashen()

// Pre-check: Verbindung MUSS funktionieren, bevor etwas geschrieben wird.
try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, "DB-Verbindung fehlgeschlagen: " . $t->getMessage() . "\n\n"
        . "Haeufigste Ursache (SQLSTATE 1045): die .env fehlt/ist falsch ODER der\n"
        . "DB-Benutzer 'cinehaus_app' existiert in MariaDB nicht (mit diesem Passwort).\n"
        . "Loesung: docs/03_guides/GUIDE_Test_Environment.md Abschnitt 7a (One-Block-Fix).\n");
    exit(1);
}

$PW_ADMIN_HAUP = 'AdminHaupt#2026!';   // Admin-Konto „Admin Haupt“ (mgmt)
$PW_PERSONAL   = 'Personal#26';        // gemeinsames Passwort aller Mitarbeiter
$PW_KUNDE      = 'Kunde#2026x';        // Mitglieder

mt_srand(20261213);   // deterministische Zufallswerte

// ---------------------------------------------------------------------------
// 0) Cleanup of OWN ID ranges (FK-safe order)
// ---------------------------------------------------------------------------
$cleanup = [
    'DELETE FROM Zahlung  WHERE ID_Reservierung BETWEEN 9500 AND 9799',
    'DELETE FROM Rechnung WHERE ID_Reservierung BETWEEN 9500 AND 9799',
    // Res_beinh_Platz has NO cascade (RESTRICT) → delete explicitly before the reservations.
    'DELETE FROM Res_beinh_Platz WHERE ID_Reservierung BETWEEN 9500 AND 9799',
    // Res_position is removed by FK (ON DELETE CASCADE) with the reservations.
    'DELETE FROM Reservierung WHERE ID_Reservierung BETWEEN 9500 AND 9799',
    'DELETE FROM Gutschein WHERE ID BETWEEN 8500 AND 8549',
    // Rev. 45: include 7499 – a previous run inserted 7499–7548
    // (off-by-one), so the old entry 7499 is removed too.
    'DELETE FROM gaestebuch WHERE id BETWEEN 7499 AND 7549',
    "DELETE FROM LoginVersuch WHERE Email = 'admin.haupt@cinehaus.local'",
    'DELETE FROM AenderungsLog WHERE ID_Benutzer BETWEEN 160 AND 199',
    'DELETE FROM MitgliedAbo  WHERE ID_Benutzer BETWEEN 180 AND 199',
    'DELETE FROM Mitarbeiter  WHERE ID_Benutzer BETWEEN 160 AND 199',
    'DELETE FROM Benutzer     WHERE ID_Benutzer BETWEEN 160 AND 199',
];
pdo()->beginTransaction();
try {
    foreach ($cleanup as $sql) {
        pdo()->exec($sql);
    }
} catch (PDOException $e) {
    pdo()->rollback();
    fwrite(STDERR, 'seed_bulk: Cleanup fehlgeschlagen: ' . $e->getMessage() . "\n");
    exit(1);
}

// ---------------------------------------------------------------------------
// 1) Admin-Konto „Admin Haupt“ (ID 160) – zweiter mgmt-Account
//    ("admins are employees too" → also in directory P-000002)
// ---------------------------------------------------------------------------
$insBen = pdo()->prepare(
    'INSERT INTO Benutzer (ID_Benutzer, Email, Name, PassHash, Rolle, Aktiv)
     VALUES (?, ?, ?, ?, ?, 1)'
);
$insBen->execute([160, 'admin.haupt@cinehaus.local', 'Admin Haupt',
                  passwort_hashen($PW_ADMIN_HAUP), 'mgmt']);

$pnFrei = pdo()->prepare('SELECT ID_Mitarbeiter FROM Mitarbeiter WHERE PersonalNummer = ?');
$pnFrei->execute(['P-000002']);
if ($pnFrei->fetch() === false) {
    // Admin demo (ID 130) is only referenced as creator if it exists
    // (seed_bulk must also run without seed_personal.php – FK protection).
    $adminDemo = pdo()->query('SELECT ID_Benutzer FROM Benutzer WHERE ID_Benutzer = 130')->fetchColumn();
    pdo()->prepare(
        'INSERT INTO Mitarbeiter (ID_Benutzer, PersonalNummer, Rolle, ID_ErstelltVon)
         VALUES (?, ?, \'admin\', ?)'
    )->execute([160, 'P-000002', $adminDemo !== false ? 130 : null]);
}
printf("Admin-Konto 'Admin Haupt' angelegt (ID 160, Login: admin.haupt@cinehaus.local, Passwort: %s).\n", $PW_ADMIN_HAUP);

// ---------------------------------------------------------------------------
// 2) 6 employees with names (IDs 170–175, SHARED password)
// ---------------------------------------------------------------------------
$mitarbeiter = [
    // [ID, Benutzername (Website-Login = flastname), E-Mail (flastname@), Anzeigename, Abteilung, PersonalNummer, Rollen-IDs]
    [170, 'lbergmann',  'lbergmann@cinehaus.local',  'Lena Bergmann', 'Kasse',        'P-000301', [3]],
    [171, 'trauber',    'trauber@cinehaus.local',    'Tim Rauber',    'Einlass',      'P-000302', [4]],
    [172, 'mschulz',    'mschulz@cinehaus.local',    'Miriam Schulz', 'Service',      'P-000303', [5]],
    [173, 'rkuhn',      'rkuhn@cinehaus.local',      'Robert Kuhn',   'Buchhaltung',  'P-000304', [8]],
    [174, 'esommer',    'esommer@cinehaus.local',    'Evelyn Sommer', 'Einlass',      'P-000305', [7]],
    [175, 'dkrause',    'dkrause@cinehaus.local',    'David Krause',  'Betrieb',      'P-000306', [1, 6]],
];
$hashPersonal = passwort_hashen($PW_PERSONAL);
$insRolle = pdo()->prepare(
    'INSERT IGNORE INTO MitarbeiterRolle (ID_Benutzer, ID_Rolle, Quelle)
     VALUES (?, ?, \'lokal\')'
);
foreach ($mitarbeiter as [$id, $username, $email, $anzeigename, $abteilung, $pn, $rollen]) {
    // Rev. 43: Benutzer.Name is the website login (flastname, e.g. lbergmann);
    // the display name (e.g. "Lena Bergmann") lives in the LDAP cn and the comment,
    // NICHT mehr im Login-Feld.
    $insBen->execute([$id, $email, $username, $hashPersonal, 'mitarbeiter']);
    pdo()->prepare(
        'INSERT INTO Mitarbeiter (ID_Benutzer, PersonalNummer, Rolle, Abteilung, ID_ErstelltVon)
         VALUES (?, ?, \'mitarbeiter\', ?, ?)'
    )->execute([$id, $pn, $abteilung, 160]);   // erstellt von Admin Haupt
    // Rev. 39 (T-406): every employee has ≥ 1 role (dkrause: 1 + 6).
    foreach ($rollen as $rollenId) {
        $insRolle->execute([$id, $rollenId]);
    }
}
printf("6 Mitarbeiter-Konten angelegt (IDs 170–175, gemeinsames Passwort: %s).\n", $PW_PERSONAL);

// ---------------------------------------------------------------------------
// 3) 20 members (IDs 180–199) – valid from next Monday to 31.12.2050
// ---------------------------------------------------------------------------
$montag   = date('Y-m-d', strtotime('monday'));   // der nächste Montag (heute, falls Montag)
$ende2050 = '2050-12-31';                          // „Ende 2050“ (Kundenauftrag)
$hashKunde = passwort_hashen($PW_KUNDE);
$pJahr  = (float)konfiguration('mitglied_preis_jahr', '49.00');
$pMonat = (float)konfiguration('mitglied_preis_monat', '4.90');

for ($i = 1; $i <= 20; $i++) {
    $id   = 179 + $i;                              // IDs 180–199
    $typ  = ($i % 2 === 0) ? 'monat' : 'jahr';     // alternating: 181=jahr, 180=monat, …
    $name = 'Mitglied ' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
    $insBen->execute([$id,
                      'mitglied' . str_pad((string)$i, 2, '0', STR_PAD_LEFT) . '@example.org',
                      $name, $hashKunde, 'kunde']);
    pdo()->prepare(
        'UPDATE Benutzer SET Mitgliedschaft = ?, MitgliedSeit = ?, MitgliedBis = ?
          WHERE ID_Benutzer = ?'
    )->execute([$typ, $montag, $ende2050, $id]);
    pdo()->prepare(
        'INSERT INTO MitgliedAbo (ID_Benutzer, Typ, Status, StartDatum, GueltigBis, Preis, TransaktionId)
         VALUES (?, ?, \'aktiv\', ?, ?, ?, ?)'
    )->execute([$id, $typ, $montag, $ende2050, $typ === 'jahr' ? $pJahr : $pMonat,
                'SEED-BULK-' . $id]);
}
printf(
    "20 Mitglieder-Konten angelegt (IDs 180–199, Passwort: %s, gültig %s bis %s).\n",
    $PW_KUNDE,
    $montag,
    $ende2050
);

// ---------------------------------------------------------------------------
// 4) 50 Gutscheine (IDs 8500–8549)
// ---------------------------------------------------------------------------
$benutzerPool = pdo()->query('SELECT ID_Benutzer FROM Benutzer')->fetchAll(PDO::FETCH_COLUMN);
$insGut = pdo()->prepare(
    'INSERT INTO Gutschein (ID, ID_Benutzer, Code, Typ, Wert, Status, EingeloestAm)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
for ($i = 1; $i <= 50; $i++) {
    $id     = 8499 + $i;
    $typ    = ($i % 3 === 0) ? 'prozent' : 'betrag';
    $wert   = $typ === 'prozent' ? 10 + ($i % 4) * 5 : 5.00 + ($i % 6) * 2.50;
    // Every 5th is blocked; 5 are redeemed later via bookings (open).
    $status = ($i % 5 === 0) ? 'gesperrt' : 'offen';
    $insGut->execute([$id, $benutzerPool[array_rand($benutzerPool)],
                      'CH-BULK' . str_pad((string)$i, 4, '0', STR_PAD_LEFT),
                      $typ, $wert, $status, null]);
}
echo "50 Gutscheine angelegt (IDs 8500–8549, Codes CH-BULK0001 … CH-BULK0050).\n";

// ---------------------------------------------------------------------------
// 5) 300 Reservierungen (IDs 9500–9799) inkl. Sitzbelegung + Snacks
// ---------------------------------------------------------------------------
$vorstellungen = pdo()->query(
    'SELECT ID_Auffuehrung, ID_Saal FROM Auffuehrung WHERE ID_Saal IS NOT NULL'
)->fetchAll();
if ($vorstellungen === []) {
    fwrite(STDERR, "Keine Vorstellungen mit Saal gefunden – bitte zuerst app/sql/cinehausdb.sql importieren.\n");
    exit(1);
}

// Load seat layout per hall dynamically from Platz (no hardcoded dimensions).
$hallSitze = [];
foreach (pdo()->query('SELECT ID_Saal, Reihe, Spalte FROM Platz')->fetchAll() as $p) {
    $hallSitze[(int)$p['ID_Saal']][] = [(int)$p['Reihe'], (int)$p['Spalte']];
}
foreach ($hallSitze as &$liste) {
    shuffle($liste);
}
unset($liste);
$sitzZeiger = [];   // ID_Auffuehrung => Index in der (gemischten) Saalliste

$benutzerKonten = pdo()->query('SELECT ID_Benutzer, Name, Email FROM Benutzer')->fetchAll();
$snackPreise = [];
foreach (pdo()->query('SELECT ID, Preis FROM Snack WHERE Aktiv = 1')->fetchAll() as $s) {
    $snackPreise[(int)$s['ID']] = (float)$s['Preis'];
}
$statusKe = ['reserviert', 'reserviert', 'reserviert', 'reserviert', 'reserviert', 'reserviert',
             'abgeholt', 'abgeholt', 'abgeholt', 'storniert'];

$insRes  = pdo()->prepare(
    'INSERT INTO Reservierung (ID_Reservierung, ID_Auffuehrung, ID_Benutzer, Name, Mail,
                               Anzahl, Status, GesamtPreis, ID_Gutschein)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$insSitz = pdo()->prepare(
    'INSERT IGNORE INTO Res_beinh_Platz (ID_Reservierung, ID_Auffuehrung, Reihe, Spalte)
     VALUES (?, ?, ?, ?)'
);
$insPos = pdo()->prepare(
    'INSERT INTO Res_position (ID_Reservierung, ID_Snack, Anzahl, Einzelpreis) VALUES (?, ?, ?, ?)'
);

$einGeloest = [];   // resId => gutId (eingelöste Gutscheine)
for ($i = 0; $i < 300; $i++) {
    $resId = 9500 + $i;
    $v     = $vorstellungen[array_rand($vorstellungen)];
    $vId   = (int)$v['ID_Auffuehrung'];

    // 10 % guest bookings (no account), rest random users
    if ($benutzerKonten !== [] && random_int(1, 10) > 1) {
        $konto = $benutzerKonten[array_rand($benutzerKonten)];
        $bId = (int)$konto['ID_Benutzer'];
        $bName = $konto['Name'];
        $bMail = $konto['Email'];
    } else {
        $bId = null;
        $bName = 'Gast ' . $i;
        $bMail = 'gast' . $i . '@example.org';
    }

    $anzahl = random_int(1, 4);
    $status = $statusKe[array_rand($statusKe)];

    $preis = 0.0;
    for ($t = 0; $t < $anzahl; $t++) {
        $preis += random_int(850, 1500) / 100;   // 8,50–15,00 € je Ticket
    }

    // Snacks for approx. 50 % of bookings (1–2 positions of 1–2 items).
    // IMPORTANT: collect first, insert AFTER the reservation – Res_position
    // has an FK on Reservierung (ID_Reservierung), and $resId only exists
    // after $insRes->execute() (Rev. 45: seed fix, previously FK error 1452).
    $positionen = [];
    if ($snackPreise !== [] && random_int(1, 100) <= 50) {
        $snackIds = array_keys($snackPreise);
        $gewaehlte = [];   // UQ_ResPosition_Res_Snack (ID_Reservierung, ID_Snack): jede Snack-Art nur 1× je Buchung
        for ($s = 0; $s < random_int(1, 2); $s++) {
            $snackId = null;
            for ($versuch = 0; $versuch < 20; $versuch++) {
                $kandidat = $snackIds[array_rand($snackIds)];
                if (!isset($gewaehlte[$kandidat])) {
                    $snackId = $kandidat;
                    break;
                }
            }
            if ($snackId === null) {
                continue;   // alle Snack-Arten in dieser Buchung schon verwendet
            }
            $gewaehlte[$snackId] = true;
            $snackAnzahl = random_int(1, 2);
            $positionen[] = [$resId, $snackId, $snackAnzahl, $snackPreise[$snackId]];
            $preis += $snackPreise[$snackId] * $snackAnzahl;
        }
    }

    // Voucher: every 60th booking (i%60, i>0) redeems a voucher
    $gutId = null;
    if ($i > 0 && $i % 60 === 0) {
        $gutId = 8500 + random_int(0, 49);
        $preis = round($preis - $preis * random_int(10, 15) / 100, 2);
        $einGeloest[$resId] = $gutId;
    }

    $insRes->execute([$resId, $vId, $bId, $bName, $bMail, $anzahl, $status,
                      round($preis, 2), $gutId]);

    // Insert snack positions now (the reservation exists since $insRes->execute).
    foreach ($positionen as $pos) {
        $insPos->execute($pos);
    }

    // Seat occupancy only for active bookings (cancelled = seats free again)
    if ($status !== 'storniert' && isset($hallSitze[(int)$v['ID_Saal']])) {
        if (!isset($sitzZeiger[$vId])) {
            $sitzZeiger[$vId] = 0;
        }
        $liste = $hallSitze[(int)$v['ID_Saal']];
        $gelegt = 0;
        while ($gelegt < $anzahl && $sitzZeiger[$vId] < count($liste)) {
            [$reihe, $spalte] = $liste[$sitzZeiger[$vId]];
            $sitzZeiger[$vId]++;
            $gelegt++;
            $insSitz->execute([$resId, $vId, $reihe, $spalte]);
        }
    }
}
echo "300 Reservierungen angelegt (IDs 9500–9799, inkl. Sitzbelegung + Snack-Positionen).\n";

// backfill redeemed vouchers (status + link)
foreach ($einGeloest as $resId => $gutId) {
    pdo()->prepare(
        "UPDATE Gutschein SET Status = 'eingeloest', EingeloestAm = NOW(), ID_Reservierung = ?
         WHERE ID = ?"
    )->execute([$resId, $gutId]);
}

// ---------------------------------------------------------------------------
// 6) 20 payments + invoices (simulation) for selected bookings
// ---------------------------------------------------------------------------
$buchungen = pdo()->query(
    'SELECT ID_Reservierung, GesamtPreis FROM Reservierung
      WHERE ID_Reservierung BETWEEN 9500 AND 9799 AND GesamtPreis > 0
      ORDER BY ID_Reservierung'
)->fetchAll();
$anbieter = ['paypal', 'stripe', 'kreditkarte'];
$bezahlt  = 0;
for ($i = 0; $i < 20 && $buchungen !== []; $i++) {
    $b     = $buchungen[($i * 15) % count($buchungen)];
    $resId = (int)$b['ID_Reservierung'];
    $brutto = (float)$b['GesamtPreis'];
    $status = random_int(1, 10) <= 8 ? 'bestätigt' : 'fehlgeschlagen';

    pdo()->prepare(
        'INSERT INTO Zahlung (ID_Reservierung, Anbieter, Modus, TransaktionId, Betrag,
                              Waehrung, Status)
         VALUES (?, ?, \'simulation\', ?, ?, \'EUR\', ?)'
    )->execute([$resId, $anbieter[array_rand($anbieter)],
                'SIM-BULK-' . bin2hex(random_bytes(6)), $brutto, $status]);

    if ($status === 'bestätigt') {
        $bezahlt++;
        $netto = round($brutto / 1.19, 2);
        pdo()->prepare(
            'INSERT INTO Rechnung (RechnungsNummer, ID_Reservierung, KundenNummer, Typ,
                                   BetragNetto, BetragUst, BetragBrutto, Datum, Status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            'RE-' . date('Y') . '-' . str_pad((string)$resId, 5, '0', STR_PAD_LEFT),
            $resId,
            'K-' . str_pad((string)$resId, 6, '0', STR_PAD_LEFT),
            random_int(0, 1) ? 'rechnung' : 'buchungsbestaetigung',
            $netto, round($brutto - $netto, 2), $brutto, date('Y-m-d'), 'bezahlt',
        ]);
    }
}
echo "20 Zahlungs- und {$bezahlt} Rechnungs-Datensätze angelegt (simulation).\n";

// ---------------------------------------------------------------------------
// 7) 50 guestbook entries (IDs 7500–7549)
// ---------------------------------------------------------------------------
$texts = [
    'Super Vorstellung, der Saal war perfekt temperiert – kommen gerne wieder!',
    'Die Pärchensitze in Loge sind really toll, vor allem mit dem Kombi-Paket.',
    'Guter Film, aber das Popcorn könnte etwas günstiger sein.',
    'Online-Buchung lief flutschend, der Gutschein wurde automatisch abgezogen.',
    'Die Bar-Cocktails sind eine gute Ergänzung zum Kinobesuch.',
    'Kinderkino am Samstag war ein Hit – nette Organisation am Einlass.',
    'IMAX-Bild ist beeindruckend, die Sitze bequem.',
    'Tolles Team an der Kasse, freundlich und schnell.',
    'Premiere-Event mit Lounge-Paket: absolute Empfehlung!',
    'Etwas voll bei den Trailer-Schauen, aber ansonsten sauber und freundlich.',
];
$insGb = pdo()->prepare('INSERT INTO gaestebuch (id, name, mail, text) VALUES (?, ?, ?, ?)');
$mitgliederKonten = pdo()->query(
    'SELECT Name, Email FROM Benutzer WHERE ID_Benutzer BETWEEN 180 AND 199'
)->fetchAll();
for ($i = 0; $i < 50; $i++) {
    $k = $mitgliederKonten !== [] ? $mitgliederKonten[$i % count($mitgliederKonten)] : null;
    $insGb->execute([
        7500 + $i,
        $k !== null ? $k['Name'] : 'Besucher ' . $i,
        $k !== null ? $k['Email'] : 'besucher' . $i . '@example.org',
        $texts[$i % count($texts)],
    ]);
}
echo "50 Gästebuch-Einträge angelegt (IDs 7500–7549).\n";

pdo()->commit();

// ---------------------------------------------------------------------------
// 8) Zusammenfassung + Verifikation (Datenbank-Check)
// ---------------------------------------------------------------------------
$zaehler = [
    'Benutzer (160–199)'      => pdo()->query('SELECT COUNT(*) FROM Benutzer WHERE ID_Benutzer BETWEEN 160 AND 199')->fetchColumn(),
    'Mitarbeiter-Verzeichnis' => pdo()->query('SELECT COUNT(*) FROM Mitarbeiter WHERE ID_Benutzer BETWEEN 160 AND 199')->fetchColumn(),
    'Mitglieder (Abo aktiv)'  => pdo()->query("SELECT COUNT(*) FROM Benutzer WHERE ID_Benutzer BETWEEN 180 AND 199 AND Mitgliedschaft IN ('jahr','monat')")->fetchColumn(),
    'Reservierungen'          => pdo()->query('SELECT COUNT(*) FROM Reservierung WHERE ID_Reservierung BETWEEN 9500 AND 9799')->fetchColumn(),
    'Sitzbelegungen'          => pdo()->query('SELECT COUNT(*) FROM Res_beinh_Platz WHERE ID_Reservierung BETWEEN 9500 AND 9799')->fetchColumn(),
    'Snack-Positionen'        => pdo()->query('SELECT COUNT(*) FROM Res_position WHERE ID_Reservierung BETWEEN 9500 AND 9799')->fetchColumn(),
    'Gutscheine'              => pdo()->query('SELECT COUNT(*) FROM Gutschein WHERE ID BETWEEN 8500 AND 8549')->fetchColumn(),
    'Zahlungen'               => pdo()->query('SELECT COUNT(*) FROM Zahlung WHERE ID_Reservierung BETWEEN 9500 AND 9799')->fetchColumn(),
    'Rechnungen'              => pdo()->query('SELECT COUNT(*) FROM Rechnung WHERE ID_Reservierung BETWEEN 9500 AND 9799')->fetchColumn(),
    'Gästebuch-Einträge'      => pdo()->query('SELECT COUNT(*) FROM gaestebuch WHERE id BETWEEN 7500 AND 7549')->fetchColumn(),
];
echo "\n--- seed_bulk abgeschlossen (Datenbank-Check) ---\n";
foreach ($zaehler as $name => $n) {
    printf("%-24s %4d\n", $name, (int)$n);
}
echo "\nNeue Konten (Logindaten wie gewohnt in test_credentials.md):\n";
echo "  Admin Haupt : admin.haupt@cinehaus.local (Username 'Admin Haupt') / {$PW_ADMIN_HAUP}  [mgmt]\n";
echo "  Mitarbeiter : Lena Bergmann, Tim Rauber, Miriam Schulz, Robert Kuhn, Evelyn Sommer, David Krause / {$PW_PERSONAL}  [mitarbeiter]\n";
echo "  Mitglieder  : mitglied01@example.org … mitglied20@example.org / {$PW_KUNDE}  [kunde, bis 31.12.2050]\n";
