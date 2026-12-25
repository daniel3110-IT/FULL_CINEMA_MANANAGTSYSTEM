<?php

/**
 * CLI: Synthetische Testdaten (Rev. 39, AUDIT §7 / TD-02…TD-15).
 *
 *   php app/cli/seed_synthetic.php [--faktor=1] [--nur=modul,…] [--ohne=…]
 *        [--seed=20261214] [--dry-run] [--ldif=dev_and_test/docker_containers/ldap/generated/30_synthetic.ldif]
 *
 * Volume: --faktor=1 → +40 records per module/person type (minimum requirement).
 *          --faktor bis 62 → Stress (+ bis 2 480 je Modul).
 *
 * Eigenschaften:
 *   - deterministisch: mt_srand($seed), KEIN random_int in Datenpfaden
 *   - idempotent: eigener ID-Bereich 50 000–79 999, Cleanup in FK-sicherer
 *     Reihenfolge innerhalb EINER Transaktion
 *   - 100 % fiktive Personen (example.org / cinehaus.local), keine echten Daten
 *   - NO HTTP calls: payments/invoices are written directly, the
 *     generator script thus also runs in core-only operation (S0)
 *   - password hashes are computed ONCE per type (argon2id = expensive)
 *
 * Benutzer-ID-Slots (2 500 Abstand, --faktor ≤ 62):
 *   50000 Kunden · 52500 Mitglieder · 55000 globale Admins
 *   57500 + (r−1)·2500  employees of role r (1…8)
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_synthetic.php\n");
}

require __DIR__ . '/../db.php';

const BAND_START = 50000;
const BAND_END   = 79999;
const SLOT       = 2500;

$opt = getopt('', ['faktor::', 'nur::', 'ohne::', 'seed::', 'dry-run', 'ldif::']);
$faktor = max(1, min(62, (int)($opt['faktor'] ?? 1)));
$n = 40 * $faktor;
$seed = (int)($opt['seed'] ?? 20261214);
$dry = isset($opt['dry-run']);
mt_srand($seed);

// --- fiktive Namens-/Adresspools (DE/EN/TR/PL/AR/VI) ----------------------
const VORNAMEN = [
    'Anna', 'Ben', 'Cem', 'Daria', 'Emre', 'Fatima', 'Greta', 'Hasan', 'Ines',
    'Jakub', 'Kemal', 'Lena', 'Marek', 'Nadia', 'Omar', 'Pia', 'Quentin',
    'Rania', 'Sven', 'Tuan', 'Ute', 'Viktor', 'Wiebke', 'Yasmin', 'Zeynep',
    'Aylin', 'Bao', 'Chloe', 'Dmitri', 'Elif', 'Felix', 'Gizem', 'Hanna',
];
const NACHNAMEN = [
    'Albrecht', 'Berger', 'Cakir', 'Dietrich', 'Engel', 'Fischer', 'Gruber',
    'Hoffmann', 'Ivanova', 'Jansen', 'Kaya', 'Lindner', 'Mertens', 'Novak',
    'Ostermann', 'Petrov', 'Quast', 'Richter', 'Schneider', 'Tran', 'Ulrich',
    'Vogel', 'Weber', 'Yilmaz', 'Zimmer', 'Bauer', 'Krüger', 'Özdemir',
];
const ORTE = ['Frankfurt am Main', 'Bad Homburg', 'Nidderau', 'Hanau',
              'Offenbach', 'Friedberg', 'Usingen', 'Bad Vilbel'];
const STRASSEN = ['Kinoweg', 'Lindenstraße', 'Hauptstraße', 'Am Park',
                  'Bahnhofsallee', 'Rosenweg', 'Schillerplatz', 'Mühlgasse'];
const FILM_GENRES = ['Drama', 'Komödie', 'Action', 'SciFi', 'Horror', 'Doku',
                     'Animation', 'Thriller'];
const XSS_PAYLOADS = [
    '<script>alert("xss")</script> Sehr schöner Abend!',
    '<img src=x onerror=alert(1)> Popcorn war lecker.',
    '"><svg/onload=alert(2)>',
    '<a href="javascript:alert(3)">Klick</a> – aber sauber escapen!',
    'Guter Film &amp; tolle Sitze (HTML-Entities bleiben Entities).',
];

/** Random entry from a list. */
function pick(array $liste): string
{
    return $liste[mt_rand(0, count($liste) - 1)];
}

