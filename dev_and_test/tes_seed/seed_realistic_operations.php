<?php

/**
 * CLI: realistic cinema operations seed (Rev. 108).
 * Call: php dev_and_test/tes_seed/seed_realistic_operations.php
 * Builds a coherent, interconnected operations dataset (IDEMPOTENT, fixed IDs):
 *   screenings 40001–40200 (4-week programme) · reservations 20001–20500 (500)
 *   seats/snacks/payments/invoices/loyalty rows linked to the bookings
 *   pos_sessions 70001–70005 + 200 POS transactions (71001–71200) + payments
 *   service_sync_logs rows ('seed_ops%') for Nextcloud/Dolibarr/Invoice Ninja
 * Deterministic via mt_srand(20261228); native PDO via pdo(); English output.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_realistic_operations.php\n");
}

require __DIR__ . '/../../app/db.php';

try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB connection failed: ' . $t->getMessage() . "\n");
    exit(1);
}

mt_srand(20261228);
$pdo = pdo();
$heute = new DateTimeImmutable('today');

// --- 1) Cleanup of own ID ranges (FK-safe order) ------------------------------
$cleanup = [
    'DELETE FROM pos_payments WHERE transaction_id BETWEEN 71001 AND 71200',
    'DELETE FROM pos_transactions WHERE transaction_id BETWEEN 71001 AND 71200',
    'DELETE FROM pos_sessions WHERE pos_session_id BETWEEN 70001 AND 70005',
    'DELETE FROM loyalty_points WHERE reservation_id BETWEEN 20001 AND 20500',
    'DELETE FROM payments WHERE reservation_id BETWEEN 20001 AND 20500',
    'DELETE FROM invoices WHERE reservation_id BETWEEN 20001 AND 20500',
    'DELETE FROM reservation_seats WHERE reservation_id BETWEEN 20001 AND 20500',
    'DELETE FROM reservation_items WHERE reservation_id BETWEEN 20001 AND 20500',
    'DELETE FROM reservations WHERE reservation_id BETWEEN 20001 AND 20500',
    "DELETE FROM service_sync_logs WHERE detail LIKE 'seed_ops%'",
];
$pdo->beginTransaction();
try {
    foreach ($cleanup as $sql) {
        $pdo->exec($sql);
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_realistic_operations: cleanup failed: ' . $e->getMessage() . "\n");
    exit(1);
}

// --- 2) Load reference data ---------------------------------------------------
$filme = $pdo->query(
    'SELECT film_id FROM films WHERE is_active = 1 ORDER BY film_id LIMIT 40'
)->fetchAll(PDO::FETCH_COLUMN);
$mitglieder = $pdo->query(
    'SELECT member_id, name, email FROM members WHERE is_active = 1 AND role = \'kunde\''
)->fetchAll();
if ($filme === [] || $mitglieder === []) {
    fwrite(STDERR, "Missing base data (films/members) — import app/sql/cinehausdb.sql first.\n");
    exit(1);
}

// Seat layout per hall incl. seat price: hall_id => [[row, col, price], ...]
$sitze = [];
foreach ($pdo->query(
    'SELECT s.hall_id, s.seat_row, s.seat_column, k.price
       FROM seats s JOIN seat_classes k ON k.seat_class_id = s.seat_class_id
      ORDER BY s.hall_id, s.seat_row, s.seat_column'
)->fetchAll() as $p) {
    $sitze[(int)$p['hall_id']][] = [(int)$p['seat_row'], (int)$p['seat_column'], (float)$p['price']];
}
$snackPreise = [];
$snackRows = $pdo->query('SELECT id, price FROM snacks WHERE is_active = 1 ORDER BY id LIMIT 60');
foreach ($snackRows->fetchAll() as $s) {
    $snackPreise[(int)$s['id']] = (float)$s['price'];
}

// --- 3) Screenings 40001–40200: 4-week programme, 7 slots/day ----------------
$slots  = ['11:30:00', '14:00:00', '16:45:00', '18:30:00', '20:15:00', '22:00:00', '23:00:00'];
$hallsBySlot = [
    [3, 4, 8],        // matinee: small hall / small / lounge
    [4, 5, 3],        // early afternoon
    [1, 2, 6],        // family afternoon: large
    [1, 2, 7],        // prime time: large / IMAX
    [2, 1, 7],        // prime time 2
    [1, 7, 2],        // late show
    [2, 1, 9],        // night show (lounge option)
];
$conflict = $pdo->prepare(
    'SELECT screening_id FROM screenings WHERE hall_id = ? AND date = ?
       AND screening_time = ? AND screening_id NOT BETWEEN 40001 AND 40200 LIMIT 1'
);
$insVo = $pdo->prepare(
    'INSERT INTO screenings (screening_id, date, screening_time, hall_id, film_id, special_id)
     VALUES (?, ?, ?, ?, ?, NULL)
     ON DUPLICATE KEY UPDATE date = VALUES(date), screening_time = VALUES(screening_time),
                             hall_id = VALUES(hall_id), film_id = VALUES(film_id)'
);
$screenings = [];
$voCount = 0;
for ($idx = 0; $idx < 200; $idx++) {
    $id = 40001 + $idx;
    $day = 1 + intdiv($idx, 7);                       // days 1..28 (+1 day spillover)
    $slotIdx = $idx % 7;
    $date = $heute->modify('+' . $day . ' days')->format('Y-m-d');
    $hall = $hallsBySlot[$slotIdx][intdiv($idx, 7) % 3];
    $film = (int)$filme[($idx * 3 + $slotIdx) % count($filme)];
    $conflict->execute([$hall, $date, $slots[$slotIdx]]);
    if ($conflict->fetchColumn() !== false) {
        continue;                                     // slot taken by another seeder
    }
    $insVo->execute([$id, $date, $slots[$slotIdx], $hall, $film]);
    $screenings[] = ['id' => $id, 'hall' => $hall, 'date' => $date, 'slot' => $slotIdx, 'idx' => $idx];
    $voCount++;
}
printf("screenings upserted: %d (IDs 40001-40200 band)\n", $voCount);

// --- 4) Reservations 20001–20500: 2–3 bookings per screening -----------------
$insRes = $pdo->prepare(
    'INSERT INTO reservations (reservation_id, screening_id, member_id, name, mail,
                               quantity, status, total_price, voucher_id)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL)'
);
$insSitz = $pdo->prepare(
    'INSERT IGNORE INTO reservation_seats (reservation_id, screening_id, seat_row, seat_column)
     VALUES (?, ?, ?, ?)'
);
$insPos = $pdo->prepare(
    'INSERT INTO reservation_items (reservation_id, snack_id, quantity, unit_price)
     VALUES (?, ?, ?, ?)'
);
$insPay = $pdo->prepare(
    'INSERT INTO payments (reservation_id, provider, mode, transaction_id, amount, currency, status)
     VALUES (?, ?, \'simulation\', ?, ?, \'EUR\', ?)'
);
$insInv = $pdo->prepare(
    'INSERT INTO invoices (invoice_number, reservation_id, customer_number, type,
                           net_amount, tax_amount, gross_amount, date, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$insLoy = $pdo->prepare(
    'INSERT INTO loyalty_points (member_id, points, source, reservation_id, note)
     VALUES (?, ?, \'booking\', ?, ?)'
);

$seatPtr = [];                                        // screening_id => seat index
$resId = 20001;
$resCount = 0;
$payCount = 0;
$invCount = 0;
$loyCount = 0;
foreach ($screenings as $scr) {
    if ($resId > 20500) { break; }
    $seatList = $sitze[$scr['hall']] ?? [];
    if ($seatList === []) { continue; }
    $bookingsHere = 2 + ($scr['idx'] % 2);            // 2–3 bookings per screening
    // weekends are busier: extra booking on Fri/Sat/Sun
    if ((int)date('N', strtotime($scr['date'])) >= 5) { $bookingsHere++; }
    for ($b = 0; $b < $bookingsHere && $resId <= 20500; $b++, $resId++) {
        $konto = $mitglieder[mt_rand(0, count($mitglieder) - 1)];
        $anzahl = mt_rand(1, 4);
        $status = mt_rand(1, 100) <= 10 ? 'storniert'
            : (mt_rand(1, 100) <= 40 ? 'abgeholt' : 'reserviert');

        $preis = 0.0;
        $sitzeFuerBuchung = [];
        if ($status !== 'storniert') {
            if (!isset($seatPtr[$scr['id']])) { $seatPtr[$scr['id']] = mt_rand(0, 3); }
            for ($s = 0; $s < $anzahl; $s++) {
                $si = ($seatPtr[$scr['id']] + $s) % count($seatList);
                $sitzeFuerBuchung[] = $seatList[$si];
            }
            $seatPtr[$scr['id']] += $anzahl;
            foreach ($sitzeFuerBuchung as $seat) { $preis += $seat[2]; }
        } else {
            $preis = $anzahl * 10.50;
        }

        // Snacks for ~40% of active bookings (1–2 positions)
        $positionen = [];
        if ($status !== 'storniert' && $snackPreise !== [] && mt_rand(1, 100) <= 40) {
            $snackIds = array_keys($snackPreise);
            $gewaehlt = [];
            for ($s = 0; $s < mt_rand(1, 2); $s++) {
                $cand = $snackIds[array_rand($snackIds)];
                if (isset($gewaehlt[$cand])) { continue; }
                $gewaehlt[$cand] = true;
                $menge = mt_rand(1, 2);
                $positionen[] = [$snackPreise[$cand], $menge, $cand];
                $preis += $snackPreise[$cand] * $menge;
            }
        }
        $preis = round($preis, 2);

        $insRes->execute([$resId, $scr['id'], (int)$konto['member_id'],
            $konto['name'], $konto['email'], $anzahl, $status, $preis]);
        $resCount++;
        foreach ($sitzeFuerBuchung as $seat) {
            $insSitz->execute([$resId, $scr['id'], $seat[0], $seat[1]]);
        }
        foreach ($positionen as [$uPreis, $menge, $snackId]) {
            $insPos->execute([$resId, $snackId, $menge, $uPreis]);
        }

        // Payment + invoice for paid/attended bookings; loyalty points on top.
        if ($status === 'abgeholt' || $status === 'reserviert') {
            $bezahlt = $status === 'abgeholt' || mt_rand(1, 100) <= 65;
            $provider = ['paypal', 'stripe', 'kreditkarte', 'offline'][mt_rand(0, 3)];
            $payStatus = $bezahlt ? 'bestätigt' : 'offen';
            $insPay->execute([$resId, $provider, 'SEED-OPS-' . $resId, $preis, $payStatus]);
            $payCount++;
            if ($bezahlt) {
                $netto = round($preis / 1.19, 2);
                $insInv->execute([
                    'RE-' . date('Y') . '-' . str_pad((string)$resId, 5, '0', STR_PAD_LEFT),
                    $resId, sprintf('K-%06d', (int)$konto['member_id']),
                    mt_rand(0, 1) ? 'rechnung' : 'buchungsbestaetigung',
                    $netto, round($preis - $netto, 2), $preis, $scr['date'], 'bezahlt',
                ]);
                $invCount++;
                $punkte = (int)floor($preis * 10);
                if ($punkte > 0) {
                    $insLoy->execute([(int)$konto['member_id'], $punkte, $resId,
                        'Seed Rev. 108: booking ' . $resId]);
                    $loyCount++;
                }
            }
        }
    }
}
printf("reservations: %d · payments: %d · invoices: %d · loyalty rows: %d\n",
    $resCount, $payCount, $invCount, $loyCount);

// --- 5) POS: 5 past sessions (70001–70005) + 200 transactions (71001–71200) --
$kassenPersonal = (int)($pdo->query(
    "SELECT member_id FROM members WHERE role IN ('mitarbeiter','mgmt') AND member_id BETWEEN 50001 AND 50025
      ORDER BY member_id LIMIT 1"
)->fetchColumn() ?: 0);
$kassenPersonal = $kassenPersonal > 0 ? $kassenPersonal : (int)$mitglieder[0]['member_id'];
$insPosS = $pdo->prepare(
    'INSERT INTO pos_sessions (pos_session_id, member_id, opened_at, closed_at,
                               opening_balance, actual_balance, difference, status, note)
     VALUES (?, ?, ?, ?, ?, ?, ?, \'geschlossen\', ?)'
);
$insPosT = $pdo->prepare(
    'INSERT INTO pos_transactions (transaction_id, pos_session_id, reservation_id, member_id,
                                   type, gross_amount, currency, created_at)
     VALUES (?, ?, ?, ?, ?, ?, \'EUR\', ?)'
);
$insPosP = $pdo->prepare(
    'INSERT INTO pos_payments (transaction_id, payment_method, amount, amount_given,
                               change_returned, terminal_ref, status)
     VALUES (?, ?, ?, ?, ?, ?, \'bestaetigt\')'
);
$typen = ['ticket', 'ticket', 'snack', 'snack', 'combo'];
$posCount = 0;
$posPayCount = 0;
for ($sess = 0; $sess < 5; $sess++) {
    $sid = 70001 + $sess;
    $day = $heute->modify('-' . (5 - $sess) . ' days')->format('Y-m-d');
    $insPosS->execute([$sid, $kassenPersonal, $day . ' 09:30:00', $day . ' 23:45:00',
        150.00, 0.00, 0.00, 'Seed Rev. 108 POS session']);
    $umsatz = ['bar' => 0.0, 'karte' => 0.0];
    for ($t = 0; $t < 40; $t++) {
        $tid = 71001 + $sess * 40 + $t;
        $typ = $typen[$t % count($typen)];
        $brutto = round(match ($typ) {
            'ticket' => mt_rand(850, 1500) / 100 * mt_rand(1, 3),
            'snack'  => mt_rand(250, 1290) / 100,
            default  => mt_rand(890, 2090) / 100,
        }, 2);
        $zeit = sprintf('%s %02d:%02d:00', $day, 10 + intdiv($t, 4), ($t % 4) * 15);
        $resLink = mt_rand(1, 100) <= 30 ? 20001 + mt_rand(0, max(0, $resId - 20002)) : null;
        $insPosT->execute([$tid, $sid, $resLink, $kassenPersonal, $typ, $brutto, $zeit]);
        $posCount++;
        $methode = mt_rand(1, 100) <= 55 ? 'bar' : 'karte';
        $gegeben = $methode === 'bar' ? ceil($brutto / 5) * 5 : null;
        $rueck = $gegeben !== null ? round($gegeben - $brutto, 2) : null;
        $insPosP->execute([$tid, $methode, $brutto, $gegeben, $rueck,
            $methode === 'karte' ? 'TERM-' . $tid : null]);
        $umsatz[$methode] += $brutto;
        $posPayCount++;
    }
    $pdo->prepare('UPDATE pos_sessions SET actual_balance = ?, difference = ?
                    WHERE pos_session_id = ?')
        ->execute([round(150.00 + $umsatz['bar'], 2), 0.00, $sid]);
}
printf("pos_sessions: 5 · pos_transactions: %d · pos_payments: %d\n", $posCount, $posPayCount);

// --- 6) Integration sync-readiness records (Nextcloud / Dolibarr / Invoice Ninja)
$instIds = [];
foreach ($pdo->query(
    "SELECT instance_id, service_type FROM service_instances
      WHERE instance_key IN ('nextcloud_local','dolibarr_local','invoiceninja_local')"
)->fetchAll() as $inst) {
    $instIds[$inst['service_type']] = (int)$inst['instance_id'];
}
$insSync = $pdo->prepare(
    'INSERT INTO service_sync_logs (instance_id, direction, status, detail)
     VALUES (?, ?, ?, ?)'
);
$syncCount = 0;
$syncDetails = [
    'nextcloud' => 'seed_ops: schedule + contact sheet upload (files/schedules/*.ics)',
    'dolibarr' => 'seed_ops: CRM third-party + member sync batch (organizations/contacts)',
    'invoiceninja' => 'seed_ops: invoice batch RE-* export (billing sync dry-run)',
];
foreach ($instIds as $type => $iid) {
    foreach (['push', 'pull'] as $dir) {
        $insSync->execute([$iid, $dir, 'ok', $syncDetails[$type] ?? 'seed_ops: sync check']);
        $syncCount++;
    }
}
printf("service_sync_logs (integration readiness): %d\n", $syncCount);

$pdo->commit();

// --- 7) Summary + verification ------------------------------------------------
$cnt = static fn (string $sql): int => (int)pdo()->query($sql)->fetchColumn();
$rng = 'reservation_id BETWEEN 20001 AND 20500';
$posRng = 'transaction_id BETWEEN 71001 AND 71200';
$zaehler = [
    'screenings' => $cnt('SELECT COUNT(*) FROM screenings WHERE screening_id BETWEEN 40001 AND 40200'),
    'reservations' => $cnt("SELECT COUNT(*) FROM reservations WHERE {$rng}"),
    'reservation_seats' => $cnt("SELECT COUNT(*) FROM reservation_seats WHERE {$rng}"),
    'reservation_items' => $cnt("SELECT COUNT(*) FROM reservation_items WHERE {$rng}"),
    'payments' => $cnt("SELECT COUNT(*) FROM payments WHERE {$rng}"),
    'invoices' => $cnt("SELECT COUNT(*) FROM invoices WHERE {$rng}"),
    'loyalty_points' => $cnt("SELECT COUNT(*) FROM loyalty_points WHERE {$rng}"),
    'pos_transactions' => $cnt("SELECT COUNT(*) FROM pos_transactions WHERE {$posRng}"),
    'pos_payments' => $cnt("SELECT COUNT(*) FROM pos_payments WHERE {$posRng}"),
];
echo "\n--- seed_realistic_operations completed (database check) ---\n";
foreach ($zaehler as $name => $n) { printf("%-26s %4d\n", $name, $n); }
$orphans = (int)$pdo->query(
    "SELECT COUNT(*) FROM reservation_seats rs LEFT JOIN reservations r
       ON r.reservation_id = rs.reservation_id WHERE r.reservation_id IS NULL"
)->fetchColumn();
printf("orphaned reservation_seats: %d (must be 0)\n", $orphans);
echo "Note: POS cashier = staff member #{$kassenPersonal}; reservation links opt-in.\n";
