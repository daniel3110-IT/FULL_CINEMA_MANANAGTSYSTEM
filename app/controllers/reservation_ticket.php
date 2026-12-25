<?php

/**
 * Controller: reservation_ticket (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/reservation_ticket.php.
 * Reservierungsformular (Klassischer Ticket-Checkout).
 * Changes vs. original:
 *  - INSERT into the CORRECTLY existing table `Reservierung` (the original
 *    wrote into `reservierungkarte`, which does not exist in the schema!),
 *  - Prepared Statement statt String-Konkatenation,
 *  - CSRF-Token + Eingabevalidierung,
 *  - confirmation is not built from user data via echo.
 * Rev. 8 (Phase 2.3): film selection is mandatory; the price is computed server-side
 * from the DB (quantity × ticket price); voucher code can be
 * entered here and is redeemed in the same transaction.
 */

require_once __DIR__ . '/../includes/voucher.php';
require_once __DIR__ . '/../includes/receipt.php';   // Rev. 24: Zahlung + Belege nach Buchung
require_once __DIR__ . '/../includes/members.php';   // Rev. 27: Mitgliederrabatt (Opt-in)

// G8-02 Phase 3: Filmoptionen vollstaendig vorladen (View darf keinen DB-Cursor iterieren).
$filmeOptionen = pdo()->query('SELECT film_id, title, price FROM films '
    . 'WHERE is_active = 1 ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);

$filmId = filter_var(
    $_GET['film'] ?? ($_POST['film'] ?? 0),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$fehler = [];
$erfolg = false;
$zusammenfassung = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    $name  = trim((string)($_POST['name'] ?? ''));
    $mail  = trim((string)($_POST['mail'] ?? ''));
    $menge = (int)($_POST['menge'] ?? 0);

    if ($name === '' || mb_strlen($name) > 150) {
        $fehler[] = 'Bitte einen Namen (max. 150 Zeichen) angeben.';
    }
    if (!filter_var($mail, FILTER_VALIDATE_EMAIL) || mb_strlen($mail) > 100) {
        $fehler[] = 'Bitte eine gültige E-Mail-Adresse angeben.';
    }
    if ($menge < 1 || $menge > 20) {
        $fehler[] = 'Die Bestellmenge muss zwischen 1 und 20 liegen.';
    }

    // Always fetch film + price from the DB (never trust the client).
    $film = null;
    if ($filmId !== false) {
        $stmt = pdo()->prepare('SELECT film_id, title, price FROM films WHERE film_id = ? AND is_active = 1');
        $stmt->execute([$filmId]);
        $film = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
    }
    if ($film === null) {
        $fehler[] = 'Bitte einen Film aus dem Programm wählen.';
    }

    $preissumme = $film !== null ? round((float)$film['price'] * $menge, 2) : 0.0;

    // Validate voucher code (server-side; discount from DB values).
    $rabatt = 0.0;
    $gutscheinId = null;
    $gutscheinCode = trim((string)($_POST['gutschein_code'] ?? ''));
    if ($gutscheinCode !== '') {
        $gutschein = gutschein_finden($gutscheinCode);
        if (!gutschein_ist_einloesbar($gutschein)) {
            $fehler[] = 'Der Gutscheincode „' . $gutscheinCode . '“ ist ungültig oder wurde bereits eingelöst.';
        } else {
            $gutscheinId = (int)$gutschein['id'];
            $rabatt = gutschein_rabatt($gutschein, $preissumme);
        }
    }
    $gesamt = round(max(0.0, $preissumme - $rabatt), 2);

    // Rev. 27: member discount on the pure ticket total (voluntary membership).
    $mitgliedRabattBetrag = mitglied_rabatt((float)$preissumme, benutzer_id());
    if ($mitgliedRabattBetrag > 0) {
        $gesamt = round(max(0.0, $gesamt - $mitgliedRabattBetrag), 2);
    }

    if (!$fehler) {
        pdo()->beginTransaction();
        try {
            $resStmt = pdo()->prepare(
                'INSERT INTO reservations (name, mail, quantity, total_price, voucher_id)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $resStmt->execute([$name, $mail, $menge, $gesamt, $gutscheinId]);
            $resId = (int)pdo()->lastInsertId();

            if ($gutscheinId !== null) {
                gutschein_einloesen($gutscheinId, $resId);
            }

            pdo()->commit();
            $erfolg = true;
            // Rev. 24: payment (if provider active), PDF receipts + confirmation email.
            $belegInfo   = beleg_nach_buchung((int)$resId);
            $belegFehler = $belegInfo['fehler'];
            $zusammenfassung = [
                'films'       => (string)$film['title'],
                'Menge'      => $menge,
                'Preissumme' => $preissumme,
                'Rabatt'     => $rabatt,
                'Gesamt'     => $gesamt,
                'booking_number' => (string)($belegInfo['buchungs_nummer'] ?? ''),
            ];
            audit(
                'reservierung_ticket',
                'Reservierung#' . $resId,
                $menge . '× ' . $film['title'] . ($rabatt > 0 ? ' (Gutschein −' . number_format($rabatt, 2) . ' €)' : '')
            );
        } catch (RuntimeException $e) {
            pdo()->rollBack();
            $fehler[] = $e->getMessage();
        }
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
