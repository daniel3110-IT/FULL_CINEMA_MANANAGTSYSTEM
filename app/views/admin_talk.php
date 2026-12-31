<?php

/**
 * View: admin_talk (Rev. 84 S6b) — Nextcloud Talk rooms + graceful fallback.
 * Variables are provided by the controller (app/controllers/admin_talk.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Nextcloud Talk', 'Nextcloud Talk')) ?>
<?php endif; ?>

<?php if (($talkHandover ?? []) !== []) : ?>
<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Übergabe-Kanäle', 'Handover channels')) ?></h2>
    <p class="ch-text-muted"><small><?= e(__t(
        'Kuratierte Kanäle für Schichtübergaben und Etagen-Koordination (Konfiguration: talk_handover_rooms).',
        'Curated channels for shift handovers and floor coordination (config: talk_handover_rooms).'
    )) ?></small></p>
    <div class="ch-grid">
        <?php foreach ($talkHandover as $kanal) : ?>
            <article class="ch-card">
                <h3 class="ch-card__title"><?= e($kanal['label']) ?></h3>
                <?php if ($kanal['link'] !== '') : ?>
                    <p>
                        <a class="ch-btn" href="<?= e($kanal['link']) ?>" target="_blank" rel="noopener">
                            <?= e(__t('Kanal öffnen', 'Open channel')) ?> ↗
                        </a>
                    </p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Sprach- & Videoräume', 'Audio & video rooms')) ?></h2>
    <p class="ch-text-muted"><?= e(__t(
        'Schichtübergaben, Etagen-Koordination, Management-Meetings. Optionale Integration — das Kino läuft auch ohne.',
        'Shift handovers, floor coordination, management meetings. Optional integration — the cinema runs without it.'
    )) ?></p>
    <?php if (!$talkStatus['ok']) : ?>
        <div class="ch-alert ch-alert--error" role="alert">
            <?= e(__t(
                'Nextcloud Talk ist derzeit nicht erreichbar oder deaktiviert.',
                'Nextcloud Talk is currently unreachable or disabled.'
            )) ?>
            <small class="ch-text-muted">(<?= e($talkStatus['error']) ?>)</small>
        </div>
        <p class="ch-text-muted"><small><?= e(__t(
            'Aktivierung: Flag „talk" + NEXTCLOUD_URL in den Externen Services setzen.',
            'Enable: flag "talk" + NEXTCLOUD_URL in the external services settings.'
        )) ?></small></p>
    <?php elseif ($talkRaeume === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Talk-Räume gefunden.', 'No Talk rooms found.')) ?></p>
    <?php else : ?>
        <div class="ch-grid">
            <?php foreach ($talkRaeume as $raum) : ?>
                <article class="ch-card">
                    <h3 class="ch-card__title"><?= e($raum['name']) ?></h3>
                    <?php if ($raum['link'] !== '') : ?>
                        <p>
                            <a class="ch-btn ch-btn--primary" href="<?= e($raum['link']) ?>"
                               target="_blank" rel="noopener">
                                <?= e(__t('Raum öffnen', 'Open room')) ?> ↗
                            </a>
                        </p>
                    <?php else : ?>
                        <p class="ch-text-muted"><small>
                            <?= e(__t('Link nicht verfügbar.', 'Link unavailable.')) ?>
                        </small></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
