<?php

/**
 * View: gastronomie (Rev. 84 S2b) — public gastronomy & restaurant page.
 * Variables are provided by the controller (app/controllers/gastronomie.php).
 * Gastronomy/bar scope keeps champagne gold (.ch-scope-lux, D1).
 */

declare(strict_types=1);

?>
<section class="ch-hero ch-hero--split ch-glass ch-scope-lux" data-reveal>
    <div>
        <nav class="ch-breadcrumb" aria-label="<?= e(__t('Brotkrumen-Navigation', 'Breadcrumb')) ?>">
            <a href="<?= e(seite('home')) ?>"><?= e(__t('Home', 'Home')) ?></a>
            <span aria-hidden="true">›</span>
            <span><?= e(__t('Gastronomie', 'Gastronomy')) ?></span>
            <span aria-hidden="true">›</span>
            <span aria-current="page"><?= e(__t('Restaurant', 'Restaurant')) ?></span>
        </nav>
        <h1 class="ch-title"><?= e(__t('Kulinarik im CineHouse', 'Culinary at CineHouse')) ?></h1>
        <p class="ch-text-muted"><?= e(__t(
            'Luxus-Restaurant, Cinema-Dinner und In-Seat-Gourmet — serviert mit Blick auf die große Leinwand.',
            'Luxury restaurant, cinema dinners and in-seat gourmet — served with a view of the big screen.'
        )) ?></p>
        <p>
            <a class="ch-btn ch-btn--primary" href="#gastro-reservierung">
                <?= e(__t('Tisch reservieren', 'Reserve a table')) ?>
            </a>
            <a class="ch-btn" href="<?= e(seite('combo')) ?>">
                <?= e(__t('Im Kombi-Builder hinzufügen', 'Add in the combo builder')) ?>
            </a>
        </p>
    </div>
    <div class="ch-hero__status">
        <span class="ch-badge <?= $gastroKueche['open'] ? 'ch-badge--lux' : '' ?>">
            <?= e($gastroKueche['text']) ?>
        </span>
        <small class="ch-text-muted"><?= e(__t('Live-Status der Küche', 'Live kitchen status')) ?></small>
    </div>
</section>

<?php if ($gastroOk !== '') : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($gastroOk) ?></div>
<?php endif; ?>
<?php if ($gastroFehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $gastroFehler)) ?></div>
<?php endif; ?>

<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="gastro-menu-title">
    <h2 class="ch-title" id="gastro-menu-title"><?= icon('sparkle') ?> <?= e(__t('Speisekarte', 'Menu')) ?></h2>
    <?php require __DIR__ . '/gastro_catalog.php'; ?>
</section>
<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="gastro-dinner-title">
    <h2 class="ch-title" id="gastro-dinner-title"><?= icon('ticket') ?> <?= e(__t('Cinema-Dinner Combos', 'Cinema-Dinner Combos')) ?></h2>
    <div class="ch-acc-list">
        <section class="ch-acc" data-acc-solo>
            <button type="button" class="ch-acc__head" data-acc-solo-toggle aria-expanded="false">
                <span class="ch-acc__icon" aria-hidden="true"><?= icon('ticket') ?></span>
                <span class="ch-acc__title"><?= e(__t('Dinner-Menüs', 'Dinner menus')) ?></span>
                <span class="ch-acc__count"><?= count($gastroDinner) ?> <?= e(__t('Menüs', 'menus')) ?></span>
                <span class="ch-acc__chevron" aria-hidden="true">&#9662;</span>
            </button>
            <div class="ch-acc__body" data-acc-solo-body>
                <div class="ch-grid ch-gastro-grid">
                    <?php foreach ($gastroDinner as $plan) : ?>
                        <article class="ch-card ch-gastro-item">
                            <div class="ch-gastro-item__main">
                                <h3 class="ch-gastro-item__name"><?= e((string)$plan['title']) ?></h3>
                                <p class="ch-text-muted ch-gastro-item__desc"><?= e((string)$plan['description']) ?></p>
                                <p class="ch-text-muted"><small><?= e(sprintf(
                                    __t(
                                        'Upgrade auf die Luxury Lounges 11–14 oder den Member Club (Hall 15): +%s € pro Ticket.',
                                        'Upgrade to Luxury Lounges 11–14 or the Member Club (Hall 15): +%s € per ticket.'
                                    ),
                                    number_format($gastroUpgrade, 2, ',', '.')
                                )) ?></small></p>
                            </div>
                            <div class="ch-gastro-item__side">
                                <strong class="ch-gastro-price"><?= e(number_format((float)$plan['price'], 2, ',', '.')) ?> €</strong>
                                <span class="ch-text-muted"><?= e((string)$plan['courses']) ?> <?= e(__t('Gänge', 'courses')) ?></span>
                                <a class="ch-btn ch-btn--primary ch-btn--small" href="<?= e(seite('combo')) ?>">
                                    <?= e(__t('Mit Kinoticket buchen', 'Book with cinema ticket')) ?>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </div>
