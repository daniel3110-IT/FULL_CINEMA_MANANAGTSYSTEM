<?php // ===== Rev. 80: Zeiterfassung (Mitarbeiter & Admins) — Tag/Woche/Monat/Jahr ===== ?>
<section class="ch-card ch-mb" aria-labelledby="zeit-titel">
    <h2 class="ch-card__title" id="zeit-titel"><?= icon('calendar') ?> <?= e(__t(
        'Zeiterfassung',
        'Time tracking'
    )) ?></h2>
    <?php if ($offenerEintrag === null) : ?>
        <form class="ch-form" method="post" action="<?= e(seite('account')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="zeit_einstempeln">
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="zeit-projekt"><?= e(__t(
                        'Projekt (optional)',
                        'Project (optional)'
                    )) ?></label>
                    <input class="ch-input" id="zeit-projekt" type="text" name="projekt" maxlength="100">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="zeit-notiz"><?= e(__t(
                        'Notiz (optional)',
                        'Note (optional)'
                    )) ?></label>
                    <input class="ch-input" id="zeit-notiz" type="text" name="notiz" maxlength="500">
                </div>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t(
                'Einstempeln',
                'Clock in'
            )) ?></button>
        </form>
    <?php else : ?>
        <p><?= e(__t('Eingestempelt seit:', 'Clocked in since:')) ?>
            <strong><?= e((string)$offenerEintrag['GestartetAm']) ?></strong>
            <?php if (!empty($offenerEintrag['Projekt'])) : ?>
                · <?= e((string)$offenerEintrag['Projekt']) ?>
            <?php endif; ?>
        </p>
        <div class="ch-actionbar">
            <?php if ($offenePause === null) : ?>
                <form method="post" action="<?= e(seite('account')) ?>" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="pause_start">
                    <button class="ch-btn" type="submit"><?= e(__t('Pause starten', 'Start break')) ?></button>
                </form>
            <?php else : ?>
                <form method="post" action="<?= e(seite('account')) ?>" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="pause_ende">
                    <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t(
                        'Pause beenden',
                        'End break'
                    )) ?></button>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= e(seite('account')) ?>" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="zeit_ausstempeln">
                <button class="ch-btn ch-btn--danger" type="submit"><?= e(__t(
                    'Ausstempeln',
                    'Clock out'
                )) ?></button>
            </form>
        </div>
    <?php endif; ?>
</section>

<section class="ch-card" aria-labelledby="zeit-uebersicht-titel">
    <h2 class="ch-card__title" id="zeit-uebersicht-titel"><?= e(__t('Übersicht', 'Overview')) ?></h2>
    <div class="ch-tabs ch-tabs--sm">
        <?php foreach ([
            'tag' => __t('Tag', 'Day'),
            'woche' => __t('Woche', 'Week'),
            'monat' => __t('Monat', 'Month'),
            'jahr' => __t('Jahr', 'Year'),
        ] as $zKey => $zLabel) : ?>
            <a class="ch-btn ch-btn--small<?= $zeitAnsicht === $zKey ? ' ch-btn--primary' : '' ?>"
               href="<?= e(seite('account') . '&tab=zeiterfassung&zeit=' . $zKey) ?>"><?= e($zLabel) ?></a>
        <?php endforeach; ?>
    </div>
    <p>
        <?= e(__t('Gesamt:', 'Total:')) ?>
        <strong><?= number_format((float)$zeitSumme, 2, ',', '.') ?> h</strong>
        (<?= count($zeitEintraege) ?> <?= e(__t('Einträge', 'entries')) ?>)
    </p>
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
                    <th><?= e(__t('Beginn', 'Start')) ?></th>
                    <th><?= e(__t('Ende', 'End')) ?></th>
                    <th><?= e(__t('Pause', 'Break')) ?></th>
                    <th><?= e(__t('Netto', 'Net')) ?></th>
                    <th><?= e(__t('Projekt', 'Project')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($zeitEintraege as $ze) : ?>
                    <tr>
                        <td><?= e(date('d.m.Y', (int)strtotime((string)$ze['GestartetAm']))) ?></td>
                        <td><?= e(substr((string)$ze['GestartetAm'], 11, 5)) ?></td>
                        <td><?= !empty($ze['BeendetAm'])
                            ? e(substr((string)$ze['BeendetAm'], 11, 5))
                            : '<em>' . e(__t('läuft', 'running')) . '</em>' ?></td>
                        <td><?= (int)round(((int)($ze['PauseSekunden'] ?? 0)) / 60) ?> min</td>
                        <td><strong><?= number_format(time_tracking_net_hours($ze), 2, ',', '.') ?> h</strong></td>
                        <td><?= e((string)($ze['Projekt'] ?? '–')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
