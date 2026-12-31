<?php

/**
 * Controller: admin_statistics (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_statistics.php.
 * Admin-Interface: Statistiken & Dashboard (Rev. 16, Kundenwunsch).
 * - mgmt role only (requireRolle).
 * - Counter (Kacheln): Filme, Vorstellungen, Buchungen, Umsatz, Konten,
 *   Vouchers, snacks, specials, chat/API activity.
 * - Diagramme: reines Inline-SVG (Projektregel: KEINE externen CDNs/Libs):
 *   Umsatz 14 Tage (Verlauf), Buchungen pro Wochentag, Top-Filme,
 *   Gutschein-Status, Genre-Verteilung.
 * - Datenquelle: Live-DB (Reservierung.GeAendertAm als Bewegungsdatum).
 */

declare(strict_types=1);

requireRolle('mgmt');

// Rev. 48.9: shared SQL/SVG helpers (stat_zahl, stat_euro, stat_summe,
// stat_umsatz_verlauf, stat_top_filme, stat_svg_balken, stat_svg_verlauf)
// live in includes/statistics_lib.php – used by this page AND the
// Management-Interface dashboard sections.
require_once __DIR__ . '/../includes/statistics_lib.php';

// ------------------------------------------------------------------ Counter
// Rev. 59 (T1.9): counters are cached for 60 s (tag `stats`); write paths call
// query_cache_invalidieren('stats') (seats.php, POS checkout).
require_once __DIR__ . '/../includes/query_cache.php';
$stat = query_cache_holen('stats:counter', 60, static function (): array {
    return [
        'filme_aktiv'      => stat_zahl('SELECT COUNT(*) AS n FROM films WHERE is_active = 1'),
        'vo_heute'         => stat_zahl('SELECT COUNT(*) AS n FROM screenings WHERE date = CURDATE()'),
        'vo_7_tage'        => stat_zahl('SELECT COUNT(*) AS n FROM screenings WHERE date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY'),
        'res_gesamt'       => stat_zahl('SELECT COUNT(*) AS n FROM reservations'),
        'res_7_tage'       => stat_zahl('SELECT COUNT(*) AS n FROM reservations WHERE updated_at >= NOW() - INTERVAL 7 DAY'),
        'res_30_tage'      => stat_zahl('SELECT COUNT(*) AS n FROM reservations WHERE updated_at >= NOW() - INTERVAL 30 DAY'),
        'umsatz_7_tage'    => stat_summe("SELECT COALESCE(SUM(total_price),0) AS s FROM reservations WHERE status <> 'storniert' AND updated_at >= NOW() - INTERVAL 7 DAY"),
        'umsatz_30_tage'   => stat_summe("SELECT COALESCE(SUM(total_price),0) AS s FROM reservations WHERE status <> 'storniert' AND updated_at >= NOW() - INTERVAL 30 DAY"),
        'kunden'           => stat_zahl("SELECT COUNT(*) AS n FROM members WHERE role = 'kunde'"),
        'admins'           => stat_zahl("SELECT COUNT(*) AS n FROM members WHERE role = 'mgmt'"),
        'gutschein_offen'  => stat_zahl("SELECT COUNT(*) AS n FROM vouchers WHERE status = 'offen'"),
        'snacks_aktiv'     => stat_zahl('SELECT COUNT(*) AS n FROM snacks WHERE is_active = 1'),
        'specials_aktiv'   => stat_zahl('SELECT COUNT(*) AS n FROM specials WHERE is_active = 1'),
        'chat_nachrichten' => stat_zahl('SELECT COUNT(*) AS n FROM chat_messages'),
        'api_24h'          => stat_zahl(
            'SELECT COUNT(*) AS n FROM api_access_logs WHERE created_at >= NOW() - INTERVAL 24 HOUR'
        ),
    ];
});

// Rev. 59 (T1.5): deeper metrics — computed SQL-side, cached with the same tag.
$durchschnittsBon = $stat['res_30_tage'] > 0
    ? $stat['umsatz_30_tage'] / $stat['res_30_tage']
    : 0.0;
$umsatzProKunde = $stat['kunden'] > 0
    ? $stat['umsatz_30_tage'] / $stat['kunden']
    : 0.0;
$offeneReservierungen = query_cache_holen('stats:offene_reservierungen', 60, static fn (): int => stat_zahl(
    "SELECT COUNT(*) AS n FROM reservations
      WHERE status = 'reserviert'
        AND screening_id IN (SELECT screening_id FROM screenings WHERE date >= CURDATE())"
));

