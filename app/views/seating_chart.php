<?php

/**
 * View: seating_chart (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/seating_chart.php).
 */

require_once __DIR__ . '/../includes/media_paths.php';

?>
<h1 class="ch-title">Saalplan</h1>
<p class="ch-text-muted">Sitzplätze mit Kategorien (Standard → Komfort → Loge → Lounge) und Live-Preisen wählen Sie direkt bei der Reservierung:
Reservierung → Film → Vorstellung → interaktiver Sitzplan. Pärchensitze sind rotmarkiert (mit Zuschlag).
Der IMAX-Saal „Violett" und der Saal „Rot" laufen zusätzlich in 3D; die Luxus-Lounges „Gold"/„Platin" sind Special-Veranstaltungen vorbehalten.</p>

<?php // Rev. 66 (Slice 5): ONE centralized legend for all halls (replaces the
      // former per-hall legend blocks embedded in every hall SVG). ?>
<?= sitz_legende_rendern($sitzklassen, $paarZuschlag, false) ?>

<div class="ch-grid ch-grid--2">
    <?php foreach ($saele as $saal) : ?>
        <?php $typLabel = saal_typ_label((string)$saal['type']); ?>
        <figure class="ch-card ch-stack" style="margin:0">
            <figcaption class="ch-card__title">
                <?= saal_farbchip((string)$saal['name']) ?>
                <span class="ch-text-muted">(<?= $typLabel ?><?php if ((string)($saal['formats'] ?? '2D') === '2D+3D') :
                    ?> · 2D + 3D<?php
                                             endif; ?><?php if ((string)$saal['type'] === 'lounge') :
    ?> · nur für Events<?php
                                             endif; ?>)</span>
            </figcaption>
            <img src="<?= MEDIA_CINEMA_ASSETS_WEB ?>/halls/hall_<?= (int)$saal['hall_id'] ?>.svg"
                 alt="Sitzplan <?= e($saal['name']) ?> (<?= $typLabel ?>)"
                 class="ch-img" loading="lazy">
        </figure>
    <?php endforeach; ?>
</div>
