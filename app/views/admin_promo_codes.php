<?php

/**
 * Rev. 108: View admin_promo_codes — promo code list + create form.
 * @var array<int,array<string,mixed>> $codes
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Promo-Codes', 'Promo Codes')) . '</h1>';
}
$types = ['discount_pct', 'discount_fixed', 'combo_deal', 'free_item', 'event_pass'];
?>
<div class="ch-container ch-stack">
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Neuer Promo-Code', 'New promo code')) ?></h2>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?><input type="hidden" name="aktion" value="create">
            <label><?= e(__t('Code (leer = automatisch)', 'Code (empty = auto)')) ?>
                <input class="ch-input" type="text" name="code" placeholder="CH-MKT-XXXXXXXX" maxlength="32"></label>
            <label><?= e(__t('Typ', 'Type')) ?>
                <select class="ch-input" name="type">
                    <?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?>
                </select></label>
            <label><?= e(__t('Wert', 'Value')) ?> <input class="ch-input" type="number" name="value" step="0.01" value="10"></label>
            <label><?= e(__t('Nutzungslimit', 'Usage limit')) ?> <input class="ch-input" type="number" name="usage_limit"></label>
            <label><?= e(__t('Gültig ab', 'Valid from')) ?> <input class="ch-input" type="date" name="valid_from"></label>
            <label><?= e(__t('Gültig bis', 'Valid until')) ?> <input class="ch-input" type="date" name="valid_until"></label>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        </form>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Codes', 'Codes')) ?></h2>
        <?php if ($codes === []): ?><p><?= e(__t('Keine Codes.', 'No codes.')) ?></p><?php else: ?>
            <table class="ch-table">
                <thead><tr><th><?= e(__t('Code', 'Code')) ?></th><th><?= e(__t('Typ', 'Type')) ?></th><th><?= e(__t('Wert', 'Value')) ?></th>
                    <th><?= e(__t('Nutzung', 'Usage')) ?></th><th><?= e(__t('Gültig bis', 'Valid until')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($codes as $c): ?>
                    <tr><td><code><?= e((string)$c['code']) ?></code></td><td><?= e((string)$c['type']) ?></td>
                        <td><?= e((string)($c['value'] ?? '-')) ?></td>
                        <td><?= (int)$c['usage_count'] ?>/<?= $c['usage_limit'] === null ? '&infin;' : (int)$c['usage_limit'] ?></td>
                        <td><?= e((string)($c['valid_until'] ?? '-')) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
