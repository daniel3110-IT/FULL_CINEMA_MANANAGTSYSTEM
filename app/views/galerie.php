<?php

/**
 * View: galerie (Rev. 105) — public Gallery with 5 subcategories.
 * Variables from controllers/GalerieController.php: $galerieTabs, $galerieTab,
 * $galerieZones, $galerieHalls, $galerieFoyer, $galerieGastro, $galerieTech.
 */

declare(strict_types=1);

// Rev. 109: unified interactive map component (visitor mode) — all map assets
// live in app/assets/interactive-map/ (map-base.css, map-icons/layers/core/ui.js).
require_once __DIR__ . '/../includes/interactive-map/map-renderer.php';
?>
<h1 class="ch-title"><?= e(__t('Galerie', 'Gallery')) ?></h1>
<p class="cg-lead">
    <?= e(__t(
        'Ein Blick hinter die Kulissen: interaktiver 2D-Lageplan (Map), Kinosäle, Foyer, Bar & Lounge, Saaltechnik und Fotogalerie.',
        'A look behind the scenes: interactive 2D floor plan (map), auditoriums, foyer, bar & lounge, hall technology and photo gallery.'
    )) ?>
</p>

<nav class="cg-tabs" aria-label="<?= e(__t('Galerie-Unterkategorien', 'Gallery subcategories')) ?>">
    <?php foreach ($galerieTabs as $tabKey => $tab) : ?>
        <a class="cg-tabs__pill<?= $tabKey === $galerieTab ? ' is-active' : '' ?>"
           href="<?= e(seite('galerie', ['tab' => $tabKey])) ?>"
           <?= $tabKey === $galerieTab ? 'aria-current="page"' : '' ?>>
            <?= icon($tab['icon']) ?> <?= e($tab['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($galerieTab === 'lageplan') : ?>
<section class="cg-panel" id="gal-panel-lageplan"
         aria-label="<?= e(__t('Interaktiver 2D-Kino-Lageplan', 'Interactive 2D cinema floor plan')) ?>">
    <?php // Rev. 109: unified interactive map (visitor mode) — Lageplan (Map). ?>
    <div class="imap-shell">
        <?php imap_render(['mode' => 'visitor']); ?>
    </div>

    <?php // Rev. 107: dynamic auditorium panel (all halls synced from the DB). ?>
    <?php if (!empty($galerieSaele)) : ?>
    <div class="cg-map__halls" aria-label="<?= e(__t('Kinosäle (dynamisch)', 'Auditoriums (dynamic)')) ?>">
        <h2 class="ch-subtitle"><?= e(__t('Kinosäle & Etagen (aus der Datenbank)', 'Auditoriums & floors (from database)')) ?></h2>
        <div class="cg-grid cg-grid--halls">
            <?php foreach ($galerieSaele as $saal) : ?>
                <article class="cg-card">
                    <h3 class="cg-card__title">
                        <?= saal_farbchip((string)$saal['name']) ?> <?= e((string)$saal['name']) ?>
                    </h3>
                    <p class="cg-card__desc"><?= e((string)$saal['typ_label']) ?></p>
                    <dl class="cg-card__specs">
                        <dt><?= e(__t('Plätze', 'Seats')) ?></dt><dd><?= (int)$saal['capacity'] ?></dd>
                        <dt><?= e(__t('Formate', 'Formats')) ?></dt><dd><?= e((string)$saal['formats']) ?></dd>
                    </dl>
                    <p class="cg-crosslinks">
                        <a class="ch-btn ch-btn--small" href="<?= e(seite('screening')) ?>">
                            <?= e(__t('Vorstellungen', 'Showtimes')) ?> →
                        </a>
                    </p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>
<?php elseif ($galerieTab === 'fotogalerie') : ?>
<section class="cg-panel" id="gal-panel-fotogalerie"
         aria-label="<?= e(__t('Fotogalerie', 'Photo gallery')) ?>">
    <p class="cg-lead">
        <?= e(__t(
            'Eindrücke aus dem CINEHAUS – Saal, Foyer und Veranstaltungen.',
            'Impressions from CINEHAUS – auditorium, foyer and events.'
        )) ?>
    </p>
    <?php if (($galerieFotos ?? []) === []) : ?>
        <div class="cg-photo-empty">
            <p><?= e(__t('Noch keine Fotos in der Galerie.', 'No photos in the gallery yet.')) ?></p>
        </div>
    <?php else : ?>
        <div class="cg-photo-grid">
            <?php foreach ($galerieFotos as $foto) :
                $tDe = (string)($foto['titel_de'] ?? '');
                $tEn = (string)($foto['titel_en'] ?? '');
                $fTitel = __t($tDe, $tEn !== '' ? $tEn : $tDe);
                $xDe = (string)($foto['text_de'] ?? '');
                $xEn = (string)($foto['text_en'] ?? '');
                $fText = __t($xDe, $xEn !== '' ? $xEn : $xDe);
                $fAlt = $fTitel !== ''
                    ? $fTitel
                    : __t('Foto aus der CINEHAUS-Galerie', 'Photo from the CINEHAUS gallery');
            ?>
            <figure class="cg-photo">
                <a class="cg-photo__link" href="<?= e(seite('gallery', ['bild' => (string)$foto['id']])) ?>"
                   data-gal-lightbox="<?= e(GALERIE_WEB . $foto['datei']) ?>"
                   data-gal-title="<?= e($fAlt) ?>">
                    <picture>
                        <?php if (!empty($foto['webp'])) : ?>
                            <source srcset="<?= e(GALERIE_WEB . $foto['webp']) ?>" type="image/webp">
                        <?php endif; ?>
                        <img class="cg-photo__img" src="<?= e(GALERIE_WEB . $foto['datei']) ?>"
                             alt="<?= e($fAlt) ?>" loading="lazy" decoding="async">
                    </picture>
                </a>
                <?php if ($fTitel !== '' || $fText !== '') : ?>
                    <figcaption class="cg-photo__cap">
                        <?php if ($fTitel !== '') : ?><span class="cg-photo__title"><?= e($fTitel) ?></span><?php endif; ?>
                        <?php if ($fText !== '') : ?><span class="cg-photo__desc"><?= e($fText) ?></span><?php endif; ?>
                    </figcaption>
                <?php endif; ?>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php $vGalLb = (int)(@filemtime(__DIR__ . '/../assets/js/gallery_lightbox.js') ?: 1); ?>
        <script src="assets/js/gallery_lightbox.js?v=<?= $vGalLb ?>" defer></script>
    <?php endif; ?>
</section>
<?php elseif ($galerieTab === 'marketing') : ?>
<section class="cg-panel" id="gal-panel-marketing"
         aria-label="<?= e(__t('Marketing & Maskottchen', 'Marketing & Mascots')) ?>">
    <p class="cg-lead">
        <?= e(__t(
            'Fake-Brand-Logos, CineOwl-Maskottchen und Poster-Vorlagen aus dem Marketing-System.',
            'Fake-brand logos, the CineOwl mascot and poster templates from the marketing system.'
        )) ?>
    </p>
    <?php if (($galerieMarketing ?? []) === []) : ?>
        <div class="cg-photo-empty">
            <p><?= e(__t('Noch keine Marketing-Bilder vorhanden.', 'No marketing images yet.')) ?></p>
        </div>
    <?php else : ?>
        <div class="cg-photo-grid">
            <?php foreach ($galerieMarketing as $mk) : ?>
            <figure class="cg-photo">
                <a class="cg-photo__link" href="<?= e((string)$mk['file']) ?>"
                   data-gal-lightbox="<?= e((string)$mk['file']) ?>"
                   data-gal-title="<?= e((string)$mk['title']) ?>">
                    <img class="cg-photo__img" src="<?= e((string)$mk['file']) ?>"
                         alt="<?= e((string)$mk['title']) ?>" loading="lazy" decoding="async">
                </a>
                <figcaption class="cg-photo__cap">
                    <span class="cg-photo__title"><?= e((string)$mk['title']) ?></span>
                    <span class="cg-photo__desc"><?= e((string)$mk['cat']) ?></span>
                </figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php $vGalLb2 = (int)(@filemtime(__DIR__ . '/../assets/js/gallery_lightbox.js') ?: 1); ?>
        <script src="assets/js/gallery_lightbox.js?v=<?= $vGalLb2 ?>" defer></script>
    <?php endif; ?>
</section>
<?php else : ?>
<?php
$galCards = match ($galerieTab) {
    'kinosaele'   => $galerieHalls,
    'foyer'       => $galerieFoyer,
    'gastronomie' => $galerieGastro,
    default       => $galerieTech,
};
$galLead = match ($galerieTab) {
    'kinosaele'   => __t(
        'Alle Säle unseres Hauses – vom kleinen Saal über IMAX bis zur Luxus-Lounge (wie im Saalplan).',
        'Every auditorium in the house – from small halls via IMAX to the luxury lounge (same as the seating chart).'
    ),
    'foyer'       => __t(
        'Ankommen, durchatmen, Vorfreude genießen – unser Foyer vor dem Film.',
        'Arrive, unwind, enjoy the anticipation – our foyer before the film.'
    ),
    'gastronomie' => __t(
        'Restaurant & Bar & Lounge: Kulinarik, Cocktails, Longdrinks und Snacks für den perfekten Filmabend.',
        'Restaurant & Bar & Lounge: culinary, cocktails, long drinks and snacks for the perfect cinema evening.'
    ),
    default       => __t(
        'Vorführraum, Dolby-Atmos-Technik und IT – das Herzstück des Hauses.',
        'Projection room, Dolby Atmos technology and IT – the beating heart of the house.'
    ),
};
?>
<section class="cg-panel" id="gal-panel-<?= e($galerieTab) ?>"
         aria-label="<?= e($galerieTabs[$galerieTab]['label']) ?>">
    <p class="cg-lead"><?= e($galLead) ?></p>
    <?php if ($galerieTab === 'kinosaele' && !empty($galerieSaele)) : ?>
        <?php // Rev. 106b: Saalplan seat-class legend now lives directly in the
              // Kinosäle & Lounges tab (Standard · Komfort · Loge · Lounge ·
              // Pärchensitz +4,00 € Zuschlag) — the Info menu Saalplan entry
              // was removed. Same source as seating_chart (seat_classes). ?>
        <?php if (($galerieSitzklassen ?? []) !== []) : ?>
            <?php require_once __DIR__ . '/../includes/seating_legend.php'; ?>
            <?= sitz_legende_rendern($galerieSitzklassen, $galeriePaarZuschlag, false) ?>
        <?php endif; ?>
        <div class="cg-grid cg-grid--halls">
            <?php foreach ($galerieSaele as $saal) : ?>
                <article class="cg-card">
                    <h2 class="cg-card__title">
                        <?= saal_farbchip((string)$saal['name']) ?> <?= e((string)$saal['name']) ?>
                    </h2>
                    <p class="cg-card__desc">
                        <?= e((string)$saal['typ_label']) ?> · <?= e((string)$saal['desc']) ?>
                    </p>
                    <dl class="cg-card__specs">
                        <dt><?= e(__t('Typ', 'Type')) ?></dt><dd><?= e((string)$saal['typ_label']) ?></dd>
                        <dt><?= e(__t('Formate', 'Formats')) ?></dt><dd><?= e((string)$saal['formats']) ?></dd>
                        <dt><?= e(__t('Plätze', 'Seats')) ?></dt>
                        <dd><?= (int)$saal['capacity'] > 0 ? (int)$saal['capacity'] : '–' ?></dd>
                        <?php if (!empty($saal['lage'])) : ?>
                            <dt><?= e(__t('Lage', 'Location')) ?></dt><dd><?= e((string)$saal['lage']) ?></dd>
                        <?php endif; ?>
                    </dl>
                    <?php if ((string)($saal['plan'] ?? '') !== '') : ?>
                        <img class="cg-hallplan" src="<?= e((string)$saal['plan']) ?>"
                             alt="<?= e(__t('Sitzplan', 'Seating plan')) ?> <?= e((string)$saal['name']) ?>"
                             loading="lazy" decoding="async">
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="cg-crosslinks">
            <a class="ch-btn ch-btn--small" href="<?= e(seite('seating_chart')) ?>">
                <?= icon('seat') ?> <?= e(__t('Zum großen Saalplan', 'To the full seating chart')) ?>
            </a>
        </p>
    <?php else : ?>
        <div class="cg-grid">
            <?php foreach ($galCards as $card) : ?>
                <article class="cg-card">
                    <h2 class="cg-card__title"><?= e(__t($card['title_de'], $card['title_en'])) ?></h2>
                    <p class="cg-card__desc"><?= e(__t($card['desc_de'], $card['desc_en'])) ?></p>
                    <dl class="cg-card__specs">
                        <?php foreach ($card['specs'] as $spec) : ?>
                            <dt><?= e(__t($spec[0], $spec[1])) ?></dt>
                            <dd><?= e($spec[2]) ?></dd>
                        <?php endforeach; ?>
                    </dl>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($galerieTab === 'gastronomie') : ?>
        <p class="cg-crosslinks">
            <a class="ch-btn ch-btn--small ch-btn--primary" href="<?= e(seite('gastronomie')) ?>">
                <?= icon('drink') ?> <?= e(__t('Zum Restaurant', 'To the restaurant')) ?>
            </a>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('bar')) ?>">
                <?= icon('cocktail') ?> <?= e(__t('Zur Bar & Lounge', 'To the bar & lounge')) ?>
            </a>
        </p>
    <?php endif; ?>
</section>
<?php endif; ?>

<div class="cg-crosslinks">
    <a class="ch-btn ch-btn--small" href="<?= e(seite('gallery')) ?>">
        <?= icon('image') ?> <?= e(__t('Fotogalerie', 'Photo gallery')) ?>
    </a>
    <a class="ch-btn ch-btn--small" href="<?= e(seite('seating_chart')) ?>">
        <?= icon('seat') ?> <?= e(__t('Saalplan', 'Seating chart')) ?>
    </a>
</div>
