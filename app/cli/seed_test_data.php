<?php

/**
 * CLI: Testdaten-Seeding (Rev. 8, Phase 6).
 *
 * Aufruf:  php app/cli/seed_test_data.php
 *
 * - IDEMPOTENT: all test data lives in fixed ID ranges and is
 *   fully rebuilt on each run (delete → re-insert); therefore
 *   repeated runs never create duplicates:
 *     Benutzer 100–105 · Reservierungen 9001–9099 · Gutscheine 8001–8099
 *     · guestbook 7001–7099 · LoginVersuch/AenderungsLog per test account
 * - Demo passwords (Rev. 30.3, client request): 11 chars with upper/lower-
 *   case letters, digits + special chars:  Kunde#2026x  (argon2id hash in the
 *   DB, nie Klartext). Dokumentiert in test_credentials.md.
 *   Dokumentiertes Haupt-Testkonto: Benutzername „Test“ / Passwort „Kunde#2026x“
 *   (login has also accepted usernames instead of email since Rev. 16).
 * - Simulated: single booking, couple-seat booking, combo package (tickets +
 *   snacks), bookings with redeemed voucher (amount & percent),
 *   cancelled reservation, distributed hall occupancy, guestbook reviews,
 *   LoginVersuch entries (older than 15 min → no rate lockout!)
 *   and AenderungsLog entries.
 * - Seats/screenings are determined DYNAMICALLY (free seats from Platz,
 *   upcoming screenings); occupied seats are skipped with a notice.
 * - Web login note: role 'mgmt' is never assigned via the website;
 *   Eva Testadmin (105) is a demo management account for testing.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_test_data.php\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/auth.php';

$PASSWORT = 'Kunde#2026x';   // Rev. 30.3: starkes Demo-Passwort (11 Zeichen: Groß/Klein/Zahl/Sonderzeichen) – siehe test_credentials.md

$testBenutzer = [
    [100, 'test@example.org',           'Test',          'kunde'],   // Rev. 16: dokumentiertes Haupt-Testkonto (Login: Test/test)
    [101, 'anna.beispiel@example.org',  'Anna Beispiel',  'kunde'],
    [102, 'bernd.mueller@example.org',  'Bernd Müller',   'kunde'],
    [103, 'carla.schmidt@example.org',  'Carla Schmidt',  'kunde'],
    [104, 'david.hoffmann@example.org', 'David Hoffmann', 'kunde'],
    [105, 'eva.testadmin@example.org',  'Eva Testadmin',  'mgmt'],
];
$testEmailsSql = "'" . implode("','", array_map(static fn (array $b): string => $b[1], $testBenutzer)) . "'";


// --- 1) Clean up old test data (FK-safe order) ----------------
pdo()->beginTransaction();
try {
    $cleanup = [
        'DELETE FROM Res_position WHERE ID_Reservierung BETWEEN 9001 AND 9099',
        'DELETE rp FROM Res_beinh_Platz rp
         JOIN Reservierung r ON r.ID_Reservierung = rp.ID_Reservierung
         WHERE r.ID_Reservierung BETWEEN 9001 AND 9099',
        'DELETE FROM Gutschein WHERE ID BETWEEN 8001 AND 8099',
        'DELETE FROM Reservierung WHERE ID_Reservierung BETWEEN 9001 AND 9099',
        'DELETE FROM gaestebuch WHERE id BETWEEN 7001 AND 7099',
        "DELETE FROM LoginVersuch WHERE Email IN ($testEmailsSql)",
        'DELETE FROM AenderungsLog WHERE ID_Benutzer BETWEEN 100 AND 105',
        'DELETE FROM Benutzer WHERE ID_Benutzer BETWEEN 100 AND 105',
    ];
    foreach ($cleanup as $sql) {
        pdo()->query($sql);
    }

    // --- 2) 5 Testbenutzer (fixe IDs 101–105, argon2id-Hash) -------------
    $hash = passwort_hashen($PASSWORT);
    $stmt = pdo()->prepare(
        'INSERT INTO Benutzer (ID_Benutzer, Email, Name, PassHash, Rolle, Aktiv)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    foreach ($testBenutzer as [$id, $email, $name, $rolle]) {
        $stmt->execute([$id, $email, $name, $hash, $rolle]);
    }
    pdo()->commit();
} catch (PDOException $e) {
    pdo()->rollBack();
    fwrite(STDERR, 'Seeding fehlgeschlagen (Cleanup/Benutzer): ' . $e->getMessage() . "\n");
    exit(1);
}
printf("6 Testbenutzer angelegt (ID 100–105 inkl. Haupt-Testkonto „Test“, Passwort: %s).\n", $PASSWORT);

// --- 3) Helfer ------------------------------------------------------------

/** Seat price map per hall ('R-S' => price incl. couple surcharge). */
function sitzePreisKarte(int $saalId, float $zuschlag): array
{
    $stmt = pdo()->prepare(
        'SELECT p.Reihe, p.Spalte, k.Preis, p.Sitztyp
         FROM Platz p JOIN Sitzklasse k ON k.ID_Klasse = p.ID_Klasse
         WHERE p.ID_Saal = ?'
    );
    $stmt->execute([$saalId]);
    $karte = [];
    while ($zeile = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null)) {
        $preis = (float)$zeile['Preis'];
        if ((string)$zeile['Sitztyp'] === 'paar') {
            $preis += $zuschlag;
        }
        $karte[$zeile['Reihe'] . '-' . $zeile['Spalte']] = $preis;
    }
    return $karte;
}

