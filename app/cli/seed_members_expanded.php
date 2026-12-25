<?php

/**
 * CLI: Expanded member seed (Rev. 63, Pillar B).
 *
 * Call:  php app/cli/seed_members_expanded.php
 *
 * Creates (IDEMPOTENT – fixed ID range 2001–2150, cleanup → re-insert):
 *   2001–2006  6 documented edge-case accounts (standard / VIP / platinum /
 *              minor / expired / inactive) — logins in test_credentials.md §13
 *   2007–2150  144 generic CineClub members (diverse cities, genres, tiers)
 *   plus: MitgliedAbo rows, TreuePunkte history, MitgliedPraemie vouchers,
 *   Merkliste (3–8 films per member), FilmJournal (2–12 entries per member),
 *   Sitzpraeferenz + MitgliedPraeferenz (every 5th member), 5 GruppenBuchung
 *   groups with participants and seat blocks.
 *
 * Password of ALL accounts: Kunde#2026x (fictional demo data, Rev. 30.3 policy).
 * Requires the Rev. 63 schema block from app/sql/cinehausdb.sql.
 * Deterministic via mt_srand(20261220); native PDO via pdo().
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_members_expanded.php\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/auth.php';          // passwort_hashen()
require __DIR__ . '/../includes/member_center.php'; // mitglied_qr_berechnen()

try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB-Verbindung fehlgeschlagen: ' . $t->getMessage() . "\n");
    exit(1);
}

const REV63_PW_KUNDE = 'Kunde#2026x';

mt_srand(20261220);
$pdo = pdo();
$heute = new DateTimeImmutable('today');

// --- 0) Cleanup of own ID range (FK-safe order) ------------
$cleanup = [
    'DELETE FROM group_bookings WHERE creator_member_id BETWEEN 2001 AND 2150',
    'DELETE FROM film_journal WHERE member_id BETWEEN 2001 AND 2150',
    'DELETE FROM watchlist WHERE member_id BETWEEN 2001 AND 2150',
    'DELETE FROM seat_preferences WHERE member_id BETWEEN 2001 AND 2150',
    'DELETE FROM member_preferences WHERE member_id BETWEEN 2001 AND 2150',
    'DELETE FROM member_rewards WHERE member_id BETWEEN 2001 AND 2150',
    'DELETE FROM loyalty_points WHERE member_id BETWEEN 2001 AND 2150',
    'DELETE FROM subscriptions WHERE member_id BETWEEN 2001 AND 2150',
    "DELETE FROM login_attempts WHERE email LIKE '%.mitglied@example.org'"
        . " OR email LIKE 'mitglied20%@example.org'",
    'DELETE FROM audit_log WHERE member_id BETWEEN 2001 AND 2150',
    'DELETE FROM members WHERE member_id BETWEEN 2001 AND 2150',
];

$pdo->beginTransaction();
try {
    foreach ($cleanup as $sql) {
        $pdo->exec($sql);
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_members_expanded: Cleanup fehlgeschlagen: ' . $e->getMessage() . "\n"
        . "Hinweis: Rev.-63-Schema fehlt? -> sudo mariadb -u root < app/sql/cinehausdb.sql\n");
    exit(1);
}

// --- Shared helpers ----------------------------------------------------------
$stufeFuerPunkte = static function (int $punkte): string {
    if ($punkte >= 4000) {
        return 'platinum';
    }
    if ($punkte >= 1500) {
        return 'gold';
    }
    if ($punkte >= 500) {
        return 'silver';
    }
    return 'bronze';
};

$hash = passwort_hashen(REV63_PW_KUNDE);
$pJahr = (float)konfiguration('mitglied_preis_jahr', '49.00');
$pMonat = (float)konfiguration('mitglied_preis_monat', '4.90');

$insBen = $pdo->prepare(
    'INSERT INTO members (member_id, email, name, password_hash, role, is_active, customer_number,
                           date_of_birth, phone, street, postal_code, city, country, preferred_hall_id,
                           favorite_genres, language_preference, accessibility, newsletter_opt_in,
                           push_opt_in, membership_id, qr_membership_code, loyalty_tier,
                           loyalty_points_balance, membership_type, member_since, member_until)
     VALUES (?, ?, ?, ?, \'kunde\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$insAbo = $pdo->prepare(
    'INSERT INTO subscriptions (member_id, type, status, start_date, valid_until, price, transaction_id)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);

/** @var list<array{0:int,1:int,2:int|null}> $mitglieder [ID, Punkte, Wunsch-Saal] */
$mitglieder = [];