// Rev. 72 (Slice 5): expanded operational & financial KPIs (cached, 60 s tag `stats`).
$statErweitert = query_cache_holen('stats:erweitert', 60, static function (): array {
    return [
        'tickets_gesamt'   => stat_zahl(
            "SELECT COUNT(*) AS n FROM reservation_seats rbp
               JOIN reservations r ON r.reservation_id = rbp.reservation_id
              WHERE r.status <> 'storniert'"
        ),
        'tickets_30'       => stat_zahl(
            "SELECT COUNT(*) AS n FROM reservation_seats rbp
               JOIN reservations r ON r.reservation_id = rbp.reservation_id
              WHERE r.status <> 'storniert' AND r.updated_at >= NOW() - INTERVAL 30 DAY"
        ),
        'storno_gesamt'    => stat_zahl("SELECT COUNT(*) AS n FROM reservations WHERE status = 'storniert'"),
        'pos_bar_30'       => stat_summe(
            "SELECT COALESCE(SUM(amount),0) AS s FROM pos_payments
              WHERE payment_method = 'bar' AND created_at >= NOW() - INTERVAL 30 DAY"
        ),
        'pos_karte_30'     => stat_summe(
            "SELECT COALESCE(SUM(amount),0) AS s FROM pos_payments
              WHERE payment_method = 'karte' AND created_at >= NOW() - INTERVAL 30 DAY"
        ),
        'pos_trans_30'     => stat_zahl(
            'SELECT COUNT(*) AS n FROM pos_transactions WHERE created_at >= NOW() - INTERVAL 30 DAY'
        ),
        'snack_umsatz_30'  => stat_summe(
            "SELECT COALESCE(SUM(rp.quantity * rp.unit_price),0) AS s FROM reservation_items rp
               JOIN reservations r ON r.reservation_id = rp.reservation_id
              WHERE r.status <> 'storniert' AND r.updated_at >= NOW() - INTERVAL 30 DAY"
        ),
        'mitglieder_aktiv' => stat_zahl(
            "SELECT COUNT(*) AS n FROM subscriptions
              WHERE status IN ('aktiv', 'gekuendigt') AND valid_until >= CURDATE()"
        ),
    ];
});
$stornoQuote = $stat['res_gesamt'] > 0
    ? round(100 * $statErweitert['storno_gesamt'] / $stat['res_gesamt'], 1)
    : 0.0;
$ticketsProBuchung = $stat['res_30_tage'] > 0
    ? round($statErweitert['tickets_30'] / $stat['res_30_tage'], 2)
    : 0.0;
$posUmsatz30 = round($statErweitert['pos_bar_30'] + $statErweitert['pos_karte_30'], 2);
$kartenAnteil = $posUmsatz30 > 0
    ? round(100 * $statErweitert['pos_karte_30'] / $posUmsatz30, 1)
    : 0.0;

// ------------------------------------------------------------------ Diagramm-Daten
// Rev. 72 (Slice 5): period selector for the revenue trend (7/14/30/90 days).
$zeitraum = (int)($_GET['zeitraum'] ?? 14);
if (!in_array($zeitraum, [7, 14, 30, 90], true)) {
    $zeitraum = 14;
}
// 1) Revenue + bookings of the selected days (full axis, including empty days).
$umsatzAchs = stat_umsatz_verlauf($zeitraum);

// 2) Buchungen pro Wochentag (letzte 30 Tage). MySQL DAYOFWEEK: 1=So … 7=Sa.
$wochentage = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
$bwMap = array_fill_keys($wochentage, 0);
$dwMap = [1 => 'So', 2 => 'Mo', 3 => 'Di', 4 => 'Mi', 5 => 'Do', 6 => 'Fr', 7 => 'Sa'];
$rez = pdo()->query(
    'SELECT DAYOFWEEK(updated_at) AS dw, COUNT(*) AS n
     FROM reservations WHERE updated_at >= NOW() - INTERVAL 30 DAY
     GROUP BY DAYOFWEEK(updated_at)'
);
while ($zeile = $rez->fetch(PDO::FETCH_ASSOC)) {
    $key = $dwMap[(int)$zeile['dw']] ?? null;
    if ($key !== null) {
        $bwMap[$key] += (int)$zeile['n'];
    }
}

// 3) Top films by bookings (not cancelled).
$topFilme = stat_top_filme(5);

// 4) Gutschein-Status-Verteilung.
$gutStatus = ['offen' => 0, 'eingeloest' => 0, 'gesperrt' => 0];
$rez = pdo()->query('SELECT status, COUNT(*) AS n FROM vouchers GROUP BY status');
while ($zeile = $rez->fetch(PDO::FETCH_ASSOC)) {
    $gutStatus[(string)$zeile['status']] = (int)$zeile['n'];
}

