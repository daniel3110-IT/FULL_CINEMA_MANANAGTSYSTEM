<?php

/**
 * Partial: cinema_control — Tab "DCP & KDM" (Rev. 94).
 * DCP content overview across auditorium servers + colour-coded KDM expiry
 * warnings. Data from the controller: $kdm (rows incl. ampel), $hallen.
 */

declare(strict_types=1);

$kdmKlasse = static fn(string $ampel): string => match ($ampel) {
    'green' => 'ch-badge--ok',
    'amber' => 'ch-badge--warn',
    'red'   => 'ch-badge--err',
    default => 'ch-badge--info',
};
$kdmText = static fn(string $ampel): string => match ($ampel) {
    'green' => __t('Gültig', 'Valid'),
    'amber' => __t('Läuft bald ab', 'Expiring soon'),
    'red'   => __t('Abgelaufen', 'Expired'),
    default => __t('Ohne Status', 'No status'),
};
?>
<section class="ch-cc-section" aria-labelledby="cc-dcp-title">
    <h2 class="ch-cc-section__title" id="cc-dcp-title">
        <?= e(__t('DCP-Pakete auf den Saal-Servern', 'DCP packages on auditorium servers')) ?>
    </h2>
    <?php if ($hallen === []) : ?>
        <p class="ch-cc-empty"><?= e(__t('Keine Saaldaten verfügbar.', 'No hall data available.')) ?></p>
    <?php else : ?>
        <table class="ch-cc-table">
            <thead>
                <tr>
                    <th><?= e(__t('Saal', 'Hall')) ?></th>
                    <th><?= e(__t('Aktiver Inhalt', 'Active content')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Verkauft / Gescannt', 'Sold / Scanned')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($hallen as $saal) : ?>
                <tr>
                    <td><?= e((string)($saal['name'] ?? '–')) ?></td>
                    <td><?= ($saal['film'] ?? '') !== '' ? e((string)$saal['film']) : '–' ?></td>
                    <td><span class="ch-badge ch-cc-badge--live"><?= e((string)($saal['state'] ?? 'Standby')) ?></span></td>
                    <td><?= (int)($saal['sold'] ?? 0) ?> / <?= (int)($saal['scanned'] ?? 0) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="ch-cc-section" aria-labelledby="cc-kdm-tracker-title">
    <h2 class="ch-cc-section__title" id="cc-kdm-tracker-title">
        <?= e(__t('KDM-Lizenz-Tracker (Ablaufwarnungen)', 'KDM license tracker (expiry warnings)')) ?>
    </h2>
    <?php if ($kdm === []) : ?>
        <p class="ch-cc-empty"><?= e(__t('Keine KDM-Einträge.', 'No KDM entries.')) ?></p>
    <?php else : ?>
        <table class="ch-cc-table">
            <thead>
                <tr>
                    <th>Film</th>
                    <th><?= e(__t('Saal', 'Hall')) ?></th>
                    <th><?= e(__t('Gültig bis', 'Valid until')) ?></th>
                    <th><?= e(__t('Ampel', 'Status')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($kdm as $row) :
                $ampel = (string)($row['ampel'] ?? 'none');
                ?>
                <tr>
                    <td><?= e((string)($row['title'] ?? '–')) ?></td>
                    <td><?= e((string)($row['SaalName'] ?? '–')) ?></td>
                    <td><?= e((string)($row['valid_until'] ?? '–')) ?></td>
                    <td>
                        <span class="ch-cc-dot ch-cc-dot--<?= e($ampel) ?>"></span>
                        <span class="ch-badge <?= e($kdmKlasse($ampel)) ?>"><?= e($kdmText($ampel)) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
