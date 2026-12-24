<?php

/**
 * View: bar (Rev. 84 S3b) — public luxury bar & lounge page.
 * Variables are provided by the controller (app/controllers/bar.php).
 * Champagne scope (.ch-scope-lux, D1); staff never see membership CTAs (§9.4).
 */

declare(strict_types=1);

?>
<section class="ch-hero ch-glass ch-scope-lux" data-reveal>
    <p class="ch-kicker">CineHouse · <?= e(__t('Bar & Lounge', 'Bar & Lounge')) ?></p>
    <h1 class="ch-title"><?= e(__t('Die CineHouse Bar', 'The CineHouse Bar')) ?></h1>
    <p class="ch-text-muted"><?= e(__t(
        'Samt, dunkler Marmor und gebürstetes Gold — als eigenständiges Ziel für Kino- und Bar-Gäste.',
        'Velvet, dark marble and brushed gold — a standalone destination for cinema and bar guests.'
    )) ?></p>
    <p>
        <span class="ch-badge ch-badge--lux">
            <?= e(__t('Live-Auslastung', 'Live occupancy')) ?>: <?= e($barAuslastung['label']) ?>
        </span>
        <span class="ch-badge"><?= e(__t('Quiet', 'Quiet')) ?> · <?= e(__t('Lively', 'Lively')) ?>
            · <?= e(__t('Peak', 'Peak')) ?></span>
    </p>
    <p>
        <a class="ch-btn ch-btn--primary" href="#bar-lounge">
            <?= e(__t('Lounge-Platz reservieren', 'Reserve a lounge seat')) ?>
        </a>
        <a class="ch-btn" href="#bar-vorbestellung">
            <?= e(__t('Drinks vorbestellen', 'Pre-order drinks')) ?>
        </a>
    </p>
</section>

<?php if ($barOk !== '') : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($barOk) ?></div>
<?php endif; ?>
<?php if ($barFehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $barFehler)) ?></div>
<?php endif; ?>

<?php if ($barVip['visible']) : ?>
<section class="ch-card ch-glass ch-scope-lux" data-reveal aria-labelledby="bar-vip-title">
    <h2 class="ch-title" id="bar-vip-title">
        <?= e(__t('Member Club Lounge (Hall 15) & Pre-Lounge', 'Member Club Lounge (Hall 15) & Pre-Lounge')) ?>
    </h2>
    <?php if ($barVip['member']) : ?>
        <p><?= e(__t(
            'Als Mitglied genießen Sie exklusiven Zugang zum Member Club mit eigener Pre-Lounge und Concierge-Service.',
            'As a member you enjoy exclusive access to the Member Club with its own pre-lounge and concierge service.'
        )) ?></p>
    <?php else : ?>
        <p><?= e(__t(
            'Der angrenzende Member Club eröffnet Ihnen Hall 15 samt Pre-Lounge — mit Premium Membership.',
            'The adjacent Member Club opens Hall 15 and the pre-lounge — with CineHouse Premium Membership.'
        )) ?></p>
        <p>
            <a class="ch-btn ch-btn--primary" href="<?= e(seite('member')) ?>">
                <?= e(__t('CineHouse Premium Membership entdecken', 'Discover CineHouse Premium Membership')) ?>
            </a>
        </p>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="bar-drinks-title">
    <h2 class="ch-title" id="bar-drinks-title"><?= e(__t('Getränkekarte', 'Drinks menu')) ?></h2>
    <?php foreach ($barKategorien as $barKey => $barInfo) : ?>
        <?php if (!isset($barGetraenke[$barKey])) { continue; } ?>
        <section class="ch-stack" aria-label="<?= e((string)$barInfo[0]) ?>">
            <h3 class="ch-card__title"><?= icon((string)$barInfo[1]) ?> <?= e((string)$barInfo[0]) ?></h3>
            <div class="ch-grid">
                <?php foreach ($barGetraenke[$barKey] as $drink) : ?>
                    <article class="ch-card">
                        <h4 class="ch-card__title"><?= icon((string)$drink['icon']) ?>
                            <?= e((string)$drink['name']) ?></h4>
                        <p class="ch-text-muted"><?= e((string)$drink['notes']) ?></p>
                        <?php if ((string)$drink['pairing'] !== '') : ?>
                            <p class="ch-text-muted"><small><?= e(__t('Film-Pairing', 'Film pairing')) ?>:
                                <?= e((string)$drink['pairing']) ?></small></p>
                        <?php endif; ?>
                        <p>
                            <strong><?= e(number_format((float)$drink['price'], 2, ',', '.')) ?> €</strong>
                            <?php if ($drink['abv'] !== null) : ?>
                                <span class="ch-badge">
                                    <?= e(number_format((float)$drink['abv'], 1, ',', '.')) ?> % vol
                                </span>
                            <?php else : ?>
                                <span class="ch-badge"><?= e(__t('alkoholfrei', 'alcohol-free')) ?></span>
                            <?php endif; ?>
                        </p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</section>
