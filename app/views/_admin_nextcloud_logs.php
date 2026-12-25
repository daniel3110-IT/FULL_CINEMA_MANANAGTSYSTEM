<?php

/**
 * Partial: Admin-Interface → Externe Services → Service-Protokolle (Rev. 81, extracted
 * from admin_nextcloud.php to keep the host view near the 350-line cap).
 * Variables: $serviceLogs (last 20 integration audit rows).
 */

declare(strict_types=1);
?>
<details class="ch-card ch-mb" id="svc-protokolle">
    <summary class="ch-card__title"><?= e(__t(
        'Service-Protokolle & Verbindungsstatus',
        'Service logs & connection status'
    )) ?> (<?= count($serviceLogs ?? []) ?>)</summary>
    <?php if (empty($serviceLogs)) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Noch keine Service-Ereignisse protokolliert.',
            'No service events logged yet.'
        )) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Zeit', 'Time')) ?></th>
                    <th><?= e(__t('Aktion', 'Action')) ?></th>
                    <th><?= e(__t('Objekt', 'Object')) ?></th>
                    <th><?= e(__t('Detail', 'Detail')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($serviceLogs as $sl) : ?>
                    <tr>
                        <td><?= e((string)$sl['created_at']) ?></td>
                        <td><code><?= e((string)$sl['action']) ?></code></td>
                        <td><?= e((string)($sl['object'] ?? '–')) ?></td>
                        <td><small><?= e((string)($sl['detail'] ?? '')) ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>
