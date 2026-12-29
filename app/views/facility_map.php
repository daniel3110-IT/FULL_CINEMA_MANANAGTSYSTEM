<?php

/**
 * Rev. 108+: View facility_map — employee full view of site & floor plan.
 * Visible to every employee via Management Center → Start & Übersicht.
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Lageplan & Grundrisse', 'Site & floor plans')) . '</h1>';
}
?>
<section class="ch-card vm-shell" aria-labelledby="fm-title">
    <h2 class="ch-card__title" id="fm-title">
        <?= e(__t('Lageplan & Grundrisse — Mitarbeiter-Ansicht', 'Site & floor plans — employee view')) ?>
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Vollständige Ansicht aller Gebäude, Räume und Technik – für alle Mitarbeitenden einsehbar '
            . '(Start & Übersicht). Besucher sehen nur die öffentlichen Bereiche.',
            'Full view of all buildings, rooms and technical areas – visible to every employee '
            . '(Start & Overview). Visitors only see the public areas.'
        )) ?>
    </p>
    <?php vector_map_render(['mode' => 'employee']); ?>

    <p class="ch-stack-inline" style="margin-top:.75rem">
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_site_map')) ?>">
            <?= e(__t('Geländeplan & Grundrisse (Haustechnik)', 'Site & floor plans (facility)')) ?>
        </a>
        <a class="ch-btn ch-btn--small" href="<?= e(seite('galerie') . '&tab=lageplan') ?>">
            <?= e(__t('Besucher-Lageplan (Galerie)', 'Visitor map (gallery)')) ?>
        </a>
    </p>
</section>
