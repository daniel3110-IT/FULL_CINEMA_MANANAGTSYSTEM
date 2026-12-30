<?php

/**
 * CLI: Mail-Outbox zustellen (Rev. 39, §5.1 / T-205).
 *
 * Aufruf:
 *   php dev_and_test/tes_seed/mail_queue.php [--batch=25] [--status]
 *
 * Cron-Beispiel (Host, jeden 5. Minuten):
 *   docker exec cinemagsys-web php cli/mail_queue.php --batch=25
 *
 * The outbox fills automatically when the mail simulator is off, SMTP
 * is not configured, or a transport fails – bookings never wait
 * for a mail server.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/mail_queue.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/mail.php';

$batch = 0;
/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
foreach ($argv as $arg) {
    if (preg_match('/^--batch=(\d+)$/', $arg, $m)) {
        $batch = (int)$m[1];
    }
    if ($arg === '--status') {
        $status = mail_outbox_status();
        printf(
            "MailOutbox: offen=%d gesendet=%d fehler=%d\n",
            $status['offen'],
            $status['gesendet'],
            $status['fehler']
        );
        exit(0);
    }
}

$ergebnis = mail_outbox_leeren($batch);
printf(
    "Mail-Outbox: versucht=%d gesendet=%d fehler=%d\n",
    $ergebnis['versucht'],
    $ergebnis['gesendet'],
    $ergebnis['fehler']
);
exit($ergebnis['fehler'] > 0 ? 1 : 0);
