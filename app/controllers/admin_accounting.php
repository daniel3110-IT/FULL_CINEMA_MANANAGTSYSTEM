<?php

/**
 * Controller: admin_accounting (Rev. 67 / WP3) — Buchungen / Rechnungswesen.
 *
 * Owns the POS accounting views that were moved out of the Kassensystem:
 * Tagesabschluss (all open KassenSessions) + Kassenbuch (current session).
 * Cashiers/POS operators must not see closing or ledger totals in the POS
 * screen — those live here exclusively.
 *
 * Auth: route_guard() → seiten_recht_map()['admin_accounting'] = 'accounting.view'
 * (Admin 'mgmt' short-circuit OR PersonalRolle accounting / Buchhaltung).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/pos_session.php';
require_once __DIR__ . '/../includes/accounting_overview.php';   // Rev. 69 (Slice 5)
require_once __DIR__ . '/../includes/time_tracking.php';        // Rev. 73 (Slice 4)

$benutzerId = (int)(benutzer_id() ?? 0);
$fehler = [];
$meldungen = [];

// ------------------------------------------------------------------ POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'kasse_schliessen') {
        $sessionIdPost = (int)($_POST['session_id'] ?? 0);
        $sessionOffen = $sessionIdPost > 0 ? pos_session_holen($sessionIdPost) : null;
        if ($sessionOffen === null || (string)$sessionOffen['Status'] !== 'offen') {
            $fehler[] = __t('Keine offene Kasse vorhanden.', 'No open register session.');
        } else {
            // Rev. 68 (Slice 2): optional Ist-Bestand + Notiz from the Z-report form.
            $istRoh = trim((string)($_POST['ist_bestand'] ?? ''));
            $istBestand = $istRoh !== ''
                ? max(0.0, (float)str_replace(',', '.', $istRoh)) : null;
            $notiz = (string)($_POST['notiz'] ?? '');
            $abschluss = pos_session_schliessen($sessionIdPost, $benutzerId, false, $istBestand, $notiz);
            audit(
                'kasse_abgeschlossen',
                'KassenSession#' . $sessionIdPost,
                'Bar ' . number_format($abschluss['bar_summe'], 2, '.', '')
                    . ' / Karte ' . number_format($abschluss['karte_summe'], 2, '.', '')
                    . ($abschluss['differenz'] !== null
                        ? ' / Differenz ' . number_format((float)$abschluss['differenz'], 2, '.', '')
                        : '')
            );
            $meldungen[] = __t(
                'Tagesabschluss gespeichert – Kasse geschlossen.',
                'Daily closing saved – register closed.'
            )
                . ' Bar: ' . number_format($abschluss['bar_summe'], 2, ',', '.') . ' €'
                . ' · Karte: ' . number_format($abschluss['karte_summe'], 2, ',', '.') . ' €';
        }
    } elseif ($aktion === 'rechnung_status') {
        // Rev. 72 (Slice 6): invoice payment-status workflow (offen|bezahlt|storniert).
        $rid = (int)($_POST['rechnung_id'] ?? 0);
        $neu = (string)($_POST['neuer_status'] ?? '');
        if ($rid > 0 && in_array($neu, ['offen', 'bezahlt', 'storniert'], true)) {
            try {
                $upd = pdo()->prepare('UPDATE Rechnung SET Status = ? WHERE ID_Rechnung = ?');
                $upd->execute([$neu, $rid]);
                audit('rechnung_status', 'Rechnung#' . $rid, $neu);
                $meldungen[] = __t('Rechnungsstatus aktualisiert.', 'Invoice status updated.');
            } catch (PDOException) {
                $fehler[] = __t(
                    'Rechnungsstatus konnte nicht gespeichert werden.',
                    'Invoice status could not be saved.'
                );
            }
        } else {
            $fehler[] = __t('Ungültiger Rechnungsstatus.', 'Invalid invoice status.');
        }
    }
}

// ------------------------------------------------------------------ Filters
$statusFilter = (string)($_GET['status'] ?? '');
if (!in_array($statusFilter, ['offen', 'geschlossen'], true)) {
    $statusFilter = '';
}

// Rev. 72 (Slice 6): multi-criteria booking filter (unified web + POS list) — GET, whitelisted.
$bq = trim((string)($_GET['q'] ?? ''));
$bQuelle = (string)($_GET['quelle'] ?? '');
if (!in_array($bQuelle, ['web_guest', 'web_member', 'pos'], true)) {
    $bQuelle = '';
}
$bZahlart = (string)($_GET['zahlart'] ?? '');
if (!in_array($bZahlart, ['bar', 'karte'], true)) {
    $bZahlart = '';
}
$bVon = (string)($_GET['von'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $bVon) !== 1) {
    $bVon = '';
}
$bBis = (string)($_GET['bis'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $bBis) !== 1) {
    $bBis = '';
}
$bMin = isset($_GET['betrag_min']) && $_GET['betrag_min'] !== ''
    ? max(0.0, (float)str_replace(',', '.', (string)$_GET['betrag_min'])) : null;
$bMax = isset($_GET['betrag_max']) && $_GET['betrag_max'] !== ''
    ? max(0.0, (float)str_replace(',', '.', (string)$_GET['betrag_max'])) : null;
$buchungenFilterAktiv = $bq !== '' || $bQuelle !== '' || $bZahlart !== ''
    || $bVon !== '' || $bBis !== '' || $bMin !== null || $bMax !== null;

// Rev. 80: sorting & grouping for the unified bookings list (whitelisted, GET).
$sortBy = (string)($_GET['sort'] ?? 'datum');
if (!in_array($sortBy, ['datum', 'betrag', 'status', 'zahlungsart', 'quelle'], true)) {
    $sortBy = 'datum';
}
$sortDir = strtoupper((string)($_GET['dir'] ?? 'DESC'));
if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
    $sortDir = 'DESC';
}
$groupBy = (string)($_GET['gruppe'] ?? '');
if (!in_array($groupBy, ['periode', 'zahlart'], true)) {
    $groupBy = '';
}

// Rev. 72 (Slice 6): invoice status filter for the payment-status workflow panel.
$rechnungStatusFilter = (string)($_GET['rechnung_status'] ?? '');
if (!in_array($rechnungStatusFilter, ['offen', 'bezahlt', 'storniert'], true)) {
    $rechnungStatusFilter = '';
}

// ------------------------------------------------------------------ CSV export (Rev. 68)
if (isset($_GET['csv'])) {
    $csvZeilen = pos_sessions_alle($statusFilter !== '' ? $statusFilter : null);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kassensitzungen_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM for Excel
    fputcsv($out, [
        'Session', 'Kassierer', 'EroeffnetAm', 'GeschlossenAm', 'Startbestand',
        'Bar', 'Karte', 'Stornos', 'SollBestand', 'IstBestand', 'Differenz', 'Status',
    ], ';', '"', '\\');
    foreach ($csvZeilen as $sitzung) {
        $u = pos_session_uebersicht($sitzung);
        fputcsv($out, [
            (int)$sitzung['ID_KassenSession'],
            (string)($sitzung['BenutzerName'] ?? ''),
            (string)($sitzung['EroeffnetAm'] ?? ''),
            (string)($sitzung['GeschlossenAm'] ?? ''),
            number_format((float)$u['startbestand'], 2, ',', ''),
            number_format((float)$u['bar_summe'], 2, ',', ''),
            number_format((float)$u['karte_summe'], 2, ',', ''),
            number_format((float)$u['storno_summe'], 2, ',', ''),
            number_format((float)$u['soll_bestand'], 2, ',', ''),
            $u['ist_bestand'] !== null ? number_format((float)$u['ist_bestand'], 2, ',', '') : '',
            $u['differenz'] !== null ? number_format((float)$u['differenz'], 2, ',', '') : '',
            (string)$sitzung['Status'],
        ], ';', '"', '\\');
    }
    fclose($out);
    exit;
}

// ------------------------------------------------------------------ View data
$offeneSessions = [];
foreach (pos_sessions_offen() as $ks) {
    $summen = pos_session_summen((int)$ks['ID_KassenSession']);
    $ks['bar_summe'] = $summen['bar_summe'];
    $ks['karte_summe'] = $summen['karte_summe'];
    $ks['bar_anzahl'] = $summen['bar_anzahl'];
    $ks['karte_anzahl'] = $summen['karte_anzahl'];
    $offeneSessions[] = $ks;
}

$aktuelleSession = $offeneSessions[0] ?? null;
$kassenbuch = $aktuelleSession !== null
    ? pos_session_kassenbuch((int)$aktuelleSession['ID_KassenSession'])
    : [];

// Rev. 68 (Slice 2): session analytics — all sessions + KPI aggregates.
$sessionZeilen = [];
$kpi = [
    'bar_summe' => 0.0, 'karte_summe' => 0.0, 'tickets' => 0,
    'offen' => 0, 'geschlossen' => 0, 'differenz_summe' => 0.0, 'differenz_anzahl' => 0,
];
$ticketAnzahlJeSession = [];
try {
    $tStmt = pdo()->query(
        "SELECT ID_KassenSession, COUNT(*) AS n FROM KassenTransaktion
          WHERE Typ = 'ticket' GROUP BY ID_KassenSession"
    );
    $ticketAnzahlJeSession = $tStmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException) {
    $ticketAnzahlJeSession = [];
}

foreach (pos_sessions_alle($statusFilter !== '' ? $statusFilter : null) as $sitzung) {
    $uebersicht = pos_session_uebersicht($sitzung);
    $sitzungId = (int)$sitzung['ID_KassenSession'];
    $sessionZeilen[] = [
        'session' => $sitzung,
        'uebersicht' => $uebersicht,
        'tickets' => (int)($ticketAnzahlJeSession[$sitzungId] ?? 0),
        'belege' => pos_session_belege($sitzungId),
    ];
    $kpi['bar_summe'] = round($kpi['bar_summe'] + (float)$uebersicht['bar_summe'], 2);
    $kpi['karte_summe'] = round($kpi['karte_summe'] + (float)$uebersicht['karte_summe'], 2);
    $kpi['tickets'] += (int)($ticketAnzahlJeSession[$sitzungId] ?? 0);
    if ((string)$sitzung['Status'] === 'offen') {
        $kpi['offen']++;
    } else {
        $kpi['geschlossen']++;
    }
    if ($uebersicht['differenz'] !== null) {
        $kpi['differenz_summe'] = round($kpi['differenz_summe'] + (float)$uebersicht['differenz'], 2);
        $kpi['differenz_anzahl']++;
    }
}

// Rev. 68: optional single-session Z-Report drill-down (print view section).
$zreportId = (int)($_GET['zreport'] ?? 0);
$zreportSession = null;
$zreportUebersicht = null;
$zreportBelege = [];
if ($zreportId > 0) {
    $zreportSession = pos_session_holen($zreportId);
    if ($zreportSession !== null) {
        $zreportUebersicht = pos_session_uebersicht($zreportSession);
        $zreportBelege = pos_session_belege($zreportId);
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
// Rev. 69 (Slice 5): unified bookings (web guest/member + POS) + membership revenue analytics.
$alleBuchungen = accounting_alle_buchungen(150);
$mitgliedUmsatz = accounting_mitglied_umsatz();

// Rev. 73 (Slice 4): employee time logs for the accounting audit view
// (date range reuses the existing bookings filter von/bis).
$zeitEintraege = time_tracking_all_entries(
    ['from' => $bVon, 'to' => $bBis],
    300
);

// Rev. 72 (Slice 6): apply the multi-criteria booking filter + compute summary.
$alleBuchungenAnzeige = $alleBuchungen;
if ($buchungenFilterAktiv) {
    $alleBuchungenAnzeige = array_values(array_filter(
        $alleBuchungen,
        static function (array $b) use ($bq, $bQuelle, $bZahlart, $bVon, $bBis, $bMin, $bMax): bool {
            if ($bQuelle !== '' && (string)$b['quelle'] !== $bQuelle) {
                return false;
            }
            if ($bZahlart !== '' && (string)$b['zahlungsart'] !== $bZahlart) {
                return false;
            }
            if ($bVon !== '' && substr((string)$b['zeit'], 0, 10) < $bVon) {
                return false;
            }
            if ($bBis !== '' && substr((string)$b['zeit'], 0, 10) > $bBis) {
                return false;
            }
            if ($bMin !== null && (float)$b['betrag'] < $bMin) {
                return false;
            }
            if ($bMax !== null && (float)$b['betrag'] > $bMax) {
                return false;
            }
            if ($bq !== '') {
                $heu = mb_strtolower(
                    (string)$b['buchung'] . ' ' . (string)$b['kunde'] . ' '
                    . (string)$b['typ'] . ' ' . (string)$b['zahlungsart']
                );
                if (!str_contains($heu, mb_strtolower($bq))) {
                    return false;
                }
            }
            return true;
        }
    ));
}
$buchungenSummen = [
    'anzahl' => count($alleBuchungenAnzeige), 'summe' => 0.0, 'schnitt' => 0.0,
    'web_guest' => 0.0, 'web_member' => 0.0, 'pos' => 0.0,
];
foreach ($alleBuchungenAnzeige as $b) {
    $buchungenSummen['summe'] = round($buchungenSummen['summe'] + (float)$b['betrag'], 2);
    $quelleSchluessel = (string)$b['quelle'];
    if (isset($buchungenSummen[$quelleSchluessel])) {
        $buchungenSummen[$quelleSchluessel] = round(
            $buchungenSummen[$quelleSchluessel] + (float)$b['betrag'],
            2
        );
    }
}
$buchungenSummen['schnitt'] = $buchungenSummen['anzahl'] > 0
    ? round($buchungenSummen['summe'] / $buchungenSummen['anzahl'], 2)
    : 0.0;

// Rev. 80: apply the selected sort order to the unified bookings list.
usort($alleBuchungenAnzeige, static function (array $a, array $b) use ($sortBy, $sortDir): int {
    switch ($sortBy) {
        case 'betrag':
            $cmp = ((float)$a['betrag']) <=> ((float)$b['betrag']);
            break;
        case 'status':
            $cmp = strcmp((string)$a['status'], (string)$b['status']);
            break;
        case 'zahlungsart':
            $cmp = strcmp((string)$a['zahlungsart'], (string)$b['zahlungsart']);
            break;
        case 'quelle':
            $cmp = strcmp((string)$a['quelle'], (string)$b['quelle']);
            break;
        default: // datum
            $cmp = strcmp((string)$a['zeit'], (string)$b['zeit']);
    }
    return $sortDir === 'ASC' ? $cmp : -$cmp;
});

// Rev. 72 (Slice 6): invoice list (Rechnung) for the payment-status workflow panel.
$rechnungen = [];
try {
    $sqlR = 'SELECT re.ID_Rechnung, re.RechnungsNummer, re.Datum, re.Status, re.BetragBrutto,
                    re.Typ, re.PdfPfad, r.BuchungsNummer
               FROM Rechnung re
               LEFT JOIN Reservierung r ON r.ID_Reservierung = re.ID_Reservierung'
        . ($rechnungStatusFilter !== '' ? ' WHERE re.Status = ?' : '')
        . ' ORDER BY re.ID_Rechnung DESC LIMIT 120';
    $stmtR = pdo()->prepare($sqlR);
    $stmtR->execute($rechnungStatusFilter !== '' ? [$rechnungStatusFilter] : []);
    $rechnungen = $stmtR->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException) {
    $rechnungen = [];
}

// Rev. 73 (Slice 4): structured time log exports — CSV, JSON, DATEV-compatible XML.
// The exporter lives in includes/accounting_timelog_export.php (350-line guardrail).
$zeitExport = (string)($_GET['export'] ?? '');
if (in_array($zeitExport, ['timelogs_csv', 'timelogs_json', 'timelogs_datev_xml'], true)) {
    require_once __DIR__ . '/../includes/accounting_timelog_export.php';
    accounting_timelog_export($zeitExport, $zeitEintraege);
    exit;
}

// Rev. 72 (Slice 6): filtered booking CSV export (pre-layout dispatch in index.php).
if (isset($_GET['export']) && $_GET['export'] === 'buchungen') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="buchungen_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM for Excel
    fputcsv(
        $out,
        ['Quelle', 'Zeit', 'Buchung', 'Kunde', 'Art', 'Zahlungsart', 'Betrag', 'Status'],
        ';',
        '"',
        '\\'
    );
    foreach ($alleBuchungenAnzeige as $b) {
        fputcsv($out, [
            (string)$b['quelle'],
            (string)$b['zeit'],
            (string)$b['buchung'],
            (string)$b['kunde'],
            (string)$b['typ'],
            (string)$b['zahlungsart'],
            number_format((float)$b['betrag'], 2, ',', ''),
            (string)$b['status'],
        ], ';', '"', '\\');
    }
    fclose($out);
    exit;
}

// Rev. 80: structured exports for external accounting — JSON + DATEV-compatible CSV.
if (isset($_GET['export']) && $_GET['export'] === 'buchungen_json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="buchungen_' . date('Ymd_His') . '.json"');
    echo json_encode($alleBuchungenAnzeige, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
if (isset($_GET['export']) && $_GET['export'] === 'buchungen_datev') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="datev_buchungen_' . date('Ymd_His') . '.csv"');
    $outD = fopen('php://output', 'w');
    fwrite($outD, "\xEF\xBB\xBF");   // UTF-8 BOM for Excel
    fputcsv(
        $outD,
        ['Buchungsdatum', 'Konto', 'Betrag', 'Bezeichnung', 'Buchungstext', 'Zahlungsart', 'Quelle'],
        ';',
        '"',
        '\\'
    );
    foreach ($alleBuchungenAnzeige as $b) {
        fputcsv($outD, [
            substr((string)$b['zeit'], 0, 10),
            '',
            number_format((float)$b['betrag'], 2, ',', ''),
            (string)$b['buchung'],
            (string)$b['kunde'],
            (string)$b['zahlungsart'],
            (string)$b['quelle'],
        ], ';', '"', '\\');
    }
    fclose($outD);
    exit;
}

$renderView = true;