<?php

/**
 * E-Mail-Versand-Layer (Rev. 24) — dependency-frei, drei Modi:
 *
 *   php          PHP-internal mail() (standard MTA of the server)
 *   smtp         simple SMTP client (fsockopen; AUTH LOGIN; STARTTLS if possible)
 *                → works e.g. also against an existing SMTP server
 *   simulation   HTTP POST to the mail simulator (dev_and_test/simulations/mail/, /api/send)
 *
 * Settings come from the configuration table (Admin interface → System → Email);
 * password values NEVER in the DB – only the NAME of an env variable (mail_smtp_pass_env).
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';   // Rev. 39: mail_sim flag (§5.1)

/** Aktuelle E-Mail-Konfiguration als Array. */
function mail_einstellungen(): array
{
    $passEnv = trim(konfiguration('mail_smtp_pass_env', ''));
    return [
        // Rev. 122 (F-115): runtime toggle — the mail_sim flag forces the local
        // Mail Simulator; otherwise the configured mode (smtp/php/simulation) wins.
        'modus'          => integration_enabled('mail_sim')
            ? 'simulation'
            : konfiguration('mail_modus', 'simulation'),
        // Rev. 52 (B-07): Docker dev reaches the simulator only via the
        // Service-Namen im Integrationsnetz (localhost = Web-Container selbst).
        'sim_url'        => simulator_basis_url(
            (string)konfiguration('mail_sim_url', 'http://localhost:8184'),
            'cinehaus-sim-mail',
            8084,                       // SIM_MAIL_HTTP im Container
            'http://localhost:8184'     // Host-Port (simctl.sh -p 8184:8084)
        ),
        'smtp_host'      => trim(konfiguration('mail_smtp_host', '')),
        'smtp_port'      => (int)konfiguration('mail_smtp_port', '587'),
        'smtp_user'      => trim(konfiguration('mail_smtp_user', '')),
        'smtp_pass'      => $passEnv !== '' ? (string)getenv($passEnv) : '',
        'absender'       => konfiguration('mail_absender', 'noreply@cinehaus.example'),
        'absender_name'  => konfiguration('mail_absender_name', 'CINEHAUS Kinokasse'),
    ];
}

/** Build MIME addition for attachments (shared by php/smtp mode). */
function mail_mime_bauen(string $text, array $anlagen): array
{
    if ($anlagen === []) {
        return ['kopf_anhang' => '', 'body' => $text];
    }
    $grenze = 'cinehaus-' . bin2hex(random_bytes(8));
    $body = "--$grenze\r\n";
    foreach ($anlagen as $anhang) {
        $name  = basename((string)($anhang['name'] ?? 'anhang.bin'));
        $daten = (string)($anhang['daten'] ?? '');
        $body .= "Content-Type: application/pdf; name=\"$name\"\r\n"
            . "Content-Disposition: attachment; filename=\"$name\"\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($daten)) . "\r\n--$grenze\r\n";
    }
    return [
        'kopf_anhang' => "MIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$grenze\"\r\n",
        'body'        => $body,
    ];
}

/** Read SMTP response line by line to the end of a block. */
function smtp_zeile($sock): string
{
    $antwort = '';
    while (($zeile = fgets($sock, 1024)) !== false) {
        $antwort .= $zeile;
        // Multiline responses end with digit + space (not '-').
        if (strlen($zeile) >= 4 && $zeile[3] === ' ') {
            break;
        }
    }
    return $antwort;
}

/** Modus php: klassischer mail()-Aufruf. */
function mail_via_php(array $cfg, string $an, string $betreff, string $text, array $anlagen): bool
{
    $mime = mail_mime_bauen($text, $anlagen);
    $kopf  = "From: {$cfg['absender_name']} <{$cfg['absender']}>\r\n"
        . "Reply-To: {$cfg['absender']}\r\n"
        . $mime['kopf_anhang'];
    return (bool)mail($an, '=?UTF-8?B?' . base64_encode($betreff) . '?=', $mime['body'], $kopf);
}

