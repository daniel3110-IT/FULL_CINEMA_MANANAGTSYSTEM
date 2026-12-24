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
        'filme_aktiv'      => stat_zahl('SELECT COUNT(*) AS n FROM Film WHERE Aktiv = 1'),
        'vo_heute'         => stat_zahl('SELECT COUNT(*) AS n FROM Auffuehrung WHERE Datum = CURDATE()'),
        'vo_7_tage'        => stat_zahl('SELECT COUNT(*) AS n FROM Auffuehrung WHERE Datum BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY'),
        'res_gesamt'       => stat_zahl('SELECT COUNT(*) AS n FROM Reservierung'),
        'res_7_tage'       => stat_zahl('SELECT COUNT(*) AS n FROM Reservierung WHERE GeaendertAm >= NOW() - INTERVAL 7 DAY'),
        'res_30_tage'      => stat_zahl('SELECT COUNT(*) AS n FROM Reservierung WHERE GeaendertAm >= NOW() - INTERVAL 30 DAY'),
        'umsatz_7_tage'    => stat_summe("SELECT COALESCE(SUM(GesamtPreis),0) AS s FROM Reservierung WHERE Status <> 'storniert' AND GeaendertAm >= NOW() - INTERVAL 7 DAY"),
        'umsatz_30_tage'   => stat_summe("SELECT COALESCE(SUM(GesamtPreis),0) AS s FROM Reservierung WHERE Status <> 'storniert' AND GeaendertAm >= NOW() - INTERVAL 30 DAY"),
        'kunden'           => stat_zahl("SELECT COUNT(*) AS n FROM Benutzer WHERE Rolle = 'kunde'"),
        'admins'           => stat_zahl("SELECT COUNT(*) AS n FROM Benutzer WHERE Rolle = 'mgmt'"),
        'gutschein_offen'  => stat_zahl("SELECT COUNT(*) AS n FROM Gutschein WHERE Status = 'offen'"),
        'snacks_aktiv'     => stat_zahl('SELECT COUNT(*) AS n FROM Snack WHERE Aktiv = 1'),
        'specials_aktiv'   => stat_zahl('SELECT COUNT(*) AS n FROM Special WHERE Aktiv = 1'),
        'chat_nachrichten' => stat_zahl('SELECT COUNT(*) AS n FROM ChatNachricht'),
        'api_24h'          => stat_zahl('SELECT COUNT(*) AS n FROM ApiZugriff WHERE Zeit >= NOW() - INTERVAL 24 HOUR'),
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
    "SELECT COUNT(*) AS n FROM Reservierung
      WHERE Status = 'reserviert'
        AND ID_Auffuehrung IN (SELECT ID_Auffuehrung FROM Auffuehrung WHERE Datum >= CURDATE())"
));

