<?php

/**
 * Controller: admin_receipts (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_receipts.php.
 * Receipt overview with PDF preview (Rev. 26, client request).
 * "PDF generation (invoice, confirmation) should be shown in the admin panel as a preview
 * — how it will look later." List of all invoices; each
 * row opens the generated PDF via the secured viewer
 * app/receipt_preview.php (mgmt-Gate + Whitelist) in einem neuen Tab.
 */

declare(strict_types=1);

requireRolle('mgmt');

$rechnungen = pdo()->query(
    'SELECT re.ID_Rechnung, re.RechnungsNummer, re.ID_Reservierung, r.BuchungsNummer,
            re.KundenNummer, re.BetragBrutto, re.Datum, re.Status, re.PdfPfad
     FROM Rechnung re
     LEFT JOIN Reservierung r ON r.ID_Reservierung = re.ID_Reservierung
     ORDER BY re.ID_Rechnung DESC
     LIMIT 200'
)->fetchAll(PDO::FETCH_ASSOC);

// Rev. 69 (Slice 3): recent POS receipts (Kassensystem) with PDF links.
$posBelege = [];
try {
    $posBelege = pdo()->query(
        'SELECT z.ID_KassenZahlung, z.Zahlungsart, z.Betrag, z.Status, z.Zeit,
                t.Typ, r.BuchungsNummer
           FROM KassenZahlung z
           JOIN KassenTransaktion t ON t.ID_KassenTransaktion = z.ID_KassenTransaktion
           LEFT JOIN Reservierung r ON r.ID_Reservierung = t.ID_Reservierung
          ORDER BY z.ID_KassenZahlung DESC
          LIMIT 50'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException) {
    $posBelege = [];
}

// ---------------------------------------------------------------------------
// Rev. 59 (T1.6): inline layout controls (JSON setting in app/cache/)
// + detail preview (?vorschau=<ID_Rechnung>, optional &seite_nr=N).
// ---------------------------------------------------------------------------
$layoutPfad = __DIR__ . '/../cache/beleg_layout.json';
$layoutStandard = [
    'logo'           => 1,
    'kopfzeile'      => 'CINEHAUS',
    'fusszeile'      => 'Vielen Dank für Ihren Besuch!',
    'schriftgroesse' => 13,
    'rand'           => 14,
    'breite'         => '80',   // 58 | 80 | a4
];
$layout = $layoutStandard;
if (is_file($layoutPfad)) {
    $roh = @file_get_contents($layoutPfad);
    $geladen = $roh !== false ? json_decode($roh, true) : null;
    if (is_array($geladen)) {
        $layout = array_merge($layoutStandard, array_intersect_key($geladen, $layoutStandard));
    }
}

$layoutMeldung = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aktion'] ?? '') === 'layout_speichern') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $layout['logo'] = empty($_POST['logo']) ? 0 : 1;
    $layout['kopfzeile'] = mb_substr(trim((string)($_POST['kopfzeile'] ?? '')), 0, 80);
    $layout['fusszeile'] = mb_substr(trim((string)($_POST['fusszeile'] ?? '')), 0, 120);
    $layout['schriftgroesse'] = min(18, max(9, (int)($_POST['schriftgroesse'] ?? 13)));
    $layout['rand'] = min(30, max(4, (int)($_POST['rand'] ?? 14)));
    $breiteWahl = (string)($_POST['breite'] ?? '80');
    $layout['breite'] = in_array($breiteWahl, ['58', '80', 'a4'], true) ? $breiteWahl : '80';
    $dir = dirname($layoutPfad);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents($layoutPfad, json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    audit('beleg_layout_geaendert', 'Beleglayout', (string)json_encode($layout, JSON_UNESCAPED_UNICODE));
    $layoutMeldung = __t('Beleg-Layout gespeichert.', 'Receipt layout saved.');
}

$vorschau = null;
$vorschauNr = filter_var($_GET['vorschau'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($vorschauNr !== false) {
    $stmt = pdo()->prepare(
        'SELECT re.ID_Rechnung, re.RechnungsNummer, re.ID_Reservierung, r.BuchungsNummer,
                re.KundenNummer, re.BetragBrutto, re.Datum, re.Status, re.PdfPfad
         FROM Rechnung re
         LEFT JOIN Reservierung r ON r.ID_Reservierung = re.ID_Reservierung
         WHERE re.ID_Rechnung = ?'
    );
    $stmt->execute([$vorschauNr]);
    $vorschau = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
$vorschauSeite = max(1, (int)($_GET['seite_nr'] ?? 1));
// Page count source: optional `Seiten` column when present (future-proof); default 1.
$vorschauSeiten = max(1, (int)($vorschau['Seiten'] ?? 1));

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
