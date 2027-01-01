<?php

/**
 * Rev. 108: Controller admin_email_campaigns — newsletter builder.
 * RBAC: marketing.manage. Output: views/admin_email_campaigns.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_ads_lib.php';

$erfolg = [];
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if (($_POST['aktion'] ?? '') === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            $fehler[] = __t('Name erforderlich.', 'Name required.');
        } else {
            try {
                pdo()->prepare(
                    'INSERT INTO email_campaigns (name, subject_line, body_template, recipient_filter, scheduled_at, status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    mb_substr($name, 0, 120),
                    mb_substr((string)($_POST['subject_line'] ?? ''), 0, 200),
                    (string)($_POST['body_template'] ?? ''),
                    json_encode(['segment' => (string)($_POST['segment'] ?? 'all')]),
                    ($_POST['scheduled_at'] ?? '') ?: null,
                    'draft',
                ]);
                if (function_exists('audit')) {
                    audit('email_campaign_create', 'email_campaigns', 'name=' . $name);
                }
                // Rev. 124: return to the hub tab when embedded, else the standalone page.
                umleitung(!empty($GLOBALS['mkt_hub_tab'])
                    ? seite('admin_marketing', ['tab' => (string)$GLOBALS['mkt_hub_tab'], 'created' => 1])
                    : seite('admin_email_campaigns') . '&created=1');
            } catch (Throwable $e) {
                $fehler[] = $e->getMessage();
            }
        }
    }
}

if (isset($_GET['created'])) {
    $erfolg[] = __t('E-Mail-Kampagne erstellt.', 'Email campaign created.');
}

$emails = [];
try {
    $emails = pdo()->query('SELECT * FROM email_campaigns ORDER BY email_id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $emails = [];
}
$renderView = true;