// Rev. 72 (Slice 5): expanded operational & financial KPIs (cached, 60 s tag `stats`).
$statErweitert = query_cache_holen('stats:erweitert', 60, static function (): array {
    return [
        'tickets_gesamt'   => stat_zahl(
            "SELECT COUNT(*) AS n FROM Res_beinh_Platz rbp
               JOIN Reservierung r ON r.ID_Reservierung = rbp.ID_Reservierung
              WHERE r.Status <> 'storniert'"
        ),
        'tickets_30'       => stat_zahl(
            "SELECT COUNT(*) AS n FROM Res_beinh_Platz rbp
               JOIN Reservierung r ON r.ID_Reservierung = rbp.ID_Reservierung
              WHERE r.Status <> 'storniert' AND r.GeaendertAm >= NOW() - INTERVAL 30 DAY"
        ),
        'storno_gesamt'    => stat_zahl("SELECT COUNT(*) AS n FROM Reservierung WHERE Status = 'storniert'"),
        'pos_bar_30'       => stat_summe(
            "SELECT COALESCE(SUM(Betrag),0) AS s FROM KassenZahlung
              WHERE Zahlungsart = 'bar' AND Zeit >= NOW() - INTERVAL 30 DAY"
        ),
        'pos_karte_30'     => stat_summe(
            "SELECT COALESCE(SUM(Betrag),0) AS s FROM KassenZahlung
              WHERE Zahlungsart = 'karte' AND Zeit >= NOW() - INTERVAL 30 DAY"
        ),
        'pos_trans_30'     => stat_zahl(
            'SELECT COUNT(*) AS n FROM KassenTransaktion WHERE ErstelltAm >= NOW() - INTERVAL 30 DAY'
        ),
        'snack_umsatz_30'  => stat_summe(
            "SELECT COALESCE(SUM(rp.Anzahl * rp.Einzelpreis),0) AS s FROM Res_position rp
               JOIN Reservierung r ON r.ID_Reservierung = rp.ID_Reservierung
              WHERE r.Status <> 'storniert' AND r.GeaendertAm >= NOW() - INTERVAL 30 DAY"
        ),
        'mitglieder_aktiv' => stat_zahl(
            "SELECT COUNT(*) AS n FROM MitgliedAbo
              WHERE Status IN ('aktiv', 'gekuendigt') AND GueltigBis >= CURDATE()"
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
    'SELECT DAYOFWEEK(GeaendertAm) AS dw, COUNT(*) AS n
     FROM Reservierung WHERE GeaendertAm >= NOW() - INTERVAL 30 DAY
     GROUP BY DAYOFWEEK(GeaendertAm)'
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
$rez = pdo()->query('SELECT Status, COUNT(*) AS n FROM Gutschein GROUP BY Status');
while ($zeile = $rez->fetch(PDO::FETCH_ASSOC)) {
    $gutStatus[(string)$zeile['Status']] = (int)$zeile['n'];
}

// 5) Genre-Verteilung (aktive Filme, Top 6).
$genre = pdo()->query(
    'SELECT Genre, COUNT(*) AS n FROM Film WHERE Aktiv = 1
     GROUP BY Genre ORDER BY n DESC, Genre LIMIT 6'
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
        $bedingungen[] = '(f.Titel LIKE ? OR f.Genre LIKE ?)';
        $werte[] = '%' . $filterQ . '%';
        $werte[] = '%' . $filterQ . '%';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterVon) === 1) {
        $bedingungen[] = 'r.GeaendertAm >= ?';
        $werte[] = $filterVon . ' 00:00:00';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterBis) === 1) {
        $bedingungen[] = 'r.GeaendertAm <= ?';
        $werte[] = $filterBis . ' 23:59:59';
    }
    if ($filterStatus !== '') {
        $bedingungen[] = 'r.Status = ?';
        $werte[] = $filterStatus;
    }
    if ($bedingungen !== []) {
        $sqlFilter = 'SELECT r.ID_Reservierung, r.BuchungsNummer, r.Status, r.GesamtPreis,
                             r.GeaendertAm, f.Titel, a.Datum, a.Uhrzeit
                      FROM Reservierung r
                      LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = r.ID_Auffuehrung
                      LEFT JOIN Film f ON f.ID_Film = a.ID_Film
                      WHERE ' . implode(' AND ', $bedingungen) . '
                      ORDER BY r.GeaendertAm DESC
                      LIMIT 100';
        $stmtFilter = pdo()->prepare($sqlFilter);
        $stmtFilter->execute($werte);
        $buchungenFilter = $stmtFilter->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Rev. 66 (Slice 3): moved from the Management landing page ("Kennzahlen &
// Statistiken" → Auswertung): today's hall occupancy in %.
$saalKapazitaet = [];
foreach (pdo()->query('SELECT ID_Saal, COUNT(*) AS n FROM Platz GROUP BY ID_Saal') as $platzReihe) {
    $saalKapazitaet[(int)$platzReihe['ID_Saal']] = (int)$platzReihe['n'];
}
$saalBelegtTag = [];
$auslastungRez = pdo()->prepare(
    "SELECT a.ID_Saal, COUNT(*) AS n
       FROM Res_beinh_Platz rbp
       JOIN Reservierung r ON r.ID_Reservierung = rbp.ID_Reservierung
       JOIN Auffuehrung a ON a.ID_Auffuehrung = rbp.ID_Auffuehrung
      WHERE r.Status <> 'storniert' AND a.Datum = ?
      GROUP BY a.ID_Saal"
);
$auslastungRez->execute([date('Y-m-d')]);
while ($auslastungZeile = $auslastungRez->fetch(PDO::FETCH_ASSOC)) {
    $saalBelegtTag[(int)$auslastungZeile['ID_Saal']] = (int)$auslastungZeile['n'];
}
$saalAuslastung = [];
$saalRez = pdo()->query('SELECT ID_Saal, Name FROM Saal ORDER BY ID_Saal');
while ($saalZeile = $saalRez->fetch(PDO::FETCH_ASSOC)) {
    $idS = (int)$saalZeile['ID_Saal'];
    $kap = $saalKapazitaet[$idS] ?? 0;
    $saalAuslastung[] = [
        'label' => (string)$saalZeile['Name'],
        'wert'  => $kap > 0 ? round(($saalBelegtTag[$idS] ?? 0) / $kap * 100, 1) : 0.0,
    ];
}

// Rev. 72 (Slice 5): CSV export of the filtered bookings (pre-layout dispatch
// in app/index.php — pure CSV, no HTML around it).
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="statistik_buchungen_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM for Excel
    fputcsv($out, ['Buchung', 'Film', 'Datum', 'Uhrzeit', 'Status', 'Betrag', 'Geaendert'], ';', '"', '\\');
    foreach ($buchungenFilter as $bf) {
        fputcsv($out, [
            (string)($bf['BuchungsNummer'] ?? ''),
            (string)($bf['Titel'] ?? ''),
            (string)($bf['Datum'] ?? ''),
            substr((string)($bf['Uhrzeit'] ?? ''), 0, 5),
            (string)($bf['Status'] ?? ''),
            number_format((float)($bf['GesamtPreis'] ?? 0), 2, ',', ''),
            (string)($bf['GeaendertAm'] ?? ''),
        ], ';', '"', '\\');
    }
    fclose($out);
    exit;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