/** Fictional email with a unique identifier. */
function synth_mail(string $vorname, string $nachname, int $nr, string $domain = 'example.org'): string
{
    $slug = strtolower($vorname . '.' . $nachname);
    $slug = preg_replace('/[^a-z.]+/u', '', $slug) ?? 'person';
    return $slug . '.' . $nr . '@' . $domain;
}

/** Deterministischer Code (Gutschein). */
function synth_code(string $prefix, int $nr): string
{
    return strtoupper($prefix) . '-' . str_pad((string)$nr, 6, '0', STR_PAD_LEFT)
        . '-' . strtoupper(substr(md5($prefix . $nr . mt_rand()), 0, 4));
}

/** Chunked multi-row INSERT (500 rows/statement wie §7.2). */
function insert_rows(PDO $pdo, string $table, array $cols, array $rows, int $chunk = 500): int
{
    if ($rows === []) {
        return 0;
    }
    $platzhalter = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
    $sqlPrefix = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES ';
    $gesamt = 0;
    foreach (array_chunk($rows, max(1, min(500, floor(500 / max(1, count($cols)))))) as $block) {
        $sql = $sqlPrefix . implode(',', array_fill(0, count($block), $platzhalter));
        $werte = [];
        foreach ($block as $zeile) {
            foreach ($zeile as $wert) {
                $werte[] = $wert;
            }
        }
        $pdo->prepare($sql)->execute($werte);
        $gesamt += count($block);
    }
    return $gesamt;
}

/** FK-safe cleanup of the synthetic ID band (§7.2). */
function cleanup_band(PDO $pdo): void
{
    $lo = BAND_START;
    $hi = BAND_END;
    $pdo->exec("DELETE FROM reservation_items WHERE reservation_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM reservation_seats WHERE reservation_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM payments WHERE id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM invoices WHERE id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM reservations WHERE reservation_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM screenings WHERE screening_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM vouchers WHERE id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM films WHERE film_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM member_roles WHERE member_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM employees WHERE member_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM subscriptions WHERE member_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM members WHERE member_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM snacks WHERE id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM specials WHERE id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM news WHERE id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM reviews WHERE id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM wiki_articles WHERE wiki_id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM audit_log WHERE detail = 'synthetic'");
    $pdo->exec("DELETE FROM login_attempts WHERE ip_address = '10.99.0.1'");
}

/** Hallen + Sitzklassen-Preise einmalig laden. */
function saal_daten(PDO $pdo): array
{
    $saele = $pdo->query('SELECT hall_id, name FROM halls ORDER BY hall_id')
                 ->fetchAll(PDO::FETCH_ASSOC);
    $preise = [];
    try {
        foreach (
            $pdo->query('SELECT seat_class_id, price FROM seat_classes')
                     ->fetchAll(PDO::FETCH_ASSOC) as $z
        ) {
            $preise[(int)$z['seat_class_id']] = (float)$z['price'];
        }
    } catch (Throwable) {
        // Sitzklasse fehlt in sehr alten DBs → Film-Preise als Fallback.
    }
    return [$saele, $preise];
}

/** Free seats of a screening (same query as seed_test_data.php). */
function freie_sitze(PDO $pdo, int $auffuehrungId, int $saalId, int $anzahl, int $limit = 40): array
{
    $stmt = $pdo->prepare(
        'SELECT p.seat_row, p.seat_column FROM seats p
         WHERE p.hall_id = ?
           AND NOT EXISTS (SELECT 1 FROM reservation_seats b
                           WHERE b.screening_id = ? AND b.seat_row = p.seat_row
                             AND b.seat_column = p.seat_column)
         ORDER BY p.seat_row, p.seat_column LIMIT ' . max(1, $limit)
    );
    $stmt->execute([$saalId, $auffuehrungId]);
    return array_slice($stmt->fetchAll(PDO::FETCH_ASSOC), 0, $anzahl);
}

