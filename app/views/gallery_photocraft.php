<?php

/**
 * View: gallery_photocraft (Rev. 103) — Galerie → PhotoCraft
 * (Kino-Impressionen, Säle & Technik).
 * Variables: $photocraftItems, $photocraftKategorien, $photocraftKat.
 */

declare(strict_types=1);
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Galerie – PhotoCraft', 'Gallery – PhotoCraft')) ?></h1>
<?php endif; ?>

<nav class="gal-subnav" aria-label="<?= e(__t('Galerie-Unterkategorien', 'Gallery subcategories')) ?>">
    <a class="ch-btn ch-btn--small" href="<?= e(seite('gallery_vector_map')) ?>">
        <?= icon('map-pin') ?>
        <?= e(__t('Interaktiver Kino-Lageplan (Vector Map)', 'Interactive cinema map (Vector Map)')) ?>
    </a>
    <a class="ch-btn ch-btn--small" href="<?= e(seite('gallery_vectorcraft')) ?>">
        <?= icon('image') ?> <?= e(__t('VectorCraft – Technik-Grafiken', 'VectorCraft – technical diagrams')) ?>
    </a>
    <a class="ch-btn ch-btn--small ch-btn--primary" href="<?= e(seite('gallery_photocraft')) ?>">
        <?= icon('image') ?> <?= e(__t('PhotoCraft – Kino-Impressionen', 'PhotoCraft – cinema impressions')) ?>
    </a>
</nav>

<section class="ch-card ch-mb" aria-labelledby="pc-title">
    <h2 class="ch-card__title" id="pc-title">
        <?= icon('image') ?> <?= e(__t(
            'PhotoCraft – Kino-Impressionen, Säle & Technik',
            'PhotoCraft – cinema impressions, auditoria & technology'
        )) ?>
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Showcase-Motive aus allen Bereichen des Multiplex – auch gespiegelt in Nextcloud '
            . '(07_All_Staff_General / 06_Marketing_Premieres).',
            'Showcase imagery from all multiplex areas – also mirrored into Nextcloud '
            . '(07_All_Staff_General / 06_Marketing_Premieres).'
        )) ?>
    </p>

    <div class="vm-layers" role="group" aria-label="<?= e(__t('Kategoriefilter', 'Category filter')) ?>">
        <a class="ch-btn ch-btn--small<?= $photocraftKat === '' ? ' ch-btn--primary' : '' ?>"
           href="<?= e(seite('gallery_photocraft')) ?>">
            <?= e(__t('Alle Kategorien', 'All categories')) ?>
        </a>
        <?php foreach ($photocraftKategorien as $catKey => [$catDe, $catEn]) : ?>
            <a class="ch-btn ch-btn--small<?= $photocraftKat === $catKey ? ' ch-btn--primary' : '' ?>"
               href="<?= e(seite('gallery_photocraft') . '&kat=' . rawurlencode((string)$catKey)) ?>">
                <?= e(__t($catDe, $catEn)) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="gal-grid">
        <?php foreach ($photocraftItems as $it) : ?>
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