// --- 1) Six documented edge-case accounts (IDs 2001–2006) -------------------
// [ID, Email, Name, Punkte, Mitgliedschaft, Aktiv, Geburtsdatum, Ort, PLZ, Sprache]
$spezial = [
    // Rev. 94: name = Benutzername (email local part) — username OR email login.
    [2001, 'standard.mitglied@example.org', 'standard.mitglied',  120,  'jahr',  1,
        '1990-03-15', 'Frankfurt am Main', '60311', 'DE'],
    [2002, 'vip.mitglied@example.org',      'vip.mitglied',       2300, 'jahr',  1,
        '1985-07-22', 'Bad Homburg',       '61348', 'OV'],
    [2003, 'platinum.mitglied@example.org', 'platinum.mitglied',  5200, 'jahr',  1,
        '1978-11-02', 'Frankfurt am Main', '60311', 'OmU'],
    [2004, 'minor.mitglied@example.org',    'minor.mitglied',     40,   'keine', 1,
        '2012-05-14', 'Nidderau',          '61194', 'DE'],
    [2005, 'expired.mitglied@example.org',  'expired.mitglied',   800,  'jahr',  1,
        '1968-01-30', 'Hanau',             '63450', 'DE'],
    [2006, 'inactive.mitglied@example.org', 'inactive.mitglied',  0,    'keine', 0,
        '1995-09-09', 'Offenbach am Main', '63065', 'DE'],
];
foreach ($spezial as [$id, $email, $name, $punkte, $mitg, $aktiv, $dob, $ort, $plz, $sprache]) {
    $mitgliederId = sprintf('CH-M-%06d', $id);
    $seit = null;
    $bis = null;
    if ($mitg !== 'keine') {
        $seit = $id === 2005
            ? $heute->modify('-730 days')->format('Y-m-d')
            : $heute->modify('-180 days')->format('Y-m-d');
        $bis = $id === 2005
            ? $heute->modify('-60 days')->format('Y-m-d')
            : $heute->modify('+185 days')->format('Y-m-d');
    }
    $saal = $id === 2003 ? 7 : ($id === 2002 ? 1 : null);
    $insBen->execute([
        $id, $email, $name, $hash, $aktiv, sprintf('K-%06d', $id), $dob,
        sprintf('069 %08d', mt_rand(10000000, 99999999)),
        'Kinostraße ' . mt_rand(1, 99), $plz, $ort, 'DE', $saal,
        $id % 2 === 0 ? '["Sci-Fi","Action"]' : '["Drama","Komödie"]',
        $sprache, null,
        $id === 2002 ? 1 : 0, $id === 2002 ? 1 : 0,
        $mitgliederId, mitglied_qr_berechnen($mitgliederId),
        $stufeFuerPunkte($punkte), $punkte,
        $mitg, $seit, $bis,
    ]);
    if ($mitg !== 'keine') {
        $insAbo->execute([
            $id, 'jahr', $id === 2005 ? 'abgelaufen' : 'aktiv',
            $seit, $bis, $pJahr, 'SEED-EXPAND-' . $id,
        ]);
    }
    $mitglieder[] = [$id, $punkte, $saal];
}
printf("6 Edge-Case-Konten angelegt (IDs 2001–2006, Passwort: %s).\n", REV63_PW_KUNDE);

// --- 2) 144 generic CineClub members (IDs 2007–2150) -------------------------
$vornamen = ['Anna', 'Lukas', 'Marie', 'Felix', 'Sophie', 'Jonas', 'Emma', 'Leon',
    'Hannah', 'Paul', 'Lea', 'Finn', 'Laura', 'Max', 'Clara', 'David', 'Nina', 'Tim',
    'Julia', 'Erik'];
