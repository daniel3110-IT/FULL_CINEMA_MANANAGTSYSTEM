<?php

/**
 * View: gallery_vectorcraft (Rev. 103) — Galerie → VectorCraft
 * (Architektur- & Technik-Vektorgrafiken).
 * Variables: $vectorcraftItems from controllers/gallery_vectorcraft.php.
 */

declare(strict_types=1);
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Galerie – VectorCraft', 'Gallery – VectorCraft')) ?></h1>
<?php endif; ?>

<nav class="gal-subnav" aria-label="<?= e(__t('Galerie-Unterkategorien', 'Gallery subcategories')) ?>">
    <a class="ch-btn ch-btn--small" href="<?= e(seite('gallery_vector_map')) ?>">
        <?= icon('map-pin') ?>
        <?= e(__t('Interaktiver Kino-Lageplan (Vector Map)', 'Interactive cinema map (Vector Map)')) ?>
    </a>
    <a class="ch-btn ch-btn--small ch-btn--primary" href="<?= e(seite('gallery_vectorcraft')) ?>">
        <?= icon('image') ?> <?= e(__t('VectorCraft – Technik-Grafiken', 'VectorCraft – technical diagrams')) ?>
    </a>
    <a class="ch-btn ch-btn--small" href="<?= e(seite('gallery_photocraft')) ?>">
        <?= icon('image') ?> <?= e(__t('PhotoCraft – Kino-Impressionen', 'PhotoCraft – cinema impressions')) ?>
    </a>
</nav>

<section class="ch-card ch-mb" aria-labelledby="vc-title">
    <h2 class="ch-card__title" id="vc-title">
        <?= icon('image') ?> <?= e(__t(
            'VectorCraft – Architektur- & Technik-Vektorgrafiken',
            'VectorCraft – architecture & technical vector graphics'
        )) ?>
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Präzise SVG-Schemata für Saal-Querschnitt, Brandschutz, Kinotechnik-Signalfluss und Besucherströme. '
            . 'Klick öffnet die Vollbild-Ansicht.',
            'Crisp SVG schematics for auditorium cross-section, fire safety, cinema signal flow and visitor flows. '
            . 'Click to open the full-screen view.'
        )) ?>
    </p>

    <div class="gal-grid">
        <?php foreach ($vectorcraftItems as $it) : ?>
            <figure class="gal-card">
                <a class="gal-card__link" href="<?= e((string)$it['file']) ?>" target="_blank" rel="noopener noreferrer"
                   data-gal-lightbox="<?= e((string)$it['file']) ?>"
                   data-gal-title="<?= e(__t((string)$it['de'], (string)$it['en'])) ?>">
                    <img class="gal-card__img" src="<?= e((string)$it['file']) ?>"
                         alt="<?= e(__t((string)$it['de'], (string)$it['en'])) ?>"
                         loading="lazy" decoding="async">
                </a>
                <figcaption class="gal-card__caption">
                    <span class="gal-card__title"><?= e(__t((string)$it['de'], (string)$it['en'])) ?></span>
                    <span class="gal-card__desc"><?= e(__t((string)$it['desc_de'], (string)$it['desc_en'])) ?></span>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
</section>

<?php $vGalLb = (int)(@filemtime(__DIR__ . '/../assets/js/gallery_lightbox.js') ?: 1); ?>
<script src="assets/js/gallery_lightbox.js?v=<?= $vGalLb ?>" defer></script>
