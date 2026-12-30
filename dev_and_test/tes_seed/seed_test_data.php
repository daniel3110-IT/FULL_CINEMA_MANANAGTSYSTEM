<?php

/**
 * CLI: Testdaten-Seeding (Rev. 8, Phase 6).
 *
 * Aufruf:  php dev_and_test/tes_seed/seed_test_data.php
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
 * - Rev. 93: the main test account (ID 100 — „Test“ / test@example.org) is an
 *   active CineClub member (year) with the highest loyalty tier — Platinum,
 *   999999 loyalty points (re-seeded on every run).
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

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/auth.php';

$PASSWORT = 'Kunde#2026x';   // Rev. 30.3: starkes Demo-Passwort (11 Zeichen: Groß/Klein/Zahl/Sonderzeichen) – siehe test_credentials.md

$testBenutzer = [
    [100, 'test@example.org',           'Test',          'kunde'],   // Rev. 16: dokumentiertes Haupt-Testkonto (Login: Test/test)
    // Rev. 94: every demo customer/member gets a real username (Benutzername)
    // in members.name — login accepts the username OR the email address
    // (controllers/login.php: WHERE email = ? OR name = ?).
    [101, 'anna.beispiel@example.org',  'anna.beispiel',  'kunde'],
    [102, 'bernd.mueller@example.org',  'bernd.mueller',  'kunde'],
    [103, 'carla.schmidt@example.org',  'carla.schmidt',  'kunde'],
    [104, 'david.hoffmann@example.org', 'david.hoffmann', 'kunde'],
    [105, 'eva.testadmin@example.org',  'eva.testadmin',  'mgmt'],
];
$testEmailsSql = "'" . implode("','", array_map(static fn (array $b): string => $b[1], $testBenutzer)) . "'";


// --- 1) Clean up old test data (FK-safe order) ----------------
pdo()->beginTransaction();
try {
    $cleanup = [
        'DELETE FROM reservation_items WHERE reservation_id BETWEEN 9001 AND 9099',
        'DELETE rp FROM reservation_seats rp
         JOIN reservations r ON r.reservation_id = rp.reservation_id
         WHERE r.reservation_id BETWEEN 9001 AND 9099',
        'DELETE FROM vouchers WHERE id BETWEEN 8001 AND 8099',
        'DELETE FROM reservations WHERE reservation_id BETWEEN 9001 AND 9099',
        'DELETE FROM reviews WHERE id BETWEEN 7001 AND 7099',
        "DELETE FROM login_attempts WHERE email IN ($testEmailsSql)",
        'DELETE FROM audit_log WHERE member_id BETWEEN 100 AND 105',
        // Rev. 93: the main test account (ID 100) is re-seeded as a Platinum
        // member with 999999 points on every run.
        'DELETE FROM subscriptions WHERE member_id BETWEEN 100 AND 105',
        'DELETE FROM loyalty_points WHERE member_id BETWEEN 100 AND 105',
        'DELETE FROM members WHERE member_id BETWEEN 100 AND 105',
    ];
    foreach ($cleanup as $sql) {
        pdo()->query($sql);
    }

    // --- 2) 5 Testbenutzer (fixe IDs 101–105, argon2id-Hash) -------------
    $hash = passwort_hashen($PASSWORT);
    $stmt = pdo()->prepare(
        'INSERT INTO members (member_id, email, name, password_hash, role, is_active)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    foreach ($testBenutzer as [$id, $email, $name, $rolle]) {
        $stmt->execute([$id, $email, $name, $hash, $rolle]);
    }

    // --- 2b) Rev. 93: main test account (ID 100) — active CineClub member,
    // highest loyalty tier (Platinum) with 999999 points. ---------------------
    $aboSeit = date('Y-m-d', strtotime('-365 days'));
    pdo()->prepare(
        'UPDATE members
            SET membership_type = ?, member_since = ?, member_until = ?,
                loyalty_points_balance = ?, loyalty_tier = ?
          WHERE member_id = ?'
    )->execute(['jahr', $aboSeit, '2050-12-31', 999999, 'platinum', 100]);
    pdo()->prepare(
        'INSERT INTO subscriptions
            (member_id, type, status, start_date, valid_until, price, transaction_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        100, 'jahr', 'aktiv', $aboSeit, '2050-12-31',
        (float)konfiguration('mitglied_preis_jahr', '49.00'), 'SEED-TEST-100',
    ]);
    pdo()->prepare(
        'INSERT INTO loyalty_points (member_id, points, source, note)
         VALUES (?, ?, ?, ?)'
    )->execute([100, 999999, 'bonus', 'Main test account (Rev. 93)']);

    pdo()->commit();
} catch (PDOException $e) {
    pdo()->rollBack();
    fwrite(STDERR, 'Seeding fehlgeschlagen (Cleanup/Benutzer): ' . $e->getMessage() . "\n");
    exit(1);
}
printf("6 Testbenutzer angelegt (ID 100–105 inkl. Haupt-Testkonto „Test“, Passwort: %s).\n", $PASSWORT);

// Rev. 94: verify the main test account membership right after the commit —
// prints the real DB state of member 100 on every run (diagnosis aid).
$aboPruef = pdo()->query(
    'SELECT membership_type, member_until, loyalty_tier, loyalty_points_balance
       FROM members WHERE member_id = 100'
)->fetch(PDO::FETCH_ASSOC);
if (is_array($aboPruef) && (string)($aboPruef['membership_type'] ?? 'keine') !== 'keine') {
    printf(
        "Haupt-Testkonto „Test“ (ID 100): Mitgliedschaft %s bis %s · Stufe %s · %d Punkte.\n",
        (string)$aboPruef['membership_type'],
        (string)($aboPruef['member_until'] ?? '–'),
        (string)($aboPruef['loyalty_tier'] ?? '–'),
        (int)($aboPruef['loyalty_points_balance'] ?? 0)
    );
} else {
    fwrite(STDERR, "WARNUNG: Haupt-Testkonto (ID 100) hat KEINE aktive Mitgliedschaft – Rev.-93-Block prüfen.\n");
}

// --- 3) Helfer ------------------------------------------------------------

/** Seat price map per hall ('R-S' => price incl. couple surcharge). */
function sitzePreisKarte(int $saalId, float $zuschlag): array
{
    $stmt = pdo()->prepare(
        'SELECT p.seat_row, p.seat_column, k.price, p.seat_type
         FROM seats p JOIN seat_classes k ON k.seat_class_id = p.seat_class_id
         WHERE p.hall_id = ?'
    );
    $stmt->execute([$saalId]);
    $karte = [];
    while ($zeile = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null)) {
        $preis = (float)$zeile['price'];
        if ((string)$zeile['seat_type'] === 'paar') {
            $preis += $zuschlag;
        }
        $karte[$zeile['seat_row'] . '-' . $zeile['seat_column']] = $preis;
    }
    return $karte;
}

