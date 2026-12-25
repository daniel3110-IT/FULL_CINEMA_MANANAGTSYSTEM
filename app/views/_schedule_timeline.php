<?php

/**
 * Partial: _schedule_timeline.php (Rev. 58) — screening schedule Gantt.
 * Included by views/admin_schedule.php (merged schedule page); the variables
 * $raster, $saale, $montag, $tagesBeginnMin, $fensterMin, $filterSaal come
 * from controllers/admin_schedule.php.
 */

declare(strict_types=1);

?>
<p class="ch-text-muted">
    <?= e(__t(
        'Klassische Lineup-Ansicht: ein Balken je Vorstellung (Breite = Laufzeit + 15 Min Puffer), Zeilen = Säle.',
        'Classic lineup view: one bar per screening (width = runtime + 15 min buffer), rows = auditoriums.'
    )) ?>
    <strong class="ch-text-danger"><?= e(__t('Rot umrandet = Zeitkonflikt', 'Red outline = time conflict')) ?></strong>
    <?= e(__t('im selben Saal.', 'in the same auditorium.')) ?>
    <?= e(__t(
        'Klick auf einen Balken öffnet die Bearbeitung im Kinoplan.',
        'Clicking a bar opens editing in the cinema schedule.'
    )) ?>
</p>

<div class="ch-table-scroll">
    <table class="ch-zeitplan">
        <thead>
            <tr>
                <th class="ch-zeitplan__saal"><?= e(__t('Saal', 'Auditorium')) ?></th>
                <?php for ($i = 0; $i < 7; $i++) :
                    $tag = strtotime('+' . $i . ' day', $montag); ?>
                    <th><?= e(date('D d.m.', $tag)) ?></th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($saale as $saal) :
            if ($filterSaal !== [] && !in_array((int)$saal['hall_id'], $filterSaal, true)) {
                continue;
            }
            $hatInhalt = false;
            foreach ($raster[(int)$saal['hall_id']] ?? [] as $liste) {
                $hatInhalt = true;
                break;
            }
            // Rev. 94: hide empty rows (no screenings this week) instead of
            // rendering unlabelled blank lanes at the bottom of the grid.
            if (!$hatInhalt) {
                continue;
            }
            ?>
            <tr>
                <td class="ch-zeitplan__saal"><?= e($saal['name']) ?></td>
                <?php for ($i = 0; $i < 7; $i++) :
                    $tagKey = date('Y-m-d', strtotime('+' . $i . ' day', $montag));
                    $bloecke = $raster[(int)$saal['hall_id']][$tagKey] ?? [];
                    $konflikt = false;
                    for ($x = 0; $x < count($bloecke); $x++) {
                        for ($y = $x + 1; $y < count($bloecke); $y++) {
                            $ueberlappt = $bloecke[$x]['start'] < $bloecke[$y]['ende']
                                && $bloecke[$y]['start'] < $bloecke[$x]['ende'];
                            if ($ueberlappt) {
                                $konflikt = true;
                            }
                        }
                    }
                    ?>
                    <td class="ch-zeitplan__zelle">
                        <?php foreach ($bloecke as $b) :
                            $linksProzent  = max(0, ($b['start'] - $tagesBeginnMin) / $fensterMin * 100);
                            $breiteProzent = min(100 - $linksProzent, ($b['ende'] - $b['start']) / $fensterMin * 100);
                            ?>
                            <?php
                            $stylePos = 'left:' . number_format($linksProzent, 2) . '%; '
                                . 'width:' . number_format(max($breiteProzent, 4), 2) . '%;';
                            // Rev. 94: rich hover tooltip (title, exact time range,
                            // auditorium, seat occupancy).
                            $endeUhr = sprintf('%02d:%02d', intdiv((int)$b['ende'], 60), (int)$b['ende'] % 60);
                            $tooltip = $b['titel'] . ' · ' . substr($b['uhr'], 0, 5) . '–' . $endeUhr
                                . ' · ' . (string)$saal['name']
                                . ' · ' . (int)($b['belegt'] ?? 0) . ' ' . __t('Plätze belegt', 'seats sold');
                            ?>
                            <a class="ch-zeitplan__block<?= $konflikt ? ' ch-zeitplan__block--konflikt' : '' ?>"
                               style="<?= e($stylePos) ?>"
                               href="<?= e(seite('admin_schedule', ['modus' => 'bearbeiten'])) ?>"
                               title="<?= e($tooltip) ?>"
                               aria-label="<?= e($tooltip) ?>">
                                <?= e($b['titel']) ?> <small><?= e(substr($b['uhr'], 0, 5)) ?></small>
                            </a>
                        <?php endforeach; ?>
                    </td>
                <?php endfor; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>
/* Rev. 25/58: minimal CSS for the bar view (page-local, no framework).
   Rev. 94: taller rows (64px), high-contrast accessible block colours
   (CineHouse pink→orange gradient, white text = AA+) and roomier blocks. */
.ch-zeitplan { border-collapse: collapse; width: 100%; min-width: 900px; table-layout: fixed; }
.ch-zeitplan th, .ch-zeitplan td { border: 1px solid var(--ch-color-line, #2a2f3d); padding: 2px; vertical-align: top; }
.ch-zeitplan__saal { width: 130px; font-weight: 600; }
.ch-zeitplan__zelle { position: relative; height: 64px;
    background: repeating-linear-gradient(to right,
        transparent 0 calc(100%/15 - 1px), rgba(148, 163, 184, 0.14) calc(100%/15 - 1px),
        rgba(148, 163, 184, 0.14) calc(100%/15)); }
.ch-zeitplan__block { position: absolute; top: 5px; bottom: 5px; display: block; overflow: hidden;
    white-space: nowrap; text-overflow: ellipsis;
    background: var(--ch-gradient-primary, linear-gradient(90deg, #e11d48, #f97316));
    color: #ffffff; font-weight: 600;
    border-radius: 6px; padding: 4px 6px; font-size: 0.8rem; text-decoration: none; }
.ch-zeitplan__block:hover,
.ch-zeitplan__block:focus-visible { filter: brightness(1.12); outline: 2px solid #ffffff; }
.ch-zeitplan__block--konflikt { outline: 2px solid #f87171; background: #b91c1c; }
</style>