/**
 * Find the next upcoming screening with enough free seats.
 * Optional: force a specific hall and/or couple seats.
 *
 * @return array{ID_Auffuehrung:int, ID_Saal:int, seats:list<string>}|null
 */
function findeVorstellung(int $benoetigteSitze, ?int $saalWunsch = null, bool $paarErwuenscht = false): ?array
{
    if ($saalWunsch !== null) {
        $stmt = pdo()->prepare(
            'SELECT ID_Auffuehrung, ID_Saal FROM Auffuehrung
             WHERE Datum >= CURDATE() AND ID_Saal = ? ORDER BY ID_Auffuehrung'
        );
        $stmt->execute([$saalWunsch]);
        $vorstellungen = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $vorstellungen = pdo()->query(
            'SELECT ID_Auffuehrung, ID_Saal FROM Auffuehrung
             WHERE Datum >= CURDATE() ORDER BY ID_Auffuehrung'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    $paarBedingung = $paarErwuenscht ? " AND p.Sitztyp = 'paar'" : '';
    foreach ($vorstellungen as $vo) {
        $idSaal = (int)$vo['ID_Saal'];
        $auffId = (int)$vo['ID_Auffuehrung'];
        $stmt = pdo()->prepare(
            'SELECT CONCAT(p.Reihe, \'-\', p.Spalte) AS schluessel
             FROM Platz p
             LEFT JOIN Res_beinh_Platz b
               ON b.ID_Auffuehrung = ? AND b.Reihe = p.Reihe AND b.Spalte = p.Spalte
             WHERE p.ID_Saal = ?' . $paarBedingung . ' AND b.ID_Reservierung IS NULL
             ORDER BY p.Reihe, p.Spalte
             LIMIT ' . $benoetigteSitze
        );
        $stmt->execute([$auffId, $idSaal]);
        $sitze = [];
        while ($s = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null)) {
            $sitze[] = (string)$s['schluessel'];
        }
        if (count($sitze) === $benoetigteSitze) {
            return ['ID_Auffuehrung' => $auffId, 'ID_Saal' => $idSaal, 'seats' => $sitze];
        }
    }
    return null;
}

/**
 * Book a test reservation with a fixed ID: seats (+ optional snacks and
 * voucher). Prices are ALWAYS computed from DB values (as in live
 * checkout). Returns null on success and a hint text on SKIP
 * (e.g. seat occupied in the meantime → 1062).
 *
 * @param array<int,int> $snacks      Snack-ID => Menge
 * @param array{ID:int,Typ:string,Wert:float}|null $gutschein
 */
function bucheTestreservierung(
    int $resId,
    int $benutzerId,
    int $auffuehrungId,
    int $saalId,
    array $sitze,
    array $snacks = [],
    ?array $gutschein = null
): ?string {
    $zuschlag = (float)konfiguration('paar_zuschlag', '0');
    $karte = sitzePreisKarte($saalId, $zuschlag);

    // Fetch user data (name/email) from the DB.
    $stmt = pdo()->prepare('SELECT Name, Email FROM Benutzer WHERE ID_Benutzer = ?');
    $stmt->execute([$benutzerId]);
    $konto = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
    if ($konto === null) {
        return 'Benutzer #' . $benutzerId . ' existiert nicht.';
    }

    // Sitz-Summe
    $summe = 0.0;
    $anzahl = count($sitze);
    foreach ($sitze as $schluessel) {
        if (!isset($karte[$schluessel])) {
            return 'Sitz „' . $schluessel . '“ existiert in diesem Saal nicht.';
        }
        $summe += $karte[$schluessel];
    }

    // Snack total (active items only, prices from the DB)
    $snackSumme = 0.0;
    $positionen = [];
    foreach ($snacks as $snackId => $menge) {
        $snackId = (int)$snackId;
        $stmt = pdo()->prepare('SELECT Preis FROM Snack WHERE ID = ? AND Aktiv = 1');
        $stmt->execute([$snackId]);
        $artikel = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        if ($artikel === null) {
            return 'Snack #' . $snackId . ' ist nicht (mehr) im Sortiment.';
        }
        $positionen[] = ['ID' => $snackId, 'Anzahl' => (int)$menge, 'Einzelpreis' => (float)$artikel['Preis']];
        $snackSumme += round((float)$artikel['Preis'] * (int)$menge, 2);
    }

    // Voucher discount (server-side, never trust the client)
    $rabatt = 0.0;
    $gutscheinId = null;
    if ($gutschein !== null) {
        $gutscheinId = (int)$gutschein['ID'];
        $wert = (float)$gutschein['Wert'];
        $zwischen = $summe + $snackSumme;
        $rabatt = (string)$gutschein['Typ'] === 'prozent'
            ? $zwischen * $wert / 100.0
            : min($wert, $zwischen);
        $rabatt = round(min($rabatt, $zwischen), 2);
    }
    $gesamt = round(max(0.0, $summe + $snackSumme - $rabatt), 2);

    pdo()->beginTransaction();
    try {
        $status = 'reserviert';
        $stmt = pdo()->prepare(
            'INSERT INTO Reservierung
                (ID_Reservierung, ID_Auffuehrung, ID_Benutzer, Name, Mail, Anzahl, Status, GesamtPreis, ID_Gutschein)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $resId,
            $auffuehrungId,
            $benutzerId,
            $konto['Name'],
            $konto['Email'],
            $anzahl,
            $status,
            $gesamt,
            $gutscheinId,
        ]);

        foreach ($sitze as $schluessel) {
            [$reihe, $spalte] = array_map('intval', explode('-', $schluessel));
            $stmt = pdo()->prepare(
                'INSERT INTO Res_beinh_Platz (ID_Reservierung, ID_Auffuehrung, Reihe, Spalte)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$resId, $auffuehrungId, $reihe, $spalte]);
        }

        foreach ($positionen as $pos) {
            $stmt = pdo()->prepare(
                'INSERT INTO Res_position (ID_Reservierung, ID_Snack, Anzahl, Einzelpreis)
                 VALUES (?, ?, ?, ?)'
            );
            $posId = (int)$pos['ID'];
            $posMenge = (int)$pos['Anzahl'];
            $posPreis = (float)$pos['Einzelpreis'];
            $stmt->execute([$resId, $posId, $posMenge, $posPreis]);
        }

        if ($gutscheinId !== null) {
            $stmt = pdo()->prepare(
                "UPDATE Gutschein SET Status = 'eingeloest', EingeloestAm = NOW(), ID_Reservierung = ?
                 WHERE ID = ? AND Status = 'offen'"
            );
            $stmt->execute([$resId, $gutscheinId]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Gutschein ist nicht (mehr) offen.');
            }
        }

        pdo()->commit();
        return null;
    } catch (PDOException $e) {
        pdo()->rollBack();
        // Rev. 52 (B-04): driver code 1062 is in errorInfo[1], not in getCode().
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            return 'Sitz zwischenzeitlich belegt – Buchung übersprungen.';
        }
        throw $e;
    } catch (RuntimeException $e) {
        pdo()->rollBack();
        return $e->getMessage();
    }
}