/**
 * Find the next upcoming screening with enough free seats.
 * Optional: force a specific hall and/or couple seats.
 *
 * @return array{screening_id:int, hall_id:int, seats:list<string>}|null
 */
function findeVorstellung(int $benoetigteSitze, ?int $saalWunsch = null, bool $paarErwuenscht = false): ?array
{
    if ($saalWunsch !== null) {
        $stmt = pdo()->prepare(
            'SELECT screening_id, hall_id FROM screenings
             WHERE date >= CURDATE() AND hall_id = ? ORDER BY screening_id'
        );
        $stmt->execute([$saalWunsch]);
        $vorstellungen = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $vorstellungen = pdo()->query(
            'SELECT screening_id, hall_id FROM screenings
             WHERE date >= CURDATE() ORDER BY screening_id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    $paarBedingung = $paarErwuenscht ? " AND p.seat_type = 'paar'" : '';
    foreach ($vorstellungen as $vo) {
        $idSaal = (int)$vo['hall_id'];
        $auffId = (int)$vo['screening_id'];
        $stmt = pdo()->prepare(
            'SELECT CONCAT(p.seat_row, \'-\', p.seat_column) AS schluessel
             FROM seats p
             LEFT JOIN reservation_seats b
               ON b.screening_id = ? AND b.seat_row = p.seat_row AND b.seat_column = p.seat_column
             WHERE p.hall_id = ?' . $paarBedingung . ' AND b.reservation_id IS NULL
             ORDER BY p.seat_row, p.seat_column
             LIMIT ' . $benoetigteSitze
        );
        $stmt->execute([$auffId, $idSaal]);
        $sitze = [];
        while ($s = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null)) {
            $sitze[] = (string)$s['schluessel'];
        }
        if (count($sitze) === $benoetigteSitze) {
            return ['screening_id' => $auffId, 'hall_id' => $idSaal, 'seats' => $sitze];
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
    $stmt = pdo()->prepare('SELECT name, email FROM members WHERE member_id = ?');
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
        $stmt = pdo()->prepare('SELECT price FROM snacks WHERE id = ? AND is_active = 1');
        $stmt->execute([$snackId]);
        $artikel = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        if ($artikel === null) {
            return 'Snack #' . $snackId . ' ist nicht (mehr) im Sortiment.';
        }
        $positionen[] = ['id' => $snackId, 'quantity' => (int)$menge, 'unit_price' => (float)$artikel['price']];
        $snackSumme += round((float)$artikel['price'] * (int)$menge, 2);
    }

    // Voucher discount (server-side, never trust the client)
    $rabatt = 0.0;
    $gutscheinId = null;
    if ($gutschein !== null) {
        $gutscheinId = (int)$gutschein['id'];
        $wert = (float)$gutschein['value'];
        $zwischen = $summe + $snackSumme;
        $rabatt = (string)$gutschein['type'] === 'prozent'
            ? $zwischen * $wert / 100.0
            : min($wert, $zwischen);
        $rabatt = round(min($rabatt, $zwischen), 2);
    }
    $gesamt = round(max(0.0, $summe + $snackSumme - $rabatt), 2);

    pdo()->beginTransaction();
    try {
        $status = 'reserviert';
        $stmt = pdo()->prepare(
            'INSERT INTO reservations
                (reservation_id, screening_id, member_id, name, mail, quantity, status, total_price, voucher_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $resId,
            $auffuehrungId,
            $benutzerId,
            $konto['name'],
            $konto['email'],
            $anzahl,
            $status,
            $gesamt,
            $gutscheinId,
        ]);

        foreach ($sitze as $schluessel) {
            [$reihe, $spalte] = array_map('intval', explode('-', $schluessel));
            $stmt = pdo()->prepare(
                'INSERT INTO reservation_seats (reservation_id, screening_id, seat_row, seat_column)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$resId, $auffuehrungId, $reihe, $spalte]);
        }

        foreach ($positionen as $pos) {
            $stmt = pdo()->prepare(
                'INSERT INTO reservation_items (reservation_id, snack_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)'
            );
            $posId = (int)$pos['id'];
            $posMenge = (int)$pos['quantity'];
            $posPreis = (float)$pos['unit_price'];
            $stmt->execute([$resId, $posId, $posMenge, $posPreis]);
        }

        if ($gutscheinId !== null) {
            $stmt = pdo()->prepare(
                "UPDATE vouchers SET status = 'eingeloest', redeemed_at = NOW(), reservation_id = ?
                 WHERE id = ? AND status = 'offen'"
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
    "INSERT INTO vouchers (id, member_id, code, type, value, status) VALUES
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
    [9004, 104, 1, 2, false, [], ['id' => 8001, 'type' => 'betrag', 'value' => 10.0],
        'Buchung mit Gutschein (David, Betrag 10 €)'],
    [9005, 104, 1, 1, false, [], ['id' => 8002, 'type' => 'prozent', 'value' => 15.0],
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
            $vo['screening_id'],
            $vo['hall_id'],
            $vo['seats'],
            $snacks,
            $gutschein
        );
        $ergebisse[] = $hinweis === null
            ? $label . ' … OK (Vorstellung #' . $vo['screening_id'] . ', Sitze ' . implode(', ', $vo['seats']) . ')'
            : $label . ' … ' . $hinweis;
    } catch (\Throwable $t) {
        $ergebisse[] = $label . ' … FEHLER: ' . $t->getMessage();
        // Rev. 94: do NOT use the word "fehlgeschlagen" here — seed_all.php
        // captures stderr (2>&1) and aborts the whole chain on that word, so a
        // single skipped booking scenario stopped every later seeder.
        error_log('seed_test_data: Szenario ' . $resId . ' FEHLER: ' . $t->getMessage());
    }
}

// Stornierte Reservierung (9006): ohne Sitze – Storno gibt sie frei.
$eingefuegt = pdo()->query(
    "INSERT INTO reservations
        (reservation_id, screening_id, member_id, name, mail, quantity, status, total_price)
     SELECT 9006, a.screening_id, 101, 'Anna Beispiel', 'anna.beispiel@example.org',
            1, 'storniert', NULL
     FROM screenings a
     WHERE a.date >= CURDATE()
     ORDER BY a.screening_id
     LIMIT 1"
);
$ergebisse[] = $eingefuegt !== false && $eingefuegt->rowCount() > 0
    ? 'Stornierte Reservierung (Anna, #9006) … OK'
    : 'Stornierte Reservierung … ÜBERSPRUNGEN (keine zukünftige Vorstellung)';

// --- 6) Guestbook reviews (3 users, fixed IDs 7001–7003) --------------
pdo()->query(
    "INSERT INTO reviews (id, name, mail, text) VALUES
     (7001, 'Anna Beispiel', 'anna.beispiel@example.org',
      'Tolles Saalbild und bequeme Pärchensitze – kommen gerne wieder!'),
     (7002, 'Bernd Müller', 'bernd.mueller@example.org',
      'Die Preview-Vorpremiere war der Hit; Popcorn ist im Kino nun einmal etwas teuer.'),
     (7003, 'Carla Schmidt', 'carla.schmidt@example.org',
      'Kombi-Paket super einfach gebaut, der vouchers flutscht im Checkout weg.')"
);

// --- 7) LoginVersuch entries (rate-limiting demo) ------------------------
// Important: all timestamps older than 15 minutes → NO rate lockout for
// the test accounts (lock threshold: 5 failed attempts in 15 minutes).
pdo()->query(
    "INSERT INTO login_attempts (email, ip_address, success, created_at) VALUES
     ('anna.beispiel@example.org',  '192.0.2.11', 0, NOW() - INTERVAL 30 MINUTE),
     ('anna.beispiel@example.org',  '192.0.2.11', 0, NOW() - INTERVAL 25 MINUTE),
     ('anna.beispiel@example.org',  '192.0.2.11', 0, NOW() - INTERVAL 20 MINUTE),
     ('anna.beispiel@example.org',  '192.0.2.11', 1, NOW() - INTERVAL 18 MINUTE),
     ('david.hoffmann@example.org', '192.0.2.14', 0, NOW() - INTERVAL 22 MINUTE)"
);

// --- 8) AenderungsLog entries (audit demo, all by Eva #105) ------------
pdo()->query(
    "INSERT INTO audit_log (member_id, action, object, detail) VALUES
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