</section>

<?php if ($gastroPremiere !== [] || $gastroSeasonal !== []) : ?>
<?php $gastroPlansSpecial = array_merge($gastroPremiere, $gastroSeasonal); ?>
<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="gastro-special-title">
    <h2 class="ch-title" id="gastro-special-title">
        <?= icon('star') ?> <?= e(__t('Premieren- & Saisonmenüs', 'Premiere & Seasonal Menus')) ?>
    </h2>
    <div class="ch-acc-list">
        <section class="ch-acc" data-acc-solo>
            <button type="button" class="ch-acc__head" data-acc-solo-toggle aria-expanded="false">
                <span class="ch-acc__icon" aria-hidden="true"><?= icon('sparkle') ?></span>
                <span class="ch-acc__title"><?= e(__t('Premieren- & Saisonmenüs', 'Premiere & Seasonal Menus')) ?></span>
                <span class="ch-acc__count"><?= count($gastroPlansSpecial) ?> <?= e(__t('Menüs', 'menus')) ?></span>
                <span class="ch-acc__chevron" aria-hidden="true">&#9662;</span>
            </button>
            <div class="ch-acc__body" data-acc-solo-body>
                <div class="ch-grid ch-gastro-grid">
                    <?php foreach ($gastroPlansSpecial as $plan) : ?>
                        <article class="ch-card ch-gastro-item">
                            <div class="ch-gastro-item__main">
                                <h3 class="ch-gastro-item__name"><?= e((string)$plan['title']) ?></h3>
                                <p class="ch-text-muted ch-gastro-item__desc"><?= e((string)$plan['description']) ?></p>
                                <p class="ch-gastro-item__meta">
                                    <span class="ch-badge ch-badge--lux"><?= e((string)$plan['kind']) ?></span>
                                </p>
                            </div>
                            <div class="ch-gastro-item__side">
                                <strong class="ch-gastro-price"><?= e(number_format((float)$plan['price'], 2, ',', '.')) ?> €</strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </div>
</section>
<?php endif; ?>

