<?php

/**
 * CLI: CSV exports for external systems (Rev. 9, Phase P13/P14 –
 * Integrations-Muster 1: Exporte ans Buchhaltungs-/Warenwirtschafts-/CRM-System).
 *
 * Invocation (output to STDOUT, redirect to file via shell):
 *   php app/cli/csv_export.php umsatz [von bis]   # Tages-Umsatz (Standard: 30 Tage)
 *   php app/cli/csv_export.php lager              # Snack-Sortiment
 *   php app/cli/csv_export.php benutzer            # DSGVO-Kundenexport (Rechtsgrundlage!)
 *
 * Beispiel: php app/cli/csv_export.php umsatz 2026-12-01 2026-12-31 > umsatz.csv
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/csv_export.php <umsatz|lager|benutzer> [von bis]\n");
}

require __DIR__ . '/../db.php';

$typ = strtolower((string)($argv[1] ?? ''));

switch ($typ) {
    case 'umsatz':
        $von  = (string)($argv[2] ?? date('Y-m-d', strtotime('-30 day')));
        $bis  = (string)($argv[3] ?? date('Y-m-d'));
        $stmt = pdo()->prepare(
            "SELECT DATE(r.GeaendertAm) AS Tag, COUNT(*) AS Buchungen,
                    COALESCE(SUM(r.GesamtPreis), 0) AS Umsatz,
                    COALESCE(SUM(r.Status = 'storniert'), 0) AS Stornos
             FROM Reservierung r
             WHERE r.GeaendertAm BETWEEN ? AND ?
             GROUP BY DATE(r.GeaendertAm) ORDER BY Tag"
        );
        $stmt->execute([$von, $bis]);
        fputcsv(STDOUT, ['Tag', 'Buchungen', 'Umsatz', 'Stornos'], ';');
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            fputcsv(STDOUT, $zeile, ';');
        }
        break;

    case 'lager':
        $rest = pdo()->query(
            'SELECT ID, Kategorie, Name, Groesse, VolumenMl, GewichtG, Preis, Aktiv
             FROM Snack ORDER BY Kategorie, Name'
        );
        fputcsv(STDOUT, ['ID', 'Kategorie', 'Name', 'Groesse', 'VolumenMl', 'GewichtG', 'Preis', 'Aktiv'], ';');
        while ($zeile = $rest->fetch(PDO::FETCH_ASSOC)) {
            fputcsv(STDOUT, $zeile, ';');
        }
        break;

    case 'benutzer':
        $rest = pdo()->query(
            'SELECT ID_Benutzer, Email, Name, Rolle, Aktiv, CreatedAt FROM Benutzer ORDER BY ID_Benutzer'
        );
        fputcsv(STDOUT, ['ID_Benutzer', 'Email', 'Name', 'Rolle', 'Aktiv', 'CreatedAt'], ';');
        while ($zeile = $rest->fetch(PDO::FETCH_ASSOC)) {
            fputcsv(STDOUT, $zeile, ';');
        }
        break;

    default:
        fwrite(STDERR, "Verwendung: php cli/csv_export.php <umsatz|lager|benutzer> [von bis]\n");
        exit(1);
}
