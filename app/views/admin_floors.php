<?php

/**
 * View: admin_floors (Rev. 84 S5d) — multi-floor & zone operations board.
 * Variables are provided by the controller (app/controllers/admin_floors.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

// OpsZone kind → Schicht zone / reservation area mapping (read-only display).
$floorsZoneSchicht = ['halls' => 'kino', 'lounges' => 'lounge', 'club' => 'club',
    'kitchen' => 'restaurant', 'bar' => 'bar'];
$floorsZoneRes = ['lounges' => 'lounge', 'club' => 'lounge', 'kitchen' => 'restaurant', 'bar' => 'bar'];

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Etagen & Zonen', 'Floors & zones')) ?>
<?php endif; ?>

<?php if ($floorsFehler !== '') : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($floorsFehler) ?></div>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Betriebsübersicht', 'Operations overview')) ?></h2>
    <p>
        <span class="ch-badge"><?= (int)$floorsStempelOffen ?>
            <?= e(__t('offene Stempelungen', 'open time entries')) ?></span>
        <span class="ch-badge ch-badge--lux"><?= (int)$floorsVorbestellungen ?>
            <?= e(__t('offene Bar-Vorbestellungen', 'open bar pre-orders')) ?></span>
    </p>
</section>

<section class="ch-grid ch-grid--kpi">
    <?php foreach ($floorsZonen as $zone) : ?>
        <?php
        $kind = (string)$zone['kind'];
        $shiftKey = $floorsZoneSchicht[$kind] ?? '';
        $resKey = $floorsZoneRes[$kind] ?? '';
        ?>
        <article class="ch-card">
            <h3 class="ch-card__title">
                <?= e(__t((string)$zone['label'], (string)($zone['label_en'] ?? $zone['label']))) ?>
            </h3>
            <?php if ($shiftKey !== '') : ?>
                <p><?= e(__t('Kommende Schichten', 'Upcoming shifts')) ?>:
                    <strong><?= (int)($floorsSchichten[$shiftKey] ?? 0) ?></strong></p>
            <?php endif; ?>
            <?php if ($resKey !== '') : ?>
                <p><?= e(__t('Tischreservierungen heute', 'Table reservations today')) ?>:
                    <strong><?= (int)($floorsReservierungen[$resKey] ?? 0) ?></strong></p>
            <?php endif; ?>
            <?php if ($kind === 'bar') : ?>
                <p><?= e(__t('Offene Vorbestellungen', 'Open pre-orders')) ?>:
                    <strong><?= (int)$floorsVorbestellungen ?></strong></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
