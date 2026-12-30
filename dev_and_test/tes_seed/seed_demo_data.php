<?php

/**
 * CLI: demo data for administration/statistics (Rev. 16, client request:
 * "100–150 records: accounts, transactions, etc.").
 *
 * Aufruf:  php dev_and_test/tes_seed/seed_demo_data.php
 *
 * Creates IDEMPOTENTLY (fixed ID ranges, rebuilt each run):
 *   Benutzer        201–220   (20 Demo-Kunden, Passwort wie alle Testkonten: „Kunde#2026x“)
 *   Reservierungen  9100–9179 (80 bookings, spread over last 30 days + future,
 *                              Status-Mix abgeholt/reserviert/storniert)
 *   Res_position    (20 snack positions on demo bookings – "combo" sell-through)
 *   Gutscheine      8100–8114 (15 Gutscheine: offen/eingeloest/gesperrt)
 *   gaestebuch      7100–7114 (15 reviews)
 *   → 150 records in total.
 *
 * Basis for the admin dashboard "Statistiken" (admin_statistiken):
 * revenue/booking trends, top films, voucher status, etc.
 * Pseudorandom WITH A FIXED SEED → reproducible demo data.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_demo_data.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/auth.php';

mt_srand(20261212);   // fester Seed → identische Demo-Daten bei jedem Lauf

$PASSWORT = 'Kunde#2026x';   // Rev. 30.3: starkes Demo-Passwort (11 Zeichen) für ALLE Test-/Demo-Konten

// ------------------------------------------------------------------ Cleanup (idempotent)
$cleanup = [
    'DELETE FROM reservation_items WHERE reservation_id BETWEEN 9100 AND 9179',
    'DELETE FROM reservations WHERE reservation_id BETWEEN 9100 AND 9179',
    'DELETE FROM vouchers WHERE id BETWEEN 8100 AND 8114',
    'DELETE FROM reviews WHERE id BETWEEN 7100 AND 7114',
    'DELETE FROM members WHERE member_id BETWEEN 201 AND 220',
];
foreach ($cleanup as $sql) {
    pdo()->query($sql);
}

// ------------------------------------------------------------------ 1) Benutzer (20)
$vornamen = ['Laura', 'Jonas', 'Mira', 'Felix', 'Sofia', 'Paul', 'Elena', 'Tim',
             'Clara', 'David', 'Nele', 'Erik', 'Ida', 'Lukas', 'Marie', 'Ben',
             'Anna', 'Tom', 'Julia', 'Max'];
$nnamen   = ['Baumann', 'Krüger', 'Vogel', 'Schuster', 'Lorenz', 'Weber', 'Friedrich',
             'Kaiser', 'Schmitt', 'Köhler', 'Berger', 'Wenzel', 'Seidel', 'Huber',
             'Lindner', 'Schulz', 'Bauer', 'Richter', 'Schwarz', 'Wolf'];
$hash = passwort_hashen($PASSWORT);

$stmtBen = pdo()->prepare(
    'INSERT INTO members (member_id, email, name, password_hash, role, is_active)
     VALUES (?, ?, ?, ?, \'kunde\', 1)'
);
$benutzerIds = [];
for ($i = 0; $i < 20; $i++) {
    $id = 201 + $i;
    // Rev. 94: username = email local part (demo.<vorname>.<nr>) — login accepts
    // the username OR the email address (members.name = Benutzername).
    $slug = 'demo.' . strtolower($vornamen[$i]) . '.' . ($i + 1);
    $name = $slug;
    $email = $slug . '@example.org';
    $stmtBen->execute([$id, $email, $name, $hash]);
    $benutzerIds[] = $id;
}
printf("20 Demo-Benutzer angelegt (ID 201–220, Passwort: %s).\n", $PASSWORT);

// ------------------------------------------------- 2) Reservierungen (80) + Positionen
// Basis: all screenings (past + future) with film price.
$voZeilen = pdo()->query(
    'SELECT a.screening_id, COALESCE(f.price, 9.0) AS price, f.film_id
     FROM screenings a LEFT JOIN films f ON f.film_id = a.film_id'
)->fetchAll(PDO::FETCH_ASSOC);
if ($voZeilen === []) {
    fwrite(STDERR, "Keine Vorstellungen vorhanden – erst seed_test_data/seed_films ausführen.\n");
    exit(1);
}

$snacks = pdo()->query('SELECT id, price FROM snacks WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);

$statusMix = ['abgeholt', 'abgeholt', 'abgeholt', 'abgeholt', 'abgeholt', 'abgeholt',
              'reserviert', 'reserviert', 'reserviert', 'storniert'];

$stmtRes = pdo()->prepare(
    'INSERT INTO reservations
        (reservation_id, screening_id, member_id, name, mail, quantity,
         status, total_price, voucher_id, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?)'
);
$stmtPos = pdo()->prepare(
    'INSERT INTO reservation_items (reservation_id, snack_id, quantity, unit_price)
     VALUES (?, ?, ?, ?)'
);

$resIds = [];
for ($i = 0; $i < 80; $i++) {
    $resId = 9100 + $i;
    $vo = $voZeilen[mt_rand(0, count($voZeilen) - 1)];
    $benId = $benutzerIds[mt_rand(0, count($benutzerIds) - 1)];
    $benName = $vornamen[$benId - 201] . ' ' . $nnamen[$benId - 201];
    $benMail = 'demo.' . strtolower($vornamen[$benId - 201]) . '.' . (($benId - 200)) . '@example.org';
    $anzahl = mt_rand(1, 6);
    $status = $statusMix[mt_rand(0, count($statusMix) - 1)];
    $preis = round($anzahl * (float)$vo['price'] + mt_rand(0, 3) * 3.5, 2);
    // Timestamps: spread over the last 30 days (for revenue trend charts).
    $zeitpunkt = date('Y-m-d H:i:s', time() - mt_rand(0, 30 * 24 * 3600));
    $aid = (int)$vo['screening_id'];
    $stmtRes->execute([$resId, $aid, $benId, $benName, $benMail, $anzahl, $status, $preis, $zeitpunkt]);
    $resIds[$resId] = $anzahl;

    // 25 % of bookings get snack positions (combo sell-through).
    // Respect UNIQUE (per reservation + snack): only DISTINCT snacks per booking.
    if ($i % 4 === 0 && $snacks !== []) {
        $mix = $snacks;
        shuffle($mix);
        $posAnz = mt_rand(1, min(3, count($mix)));
        for ($p = 0; $p < $posAnz; $p++) {
            $snack = $mix[$p];
            $snackId = (int)$snack['id'];
            $snackPreis = (float)$snack['price'];
            $posStueck = mt_rand(1, 2);
            $stmtPos->execute([$resId, $snackId, $posStueck, $snackPreis]);
        }
    }
}
printf("80 Demo-Reservierungen angelegt (ID 9100–9179) + Snack-Positionen.\n");
// ------------------------------------------------------------------ 3) Gutscheine (15)
// Status mix: 9 open, 5 redeemed (linked to demo bookings), 1 blocked.
$gutscheinStatus = ['offen', 'offen', 'offen', 'offen', 'offen', 'offen', 'offen', 'offen', 'offen',
                    'eingeloest', 'eingeloest', 'eingeloest', 'eingeloest', 'eingeloest', 'gesperrt'];
$resIdListe = array_keys($resIds);

$stmtGut = pdo()->prepare(
    'INSERT INTO vouchers (id, member_id, code, type, value, status, redeemed_at, reservation_id, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
for ($i = 0; $i < 15; $i++) {
    $gutId = 8100 + $i;
    $benId = $benutzerIds[mt_rand(0, count($benutzerIds) - 1)];
    $typ = $i % 3 === 1 ? 'prozent' : 'betrag';
    $wert = $typ === 'prozent' ? (float)mt_rand(5, 30) : (float)mt_rand(3, 25);
    $status = $gutscheinStatus[$i];
    $erstellt = date('Y-m-d H:i:s', time() - mt_rand(1, 60) * 24 * 3600);
    $eingeloestAm = null;
    $resFk = null;
    if ($status === 'eingeloest') {
        $eingeloestAm = date('Y-m-d H:i:s', time() - mt_rand(0, 20) * 24 * 3600);
        $resFk = $resIdListe[mt_rand(0, count($resIdListe) - 1)];
    }
    $code = 'CH-DEMO-' . strtoupper(bin2hex(random_bytes(3)));
    $stmtGut->execute([$gutId, $benId, $code, $typ, $wert, $status, $eingeloestAm, $resFk, $erstellt]);
}
printf("15 Demo-Gutscheine angelegt (ID 8100–8114: offen/eingeloest/gesperrt).\n");

// ------------------------------------------------------------------ 4) Guestbook (15)
$resensionen = [
    'Tolles Ambiente, die Sitze sind bequem und die Bilder knallgenscharf!',
    'Preise sind fair, das Personal freundlich. Komme wieder!',
    'Die Mittwoch-Überraschung war ein Highlight – sofort wieder.',
    'Kindgerechte Vorstellung super organisiert, Popcorn top.',
    'Etwas voll bei der Premiere, aber sonst alles sehr angenehm.',
    'Bester Saal in der Region! Die Loge lohnt sich.',
    'Trailer per Klick loading – datenschutzfreundlich, nice.',
    'Schnelle Ticketbuchung, Sitzwahl einfach und verständlich.',
    'Die Barrierefreiheit (Hörschleife) wirklich hilfreich. Danke!',
    'KleineKino-Abende sind ein Highlight der Woche.',
    'Snacks etwas teuer, sonst rundum überzeugend.',
    'IMAX-Vorführung fantastisch – Heimkino-Feeling zu Hause.',
    'Reservierungsticket kam sofort per Bestätigung. Perfect.',
    'Das Kombi-Angebot mit Snacks spart echtes Geld.',
    'Nettes Team, sichere Atmosphere, klare Kaufempfehlung.',
];
$stmtGb = pdo()->prepare('INSERT INTO reviews (id, name, mail, text) VALUES (?, ?, ?, ?)');
for ($i = 0; $i < 15; $i++) {
    $gbId = 7100 + $i;
    $name = $vornamen[($i * 3) % 20] . ' ' . $nnamen[($i * 3) % 20];
    $mail = null;   // Gästebuch-Einträge ohne Mail (Datensparsamkeit)
    $stmtGb->execute([$gbId, $name, $mail, $resensionen[$i]]);
}
printf("15 Demo-Gästebuch-Einträge angelegt (ID 7100–7114).\n");

printf("\nFertig: 150 Demo-Datensätze (20 Benutzer + 80 Buchungen + 20+/– Snack-Positionen"
     . " + 15 Gutscheine + 15 Gästebuch).\n"
     . "Dashboard ansehen: Admin-Interface → Statistiken (admin_statistiken).\n");
