<?php

/**
 * Rev. 73 (Slice 4): structured time log exports for the accounting view —
 * CSV (DATEV-compatible columns), JSON and DATEV-compatible XML.
 * Extracted from controllers/admin_accounting.php to keep it under the
 * 350-line guardrail. Emits headers + body and terminates the request.
 *
 * @param string                       $format  timelogs_csv|timelogs_json|timelogs_datev_xml
 * @param list<array<string,mixed>>    $entries rows from time_tracking_all_entries()
 */

declare(strict_types=1);

require_once __DIR__ . '/time_tracking.php';
require_once __DIR__ . '/payroll_rules.php';

/**
 * Map raw time-tracking rows to the export column shape.
 * Rev. 84 (S4c): + surcharge minutes (night/weekend/holiday via payroll_rules)
 * + cost center (Kostenstelle; empty/NULL → kino).
 * @param list<array<string,mixed>> $entries
 * @param list<string>              $holidays Y-m-d public holidays
 * @return list<array<string,string|int|float>>
 */
function accounting_timelog_export_rows(array $entries, array $holidays = []): array
{
    // Rev. 84 (S5c, D6): only prod-mode entries leave the system by default.
    $entries = array_values(array_filter(
        $entries,
        static fn(array $ze): bool => (string)($ze['record_mode'] ?? 'prod') === 'prod'
    ));
    return array_map(static function (array $ze) use ($holidays): array {
        $start = strtotime((string)$ze['started_at']) ?: 0;
        $end   = !empty($ze['ended_at']) ? (strtotime((string)$ze['ended_at']) ?: 0) : time();
        $split = $start > 0
            ? payroll_surcharge_split($start, max($start, $end), $holidays)
            : ['night' => 0, 'weekend' => 0, 'holiday' => 0];
        $costCenter = (string)($ze['cost_center'] ?? '');
        return [
            'Personalnummer'    => (string)($ze['employee_number'] ?? ''),
            'name'              => (string)($ze['BenutzerName'] ?? ''),
            'date'             => substr((string)$ze['started_at'], 0, 10),
            'start_time'            => substr((string)$ze['started_at'], 11, 5),
            'end_time'              => !empty($ze['ended_at']) ? substr((string)$ze['ended_at'], 11, 5) : '',
            'PauseMinuten'      => (int)round(((int)($ze['break_seconds'] ?? 0)) / 60),
            'Stunden'           => time_tracking_net_hours($ze),
            'NachtMinuten'      => (int)round(((int)$split['night']) / 60),
            'WochenendeMinuten' => (int)round(((int)$split['weekend']) / 60),
            'FeiertagMinuten'   => (int)round(((int)$split['holiday']) / 60),
            'Kostenstelle'      => $costCenter !== '' ? $costCenter : 'kino',
            'project'           => (string)($ze['project'] ?? ''),
            'source'            => (string)($ze['source'] ?? 'lokal'),
        ];
    }, $entries);
}

/** Emit the export and exit. */
function accounting_timelog_export(string $format, array $entries): void
{
    $rows = accounting_timelog_export_rows($entries, payroll_holiday_dates());

    if ($format === 'timelogs_csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="zeiterfassung_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM for Excel
        fputcsv($out, ['Personalnummer', 'name', 'date', 'start_time', 'end_time',
            'PauseMinuten', 'Stunden', 'NachtMinuten', 'WochenendeMinuten',
            'FeiertagMinuten', 'Kostenstelle', 'project', 'source'], ';', '"', '\\');
        foreach ($rows as $z) {
            $z['Stunden'] = number_format((float)$z['Stunden'], 2, ',', '');
            fputcsv($out, array_values($z), ';', '"', '\\');
        }
        fclose($out);
        return;
    }
    if ($format === 'timelogs_json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="zeiterfassung_' . date('Ymd_His') . '.json"');
        echo json_encode(
            ['export' => 'zeiterfassung', 'erstellt' => date('c'), 'eintraege' => $rows],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        return;
    }
    // DATEV-compatible XML (manual import; simple element structure).
    $xmlEsc = static fn(string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    header('Content-Type: application/xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="datev_zeiterfassung_' . date('Ymd_His') . '.xml"');
    echo '<?xml version="1.0" encoding="UTF-8"?'' . "\n";
    echo '<DATEVExport version="1.0" typ="Zeiterfassung">' . "\n";
    echo '  <Mandant>' . $xmlEsc((string)konfiguration('firma_name', 'CINEHAUS')) . '</Mandant>' . "\n";
    echo '  <Erstellt>' . date('c') . '</Erstellt>' . "\n";
    echo '  <ZeitEintraege>' . "\n";
    foreach ($rows as $z) {
        echo '    <Eintrag>' . "\n";
        foreach ($z as $feld => $wert) {
            $wert = $feld === 'Stunden'
                ? number_format((float)$wert, 2, '.', '')
                : (string)$wert;
            echo '      <' . $feld . '>' . $xmlEsc($wert) . '</' . $feld . '>' . "\n";
        }
        echo '    </Eintrag>' . "\n";
    }
    echo '  </ZeitEintraege>' . "\n";
    echo '</DATEVExport>' . "\n";
}'