/** Modus smtp: minimaler SMTP-Client (STARTTLS best effort, AUTH LOGIN). */
function mail_via_smtp(array $cfg, string $an, string $betreff, string $text, array $anlagen): array
{
    if ($cfg['smtp_host'] === '') {
        return ['ok' => false, 'detail' => 'SMTP-Host nicht konfiguriert (Admin-Interface → System → E-Mail).'];
    }
    $ssl   = $cfg['smtp_port'] === 465;
    $proto = $ssl ? 'ssl://' : '';
    $sock  = @stream_socket_client(
        $proto . $cfg['smtp_host'] . ':' . $cfg['smtp_port'],
        $errno,
        $errstr,
        8
    );
    if ($sock === false) {
        return ['ok' => false, 'detail' => "SMTP-Verbindung fehlgeschlagen: $errstr ($errno)"];
    }
    stream_set_timeout($sock, 8);
    smtp_zeile($sock);   // Begrüßung lesen
    $befehl = function (string $zeile) use ($sock): string {
        fwrite($sock, $zeile . "\r\n");
        return smtp_zeile($sock);
    };
    // Rev. P2 (B-11): strict response code check – previously 535/550 were ignored
    // and sending was wrongly reported as success.
    $smtp_ok = static fn(string $antwort, string $erwartet): bool
        => str_starts_with(trim($antwort), $erwartet);
    $abbruch = static function (string $grund) use ($sock): array {
        fclose($sock);
        return ['ok' => false, 'detail' => $grund];
    };
    $begruessung = $befehl('EHLO cinehaus.local');
    if (!$smtp_ok($begruessung, '250')) {
        return $abbruch('SMTP-Begruessung fehlgeschlagen: ' . trim($begruessung));
    }
    if (!$ssl) {
        $starttls = $befehl('STARTTLS');
        if ($smtp_ok($starttls, '220') && function_exists('stream_socket_enable_crypto')) {
            $verschluesselt = @stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($verschluesselt) {
                $befehl('EHLO cinehaus.local');
            }
        }
    }
    if ($cfg['smtp_user'] !== '' && $cfg['smtp_pass'] !== '') {
        $authResp = $befehl('AUTH LOGIN');
        if (!$smtp_ok($authResp, '334')) {
            return $abbruch('SMTP AUTH LOGIN abgelehnt: ' . trim($authResp));
        }
        $userResp = $befehl(base64_encode($cfg['smtp_user']));
        if (!$smtp_ok($userResp, '334')) {
            return $abbruch('SMTP Benutzername abgelehnt: ' . trim($userResp));
        }
        $passResp = $befehl(base64_encode($cfg['smtp_pass']));
        if (!$smtp_ok($passResp, '235')) {
            return $abbruch('SMTP Passwort abgelehnt: ' . trim($passResp));
        }
    }
    $mailResp = $befehl("MAIL FROM:<{$cfg['absender']}>");
    if (!$smtp_ok($mailResp, '250')) {
        return $abbruch('SMTP MAIL FROM abgelehnt: ' . trim($mailResp));
    }
    $rcptResp = $befehl("RCPT TO:<$an>");
    if (!$smtp_ok($rcptResp, '250')) {
        return $abbruch('SMTP RCPT TO abgelehnt: ' . trim($rcptResp));
    }
    $dataResp = $befehl('DATA');
    if (!$smtp_ok($dataResp, '354')) {
        return $abbruch('SMTP DATA abgelehnt: ' . trim($dataResp));
    }

    $mime = mail_mime_bauen($text, $anlagen);
    $kopf  = "From: {$cfg['absender_name']} <{$cfg['absender']}>\r\n"
        . "To: <$an>\r\n"
        . 'Subject: =?UTF-8?B?' . base64_encode($betreff) . "?=\r\n"
        . $mime['kopf_anhang'] . "\r\n";
    fwrite($sock, $kopf . $mime['body'] . "\r\n.\r\n");
    $ende = smtp_zeile($sock);
    $befehl('QUIT');
    fclose($sock);
    $ok = $smtp_ok($ende, '250');
    return ['ok' => $ok, 'detail' => $ok ? 'SMTP acceptiert' : 'SMTP-Ablehnung: ' . trim($ende)];
}

/** Mode simulation: HTTP POST to the mail simulator. */
function mail_via_simulation(array $cfg, string $an, string $betreff, string $text, array $anlagen): array
{
    $payload = ['an' => $an, 'von' => $cfg['absender'], 'betreff' => $betreff, 'text' => $text];
    if ($anlagen !== []) {
        // Rev. 52 (B-10): transfer ALL attachments. Previously only $anlagen[0]
        // sent – the invoice PDF was lost in simulation mode.
        $payload['anlagen'] = array_map(
            static fn(array $a): array => [
                'name' => (string)($a['name'] ?? 'anhang.pdf'),
                'b64'  => base64_encode((string)($a['daten'] ?? '')),
            ],
            $anlagen
        );
        // Rueckwaertskompatibel fuer aeltere Simulator-Versionen (erster Anhang).
        $payload['anlage_name'] = (string)($anlagen[0]['name'] ?? 'anhang.pdf');
        $payload['anlage_b64']  = base64_encode((string)($anlagen[0]['daten'] ?? ''));
    }
    $antwort = zahlung_http_post($cfg['sim_url'] . '/api/send', $payload);
    if ($antwort === null) {
        return ['ok' => false, 'detail' => 'Mail-Simulator nicht erreichbar (' . $cfg['sim_url'] . ').'];
    }
    return ['ok' => (bool)($antwort['status'] ?? false), 'detail' => json_encode($antwort, JSON_UNESCAPED_UNICODE)];
}


/** Phase II S1-012: second layer (outbox + transport + mail_versenden). */
require_once __DIR__ . '/mail_transport.php';