$nachnamen = ['Schneider', 'Weber', 'Fischer', 'Wagner', 'Becker', 'Hoffmann',
    'Schäfer', 'Koch', 'Bauer', 'Richter', 'Klein', 'Wolf', 'Schröder', 'Neumann',
    'Schwarz', 'Zimmermann', 'Braun', 'Krüger', 'Hofmann', 'Lange'];
$orte = [['Frankfurt am Main', '60311'], ['Bad Homburg', '61348'], ['Nidderau', '61194'],
    ['Hanau', '63450'], ['Offenbach am Main', '63065'], ['Friedberg', '61169'],
    ['Oberursel', '61440'], ['Maintal', '63477'], ['Bruchköbel', '63486'],
    ['Karben', '61184']];
$strassen = ['Bahnhofstraße', 'Hauptstraße', 'Gartenweg', 'Lindenallee',
    'Schillerstraße', 'Goethestraße', 'Ringstraße', 'Am Park', 'Marktplatz', 'Uferweg'];
$genrePool = ['Action', 'Sci-Fi', 'Drama', 'Komödie', 'Horror', 'Animation',
    'Thriller', 'Fantasy', 'Dokumentation', 'Familie'];
$sprachPool = ['DE', 'DE', 'DE', 'OV', 'OmU', 'Dubbed'];
$barrierePool = ['rollstuhl', 'hoerbeeintraechtigt', 'sehbeeintraechtigt', 'untertitel_noetig'];

for ($n = 1; $n <= 144; $n++) {
    $id = 2006 + $n;                                  // 2007–2150
    // Rev. 94: username = email local part (mitglied2007 … mitglied2150) so the
    // generic CineClub demo members can log in with username OR email.
    $name = sprintf('mitglied%04d', $id);
    $punkte = match (true) {
        mt_rand(1, 100) <= 60 => mt_rand(0, 400),
        mt_rand(1, 100) <= 60 => mt_rand(400, 1499),
        mt_rand(1, 100) <= 60 => mt_rand(1500, 3999),
        default               => mt_rand(4000, 6000),
    };
    // 10 deterministic minors (n % 14 === 0): birth years 2010–2013 (FSK edge)
    $dob = $n % 14 === 0
        ? sprintf('201%d-%02d-%02d', mt_rand(0, 3), mt_rand(1, 12), mt_rand(1, 28))
        : sprintf('%d-%02d-%02d', mt_rand(1962, 2001), mt_rand(1, 12), mt_rand(1, 28));
    $m = mt_rand(1, 100);
    $mitg = $m <= 30 ? 'jahr' : ($m <= 45 ? 'monat' : 'keine');
    $seit = null;
    $bis = null;
    if ($mitg !== 'keine') {
        $seit = $heute->modify('-' . mt_rand(30, 700) . ' days')->format('Y-m-d');
        $bis = $heute->modify('+' . ($mitg === 'jahr' ? 365 : 30) . ' days')->format('Y-m-d');
    }
    $saal = mt_rand(1, 10) <= 7 ? mt_rand(1, 9) : null;
    $g = $genrePool;
    shuffle($g);
    $favJson = json_encode(array_slice($g, 0, mt_rand(2, 3)), JSON_UNESCAPED_UNICODE);
    [$ort, $plz] = $orte[mt_rand(0, count($orte) - 1)];
    $mitgliederId = sprintf('CH-M-%06d', $id);
    $insBen->execute([
        $id,
        sprintf('mitglied%04d@example.org', $id),
        $name, $hash, 1, sprintf('K-%06d', $id), $dob,
        sprintf('0%d %07d', 60 + ($n % 10), mt_rand(1000000, 9999999)),
        $strassen[mt_rand(0, count($strassen) - 1)] . ' ' . mt_rand(1, 99),
        $plz, $ort, 'DE', $saal,
        $favJson, $sprachPool[mt_rand(0, count($sprachPool) - 1)],
        mt_rand(1, 100) <= 12 ? $barrierePool[mt_rand(0, 3)] : null,
        mt_rand(1, 100) <= 55 ? 1 : 0,
        mt_rand(1, 100) <= 35 ? 1 : 0,
        $mitgliederId, mitglied_qr_berechnen($mitgliederId),
        $stufeFuerPunkte($punkte), $punkte,
        $mitg, $seit, $bis,
    ]);
    if ($mitg !== 'keine') {
        $insAbo->execute([
            $id, $mitg, 'aktiv', $seit, $bis,
            $mitg === 'jahr' ? $pJahr : $pMonat, 'SEED-EXPAND-' . $id,
        ]);
    }
    $mitglieder[] = [$id, $punkte, $saal];
}
echo "144 generische Mitglieder angelegt (IDs 2007–2150).\n";