<section id="bar-lounge" class="ch-card ch-glass ch-scope-lux" data-reveal
         aria-labelledby="bar-lounge-title">
    <h2 class="ch-title" id="bar-lounge-title">
        <?= e(__t('Lounge-Reservierung', 'Lounge reservation')) ?>
    </h2>
    <p class="ch-text-muted"><?= e(__t(
        'Samt-Booths oder Bar-Seite — stundenweise, ohne Kinoticket.',
        'Velvet booths or bar-side corners — hourly, no cinema ticket needed.'
    )) ?></p>
    <?php if ($barLoungeSlots === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t('Derzeit keine freien Lounge-Slots.', 'No lounge slots available right now.')) ?>
        </p>
    <?php else : ?>
        <form class="ch-form" method="post" action="<?= e(seite('bar')) ?>#bar-lounge">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="lounge_reservieren">
            <fieldset class="ch-field">
                <legend class="ch-label"><?= e(__t('Zeitfenster', 'Time slot')) ?></legend>
                <?php foreach ($barLoungeSlots as $slot) : ?>
                    <label>
                        <input type="radio" name="slot" value="<?= e((string)$slot['key']) ?>" required>
                        <?= e((string)$slot['label']) ?>
                    </label><br>
                <?php endforeach; ?>
            </fieldset>
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="bar-lname"><?= e(__t('Name', 'Name')) ?></label>
                    <input class="ch-input" id="bar-lname" type="text" name="name" maxlength="120" required>
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="bar-lemail"><?= e(__t('E-Mail', 'Email')) ?></label>
                    <input class="ch-input" id="bar-lemail" type="email" name="email" maxlength="190" required>
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="bar-lparty"><?= e(__t('Personen', 'Party')) ?></label>
                    <input class="ch-input" id="bar-lparty" type="number" name="party"
                           min="1" max="12" value="2" required>
                </div>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit">
                <?= e(__t('Lounge reservieren', 'Reserve lounge')) ?>
            </button>
        </form>
    <?php endif; ?>
</section>
<section id="bar-vorbestellung" class="ch-card ch-glass ch-scope-lux" data-reveal
         aria-labelledby="bar-pre-title">
    <h2 class="ch-title" id="bar-pre-title">
        <?= e(__t('Queue-Free Vorbestellung', 'Queue-free pre-order')) ?>
    </h2>
    <p class="ch-text-muted"><?= e(__t(
        'Für Ticket-Inhaber:innen — Abholung vor der Vorstellung oder in der Pause, ohne anzustehen.',
        'For ticket holders — pick up before the show or during the intermission, without queuing.'
    )) ?></p>
    <?php if ($barScreenings === [] || $barVorbestellDrinks === []) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Derzeit keine Vorbestellungen möglich.',
            'Pre-orders are currently unavailable.'
        )) ?></p>
    <?php else : ?>
        <form class="ch-form" method="post" action="<?= e(seite('bar')) ?>#bar-vorbestellung">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="vorbestellung">
            <div class="ch-field">
                <label class="ch-label" for="bar-vorf"><?= e(__t('Vorstellung', 'Screening')) ?></label>
                <select class="ch-input" id="bar-vorf" name="vorstellung" required>
                    <?php foreach ($barScreenings as $sch) : ?>
                        <option value="<?= (int)$sch['ID_Auffuehrung'] ?>">
                            <?= e((string)$sch['Datum']) ?> · <?= e(substr((string)$sch['Uhrzeit'], 0, 5)) ?> ·
                            <?= e((string)($sch['Titel'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <fieldset class="ch-field">
                <legend class="ch-label"><?= e(__t('Abholung', 'Pickup')) ?></legend>
                <label><input type="radio" name="pickup_slot" value="preshow" checked required>
                    <?= e(__t('Vor der Vorstellung', 'Before the show')) ?></label>
                <label><input type="radio" name="pickup_slot" value="intermission">
                    <?= e(__t('In der Pause', 'During the intermission')) ?></label>
            </fieldset>
            <fieldset class="ch-field">
                <legend class="ch-label"><?= e(__t('Getränke wählen', 'Choose drinks')) ?></legend>
                <?php foreach ($barVorbestellDrinks as $drink) : ?>
                    <label>
                        <input type="checkbox" name="drinks[]" value="<?= (int)$drink['id'] ?>">
                        <?= e((string)$drink['name']) ?> —
                        <?= e(number_format((float)$drink['price'], 2, ',', '.')) ?> €
                    </label><br>
                <?php endforeach; ?>
            </fieldset>
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="bar-pname"><?= e(__t('Name', 'Name')) ?></label>
                    <input class="ch-input" id="bar-pname" type="text" name="name" maxlength="120" required>
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="bar-pemail"><?= e(__t('E-Mail', 'Email')) ?></label>
                    <input class="ch-input" id="bar-pemail" type="email" name="email" maxlength="190" required>
                </div>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit">
                <?= e(__t('Vorbestellung senden', 'Send pre-order')) ?>
            </button>
        </form>
    <?php endif; ?>
</section>