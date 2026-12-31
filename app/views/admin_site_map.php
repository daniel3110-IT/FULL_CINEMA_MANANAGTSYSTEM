<?php

/**
 * Rev. 109: View admin_site_map — unified employee facility view
 * "Geländeplan & Grundrisse" (Haustechnik & Gelände).
 *
 * Merges the former split site-plan / floor-plan image lists into ONE
 * cohesive interactive map (Mitarbeiteransicht): outdoor grounds (4.5 ha)
 * plus every indoor level UG -3 … 3. OG with seamless floor switching,
 * zoom/pan, room inspector and the four employee security layers
 * (gate · lock · core · escape).
 *
 * @var array<int,string> $maps (kept for backward compatibility)
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

require_once __DIR__ . '/../includes/interactive-map/map-renderer.php';

if (empty($inAdminShell)) {
    echo ch_page_header(__t('Geländeplan & Grundrisse', 'Site & floor plans'));
}
?>
<div class="ch-container ch-stack">
    <section class="ch-card imap-shell" aria-labelledby="sm-map-title">
        <h2 class="ch-subtitle" id="sm-map-title">
            <?= icon('cin') ?> <?= e(__t(
                'Geländeplan & Grundrisse — Mitarbeiter-Ansicht',
                'Site & floor plans — employee view'
            )) ?>
        </h2>
        <p class="ch-text-muted">
            <?= e(__t(
                'Einheitliche interaktive Karte: Außenanlage (4,5 ha) und alle Innenebenen (UG -3 bis 3. OG) '
                . 'mit nahtlosem Etagenwechsel, Raum-Inspektor und Sicherheits-Layern '
                . '(Tore, Schleusen, F90, Fluchtwege).',
                'Unified interactive map: outdoor grounds (4.5 ha) and all indoor levels (UG -3 to 3. OG) '
                . 'with seamless floor switching, room inspector and security layers '
                . '(gates, locks, F90, escape routes).'
            )) ?>
        </p>
        <?php imap_render(['mode' => 'employee']); ?>
    </section>

    <nav class="ch-stack-inline" style="display:flex;flex-wrap:wrap;gap:.5rem">
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_facility')) ?>">
            <?= e(__t('Haustechnik', 'Facility management')) ?>
        </a>
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_parking')) ?>">
            <?= e(__t('Parkplatzverwaltung', 'Parking management')) ?>
        </a>
        <a class="ch-btn ch-btn--small" href="<?= e(seite('facility_map')) ?>">
            <?= e(__t('Lageplan & Grundrisse (Start & Übersicht)', 'Site & floor plans (Start & Overview)')) ?>
        </a>
    </nav>
</div>
