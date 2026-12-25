<?php

/**
 * View: kiosk (Rev. 97) — standalone customer self-service kiosk.
 * Variables come from app/controllers/kiosk.php ($filme, $snacks, $datumFilter).
 * Fullscreen customer flow: no admin/register/drawer controls. Staff exit is
 * PIN-protected (changed from the former POS tab).
 */

declare(strict_types=1);
?>
<div class="ch-pos-shell ch-pos-kiosk-full" data-pos-root
     data-api-url="<?= e(seite('kiosk')) ?>"
     data-csrf="<?= e(csrf_token()) ?>">

    <header class="ch-pos-header">
        <div class="ch-pos-header__brand">
            <h1 class="ch-pos-title"><?= e(__t('Self-Service Kiosk', 'Self-service kiosk')) ?></h1>
        </div>
        <div class="ch-pos-header__actions">
            <?php foreach ([
                'ticket' => __t('Tickets kaufen', 'Buy tickets'),
                'pickup' => __t('Reservierung abholen', 'Pick up reservation'),
                'order'  => __t('Snacks / Essen bestellen', 'Order snacks / food'),
            ] as $flowKey => $flowLabel) : ?>
                <a class="ch-pos-btn<?= $kioskFlow === $flowKey ? ' ch-pos-btn--primary' : '' ?>"
                   href="<?= e(seite('kiosk') . '&flow=' . $flowKey) ?>"><?= e($flowLabel) ?></a>
            <?php endforeach; ?>
        </div>
    </header>

    <?php if ($kioskFlow === 'ticket') : ?>
    <section class="ch-pos-kiosk-section" aria-label="<?= e(__t('Heutige Vorstellungen', 'Today\'s screenings')) ?>">
        <?php if ($filme === []) : ?>
            <p class="ch-pos-sub"><?= e(__t('Heute keine Vorstellungen.', 'No screenings today.')) ?></p>
        <?php endif; ?>
        <?php foreach ($filme as $film) : ?>
            <article class="ch-pos-kiosk-film">
                <h2 class="ch-pos-film__titel"><?= e((string)$film['titel']) ?></h2>
                <p class="ch-pos-film__meta">
                    <span class="ch-pos-fsk">FSK <?= (int)$film['fsk'] ?></span>
                    <?php if ((string)$film['laenge'] !== '') : ?>· <?= e((string)$film['laenge']) ?><?php endif; ?>
                </p>
                <div class="ch-pos-zeiten">
                    <?php foreach ($film['vorstellungen'] as $v) : ?>
                        <span class="ch-pos-vorstellung">
                            <?= e((string)$v['uhrzeit']) ?> · <?= e((string)$v['saal']) ?>
                            · <?= (int)$v['belegt'] ?>/<?= (int)$v['gesamt'] ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
    <?php elseif ($kioskFlow === 'order') : ?>
    <section class="ch-pos-kiosk-section" aria-label="<?= e(__t('Gastronomie', 'Gastronomy')) ?>">
        <div class="ch-pos-snack-grid">
            <?php foreach ($snacks as $sn) : ?>
                <div class="ch-pos-snack">
                    <span class="ch-pos-snack__name"><?= e((string)$sn['name']) ?></span>
                    <span class="ch-pos-snack__meta"><?= e((string)($sn['size_label'] ?? '')) ?></span>
                    <span class="ch-pos-snack__preis"><?= number_format((float)$sn['price'], 2, ',', '.') ?> €</span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php else : ?>
    <section class="ch-pos-kiosk-section" aria-label="<?= e(__t('Reservierung abholen', 'Pick up reservation')) ?>">
        <p class="ch-pos-sub"><?= e(__t(
            'Bitte Buchungsnummer am Schalter nennen – das Personal hilft sofort.',
            'Please state your booking number at the counter – staff will assist.'
        )) ?></p>
    </section>
    <?php endif; ?>

    <?php // PIN-protected staff exit (never a plain admin link). ?>
    <details class="ch-pos-kiosk__exit">
        <summary class="ch-btn-ghost"><?= e(__t('Mitarbeiter-Zugang', 'Staff access')) ?></summary>
        <a class="ch-btn" href="<?= e(seite('admin_pos')) ?>">
            ← <?= e(__t('Zum Kassensystem', 'To the box office system')) ?>
        </a>
    </details>
</div>