<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="gastro-innseat-title">
    <h2 class="ch-title" id="gastro-innseat-title">
        <?= icon('seat') ?> <?= e(__t('In-Seat Dining (Halls 11–15)', 'In-Seat Dining (Halls 11–15)')) ?>
    </h2>
    <p class="ch-text-muted"><?= e(__t(
        'Gourmet-Fingerfood und Cocktails direkt an den Sitzplatz — verfügbar in den Luxus-Lounges und im Member Club.',
        'Gourmet finger food and cocktails directly to your seat — available in the luxury lounges and the Member Club.'
    )) ?></p>
    <div class="ch-acc-list">
        <section class="ch-acc" data-acc-solo>
            <button type="button" class="ch-acc__head" data-acc-solo-toggle aria-expanded="false">
                <span class="ch-acc__icon" aria-hidden="true"><?= icon('seat') ?></span>
                <span class="ch-acc__title"><?= e(__t('In-Seat Speisen', 'In-Seat dishes')) ?></span>
                <span class="ch-acc__count"><?= count($gastroInSeat) ?> <?= e(__t('Gerichte', 'dishes')) ?></span>
                <span class="ch-acc__chevron" aria-hidden="true">&#9662;</span>
            </button>
            <div class="ch-acc__body" data-acc-solo-body>
                <div class="ch-grid ch-gastro-grid">
                    <?php foreach ($gastroInSeat as $item) : ?>
                        <article class="ch-card ch-gastro-item">
                            <div class="ch-gastro-item__main">
                                <h4 class="ch-gastro-item__name"><?= e((string)$item['name']) ?></h4>
                                <?php if ((string)($item['description'] ?? '') !== '') : ?>
                                    <p class="ch-text-muted ch-gastro-item__desc"><?= e((string)$item['description']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($item['dietary'])) : ?>
                                    <p class="ch-gastro-item__meta">
                                        <?php foreach ((array)$item['dietary'] as $tag) : ?>
                                            <span class="ch-badge"><?= e((string)$tag) ?></span>
                                        <?php endforeach; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="ch-gastro-item__side">
                                <strong class="ch-gastro-price"><?= e(number_format((float)$item['price'], 2, ',', '.')) ?> €</strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php if ($gastroInSeatDrinks !== []) : ?>
        <section class="ch-acc" data-acc-solo>
            <button type="button" class="ch-acc__head" data-acc-solo-toggle aria-expanded="false">
                <span class="ch-acc__icon" aria-hidden="true"><?= icon('cocktail') ?></span>
                <span class="ch-acc__title"><?= e(__t('In-Seat Getränke (Bar-Karte)', 'In-Seat drinks (Bar menu)')) ?></span>
                <span class="ch-acc__count"><?= count($gastroInSeatDrinks) ?> <?= e(__t('Getränke', 'drinks')) ?></span>
                <span class="ch-acc__chevron" aria-hidden="true">&#9662;</span>
            </button>
            <div class="ch-acc__body" data-acc-solo-body>
                <div class="ch-grid ch-gastro-grid">
                    <?php foreach ($gastroInSeatDrinks as $item) : ?>
                        <article class="ch-card ch-gastro-item">
                            <div class="ch-gastro-item__main">
                                <h4 class="ch-gastro-item__name"><?= e((string)$item['name']) ?></h4>
                                <?php if ((string)($item['description'] ?? '') !== '') : ?>
                                    <p class="ch-text-muted ch-gastro-item__desc"><?= e((string)$item['description']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="ch-gastro-item__side">
                                <strong class="ch-gastro-price"><?= e(number_format((float)$item['price'], 2, ',', '.')) ?> €</strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </div>
</section>
<section id="gastro-reservierung" class="ch-card ch-glass ch-scope-lux" data-reveal
         aria-labelledby="gastro-res-title">
    <h2 class="ch-title" id="gastro-res-title"><?= icon('calendar') ?> <?= e(__t('Tisch reservieren', 'Reserve a table')) ?></h2>
    <?php if ($gastroScreenings === []) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Derzeit sind keine kommenden Vorstellungen verfügbar — Walk-in ist jederzeit möglich.',
            'No upcoming screenings right now — walk-ins are always welcome.'
        )) ?></p>
    <?php else : ?>
        <form class="ch-form" method="get" action="">
            <input type="hidden" name="seite" value="gastronomie">
            <div class="ch-field">
                <label class="ch-label" for="gastro-vorstellung">
                    <?= e(__t('Vorstellung wählen', 'Choose a screening')) ?>
                </label>
                <select class="ch-input" id="gastro-vorstellung" name="vorstellung" onchange="this.form.submit()">
                    <?php foreach ($gastroScreenings as $sch) : ?>
                        <option value="<?= (int)$sch['screening_id'] ?>"
                            <?= (int)$sch['screening_id'] === $gastroGewaehlt ? 'selected' : '' ?>>
                            <?= e((string)$sch['date']) ?> · <?= e(substr((string)$sch['screening_time'], 0, 5)) ?> ·
                            <?= e((string)($sch['title'] ?? '')) ?> (<?= e((string)($sch['halls'] ?? '')) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <noscript>
                    <button class="ch-btn" type="submit">
                        <?= e(__t('Vorstellung anzeigen', 'Show screening')) ?>
                    </button>
                </noscript>
            </div>
        </form>
        <?php if ($gastroSlots === []) : ?>
            <p class="ch-text-muted"><?= e(__t(
                'Für diese Vorstellung sind keine Zeitfenster mehr verfügbar.',
                'No time slots available for this screening anymore.'
            )) ?></p>
        <?php else : ?>
            <form class="ch-form" method="post" action="<?= e(seite('gastronomie')) ?>#gastro-reservierung">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="tisch_reservieren">
                <input type="hidden" name="vorstellung" value="<?= (int)$gastroGewaehlt ?>">
                <fieldset class="ch-field">
                    <legend class="ch-label"><?= e(__t('Zeitfenster', 'Time slot')) ?></legend>
                    <?php foreach ($gastroSlots as $slot) : ?>
                        <?php
                        $slotVon = substr((string)$slot['start'], 11, 5);
                        $slotBis = substr((string)$slot['end'], 11, 5);
                        ?>
                        <label>
                            <input type="radio" name="slot" value="<?= e((string)$slot['key']) ?>" required>
                            <?= e((string)$slot['label']) ?> ·
                            <?= e($slotVon) ?>–<?= e($slotBis) ?>
                            <?= e(__t('Uhr', 'o’clock')) ?>
                        </label><br>
                    <?php endforeach; ?>
                </fieldset>
                <div class="ch-form-row">
                    <div class="ch-field">
                        <label class="ch-label" for="gastro-name"><?= e(__t('Name', 'Name')) ?></label>
                        <input class="ch-input" id="gastro-name" type="text" name="name" maxlength="120" required>
                    </div>
                    <div class="ch-field">
                        <label class="ch-label" for="gastro-email"><?= e(__t('E-Mail', 'Email')) ?></label>
                        <input class="ch-input" id="gastro-email" type="email" name="email" maxlength="190" required>
                    </div>
                    <div class="ch-field">
                        <label class="ch-label" for="gastro-party"><?= e(__t('Personen', 'Party')) ?></label>
                        <input class="ch-input" id="gastro-party" type="number" name="party"
                               min="1" max="12" value="2" required>
                    </div>
                </div>
                <div class="ch-form-row">
                    <div class="ch-field">
                        <label class="ch-label" for="gastro-area"><?= e(__t('Bereich', 'Area')) ?></label>
                        <select class="ch-input" id="gastro-area" name="area">
                            <option value="restaurant"><?= e(__t('Restaurant', 'Restaurant')) ?></option>
                            <option value="lounge"><?= e(__t('Lounge', 'Lounge')) ?></option>
                            <option value="bar"><?= e(__t('Bar', 'Bar')) ?></option>
                        </select>
                    </div>
                    <div class="ch-field">
                        <label class="ch-label" for="gastro-phone">
                            <?= e(__t('Telefon (optional)', 'Phone (optional)')) ?>
                        </label>
                        <input class="ch-input" id="gastro-phone" type="tel" name="phone" maxlength="40">
                    </div>
                </div>
                <button class="ch-btn ch-btn--primary" type="submit">
                    <?= e(__t('Reservierung senden', 'Send reservation')) ?>
                </button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php $vGastroJs = (int)(@filemtime(__DIR__ . '/../assets/js/gastronomie.js') ?: 1); ?>
<script src="assets/js/gastronomie.js?v=<?= $vGastroJs ?>" defer></script>