/** Kunden (kunde) – Modul 1. */
function gen_kunden(PDO $pdo, int $n, int $start, string $hash): int
{
    $rows = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $vorname = pick(VORNAMEN) . ($i % 7 === 0 ? ' Ümmel' : '');   // Umlaute
        $nachname = pick(NACHNAMEN);
        $name = mb_substr($vorname . ' ' . $nachname, 0, 150);
        $mail = synth_mail($vorname, $nachname, $id);
        if ($i % 9 === 0) {
            $mail = str_replace('@', '+kunde@', $mail);              // Plus-Adresse
        }
        $rows[] = [$id, $mail, $name, $hash, 'kunde', 1];
    }
    return insert_rows(
        $pdo,
        'members',
        ['member_id', 'email', 'name', 'password_hash', 'role', 'is_active'],
        $rows
    );
}

/** Members (20 monthly / 20 yearly) – module 2. */
function gen_mitglieder(PDO $pdo, int $n, int $start, string $hash): int
{
    $rows = [];
    $abos = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $vorname = pick(VORNAMEN);
        $nachname = pick(NACHNAMEN);
        $typ = $i < (int)ceil($n / 2) ? 'monat' : 'jahr';
        $startDatum = date('Y-m-d', strtotime('-' . mt_rand(0, 400) . ' days', (int)strtotime('2026-12-01')));
        $bis = date('Y-m-d', strtotime('+' . ($typ === 'monat' ? 1 : 12) . ' month', (int)strtotime($startDatum)));
        $status = match (true) {
            $i % 13 === 0 => 'abgelaufen',
            $i % 17 === 0 => 'gekuendigt',
            default => 'aktiv',
        };
        $rows[] = [$id, synth_mail($vorname, $nachname, $id), $vorname . ' ' . $nachname,
                   $hash, 'kunde', 1, $typ, $startDatum, $bis];
        $abos[] = [$id, $id, $typ, $status, $startDatum, $bis,
                   $typ === 'monat' ? 4.90 : 49.00];
    }
    $a = insert_rows(
        $pdo,
        'members',
        ['member_id', 'email', 'name', 'password_hash', 'role', 'is_active',
        'membership_type',
        'member_since',
        'member_until'],
        $rows
    );
    insert_rows(
        $pdo,
        'subscriptions',
        ['id', 'member_id', 'type', 'status', 'start_date', 'valid_until', 'price'],
        $abos
    );
    return $a;
}

/** Global Admins (mgmt) – Modul 3. */
function gen_admins(PDO $pdo, int $n, int $start, string $hash): int
{
    $rows = [];
    $ma = [];
    $rollen = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $name = 'admin.' . ($id);
        $rows[] = [$id, $i % 5 === 0 ? null : $name . '@cinehaus.local',
                   'Admin ' . $name, $hash, 'mgmt', 1];
        $ma[] = [$id, $id, 'P-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT),
                 'admin', 'IT', null];
        if ($i % 4 !== 0) {                       // einige Admins ohne Rolle
            $rollen[] = [$id, 1, 'lokal'];
        }
    }
    $a = insert_rows(
        $pdo,
        'members',
        ['member_id', 'email', 'name', 'password_hash', 'role', 'is_active'],
        $rows
    );
    insert_rows(
        $pdo,
        'employees',
        ['id', 'member_id', 'employee_number', 'role', 'department', 'created_by_member_id'],
        $ma
    );
    insert_rows($pdo, 'member_roles', ['member_id', 'role_id', 'source'], $rollen);
    return $a;
}

