<?php

/**
 * Partial: cinema_control — Tab 2 Simulation & Dev-Lab Control Deck (Rev. 71, S6).
 * Variables from controllers/cinema_control.php: $simmatrix, $simAktiv, $hallen.
 * Actions POST to `?seite=cinema_control&api=action` (chaos|load|override).
 */

declare(strict_types=1);

$ccChaos = [
    'projector_crash'    => 'Projector crash',
    'ac_failure'         => 'AC failure 30 °C',
    'seat_contamination' => 'Seat contamination',
    'kdm_expiry'         => 'KDM expiry',
    'pos_paper_out'      => 'POS paper-out',
];
$ccLoad = [
    'ticket_rush'     => 'Ticket rush (1,000)',
    'turnstile_burst' => 'Turnstile burst',
    'payment_race'    => 'Payment race',
    'split_brain'     => 'Split-brain',
];
?>
<section class="ch-cc-section" aria-labelledby="cc-simdeck-title">
    <h2 class="ch-cc-section__title" id="cc-simdeck-title">
        <?= e(__t('Simulation & Dev-Lab Control Deck', 'Simulation & Dev-Lab Control Deck')) ?>
    </h2>
    <?php if (!$simAktiv) : ?>
        <p class="ch-cc-empty"><?= e(__t(
            'Simulator-Flags sind aus (sim_cinema_control / sim_chaos_engine). '
            . 'Das Deck bleibt lesbar; Aktionen werden als No-op auditiert.',
            'Simulator flags are OFF (sim_cinema_control / sim_chaos_engine). '
            . 'The deck stays readable; actions are audited as a no-op.'
        )) ?></p>
    <?php endif; ?>
</section>

<section class="ch-cc-section" aria-labelledby="cc-matrix-title">
    <h2 class="ch-cc-section__title" id="cc-matrix-title">
        <?= e(__t('Container-Status-Matrix', 'Container health matrix')) ?>
    </h2>
    <?php if ($simmatrix === []) : ?>
        <p class="ch-cc-empty"><?= e(__t(
            'Keine Simulatoren registriert.', 'No simulators registered.'
        )) ?></p>
    <?php else : ?>
        <table class="ch-cc-table">
            <thead><tr>
                <th><?= e(__t('Simulator', 'Simulator')) ?></th>
                <th><?= e(__t('Gruppe', 'Group')) ?></th>
                <th>Port</th>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($simmatrix as $row) : ?>
                <tr>
                    <td><?= e((string)$row['name']) ?></td>
                    <td><?= e((string)$row['group']) ?></td>
                    <td><?= e((string)$row['port']) ?></td>
                    <td>
                        <?php if (($row['url'] ?? '') !== '') : ?>
                            <a class="ch-cc-link" href="<?= e((string)$row['url']) ?>"
                               target="_blank" rel="noopener"><?= e(__t('Öffnen', 'Open')) ?></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="ch-cc-section" aria-labelledby="cc-chaos-title">
    <h2 class="ch-cc-section__title" id="cc-chaos-title">
        <?= e(__t('Chaos-Injektion', 'Chaos injection')) ?>
    </h2>
    <div class="ch-cc-actions">
        <?php foreach ($ccChaos as $scenario => $label) : ?>
            <button type="button" class="ch-cc-action ch-cc-action--danger"
                    data-cc-scenario="chaos" data-scenario="<?= e($scenario) ?>">
                <?= e($label) ?>
            </button>
        <?php endforeach; ?>
    </div>
</section>

<section class="ch-cc-section" aria-labelledby="cc-load-title">
    <h2 class="ch-cc-section__title" id="cc-load-title">
        <?= e(__t('Last- & Crowd-Trigger', 'Load & crowd triggers')) ?>
    </h2>
    <div class="ch-cc-actions">
        <?php foreach ($ccLoad as $scenario => $label) : ?>
            <button type="button" class="ch-cc-action"
                    data-cc-scenario="load" data-scenario="<?= e($scenario) ?>">
                <?= e($label) ?>
            </button>
        <?php endforeach; ?>
    </div>
</section>

<section class="ch-cc-section" aria-labelledby="cc-override-title">
    <h2 class="ch-cc-section__title" id="cc-override-title">
        <?= e(__t('Umgebungs-Overrides', 'Environment overrides')) ?>
    </h2>
    <form class="ch-cc-form" data-cc-form="override">
        <label>
            <?= e(__t('Saal', 'Hall')) ?>
            <select name="id_saal">
                <?php foreach ($hallen as $saal) : ?>
                    <option value="<?= (int)$saal['ID_Saal'] ?>">
                        <?= e((string)($saal['Name'] ?? ('Saal ' . (int)$saal['ID_Saal']))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>°C <input type="number" name="temperature" min="10" max="40" step="0.5" value="22"></label>
        <label>CO₂ <input type="number" name="co2" min="400" max="2500" step="10" value="600"></label>
        <button type="submit" class="ch-cc-action"><?= e(__t('Anwenden', 'Apply')) ?></button>
    </form>
</section>
