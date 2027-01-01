<?php

/**
 * Controller: admin_mail_templates (Rev. 122, F-115) — transactional mail
 * templates (order, ticket, cancellation) + runtime toggle between real SMTP
 * and local Mail Simulator (mail_sim flag).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/mail_template_engine.php';

$emailTemplates = [];
try {
    $stmt = pdo()->query(
        "SELECT id, template_key, locale, name, subject, body_html
           FROM document_templates WHERE kind = 'email'
          ORDER BY template_key, locale"
    );
    $emailTemplates = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $emailTemplates = [];
}

$mailSimAktiv = integration_enabled('mail_sim');
$mailModus    = (string)konfiguration('mail_modus', 'simulation');
$mailEffektiv = mail_effektiver_modus();
$mailMeldung  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'set_modus') {
        $neu = (string)($_POST['mail_modus'] ?? 'simulation') === 'smtp' ? 'smtp' : 'simulation';
        $stmt = pdo()->prepare(
            'INSERT INTO configurations (key_name, value, description) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value)'
        );
        $stmt->execute(['mail_modus', $neu, 'Rev. 122 (F-115): SMTP vs. Mail-Simulator (runtime)']);
        audit('mail_modus_gesetzt', 'configurations', 'modus=' . $neu);
        umleitung(seite('admin_mail_templates') . '&gespeichert=1');
    } elseif ($aktion === 'template_save') {
        $id      = (int)($_POST['template_id'] ?? 0);
        $subject = mb_substr(trim((string)($_POST['subject'] ?? '')), 0, 200);
        $body    = (string)($_POST['body_html'] ?? '');
        $stmt = pdo()->prepare(
            "UPDATE document_templates SET subject = ?, body_html = ?
              WHERE id = ? AND kind = 'email'"
        );
        $stmt->execute([$subject, $body, $id]);
        audit('mail_template_saved', 'document_templates', 'id=' . $id);
        umleitung(seite('admin_mail_templates') . '&gespeichert=1');
    }
}

$gespeichert = isset($_GET['gespeichert']);
$renderView  = true;
