<?php

/** Phase II S1-012: mail transport + outbox layer (split from mail.php). */

declare(strict_types=1);

/**
 * Rev. 39 (§5.1, T-205): write mail into the outbox (no network call).
 *
 * @param array<int, array{name:string, daten:string}> $anlagen
 */
function mail_in_outbox(string $an, string $betreff, string $text, array $anlagen = []): bool
{
    try {
        $anlagenJson = null;
        if ($anlagen !== []) {
            $paket = [];
            foreach ($anlagen as $anhang) {
                $paket[] = [
                    'name'      => (string)($anhang['name'] ?? 'anhang.bin'),
                    'daten_b64' => base64_encode((string)($anhang['daten'] ?? '')),
                ];
            }
            $anlagenJson = json_encode($paket, JSON_UNESCAPED_UNICODE);
        }
        $stmt = pdo()->prepare(
            "INSERT INTO mail_outbox (recipient, subject, text, attachments_json, status)
             VALUES (?, ?, ?, ?, 'offen')"
        );
        $stmt->execute([$an, mb_substr($betreff, 0, 200), $text, $anlagenJson]);
        return true;
    } catch (Throwable $t) {
        // Outbox must never break the booking – only to server log.
        error_log('[mail] Outbox-Insert fehlgeschlagen: ' . $t->getMessage());
        return false;
    }
}

/** Outbox counter for admin/status displays. @return array<string,int> */
function mail_outbox_status(): array
{
    $status = ['offen' => 0, 'gesendet' => 0, 'fehler' => 0];
    try {
        $res = pdo()->query('SELECT status, COUNT(*) AS n FROM mail_outbox GROUP BY status');
        foreach ($res->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            $status[(string)$zeile['status']] = (int)$zeile['n'];
        }
    } catch (Throwable) {
        // Table missing (older DB) → return zeros.
    }
    return $status;
}

/**
 * Direct transport without queue logic (by mail_versenden() and
 * mail_outbox_leeren() genutzt).
 *
 * @param array<int, array{name:string, daten:string}> $anlagen
 * @return array{ok:bool,detail:string}
 */
function mail_transport(array $cfg, string $an, string $betreff, string $text, array $anlagen): array
{
    return match ($cfg['modus']) {
        'php'  => ['ok' => mail_via_php($cfg, $an, $betreff, $text, $anlagen),
                   'detail' => 'Modus php/mail()'],
        'smtp' => mail_via_smtp($cfg, $an, $betreff, $text, $anlagen),
        default => mail_via_simulation($cfg, $an, $betreff, $text, $anlagen),
    };
}

/**
 * deliver outbox (cron/GUI). Uses the configured transport – except
 * 'queue' (then 'smtp' with configured host is used, otherwise 'simulation').
 *
 * @return array{versucht:int,gesendet:int,fehler:int}
 */
function mail_outbox_leeren(int $batch = 0): array
{
    $ergebnis = ['versucht' => 0, 'gesendet' => 0, 'fehler' => 0];
    if ($batch <= 0) {
        $batch = (int)konfiguration('mail_outbox_batch', '25');
    }
    $batch = max(1, min(200, $batch));
    $maxVersuche = max(1, (int)konfiguration('mail_outbox_max_versuche', '5'));

    $cfg = mail_einstellungen();
    if ($cfg['modus'] === 'queue') {
        $cfg['modus'] = $cfg['smtp_host'] !== '' ? 'smtp' : 'simulation';
    }

    try {
        $stmt = pdo()->prepare(
            "SELECT id, recipient, subject, text, attachments_json
             FROM mail_outbox WHERE status = 'offen' ORDER BY id LIMIT " . $batch
        );
        $stmt->execute();
        $zeilen = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $t) {
        error_log('[mail] Outbox nicht lesbar: ' . $t->getMessage());
        return $ergebnis;
    }

    foreach ($zeilen as $zeile) {
        $ergebnis['versucht']++;
        $anlagen = [];
        if ((string)($zeile['attachments_json'] ?? '') !== '') {
            foreach ((array)json_decode((string)$zeile['attachments_json'], true) as $a) {
                $anlagen[] = [
                    'name'  => (string)($a['name'] ?? 'anhang.bin'),
                    'daten' => base64_decode((string)($a['daten_b64'] ?? ''), true) ?: '',
                ];
            }
        }
        $r = mail_transport(
            $cfg,
            (string)$zeile['recipient'],
            (string)$zeile['subject'],
            (string)$zeile['text'],
            $anlagen
        );
        try {
            if ($r['ok']) {
                $up = pdo()->prepare(
                    "UPDATE mail_outbox SET status='gesendet', sent_at=NOW(),
                     attempts=attempts+1, last_error=NULL WHERE id=?"
                );
                $up->execute([(int)$zeile['id']]);
                $ergebnis['gesendet']++;
            } else {
                $up = pdo()->prepare(
                    "UPDATE mail_outbox SET attempts=attempts+1, last_error=?,
                     status=IF(attempts+1 >= ?, 'fehler', 'offen') WHERE id=?"
                );
                $up->execute([mb_substr($r['detail'], 0, 250), $maxVersuche, (int)$zeile['id']]);
                $ergebnis['fehler']++;
            }
        } catch (Throwable $t) {
            error_log('[mail] Outbox-Update fehlgeschlagen: ' . $t->getMessage());
        }
    }
    return $ergebnis;
}

/**
 * Central send function — never throws, always returns ['ok'=>bool,'detail'=>string].
 *
 * Rev. 39 (§5.1): core-only and chaos scenarios (S5) NEVER block:
 *   1) Modus 'queue'                 → Outbox
 *   2) Modus 'simulation' + Flag AUS → Outbox (kein HTTP-Versuch)
 *   3) transport error               → outbox (mail is not lost)
 *
 * @param array<int, array{name:string, daten:string}> $anlagen
 */
function mail_versenden(string $an, string $betreff, string $text, array $anlagen = []): array
{
    try {
        if (filter_var($an, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'detail' => 'Ungültige Empfängeradresse'];
        }
        $cfg = mail_einstellungen();

        if ($cfg['modus'] === 'queue') {
            $ok = mail_in_outbox($an, $betreff, $text, $anlagen);
            return ['ok' => $ok, 'detail' => $ok ? 'In MailOutbox gepuffert (Modus queue).'
                                                 : 'Outbox nicht beschreibbar.'];
        }
        if ($cfg['modus'] === 'simulation' && !integration_enabled('mail_sim')) {
            $ok = mail_in_outbox($an, $betreff, $text, $anlagen);
            return ['ok' => $ok, 'detail' => $ok
                ? 'Mail-Simulator ist aus – Mail in Outbox gepuffert.'
                : 'Mail-Simulator aus und Outbox nicht beschreibbar.'];
        }

        $r = mail_transport($cfg, $an, $betreff, $text, $anlagen);
        if (!$r['ok']) {
            $ok = mail_in_outbox($an, $betreff, $text, $anlagen);
            if ($ok) {
                return ['ok' => true, 'detail' => 'Transport fehlgeschlagen → Outbox: ' . $r['detail']];
            }
        }
        return $r;
    } catch (Throwable $t) {
        return ['ok' => false, 'detail' => 'Versandsfehler: ' . $t->getMessage()];
    }
}
