<?php

/**
 * View: admin_mailbox_lifecycle (Rev. 122, F-114) — Stalwart lifecycle.
 * Variables: $mbAktiv, $mbMeldung, $mbAudit, $mbLogs.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Mailbox Lifecycle (Stalwart)') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Status</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Integration-Flag (<code>stalwart</code>)</th>
                <td><?= $mbAktiv ? '✅ aktiv' : '⛔ aus' ?></td></tr>
        </tbody>
    </table>
    <?php if (!$mbAktiv) : ?>
        <div class="ch-alert" role="status">Stalwart ist deaktiviert (Integration disabled) — Lifecycle gesperrt.</div>
    <?php endif; ?>
    <?php if ($mbMeldung !== '') : ?>
        <div class="ch-alert" role="status"><?= e($mbMeldung) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(seite('admin_mailbox_lifecycle')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="lifecycle_sync"
            <?= $mbAktiv ? '' : 'disabled' ?>>Lifecycle-Sync auslösen</button>
    </form>
    <p class="ch-text-muted">Mailboxen werden ausschließlich durch LDAP-Staff-Events gesteuert (create/disable).</p>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Audit-Log</h2>
    <?php if ($mbAudit === []) : ?>
        <p class="ch-text-muted">Keine Lifecycle-Ereignisse protokolliert.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Zeit</th><th>Aktion</th><th>Objekt</th><th>Detail</th></tr></thead>
            <tbody>
            <?php foreach ($mbAudit as $ev) : ?>
                <tr>
                    <td><?= e((string)$ev['created_at']) ?></td>
                    <td><?= e((string)$ev['action']) ?></td>
                    <td><?= e((string)($ev['object'] ?? '')) ?></td>
                    <td><?= e((string)($ev['detail'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Sync-Log (stalwart)</h2>
    <?php if ($mbLogs === []) : ?>
        <p class="ch-text-muted">Keine Sync-Einträge.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Zeit</th><th>Aktion</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($mbLogs as $r) : ?>
                <tr>
                    <td><?= e((string)$r['created_at']) ?></td>
                    <td><?= e((string)$r['action']) ?></td>
                    <td><?= e((string)$r['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
