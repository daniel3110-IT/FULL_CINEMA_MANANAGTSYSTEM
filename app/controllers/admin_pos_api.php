<?php

/**
 * Controller: admin_pos_api (Rev. 68 / Slice 1) — JSON API for the Kassensystem AJAX workspace.
 * Dispatched from index.php BEFORE the layout (no HTML output); route_guard('admin_pos')
 * already ran. Endpoints (?seite=admin_pos&api=…):
 *   showtimes — movie cards with showtimes + occupancy (GET datum=heute|morgen|alle|YYYY-MM-DD)
 *   seatmap   — auditorium seat map of one screening (GET screening=ID)
 *   preis     — server-side cart price calculation (screening, sitze[], tarife[R-S])
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/pos_showtimes.php';
require_once __DIR__ . '/../includes/admin_gateway.php';   // Rev. 83 (S15): showtimes via the data gateway
require_once __DIR__ . '/../includes/pricing_rules.php';
require_once __DIR__ . '/../includes/pos_tariff.php';
require_once __DIR__ . '/../includes/pos_snacks.php';   // Rev. 69 (Slice 1): POS snack cart pricing
require_once __DIR__ . '/../includes/numbers.php';
// Rev. 97: checkout endpoint — session, atomic booking and seat locks.
require_once __DIR__ . '/../includes/pos_session.php';
require_once __DIR__ . '/../includes/pos_booking.php';
require_once __DIR__ . '/../includes/seats_lock.php';
require_once __DIR__ . '/../includes/pos_tse_sim.php';   // Phase "POS": simulated TSE signing

requireRecht('pos.use');   // defense in depth: direct file access is denied

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

/** Emit JSON and end the request. */
function pos_api_ausgabe(array $daten): void
{
    echo json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$api = (string)($_GET['api'] ?? '');

if ($api === 'showtimes') {
    // Rev. 83 (S15): showtime datasource via the gateway (direct = same helper, service = core-api).
    $daten = pos_showtimes_gateway((string)($_GET['datum'] ?? 'heute'));
    pos_api_ausgabe(['ok' => true, 'datum' => $daten['datum'], 'filme' => $daten['filme']]);
}

if ($api === 'seatmap') {
    $screeningId = (int)($_GET['screening'] ?? 0);
    $saalplan = $screeningId > 0 ? pos_saalplan_laden($screeningId) : null;
    if ($saalplan === null) {
        pos_api_ausgabe(['ok' => false, 'fehler' => 'Vorstellung nicht gefunden.']);
    }
    pos_api_ausgabe(['ok' => true] + $saalplan);
}

if ($api === 'preis') {
    $quelle = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
    $screeningId = (int)($quelle['screening'] ?? 0);
    $sitzeRoh = $quelle['sitze'] ?? [];
    if (!is_array($sitzeRoh)) {
        $sitzeRoh = preg_split('/[,\s]+/', (string)$sitzeRoh) ?: [];
    }
    $tarife = pos_tarife_bereinigen($quelle['tarife'] ?? []);
    $snackMengen = pos_snacks_bereinigen($quelle['snacks'] ?? []);

    $saalplan = $screeningId > 0 ? pos_saalplan_laden($screeningId) : null;
    if ($screeningId > 0 && $saalplan === null) {
        pos_api_ausgabe(['ok' => false, 'fehler' => 'Vorstellung nicht gefunden.']);
    }
    $lines = [];
    $ticketSumme = 0.0;
    if ($saalplan !== null) {
        $datumTag = (int)date('N', strtotime((string)$saalplan['screening']['datum']));
        $preiseJeSitz = [];
        foreach ($saalplan['sitze'] as $sitz) {
            $preiseJeSitz[(string)$sitz['key']] = (float)$sitz['preis'];
        }
        foreach ($sitzeRoh as $key) {
            $key = (string)$key;
            if (!isset($preiseJeSitz[$key])) {
                continue;
            }
            $basis = dynamischen_preis_berechnen(
                $preiseJeSitz[$key],
                $screeningId,
                $datumTag,
                (string)$saalplan['screening']['uhrzeit']
            );
            $tarif = $tarife[$key] ?? 'erwachsen';
            $preis = pos_tarif_preis($basis, $tarif);
            [$reihe, $spalte] = array_map('intval', explode('-', $key));
            $lines[] = [
                'key' => $key,
                'reihe' => $reihe,
                'spalte' => $spalte,
                'tarif' => $tarif,
                'tarifLabel' => pos_tarif_label($tarif),
                'basis' => $basis,
                'preis' => $preis,
            ];
            $ticketSumme += $preis;
        }
    }
    $ticketSumme = round($ticketSumme, 2);

    // Rev. 69 (Slice 1): snack lines (DB prices, server-validated) — snack-only carts allowed.
    $snackLines = [];
    $snackSumme = 0.0;
    if ($snackMengen !== []) {
        $snackInfo = pos_snacks_positionen($snackMengen);
        if ($snackInfo['fehler'] !== []) {
            pos_api_ausgabe([
                'ok' => false,
                'fehler' => implode(' ', array_map('strval', $snackInfo['fehler'])),
            ]);
        }
        foreach ($snackInfo['positionen'] as $spos) {
            $snackLines[] = [
                'id' => (int)$spos['id'],
                'name' => (string)$spos['name'],
                'menge' => (int)$spos['quantity'],
                'einzelpreis' => (float)$spos['unit_price'],
                'summe' => (float)$spos['Summe'],
            ];
        }
        $snackSumme = round((float)$snackInfo['summe'], 2);
    }

    $summe = round($ticketSumme + $snackSumme, 2);
    if ($lines === [] && $snackLines === []) {
        pos_api_ausgabe(['ok' => false, 'fehler' => 'Kein Warenkorb aktiv.']);
    }
    $ust = umsatzsteuer_aufteilen($summe);
    pos_api_ausgabe([
        'ok' => true,
        'lines' => $lines,
        'snackLines' => $snackLines,
        'ticketSumme' => $ticketSumme,
        'snackSumme' => $snackSumme,
        'summe' => $summe,
        'netto' => $ust['netto'],
        'ust' => $ust['ust'],
        'ustSatz' => (float)konfiguration('ust_satz_prozent', '19'),
    ]);
}

if ($api === 'checkout') {
    // Rev. 97: JSON checkout — mirrors controllers/admin_pos.php `bezahlen`, but
    // returns {success, change, receipt_id} | {success:false, error} for the
    // POS workspace (toast notifications instead of silent failures).
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        pos_api_ausgabe(['success' => false, 'error' => 'POST required.']);
    }
    csrf_verify($_POST['csrf_token'] ?? null);
    $benutzerId = (int)(benutzer_id() ?? 0);
    $zahlungsart = (string)($_POST['zahlungsart'] ?? '');
    $gegeben = max(0.0, (float)str_replace(',', '.', (string)($_POST['gegeben'] ?? '0')));
    $screeningPost = (int)($_POST['screening'] ?? 0);
    $sitzeRoh = $_POST['sitze'] ?? [];
    $sitzeListe = is_array($sitzeRoh) ? $sitzeRoh : (preg_split('/[,\s]+/', (string)$sitzeRoh) ?: []);
    $sitze = [];
    foreach ($sitzeListe as $teil) {
        if (preg_match('/^\d{1,3}-\d{1,3}$/', (string)$teil)) {
            $sitze[(string)$teil] = true;
        }
    }
    $sitze = array_keys($sitze);
    $tarife = pos_tarife_bereinigen($_POST['tarife'] ?? []);
    $snacks = pos_snacks_bereinigen($_POST['snacks'] ?? []);

    // Rev. 97: always ensure an active register session before recording cash.
    if (pos_session_offen($benutzerId) === null) {
        pos_session_eroeffnen($benutzerId, 0.0);
    }

    if ($sitze === [] && $snacks === []) {
        pos_api_ausgabe(['success' => false, 'error' => __t(
            'Kein Warenkorb aktiv – bitte Sitze oder Snacks auswählen.',
            'No active cart – please select seats or snacks.'
        )]);
    }
    if ($sitze === []) {
        $ergebnis = pos_snack_verkauf_abschliessen($snacks, $zahlungsart, $gegeben, $benutzerId);
        if (!$ergebnis['ok']) {
            pos_api_ausgabe([
                'success' => false,
                'error'   => (string)($ergebnis['fehler'] ?? 'Zahlung fehlgeschlagen.'),
            ]);
        }
        unset($_SESSION['pos_warenkorb']);
        audit('kassen_verkauf', 'Reservierung#' . (int)$ergebnis['reservierung_id'],
            'snack ' . number_format((float)$ergebnis['summe'], 2, '.', ''));
        pos_api_ausgabe([
            'success'    => true,
            'change'     => (float)$ergebnis['rueckgeld'],
            'receipt_id' => (int)$ergebnis['zahlung_id'],
            'total'      => (float)$ergebnis['summe'],
            'tse'        => pos_tse_sim_sign([
                'art' => 'snack', 'receipt_id' => (int)$ergebnis['zahlung_id'],
                'summe' => (float)$ergebnis['summe'], 'zahlungsart' => $zahlungsart,
            ]),
        ]);
    }
    if ($screeningPost < 1) {
        pos_api_ausgabe(['success' => false, 'error' => __t(
            'Kein Warenkorb aktiv – bitte Sitze auswählen.',
            'No active cart – please select seats.'
        )]);
    }
    $sperre = sitz_sperren($screeningPost, $sitze, $benutzerId);
    if ($sperre['already_locked'] !== []) {
        pos_api_ausgabe(['success' => false, 'error' => __t(
            'Mindestens ein Sitz ist bereits gesperrt/belegt: ',
            'At least one seat is already locked/booked: '
        ) . implode(', ', $sperre['already_locked'])]);
    }
    $ergebnis = pos_buchung_abschliessen($screeningPost, $sitze, $zahlungsart, $gegeben, $benutzerId, $tarife, $snacks);
    if (!$ergebnis['ok']) {
        sitz_entsperren($screeningPost, $sitze);
        pos_api_ausgabe(['success' => false, 'error' => (string)($ergebnis['fehler'] ?? 'Zahlung fehlgeschlagen.')]);
    }
    unset($_SESSION['pos_warenkorb']);
    audit('kassen_verkauf', 'Reservierung#' . (int)$ergebnis['reservierung_id'],
        $zahlungsart . ' ' . number_format((float)$ergebnis['summe'], 2, '.', ''));
    pos_api_ausgabe([
        'success'    => true,
        'change'     => (float)$ergebnis['rueckgeld'],
        'receipt_id' => (int)$ergebnis['zahlung_id'],
        'total'      => (float)$ergebnis['summe'],
        'tse'        => pos_tse_sim_sign([
            'art' => 'ticket', 'receipt_id' => (int)$ergebnis['zahlung_id'],
            'summe' => (float)$ergebnis['summe'], 'zahlungsart' => $zahlungsart,
        ]),
    ]);
}

pos_api_ausgabe(['ok' => false, 'fehler' => 'Unbekannter API-Endpunkt.']);
