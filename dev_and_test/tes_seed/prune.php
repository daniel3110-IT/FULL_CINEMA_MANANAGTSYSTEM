<?php

/**
 * CLI: Daten-Retention / Prune (Rev. 45, G9-05 / C-05).
 *
 * Aufruf:
 *   php dev_and_test/tes_seed/prune.php [--dry-run] [--kilog=90] [--api=30] [--login=30] [--chat=30]
 *
 * Deletes old operational/log data (GDPR + FinOps):
 *   KiLog          KI-Aufrufprotokoll        Standard 90 Tage
 *   ApiZugriff     REST-API-Zugriffslog      Standard 30 Tage
 *   LoginVersuch   Login-Fehlversuche        Standard 30 Tage
 *   ChatNachricht  Chatverlauf               Standard 30 Tage
 *
 * Defaults are overridable via the Konfiguration table:
 *   retention_kilog_tage, retention_api_tage, retention_login_tage, retention_chat_tage
 *
 * Cron example (host, daily 03:30):
 *   docker exec cinemagsys-web php cli/prune.php
 *
 * Exit: 0 = OK, 1 = Fehler.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/prune.php\n");
}

require __DIR__ . '/../../app/db.php';

// --- Default values (days), overridable via configuration -----------------
$tage = ['kilog' => 90, 'api' => 30, 'login' => 30, 'chat' => 30, 'idem' => 1];
$map  = [
    'retention_kilog_tage' => 'kilog',
    'retention_api_tage'   => 'api',
    'retention_login_tage' => 'login',
    'retention_chat_tage'  => 'chat',
    'retention_idem_tage'  => 'idem',
];
try {
    $stmt = pdo()->query(
        "SELECT key_name, value FROM configurations
          WHERE key_name IN ('retention_kilog_tage','retention_api_tage',
                              'retention_login_tage','retention_chat_tage',
                              'retention_idem_tage')"
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
        $n = (int)$z['value'];
        if ($n > 0 && isset($map[$z['key_name']])) {
            $tage[$map[$z['key_name']]] = $n;
        }
    }
} catch (Throwable) {
    // Configuration not readable → keep defaults.
}

$dryRun = false;
/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
        continue;
    }
    if ($arg === '--help' || $arg === '-h') {
        echo "Aufruf: php cli/prune.php [--dry-run] [--kilog=90] [--api=30] [--login=30] [--chat=30]\n";
        exit(0);
    }
    if (preg_match('/^--(kilog|api|login|chat|idem)=(\d+)$/', $arg, $m)) {
        $tage[$m[1]] = (int)$m[2];
    }
}

// Table => [time column, day key, label]
$ziele = [
    'ai_logs'         => ['created_at',     'kilog', 'KI-Aufrufprotokoll'],
    'api_access_logs'    => ['created_at',     'api',   'REST-API-Zugriffslog'],
    'login_attempts'  => ['created_at',     'login', 'Login-Fehlversuche'],
    'chat_messages' => ['created_at', 'chat',  'Chatverlauf'],
    'api_idempotency' => ['created_at', 'idem',  'Idempotency-Keys'],
];

$fehler = 0;
foreach ($ziele as $tabelle => [$spalte, $schluessel, $label]) {
    $t = $tage[$schluessel];
    try {
        if ($dryRun) {
            $stmt = pdo()->prepare(
                "SELECT COUNT(*) FROM `$tabelle` WHERE `$spalte` < (NOW() - INTERVAL ? DAY)"
            );
            $stmt->execute([$t]);
            printf(
                "[dry-run] %-14s %-22s älter als %d Tage: %d Zeilen\n",
                $tabelle,
                $label,
                $t,
                (int)$stmt->fetchColumn()
            );
        } else {
            $stmt = pdo()->prepare(
                "DELETE FROM `$tabelle` WHERE `$spalte` < (NOW() - INTERVAL ? DAY)"
            );
            $stmt->execute([$t]);
            printf(
                "%-14s %-22s älter als %d Tage gelöscht: %d Zeilen\n",
                $tabelle,
                $label,
                $t,
                $stmt->rowCount()
            );
        }
    } catch (Throwable $e) {
        $fehler++;
        fwrite(STDERR, sprintf("FEHLER %s: %s\n", $tabelle, $e->getMessage()));
    }
}

echo $dryRun ? "Dry-Run beendet (nichts gelöscht).\n" : "Prune beendet.\n";
exit($fehler > 0 ? 1 : 0);