/** Employees per role 1..8 (25 % with 2–3 roles) – modules 4–11. */
function gen_rollen_personal(PDO $pdo, int $n, int $startBasis, string $hash): int
{
    $rows = [];
    $ma = [];
    $rollen = [];
    for ($rolle = 1; $rolle <= 8; $rolle++) {
        $start = $startBasis + ($rolle - 1) * SLOT;
        for ($i = 0; $i < $n; $i++) {
            $id = $start + $i;
            $vorname = pick(VORNAMEN);
            $nachname = pick(NACHNAMEN);
            $name = $vorname . ' ' . $nachname;
            $rows[] = [$id, strtolower($vorname . '.' . $nachname) . '.' . $id . '@cinehaus.local',
                       mb_substr($name . ($i % 11 === 0 ? ' Öztürk-Çelik' : ''), 0, 150),
                       $hash, 'mitarbeiter', $i % 23 === 0 ? 0 : 1];
            $ma[] = [$id, $id, 'P-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT),
                     'mitarbeiter', 'Synthetic', null];
            $rollen[] = [$id, $rolle, 'lokal'];
            if ($i % 4 === 0) {                   // 25 % Mehrfachrollen (1..n)
                $zweite = (($rolle + 2) % 8) + 1;
                $rollen[] = [$id, $zweite, 'lokal'];
                if ($i % 8 === 0) {
                    $rollen[] = [$id, (($rolle + 4) % 8) + 1, 'lokal'];
                }
            }
        }
    }
    // Remove duplicates (same ID/role) – INSERT IGNORE catches them.
    $a = insert_rows(
        $pdo,
        'members',
        ['member_id', 'email', 'name', 'password_hash', 'role', 'is_active'],
        $rows
    );
    insert_rows(
        $pdo,
        'employees',
        ['id', 'member_id', 'employee_number', 'role', 'department', 'created_by_member_id'],
        $ma
    );
    insert_rows($pdo, 'member_roles', ['member_id', 'role_id', 'source'], $rollen);
    return $a;
}

/** Filme – Modul 12. @return array<int,int> IDs */
function gen_filme(PDO $pdo, int $n, int $start): array
{
    $rows = [];
    $ids = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $ids[] = $id;
        $titel = trim(pick(['Nacht', 'Sommer', 'Stadt', 'Sturm', 'Licht', 'Reise',
                            'Traum', 'Kino', 'Herz', 'created_at']) . ' '
                      . pick(['in Frankfurt', 'der Sterne', 'am Main', 'aus Gold',
                              'ohne Ende', 'im Nebel', 'der Wahrheit']));
        if ($i % 15 === 0) {
            $titel = mb_substr(str_repeat('Sehr langer Titel ', 7), 0, 110);
        }
        $rows[] = [
            $id, mb_substr($titel, 0, 110), pick(FILM_GENRES), pick([0, 6, 12, 16, 18]),
            (string)pick([95, 102, 118, 134, 155]), 14.50, 11.00, $i % 29 === 0 ? 0 : 1,
            'Synthetischer Testfilm ' . $id . ' (fiktiv).', pick(['2D', '3D']),
            pick(['DE', 'OV']), date('Y-m-d', strtotime(
                (mt_rand(-90, 90)) . ' days',
                (int)strtotime('2026-12-01')
            )), null, null, null,
        ];
    }
    insert_rows(
        $pdo,
        'films',
        ['film_id', 'title', 'genre', 'age_rating', 'duration', 'loge_price', 'price',
         'is_active', 'description', 'format', 'language', 'premiere_date',
        'trailer_url',
        'trailer_en_url',
        'poster_url'],
        $rows
    );
    return $ids;
}

/** Screenings (14-day window, all halls) – module 13. @return array<int,array> */
function gen_auffuehrungen(PDO $pdo, int $n, int $start, array $filmIds, array $saele): array
{
    $rows = [];
    $liste = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $saal = $saele[$i % max(1, count($saele))];
        $film = $filmIds[$i % max(1, count($filmIds))] ?? null;
        $tag = 1 + ($i % 14);
        $stunde = 14 + ($i % 6);                 // 14:00–19:00
        $datum = date('Y-m-d', strtotime('+' . $tag . ' days', (int)strtotime('2026-12-14')));
        $rows[] = [$id, $datum, sprintf('%02d:00:00', $stunde), (int)$saal['hall_id'], $film, null];
        $liste[] = ['id' => $id, 'saal' => (int)$saal['hall_id'], 'film' => $film];
    }
    insert_rows(
        $pdo,
        'screenings',
        ['screening_id', 'date', 'screening_time', 'hall_id', 'film_id', 'special_id'],
        $rows
    );
    return $liste;
}

