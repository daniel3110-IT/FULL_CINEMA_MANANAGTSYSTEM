<?php

/**
 * View: gallery_vector_map (Rev. 103) — Galerie → Interaktiver Kino-Lageplan.
 * Variables: $vectorRooms, $vectorRoomStaff, $vectorStaffCounts, $vectorSvgEg/
 * $vectorSvgOg from controllers/gallery_vector_map.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/interactive-map/map-renderer.php';
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Galerie – Interaktiver Kino-Lageplan', 'Gallery – Interactive cinema map')) ?></h1>
<?php endif; ?>

<nav class="gal-subnav" aria-label="<?= e(__t('Galerie-Unterkategorien', 'Gallery subcategories')) ?>">
    <a class="ch-btn ch-btn--small ch-btn--primary" href="<?= e(seite('gallery_vector_map')) ?>">
        <?= icon('cin') ?>
        <?= e(__t('Interaktiver Kino-Lageplan (Vector Map)', 'Interactive cinema map (Vector Map)')) ?>
    </a>
    <a class="ch-btn ch-btn--small" href="<?= e(seite('gallery_vectorcraft')) ?>">
        <?= icon('image') ?> <?= e(__t('VectorCraft – Technik-Grafiken', 'VectorCraft – technical diagrams')) ?>
    </a>
    <a class="ch-btn ch-btn--small" href="<?= e(seite('gallery_photocraft')) ?>">
        <?= icon('image') ?> <?= e(__t('PhotoCraft – Kino-Impressionen', 'PhotoCraft – cinema impressions')) ?>
    </a>
    <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_gallery')) ?>">
        <?= icon('edit') ?> <?= e(__t('Fotogalerie verwalten', 'Manage photo gallery')) ?>
    </a>
</nav>

<section class="ch-card ch-mb vm-shell" aria-labelledby="vm-title">
    <h2 class="ch-card__title" id="vm-title">
        <?= icon('cin') ?> <?= e(__t(
            '2D-Vektor-Lageplan – Multiplex-Komplex',
            '2D vector floor plan – multiplex complex'
        )) ?>
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'UNIC Cinema Design Guidelines & MVStättV – Erdgeschoss (Foyer, Erlebniszonen, Säle 1–5) '
            . 'und Obergeschoss (Vorführraum, Technik, Verwaltung).',
            'UNIC cinema design guidelines & German MVStättV – ground floor (foyer, experience zones, '
            . 'halls 1–5) and upper floor (projection, technical, administration).'
        )) ?>
    </p>

    <?php // Rev. 109: unified employee facility map (UG -3 … 3. OG + security layers). ?>
    <?php imap_render(['mode' => 'employee']); ?>
</section>
