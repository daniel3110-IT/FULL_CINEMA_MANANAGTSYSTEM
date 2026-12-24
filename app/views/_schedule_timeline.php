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
            if ($filterSaal !== [] && !in_array((int)$saal['ID_Saal'], $filterSaal, true)) {
                continue;
            }
            $hatInhalt = false;
            foreach ($raster[(int)$saal['ID_Saal']] ?? [] as $liste) {
                $hatInhalt = true;
                break;
            }
            ?>
            <tr class="<?= $hatInhalt ? '' : 'ch-zeitplan__leer' ?>">
                <td class="ch-zeitplan__saal"><?= e($saal['Name']) ?></td>
                <?php for ($i = 0; $i < 7; $i++) :
                    $tagKey = date('Y-m-d', strtotime('+' . $i . ' day', $montag));
                    $bloecke = $raster[(int)$saal['ID_Saal']][$tagKey] ?? [];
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
                            <?php $stylePos = 'left:' . number_format($linksProzent, 2) . '%; '
                                . 'width:' . number_format(max($breiteProzent, 4), 2) . '%;'; ?>
                            <a class="ch-zeitplan__block<?= $konflikt ? ' ch-zeitplan__block--konflikt' : '' ?>"
                               style="<?= e($stylePos) ?>"
                               href="<?= e(seite('admin_schedule', ['modus' => 'bearbeiten'])) ?>"
                               title="<?= e($b['titel'] . ' · ' . substr($b['uhr'], 0, 5)) ?>">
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
/* Rev. 25/58: minimal CSS for the bar view (page-local, no framework). */
.ch-zeitplan { border-collapse: collapse; width: 100%; min-width: 900px; table-layout: fixed; }
.ch-zeitplan th, .ch-zeitplan td { border: 1px solid #d8d8d8; padding: 2px; vertical-align: top; }
.ch-zeitplan__saal { width: 130px; font-weight: 600; }
.ch-zeitplan__zelle { position: relative; height: 46px;
    background: repeating-linear-gradient(to right,
        transparent 0 calc(100%/15 - 1px), #eeeeee calc(100%/15 - 1px), #eeeeee calc(100%/15)); }
.ch-zeitplan__block { position: absolute; top: 4px; bottom: 4px; display: block; overflow: hidden;
    white-space: nowrap; text-overflow: ellipsis; background: #1f6feb; color: #ffffff;
    border-radius: 4px; padding: 2px 5px; font-size: 0.78rem; text-decoration: none; }
.ch-zeitplan__block:hover { background: #155abf; }
.ch-zeitplan__block--konflikt { outline: 2px solid #b00020; background: #c62828; }
.ch-zeitplan__leer td { background: #fafafa; }
</style>
