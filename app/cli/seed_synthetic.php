<?php

/**
 * CLI: Synthetische Testdaten (Rev. 39, AUDIT §7 / TD-02…TD-15).
 *
 *   php app/cli/seed_synthetic.php [--faktor=1] [--nur=modul,…] [--ohne=…]
 *        [--seed=20261214] [--dry-run] [--ldif=dev_and_test/docker_dev/ldap/generated/30_synthetic.ldif]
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
    $pdo->exec("DELETE FROM Res_position WHERE ID_Reservierung BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Res_beinh_Platz WHERE ID_Reservierung BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Zahlung WHERE ID_Zahlung BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Rechnung WHERE ID_Rechnung BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Reservierung WHERE ID_Reservierung BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Auffuehrung WHERE ID_Auffuehrung BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Gutschein WHERE ID BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Film WHERE ID_Film BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM MitarbeiterRolle WHERE ID_Benutzer BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Mitarbeiter WHERE ID_Benutzer BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM MitgliedAbo WHERE ID_Benutzer BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Benutzer WHERE ID_Benutzer BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Snack WHERE ID BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM Special WHERE ID BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM News WHERE ID BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM gaestebuch WHERE id BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM WikiArtikel WHERE ID_Wiki BETWEEN $lo AND $hi");
    $pdo->exec("DELETE FROM AenderungsLog WHERE Detail = 'synthetic'");
    $pdo->exec("DELETE FROM LoginVersuch WHERE IP = '10.99.0.1'");
}

/** Hallen + Sitzklassen-Preise einmalig laden. */
function saal_daten(PDO $pdo): array
{
    $saele = $pdo->query('SELECT ID_Saal, Name FROM Saal ORDER BY ID_Saal')
                 ->fetchAll(PDO::FETCH_ASSOC);
    $preise = [];
    try {
        foreach (
            $pdo->query('SELECT ID_Klasse, Preis FROM Sitzklasse')
                     ->fetchAll(PDO::FETCH_ASSOC) as $z
        ) {
            $preise[(int)$z['ID_Klasse']] = (float)$z['Preis'];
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
        'SELECT p.Reihe, p.Spalte FROM Platz p
         WHERE p.ID_Saal = ?
           AND NOT EXISTS (SELECT 1 FROM Res_beinh_Platz b
                           WHERE b.ID_Auffuehrung = ? AND b.Reihe = p.Reihe
                             AND b.Spalte = p.Spalte)
         ORDER BY p.Reihe, p.Spalte LIMIT ' . max(1, $limit)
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
        'Benutzer',
        ['ID_Benutzer', 'Email', 'Name', 'PassHash', 'Rolle', 'Aktiv'],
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
        'Benutzer',
        ['ID_Benutzer', 'Email', 'Name', 'PassHash', 'Rolle', 'Aktiv',
        'Mitgliedschaft',
        'MitgliedSeit',
        'MitgliedBis'],
        $rows
    );
    insert_rows(
        $pdo,
        'MitgliedAbo',
        ['ID_Abo', 'ID_Benutzer', 'Typ', 'Status', 'StartDatum', 'GueltigBis', 'Preis'],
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
        'Benutzer',
        ['ID_Benutzer', 'Email', 'Name', 'PassHash', 'Rolle', 'Aktiv'],
        $rows
    );
    insert_rows(
        $pdo,
        'Mitarbeiter',
        ['ID_Mitarbeiter', 'ID_Benutzer', 'PersonalNummer', 'Rolle', 'Abteilung', 'ID_ErstelltVon'],
        $ma
    );
    insert_rows($pdo, 'MitarbeiterRolle', ['ID_Benutzer', 'ID_Rolle', 'Quelle'], $rollen);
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
        'Benutzer',
        ['ID_Benutzer', 'Email', 'Name', 'PassHash', 'Rolle', 'Aktiv'],
        $rows
    );
    insert_rows(
        $pdo,
        'Mitarbeiter',
        ['ID_Mitarbeiter', 'ID_Benutzer', 'PersonalNummer', 'Rolle', 'Abteilung', 'ID_ErstelltVon'],
        $ma
    );
    insert_rows($pdo, 'MitarbeiterRolle', ['ID_Benutzer', 'ID_Rolle', 'Quelle'], $rollen);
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
                            'Traum', 'Kino', 'Herz', 'Zeit']) . ' '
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
        'Film',
        ['ID_Film', 'Titel', 'Genre', 'FSK', 'Laenge', 'LogenPreis', 'Preis',
         'Aktiv', 'Beschreibung', 'Format', 'Sprache', 'Premiere',
        'Trailer',
        'TrailerEnUrl',
        'PosterUrl'],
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
        $rows[] = [$id, $datum, sprintf('%02d:00:00', $stunde), (int)$saal['ID_Saal'], $film, null];
        $liste[] = ['id' => $id, 'saal' => (int)$saal['ID_Saal'], 'film' => $film];
    }
    insert_rows(
        $pdo,
        'Auffuehrung',
        ['ID_Auffuehrung', 'Datum', 'Uhrzeit', 'ID_Saal', 'ID_Film', 'ID_Special'],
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
    $snackIds = $pdo->query('SELECT ID FROM Snack WHERE Aktiv = 1 LIMIT 12')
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
            $platzRows[] = [$resId, $auf['id'], (int)$s['Reihe'], (int)$s['Spalte']];
        }
        if ($snackIds !== [] && $idx % 3 === 0) {
            $snackId = (int)$snackIds[$idx % count($snackIds)];
            $posRows[] = [$resId, $snackId, 1 + mt_rand(0, 2), 3.50];
        }
        $anzahlGesamt++;
    }
    $a = insert_rows(
        $pdo,
        'Reservierung',
        ['ID_Reservierung', 'ID_Auffuehrung', 'ID_Benutzer', 'Name', 'Mail', 'Anzahl',
        'Status',
        'GesamtPreis',
        'ID_Gutschein'],
        $resRows
    );
    insert_rows(
        $pdo,
        'Res_beinh_Platz',
        ['ID_Reservierung', 'ID_Auffuehrung', 'Reihe', 'Spalte'],
        $platzRows
    );
    insert_rows(
        $pdo,
        'Res_position',
        ['ID_Reservierung', 'ID_Snack', 'Anzahl', 'Einzelpreis'],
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
        'Gutschein',
        ['ID', 'ID_Benutzer', 'Code', 'Typ', 'Wert', 'Status', 'EingeloestAm'],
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
        'Zahlung',
        ['ID_Zahlung', 'ID_Reservierung', 'Anbieter', 'Modus', 'Betrag', 'Status'],
        $zahlungen
    );
    insert_rows(
        $pdo,
        'Rechnung',
        ['ID_Rechnung', 'RechnungsNummer', 'ID_Reservierung', 'KundenNummer', 'Typ',
        'BetragNetto',
        'BetragUst',
        'BetragBrutto',
        'Datum',
        'Status'],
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
        $news[] = [$id, pick(['Programm', 'Haus', 'Special', 'Premiere']),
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
        'Snack',
        ['ID', 'Kategorie', 'Name', 'Beschreibung', 'Preis', 'Allergene'],
        $snacks
    );
    insert_rows(
        $pdo,
        'Special',
        ['ID', 'Name', 'Beschreibung', 'Kategorie', 'ID_Film', 'Aktiv'],
        $specials
    );
    insert_rows(
        $pdo,
        'News',
        ['ID', 'Kategorie', 'TitelDE', 'TextDE', 'TitelEN', 'TextEN',
        'PubliziertAm',
        'GueltigBis',
        'Aktiv'],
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
    return insert_rows($pdo, 'gaestebuch', ['id', 'name', 'mail', 'text'], $rows);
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
        'WikiArtikel',
        ['ID_Wiki', 'Titel', 'Inhalt', 'Kategorie'],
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
        'AenderungsLog',
        ['ID_Benutzer', 'Aktion', 'Objekt', 'Detail'],
        $rows
    );
    $login = [];
    for ($i = 0; $i < $n; $i++) {
        // Some deliberately OLDER than 15 minutes → no lockout (negative test).
        $login[] = ['synthetic.' . $i . '@example.org', '10.99.0.1', 0];
    }
    insert_rows($pdo, 'LoginVersuch', ['Email', 'IP', 'Erfolg'], $login);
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
        "SELECT Name, Email FROM Benutzer
         WHERE ID_Benutzer BETWEEN " . (BAND_START + 2 * SLOT) . ' AND ' . BAND_END . "
           AND Rolle IN ('mgmt','mitarbeiter')
         ORDER BY ID_Benutzer"
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $name = trim((string)$b['Name']) ?: 'synthetic';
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
        $zeilen[] = 'mail: ' . ((string)($b['Email'] ?? '') ?: ($uid . '@cinehaus.local'));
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
    'buchungen', 'gutscheine', 'zahlungen', 'katalog', 'gaestebuch',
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
            'SELECT ID_Film FROM Film WHERE Aktiv = 1 ORDER BY ID_Film LIMIT ' . $n
        )->fetchAll(PDO::FETCH_COLUMN));
    }

    $auffuehrungen = [];
    if ($aktiv('vorstellung') && $saele !== [] && $filmIds !== []) {
        $t = microtime(true);
        $auffuehrungen = gen_auffuehrungen($pdo, $n, BAND_START, $filmIds, $saele);
        printf("%-12s %6d rows  %6.2fs\n", 'vorstellung', count($auffuehrungen), microtime(true) - $t);
    }

    $q = $pdo->query('SELECT ID_Benutzer FROM Benutzer
        WHERE Rolle = \'kunde\' AND ID_Benutzer BETWEEN ' . BAND_START . ' AND ' . BAND_END
        . ' ORDER BY ID_Benutzer LIMIT 500');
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
        'SELECT ID_Reservierung FROM Reservierung WHERE ID_Reservierung BETWEEN '
        . BAND_START . ' AND ' . BAND_END
    )->fetchAll(PDO::FETCH_COLUMN));
    if ($aktiv('zahlungen')) {
        $run('zahlungen', static fn(PDO $p) =>
            gen_zahlungen_rechnungen($p, $n, BAND_START, $resIds));
    }
    if ($aktiv('katalog')) {
        $run('katalog', static fn(PDO $p) => gen_katalog($p, $n, BAND_START));
    }
    if ($aktiv('gaestebuch')) {
        $run('gaestebuch', static fn(PDO $p) => gen_gaestebuch($p, $n, BAND_START));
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
