<?php

/**
 * Controller: vouchers (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/vouchers.php.
 * Gutscheine-Seite (Rev. 8, Phase 2.3).
 *
 * - Logged-in users pick a variant (amount/percent) and buy
 *   a voucher; the code is generated CRYPTOGRAPHICALLY SECURELY server-side
 *   erzeugt (includes/voucher.php, random_int).
 * - Own codes visible with status (open / redeemed).
 * - Guests see only an info + login prompt.
 * Demo mode note: the "purchase" is simulated (no payment integration).
 */

require_once __DIR__ . '/../includes/voucher.php';

$fehler = [];
$erfolg = null;   // neu erzeugter Gutschein (Array) nach erfolgreichem Kauf

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    if (!hat_rolle('kunde')) {
        redirect_nach_login_merken(seite('vouchers'));
        umleitung(seite('login', ['redirect' => 'vouchers']));
    }

    $varianten = gutschein_varianten();
    $wahl = filter_var(
        $_POST['variante'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0]]
    );

    if ($wahl === false || !isset($varianten[$wahl])) {
        $fehler[] = 'Bitte eine gültige Gutschein-Variante wählen.';
    } else {
        try {
            $erfolg = gutschein_kaufen(
                (int)benutzer_id(),
                $varianten[$wahl]['typ'],
                (float)$varianten[$wahl]['wert'],
            );
        } catch (RuntimeException $e) {
            $fehler[] = $e->getMessage();
        }
    }
}

// Own vouchers of the logged-in user
$meine = [];
if (hat_rolle('kunde')) {
    $stmt = pdo()->prepare(
        'SELECT Code, Typ, Wert, Status, EingeloestAm
         FROM Gutschein WHERE ID_Benutzer = ? ORDER BY ID DESC'
    );
    $id = (int)benutzer_id();
    $stmt->execute([$id]);
    $res = $stmt;
    while ($zeile = $res->fetch(PDO::FETCH_ASSOC)) {
        $meine[] = $zeile;
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