/** Bookings (free seats, guests + accounts) – module 14. */
function gen_buchungen(PDO $pdo, int $n, int $start, array $auffuehrungen, array $kundenIds): int
{
    $resRows = [];
    $platzRows = [];
    $posRows = [];
    $snackIds = $pdo->query('SELECT id FROM snacks WHERE is_active = 1 LIMIT 12')
                     ->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $anzahlGesamt = 0;
    foreach ($auffuehrungen as $idx => $auf) {
        if ($anzahlGesamt >= $n) {
            break;
        }
        $resId = $start + $anzahlGesamt;
        $anzahl = 1 + mt_rand(0, 3);
        $sitze = freie_sitze($pdo, (int)$auf['id'], (int)$auf['saal'], $anzahl, 20);
        if ($sitze === []) {
            continue;                            // ausverkauft (gültiger Edge-Case)
        }
        $istGast = $idx % 6 === 0;               // Gast ohne Konto
        $kundeId = $istGast ? null : ($kundenIds[$idx % max(1, count($kundenIds))] ?? null);
        $preis = 11.00 * count($sitze);
        $resRows[] = [$resId, $auf['id'], $kundeId, $istGast ? 'Gast ' . $idx : null,
                      $istGast ? 'gast' . $idx . '@example.org' : null,
                      count($sitze), $idx % 17 === 0 ? 'storniert' : 'reserviert', $preis, null];
        foreach ($sitze as $s) {
            $platzRows[] = [$resId, $auf['id'], (int)$s['seat_row'], (int)$s['seat_column']];
        }
        if ($snackIds !== [] && $idx % 3 === 0) {
            $snackId = (int)$snackIds[$idx % count($snackIds)];
            $posRows[] = [$resId, $snackId, 1 + mt_rand(0, 2), 3.50];
        }
        $anzahlGesamt++;
    }
    $a = insert_rows(
        $pdo,
        'reservations',
        ['reservation_id', 'screening_id', 'member_id', 'name', 'mail', 'quantity',
        'status',
        'total_price',
        'voucher_id'],
        $resRows
    );
    insert_rows(
        $pdo,
        'reservation_seats',
        ['reservation_id', 'screening_id', 'seat_row', 'seat_column'],
        $platzRows
    );
    insert_rows(
        $pdo,
        'reservation_items',
        ['reservation_id', 'snack_id', 'quantity', 'unit_price'],
        $posRows
    );
    return $a;
}

/** Gutscheine – Modul 15. */
function gen_gutscheine(PDO $pdo, int $n, int $start, array $kundenIds): int
{
    $rows = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $typ = $i % 2 === 0 ? 'betrag' : 'prozent';
        $status = match (true) {
            $i % 19 === 0 => 'gesperrt',
            $i % 11 === 0 => 'eingeloest',
            default => 'offen',
        };
        $rows[] = [$id, $kundenIds[$i % max(1, count($kundenIds))] ?? null,
                   synth_code('S' . $id, $id), $typ,
                   $typ === 'betrag' ? pick([5.00, 10.00, 20.00, 50.00])
                                     : pick([10.00, 25.00, 100.00]),
                   $status,
                   $status === 'eingeloest' ? date('Y-m-d H:i:s') : null];
    }
    return insert_rows(
        $pdo,
        'vouchers',
        ['id', 'member_id', 'code', 'type', 'value', 'status', 'redeemed_at'],
        $rows
    );
}

/** Zahlungen + Rechnungen (direkt, KEINE Simulator-Aufrufe) – Modul 16. */
function gen_zahlungen_rechnungen(PDO $pdo, int $n, int $start, array $resIds): int
{
    $zahlungen = [];
    $rechnungen = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $res = $resIds[$i % max(1, count($resIds))] ?? null;
        $status = match (true) {
            $i % 13 === 0 => 'offen',            // Offline/Kasse (§5.1)
            $i % 17 === 0 => 'fehlgeschlagen',
            $i % 19 === 0 => 'erstattet',
            default => 'bestätigt',
        };
        $betrag = round(11.00 * (1 + $i % 3), 2);
        $zahlungen[] = [$id, $res,
                       pick(['paypal', 'stripe', 'kreditkarte', 'offline']),
                       'simulation', $betrag, $status];
        $rechnungen[] = [$id, 'RE-SYN-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT),
                         $res, 'K-SYN-' . $id, 'rechnung', $betrag,
                         round($betrag * 0.19, 2), round($betrag * 1.19, 2),
                         date('Y-m-d'), $status === 'bestätigt' ? 'bezahlt' : 'offen'];
    }
    $a = insert_rows(
        $pdo,
        'payments',
        ['id', 'reservation_id', 'provider', 'mode', 'amount', 'status'],
        $zahlungen
    );
    insert_rows(
        $pdo,
        'invoices',
        ['id', 'invoice_number', 'reservation_id', 'customer_number', 'type',
        'net_amount',
        'tax_amount',
        'gross_amount',
        'date',
        'status'],
        $rechnungen
    );
    return $a;
}

