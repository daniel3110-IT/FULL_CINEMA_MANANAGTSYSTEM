<?php

/**
 * View: deals (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/deals.php).
 */

require_once __DIR__ . '/../includes/media_paths.php';

?>
<h1 class="ch-title">Deals & Sparangebote</h1>
<p class="ch-text-muted ch-mb">
    Current discounts and savings offers at CINEHAUS – for regular guests, students, and families.
</p>

<?php if ($deals === []) : ?>
    <p>Aktuell gibt es keine aktiven Deals.</p>
<?php else : ?>
    <div class="ch-grid ch-grid--filme">
        <?php foreach ($deals as $d) : ?>
        <article class="ch-card ch-card--film">
            <h2 class="ch-card__title"><?= icon('ticket') ?> <?= e($d['Name']) ?></h2>
            <?php // Rev. 25: Saison-/Zielgruppen-Badge ?>
            <p class="ch-mb"><?= saison_badge($d['Saison'] ?? null, $d['Zielgruppe'] ?? 'alle') ?></p>
            <?php if ($d['Beschreibung'] !== null) : ?>
                <p class="ch-text-muted"><?= e($d['Beschreibung']) ?></p>
            <?php endif; ?>
            <p class="ch-mb">
                <span class="ch-badge"><?= (int)$d['Vorstellungen'] ?> Vorstellung<?= $d['Vorstellungen'] === 1 ? '' : 'en' ?></span>
            </p>
            <a class="ch-btn ch-btn--primary"
               href="<?= e(seite('program', ['special' => $d['ID']])) ?>">
                Deals im Programm anzeigen
            </a>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php // ===== Rev. 27/43/44: Member special offers + voluntary notice ===== ?>
<?php if ($showMembershipSection && $mitgliederAngebote !== []) : ?>
<section class="ch-mb" aria-label="Mitgliederangebote">
    <h2 class="ch-subtitle"><?= icon('star') ?> Exklusive Spezialangebote für Mitglieder</h2>
    <p class="ch-text-muted ch-mb">
        <?php if ($mitgliedIstAktiv) : ?>
            <?= __t(
                'Diese Vorteile stehen dir als Mitglied automatisch zur Verfügung — der Rabatt wird im Checkout bereits angewendet.',
                'These benefits are applied automatically as a member — the discount is already applied at checkout.'
            ) ?>
        <?php else : ?>
            <?= __t(
                'CINEHAUS-Mitglieder erhalten zusätzlich vergünstigte Angebote.',
                'CINEHAUS members receive additional discounted offers.'
            ) ?>
            <?= __t('Der Beitritt ist', 'Joining is') ?> <strong><?= __t('freiwillig und jederzeit kündbar', 'optional and cancellable at any time') ?></strong>.
        <?php endif; ?>
    </p>
    <p class="ch-text-muted ch-mb">
        Aktueller Mitgliederrabatt: <strong><?= (int)mitglied_rabatt_prozent() ?> %</strong> auf die
        Ticketsumme (nicht auf Snacks/Gutscheine). Er wird im Checkout und bei Reservierungen
        automatisch angewendet.
    </p>
    <div class="ch-grid ch-grid--filme">
        <?php foreach ($mitgliederAngebote as $angebot) : ?>
            <article class="ch-card ch-card--film"
                     style="<?= $mitgliedIstAktiv ? '' : 'opacity:.75;' ?>">
                <h3 class="ch-card__title"><?= e((string)($angebot['name'] ?? '')) ?></h3>
                <p class="ch-text-muted"><?= e((string)($angebot['beschreibung'] ?? '')) ?></p>
                <?php if ((float)($angebot['preis_eur'] ?? 0) > 0) : ?>
                    <p><span class="ch-badge ch-badge--ok"><?= number_format((float)$angebot['preis_eur'], 2, ',', '.') ?> € nur für Mitglieder</span></p>
                <?php elseif ((int)($angebot['rabatt_prozent'] ?? 0) > 0) : ?>
                    <p><span class="ch-badge ch-badge--ok"><?= (int)$angebot['rabatt_prozent'] ?> % Vorteil für Mitglieder</span></p>
                <?php endif; ?>
                <?php if (!$mitgliedIstAktiv) : ?>
                    <p class="ch-text-muted"><small>🔒 <?= __t('Mit Mitgliedschaft freischalten', 'Unlock with membership') ?></small></p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (!$mitgliedIstAktiv) : ?>
        <?php // Rev. 28: lokale Illustration (Generierung: tools/generate_content_images.php) ?>
        <img src="<?= CINEMA_ASSETS_WEB ?>/content/members_card.svg"
             alt="<?= __t('CINEHAUS Mitglieder-Karte', 'CINEHAUS membership card') ?>"
             width="320" height="180" loading="lazy"
             style="max-width:320px; width:100%; height:auto; border-radius:10px; display:block; margin-bottom:0.75rem;">
        <p class="ch-stack-inline">
            <a class="ch-btn ch-btn--primary" href="<?= e(seite('account')) ?>">
                <?= icon('star') ?> <?= __t('Jetzt Mitglied werden (freiwillig, jederzeit kündbar)', 'Become a member now (optional, cancel anytime)') ?>
            </a>
        </p>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php // ===== Rev. 44: Membership info notice for staff (read-only, no CTA) ===== ?>
<?php if (! $showMembershipSection && ist_personal() && mitglied_programm_aktiv()) : ?>
<section class="ch-mb" aria-label="Hinweis zum Mitgliederprogramm">
    <h2 class="ch-subtitle"><?= icon('star') ?> CINEHAUS-Mitgliederprogramm</h2>
    <div class="ch-alert ch-alert--info" role="status">
        <strong>Hinweis:</strong> Das CINEHAUS-Mitgliederprogramm ist ein Angebot für unsere Gäste.
        <strong>Der Beitritt ist freiwillig — kein Zwang.</strong>
        Da Sie als <?= $user !== null && $user['Rolle'] === 'mgmt' ? 'Administrator' : 'Mitarbeiter' ?>
        angemeldet sind, sehen Sie diese Informationen nur zur Übersicht.
        Registrierungen und Angebote werden über das Kundenkonto verwaltet.
    </div>
</section>
<?php endif; ?>