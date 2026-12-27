<?php

/**
 * View: gallery_vector_map (Rev. 103) — Galerie → Interaktiver Kino-Lageplan.
 * Variables: $vectorRooms, $vectorRoomStaff, $vectorStaffCounts, $vectorSvgEg/
 * $vectorSvgOg from controllers/gallery_vector_map.php.
 */

declare(strict_types=1);

$vmDataJson = json_encode([
    'rooms' => $vectorRooms,
    'staff' => $vectorRoomStaff,
    'svg'   => ['eg' => $vectorSvgEg, 'og' => $vectorSvgOg],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$vVmJs = (int)(@filemtime(__DIR__ . '/../assets/js/vector_map.js') ?: 1);
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Galerie – Interaktiver Kino-Lageplan', 'Gallery – Interactive cinema map')) ?></h1>
<?php endif; ?>

<nav class="gal-subnav" aria-label="<?= e(__t('Galerie-Unterkategorien', 'Gallery subcategories')) ?>">
    <a class="ch-btn ch-btn--small ch-btn--primary" href="<?= e(seite('gallery_vector_map')) ?>">
        <?= icon('map-pin') ?>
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
        <?= icon('map-pin') ?> <?= e(__t(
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

    <div class="vm-toolbar" role="toolbar" aria-label="<?= e(__t('Kartensteuerung', 'Map controls')) ?>">
        <div class="vm-toolbar__group" role="group" aria-label="<?= e(__t('Etage', 'Floor')) ?>">
            <button type="button" class="ch-btn ch-btn--small vm-btn is-active" data-vm-floor="eg">
                <?= e(__t('Erdgeschoss: Foyer, Erlebniszonen & Säle', 'Ground floor: foyer, zones & halls')) ?>
            </button>
            <button type="button" class="ch-btn ch-btn--small vm-btn" data-vm-floor="og">
                <?= e(__t(
                    'Obergeschoss: Vorführraum, Technik & Verwaltung',
                    'Upper floor: projection, tech & admin'
                )) ?>
            </button>
        </div>
        <div class="vm-toolbar__group" role="group" aria-label="<?= e(__t('Zoom', 'Zoom')) ?>">
            <button type="button" class="ch-btn ch-btn--small vm-btn" data-vm-zoom="in"
                    aria-label="<?= e(__t('Vergrößern', 'Zoom in')) ?>">+</button>
            <button type="button" class="ch-btn ch-btn--small vm-btn" data-vm-zoom="out"
                    aria-label="<?= e(__t('Verkleinern', 'Zoom out')) ?>">−</button>
            <button type="button" class="ch-btn ch-btn--small vm-btn" data-vm-reset>
                <?= e(__t('Ansicht zurücksetzen', 'Reset view')) ?>
            </button>
        </div>
    </div>

    <div class="vm-layers" role="group" aria-label="<?= e(__t('Ebenen', 'Layers')) ?>">
        <button type="button" class="ch-btn ch-btn--small vm-layer is-active" data-vm-layer="all">
            <?= e(__t('Alle Zonen', 'All zones')) ?>
        </button>
        <button type="button" class="ch-btn ch-btn--small vm-layer" data-vm-layer="halls">
            <?= e(__t('Kinosäle & Bestuhlung', 'Auditoria & seating')) ?>
        </button>
        <button type="button" class="ch-btn ch-btn--small vm-layer" data-vm-layer="gastro">
            <?= e(__t('Gastro, Bar, Shop & Lounges', 'Gastro, bar, shop & lounges')) ?>
        </button>
        <button type="button" class="ch-btn ch-btn--small vm-layer" data-vm-layer="escape">
            <?= e(__t('Flucht- & Rettungswege', 'Escape & rescue routes')) ?>
        </button>
        <button type="button" class="ch-btn ch-btn--small vm-layer" data-vm-layer="tech">
            <?= e(__t('Technik & Projektion', 'Technology & projection')) ?>
        </button>
        <button type="button" class="ch-btn ch-btn--small vm-layer" data-vm-layer="staff">
            <?= e(__t('Live-Personalbesetzung', 'Live staffing')) ?>
        </button>
    </div>

    <div class="vm-canvas-wrap">
        <div id="vm-canvas" class="vm-canvas" aria-live="polite">
            <img class="vm-fallback" src="<?= e($vectorSvgEg) ?>"
                 alt="<?= e(__t('Kino-Lageplan Erdgeschoss', 'Cinema floor plan ground floor')) ?>">
        </div>
        <aside class="vm-inspector" id="vm-inspector" hidden
               aria-label="<?= e(__t('Raum-Inspektor', 'Room inspector')) ?>">
            <button type="button" class="vm-inspector__close ch-btn ch-btn--small" data-vm-close
                    aria-label="<?= e(__t('Schließen', 'Close')) ?>">×</button>
            <h3 class="vm-inspector__title" id="vm-insp-title"></h3>
            <p class="vm-inspector__desc" id="vm-insp-desc"></p>
            <dl class="vm-inspector__facts" id="vm-insp-facts"></dl>
            <p class="vm-inspector__staff" id="vm-insp-staff"></p>
        </aside>
    </div>

    <p class="ch-text-muted vm-hint">
        <?= e(__t(
            'Raum anklicken für Spezifikationen und Live-Besetzung · Ziehen zum Verschieben · '
            . 'Mausrad/Buttons zum Zoomen.',
            'Click a room for specs and live staffing · drag to pan · mouse wheel/buttons to zoom.'
        )) ?>
    </p>
</section>

<script id="vm-data" type="application/json"><?= $vmDataJson ?></script>
<script src="assets/js/vector_map.js?v=<?= $vVmJs ?>" defer></script>
