<?php

/**
 * Controller: admin_pos — standalone **Kassensystem** (Rev. 60A).
 *
 * Register workspace: Kassenstatus, Verkauf (Film → Uhrzeit → Saal → Saalplan →
 * Zahlung), Belege & Transaktionen.
 * Rev. 67 (WP3): Tagesabschluss + Kassenbuch moved to admin_accounting
 * (Management-Interface, Admin/Buchhaltung only) — cashiers must not see or
 * reach closing/ledger totals in the POS screen.
 * Auth: route_guard() → seiten_recht_map()['admin_pos'] = 'pos.use' (Kasse role
 * boxoffice_sales, Rev. 92) or mgmt; requireRolle('mgmt') keeps the RBAC fallback.
 * Standalone shell (no public header/footer) — see includes/header.php.
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/seats_lock.php';   // Rev. 60A: Sitzsperre holds
require_once __DIR__ . '/../includes/pos_session.php';  // KassenSession helpers
require_once __DIR__ . '/../includes/pos_booking.php';  // atomic checkout (+ payment, pricing, cache)
require_once __DIR__ . '/../includes/group_booking.php';  // Rev. 63: permanent group seat blocks
require_once __DIR__ . '/../includes/pos_tariff.php';    // Rev. 68 (Slice 1): per-seat tariffs
require_once __DIR__ . '/../includes/pos_showtimes.php'; // Rev. 68 (Slice 1): showtimes + seat map
require_once __DIR__ . '/../includes/pos_snacks.php';    // Rev. 69 (Slice 1): POS snack cart helpers
require_once __DIR__ . '/../includes/pos_tse_sim.php';   // Phase "POS": simulated TSE signing

$benutzerId = (int)(benutzer_id() ?? 0);
$fehler = [];
$meldungen = [];

// ------------------------------------------------------------------ POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'kasse_oeffnen') {
        if (pos_session_offen($benutzerId) !== null) {
            $fehler[] = __t('Es ist bereits eine Kasse geöffnet.', 'A register session is already open.');
        } else {
            $start = max(0.0, (float)str_replace(',', '.', (string)($_POST['startbestand'] ?? '0')));
            pos_session_eroeffnen($benutzerId, $start);
            audit('kasse_geoeffnet', 'pos_sessions', 'Startbestand ' . number_format($start, 2, '.', ''));
            $meldungen[] = __t('Kasse geöffnet.', 'Register session opened.');
        }
    } elseif ($aktion === 'sitze_sperren') {
        $screeningIdPost = (int)($_POST['screening'] ?? 0);
        $rohSitze = $_POST['sitze'] ?? '';
        $sitzeListe = is_array($rohSitze) ? $rohSitze : (preg_split('/[,\s]+/', (string)$rohSitze) ?: []);
        $sitze = [];
        foreach ($sitzeListe as $teil) {
            if (preg_match('/^\d{1,3}-\d{1,3}$/', (string)$teil)) {
                $sitze[(string)$teil] = true;
            }
        }
        $sitze = array_keys($sitze);
        if ($screeningIdPost < 1 || $sitze === []) {
            $fehler[] = __t('Bitte mindestens einen Sitz auswählen.', 'Please select at least one seat.');
        } elseif (count($sitze) > 10) {
            $fehler[] = __t('Maximal 10 Sitzplätze pro Verkauf.', 'Maximum 10 seats per sale.');
        } else {
            $alt = $_SESSION['pos_warenkorb'] ?? null;
            if (is_array($alt) && !empty($alt['auffuehrung']) && !empty($alt['sitze'])) {
                sitz_entsperren((int)$alt['auffuehrung'], (array)$alt['sitze']);
            }
            $sperre = sitz_sperren($screeningIdPost, $sitze, $benutzerId);
            if ($sperre['already_locked'] !== []) {
                $fehler[] = __t('Mindestens ein Sitz ist bereits gesperrt/belegt: ', 'At least one seat is already locked/booked: ')
                    . implode(', ', $sperre['already_locked']);
            }
            if ($sperre['locked'] !== []) {
                $_SESSION['pos_warenkorb'] = [
                    'auffuehrung' => $screeningIdPost,
                    'sitze' => $sperre['locked'],
                    'zeit' => time(),
                ];
                $meldungen[] = __t('Sitze reserviert (5 Minuten gültig).', 'Seats held (valid for 5 minutes).');
            }
        }
    } elseif ($aktion === 'abbrechen') {
        $warenkorbAlt = $_SESSION['pos_warenkorb'] ?? null;
        if (is_array($warenkorbAlt) && !empty($warenkorbAlt['auffuehrung']) && !empty($warenkorbAlt['sitze'])) {
            sitz_entsperren((int)$warenkorbAlt['auffuehrung'], (array)$warenkorbAlt['sitze']);
        }
        unset($_SESSION['pos_warenkorb']);
        $meldungen[] = __t('Auswahl verworfen – Sperren aufgehoben.', 'Selection discarded – holds released.');
    } elseif ($aktion === 'bezahlen') {
        // Rev. 68 (Slice 1): the cart may arrive directly via POST (AJAX workspace)
        // or from the session cart (no-JS fallback). Tariffs are server-validated.
        // Rev. 69 (Slice 1): snacks are part of the cart (add-on or standalone sale).
        $warenkorbAlt = $_SESSION['pos_warenkorb'] ?? null;
        $zahlungsart = (string)($_POST['zahlungsart'] ?? '');
        $gegeben = max(0.0, (float)str_replace(',', '.', (string)($_POST['gegeben'] ?? '0')));
        $screeningPost = (int)($_POST['screening'] ?? 0);
        if ($screeningPost < 1 && is_array($warenkorbAlt)) {
            $screeningPost = (int)($warenkorbAlt['auffuehrung'] ?? 0);
        }
        $sitzeRoh = $_POST['sitze'] ?? ($warenkorbAlt['sitze'] ?? []);
        $sitzeListe = is_array($sitzeRoh) ? $sitzeRoh : (preg_split('/[,\s]+/', (string)$sitzeRoh) ?: []);
        $sitze = [];
        foreach ($sitzeListe as $teil) {
            if (preg_match('/^\d{1,3}-\d{1,3}$/', (string)$teil)) {
                $sitze[(string)$teil] = true;
            }
        }
        $sitze = array_keys($sitze);
        $tarife = pos_tarife_bereinigen($_POST['tarife'] ?? ($warenkorbAlt['tarife'] ?? []));
        $snacks = pos_snacks_bereinigen($_POST['snacks'] ?? ($warenkorbAlt['snacks'] ?? []));

        if ($sitze === [] && $snacks === []) {
            $fehler[] = __t(
                'Kein Warenkorb aktiv – bitte Sitze oder Snacks auswählen.',
                'No active cart – please select seats or snacks.'
            );
        } elseif ($sitze === []) {
            // Rev. 69 (Slice 1): standalone snack sale (no seats, no screening).
            $ergebnis = pos_snack_verkauf_abschliessen($snacks, $zahlungsart, $gegeben, $benutzerId);
            if ($ergebnis['ok']) {
                unset($_SESSION['pos_warenkorb']);
                audit(
                    'kassen_verkauf',
                    'Reservierung#' . (int)$ergebnis['reservierung_id'],
                    'snack ' . number_format((float)$ergebnis['summe'], 2, '.', '')
                );
                pos_tse_sim_sign(['art' => 'snack', 'receipt_id' => (int)$ergebnis['zahlung_id'],
                    'summe' => (float)$ergebnis['summe'], 'zahlungsart' => $zahlungsart]);
                // Rev. 120 (F-035): counter snack orders feed the KDS queue when
                // the restaurant module is active (guarded helper — POS unaffected otherwise).
                require_once __DIR__ . '/../modules/restaurant/includes/gastro_kds.php';
                gastro_kds_ingest_pos_cart($snacks);
                umleitung(seite('admin_pos_bon', ['zahlung' => (int)$ergebnis['zahlung_id']]));
            } else {
                $fehler[] = (string)($ergebnis['fehler'] ?? 'Zahlung fehlgeschlagen.');
            }
        } elseif ($screeningPost < 1) {
            $fehler[] = __t('Kein Warenkorb aktiv – bitte Sitze auswählen.', 'No active cart – please select seats.');
        } else {
            // Hold the seats (5-minute TTL) before the atomic booking.
            $sperre = sitz_sperren($screeningPost, $sitze, $benutzerId);
            if ($sperre['already_locked'] !== []) {
                $fehler[] = __t('Mindestens ein Sitz ist bereits gesperrt/belegt: ', 'At least one seat is already locked/booked: ')
                    . implode(', ', $sperre['already_locked']);
            } else {
                $ergebnis = pos_buchung_abschliessen(
                    $screeningPost,
                    $sitze,
                    $zahlungsart,
                    $gegeben,
                    $benutzerId,
                    $tarife,
                    $snacks
                );
                if ($ergebnis['ok']) {
                    unset($_SESSION['pos_warenkorb']);
                    audit(
                        'kassen_verkauf',
                        'Reservierung#' . (int)$ergebnis['reservierung_id'],
                        $zahlungsart . ' ' . number_format((float)$ergebnis['summe'], 2, '.', '')
                    );
                    pos_tse_sim_sign(['art' => 'ticket', 'receipt_id' => (int)$ergebnis['zahlung_id'],
                        'summe' => (float)$ergebnis['summe'], 'zahlungsart' => $zahlungsart]);
                    // Rev. 120 (F-035): snack lines of a ticket sale feed the KDS queue.
                    if ($snacks !== []) {
                        require_once __DIR__ . '/../modules/restaurant/includes/gastro_kds.php';
                        gastro_kds_ingest_pos_cart($snacks);
                    }
                    umleitung(seite('admin_pos_bon', ['zahlung' => (int)$ergebnis['zahlung_id']]));
                } else {
                    sitz_entsperren($screeningPost, $sitze);
                    $fehler[] = (string)($ergebnis['fehler'] ?? 'Zahlung fehlgeschlagen.');
                }
            }
        }
    } elseif ($aktion === 'tagesabschluss') {
        // Rev. 68 (Slice 1): Z-Report from the POS header — closes the cashier's open session.
        $sessionOffen = pos_session_offen($benutzerId);
        if ($sessionOffen === null) {
            $fehler[] = __t('Keine offene Kasse vorhanden.', 'No open register session.');
        } else {
            $istRoh = trim((string)($_POST['ist_bestand'] ?? ''));
            $istBestand = $istRoh !== ''
                ? max(0.0, (float)str_replace(',', '.', $istRoh)) : null;
            $notiz = (string)($_POST['notiz'] ?? '');
            $abschluss = pos_session_schliessen(
                (int)$sessionOffen['pos_session_id'],
                $benutzerId,
                true,
                $istBestand,
                $notiz
            );
            audit(
                'kasse_abgeschlossen',
                'KassenSession#' . (int)$sessionOffen['pos_session_id'],
                'Bar ' . number_format($abschluss['bar_summe'], 2, '.', '')
                    . ' / Karte ' . number_format($abschluss['karte_summe'], 2, '.', '')
                    . ($abschluss['differenz'] !== null
                        ? ' / Differenz ' . number_format((float)$abschluss['differenz'], 2, '.', '') : '')
            );
            $meldungen[] = __t(
                'Tagesabschluss gespeichert – Kasse geschlossen.',
                'Daily closing saved – register closed.'
            ) . ' Bar: ' . number_format($abschluss['bar_summe'], 2, ',', '.') . ' €'
              . ' · Karte: ' . number_format($abschluss['karte_summe'], 2, ',', '.') . ' €';
        }
    } elseif ($aktion === 'shop_verkauf') {
        // Rev. 98: cinema shop counter sale (fanshop_items) — server-validated
        // prices, stock deduction, VAT breakdown + fanshop_orders receipt log.
        require_once __DIR__ . '/../includes/pos_shop.php';
        $shopMengen = pos_shop_bereinigen($_POST['shop_items'] ?? []);
        $ergebnis = pos_shop_verkauf_abschliessen($shopMengen, $benutzerId);
        if ($ergebnis['ok']) {
            audit(
                'shop_verkauf',
                'fanshop_orders:' . $ergebnis['order_number'],
                'Summe ' . number_format((float)$ergebnis['total'], 2, '.', '')
                    . ' · MwSt ' . number_format((float)$ergebnis['mwst'], 2, '.', '')
            );
            $meldungen[] = __t('Shop-Verkauf abgeschlossen – Beleg ', 'Shop sale completed – receipt ')
                . $ergebnis['order_number'] . ' · '
                . number_format((float)$ergebnis['total'], 2, ',', '.') . ' € ('
                . __t('MwSt', 'VAT') . ' ' . number_format((float)$ergebnis['mwst'], 2, ',', '.') . ' €)';
        } else {
            $fehler[] = (string)$ergebnis['error'];
        }
    }
}

// ------------------------------------------------------------------ View data
// Rev. 68 (Slice 1): 3-column POS workspace datasource (shared with admin_pos_api).
$datumFilter = pos_datum_normalisieren((string)($_GET['datum'] ?? 'heute'));
$showtimes = pos_showtimes_filme($datumFilter);
$filme = $showtimes['filme'];
$snacks = pos_snacks_laden();
$tarifeListe = pos_tarife();

$warenkorb = $_SESSION['pos_warenkorb'] ?? null;
$screeningId = (int)($_GET['screening'] ?? $_POST['screening'] ?? 0);
if ($screeningId < 1 && is_array($warenkorb) && !empty($warenkorb['auffuehrung'])) {
    $screeningId = (int)$warenkorb['auffuehrung'];
}

$saalplan = $screeningId > 0 ? pos_saalplan_laden($screeningId) : null;
$saalGewaehlt = $saalplan !== null ? $saalplan['screening'] : null;

$session = pos_session_offen($benutzerId);
$sessionSummen = $session !== null
    ? pos_session_summen((int)$session['pos_session_id'])
    : ['bar_summe' => 0.0, 'karte_summe' => 0.0, 'bar_anzahl' => 0, 'karte_anzahl' => 0];
$kassenstand = round((float)$sessionSummen['bar_summe'] + (float)$sessionSummen['karte_summe'], 2);

$letzteTransaktionen = [];
$belegDetails = [];   // Rev. 69 (Slice 1): line items per transaction (seats, snacks, film)
try {
    $letzteTransaktionen = pdo()->query(
        'SELECT t.transaction_id, t.gross_amount, t.type, t.created_at, t.reservation_id,
                z.payment_method, z.id, z.amount_given, z.change_returned, r.booking_number
         FROM pos_transactions t
         JOIN pos_payments z ON z.transaction_id = t.transaction_id
         LEFT JOIN reservations r ON r.reservation_id = t.reservation_id
         ORDER BY t.transaction_id DESC
         LIMIT 50'
    )->fetchAll(PDO::FETCH_ASSOC);

    // Rev. 69 (Slice 1): batch line items — seats, snacks and film per reservation.
    $resIds = [];
    foreach ($letzteTransaktionen as $tr) {
        $rid = (int)($tr['reservation_id'] ?? 0);
        if ($rid > 0) {
            $resIds[$rid] = true;
        }
    }
    $resIds = array_keys($resIds);
    if ($resIds !== []) {
        $in = implode(',', array_fill(0, count($resIds), '?'));

        $filmStmt = pdo()->prepare(
            'SELECT r.reservation_id, f.title, a.date, a.screening_time, s.name AS SaalName
               FROM reservations r
               LEFT JOIN screenings a ON a.screening_id = r.screening_id
               LEFT JOIN films f ON f.film_id = a.film_id
               LEFT JOIN halls s ON s.hall_id = a.hall_id
              WHERE r.reservation_id IN (' . $in . ')'
        );
        $filmStmt->execute($resIds);
        foreach ($filmStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $belegDetails[(int)$row['reservation_id']]['film'] = $row;
        }

        $sitzStmt = pdo()->prepare(
            'SELECT reservation_id, seat_row, seat_column FROM reservation_seats
              WHERE reservation_id IN (' . $in . ')
              ORDER BY seat_row, seat_column'
        );
        $sitzStmt->execute($resIds);
        foreach ($sitzStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $belegDetails[(int)$row['reservation_id']]['sitze'][] = $row['seat_row'] . '-' . $row['seat_column'];
        }

        $snackStmt = pdo()->prepare(
            'SELECT rp.reservation_id, rp.quantity, rp.unit_price, s.name
               FROM reservation_items rp
               JOIN snacks s ON s.id = rp.snack_id
              WHERE rp.reservation_id IN (' . $in . ')
              ORDER BY s.name'
        );
        $snackStmt->execute($resIds);
        foreach ($snackStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $belegDetails[(int)$row['reservation_id']]['snacks'][] = $row;
        }
    }
} catch (PDOException) {
    $letzteTransaktionen = [];
    $belegDetails = [];
}

// Rev. 68 (Slice 1): initial cart seats (server-side fallback when JS is off).
$gewaehlteSitze = [];
if (
    $saalplan !== null
    && is_array($warenkorb)
    && (int)($warenkorb['auffuehrung'] ?? 0) === $screeningId
) {
    foreach ((array)($warenkorb['sitze'] ?? []) as $ws) {
        $gewaehlteSitze[(string)$ws] = (string)($warenkorb['tarife'][(string)$ws] ?? 'erwachsen');
    }
}

// Rev. 84 (S3c): open queue-free bar pre-orders for the read-only POS pickup
// queue (`views/_pos_bar_queue.php`); handling stays in ?seite=admin_bar.
$posVorbestellungen = [];
try {
    $posVorbestellungen = pdo()->query(
        "SELECT p.id, p.guest_name, p.pickup_slot, p.total, p.status,
                a.date, a.screening_time
           FROM bar_preorders p
           LEFT JOIN screenings a ON a.screening_id = p.screening_id
          WHERE p.status IN ('requested','prepared')
          ORDER BY p.created_at ASC LIMIT 25"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    $posVorbestellungen = [];
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