// --- 4) Test-Gutscheine (fixe IDs 8001–8003) -------------------------------
// 8001/8002 are redeemed below in the booking scenarios (amount & percent);
// 8003 stays OPEN for live tests (e.g. combo builder checkout).
pdo()->query(
    "INSERT INTO Gutschein (ID, ID_Benutzer, Code, Typ, Wert, Status) VALUES
     (8001, 104, 'CH-TEST01-BETRAG',  'betrag',  10.00, 'offen'),
     (8002, 104, 'CH-TEST02-PROZENT', 'prozent', 15.00, 'offen'),
     (8003, 101, 'CH-TEST03-OFFEN',   'betrag',   5.00, 'offen')"
);

// --- 5) Simulated bookings (distributed halls, fixed reservation IDs) ----
// [ResId, user, seats, hall request, couple seats, snacks (ID=>qty), voucher, label]
$szenarien = [
    [9001, 101, 2, 1, false, [], null,
        'Einzelbuchung (Anna, 2 Sitze, Großer Saal 1)'],
    [9002, 102, 2, 2, true, [], null,
        'Pärchensitz-Buchung (Bernd, 2 Pärchensitze, Großer Saal 2)'],
    [9003, 103, 1, 3, false, [27 => 2, 2 => 2], null,
        'Kombi-Paket (Carla: 1 Ticket + 2× Popcorn mittel + 2× Cola 0,5 l)'],
    [9004, 104, 1, 2, false, [], ['ID' => 8001, 'Typ' => 'betrag', 'Wert' => 10.0],
        'Buchung mit Gutschein (David, Betrag 10 €)'],
    [9005, 104, 1, 1, false, [], ['ID' => 8002, 'Typ' => 'prozent', 'Wert' => 15.0],
        'Buchung mit Gutschein (David, 15 %)'],
    [9007, 103, 1, 4, false, [], null,
        'Kleiner Saal (Carla, Saal 4 – Verteilung der Saalauslastung)'],
    [9008, 102, 2, 1, false, [], null,
        'Vorstellungsbuchung (Bernd, 2 Sitze, Großer Saal 1)'],
];