// --- 3) Watchlist (Merkliste) + movie journal (FilmJournal) -------------------
$filmIds = $pdo->query('SELECT film_id FROM films ORDER BY film_id')
    ->fetchAll(PDO::FETCH_COLUMN);
$merklisteGesamt = 0;
$journalGesamt = 0;
if ($filmIds !== []) {
    $insMerk = $pdo->prepare(
        'INSERT IGNORE INTO watchlist (member_id, film_id, notify) VALUES (?, ?, ?)'
    );
    $notizen = ['Großartiger Filmabend!', 'Starker Soundtrack, tolle Bilder.',
        'Etwas lang, aber sehenswert.', 'Mit Freunden im IMAX gesehen – top.',
        'Ruhiger Film, genau das Richtige.', 'Popcorn war schneller leer als der Film.',
        'Zweite Sichtung – immer noch gut.', 'Absolute Empfehlung!'];
    $insJ = $pdo->prepare(
        'INSERT INTO film_journal (member_id, film_id, visited_at, rating, note)
         VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($mitglieder as [$id, $punkte, $saal]) {
        if ($id === 2006) {
            continue;                                 // inactive account: empty history
        }
        $anzahl = min(mt_rand(3, 8), count($filmIds));
        $keys = (array)array_rand($filmIds, $anzahl);
        foreach ($keys as $k) {
            $insMerk->execute([$id, (int)$filmIds[$k], mt_rand(1, 100) <= 70 ? 1 : 0]);
            $merklisteGesamt++;
        }
        $anzahl = min(mt_rand(2, 12), count($filmIds));
        $keys = (array)array_rand($filmIds, $anzahl);
        foreach ($keys as $k) {
            $datum = $heute->modify('-' . mt_rand(10, 900) . ' days')->format('Y-m-d');
            $bew = mt_rand(1, 100) <= 85 ? mt_rand(1, 5) : null;
            $notiz = mt_rand(1, 100) <= 40
                ? $notizen[mt_rand(0, count($notizen) - 1)] : null;
            $insJ->execute([$id, (int)$filmIds[$k], $datum, $bew, $notiz]);
            $journalGesamt++;
        }
    }
}
printf("Merkliste: %d Einträge · FilmJournal: %d Einträge.\n", $merklisteGesamt, $journalGesamt);

// --- 4) Seat preferences + preferences (every 5th member) ---------------------
$sitzeSaal = [];
foreach ($pdo->query('SELECT hall_id, seat_row, seat_column FROM seats ORDER BY hall_id, seat_row, seat_column')
    ->fetchAll() as $p) {
    $sitzeSaal[(int)$p['hall_id']][] = [(int)$p['seat_row'], (int)$p['seat_column']];
}
$sitzPrefGesamt = 0;
$praefGesamt = 0;
if ($sitzeSaal !== []) {
    $insSitz = $pdo->prepare(
        'INSERT IGNORE INTO seat_preferences (member_id, hall_id, seat_row, seat_column) VALUES (?, ?, ?, ?)'
    );
    $insPraef = $pdo->prepare(
        'INSERT INTO member_preferences (member_id, preference_type, value, priority)
         VALUES (?, ?, ?, ?)'
    );
    foreach ($mitglieder as $idx => [$id, $punkte, $saal]) {
        if ($idx % 5 !== 0) {
            continue;
        }
        $wunschSaal = $saal ?? (1 + ($idx % 9));
        if (empty($sitzeSaal[$wunschSaal])) {
            continue;
        }
        $seats = $sitzeSaal[$wunschSaal];
        [$r, $c] = $seats[($idx * 3) % count($seats)];
        $insSitz->execute([$id, $wunschSaal, $r, $c]);
        $sitzPrefGesamt++;
        $insPraef->execute([$id, 'auditorium', (string)$wunschSaal, 1]);
        $insPraef->execute([$id, 'genre', $genrePool[$idx % count($genrePool)], 2]);
        $praefGesamt += 2;
    }
}
printf("Sitzpraeferenzen: %d · MitgliedPraeferenz: %d.\n", $sitzPrefGesamt, $praefGesamt);

// --- 5) Loyalty history (TreuePunkte) + reward vouchers (MitgliedPraemie) ----
$punkteGesamt = 0;
$insTp = $pdo->prepare(
    'INSERT INTO loyalty_points (member_id, points, source, note) VALUES (?, ?, ?, ?)'
);
foreach ($mitglieder as [$id, $punkte, $saal]) {
    if ($punkte <= 0) {
        continue;
    }
    $buchung = (int)floor($punkte * 0.6);
    $bonus = $punkte - $buchung;
    if ($buchung > 0) {
        $insTp->execute([$id, $buchung, 'booking', 'Seed Rev. 63: frühere Buchungen']);
        $punkteGesamt++;
    }
    if ($bonus > 0) {
        $insTp->execute([$id, $bonus, 'bonus', 'Seed Rev. 63: Start-/Bonusgutschrift']);
        $punkteGesamt++;
    }
}
$praemienGesamt = 0;
$insMp = $pdo->prepare(
    "INSERT IGNORE INTO member_rewards (member_id, reward_id, code, status, valid_until)
     VALUES (?, ?, ?, 'offen', ?)"
);
$gueltig = $heute->modify('+180 days')->format('Y-m-d');
foreach ($mitglieder as $idx => [$id, $punkte, $saal]) {
    if ($punkte < 500 || $idx % 12 !== 0) {
        continue;
    }
    $insMp->execute([$id, 1 + ($idx % 5), sprintf('CH-LOY-%05d', $id), $gueltig]);
    $praemienGesamt++;
}
printf("TreuePunkte-Historie: %d · Praemien-Gutscheine: %d.\n", $punkteGesamt, $praemienGesamt);

// --- 6) 5 group bookings (GruppenBuchung + Teilnehmer + Sitze) ----------------
$gruppenGesamt = 0;
$teilnehmerGesamt = 0;
$gruppenSitzGesamt = 0;
$vorstellungen = $pdo->query(
    'SELECT screening_id, hall_id FROM screenings WHERE hall_id IS NOT NULL
      ORDER BY screening_id LIMIT 10'
)->fetchAll();
if ($vorstellungen !== []) {
    $ersteller = [2002, 2003, 2010, 2020, 2030];
    $statusFolge = ['offen', 'reserviert', 'bezahlt', 'reserviert', 'bezahlt'];
    $insGrp = $pdo->prepare(
        'INSERT INTO group_bookings (creator_member_id, screening_id, code, title, status,
                                     total_amount)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insTeil = $pdo->prepare(
        'INSERT INTO group_participants (group_id, member_id, name, email, share_amount,
                                        status, joined_at, paid_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insGs = $pdo->prepare(
        'INSERT IGNORE INTO group_seats (group_id, screening_id, seat_row, seat_column)
         VALUES (?, ?, ?, ?)'
    );
    foreach ($ersteller as $g => $erstId) {
        $v = $vorstellungen[$g % count($vorstellungen)];
        $vId = (int)$v['screening_id'];
        $vSaal = (int)$v['hall_id'];
        $anzahl = 3 + ($g % 4);                       // 3..6 participants
        $anteil = 8.50;
        $code = 'GRP-' . strtoupper(substr(hash('sha256', 'REV63GRP|' . $g . '|' . $vId), 0, 6));
        $insGrp->execute([
            $erstId, $vId, $code, 'Gruppenkino #' . ($g + 1),
            $statusFolge[$g], $anzahl * $anteil,
        ]);
        $grpId = (int)$pdo->lastInsertId();
        $gruppenGesamt++;
        for ($t = 0; $t < $anzahl; $t++) {
            $tStatus = $t === 0 ? 'bezahlt'
                : ($t % 3 === 1 ? 'beigetreten' : ($t % 3 === 2 ? 'bezahlt' : 'eingeladen'));
            $jetzt = date('Y-m-d H:i:s');
            $insTeil->execute([
                $grpId, $t === 0 ? $erstId : null,
                'Gruppe ' . ($g + 1) . ' Teilnehmer ' . ($t + 1),
                sprintf('gruppe%d.teil%d@example.org', $g + 1, $t + 1),
                $anteil, $tStatus,
                $tStatus !== 'eingeladen' ? $jetzt : null,
                $tStatus === 'bezahlt' ? $jetzt : null,
            ]);
            $teilnehmerGesamt++;
        }
        if (!empty($sitzeSaal[$vSaal])) {
            $seats = $sitzeSaal[$vSaal];
            for ($s = 0; $s < min(2 + ($g % 3), count($seats)); $s++) {
                [$r, $c] = $seats[($g * 5 + $s) % count($seats)];
                $insGs->execute([$grpId, $vId, $r, $c]);
                $gruppenSitzGesamt++;
            }
        }
    }
}
printf(
    "Gruppenbuchungen: %d · Teilnehmer: %d · Sitze: %d.\n",
    $gruppenGesamt,
    $teilnehmerGesamt,
    $gruppenSitzGesamt
);

$pdo->commit();

// --- 7) Zusammenfassung + Verifikation (Datenbank-Check) ----------------------
$zaehle = static function (string $sql) use ($pdo): int {
    return (int)$pdo->query($sql)->fetchColumn();
};
$zaehler = [
    'Benutzer (2001–2150)' => $zaehle('SELECT COUNT(*) FROM members WHERE member_id BETWEEN 2001 AND 2150'),
    'MitgliederAbo (expand)' => $zaehle('SELECT COUNT(*) FROM subscriptions WHERE member_id BETWEEN 2001 AND 2150'),
    'watchlist' => $zaehle('SELECT COUNT(*) FROM watchlist WHERE member_id BETWEEN 2001 AND 2150'),
    'film_journal' => $zaehle('SELECT COUNT(*) FROM film_journal WHERE member_id BETWEEN 2001 AND 2150'),
    'seat_preferences' => $zaehle('SELECT COUNT(*) FROM seat_preferences WHERE member_id BETWEEN 2001 AND 2150'),
    'member_preferences' => $zaehle('SELECT COUNT(*) FROM member_preferences WHERE member_id BETWEEN 2001 AND 2150'),
    'TreuePunkte (expand)' => $zaehle('SELECT COUNT(*) FROM loyalty_points WHERE member_id BETWEEN 2001 AND 2150'),
    'member_rewards' => $zaehle('SELECT COUNT(*) FROM member_rewards WHERE member_id BETWEEN 2001 AND 2150'),
    'group_bookings' => $zaehle('SELECT COUNT(*) FROM group_bookings WHERE creator_member_id BETWEEN 2001 AND 2150'),
];
$zaehler['group_participants'] = $zaehle(
    'SELECT COUNT(*) FROM group_participants t JOIN group_bookings g'
    . ' ON g.group_id = t.group_id WHERE g.creator_member_id BETWEEN 2001 AND 2150'
);
echo "\n--- seed_members_expanded abgeschlossen (Datenbank-Check) ---\n";
foreach ($zaehler as $name => $n) {
    printf("%-24s %4d\n", $name, (int)$n);
}
echo "\nTest-Logins (alle Passwort " . REV63_PW_KUNDE . ", Details: test_credentials.md §13):\n";
echo "  Standard : standard.mitglied@example.org  [Bronze, aktiv]\n";
echo "  VIP      : vip.mitglied@example.org       [Gold, aktiv]\n";
echo "  Platin   : platinum.mitglied@example.org  [Platinum, aktiv]\n";
echo "  Minor    : minor.mitglied@example.org     [14 Jahre, FSK-Test]\n";
echo "  Abgelaufen: expired.mitglied@example.org  [Abo abgelaufen]\n";
echo "  Inaktiv  : inactive.mitglied@example.org  [Aktiv = 0]\n";
echo "  Generisch: mitglied2007@example.org … mitglied2150@example.org\n";
