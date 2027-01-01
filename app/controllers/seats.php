<?php

/**
 * Interaktive Sitzplatz-Auswahl: ?auffuehrung=<screening_id>
 *
 * - Seat grid is rendered from the DB (table Platz + Sitzklasse).
 * - Categories (Standard → Comfort → Loge) are colour-coded, price per seat visible.
 * - Occupied seats (for EXACTLY this screening) are disabled.
 * - Selection → POST with CSRF; server re-checks seats (existence + occupancy),
 *   calculates the total server-side and books in a transaction.
 * - Double bookings are additionally prevented by UNIQUE(screening_id,Reihe,Spalte)
 *   at DB level.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/voucher.php';
require_once __DIR__ . '/../includes/snacks.php';
require_once __DIR__ . '/../includes/pos_tariff.php';   // Rev. 69 (Slice 4): web ticket tariffs
require_once __DIR__ . '/../includes/receipt.php';   // Rev. 24: Zahlung + Belege nach Buchung
require_once __DIR__ . '/../includes/members.php';   // Rev. 27: Mitgliederrabatt (Opt-in)
require_once __DIR__ . '/../includes/seats_lock.php';     // Rev. 53 (P1-2): 5-minute seat holds
require_once __DIR__ . '/../includes/pricing_rules.php';  // Rev. 53 (P3-1): dynamic pricing
require_once __DIR__ . '/../includes/loyalty.php';        // Rev. 53 (P3-3): loyalty points
require_once __DIR__ . '/../includes/qr_ticket.php';      // Rev. 53 (P3-2): QR e-ticket payload
require_once __DIR__ . '/../includes/query_cache.php';    // Rev. 59 (T1.9): stats cache invalidation
require_once __DIR__ . '/../includes/group_booking.php';  // Rev. 63: permanent group seat blocks

// Combo builder mode (Rev. 8, Phase 2.4): ?modus=kombi adds to ticket +
// seats freely combinable snacks/drinks and a voucher deduction.
$modusKombi = (string)($_GET['modus'] ?? ($_POST['modus'] ?? '')) === 'combo';

$auffuehrungId = filter_var(
    $_GET['screening'] ?? ($_POST['screening'] ?? 0),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($auffuehrungId === false) {
    http_response_code(400);
    echo '<h1 class="ch-title ch-text-danger">Ungültige Vorstellung.</h1>'
       . '<p><a href="' . e(seite('reservation')) . '">Zurück zur Filmübersicht</a></p>';
    return;
}

// --- Vorstellung laden -----------------------------------------------------
// Rev. 11.1 (A3): hall type (imax/lounge) + special reference for the lounge booking lock
// and IMAX/lounge labelling supplied.
// Rev. 83 (S13): screening context via the booking gateway (direct ↔ service).
require_once __DIR__ . '/../includes/booking_gateway.php';
$voKontext = booking_vorstellung((int)$auffuehrungId);
$vorstellung = $voKontext['ok'] && is_array($voKontext['data']) ? $voKontext['data'] : null;

if (!$vorstellung || $vorstellung['hall_id'] === null) {
    http_response_code(404);
    echo '<h1 class="ch-title ch-text-danger">Diese Vorstellung existiert nicht.</h1>'
       . '<p><a href="' . e(seite('reservation')) . '">Zurück zur Filmübersicht</a></p>';
    return;
}

// Rev. 11.1 (A3): luxury lounge halls are bookable ONLY for specials/events
// (screening has a special reference). Normal bookings there are rejected.
$loungeGesperrt = ((string)($vorstellung['SaalTyp'] ?? '') === 'lounge')
    && ($vorstellung['special_id'] === null);

$idSaal = (int)$vorstellung['hall_id'];
$b = benutzer();   // eingeloggter Benutzer oder null (Gast)

// Rev. 69 (Slice 4): web ticket tariffs (conditions) — no free "gutschein" tariff online.
$webTarife = pos_tarife();
unset($webTarife['gutschein']);

// --- POST: Buchung ------------------------------------------------------------
$fehler = [];
$erfolg = false;
$summe = 0.0;          // nur Sitze (inkl. Pärchenzuschlag)
$anzahl = 0;
$snackSumme = 0.0;     // nur Kombi-Builder
$rabatt = 0.0;         // Gutscheinabzug
$kombiRabatt = 0.0;    // Kombi-Rabatt (Rev. 11.1, A2)
$kombiRabattText = ''; // lesbare Rabatt-Beschreibung
$gesamt = 0.0;         // Endsumme (Tickets + Snacks − Rabatte)
$gutscheinId = null;   // eingelöster Gutschein (null = keiner)
$loyaltyPunkteAbzug = 0;    // Rev. 55 (R1): redeemed loyalty points
$loyaltyEuroDiscount = 0.0; // Rev. 55 (R1): EUR discount from redeemed points
$snackPositionen = []; // validierte Bestellpositionen (ID/Name/Preis/Menge)
$belegFehler = [];     // Rev. P2 (UI-4): Beleg-/Zahlungsfehler im Success-Alert zeigen
$zahlungsStatus = '';  // Rev. P2 (UI-4): Zahlungsstatus der Buchung (z. B. bestätigt)
$buchungsnummerNeu = ''; // Rev. P2 (UI-4): Buchungsnummer im Success-Alert

// Phase II S3-004: booking POST handler split into a partial (same scope).
require __DIR__ . '/_seats_booking_post.php';

// Rev. P2 (UI-7): rehydrate PRG success message from the session flash.
// The POST redirects here with ?ok=1; nothing happens without a flash.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['ok']) && !empty($_SESSION['seats_erfolg'])) {
    $flash = $_SESSION['seats_erfolg'];
    unset($_SESSION['seats_erfolg']);
    $erfolg           = true;
    $anzahl           = (int)($flash['anzahl'] ?? 0);
    $summe            = (float)($flash['summe'] ?? 0.0);
    $snackSumme       = (float)($flash['snackSumme'] ?? 0.0);
    $rabatt           = (float)($flash['rabatt'] ?? 0.0);
    $kombiRabatt      = (float)($flash['kombiRabatt'] ?? 0.0);
    $kombiRabattText  = (string)($flash['kombiRabattText'] ?? '');
    $gesamt           = (float)($flash['gesamt'] ?? 0.0);
    $belegFehler      = is_array($flash['belegFehler'] ?? null) ? $flash['belegFehler'] : [];
    $zahlungsStatus   = (string)($flash['zahlungsStatus'] ?? '');
    $buchungsnummerNeu = (string)($flash['buchungsnummer'] ?? '');
    $loyaltyPunkteAbzug = (int)($flash['loyaltyPunkteAbzug'] ?? 0);
    $loyaltyEuroDiscount = (float)($flash['loyaltyEuroDiscount'] ?? 0.0);
}

// --- GET data for the display --------------------------------------------------
$grid = [];          // Reihe => [Spalte => ['farbe','preis','klasse','belegt']]
$klassenUebersicht = [];  // seat_class_id => ['name','price','color_hex']

$paarZuschlagAnzeige = (float)konfiguration('paar_zuschlag', '0');
$anzeigeStmt = pdo()->prepare(
    'SELECT p.seat_row, p.seat_column, k.seat_class_id, k.name, k.price, k.color_hex, p.seat_type
     FROM seats p JOIN seat_classes k ON k.seat_class_id = p.seat_class_id
     WHERE p.hall_id = ?
     ORDER BY p.seat_row, p.seat_column'
);
$anzeigeStmt->execute([$idSaal]);
$resGrid = $anzeigeStmt;
$wochentagAnzeige = (int)date('N', strtotime((string)$vorstellung['date']));
while ($zeile = $resGrid->fetch(PDO::FETCH_ASSOC)) {
    $preis = (float)$zeile['price'];
    if ((string)$zeile['seat_type'] === 'paar') {
        $preis += $paarZuschlagAnzeige;   // Pärchenzuschlag (konsistent zur Buchung)
    }
    // Dynamic pricing rules apply at checkout — show the same computed seat price.
    $preis = dynamischen_preis_berechnen(
        $preis,
        (int)$auffuehrungId,
        $wochentagAnzeige,
        (string)$vorstellung['screening_time']
    );
    $grid[(int)$zeile['seat_row']][(int)$zeile['seat_column']] = [
        'farbe' => $zeile['color_hex'],
        'preis' => $preis,
        'klasse' => (int)$zeile['seat_class_id'],
        // Rev. 66 (Slice 5): couple-seat detection for the contextual sightline notice.
        'sitztyp' => (string)$zeile['seat_type'],
    ];
    $klassenUebersicht[(int)$zeile['seat_class_id']] = [
        'name' => $zeile['name'], 'price' => (float)$zeile['price'], 'color_hex' => $zeile['color_hex'],
    ];
}

$belegtStmt = pdo()->prepare(
    'SELECT rbp.seat_row, rbp.seat_column FROM reservation_seats rbp WHERE rbp.screening_id = ?'
);
$belegtStmt->execute([$auffuehrungId]);
$resBelegtAnzeige = $belegtStmt;
// Rev. 52 (B-05): eigene Schleifenvariable statt "$b" (Benutzer-Shadowing).
while ($belegteZeile = $resBelegtAnzeige->fetch(PDO::FETCH_ASSOC)) {
    if (isset($grid[(int)$belegteZeile['seat_row']][(int)$belegteZeile['seat_column']])) {
        $grid[(int)$belegteZeile['seat_row']][(int)$belegteZeile['seat_column']]['belegt'] = true;
    }
}
ksort($grid);
foreach ($grid as &$reihen) {
    ksort($reihen);
}
unset($reihen);

// Rev. 53 (P1-2): mark active seat holds in the display grid (5-minute locks)
foreach (array_keys(gesperrte_sitze_holen($auffuehrungId)) as $gsAnzeige) {
    if (preg_match('/^(\d+)-(\d+)$/', $gsAnzeige, $mG)) {
        $rG = (int)$mG[1];
        $sG = (int)$mG[2];
        if (isset($grid[$rG][$sG]) && !isset($grid[$rG][$sG]['belegt'])) {
            $grid[$rG][$sG]['gesperrt'] = true;
        }
    }
}

// Rev. 63: permanent group seat blocks are rendered as occupied
foreach (array_keys(gruppen_blockierte_sitze($auffuehrungId)) as $gbAnzeige) {
    if (preg_match('/^(\d+)-(\d+)$/', $gbAnzeige, $mGb)) {
        $rGb = (int)$mGb[1];
        $sGb = (int)$mGb[2];
        if (isset($grid[$rGb][$sGb])) {
            $grid[$rGb][$sGb]['belegt'] = true;
        }
    }
}

// Rev. 69 (Slice 4): snacks menu in every mode (was combo-only before).
$snackGruppiert = snacks_aktive_gruppieren();

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
