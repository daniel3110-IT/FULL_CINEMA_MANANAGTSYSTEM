<?php

/**
 * View: gallery (Rev. 48, M1 – Fotogalerie) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/gallery.php).
 */

declare(strict_types=1);

/** Localized field of an entry (content DE/EN; EN falls back to DE when empty). */
$galerieWort = static function (array $e, string $feld): string {
    $de = (string)($e[$feld . '_de'] ?? '');
    $en = (string)($e[$feld . '_en'] ?? '');
    return __t($de, $en !== '' ? $en : $de);
};

/** Mandatory alt text (a11y): localized title, generic fallback when empty. */
$galerieAlt = static function (array $e) use ($galerieWort): string {
    $titel = $galerieWort($e, 'titel');
    return $titel !== '' ? $titel : __t('Foto aus der CINEHAUS-Galerie', 'Photo from the CINEHAUS gallery');
};
?>
<h1 class="ch-title"><?= e(__t('Fotogalerie', 'Photo gallery')) ?></h1>

<?php if ($detail !== null) : ?>
    <p class="ch-text-muted">
        <?= e(__t('Einzelansicht – zurück zur Übersicht:', 'Single view – back to the overview:')) ?>
    </p>
    <figure class="ch-photo ch-photo--detail">
        <picture>
            <?php if (!empty($detail['webp'])) : ?>
                <source srcset="<?= e(GALERIE_WEB . $detail['webp']) ?>" type="image/webp">
            <?php endif; ?>
            <img class="ch-photo__bild" src="<?= e(GALERIE_WEB . $detail['datei']) ?>"
                 alt="<?= e($galerieAlt($detail)) ?>" loading="lazy" decoding="async">
        </picture>
        <?php $detailTitel = $galerieWort($detail, 'titel'); $detailText = $galerieWort($detail, 'text'); ?>
        <?php if ($detailTitel !== '' || $detailText !== '') : ?>
            <figcaption class="ch-photo__text">
                <?php if ($detailTitel !== '') : ?><span class="ch-photo__titel"><?= e($detailTitel) ?></span><?php endif; ?>
                <?php if ($detailText !== '') : ?><span class="ch-photo__beschreibung"><?= e($detailText) ?></span><?php endif; ?>
            </figcaption>
        <?php endif; ?>
    </figure>
    <p><a class="ch-btn" href="<?= e(seite('gallery')) ?>"><?= e(__t('← Zur Galerie', '← Back to gallery')) ?></a></p>
<?php elseif ($bildId !== '') : ?>
    <div class="ch-alert ch-alert--error" role="alert">
        <?= e(__t('Dieses Bild wurde nicht gefunden oder ist nicht mehr aktiv.', 'This photo was not found or is no longer active.')) ?>
    </div>
    <p><a class="ch-btn" href="<?= e(seite('gallery')) ?>"><?= e(__t('← Zur Galerie', '← Back to gallery')) ?></a></p>
<?php elseif ($eintraege === []) : ?>
    <div class="ch-empty">
        <span class="ch-empty__icon" aria-hidden="true"><?= icon('image') ?></span>
        <span class="ch-empty__titel"><?= e(__t('Noch keine Fotos in der Galerie', 'No photos in the gallery yet')) ?></span>
        <span class="ch-empty__text">
            <?= e(__t('Das Admin-Interface lädt Bilder unter Admin-Interface → Fotogalerie hoch.', 'Admin Interface uploads images under Admin Interface → Photo gallery.')) ?>
        </span>
    </div>
<?php else : ?>
    <p class="ch-text-muted">
        <?= e(__t(
            'Eindrücke aus dem CINEHAUS – Saal, Foyer und Veranstaltungen.',
            'Impressions from CINEHAUS – auditorium, foyer and events.'
        )) ?>
    </p>
    <div class="ch-photo-grid">
        <?php foreach ($eintraege as $e) : ?>
            <?php $titel = $galerieWort($e, 'titel'); $text = $galerieWort($e, 'text'); ?>
            <figure class="ch-photo">
                <a class="ch-photo__link" href="<?= e(seite('gallery', ['bild' => $e['id']])) ?>"
                   data-gal-lightbox="<?= e(GALERIE_WEB . $e['datei']) ?>"
                   data-gal-title="<?= e($galerieAlt($e)) ?>">
                    <picture>
                        <?php if (!empty($e['webp'])) : ?>
                            <source srcset="<?= e(GALERIE_WEB . $e['webp']) ?>" type="image/webp">
                        <?php endif; ?>
                        <img class="ch-photo__bild" src="<?= e(GALERIE_WEB . $e['datei']) ?>"
                             alt="<?= e($galerieAlt($e)) ?>" loading="lazy" decoding="async">
                    </picture>
                </a>
                <?php if ($titel !== '' || $text !== '') : ?>
                    <figcaption class="ch-photo__text">
                        <?php if ($titel !== '') : ?><span class="ch-photo__titel"><?= e($titel) ?></span><?php endif; ?>
                        <?php if ($text !== '') : ?><span class="ch-photo__beschreibung"><?= e($text) ?></span><?php endif; ?>
                    </figcaption>
                <?php endif; ?>
            </figure>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php /* Rev. 104: lightbox preview for gallery photos (same script as the management gallery). */ ?>
<?php $vGalLb = (int)(@filemtime(__DIR__ . '/../assets/js/gallery_lightbox.js') ?: 1); ?>
<script src="assets/js/gallery_lightbox.js?v=<?= $vGalLb ?>" defer></script>
