<?php

/**
 * View: admin_fanshop_mirror (Rev. 122, F-111) — fan-shop order mirror.
 * Variables: $fsAktiv, $fsMeldung, $fsOrders, $fsKeys.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Fanshop Order Mirror (Dolibarr)') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Status</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Integration-Flag (<code>erp_dolibarr</code>)</th>
                <td><?= $fsAktiv ? '✅ aktiv' : '⛔ aus' ?></td></tr>
            <tr><th>Idempotenz-Schlüssel (dolibarr)</th><td><?= count($fsKeys) ?></td></tr>
        </tbody>
    </table>
    <?php if (!$fsAktiv) : ?>
        <div class="ch-alert" role="status">Dolibarr ist deaktiviert (Integration disabled) — Mirror gesperrt.</div>
    <?php endif; ?>
    <?php if ($fsMeldung !== '') : ?>
        <div class="ch-alert" role="status"><?= e($fsMeldung) ?></div>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Fanshop-Bestellungen (neueste zuerst)</h2>
    <?php if ($fsOrders === []) : ?>
        <p class="ch-text-muted">Keine Bestellungen vorhanden.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>Nr.</th><th>Nummer</th><th>Status</th><th>Summe</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($fsOrders as $o) : ?>
                    <tr>
                        <td><?= (int)$o['order_id'] ?></td>
                        <td><code><?= e((string)$o['order_number']) ?></code></td>
                        <td><?= e((string)$o['status']) ?></td>
                        <td><?= e((string)$o['total']) ?></td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_fanshop_mirror')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="mirror"
                                    <?= $fsAktiv ? '' : 'disabled' ?>>Mirror</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Idempotenz-Schlüssel</h2>
    <?php if ($fsKeys === []) : ?>
        <p class="ch-text-muted">Noch keine Schlüssel.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Quelle</th><th>ID</th><th>remote_id</th><th>Erstellt</th></tr></thead>
            <tbody>
            <?php foreach ($fsKeys as $k) : ?>
                <tr>
                    <td><code><?= e((string)$k['source_type']) ?></code></td>
                    <td><?= e((string)$k['source_id']) ?></td>
                    <td><?= e((string)($k['remote_id'] ?? '—')) ?></td>
                    <td><?= e((string)$k['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