$ergebisse = [];
foreach ($szenarien as [$resId, $benId, $sitzeAnzahl, $saalWunsch, $paar, $snacks, $gutschein, $label]) {
    // Robustness (Rev. 8): every scenario is protected individually – one
    // unexpected error in a booking must not stop the rest of the seeding
    // (guestbook, LoginVersuch, AenderungsLog).
    try {
        $vo = findeVorstellung($sitzeAnzahl, $saalWunsch, $paar);
        if ($vo === null) {
            $ergebisse[] = $label . ' … ÜBERSPRUNGEN (keine freien Sitze/Vorstellung)';
            continue;
        }
        $hinweis = bucheTestreservierung(
            $resId,
            $benId,
            $vo['ID_Auffuehrung'],
            $vo['ID_Saal'],
            $vo['seats'],
            $snacks,
            $gutschein
        );
        $ergebisse[] = $hinweis === null
            ? $label . ' … OK (Vorstellung #' . $vo['ID_Auffuehrung'] . ', Sitze ' . implode(', ', $vo['seats']) . ')'
            : $label . ' … ' . $hinweis;
    } catch (\Throwable $t) {
        $ergebisse[] = $label . ' … FEHLER: ' . $t->getMessage();
        error_log('seed_test_data: Szenario ' . $resId . ' fehlgeschlagen: ' . $t->getMessage());
    }
}

