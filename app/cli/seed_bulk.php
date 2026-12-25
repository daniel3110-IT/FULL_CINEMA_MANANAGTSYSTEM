<?php

/**
 * CLI: bulk demo data (Rev. 31 – extension of the test datasets).
 *
 * Aufruf:  php app/cli/seed_bulk.php
 *
 * Erstellt (IDEMPOTENT – feste ID-Bereiche, Cleanup → Re-Insert):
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
 * Rev. 87 (LDAP-only staff model): the former local staff seeds (ID 160
 * admin.haupt@cinehaus.local and IDs 170–175 lbergmann/trauber/mschulz/
 * rkuhn/esommer/dkrause) were REMOVED — staff/employees authenticate
 * exclusively via LDAP (dev_and_test/credentials/01_ldap_accounts.md).
 * The cleanup below still purges those legacy IDs on a re-run.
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

$PW_KUNDE      = 'Kunde#2026x';        // Mitglieder
// Rev. 87: no local staff/admin passwords anymore — LDAP only.

mt_srand(20261213);   // deterministische Zufallswerte

// ---------------------------------------------------------------------------
// 0) Cleanup of OWN ID ranges (FK-safe order)
// ---------------------------------------------------------------------------
$cleanup = [
    'DELETE FROM payments  WHERE reservation_id BETWEEN 9500 AND 9799',
    'DELETE FROM invoices WHERE reservation_id BETWEEN 9500 AND 9799',
    // Res_beinh_Platz has NO cascade (RESTRICT) → delete explicitly before the reservations.
    'DELETE FROM reservation_seats WHERE reservation_id BETWEEN 9500 AND 9799',
    // Res_position is removed by FK (ON DELETE CASCADE) with the reservations.
    'DELETE FROM reservations WHERE reservation_id BETWEEN 9500 AND 9799',
    'DELETE FROM vouchers WHERE id BETWEEN 8500 AND 8549',
    // Rev. 45: include 7499 – a previous run inserted 7499–7548
    // (off-by-one), so the old entry 7499 is removed too.
    'DELETE FROM reviews WHERE id BETWEEN 7499 AND 7549',
    "DELETE FROM login_attempts WHERE email = 'admin.haupt@cinehaus.local'",
    'DELETE FROM audit_log WHERE member_id BETWEEN 160 AND 199',
    'DELETE FROM subscriptions  WHERE member_id BETWEEN 180 AND 199',
    'DELETE FROM employees  WHERE member_id BETWEEN 160 AND 199',
    'DELETE FROM members     WHERE member_id BETWEEN 160 AND 199',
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
// 1+2) Rev. 87: legacy staff seeds removed (IDs 160, 170–175)
// ---------------------------------------------------------------------------
// admin.haupt@cinehaus.local (160) and the six named employees lbergmann,
// trauber, mschulz, rkuhn, esommer, dkrause (170–175) are no longer seeded —
// staff/employees authenticate exclusively via LDAP (01_ldap_accounts.md).
// The cleanup block above still purges these legacy IDs on a re-run.
$insBen = pdo()->prepare(
    'INSERT INTO members (member_id, email, name, password_hash, role, is_active)
     VALUES (?, ?, ?, ?, ?, 1)'
);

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
    // Rev. 94: username = email local part (mitglied01 … mitglied20) so the
    // demo members can log in with their username OR email address.
    $name = 'mitglied' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
    $insBen->execute([$id,
                      'mitglied' . str_pad((string)$i, 2, '0', STR_PAD_LEFT) . '@example.org',
                      $name, $hashKunde, 'kunde']);
    pdo()->prepare(
        'UPDATE members SET membership_type = ?, member_since = ?, member_until = ?
          WHERE member_id = ?'
    )->execute([$typ, $montag, $ende2050, $id]);
    pdo()->prepare(
        'INSERT INTO subscriptions (member_id, type, status, start_date, valid_until, price, transaction_id)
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
$benutzerPool = pdo()->query('SELECT member_id FROM members')->fetchAll(PDO::FETCH_COLUMN);
$insGut = pdo()->prepare(
    'INSERT INTO vouchers (id, member_id, code, type, value, status, redeemed_at)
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
    'SELECT screening_id, hall_id FROM screenings WHERE hall_id IS NOT NULL'
)->fetchAll();
if ($vorstellungen === []) {
    fwrite(STDERR, "Keine Vorstellungen mit Saal gefunden – bitte zuerst app/sql/cinehausdb.sql importieren.\n");
    exit(1);
}

// Load seat layout per hall dynamically from Platz (no hardcoded dimensions).
$hallSitze = [];
foreach (pdo()->query('SELECT hall_id, seat_row, seat_column FROM seats')->fetchAll() as $p) {
    $hallSitze[(int)$p['hall_id']][] = [(int)$p['seat_row'], (int)$p['seat_column']];
}
foreach ($hallSitze as &$liste) {
    shuffle($liste);
}
unset($liste);
$sitzZeiger = [];   // screening_id => Index in der (gemischten) Saalliste

$benutzerKonten = pdo()->query('SELECT member_id, name, email FROM members')->fetchAll();
$snackPreise = [];
foreach (pdo()->query('SELECT id, price FROM snacks WHERE is_active = 1')->fetchAll() as $s) {
    $snackPreise[(int)$s['id']] = (float)$s['price'];
}
$statusKe = ['reserviert', 'reserviert', 'reserviert', 'reserviert', 'reserviert', 'reserviert',
             'abgeholt', 'abgeholt', 'abgeholt', 'storniert'];

$insRes  = pdo()->prepare(
    'INSERT INTO reservations (reservation_id, screening_id, member_id, name, mail,
                               quantity, status, total_price, voucher_id)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$insSitz = pdo()->prepare(
    'INSERT IGNORE INTO reservation_seats (reservation_id, screening_id, seat_row, seat_column)
     VALUES (?, ?, ?, ?)'
);
$insPos = pdo()->prepare(
    'INSERT INTO reservation_items (reservation_id, snack_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
);

$einGeloest = [];   // resId => gutId (eingelöste Gutscheine)
for ($i = 0; $i < 300; $i++) {
    $resId = 9500 + $i;
    $v     = $vorstellungen[array_rand($vorstellungen)];
    $vId   = (int)$v['screening_id'];

    // 10 % guest bookings (no account), rest random users
    if ($benutzerKonten !== [] && random_int(1, 10) > 1) {
        $konto = $benutzerKonten[array_rand($benutzerKonten)];
        $bId = (int)$konto['member_id'];
        $bName = $konto['name'];
        $bMail = $konto['email'];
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
    // has an FK on Reservierung (reservation_id), and $resId only exists
    // after $insRes->execute() (Rev. 45: seed fix, previously FK error 1452).
    $positionen = [];
    if ($snackPreise !== [] && random_int(1, 100) <= 50) {
        $snackIds = array_keys($snackPreise);
        $gewaehlte = [];   // UQ_ResPosition_Res_Snack (reservation_id, snack_id): jede Snack-Art nur 1× je Buchung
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
    if ($status !== 'storniert' && isset($hallSitze[(int)$v['hall_id']])) {
        if (!isset($sitzZeiger[$vId])) {
            $sitzZeiger[$vId] = 0;
        }
        $liste = $hallSitze[(int)$v['hall_id']];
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
        "UPDATE vouchers SET status = 'eingeloest', redeemed_at = NOW(), reservation_id = ?
         WHERE id = ?"
    )->execute([$resId, $gutId]);
}

// ---------------------------------------------------------------------------
// 6) 20 payments + invoices (simulation) for selected bookings
// ---------------------------------------------------------------------------
$buchungen = pdo()->query(
    'SELECT reservation_id, total_price FROM reservations
      WHERE reservation_id BETWEEN 9500 AND 9799 AND total_price > 0
      ORDER BY reservation_id'
)->fetchAll();
$anbieter = ['paypal', 'stripe', 'kreditkarte'];
$bezahlt  = 0;
for ($i = 0; $i < 20 && $buchungen !== []; $i++) {
    $b     = $buchungen[($i * 15) % count($buchungen)];
    $resId = (int)$b['reservation_id'];
    $brutto = (float)$b['total_price'];
    $status = random_int(1, 10) <= 8 ? 'bestätigt' : 'fehlgeschlagen';

    pdo()->prepare(
        'INSERT INTO payments (reservation_id, provider, mode, transaction_id, amount,
                              currency, status)
         VALUES (?, ?, \'simulation\', ?, ?, \'EUR\', ?)'
    )->execute([$resId, $anbieter[array_rand($anbieter)],
                'SIM-BULK-' . bin2hex(random_bytes(6)), $brutto, $status]);

    if ($status === 'bestätigt') {
        $bezahlt++;
        $netto = round($brutto / 1.19, 2);
        pdo()->prepare(
            'INSERT INTO invoices (invoice_number, reservation_id, customer_number, type,
                                   net_amount, tax_amount, gross_amount, date, status)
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
$insGb = pdo()->prepare('INSERT INTO reviews (id, name, mail, text) VALUES (?, ?, ?, ?)');
$mitgliederKonten = pdo()->query(
    'SELECT name, email FROM members WHERE member_id BETWEEN 180 AND 199'
)->fetchAll();
for ($i = 0; $i < 50; $i++) {
    $k = $mitgliederKonten !== [] ? $mitgliederKonten[$i % count($mitgliederKonten)] : null;
    $insGb->execute([
        7500 + $i,
        $k !== null ? $k['name'] : 'Besucher ' . $i,
        $k !== null ? $k['email'] : 'besucher' . $i . '@example.org',
        $texts[$i % count($texts)],
    ]);
}
echo "50 Gästebuch-Einträge angelegt (IDs 7500–7549).\n";

pdo()->commit();

// ---------------------------------------------------------------------------
// 8) Zusammenfassung + Verifikation (Datenbank-Check)
// ---------------------------------------------------------------------------
$zaehler = [
    'Benutzer (160–199)'      => pdo()->query('SELECT COUNT(*) FROM members WHERE member_id BETWEEN 160 AND 199')->fetchColumn(),
    'Mitarbeiter-Verzeichnis' => pdo()->query('SELECT COUNT(*) FROM employees WHERE member_id BETWEEN 160 AND 199')->fetchColumn(),
    'Mitglieder (Abo aktiv)'  => pdo()->query("SELECT COUNT(*) FROM members WHERE member_id BETWEEN 180 AND 199 AND membership_type IN ('jahr','monat')")->fetchColumn(),
    'Reservierungen'          => pdo()->query('SELECT COUNT(*) FROM reservations WHERE reservation_id BETWEEN 9500 AND 9799')->fetchColumn(),
    'Sitzbelegungen'          => pdo()->query('SELECT COUNT(*) FROM reservation_seats WHERE reservation_id BETWEEN 9500 AND 9799')->fetchColumn(),
    'Snack-Positionen'        => pdo()->query('SELECT COUNT(*) FROM reservation_items WHERE reservation_id BETWEEN 9500 AND 9799')->fetchColumn(),
    'Gutscheine'              => pdo()->query('SELECT COUNT(*) FROM vouchers WHERE id BETWEEN 8500 AND 8549')->fetchColumn(),
    'Zahlungen'               => pdo()->query('SELECT COUNT(*) FROM payments WHERE reservation_id BETWEEN 9500 AND 9799')->fetchColumn(),
    'Rechnungen'              => pdo()->query('SELECT COUNT(*) FROM invoices WHERE reservation_id BETWEEN 9500 AND 9799')->fetchColumn(),
    'Gästebuch-Einträge'      => pdo()->query('SELECT COUNT(*) FROM reviews WHERE id BETWEEN 7500 AND 7549')->fetchColumn(),
];
echo "\n--- seed_bulk abgeschlossen (Datenbank-Check) ---\n";
foreach ($zaehler as $name => $n) {
    printf("%-24s %4d\n", $name, (int)$n);
}
echo "\nNeue Konten (Logindaten wie gewohnt in test_credentials.md):\n";
echo "  Mitglieder  : mitglied01@example.org … mitglied20@example.org / {$PW_KUNDE}  [kunde, bis 31.12.2050]\n";
echo "  Staff       : LDAP only — 01_ldap_accounts.md (no local DB staff seeds)\n";