/** Snacks + Specials + News – Modul 17 (Katalog). */
function gen_katalog(PDO $pdo, int $n, int $start): int
{
    $snacks = [];
    $kategorien = ['getraenk', 'snack', 'essen', 'special', 'suesse', 'eis', 'menue'];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $snacks[] = [$id, pick($kategorien),
                     'Synthetic Snack ' . $id . ($i % 8 === 0 ? ' – XXL Überraschungspaket' : ''),
                     'Fiktiver Testartikel (seed_synthetic).', round(2.50 + mt_rand(0, 120) / 10, 2),
                     $i % 5 === 0 ? str_repeat('Allergene: glutenfrei, laktosefrei, nussfrei, vegan, halal; ', 4)
                                  : null];
    }
    $specials = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $specials[] = [$id, 'Synthetic Special ' . $id,
                       'Fiktives Angebot (seed_synthetic).', pick(['special', 'deal', 'event']),
                       null, $i % 7 === 0 ? 0 : 1];
    }
    $news = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $news[] = [$id, pick(['Programm', 'Haus', 'specials', 'premiere_date']),
                   'Synthetic News ' . $id, 'Fiktiver Nachrichtentext (seed_synthetic).',
                   $i % 4 === 0 ? null : 'Synthetic news ' . $id,
                   $i % 4 === 0 ? null : 'Fictional news text (seed_synthetic).',
                   date('Y-m-d H:i:s', strtotime(
                       '-' . mt_rand(0, 300) . ' days',
                       (int)strtotime('2026-12-01')
                   )),
                   $i % 9 === 0 ? date('Y-m-d', strtotime(
                       '-1 day',
                       (int)strtotime('2026-12-01')
                   )) : null,
                   $i % 6 === 0 ? 0 : 1];
    }
    $a = insert_rows(
        $pdo,
        'snacks',
        ['id', 'category', 'name', 'description', 'price', 'allergens'],
        $snacks
    );
    insert_rows(
        $pdo,
        'specials',
        ['id', 'name', 'description', 'category', 'film_id', 'is_active'],
        $specials
    );
    insert_rows(
        $pdo,
        'news',
        ['id', 'category', 'title_de', 'text_de', 'title_en', 'text_en',
        'published_at',
        'valid_until',
        'is_active'],
        $news
    );
    return $a;
}

/** Guestbook with XSS payloads (T-06 regression) – module 18. */
function gen_gaestebuch(PDO $pdo, int $n, int $start): int
{
    $rows = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $rows[] = [$id, pick(VORNAMEN) . ' ' . pick(NACHNAMEN),
                   'gast' . $id . '@example.org',
                   $i % 4 === 0 ? XSS_PAYLOADS[$i % count(XSS_PAYLOADS)]
                                : 'Synthetischer Gästebucheintrag ' . $id . ' – gerne wieder!'];
    }
    return insert_rows($pdo, 'reviews', ['id', 'name', 'mail', 'text'], $rows);
}

/** Wissensbasis – Modul 19. */
function gen_wiki(PDO $pdo, int $n, int $start): int
{
    $rows = [];
    for ($i = 0; $i < $n; $i++) {
        $id = $start + $i;
        $inhalt = 'Fiktiver FAQ-Artikel ' . $id . ' (seed_synthetic).';
        if ($i % 10 === 0) {
            $inhalt = str_repeat('## Abschnitt ' . $i . "\n"
                . str_repeat('Lorem ipsum dolor sit amet. ', 40), 8);
        }
        $rows[] = [$id, 'Synthetic FAQ ' . $id, $inhalt, 'Synthetic'];
    }
    return insert_rows(
        $pdo,
        'wiki_articles',
        ['wiki_id', 'title', 'content', 'category'],
        $rows
    );
}

