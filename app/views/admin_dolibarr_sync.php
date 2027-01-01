<?php

/**
 * View: admin_dolibarr_sync (Rev. 122, F-110) — Dolibarr sync monitor.
 * Variables: $doliAktiv, $doliLetzter, $doliSummary, $doliRecent.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Dolibarr Sync Monitor') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Dolibarr-Anbindung</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Integration-Flag (<code>erp_dolibarr</code>)</th>
                <td><?= $doliAktiv ? '✅ aktiv' : '⛔ aus' ?></td></tr>
        </tbody>
    </table>
    <?php if (!$doliAktiv) : ?>
        <div class="ch-alert" role="status">
            Dolibarr ist deaktiviert (Integration disabled) — Resync ist gesperrt.
        </div>
    <?php endif; ?>
    <?php if ($doliLetzter !== null) : ?>
        <div class="ch-alert <?= $doliLetzter['ok'] ? 'ch-alert--success' : 'ch-alert--error' ?>" role="status">
            <?= $doliLetzter['ok'] ? 'Resync OK' : 'Fehler: ' . e((string)($doliLetzter['error'] ?? '')) ?>
        </div>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Sync-Status je Entität</h2>
    <?php if ($doliSummary === []) : ?>
        <p class="ch-text-muted">Noch keine Sync-Einträge vorhanden.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Entität</th><th>Gesamt</th><th>OK</th><th>Fehler</th><th>Letzter Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($doliSummary as $s) : ?>
                <tr>
                    <td><code><?= e($s['entity_type']) ?></code></td>
                    <td><?= (int)$s['total'] ?></td>
                    <td><?= (int)$s['ok'] ?></td>
                    <td><?= (int)$s['failed'] ?></td>
                    <td><?= e($s['last_status']) ?></td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_dolibarr_sync')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="entity" value="<?= e($s['entity_type']) ?>">
                            <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="resync"
                                <?= $doliAktiv ? '' : 'disabled' ?>>Resync</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <form method="post" action="<?= e(seite('admin_dolibarr_sync')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="entity" value="product">
        <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="resync"
            <?= $doliAktiv ? '' : 'disabled' ?>>Produkt/Stock-Resync starten</button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Letzte Sync-Ereignisse</h2>
    <?php if ($doliRecent === []) : ?>
        <p class="ch-text-muted">Noch keine Ereignisse.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>Zeit</th><th>Entität</th><th>Aktion</th><th>Status</th><th>Fehler</th></tr></thead>
                <tbody>
                <?php foreach ($doliRecent as $r) : ?>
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
