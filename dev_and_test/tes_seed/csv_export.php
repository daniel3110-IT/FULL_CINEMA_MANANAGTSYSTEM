<?php

/**
 * CLI: CSV exports for external systems (Rev. 9, Phase P13/P14 –
 * Integrations-Muster 1: Exporte ans Buchhaltungs-/Warenwirtschafts-/CRM-System).
 *
 * Invocation (output to STDOUT, redirect to file via shell):
 *   php dev_and_test/tes_seed/csv_export.php umsatz [von bis]   # Tages-Umsatz (Standard: 30 Tage)
 *   php dev_and_test/tes_seed/csv_export.php lager              # Snack-Sortiment
 *   php dev_and_test/tes_seed/csv_export.php benutzer            # DSGVO-Kundenexport (Rechtsgrundlage!)
 *
 * Beispiel: php dev_and_test/tes_seed/csv_export.php umsatz 2026-12-01 2026-12-31 > umsatz.csv
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/csv_export.php <umsatz|lager|benutzer> [von bis]\n");
}

require __DIR__ . '/../../app/db.php';

$typ = strtolower((string)($argv[1] ?? ''));

switch ($typ) {
    case 'umsatz':
        $von  = (string)($argv[2] ?? date('Y-m-d', strtotime('-30 day')));
        $bis  = (string)($argv[3] ?? date('Y-m-d'));
        $stmt = pdo()->prepare(
            "SELECT DATE(r.updated_at) AS Tag, COUNT(*) AS Buchungen,
                    COALESCE(SUM(r.total_price), 0) AS Umsatz,
                    COALESCE(SUM(r.status = 'storniert'), 0) AS Stornos
             FROM reservations r
             WHERE r.updated_at BETWEEN ? AND ?
             GROUP BY DATE(r.updated_at) ORDER BY Tag"
        );
        $stmt->execute([$von, $bis]);
        fputcsv(STDOUT, ['Tag', 'Buchungen', 'Umsatz', 'Stornos'], ';');
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            fputcsv(STDOUT, $zeile, ';');
        }
        break;

    case 'lager':
        $rest = pdo()->query(
            'SELECT id, category, name, size_label, volume_ml, weight_grams, price, is_active
             FROM snacks ORDER BY category, name'
        );
        fputcsv(STDOUT, [
            'id', 'category', 'name', 'size_label', 'volume_ml', 'weight_grams', 'price', 'is_active',
        ], ';');
        while ($zeile = $rest->fetch(PDO::FETCH_ASSOC)) {
            fputcsv(STDOUT, $zeile, ';');
        }
        break;

    case 'benutzer':
        $rest = pdo()->query(
            'SELECT member_id, email, name, role, is_active, created_at FROM members ORDER BY member_id'
        );
        fputcsv(STDOUT, ['member_id', 'email', 'name', 'role', 'is_active', 'created_at'], ';');
        while ($zeile = $rest->fetch(PDO::FETCH_ASSOC)) {
            fputcsv(STDOUT, $zeile, ';');
        }
        break;

    default:
        fwrite(STDERR, "Verwendung: php cli/csv_export.php <umsatz|lager|benutzer> [von bis]\n");
        exit(1);
}