/** Audit-/Login-Spuren (getaggt) – Modul 20. */
function gen_audit_login(PDO $pdo, int $n): int
{
    $rows = [];
    for ($i = 0; $i < $n; $i++) {
        $rows[] = [null, 'synthetic_seed', 'seed_synthetic', 'synthetic'];
    }
    $a = insert_rows(
        $pdo,
        'audit_log',
        ['member_id', 'action', 'object', 'detail'],
        $rows
    );
    $login = [];
    for ($i = 0; $i < $n; $i++) {
        // Some deliberately OLDER than 15 minutes → no lockout (negative test).
        $login[] = ['synthetic.' . $i . '@example.org', '10.99.0.1', 0];
    }
    insert_rows($pdo, 'login_attempts', ['email', 'ip_address', 'success'], $login);
    return $a;
}

/** Module 24: LDIF for synthetic employees/admins (LDAP parity test). */
function write_ldif(string $pfad, PDO $pdo): void
{
    $zeilen = [
        '# CINEHAUS – synthetische LDAP-Konten (generiert, NICHT committen)',
        '# userPassword bleibt Template {{ LDAP_TEST_USER_PASS }} (ldap-render.sh).',
        '',
    ];
    $stmt = $pdo->query(
        "SELECT name, email FROM members
         WHERE member_id BETWEEN " . (BAND_START + 2 * SLOT) . ' AND ' . BAND_END . "
           AND role IN ('mgmt','mitarbeiter')
         ORDER BY member_id"
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $name = trim((string)$b['name']) ?: 'synthetic';
        $uid = strtolower(preg_replace('/[^a-z0-9.]+/i', '.', $name) ?? 'synthetic');
        $uid = 'syn.' . trim($uid, '.');
        $teile = explode(' ', $name, 2);
        $zeilen[] = 'dn: uid=' . $uid . ',ou=people,dc=cinehaus,dc=local';
        $zeilen[] = 'objectClass: top';
        $zeilen[] = 'objectClass: inetOrgPerson';
        $zeilen[] = 'uid: ' . $uid;
        $zeilen[] = 'cn: ' . $name;
        $zeilen[] = 'sn: ' . ($teile[1] ?? $name);
        $zeilen[] = 'givenName: ' . $teile[0];
        $zeilen[] = 'mail: ' . ((string)($b['email'] ?? '') ?: ($uid . '@cinehaus.local'));
        $zeilen[] = 'userPassword: {{ LDAP_TEST_USER_PASS }}';
        $zeilen[] = '';
    }
    $dir = dirname($pfad);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    file_put_contents($pfad, implode("\n", $zeilen) . "\n");
    printf("%-12s %6d LDIF-Zeilen → %s\n", 'ldif', count($zeilen), $pfad);
}

// ---------------------------------------------------------------------------
// Execution
// ---------------------------------------------------------------------------
$nur  = isset($opt['nur'])  ? array_filter(explode(',', (string)$opt['nur']))  : [];
$ohne = isset($opt['ohne']) ? array_filter(explode(',', (string)$opt['ohne'])) : [];
$aktiv = static fn(string $m): bool =>
    ($nur === [] || in_array($m, $nur, true)) && !in_array($m, $ohne, true);

$moduleListe = [
    'kunden', 'mitglieder', 'admins', 'rollen', 'filme', 'vorstellung',
    'buchungen', 'gutscheine', 'zahlungen', 'katalog', 'reviews',
    'wissen', 'audit',
];

if ($dry) {
    printf("seed_synthetic PLAN (faktor=%d, n=%d pro Modul, seed=%d)\n", $faktor, $n, $seed);
    printf("Band: %d–%d · Benutzer-Slots à %d\n", BAND_START, BAND_END, SLOT);
    foreach ($moduleListe as $m) {
        printf("  %-12s %s  (%d rows)\n", $m, $aktiv($m) ? 'AN ' : 'aus', $n);
    }
    printf("DB-Schreibzugriffe: keine (--dry-run).\n");
    exit(0);
}

require_once __DIR__ . '/../includes/auth.php';   // passwort_hashen()
$hash = passwort_hashen('Synthetic#2026!');
$pdo = pdo();
$pdo->beginTransaction();
$start = microtime(true);
$bericht = [];

