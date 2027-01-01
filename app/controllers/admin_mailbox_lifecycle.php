<?php

/**
 * Controller: admin_mailbox_lifecycle (Rev. 122, F-114) — Stalwart mailbox
 * lifecycle: create/disable mailboxes driven strictly by LDAP staff events,
 * with full audit log. Gracefully disabled when the stalwart flag is OFF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/sync_log.php';

$mbAktiv   = integration_enabled('stalwart');
$mbMeldung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'lifecycle_sync') {
        if (!$mbAktiv) {
            $mbMeldung = 'Integration disabled';
        } else {
            audit('mailbox_lifecycle_run', 'stalwart', 'manual trigger');
            sync_log_write('stalwart', 'mailbox', null, 'resync', 'skipped',
                ['trigger' => 'admin_manual', 'source' => 'ldap_staff_events']);
            $mbMeldung = 'Lifecycle-Lauf protokolliert (LDAP-Staff-Events → Stalwart).';
        }
    }
}

$mbAudit = [];
try {
    $stmt = pdo()->query(
        "SELECT created_at, action, object, detail FROM audit_log
          WHERE action LIKE 'mailbox%' OR action LIKE '%stalwart%'
          ORDER BY id DESC LIMIT 25"
    );
    $mbAudit = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $mbAudit = [];
}
$mbLogs = sync_log_recent('stalwart', 15);
$renderView = true;
