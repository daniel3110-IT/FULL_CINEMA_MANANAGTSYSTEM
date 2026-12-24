<?php

/**
 * Partial: _accounting_timelogs (Rev. 73 / Slice 4) — employee time logs in the
 * accounting view (Buchungen / Rechnungswesen): collapsible list + structured
 * exports (CSV, JSON, DATEV-compatible XML). Pure output.
 * Variables from app/controllers/admin_accounting.php:
 * $zeitEintraege, $bVon, $bBis.
 */

declare(strict_types=1);

$ztSumme = 0.0;
foreach ($zeitEintraege as $ze) {
    $ztSumme = round($ztSumme + time_tracking_net_hours($ze), 2);
}
$ztQuery = ($bVon !== '' ? '&von=' . rawurlencode($bVon) : '')
    . ($bBis !== '' ? '&bis=' . rawurlencode($bBis) : '');
?>
<details class="ch-card ch-mb" aria-labelledby="acct-zeit-titel">
    <summary class="ch-card__title" id="acct-zeit-titel">
        <?= e(__t('Mitarbeiter-Zeiterfassung', 'Employee time logs')) ?>
        (<?= count($zeitEintraege) ?> ·
        <?= number_format((float)$ztSumme, 2, ',', '.') ?> h)
    </summary>
    <div class="ch-actionbar ch-mb">
        <a class="ch-btn ch-btn--small"
           href="<?= e(seite('admin_accounting') . '&export=timelogs_csv' . $ztQuery) ?>">
            <?= e(__t('CSV exportieren', 'Export CSV')) ?>
        </a>
        <a class="ch-btn ch-btn--small"
           href="<?= e(seite('admin_accounting') . '&export=timelogs_json' . $ztQuery) ?>">
            <?= e(__t('JSON exportieren', 'Export JSON')) ?>
        </a>
        <a class="ch-btn ch-btn--small"
           href="<?= e(seite('admin_accounting') . '&export=timelogs_datev_xml' . $ztQuery) ?>">
            <?= e(__t('DATEV-XML exportieren', 'Export DATEV XML')) ?>
        </a>
    </div>
    <?php if ($zeitEintraege === []) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Keine Zeiteinträge im gewählten Zeitraum.',
            'No time entries in the selected period.'
        )) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Datum', 'Date')) ?></th>
                    <th><?= e(__t('Mitarbeiter', 'Employee')) ?></th>
                    <th><?= e(__t('Beginn', 'Start')) ?></th>
                    <th><?= e(__t('Ende', 'End')) ?></th>
                    <th><?= e(__t('Pause', 'Break')) ?></th>
                    <th><?= e(__t('Netto', 'Net')) ?></th>
                    <th><?= e(__t('Projekt', 'Project')) ?></th>
                    <th class="ch-hide-sm"><?= e(__t('Quelle', 'Source')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($zeitEintraege as $ze) : ?>
                    <tr>
                        <td><?= e(date('d.m.Y', (int)strtotime((string)$ze['GestartetAm']))) ?></td>
                        <td><?= e((string)($ze['BenutzerName'] ?? ('#' . (int)$ze['ID_Benutzer']))) ?>
                            <?php if (!empty($ze['PersonalNummer'])) : ?>
                                <small class="ch-text-muted">(<?= e((string)$ze['PersonalNummer']) ?>)</small>
                            <?php endif; ?></td>
                        <td><?= e(substr((string)$ze['GestartetAm'], 11, 5)) ?></td>
                        <td><?= !empty($ze['BeendetAm'])
                            ? e(substr((string)$ze['BeendetAm'], 11, 5))
                            : '<em>' . e(__t('läuft', 'running')) . '</em>' ?></td>
                        <td><?= (int)round(((int)($ze['PauseSekunden'] ?? 0)) / 60) ?> min</td>
                        <td><strong><?= number_format(time_tracking_net_hours($ze), 2, ',', '.') ?> h</strong></td>
                        <td><?= e((string)($ze['Projekt'] ?? '–')) ?></td>
                        <td class="ch-hide-sm"><?= e((string)($ze['Quelle'] ?? 'lokal')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>
