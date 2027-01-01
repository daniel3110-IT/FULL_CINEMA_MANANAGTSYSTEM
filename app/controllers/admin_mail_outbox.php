<?php

/**
 * Controller: admin_mail_outbox (Rev. 122, F-116) — mail outbox inspector:
 * list mail_outbox rows, inspect failure reasons, trigger manual resend.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/mail.php';   // mail_einstellungen + mail_transport + mail_outbox_status

$outboxFilter = (string)($_GET['status'] ?? '');
$outboxFilter = in_array($outboxFilter, ['offen', 'gesendet', 'fehler'], true) ? $outboxFilter : '';
$outboxRows   = [];
$outboxMeldung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'resend') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = pdo()->prepare(
                'SELECT id, recipient, subject, text, attachments_json, attempts
                   FROM mail_outbox WHERE id = ?'
            );
            $stmt->execute([$id]);
            $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($zeile)) {
                $outboxMeldung = 'Outbox-Eintrag nicht gefunden.';
            } else {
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
                    mail_einstellungen(),
                    (string)$zeile['recipient'],
                    (string)$zeile['subject'],
                    (string)$zeile['text'],
                    $anlagen
                );
                $maxVersuche = max(1, (int)konfiguration('mail_outbox_max_versuche', '5'));
                if ($r['ok']) {
                    $up = pdo()->prepare(
                        "UPDATE mail_outbox SET status='gesendet', sent_at=NOW(),
                         attempts=attempts+1, last_error=NULL WHERE id=?"
                    );
                    $up->execute([$id]);
                    $outboxMeldung = 'Resend OK — Mail wurde versendet.';
                } else {
                    $up = pdo()->prepare(
                        "UPDATE mail_outbox SET attempts=attempts+1, last_error=?,
                         status=IF(attempts+1 >= ?, 'fehler', 'offen') WHERE id=?"
                    );
                    $up->execute([mb_substr((string)$r['detail'], 0, 250), $maxVersuche, $id]);
                    $outboxMeldung = 'Resend fehlgeschlagen: ' . (string)$r['detail'];
                }
                audit('mail_resend', 'mail_outbox', 'id=' . $id . ' ok=' . ($r['ok'] ? '1' : '0'));
            }
        } catch (Throwable $t) {
            $outboxMeldung = 'Resend-Fehler: ' . $t->getMessage();
        }
    }
}

try {
    $sql = 'SELECT id, recipient, subject, status, attempts, last_error, created_at, sent_at
              FROM mail_outbox';
    $params = [];
    if ($outboxFilter !== '') {
        $sql .= ' WHERE status = ?';
        $params[] = $outboxFilter;
    }
    $sql .= ' ORDER BY id DESC LIMIT 100';
    $stmt = pdo()->prepare($sql);
    $stmt->execute($params);
    $outboxRows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $outboxRows = [];
}

$outboxStatus = mail_outbox_status();
$renderView   = true;
