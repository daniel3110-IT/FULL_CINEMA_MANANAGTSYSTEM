<?php

/**
 * LEGACY (Rev. 83): the canonical backup path is the Rev. 64 open-format suite
 * (dev_and_test/tools_dev/backup_cinehaus.sh + restore_cinehaus.sh +
 * backup_helper.py; SHA256SUMS, dry-run restore). This PDO dump stays for
 * ad-hoc local dumps only.
 *
 * CLI: database backup (Rev. 11.3, N1 of the improvement doc).
 *
 * Aufruf:
 *   php dev_and_test/tes_seed/backup.php                 # dump to app/backups/ + rotation (14 items)
 *   php dev_and_test/tes_seed/backup.php --behalten=30   # eigene Rotations-Anzahl
 *
 * Erstellt einen SQL-Dump (CREATE + INSERT, PDO/quote-Escaping) pro
 * table to app/backups/cinehaus_<YYYYMMDD_HHMMSS>.sql and deletes older
 * files beyond --keep. For production additionally
 * check volume snapshots/external backup bind (doc GUIDE_Production).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/backup.php [--behalten=N]\n");
}

require __DIR__ . '/../../app/db.php';

$behalten = 14;
/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
foreach ($argv as $arg) {
    if (preg_match('/^--behalten=(\d+)$/', $arg, $m)) {
        $behalten = max(1, (int)$m[1]);
    }
}

$verzeichnis = __DIR__ . '/../../app/backups';
// Rev. P2 (DV-11): production stores dumps OUTSIDE the webroot.
// KINO_BACKUP_DIR (env/.env) overrides the standard directory; the
// Vhost-Deny fuer /backups/ (S-01) bleibt als zusaetzliche Schutzschicht.
$backupDirEnv = trim((string)(getenv('KINO_BACKUP_DIR') ?: ''));
if ($backupDirEnv !== '') {
    $verzeichnis = rtrim($backupDirEnv, '/');
}
if (!is_dir($verzeichnis) && !mkdir($verzeichnis, 0770, true) && !is_dir($verzeichnis)) {
    fwrite(STDERR, "Backup-Verzeichnis konnte nicht angelegt werden: $verzeichnis\n");
    exit(1);
}
// never make backup files servable via the web.
$ht = $verzeichnis . '/.htaccess';
if (!file_exists($ht)) {
    file_put_contents($ht, "Require all denied\n");
}

// Rev. 14: nativer PDO-Zugriff (Migrierung mysqli → PDO).
$pdo = pdo();
$zeitpunkt = date('Ymd_His');
$datei = $verzeichnis . '/cinehaus_' . $zeitpunkt . '.sql';

$out = fopen($datei, 'wb');
if ($out === false) {
    fwrite(STDERR, "Datei nicht schreibbar: $datei\n");
    exit(1);
}
fwrite($out, "-- CINEHAUS Backup " . date('d.m.Y H:i:s') . " (cli/backup.php)\n");
fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

$tabellen = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);
$anzahlTab = 0;
foreach ($tabellen as $zeile) {
    $tabelle = (string)$zeile[0];
    $anzahlTab++;

    $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '', $tabelle) . '`')
                     ->fetch(PDO::FETCH_NUM);
    fwrite($out, "-- Tabelle: $tabelle\n" . $create[1] . ";\n\n");
    fwrite($out, "TRUNCATE TABLE `$tabelle`;\n");

    $rowsStmt = $pdo->query('SELECT * FROM `' . str_replace('`', '', $tabelle) . '`');
    $zeilen = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($zeilen as $datzeile) {
        $werte = [];
        foreach ($datzeile as $wert) {
            if ($wert === null) {
                $werte[] = 'NULL';
                continue;
            }
            // Leave numeric values unchanged, escape the rest (PDO::quote).
            if (is_int($wert) || (is_string($wert) && ctype_digit($wert) && (float)$wert == (int)$wert && strlen((string)$wert) < 15)) {
                $werte[] = (string)$wert;
            } else {
                $werte[] = $pdo->quote((string)$wert);
            }
        }
        fwrite($out, "INSERT INTO `$tabelle` VALUES (" . implode(', ', $werte) . ");\n");
    }
    fwrite($out, "\n");
}

fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
fclose($out);

// Rotation: delete the oldest files beyond $keep.
$dateien = glob($verzeichnis . '/cinehaus_*.sql');
if ($dateien !== false) {
    sort($dateien);   // Zeitstempel im Namen → alphabetisch = chronologisch
    $ueberschuss = count($dateien) - $behalten;
    for ($i = 0; $i < $ueberschuss; $i++) {
        unlink($dateien[$i]);
    }
}

printf(
    "Backup fertig: %s (%d Tabellen, Rotation: %d behalten). Größe: %d KB\n",
    basename($datei),
    $anzahlTab,
    $behalten,
    (int)(filesize($datei) / 1024)
);
