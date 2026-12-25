<?php

/**
 * Partial: cinema_control — Tab 1 Live Operations (Rev. 71, Slice S5).
 * Variables from controllers/cinema_control.php: $hallen, $kdm, $hvac, $handover.
 * One-touch actions POST to `?seite=cinema_control&api=action` (cinema_control_api.php).
 */

declare(strict_types=1);

$ccEndpoint = seite('cinema_control') . '&api=action';
$ccHwButtons = [
    'lighting' => ['preset' => 'Preset', 'dimmed' => 'Dimmed', 'feature' => 'Feature',
                   'clean' => 'Clean', 'full' => 'Full'],
    'curtain'  => ['open' => 'Open', 'stop' => 'Stop', 'close' => 'Close'],
    'masking'  => ['mask_1_85' => '1.85', 'mask_2_39' => '2.39',
                   'mask_1_33' => '1.33', 'mask_auto' => 'Auto'],
    'av'       => ['dcp' => 'DCP', 'hdmi1' => 'HDMI1', 'hdmi2' => 'HDMI2',
                   'wireless_mic' => 'Mic', 'off' => 'Off'],
];
?>
<input type="hidden" id="cc-csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" id="cc-endpoint" value="<?= e($ccEndpoint) ?>">

<section class="ch-cc-section" aria-labelledby="cc-halls-title">
    <h2 class="ch-cc-section__title" id="cc-halls-title">
        <?= e(__t('Saal-Status', 'Hall status')) ?>
    </h2>
    <?php if ($hallen === []) : ?>
        <p class="ch-cc-empty"><?= e(__t(
            'Keine Saaldaten verfügbar.',
            'No hall data available.'
        )) ?></p>
    <?php else : ?>
        <div class="ch-cc-tiles">
            <?php foreach ($hallen as $saal) :
                $idSaal = (int)($saal['hall_id'] ?? 0);
                $state = (string)($saal['state'] ?? 'Standby');
                $badgeClass = in_array($state, ['Feature', 'trailer_url'], true)
                    ? 'ch-cc-badge--live' : 'ch-cc-badge--idle';
            ?>
                <article class="ch-cc-tile" data-hall="<?= $idSaal ?>">
                    <h3 class="ch-cc-tile__name">
                        <?= e((string)($saal['name'] ?? ('Saal ' . $idSaal))) ?>
                    </h3>
                    <p class="ch-cc-tile__meta">
                        <?= e((string)($saal['type'] ?? '')) ?> ·
                        <?= e((string)(int)($saal['plaetze'] ?? 0)) ?>
                        <?= e(__t('Plätze', 'seats')) ?>
                    </p>
                    <?php if (($saal['film'] ?? '') !== '') : ?>
                        <p class="ch-cc-tile__film">
                            <?= e((string)$saal['film']) ?> ·
                            <?= e((string)$saal['beginn']) ?> ·
                            <?= e((string)$saal['timecode']) ?>
                        </p>
                    <?php endif; ?>
                    <p class="ch-cc-tile__state">
                        <span class="ch-cc-badge <?= e($badgeClass) ?>"><?= e($state) ?></span>
                    </p>
                    <p class="ch-cc-tile__meta">
                        <?= e(__t('Verkauft', 'Sold')) ?>:
                        <strong><?= (int)($saal['sold'] ?? 0) ?></strong> ·
                        <?= e(__t('Gescannt', 'Scanned')) ?>:
                        <strong><?= (int)($saal['scanned'] ?? 0) ?></strong>
                    </p>
                    <div class="ch-cc-hw">
                        <?php foreach ($ccHwButtons as $device => $commands) : ?>
                            <div class="ch-cc-hw__row">
                                <span class="ch-cc-hw__label"><?= e($device) ?></span>
                                <?php foreach ($commands as $cmd => $label) : ?>
                                    <button type="button" class="ch-cc-hw__btn"
                                            data-cc-hw="1"
                                            data-hall="<?= $idSaal ?>"
                                            data-device="<?= e($device) ?>"
                                            data-command="<?= e($cmd) ?>">
                                        <?= e($label) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="ch-cc-section" aria-labelledby="cc-kdm-title">
    <h2 class="ch-cc-section__title" id="cc-kdm-title">KDM <?= e(__t('Ampeln', 'traffic lights')) ?></h2>
    <?php if ($kdm === []) : ?>
        <p class="ch-cc-empty"><?= e(__t('Keine KDM-Einträge.', 'No KDM entries.')) ?></p>
    <?php else : ?>
        <table class="ch-cc-table">
            <thead><tr>
                <th><?= e(__t('Film', 'Film')) ?></th>
                <th><?= e(__t('Saal', 'Hall')) ?></th>
                <th><?= e(__t('Gültig bis', 'Valid until')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($kdm as $row) : ?>
                <tr>
                    <td><?= e((string)($row['title'] ?? '–')) ?></td>
                    <td><?= e((string)($row['SaalName'] ?? '–')) ?></td>
                    <td><?= e((string)($row['valid_until'] ?? '–')) ?></td>
                    <td><span class="ch-cc-dot ch-cc-dot--<?= e((string)($row['ampel'] ?? 'none')) ?>"></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="ch-cc-section" aria-labelledby="cc-emergency-title">
    <h2 class="ch-cc-section__title" id="cc-emergency-title">
        <?= e(__t('Notfall & Durchsagen', 'Emergency & announcements')) ?>
    </h2>
    <div class="ch-cc-actions">
        <button type="button" class="ch-cc-action ch-cc-action--danger"
                data-cc-action="emergency" data-type="evac">
            <?= e(__t('Evakuierung auslösen', 'Trigger evacuation')) ?>
        </button>
        <button type="button" class="ch-cc-action"
                data-cc-action="emergency" data-type="compensate">
            <?= e(__t('Erstattung anstoßen', 'Issue compensation')) ?>
        </button>
    </div>
    <form class="ch-cc-form" data-cc-form="emergency" data-type="pa_announce">
        <input type="text" name="text" maxlength="280"
               placeholder="<?= e(__t('Durchsage (max. 280 Zeichen)', 'Announcement (max. 280 chars)')) ?>">
        <button type="submit" class="ch-cc-action"><?= e(__t('Durchsagen', 'Announce')) ?></button>
    </form>
</section>

<section class="ch-cc-section" aria-labelledby="cc-handover-title">
    <h2 class="ch-cc-section__title" id="cc-handover-title">
        <?= e(__t('Schichtübergabe', 'Shift handover logbook')) ?>
    </h2>
    <form class="ch-cc-form" data-cc-form="handover_note">
        <input type="text" name="schicht" maxlength="40"
               placeholder="<?= e(__t('Schicht (z. B. Spät)', 'Shift (e.g. late)')) ?>">
        <input type="text" name="inhalt" maxlength="1000" required
               placeholder="<?= e(__t('Notiz zur Übergabe', 'Handover note')) ?>">
        <button type="submit" class="ch-cc-action"><?= e(__t('Speichern', 'Save')) ?></button>
    </form>
    <?php if ($handover === []) : ?>
        <p class="ch-cc-empty"><?= e(__t('Noch keine Übergaben.', 'No handover notes yet.')) ?></p>
    <?php else : ?>
        <ul class="ch-cc-handover">
            <?php foreach ($handover as $note) : ?>
                <li>
                    <span class="ch-cc-handover__time"><?= e((string)($note['created_at'] ?? '')) ?></span>
                    <strong><?= e((string)($note['BenutzerName'] ?? '')) ?></strong>
                    <?php if (($note['shifts'] ?? '') !== '') : ?>
                        <em>(<?= e((string)$note['shifts']) ?>)</em>
                    <?php endif; ?>
                    — <?= e((string)($note['content'] ?? '')) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="ch-cc-section" aria-labelledby="cc-hvac-title">
    <h2 class="ch-cc-section__title" id="cc-hvac-title">HVAC / CO₂</h2>
    <?php if ($hvac === []) : ?>
        <p class="ch-cc-empty"><?= e(__t('Keine Sensordaten.', 'No sensor data.')) ?></p>
    <?php else : ?>
        <table class="ch-cc-table">
            <thead><tr>
                <th><?= e(__t('Saal', 'Hall')) ?></th>
                <th>°C</th><th>CO₂ ppm</th><th>%</th><th><?= e(__t('Zeit', 'Time')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($hvac as $row) : ?>
                <tr>
                    <td><?= e((string)($row['SaalName'] ?? ('Saal ' . (string)($row['hall_id'] ?? '')))) ?></td>
                    <td><?= e((string)($row['temperature'] ?? '–')) ?></td>
                    <td>
                        <span class="ch-cc-dot ch-cc-dot--<?= e((string)($row['co2_ampel'] ?? 'none')) ?>"></span>
                        <?= e((string)($row['co2'] ?? '–')) ?>
                    </td>
                    <td><?= e((string)($row['humidity'] ?? '–')) ?></td>
                    <td><?= e((string)($row['created_at'] ?? '–')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
