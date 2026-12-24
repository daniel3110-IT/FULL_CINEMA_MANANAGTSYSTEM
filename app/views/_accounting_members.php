<?php

/**
 * Partial: Buchungen / Rechnungswesen — CINEHAUS-Mitgliederprogramm analytics (Rev. 69 / Slice 5).
 * Variables: $mitgliedUmsatz (see accounting_mitglied_umsatz()).
 */

declare(strict_types=1);
$mu = $mitgliedUmsatz;
?>
<details class="ch-card ch-mb" aria-labelledby="acct-mitglied-titel">
    <?php // Rev. 80: collapsible accordion section. ?>
    <summary class="ch-card__title" id="acct-mitglied-titel">
        <?= e(__t('CINEHAUS-Mitgliederprogramm', 'CINEHAUS membership program')) ?>
    </summary>
    <section class="ch-grid--kpi ch-mb" aria-label="<?= e(__t('Mitglieder-Kennzahlen', 'Membership metrics')) ?>">
        <div class="ch-kpi">
            <span class="ch-kpi__wert"><?= (int)$mu['aktive_mitglieder'] ?></span>
            <span class="ch-kpi__marke"><?= e(__t('Aktive Mitglieder', 'Active members')) ?></span>
        </div>
        <div class="ch-kpi">
            <span class="ch-kpi__wert"><?= number_format((float)$mu['mrr'], 2, ',', '.') ?> €</span>
            <span class="ch-kpi__marke"><?= e(__t('Monatlich wiederkehrend (MRR)', 'Monthly recurring (MRR)')) ?></span>
        </div>
        <div class="ch-kpi">
            <span class="ch-kpi__wert"><?= number_format((float)$mu['arr'], 2, ',', '.') ?> €</span>
            <span class="ch-kpi__marke"><?= e(__t('Jährlich wiederkehrend (ARR)', 'Annual recurring (ARR)')) ?></span>
        </div>
        <div class="ch-kpi">
            <span class="ch-kpi__wert">
                <?= (int)$mu['abos_monat'] ?> × <?= number_format((float)$mu['monat_summe'], 2, ',', '.') ?> €
            </span>
            <span class="ch-kpi__marke">
                <?= e(__t('Monats-Abos (monatlich)', 'Monthly subscriptions (monthly)')) ?>
            </span>
        </div>
        <div class="ch-kpi">
            <span class="ch-kpi__wert">
                <?= (int)$mu['abos_jahr'] ?> × <?= number_format((float)$mu['jahr_summe'], 2, ',', '.') ?> €
            </span>
            <span class="ch-kpi__marke">
                <?= e(__t('Jahres-Abos (jährlich)', 'Annual subscriptions (yearly)')) ?>
            </span>
        </div>
    </section>
    <table class="ch-table">
        <tbody>
        <tr>
            <th><?= e(__t('Mitglieder-Umsatz Tickets', 'Member ticket revenue')) ?></th>
            <td><?= number_format((float)$mu['mitglied_ticket_umsatz'], 2, ',', '.') ?> €</td>
        </tr>
        <tr>
            <th><?= e(__t('Mitglieder-Umsatz Snacks & Getränke', 'Member snack revenue')) ?></th>
            <td><?= number_format((float)$mu['mitglied_snack_umsatz'], 2, ',', '.') ?> €</td>
        </tr>
        <tr>
            <th><?= e(__t('Mitglieder-Umsatz gesamt (Buchungen)', 'Member booking revenue (total)')) ?></th>
            <td><strong><?= number_format((float)$mu['mitglied_gesamt_umsatz'], 2, ',', '.') ?> €</strong></td>
        </tr>
        </tbody>
    </table>
</details>
