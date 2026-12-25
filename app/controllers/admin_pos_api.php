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

pos_api_ausgabe(['ok' => false, 'fehler' => 'Unbekannter API-Endpunkt.']);