// Stornierte Reservierung (9006): ohne Sitze – Storno gibt sie frei.
$eingefuegt = pdo()->query(
    "INSERT INTO Reservierung
        (ID_Reservierung, ID_Auffuehrung, ID_Benutzer, Name, Mail, Anzahl, Status, GesamtPreis)
     SELECT 9006, a.ID_Auffuehrung, 101, 'Anna Beispiel', 'anna.beispiel@example.org',
            1, 'storniert', NULL
     FROM Auffuehrung a
     WHERE a.Datum >= CURDATE()
     ORDER BY a.ID_Auffuehrung
     LIMIT 1"
);
$ergebisse[] = $eingefuegt !== false && $eingefuegt->rowCount() > 0
    ? 'Stornierte Reservierung (Anna, #9006) … OK'
    : 'Stornierte Reservierung … ÜBERSPRUNGEN (keine zukünftige Vorstellung)';

// --- 6) Guestbook reviews (3 users, fixed IDs 7001–7003) --------------
pdo()->query(
    "INSERT INTO gaestebuch (id, name, mail, text) VALUES
     (7001, 'Anna Beispiel', 'anna.beispiel@example.org',
      'Tolles Saalbild und bequeme Pärchensitze – kommen gerne wieder!'),
     (7002, 'Bernd Müller', 'bernd.mueller@example.org',
      'Die Preview-Vorpremiere war der Hit; Popcorn ist im Kino nun einmal etwas teuer.'),
     (7003, 'Carla Schmidt', 'carla.schmidt@example.org',
      'Kombi-Paket super einfach gebaut, der Gutschein flutscht im Checkout weg.')"
);

// --- 7) LoginVersuch entries (rate-limiting demo) ------------------------
// Important: all timestamps older than 15 minutes → NO rate lockout for
// the test accounts (lock threshold: 5 failed attempts in 15 minutes).
pdo()->query(
    "INSERT INTO LoginVersuch (Email, IP, Erfolg, Zeit) VALUES
     ('anna.beispiel@example.org',  '192.0.2.11', 0, NOW() - INTERVAL 30 MINUTE),
     ('anna.beispiel@example.org',  '192.0.2.11', 0, NOW() - INTERVAL 25 MINUTE),
     ('anna.beispiel@example.org',  '192.0.2.11', 0, NOW() - INTERVAL 20 MINUTE),
     ('anna.beispiel@example.org',  '192.0.2.11', 1, NOW() - INTERVAL 18 MINUTE),
     ('david.hoffmann@example.org', '192.0.2.14', 0, NOW() - INTERVAL 22 MINUTE)"
);

// --- 8) AenderungsLog entries (audit demo, all by Eva #105) ------------
pdo()->query(
    "INSERT INTO AenderungsLog (ID_Benutzer, Aktion, Objekt, Detail) VALUES
     (105, 'testdaten_seeding',        'seed_test_data.php', 'Testdaten-Seeding durchgelaufen'),
     (105, 'film_geaendert',           'Demo-Eintrag',       'Simulierter Audit-Eintrag (Phase 6)'),
     (105, 'snack_aktiv_geaendert',    'Demo-Artikel',       'Simulierter Audit-Eintrag (Phase 6)'),
     (105, 'gutschein_status_geaendert', 'CH-TEST01-BETRAG', 'Simulierter Audit-Eintrag (Phase 6)')"
);

// --- 9) Zusammenfassung ----------------------------------------------------
echo "\n--- Testdaten-Seeding abgeschlossen ---\n";
foreach ($ergebisse as $zeile) {
    echo '  ' . $zeile . "\n";
}
printf("\nEinheitliches Testpasswort (argon2id in der DB): %s\n", $PASSWORT);
echo "Kunden : anna.beispiel@example.org · bernd.mueller@example.org\n";
echo "         carla.schmidt@example.org · david.hoffmann@example.org\n";
echo "_mgmt  : eva.testadmin@example.org\n";
echo "Test-Gutscheine: CH-TEST01-BETRAG (10 €) · CH-TEST02-PROZENT (15 %) – eingelöst in #9004/#9005\n";
echo "                 CH-TEST03-OFFEN (5 €, Anna) – offen für Live-Tests (Kombi-Builder)\n";
echo "Login-Seite: index.php?seite=login – danach „Mein Konto“ bzw. Admin-Interface.\n";
