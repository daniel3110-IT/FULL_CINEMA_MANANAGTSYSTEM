<?php

/**
 * CLI: Simulations-Testdaten (Rev. 24, Kundenwunsch).
 *
 * Aufruf:  php dev_and_test/tes_seed/seed_sim_test_data.php [--anzahl=30]
 *
 * Creates 30 records EACH (default):
 *   1) payment/invoice records: reservations with a payment run via
 *      the configured provider in 'simulation' mode (Docker simulators
 *      must be running, otherwise status 'fehlgeschlagen' – that is ok as demo data),
 *   2) email/PDF receipt records: an identical pipeline run creates
 *      booking numbers, invoice records, PDFs under app/receipts/ and
 *      confirmation emails to the mail simulator (if reachable).
 *
 * Additionally a "Simulatoren" section with ACTIVE test cards/accounts
 * (from dev_and_test/simulations/_common/fake_data.py) is appended to test_credentials.md
 * (file is gitignored; existing section is replaced, not duplicated).
 *
 * Idempotent behaviour (Rev. 39, F-22/TD-18): before each run the records from that
 * Skript erzeugten Zeilen (Reservierung.Mail LIKE 'sim.kunde.%') in FK-sicherer
 * range are deleted → repeated runs yield identical COUNT(*) values.
 * `--keep` skips the cleanup (several datasets in a row).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_sim_test_data.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/receipt.php';   // nummern, pdf, payments, mail

$anzahl = 30;
$benutzerAnzahl = 0;
$behalten = false;
/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
foreach ($argv as $arg) {
    if (preg_match('/^--anzahl=(\d+)$/', $arg, $m)) {
        $anzahl = max(1, min(200, (int)$m[1]));
    }
    if (preg_match('/^--benutzer=(\d+)$/', $arg, $m)) {
        $benutzerAnzahl = max(0, min(100, (int)$m[1]));   // Rev. 25: ca. 40–50 empfohlen
    }
    if ($arg === '--keep') {
        $behalten = true;
    }
}

// Rev. 39 (TD-18/F-22): idempotenter Lauf – eigene Zeilen vorher entfernen.
if (!$behalten) {
    $treffer = [];
    $res = pdo()->query("SELECT reservation_id FROM reservations WHERE mail LIKE 'sim.kunde.%'");
    while ($zeile = $res->fetch(PDO::FETCH_ASSOC)) {
        $treffer[] = (int)$zeile['reservation_id'];
    }
    if ($treffer !== []) {
        pdo()->query('DELETE FROM reservation_items WHERE reservation_id IN ('
            . implode(',', $treffer) . ')');
        pdo()->query('DELETE FROM reservation_seats WHERE reservation_id IN ('
            . implode(',', $treffer) . ')');
        pdo()->query('DELETE FROM payments WHERE reservation_id IN ('
            . implode(',', $treffer) . ')');
        pdo()->query('DELETE FROM invoices WHERE reservation_id IN ('
            . implode(',', $treffer) . ')');
    }
    pdo()->query("DELETE FROM reservations WHERE mail LIKE 'sim.kunde.%'");
    echo "Cleanup: " . count($treffer) . " frühere Simulations-Reservierungen entfernt.\n";
}

// Ensure the simulation is active + Stripe as default provider
// (im Admin-Interface → System jederzeit umschaltbar).
$stmt = pdo()->prepare(
    'INSERT INTO `configurations` (`key_name`, `value`) VALUES (?, ?)
     ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
);
foreach (
    [
    ['zahlung_anbieter', 'stripe'],
    ['zahlung_modus', 'simulation'],
    ['mail_modus', 'simulation'],
    ['beleg_pdf_aktiv', '1'],
    ['beleg_mail_aktiv', '1'],
    ] as [$schluessel, $wert]
) {
    $stmt->execute([$schluessel, $wert]);
}

$namen = ['Anna Beispiel', 'Bernd Müller', 'Carla Schmidt', 'David Hoffmann', 'Eva Testadmin',
          'Frank Stern', 'Gabi Licht', 'Hanna Berg', 'Ignz Kino', 'Julia Sommer'];
$erzeugeReservierung = function (int $i) use ($namen): int {
    $name  = $namen[$i % count($namen)] . ' ' . ($i + 1);
    $mail  = sprintf('sim.kunde.%02d@example.org', $i + 1);
    $preis = round(8.5 + ($i % 7) * 1.5, 2);
    $stmt = pdo()->prepare(
        'INSERT INTO reservations (name, mail, quantity, total_price, status)
         VALUES (?, ?, ?, ?, \'reserviert\')'
    );
    $menge   = 1 + $i % 3;
    $gesamt  = round($preis * $menge, 2);
    $stmt->execute([$name, $mail, $menge, $gesamt]);
    return (int)pdo()->lastInsertId();
};

$statistik = ['zahlungen' => [], 'pdf' => 0, 'mails_ok' => 0, 'mails_fail' => 0];

// Rev. 25 (client request "more test data, approx. 40–50"): optional test customers with
// kompletter Beleg-Pipeline. IDs/EMails bleiben vom Seed-Bereich getrennt
// (email pattern simtest.NNN@example.org); customer numbers are assigned lazily.
if ($benutzerAnzahl > 0) {
    echo "Erzeuge $benutzerAnzahl Testkunden mit Buchungen …\n";
    $passHash = password_hash('test', PASSWORD_ARGON2ID);   // einheitliches Testpasswort (test_credentials.md)
    for ($i = 1; $i <= $benutzerAnzahl; $i++) {
        $mail = sprintf('simtest.%03d@example.org', $i);
        $name = sprintf('Simkunde %03d', $i);
        $pruef = pdo()->prepare('SELECT member_id FROM members WHERE email = ?');
        $pruef->execute([$mail]);
        $vorhanden = ($pruef->fetch(PDO::FETCH_ASSOC) ?: null);
        if ($vorhanden === null) {
            $ins = pdo()->prepare(
                'INSERT INTO members (email, name, password_hash, role) VALUES (?, ?, ?, \'kunde\')'
            );
            $ins->execute([$mail, $name, $passHash]);
        }
        $benId = (int)(($vorhanden['member_id'] ?? null) ?: (int)pdo()->lastInsertId());
        $resId = $erzeugeReservierung($i + 1000);
        // Assign the reservation to the test customer → run creates customer number + receipts.
        $zuord = pdo()->prepare('UPDATE reservations SET member_id = ? WHERE reservation_id = ?');
        $zuord->execute([$benId, $resId]);
        beleg_nach_buchung($resId);
    }
}

echo "Erzeuge $anzahl Simulations-Datensätze …\n";
for ($i = 0; $i < $anzahl; $i++) {
    $resId = $erzeugeReservierung($i);
    $info  = beleg_nach_buchung($resId);
    $statistik['zahlungen'][$info['zahlung']] = ($statistik['zahlungen'][$info['zahlung']] ?? 0) + 1;
    if ($info['pdf_rechnung'] !== null) {
        $statistik['pdf']++;
    }
    if ($info['mail']['ok']) {
        $statistik['mails_ok']++;
    } elseif (($info['mail']['detail'] ?? '') !== 'nicht versendet') {
        $statistik['mails_fail']++;
    }
}

echo "Fertig. Zahlungsstatus: " . json_encode($statistik['zahlungen'], JSON_UNESCAPED_UNICODE) . "\n";
echo "PDFs erzeugt: {$statistik['pdf']} · Mails OK: {$statistik['mails_ok']} · Mails Fehler: {$statistik['mails_fail']}\n";

// --- write simulator fake data to test_credentials.md (replace section) ---
$projektWurzel = realpath(__DIR__ . '/../../app/..');
$faktSkript = $projektWurzel . '/simulations/_common/fake_data.py';
$loginDatei = $projektWurzel . '/test_credentials.md';
if (is_file($faktSkript) && is_file($loginDatei)) {
    $inhalt = '';
    foreach (['stripe', 'paypal', 'credit_card'] as $dienst) {
        $roh = @shell_exec('python3 ' . escapeshellarg($faktSkript) . ' ' . escapeshellarg($dienst) . ' 2>/dev/null');
        if ($roh !== null && $roh !== '') {
            $inhalt .= "\n#### " . strtoupper($dienst) . "-simulator snapshot (fictional)\n\n```json\n"
                . trim($roh) . "\n```\n";
        }
    }
    if ($inhalt !== '') {
        $bestand   = file_get_contents($loginDatei);
        $marker    = '### Generated simulator snapshots';
        $abschnitt = $marker . " (auto-generated by cli/seed_sim_test_data.php, "
            . date('Y-m-d H:i') . " — fictional data only)" . "\n" . $inhalt;
        if (str_contains($bestand, $marker)) {
            // Bestehenden automatisch erzeugten Abschnitt ersetzen (Marker bis Dateiende
            // or next ## heading).
            $muster = '/\n' . preg_quote($marker, '/') . '[^\n]*\n.*?(?=\n## |\z)/s';
            $neu = preg_replace($muster, "\n" . $abschnitt . "\n", $bestand);
            $bestand = is_string($neu) ? $neu : $bestand;
        } else {
            $bestand .= "\n" . $abschnitt . "\n";
        }
        file_put_contents($loginDatei, $bestand);
        echo "Simulator-Fake-Daten (Markdown-Abschnitt) in test_credentials.md aktualisiert.\n";
    }
}
echo 'seed_sim_testdaten OK' . "\n";
