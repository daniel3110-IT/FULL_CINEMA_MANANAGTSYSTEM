<?php

/**
 * Partial: my_account — Time Tracking tab (Rev. 89).
 * Variables: $zeitOffen (open entry or null), $zeitSumme
 * (heute_stunden / monat_stunden) from controllers/my_account.php.
 */

declare(strict_types=1);
?>
<section class="ch-card ch-mb" aria-labelledby="ess-zeit-title">
    <h2 class="ch-card__title" id="ess-zeit-title">
        <?= e(__t('Zeiterfassung', 'Time tracking')) ?>
    </h2>
    <div class="ess-grid">
        <div class="ess-stat">
            <span><?= e(__t('Heute', 'Today')) ?></span>
            <span class="ess-stat__wert"><?= e(number_format((float)($zeitSumme['heute_stunden'] ?? 0), 2, ',', '.')) ?> h</span>
        </div>
        <div class="ess-stat">
            <span><?= e(__t('Dieser Monat', 'This month')) ?></span>
            <span class="ess-stat__wert"><?= e(number_format((float)($zeitSumme['monat_stunden'] ?? 0), 2, ',', '.')) ?> h</span>
        </div>
        <div class="ess-stat">
            <span><?= e(__t('Status', 'Status')) ?></span>
            <span class="ess-stat__wert">
                <?= $zeitOffen !== null
                    ? e(__t('Eingestempelt', 'Clocked in'))
                    : e(__t('Nicht eingestempelt', 'Not clocked in')) ?>
            </span>
        </div>
    </div>

    <form method="post" action="<?= e(seite('my_account') . '&tab=time_tracking') ?>" class="ch-stack-inline">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if ($zeitOffen === null) : ?>
            <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="zeit_einstempeln">
                <?= e(__t('Einstempeln', 'Clock in')) ?>
            </button>
        <?php else : ?>
            <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="zeit_ausstempeln">
                <?= e(__t('Ausstempeln', 'Clock out')) ?>
            </button>
            <button class="ch-btn" type="submit" name="aktion" value="pause_start">
                <?= e(__t('Pause starten', 'Start break')) ?>
            </button>
            <button class="ch-btn" type="submit" name="aktion" value="pause_ende">
                <?= e(__t('Pause beenden', 'End break')) ?>
            </button>
        <?php endif; ?>
    </form>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'Die Zeiten werden in der MitarbeiterZeiterfassung protokolliert und '
            . 'fließen in die Dolibarr-Personalauswertung ein.',
            'Entries are recorded in MitarbeiterZeiterfassung and feed into the '
            . 'Dolibarr HR reporting.'
        )) ?>
    </small></p>
</section>