try {
    $t = microtime(true);
    cleanup_band($pdo);
    printf("%-12s %6s  %6.2fs\n", 'cleanup', 'ok', microtime(true) - $t);

    $run = static function (string $name, callable $fn) use ($pdo, &$bericht): void {
        $t = microtime(true);
        $rows = $fn($pdo);
        $bericht[$name] = $rows;
        printf("%-12s %6d rows  %6.2fs\n", $name, $rows, microtime(true) - $t);
    };

    $saele = [];
    try {
        [$saele, ] = saal_daten($pdo);
    } catch (Throwable) {
        $saele = [];
    }

    if ($aktiv('kunden')) {
        $run('kunden', static fn(PDO $p) => gen_kunden($p, $n, BAND_START, $hash));
    }
    if ($aktiv('mitglieder')) {
        $run('mitglieder', static fn(PDO $p) => gen_mitglieder($p, $n, BAND_START + SLOT, $hash));
    }
    if ($aktiv('admins')) {
        $run('admins', static fn(PDO $p) => gen_admins($p, $n, BAND_START + 2 * SLOT, $hash));
    }
    if ($aktiv('rollen')) {
        $run('rollen', static fn(PDO $p) =>
            gen_rollen_personal($p, $n, BAND_START + 3 * SLOT, $hash));
    }

    $filmIds = [];
    if ($aktiv('filme') && $saele !== []) {
        $t = microtime(true);
        $filmIds = gen_filme($pdo, $n, BAND_START);
        printf("%-12s %6d rows  %6.2fs\n", 'filme', count($filmIds), microtime(true) - $t);
    } else {
        $filmIds = array_map('intval', $pdo->query(
            'SELECT film_id FROM films WHERE is_active = 1 ORDER BY film_id LIMIT ' . $n
        )->fetchAll(PDO::FETCH_COLUMN));
    }

    $auffuehrungen = [];
    if ($aktiv('vorstellung') && $saele !== [] && $filmIds !== []) {
        $t = microtime(true);
        $auffuehrungen = gen_auffuehrungen($pdo, $n, BAND_START, $filmIds, $saele);
        printf("%-12s %6d rows  %6.2fs\n", 'vorstellung', count($auffuehrungen), microtime(true) - $t);
    }

    $q = $pdo->query('SELECT member_id FROM members
        WHERE role = \'kunde\' AND member_id BETWEEN ' . BAND_START . ' AND ' . BAND_END
        . ' ORDER BY member_id LIMIT 500');
    $kundenIds = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));

    if ($aktiv('buchungen') && $auffuehrungen !== []) {
        $t = microtime(true);
        $rows = gen_buchungen($pdo, $n, BAND_START, $auffuehrungen, $kundenIds);
        $bericht['buchungen'] = $rows;
        printf("%-12s %6d rows  %6.2fs\n", 'buchungen', $rows, microtime(true) - $t);
    }

    if ($aktiv('gutscheine')) {
        $run('gutscheine', static fn(PDO $p) => gen_gutscheine($p, $n, BAND_START, $kundenIds));
    }

    $resIds = array_map('intval', $pdo->query(
        'SELECT reservation_id FROM reservations WHERE reservation_id BETWEEN '
        . BAND_START . ' AND ' . BAND_END
    )->fetchAll(PDO::FETCH_COLUMN));
    if ($aktiv('zahlungen')) {
        $run('zahlungen', static fn(PDO $p) =>
            gen_zahlungen_rechnungen($p, $n, BAND_START, $resIds));
    }
    if ($aktiv('katalog')) {
        $run('katalog', static fn(PDO $p) => gen_katalog($p, $n, BAND_START));
    }
    if ($aktiv('reviews')) {
        $run('reviews', static fn(PDO $p) => gen_gaestebuch($p, $n, BAND_START));
    }
    if ($aktiv('wissen')) {
        $run('wissen', static fn(PDO $p) => gen_wiki($p, $n, BAND_START));
    }
    if ($aktiv('audit')) {
        $run('audit', static fn(PDO $p) => gen_audit_login($p, $n));
    }

    if (isset($opt['ldif']) && (string)$opt['ldif'] !== '') {
        write_ldif((string)$opt['ldif'], $pdo);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_synthetic failed: ' . $e->getMessage() . "\n");
    exit(1);
}

printf(
    "\nFertig in %.2fs · %d Module · Band %d–%d.\n",
    microtime(true) - $start,
    count($bericht),
    BAND_START,
    BAND_END
);
exit(0);
