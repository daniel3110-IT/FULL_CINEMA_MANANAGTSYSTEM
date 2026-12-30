<?php

/**
 * Checkout-Ketten-Test (Rev. 45, G7-01) — ohne UI, im Container ausführbar.
 *
 * Kette: Reservierung → Buchungsnummer → Zahlung → Rechnung(+PDF) → Mail(Transport/Outbox)
 *        → Webhook (entkoppelt über dev_and_test/tes_seed/webhook_cron.php, cron alle 5 Minuten).
 *
 * Legt eine isolierte Test-Reservierung (ID 9990) an, ruft beleg_nach_buchung()
 * und räumt alle erzeugten Zeilen/Dateien wieder auf.
 *
 * Aufruf (dev_and_test/tests/ nach /tmp/tests kopiert):
 *   docker cp tests cinehaus-web:/tmp/tests
 *   docker exec -e KINO_ROOT=/var/www/html cinehaus-web php /tmp/tests/checkout_chain_test.php
 *
 * Exit: 0 = grün, 1 = Fehler.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(2);
}

// Rev. P2 fix: dev_and_test/tests -> zwei Ebenen hoch zum Repo-Root (vorher
// zeigte der Fallback auf dev_and_test/app, das es nicht gibt).
$root = getenv('KINO_ROOT') ?: dirname(__DIR__, 2) . '/app';
require $root . '/db.php';
require $root . '/includes/receipt.php';

$fehler = 0;
$pruefe = static function (string $name, bool $ok, string $detail = '') use (&$fehler): void {
    printf("%s %s%s\n", $ok ? 'OK  ' : 'FAIL', $name, $detail !== '' ? ' – ' . $detail : '');
    if (!$ok) {
        $fehler++;
    }
};

$resId = 9990;
$mail  = 'kette-test@example.org';

$aufraeumen = static function () use ($resId, $mail): void {
    pdo()->prepare('DELETE FROM invoices WHERE reservation_id = ?')->execute([$resId]);
    pdo()->prepare('DELETE FROM payments WHERE reservation_id = ?')->execute([$resId]);
    pdo()->prepare('DELETE FROM mail_outbox WHERE recipient = ?')->execute([$mail]);
    pdo()->prepare('DELETE FROM reservations WHERE reservation_id = ?')->execute([$resId]);
};
$aufraeumen();

$auff = pdo()->query(
    'SELECT screening_id FROM screenings
      WHERE date >= CURDATE() AND hall_id IS NOT NULL ORDER BY date LIMIT 1'
)->fetchColumn();
if ($auff === false) {
    echo "FAIL keine künftige Vorstellung gefunden\n";
    exit(1);
}

pdo()->prepare(
    'INSERT INTO reservations (reservation_id, screening_id, name, mail, quantity, status, total_price)
     VALUES (?, ?, ?, ?, 1, ?, ?)'
)->execute([$resId, (int)$auff, 'Ketten-Test', $mail, 'reserviert', 9.00]);

$erg = beleg_nach_buchung($resId);

$pruefe('beleg_nach_buchung ok', $erg['ok'] === true, implode('; ', $erg['fehler'] ?? []));
$pruefe('Buchungsnummer gesetzt', !empty($erg['buchungs_nummer']), (string)$erg['buchungs_nummer']);
$pruefe('Rechnungsnummer erzeugt', !empty($erg['rechnungs_nummer']), (string)$erg['rechnungs_nummer']);

$z = (int)pdo()->query("SELECT COUNT(*) FROM payments WHERE reservation_id = $resId")->fetchColumn();
$zStatus = (string)($erg['zahlung'] ?? '?');
$pruefe(
    'Zahlung: Zeile angelegt oder bewusst übersprungen (Anbieter=keine)',
    $z >= 1 || $zStatus === 'uebersprungen',
    'count=' . $z . ' status=' . $zStatus . ' anbieter=' . konfiguration('zahlung_anbieter', 'keine')
);

$r = (int)pdo()->query("SELECT COUNT(*) FROM invoices WHERE reservation_id = $resId")->fetchColumn();
$pruefe('Rechnung angelegt', $r === 1, 'count=' . $r);

$pdfOk = ((string)($erg['pdf_bestaetigung'] ?? '')) !== '' && ((string)($erg['pdf_rechnung'] ?? '')) !== '';
$pruefe('PDF-Beleg/Rechnung erzeugt', $pdfOk,
    (string)($erg['pdf_bestaetigung'] ?? '-') . ' / ' . (string)($erg['pdf_rechnung'] ?? '-'));

$mailOk = (bool)($erg['mail']['ok'] ?? false);
$outbox = (int)pdo()->query("SELECT COUNT(*) FROM mail_outbox WHERE recipient = 'kette-test@example.org'")->fetchColumn();
$pruefe(
    'Mail versendet oder in Outbox',
    $mailOk || $outbox >= 1,
    'mail_ok=' . ($mailOk ? '1' : '0') . ' outbox=' . $outbox
        . ' detail=' . (string)($erg['mail']['detail'] ?? '')
);

// PDF-Dateien aufräumen (beleg_verzeichnis() = app/receipts)
if (function_exists('beleg_verzeichnis')) {
    foreach (['pdf_bestaetigung', 'pdf_rechnung'] as $schluessel) {
        $datei = (string)($erg[$schluessel] ?? '');
        if ($datei !== '') {
            $pfad = beleg_verzeichnis() . '/' . $datei;
            if (is_file($pfad)) {
                @unlink($pfad);
            }
        }
    }
}
$aufraeumen();

echo $fehler === 0 ? "CHECKOUT-KETTE GRÜN\n" : "CHECKOUT-KETTE: $fehler FEHLER\n";
exit($fehler === 0 ? 0 : 1);
