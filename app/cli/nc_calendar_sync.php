<?php

/**
 * CLI: Nextcloud calendar sync — showtime → .ics (Rev. 71, Slice S10).
 *
 * Usage:  php app/cli/nc_calendar_sync.php [--days=14]
 *
 * Builds `CINEHAUS Showtimes` as an iCalendar (.ics) file from upcoming
 * `Auffuehrung` rows and writes it to dev_and_test/docker_dev/nc_sync/
 * (import/CalDAV push is a documented operator step). No-op when the
 * `nc_calendar_sync` integration flag is OFF — never throws.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php app/cli/nc_calendar_sync.php\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/integrations.php';

$days = 14;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--days=')) {
        $days = max(1, min(90, (int)substr($arg, 7)));
    }
}

if (!integration_enabled('nc_calendar_sync')) {
    echo "[nc_calendar_sync] flag nc_calendar_sync is OFF — no-op\n";
    exit(0);
}

try {
    $stmt = pdo()->prepare(
        'SELECT a.ID_Auffuehrung, a.Beginn, f.Titel, f.Laenge, s.Name AS SaalName
           FROM Auffuehrung a
           JOIN Film f ON f.ID_Film = a.ID_Film
           LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
          WHERE a.Beginn BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL ? DAY)
          ORDER BY a.Beginn LIMIT 500'
    );
    $stmt->execute([$days]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    fwrite(STDERR, '[nc_calendar_sync] query failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//CINEHAUS//Showtimes Rev.71//EN',
    'CALSCALE:GREGORIAN',
    'X-WR-CALNAME:CINEHAUS Showtimes',
];
foreach ($rows as $row) {
    $start = (int)strtotime((string)$row['Beginn']);
    $end = $start + max(30, (int)$row['Laenge']) * 60;
    $lines[] = 'BEGIN:VEVENT';
    $lines[] = 'UID:cinehaus-auftrag-' . (int)$row['ID_Auffuehrung'] . '@cinehaus.local';
    $lines[] = 'DTSTART:' . gmdate('Ymd\THis\Z', $start);
    $lines[] = 'DTEND:' . gmdate('Ymd\THis\Z', $end);
    $lines[] = 'SUMMARY:' . str_replace([',', ';'], ['\,', '\;'],
        (string)$row['Titel'] . ' (' . (string)($row['SaalName'] ?? 'Saal') . ')');
    $lines[] = 'END:VEVENT';
}
$lines[] = 'END:VCALENDAR';

$dir = __DIR__ . '/../../dev_and_test/docker_dev/nc_sync';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    fwrite(STDERR, "[nc_calendar_sync] cannot create $dir\n");
    exit(1);
}
$file = $dir . '/showtimes.ics';
file_put_contents($file, implode("\r\n", $lines) . "\r\n");
echo '[nc_calendar_sync] wrote ' . count($rows) . ' events → ' . realpath($file) . "\n";
