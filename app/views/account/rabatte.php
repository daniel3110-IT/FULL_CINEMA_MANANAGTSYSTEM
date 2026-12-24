<?php // ===== Rev. 80: Mitarbeiterrabatte (Mitarbeiter & Admins only) ===== ?>
<section class="ch-card ch-mb" aria-labelledby="rabatte-titel">
    <h2 class="ch-card__title" id="rabatte-titel"><?= icon('star') ?> <?= e(__t(
        'Mitarbeiterrabatte',
        'Staff discounts'
    )) ?></h2>
    <div class="ch-grid--kpi ch-mb">
        <div class="ch-kpi">
            <span class="ch-kpi__wert"><?= (int)$mitarbeiterRabattProzent ?> %</span>
            <span class="ch-kpi__marke"><?= e(__t('Mitarbeiterrabatt', 'Staff discount')) ?></span>
        </div>
        <div class="ch-kpi">
            <span class="ch-kpi__wert"><?= e($b['Rolle'] === 'mgmt'
                ? __t('Admin', 'Admin') : __t('Mitarbeiter', 'Staff')) ?></span>
            <span class="ch-kpi__marke"><?= e(__t('Berechtigung', 'Eligibility')) ?></span>
        </div>
        <?php if ($mitarbeiterNummer !== '') : ?>
            <div class="ch-kpi">
                <span class="ch-kpi__wert"><?= e($mitarbeiterNummer) ?></span>
                <span class="ch-kpi__marke"><?= e(__t('Personalnummer', 'Staff number')) ?></span>
            </div>
        <?php endif; ?>
    </div>
    <h3 class="ch-subtitle"><?= e(__t(
        'Berechtigung & Nutzungsbedingungen',
        'Eligibility & terms of use'
    )) ?></h3>
    <p><?= e($mitarbeiterRabattBedingungen) ?></p>
    <h3 class="ch-subtitle"><?= e(__t('Rabattcode', 'Discount code')) ?></h3>
    <p><code>STAFF-<?= e($mitarbeiterNummer !== '' ? $mitarbeiterNummer : 'MITARBEITER') ?>-<?= (int)$mitarbeiterRabattProzent ?></code></p>
    <p class="ch-text-muted"><small><?= e(__t(
        'Code an der Kasse vorzeigen (oder QR/Barcode auf dem Ausweis). Gültig nur für aktive Mitarbeiter:innen.',
        'Show the code at the box office (or QR/barcode on the staff ID). Valid for active staff only.'
    )) ?></small></p>
</section>
