<?php

/**
 * View: admin_invoiceninja_sync (Rev. 122, F-112) — Invoice Ninja sync monitor.
 * Variables: $invAktiv, $invLetzter, $invSummary, $invRecent.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Invoice Ninja Sync Monitor') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Invoice Ninja-Anbindung</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Integration-Flag (<code>erp_invoiceninja</code>)</th>
                <td><?= $invAktiv ? '✅ aktiv' : '⛔ aus' ?></td></tr>
        </tbody>
    </table>
    <?php if (!$invAktiv) : ?>
        <div class="ch-alert" role="status">
            Invoice Ninja ist deaktiviert (Integration disabled) — Retry ist gesperrt.
        </div>
    <?php endif; ?>
    <?php if ($invLetzter !== null) : ?>
        <div class="ch-alert <?= $invLetzter['ok'] ? 'ch-alert--success' : 'ch-alert--error' ?>" role="status">
            <?= $invLetzter['ok'] ? 'Retry OK' : 'Fehler: ' . e((string)($invLetzter['error'] ?? '')) ?>
        </div>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Client-/Rechnungs-Sync</h2>
    <?php if ($invSummary === []) : ?>
        <p class="ch-text-muted">Noch keine Sync-Einträge vorhanden.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Entität</th><th>Gesamt</th><th>OK</th><th>Fehler</th><th>Letzter Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($invSummary as $s) : ?>
                <tr>
                    <td><code><?= e($s['entity_type']) ?></code></td>
                    <td><?= (int)$s['total'] ?></td>
                    <td><?= (int)$s['ok'] ?></td>
                    <td><?= (int)$s['failed'] ?></td>
                    <td><?= e($s['last_status']) ?></td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_invoiceninja_sync')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="entity" value="<?= e($s['entity_type']) ?>">
                            <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="retry"
                                <?= $invAktiv ? '' : 'disabled' ?>>Retry</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <form method="post" action="<?= e(seite('admin_invoiceninja_sync')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="entity" value="invoice">
        <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="retry"
            <?= $invAktiv ? '' : 'disabled' ?>>Rechnungs-Retry starten</button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Fehlerprotokoll (letzte Ereignisse)</h2>
    <?php if ($invRecent === []) : ?>
        <p class="ch-text-muted">Noch keine Ereignisse.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>Zeit</th><th>Entität</th><th>Aktion</th><th>Status</th><th>Fehler</th></tr></thead>
                <tbody>
                <?php foreach ($invRecent as $r) : ?>
                    <tr>
                        <td><?= e((string)$r['created_at']) ?></td>
                        <td><code><?= e((string)$r['entity_type']) ?></code></td>
                        <td><?= e((string)$r['action']) ?></td>
                        <td><?= e((string)$r['status']) ?></td>
                        <td><?= e((string)($r['error_message'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
