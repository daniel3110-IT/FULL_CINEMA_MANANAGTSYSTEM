<?php

/**
 * Partial: seats.php – POST booking handler (validation, holds, transaction,
 * receipt, webhooks, PRG flash). Included by controllers/seats.php in the
 * same scope ($fehler, $erfolg, $summe, ... – all initialized there).
 * Phase II S3-004 split — behavior identical.
 */

declare(strict_types=1);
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
            // Phase II S1-011: real domain event — queued/delivered by the webhook
            // queue (best-effort; webhook_ereignis never throws).
            require_once __DIR__ . '/../includes/webhooks.php';
            webhook_ereignis('reservation.created', [
                'reservation_id' => (int)$resId,
                'screening_id'   => (int)$auffuehrungId,
                'seats'          => count($gueltigeSitze),
                'total'          => (float)$gesamtPreis,
            ]);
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
            if (pdo()->inTransaction()) {
                pdo()->rollBack();
            }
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
            if (pdo()->inTransaction()) {
                pdo()->rollBack();
            }
            $fehler[] = $e->getMessage();
        }
    }
}
