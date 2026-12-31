<?php

/**
 * Phase II S2-006: CSV exports for the statistics dashboards (real aggregates).
 *
 * Each chart dataset can be exported as CSV (`?csv=<key>`); the legacy
 * `?csv=1` export of the filtered booking list keeps working (key `buchungen`).
 * Called from controllers/admin_statistics.php before any HTML output.
 */

declare(strict_types=1);

/**
 * Emit a CSV download for a statistics dataset. Returns true when the CSV was
 * written (caller should exit); false for an unknown dataset key.
 *
 * @param array<string,mixed> $daten Aggregates computed by the controller.
 */
function stat_csv_export(string $typ, array $daten): bool
{
    $koepfe = [
        'verlauf'       => ['Datum', 'Buchungen', 'Umsatz'],
        'wochentag'     => ['Wochentag', 'Buchungen'],
        'topfilme'      => ['Film', 'Buchungen'],
        'gutscheine'    => ['Status', 'Anzahl'],
        'genres'        => ['Genre', 'Filme'],
        'auslastung'    => ['Saal', 'Auslastung_Prozent'],
        'zahlungsarten' => ['Zahlungsart', 'Betrag'],
        'umsatzsplit'   => ['Bereich', 'Betrag'],
        'buchungen'     => ['Buchung', 'Film', 'Datum', 'Zeit', 'Status', 'Betrag', 'Geaendert'],
    ];
    if (!isset($koepfe[$typ])) {
        return false;
    }

    $zeilen = [];
    switch ($typ) {
        case 'verlauf':
            foreach (($daten['verlauf'] ?? []) as $tag => $d) {
                $zeilen[] = [
                    (string)$tag,
                    (int)($d['b'] ?? 0),
                    number_format((float)($d['u'] ?? 0), 2, ',', ''),
                ];
            }
            break;
        case 'wochentag':
            foreach (($daten['wochentag'] ?? []) as $tag => $n) {
                $zeilen[] = [(string)$tag, (int)$n];
            }
            break;
        case 'topfilme':
            foreach (($daten['topfilme'] ?? []) as $f) {
                $zeilen[] = [(string)($f['title'] ?? ''), (int)($f['n'] ?? 0)];
            }
            break;
        case 'gutscheine':
            foreach (($daten['gutscheine'] ?? []) as $status => $n) {
                $zeilen[] = [(string)$status, (int)$n];
            }
            break;
        case 'genres':
            foreach (($daten['genres'] ?? []) as $g) {
                $zeilen[] = [(string)($g['genre'] ?? ''), (int)($g['n'] ?? 0)];
            }
            break;
        case 'auslastung':
            foreach (($daten['auslastung'] ?? []) as $s) {
                $zeilen[] = [
                    (string)($s['label'] ?? ''),
                    number_format((float)($s['wert'] ?? 0), 1, ',', ''),
                ];
            }
            break;
        case 'zahlungsarten':
            $zeilen = [
                ['bar', number_format((float)($daten['bar'] ?? 0), 2, ',', '')],
                ['karte', number_format((float)($daten['karte'] ?? 0), 2, ',', '')],
            ];
            break;
        case 'umsatzsplit':
            $zeilen = [
                ['tickets', number_format((float)($daten['tickets'] ?? 0), 2, ',', '')],
                ['snacks', number_format((float)($daten['snacks'] ?? 0), 2, ',', '')],
            ];
            break;
        case 'buchungen':
            foreach (($daten['buchungen'] ?? []) as $bf) {
                $zeilen[] = [
                    (string)($bf['booking_number'] ?? ''),
                    (string)($bf['title'] ?? ''),
                    (string)($bf['date'] ?? ''),
                    substr((string)($bf['screening_time'] ?? ''), 0, 5),
                    (string)($bf['status'] ?? ''),
                    number_format((float)($bf['total_price'] ?? 0), 2, ',', ''),
                    (string)($bf['updated_at'] ?? ''),
                ];
            }
            break;
    }

    header('Content-Type: text/csv; charset=utf-8');
    header(
        'Content-Disposition: attachment; filename="statistik_' . $typ . '_'
        . date('Ymd_His') . '.csv"'
    );
    $out = fopen('php://output', 'w');
    if ($out === false) {
        return false;
    }
    fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM for Excel
    fputcsv($out, $koepfe[$typ], ';', '"', '\\');
    foreach ($zeilen as $z) {
        fputcsv($out, $z, ';', '"', '\\');
    }
    fclose($out);
    return true;
}
