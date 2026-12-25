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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    // Rev. 11.1 (A3): lounge booking lock (only events with a special reference).
    if ($loungeGesperrt) {
        http_response_code(403);
        $fehler[] = 'Die Luxus-Lounge-Säle sind ausschließlich Special-Veranstaltungen/Events '
                  . 'vorbelegt. Für diese Vorstellung ist keine reguläre Buchung möglich – '
                  . 'bitte ein reguläres Programm oder ein Lounge-Event wählen.';
    }

    // Rev. 69 (Slice 4): guest checkout (ohne Anmeldung) is allowed — name + e-mail suffice.
    // Members still get their discount/points via benutzer_id() further below.

    $name = trim((string)($_POST['name'] ?? ($b['name'] ?? '')));
    $mail = trim((string)($_POST['mail'] ?? ($b['email'] ?? '')));

    if ($name === '' || mb_strlen($name) > 150) {
        $fehler[] = 'Bitte einen Namen (max. 150 Zeichen) angeben.';
    }
    if (!filter_var($mail, FILTER_VALIDATE_EMAIL) || mb_strlen($mail) > 100) {
        $fehler[] = 'Bitte eine gültige E-Mail-Adresse angeben.';
    }

    // Auswahl parsen: Format "Reihe-Spalte,Reihe-Spalte,…"
    $gewuenscht = [];
    foreach (preg_split('/[,\s]+/', (string)($_POST['seats'] ?? '')) as $teil) {
        if ($teil === '') {
            continue;
        }
        if (preg_match('/^(\d{1,3})-(\d{1,3})$/', $teil, $m)) {
            $gewuenscht[$m[1] . '-' . $m[2]] = true;
        }
    }
    if (count($gewuenscht) === 0) {
        $fehler[] = 'Bitte mindestens einen Sitz im Plan auswählen.';
    }
    if (count($gewuenscht) > 10) {
        $fehler[] = 'Maximal 10 Sitze pro Reservierung.';
    }

    // Rev. 69 (Slice 4): per-seat ticket tariffs (Konditionen) — server-validated whitelist.
    $tarifeRohe = pos_tarife_bereinigen($_POST['tarife'] ?? []);
    $tarife = array_intersect_key($tarifeRohe, $webTarife);

    // Fetch seats for the category/occupancy check from the DB (never trust the client)
    $alleSitze = [];   // "R-S" => ['klasse' => int, 'preis' => float]
    $paarZuschlag = (float)konfiguration('paar_zuschlag', '0');
    $kurseStmt = pdo()->prepare(
        'SELECT p.seat_row, p.seat_column, k.seat_class_id, k.price, p.seat_type
         FROM seats p JOIN seat_classes k ON k.seat_class_id = p.seat_class_id
         WHERE p.hall_id = ?'
    );
    $kurseStmt->execute([$idSaal]);
    $resSitze = $kurseStmt;
    while ($s = $resSitze->fetch(PDO::FETCH_ASSOC)) {
        $preis = (float)$s['price'];
        // Couple-seat logic: surcharge from configuration (admin-editable)
        if ((string)$s['seat_type'] === 'paar') {
            $preis += $paarZuschlag;
        }
        $alleSitze[$s['seat_row'] . '-' . $s['seat_column']] =
            ['klasse' => (int)$s['seat_class_id'], 'preis' => $preis];
    }

    // Bereits belegte Sitze zu dieser Vorstellung
    // Rev. 83 (S13): occupied seats via the booking gateway (direct ↔ service).
    $belegtAntwort = booking_belegte_sitze((int)$auffuehrungId);
    $belegt = [];
    $belegtListe = $belegtAntwort['ok'] && is_array($belegtAntwort['data'])
        ? $belegtAntwort['data'] : [];
    foreach ($belegtListe as $belegteZeile) {
        $belegt[$belegteZeile['seat_row'] . '-' . $belegteZeile['seat_column']] = true;
    }

    // Rev. 53 (P1-2): merge active seat holds (5-minute locks) into occupied seats
    foreach (array_keys(gesperrte_sitze_holen($auffuehrungId)) as $gs) {
        if (!isset($belegt[$gs])) {
            $belegt[$gs] = true;
        }
    }
    // Rev. 63: permanent group seat blocks (active GruppenSitz reservations)
    foreach (array_keys(gruppen_blockierte_sitze($auffuehrungId)) as $gbs) {
        if (!isset($belegt[$gbs])) {
            $belegt[$gbs] = true;
        }
    }

    // Validate selection + calculate total server-side
    $gueltigeSitze = [];
    foreach (array_keys($gewuenscht) as $schluessel) {
        if (!isset($alleSitze[$schluessel])) {
            $fehler[] = 'Der Sitz „' . $schluessel . '" existiert in diesem Saal nicht.';
            continue;
        }
        if (isset($belegt[$schluessel])) {
            $fehler[] = 'Der Sitz „' . $schluessel . '" ist bei dieser Vorstellung schon belegt.';
            continue;
        }
        $gueltigeSitze[$schluessel] = true;
        // Rev. 53 (P3-1): apply dynamic pricing rules per seat
        $basisPreis = dynamischen_preis_berechnen(
            (float)$alleSitze[$schluessel]['preis'],
            $auffuehrungId,
            (int)date('N', strtotime((string)$vorstellung['date'])),
            (string)$vorstellung['screening_time']
        );
        // Rev. 69 (Slice 4): apply the selected ticket tariff (condition) per seat.
        $tarifKey = $tarife[$schluessel] ?? 'erwachsen';
        $summe += pos_tarif_preis($basisPreis, $tarifKey);
        $anzahl++;
    }

    // --- Rev. 69 (Slice 4): snacks as add-on in every mode (combo discount only in combo context). ---
    $mengen = [];
    if (is_array($_POST['snack'] ?? null)) {
        foreach ($_POST['snack'] as $id => $menge) {
            $mengen[(int)$id] = (int)$menge;
        }
    }
    // Rev. 11.1 (A2): combo context → only combo-capable items + combo discount.
    $bestellung = snack_bestellung_pruefen($mengen, $modusKombi);
    $fehler = array_merge($fehler, $bestellung['fehler']);
    $snackPositionen = $bestellung['positionen'];
    $snackSumme = $bestellung['summe'];
    $kombiRabatt = (float)($bestellung['rabatt'] ?? 0.0);
    $kombiRabattText = (string)($bestellung['rabatt_text'] ?? '');

    if ($modusKombi) {
        $gutscheinCode = trim((string)($_POST['gutschein_code'] ?? ''));
        if ($gutscheinCode !== '') {
            $gutschein = gutschein_finden($gutscheinCode);
            if (!gutschein_ist_einloesbar($gutschein)) {
                $fehler[] = 'Der Gutscheincode „' . $gutscheinCode . '“ ist ungültig oder wurde bereits eingelöst.';
            } else {
                $gutscheinId = (int)$gutschein['id'];
                // Discount always computed from DB values – never trust the client.
                $rabatt = gutschein_rabatt($gutschein, $summe + $snackSumme);
            }
        }
    }
    $gesamt = round(max(0.0, $summe + $snackSumme - $rabatt - $kombiRabatt), 2);

    // Rev. 27: member discount ONLY on the pure ticket total (voluntary membership;
    // voucher/combo discounts remain untouched; guests without account get no discount).
    $mitgliedRabattBetrag = mitglied_rabatt((float)$summe, benutzer_id());
    if ($mitgliedRabattBetrag > 0) {
        $gesamt = round(max(0.0, $gesamt - $mitgliedRabattBetrag), 2);
    }

    // Rev. 63: CineClub tier discount on the pure ticket sum (admin toggle, default OFF).
    require_once __DIR__ . '/../includes/member_center.php';
    $tierRabattBetrag = treue_rabatt_betrag((float)$summe, benutzer_id());
    if ($tierRabattBetrag > 0) {
        $gesamt = round(max(0.0, $gesamt - $tierRabattBetrag), 2);
    }

    // Rev. 55 (R1): loyalty points redemption at checkout (combo mode only)
    if ($modusKombi && benutzer_id() !== null) {
        $redeemRequested = filter_var(
            $_POST['loyalty_redeem'] ?? 0,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 1000000]]
        );
        if ($redeemRequested !== false && $redeemRequested > 0) {
            $loyaltyBalance = punkte_guthaben((int)benutzer_id());
            if ($redeemRequested > $loyaltyBalance) {
                $fehler[] = 'Insufficient loyalty points (balance: ' . $loyaltyBalance . ').';
            } elseif ($redeemRequested < 100) {
                $fehler[] = 'Minimum redemption is 100 loyalty points.';
            } else {
                $loyaltyPunkteAbzug = $redeemRequested;
                $loyaltyEuroDiscount = loyalty_punkte_wert_in_euro($loyaltyPunkteAbzug);
                $gesamt = round(max(0.0, $gesamt - $loyaltyEuroDiscount), 2);
            }
        }
    }

    if (!$fehler && $anzahl > 0) {
        pdo()->beginTransaction();
        try {
            $benutzerId = benutzer_id();
            $gesamtPreis = $gesamt;
            $gutscheinFk = $gutscheinId;   // NULL, wenn kein Gutschein verwendet wurde
            $resStmt = pdo()->prepare(
                'INSERT INTO reservations (screening_id, member_id, name, mail, quantity, total_price, voucher_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $resStmt->execute([$auffuehrungId, $benutzerId, $name, $mail, $anzahl, $gesamtPreis, $gutscheinFk]);
            $resId = (int)pdo()->lastInsertId();

            $platzStmt = pdo()->prepare(
                'INSERT INTO reservation_seats (reservation_id, screening_id, seat_row, seat_column)
                 VALUES (?, ?, ?, ?)'
            );
            foreach (array_keys($gueltigeSitze) as $schluessel) {
                [$reihe, $spalte] = array_map('intval', explode('-', $schluessel));
                $platzStmt->execute([$resId, $auffuehrungId, $reihe, $spalte]);
            }

            // Combo builder: snack positions (unit price = snapshot at booking time)
            if ($snackPositionen !== []) {
                $posStmt = pdo()->prepare(
                    'INSERT INTO reservation_items (reservation_id, snack_id, quantity, unit_price)
                     VALUES (?, ?, ?, ?)'
                );
                foreach ($snackPositionen as $pos) {
                    $posId = (int)$pos['id'];
                    $posMenge = (int)$pos['quantity'];
                    $posPreis = (float)$pos['unit_price'];
                    $posStmt->execute([$resId, $posId, $posMenge, $posPreis]);
                }
            }

            // Redeem voucher in the SAME transaction (status condition in the UPDATE
            // protects against concurrent double redemption).
            if ($gutscheinId !== null) {
                gutschein_einloesen($gutscheinId, (int)$resId);
            }

            pdo()->commit();
            $erfolg = true;
            // Rev. 53 (P1-2): release the seat holds for the booked seats
            sitz_entsperren($auffuehrungId, array_keys($gueltigeSitze));
            // Rev. 59 (T1.9): the booking changed the statistics — invalidate the stats cache.
            query_cache_invalidieren('stats');
            // Rev. 53 (P3-3): grant loyalty points for this booking
            if ($benutzerId !== null && $gesamt > 0) {
                punkte_gutschrift($benutzerId, punkte_berechnen($gesamt), 'booking', (int)$resId, 'Booking points');
            }
            // Rev. 55 (R1): deduct redeemed loyalty points (validated before transaction)
            if ($loyaltyPunkteAbzug > 0 && benutzer_id() !== null) {
                punkte_abzug((int)benutzer_id(), $loyaltyPunkteAbzug, 'Checkout redemption');
            }
            // Rev. 24: payment (if provider active), PDF receipts + confirmation email.
            // Never throws – errors only land in $belegFehler and do not break the booking.
            $belegInfo    = beleg_nach_buchung((int)$resId);
            $belegFehler  = $belegInfo['fehler'];
            $zahlungsStatus = (string)($belegInfo['zahlung'] ?? '');
            $buchungsnummerNeu = (string)($belegInfo['buchungs_nummer'] ?? '');
            // Rev. 53 (P3-2): create the signed QR e-ticket payload (after numbering)
            qr_hash_fuer_reservierung((int)$resId);
            // Rev. P2 (UI-7): PRG – put success data into the session and
            // redirect back to the seat plan (refresh does not re-book).
            $_SESSION['seats_erfolg'] = [
                'anzahl'           => $anzahl,
                'summe'            => $summe,
                'snackSumme'       => $snackSumme,
                'rabatt'           => $rabatt,
                'kombiRabatt'      => $kombiRabatt,
                'kombiRabattText'  => $kombiRabattText,
                'gesamt'           => $gesamt,
                'belegFehler'      => is_array($belegFehler) ? $belegFehler : [],
                'zahlungsStatus'   => $zahlungsStatus,
                'buchungsnummer'   => $buchungsnummerNeu,
                'loyaltyPunkteAbzug' => $loyaltyPunkteAbzug,
                'loyaltyEuroDiscount' => $loyaltyEuroDiscount,
            ];
            umleitung(seite('seats', ['screening' => $auffuehrungId]
                + ($modusKombi ? ['modus' => 'combo'] : [])
                + ['ok' => 1]));
        } catch (PDOException $e) {
            // Rev. 47 (H-4): PDOException extends RuntimeException – this catch has
            // to come first, otherwise the 1062 duplicate-seat handling is dead.
            pdo()->rollBack();
            // UNIQUE(UQ_Sitz_belegt) → 1062 means: seat was just booked by someone else
            // Rev. 52 (B-04): pdo_mysql returns the SQLSTATE as getCode()
            // '23000'; driver code 1062 is in errorInfo[1].
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $fehler[] = 'Mindestens ein ausgewählter Sitz wurde gerade belegt. Bitte neue Auswahl treffen.';
            } else {
                throw $e;
            }
        } catch (RuntimeException $e) {
            // e.g. voucher was redeemed by someone else in the meantime
            pdo()->rollBack();
            $fehler[] = $e->getMessage();
        }
    }
}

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
while ($zeile = $resGrid->fetch(PDO::FETCH_ASSOC)) {
    $preis = (float)$zeile['price'];
    if ((string)$zeile['seat_type'] === 'paar') {
        $preis += $paarZuschlagAnzeige;   // Pärchenzuschlag (konsistent zur Buchung)
    }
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
