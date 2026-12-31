<?php

/**
 * Rev. 108+: View admin_facility — facility/room overview.
 * @var array<string,int> $stats
 * @var array<int,array<string,mixed>> $rooms
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

if (empty($inAdminShell)) {
    echo ch_page_header(__t('Haustechnik', 'Facility Management'));
}
?>
<div class="ch-container ch-stack">
    <div class="ch-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem">
        <div class="ch-card"><div class="ch-kpi"><?= (int)($stats['rooms_total'] ?? 0) ?></div>
            <div><?= e(__t('Räume', 'Rooms')) ?></div></div>
        <div class="ch-card"><div class="ch-kpi"><?= (int)($stats['open_tasks'] ?? 0) ?></div>
            <div><?= e(__t('Offene Wartungen', 'Open tasks')) ?></div></div>
        <div class="ch-card"><div class="ch-kpi"><?= (int)($stats['equipment_issues'] ?? 0) ?></div>
            <div><?= e(__t('Geräteprobleme', 'Equipment issues')) ?></div></div>
        <div class="ch-card"><div class="ch-kpi"><?= (int)($stats['parking_total'] ?? 0) ?></div>
            <div><?= e(__t('Parkplätze', 'Parking spaces')) ?></div></div>
    </div>

    <nav class="ch-stack" style="display:flex;flex-wrap:wrap;gap:.5rem">
        <a class="ch-btn" href="<?= e(seite('admin_maintenance')) ?>"><?= e(__t('Wartung', 'Maintenance')) ?></a>
        <a class="ch-btn" href="<?= e(seite('admin_equipment')) ?>"><?= e(__t('Ausstattung', 'Equipment')) ?></a>
        <a class="ch-btn" href="<?= e(seite('admin_parking')) ?>"><?= e(__t('Parkplatz', 'Parking')) ?></a>
        <a class="ch-btn" href="<?= e(seite('admin_site_map')) ?>"><?= e(__t('Geländeplan', 'Site Map')) ?></a>
        <a class="ch-btn" href="<?= e(seite('admin_floor_plans')) ?>"><?= e(__t('Grundrisse', 'Floor Plans')) ?></a>
    </nav>

    <section class="ch-card vm-shell" aria-labelledby="fac-map-title">
        <h2 class="ch-subtitle" id="fac-map-title">
            <?= e(__t('Interaktiver Lageplan', 'Interactive facility map')) ?>
        </h2>
        <p class="ch-text-muted">
            <?= e(__t(
                'Einheitliche Karte wie in der Galerie: Ebenen umschalten, Räume anklicken, 2D/3D-Ansicht.',
                'Unified map like in the gallery: switch layers, click rooms, toggle 2D/3D view.'
            )) ?>
        </p>
        <?php require_once __DIR__ . '/../includes/vector_map_component.php'; ?>
        <?php vector_map_render(['mode' => 'employee']); ?>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Räume', 'Rooms')) ?></h2>
        <?php if ($rooms === []): ?>
            <p><?= e(__t('Keine Räume erfasst.', 'No rooms recorded.')) ?></p>
        <?php else: ?>
            <table class="ch-table">
                <thead><tr><th><?= e(__t('Nr.', 'No.')) ?></th><th><?= e(__t('Name', 'Name')) ?></th>
                    <th><?= e(__t('Typ', 'Type')) ?></th><th><?= e(__t('Etage', 'Floor')) ?></th>
                    <th>m&sup2;</th><th><?= e(__t('Zugang', 'Access')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($rooms as $r): ?>
                    <tr>
                        <td><?= e((string)$r['room_number']) ?></td>
                        <td><?= e((string)$r['name']) ?></td>
                        <td><?= e((string)$r['room_type']) ?></td>
                        <td><?= (int)$r['floor_level'] ?></td>
                        <td><?= e((string)($r['area_sqm'] ?? '-')) ?></td>
                        <td><?= e((string)$r['access_level']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