// 5) Genre-Verteilung (aktive Filme, Top 6).
$genre = pdo()->query(
    'SELECT genre, COUNT(*) AS n FROM films WHERE is_active = 1
     GROUP BY genre ORDER BY n DESC, genre LIMIT 6'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------ Rev. 59 (T1.5): filters
// GET search/filter inputs — applied with prepared statements only.
$filterQ      = trim((string)($_GET['q'] ?? ''));
$filterVon    = (string)($_GET['von'] ?? '');
$filterBis    = (string)($_GET['bis'] ?? '');
$filterStatus = trim((string)($_GET['status'] ?? ''));
$filterAktiv  = $filterQ !== '' || $filterVon !== '' || $filterBis !== '' || $filterStatus !== '';
$buchungenFilter = [];
if ($filterAktiv) {
    $bedingungen = [];
    $werte = [];
    if ($filterQ !== '') {
        $bedingungen[] = '(f.title LIKE ? OR f.genre LIKE ?)';
        $werte[] = '%' . $filterQ . '%';
        $werte[] = '%' . $filterQ . '%';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterVon) === 1) {
        $bedingungen[] = 'r.updated_at >= ?';
        $werte[] = $filterVon . ' 00:00:00';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterBis) === 1) {
        $bedingungen[] = 'r.updated_at <= ?';
        $werte[] = $filterBis . ' 23:59:59';
    }
    if ($filterStatus !== '') {
        $bedingungen[] = 'r.status = ?';
        $werte[] = $filterStatus;
    }
    if ($bedingungen !== []) {
        $sqlFilter = 'SELECT r.reservation_id, r.booking_number, r.status, r.total_price,
                             r.updated_at, f.title, a.date, a.screening_time
                      FROM reservations r
                      LEFT JOIN screenings a ON a.screening_id = r.screening_id
                      LEFT JOIN films f ON f.film_id = a.film_id
                      WHERE ' . implode(' AND ', $bedingungen) . '
                      ORDER BY r.updated_at DESC
                      LIMIT 100';
        $stmtFilter = pdo()->prepare($sqlFilter);
        $stmtFilter->execute($werte);
        $buchungenFilter = $stmtFilter->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Rev. 66 (Slice 3): moved from the Management landing page ("Kennzahlen &
// Statistiken" → Auswertung): today's hall occupancy in %.
$saalKapazitaet = [];
foreach (pdo()->query('SELECT hall_id, COUNT(*) AS n FROM seats GROUP BY hall_id') as $platzReihe) {
    $saalKapazitaet[(int)$platzReihe['hall_id']] = (int)$platzReihe['n'];
}
$saalBelegtTag = [];
$auslastungRez = pdo()->prepare(
    "SELECT a.hall_id, COUNT(*) AS n
       FROM reservation_seats rbp
       JOIN reservations r ON r.reservation_id = rbp.reservation_id
       JOIN screenings a ON a.screening_id = rbp.screening_id
      WHERE r.status <> 'storniert' AND a.date = ?
      GROUP BY a.hall_id"
);
$auslastungRez->execute([date('Y-m-d')]);
while ($auslastungZeile = $auslastungRez->fetch(PDO::FETCH_ASSOC)) {
    $saalBelegtTag[(int)$auslastungZeile['hall_id']] = (int)$auslastungZeile['n'];
}
$saalAuslastung = [];
$saalRez = pdo()->query('SELECT hall_id, name FROM halls ORDER BY hall_id');
while ($saalZeile = $saalRez->fetch(PDO::FETCH_ASSOC)) {
    $idS = (int)$saalZeile['hall_id'];
    $kap = $saalKapazitaet[$idS] ?? 0;
    $saalAuslastung[] = [
        'label' => (string)$saalZeile['name'],
        'wert'  => $kap > 0 ? round(($saalBelegtTag[$idS] ?? 0) / $kap * 100, 1) : 0.0,
    ];
}

// Rev. 115 (Phase II S2-006): CSV export — one dataset per chart (`?csv=<key>`)
// plus the legacy filtered booking list (`?csv=1`). Pure CSV, dispatched
// before any layout output; aggregates are the real SQL numbers computed above.
if (isset($_GET['csv'])) {
    require_once __DIR__ . '/../includes/statistics_csv.php';
    $csvTyp = (string)$_GET['csv'];
    if ($csvTyp === '' || $csvTyp === '1') {
        $csvTyp = 'buchungen';
    }
    $csvExportiert = stat_csv_export($csvTyp, [
        'verlauf'    => $umsatzAchs,
        'wochentag'  => $bwMap,
        'topfilme'   => $topFilme,
        'gutscheine' => $gutStatus,
        'genres'     => $genre,
        'auslastung' => $saalAuslastung,
        'bar'        => $statErweitert['pos_bar_30'],
        'karte'      => $statErweitert['pos_karte_30'],
        'tickets'    => max(0.0, (float)$stat['umsatz_30_tage']
            - (float)$statErweitert['snack_umsatz_30']),
        'snacks'     => $statErweitert['snack_umsatz_30'],
        'buchungen'  => $buchungenFilter,
    ]);
    if ($csvExportiert) {
        exit;
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
