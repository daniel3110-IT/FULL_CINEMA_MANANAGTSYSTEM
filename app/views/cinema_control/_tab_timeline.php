<?php

/**
 * Partial: cinema_control — Tab "Cue-Timeline" (Rev. 94).
 * Interactive sequential playback timeline (Ads → Trailers → Feature → Credits)
 * with embedded automation cues per active hall. Data from the controller:
 * $hallen (film, beginn, timecode, state). Pure markup/CSS + one small script.
 */

declare(strict_types=1);

// Automation cues with their relative offset inside the playback window.
$ccCues = [
    ['pos' => 0,  'label' => 'lights:dim'],
    ['pos' => 4,  'label' => 'curtain:open'],
    ['pos' => 12, 'label' => 'sound:atmos'],
    ['pos' => 15, 'label' => 'masking:2.39'],
    ['pos' => 92, 'label' => 'lights:full'],
    ['pos' => 98, 'label' => 'curtain:close'],
];
$ccSegmente = [
    ['key' => 'ads',     'label' => __t('Werbung', 'Ads'),      'start' => 0,  'end' => 5,  'cls' => 'ads'],
    ['key' => 'trailer', 'label' => __t('Trailer', 'Trailers'), 'start' => 5,  'end' => 15, 'cls' => 'trailer'],
    ['key' => 'feature', 'label' => __t('Hauptfilm', 'Feature'), 'start' => 15, 'end' => 92, 'cls' => 'feature'],
    ['key' => 'credits', 'label' => 'Credits',                  'start' => 92, 'end' => 100,'cls' => 'credits'],
];
?>
<section class="ch-cc-section" aria-labelledby="cc-timeline-title">
    <h2 class="ch-cc-section__title" id="cc-timeline-title">
        <?= e(__t('Playlist & Automations-Cues', 'Playlist & automation cues')) ?>
    </h2>
    <?php if ($hallen === []) : ?>
        <p class="ch-cc-empty"><?= e(__t('Keine Saaldaten verfügbar.', 'No hall data available.')) ?></p>
    <?php else : ?>
        <?php foreach ($hallen as $saal) :
            if (($saal['film'] ?? '') === '') {
                continue;
            }
            $prozent = 0;
            if (preg_match('/(\d+)\s*\/\s*(\d+)/', (string)($saal['timecode'] ?? ''), $mm)) {
                $prozent = max(0, min(100, (int)round(100 * (int)$mm[1] / max(1, (int)$mm[2]))));
            }
            ?>
            <article class="ch-cc-tl" data-hall="<?= (int)($saal['hall_id'] ?? 0) ?>">
                <h3 class="ch-cc-tl__title">
                    <?= e((string)($saal['name'] ?? '')) ?> — <?= e((string)$saal['film']) ?>
                    <small class="ch-text-muted"><?= e((string)($saal['timecode'] ?? '')) ?></small>
                </h3>
                <div class="ch-cc-tl__track" role="img"
                     aria-label="<?= e(__t('Abspiel-Reihenfolge', 'Playback sequence')) ?>">
                    <?php foreach ($ccSegmente as $seg) : ?>
                        <span class="ch-cc-tl__seg ch-cc-tl__seg--<?= e($seg['cls']) ?>"
                              style="left: <?= $seg['start'] ?>%; width: <?= $seg['end'] - $seg['start'] ?>%;">
                            <?= e($seg['label']) ?>
                        </span>
                    <?php endforeach; ?>
                    <?php foreach ($ccCues as $cue) : ?>
                        <span class="ch-cc-tl__cue" style="left: <?= $cue['pos'] ?>%;"
                              title="<?= e($cue['label']) ?>"></span>
                    <?php endforeach; ?>
                    <span class="ch-cc-tl__playhead" style="left: <?= $prozent ?>%;"
                          title="<?= e(__t('Aktuelle Position', 'Current position')) ?>"></span>
                </div>
                <p class="ch-cc-tl__cues">
                    <?php foreach ($ccCues as $cue) : ?>
                        <span class="ch-badge ch-badge--info"><?= e($cue['label']) ?> @ <?= $cue['pos'] ?>%</span>
                    <?php endforeach; ?>
                </p>
            </article>
        <?php endforeach; ?>
        <p class="ch-cc-empty">
            <?= e(__t(
                'Säle ohne laufende Vorstellung werden in der Timeline ausgeblendet.',
                'Halls without a running screening are hidden in the timeline.'
            )) ?>
        </p>
    <?php endif; ?>
</section>
