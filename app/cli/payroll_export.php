<?php

/**
 * CLI: monthly payroll/time export (Rev. 83 S20).
 *
 * Aggregates MitarbeiterZeiterfassung per employee for one month:
 * net seconds = SUM(GREATEST(TIMESTAMPDIFF(SECOND, start, COALESCE(end, NOW()))
 *               - PauseSekunden, 0))  → hours in the CSV.
 *
 * Usage:
 *   php app/cli/payroll_export.php [--monat=YYYY-MM] [--out=/path/file.csv]
 *
 * Output: CSV (semicolon, UTF-8 BOM) to stdout or --out — read-only, no writes.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php app/cli/payroll_export.php [--monat=YYYY-MM] [--out=file.csv]\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/payroll_rules.php';   // Rev. 84 (S4c): surcharge split

$monat = date('Y-m');
$out = '';
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--monat=')) {
        $monat = (string)substr($arg, 8);
    } elseif (str_starts_with($arg, '--out=')) {
        $out = (string)substr($arg, 6);
    }
}
if (preg_match('/^\d{4}-\d{2}$/', $monat) !== 1) {
    fwrite(STDERR, "[payroll_export] ungueltiges --monat (erwartet YYYY-MM)\n");
    exit(1);
}

try {
    $sql = "SELECT b.ID_Benutzer, b.Name, COALESCE(b.Email, '') AS Email,
                z.GestartetAm, z.BeendetAm, z.PauseSekunden, z.CostCenter
           FROM MitarbeiterZeiterfassung z
           JOIN Benutzer b ON b.ID_Benutzer = z.ID_Benutzer
          WHERE DATE_FORMAT(z.GestartetAm, '%Y-%m') = ?";
    try {
        // Rev. 84 (S5c, D6): payroll exports are prod-only by default.
        $stmt = pdo()->prepare($sql . " AND z.RecordMode = 'prod' ORDER BY b.Name, z.GestartetAm");
        $stmt->execute([$monat]);
        $eintraege = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        // Legacy DB without the RecordMode column (schema import pending).
        $stmt = pdo()->prepare($sql . ' ORDER BY b.Name, z.GestartetAm');
        $stmt->execute([$monat]);
        $eintraege = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[payroll_export] DB error: ' . $e->getMessage() . "\n");
    exit(1);
}

// Rev. 84 (S4c): aggregate per employee with surcharge split + cost centers.
$feiertage = payroll_holiday_dates();
$jeBenutzer = [];
foreach ($eintraege as $ze) {
    $uid = (int)$ze['ID_Benutzer'];
    if (!isset($jeBenutzer[$uid])) {
        $jeBenutzer[$uid] = [
            'name' => (string)$ze['Name'], 'email' => (string)$ze['Email'], 'sitzungen' => 0,
            'netto' => 0, 'pausen' => 0, 'nacht' => 0, 'wochenende' => 0, 'feiertag' => 0,
            'kino' => 0, 'gastronomie' => 0, 'bar' => 0,
        ];
    }
    $start = strtotime((string)$ze['GestartetAm']) ?: 0;
    $ende  = !empty($ze['BeendetAm']) ? (strtotime((string)$ze['BeendetAm']) ?: 0) : time();
    $pause = (int)($ze['PauseSekunden'] ?? 0);
    $netto = max(0, ($ende - $start) - $pause);
    $split = payroll_surcharge_split($start, max($start, $ende), $feiertage);
    $cc = (string)($ze['CostCenter'] ?? '');
    if (!in_array($cc, ['kino', 'gastronomie', 'bar'], true)) {
        $cc = 'kino';
    }
    $jeBenutzer[$uid]['sitzungen']++;
    $jeBenutzer[$uid]['netto'] += $netto;
    $jeBenutzer[$uid]['pausen'] += $pause;
    $jeBenutzer[$uid]['nacht'] += (int)$split['night'];
    $jeBenutzer[$uid]['wochenende'] += (int)$split['weekend'];
    $jeBenutzer[$uid]['feiertag'] += (int)$split['holiday'];
    $jeBenutzer[$uid][$cc] += $netto;
}

$h = static fn(int $sek): string => number_format($sek / 3600, 2, '.', '');
$csv = "\xEF\xBB\xBF" . 'ID;Name;Email;Sitzungen;NettoStunden;PausenStunden;'
    . 'NachtStunden;WochenendeStunden;FeiertagStunden;'
    . "KostenstelleKino;KostenstelleGastronomie;KostenstelleBar;Monat\n";
foreach ($jeBenutzer as $uid => $z) {
    $felder = [
        (string)(int)$uid, $z['name'], $z['email'], (string)(int)$z['sitzungen'],
        $h((int)$z['netto']), $h((int)$z['pausen']),
        $h((int)$z['nacht']), $h((int)$z['wochenende']), $h((int)$z['feiertag']),
        $h((int)$z['kino']), $h((int)$z['gastronomie']), $h((int)$z['bar']),
        $monat,
    ];
    $csv .= implode(';', array_map(
        static fn(string $f): string => '"' . str_replace('"', '""', $f) . '"',
        $felder
    )) . "\n";
}

if ($out !== '') {
    if (file_put_contents($out, $csv) === false) {
        fwrite(STDERR, "[payroll_export] konnte nicht schreiben: {$out}\n");
        exit(1);
    }
    echo '[payroll_export] ' . $monat . ': ' . count($jeBenutzer) . " Mitarbeiter:innen -> {$out}\n";
} else {
    echo $csv;
}
