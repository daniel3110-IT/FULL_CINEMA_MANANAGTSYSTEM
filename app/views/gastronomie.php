<?php

/**
 * View: gastronomie (Rev. 84 S2b) — public gastronomy & restaurant page.
 * Variables are provided by the controller (app/controllers/gastronomie.php).
 * Gastronomy/bar scope keeps champagne gold (.ch-scope-lux, D1).
 */

declare(strict_types=1);

?>
<section class="ch-hero ch-glass ch-scope-lux" data-reveal>
    <p class="ch-kicker">CineHouse · <?= e(__t('Gastronomie & Restaurant', 'Gastronomy & Restaurant')) ?></p>
    <h1 class="ch-title"><?= e(__t('Kulinarik im CineHouse', 'Culinary at CineHouse')) ?></h1>
    <p class="ch-text-muted"><?= e(__t(
        'Luxus-Restaurant, Cinema-Dinner und In-Seat-Gourmet — serviert mit Blick auf die große Leinwand.',
        'Luxury restaurant, cinema dinners and in-seat gourmet — served with a view of the big screen.'
    )) ?></p>
    <p>
        <span class="ch-badge <?= $gastroKueche['open'] ? 'ch-badge--lux' : '' ?>">
            <?= e($gastroKueche['text']) ?>
        </span>
    </p>
    <p>
        <a class="ch-btn ch-btn--primary" href="#gastro-reservierung">
            <?= e(__t('Tisch reservieren', 'Reserve a table')) ?>
        </a>
        <a class="ch-btn" href="<?= e(seite('combo')) ?>">
            <?= e(__t('Kino + Menü kombinieren', 'Bundle cinema + menu')) ?>
        </a>
    </p>
</section>

<?php if ($gastroOk !== '') : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($gastroOk) ?></div>
<?php endif; ?>
<?php if ($gastroFehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $gastroFehler)) ?></div>
<?php endif; ?>

<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="gastro-menu-title">
    <h2 class="ch-title" id="gastro-menu-title"><?= e(__t('Speisekarte', 'Menu')) ?></h2>
    <div class="ch-tabs" role="tablist" aria-label="<?= e(__t('Speisenkategorien', 'Dish categories')) ?>">
        <?php foreach ($gastroKategorien as $katKey => $katInfo) : ?>
            <button type="button" class="ch-tab" data-gastro-tab="<?= e((string)$katKey) ?>">
                <?= e((string)$katInfo[0]) ?>
            </button>
        <?php endforeach; ?>
    </div>
    <div class="ch-stack" data-gastro-filters>
        <button type="button" class="ch-chip ch-chip--active" data-gastro-filter="all">
            <?= e(__t('Alle', 'All')) ?>
        </button>
        <button type="button" class="ch-chip" data-gastro-filter="vegetarian">
            <?= e(__t('Vegetarisch', 'Vegetarian')) ?>
        </button>
        <button type="button" class="ch-chip" data-gastro-filter="vegan"><?= e(__t('Vegan', 'Vegan')) ?></button>
        <button type="button" class="ch-chip" data-gastro-filter="gluten_free">
            <?= e(__t('Glutenfrei', 'Gluten-free')) ?>
        </button>
    </div>
    <?php foreach ($gastroKategorien as $katKey => $katInfo) : ?>
        <section class="ch-stack" data-gastro-cat="<?= e((string)$katKey) ?>"
                 aria-label="<?= e((string)$katInfo[0]) ?>">
            <h3 class="ch-card__title"><?= e((string)$katInfo[0]) ?></h3>
            <div class="ch-grid">
                <?php foreach (($gastroMenue[$katKey] ?? []) as $item) : ?>
                    <article class="ch-card" data-dietary="<?= e(implode(',', $item['dietary'])) ?>">
                        <h4 class="ch-card__title"><?= e((string)$item['name']) ?></h4>
                        <p class="ch-text-muted"><?= e((string)$item['description']) ?></p>
                        <?php if ((string)$item['allergens'] !== '') : ?>
                            <p class="ch-text-muted"><small>
                                <?= e(__t('Allergene', 'Allergens')) ?>: <?= e((string)$item['allergens']) ?>
                            </small></p>
                        <?php endif; ?>
                        <p>
                            <strong><?= e(number_format((float)$item['price'], 2, ',', '.')) ?> €</strong>
                            <?php foreach ($item['dietary'] as $flag) : ?>
                                <span class="ch-badge"><?= e((string)$flag) ?></span>
                            <?php endforeach; ?>
                            <?php if ($item['in_seat']) : ?>
                                <span class="ch-badge ch-badge--lux">
                                    <?= e(__t('In-Seat Service', 'In-seat service')) ?>
                                </span>
                            <?php endif; ?>
                        </p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</section>
<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="gastro-dinner-title">
    <h2 class="ch-title" id="gastro-dinner-title"><?= e(__t('Cinema-Dinner Combos', 'Cinema-Dinner Combos')) ?></h2>
    <div class="ch-grid">
        <?php foreach ($gastroDinner as $plan) : ?>
            <article class="ch-card ch-glass">
                <h3 class="ch-card__title"><?= e((string)$plan['title']) ?></h3>
                <p class="ch-text-muted"><?= e((string)$plan['description']) ?></p>
                <p><strong><?= e(number_format((float)$plan['price'], 2, ',', '.')) ?> €</strong> ·
                    <?= e((string)$plan['courses']) ?> <?= e(__t('Gänge', 'courses')) ?></p>
                <p class="ch-text-muted"><small><?= e(sprintf(
                    __t(
                        'Upgrade auf die Luxury Lounges 11–14 oder den Member Club (Hall 15): +%s € pro Ticket.',
                        'Upgrade to Luxury Lounges 11–14 or the Member Club (Hall 15): +%s € per ticket.'
                    ),
                    number_format($gastroUpgrade, 2, ',', '.')
                )) ?></small></p>
                <p><a class="ch-btn ch-btn--primary" href="<?= e(seite('combo')) ?>">
                    <?= e(__t('Mit Kinoticket buchen', 'Book with cinema ticket')) ?>
                </a></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($gastroPremiere !== [] || $gastroSeasonal !== []) : ?>
<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="gastro-special-title">
    <h2 class="ch-title" id="gastro-special-title">
        <?= e(__t('Premieren- & Saisonmenüs', 'Premiere & Seasonal Menus')) ?>
    </h2>
    <div class="ch-grid">
        <?php foreach (array_merge($gastroPremiere, $gastroSeasonal) as $plan) : ?>
            <article class="ch-card">
                <h3 class="ch-card__title"><?= e((string)$plan['title']) ?></h3>
                <p class="ch-text-muted"><?= e((string)$plan['description']) ?></p>
                <p><span class="ch-badge ch-badge--lux"><?= e((string)$plan['kind']) ?></span>
                    <strong><?= e(number_format((float)$plan['price'], 2, ',', '.')) ?> €</strong></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="gastro-innseat-title">
    <h2 class="ch-title" id="gastro-innseat-title">
        <?= e(__t('In-Seat Dining (Halls 11–15)', 'In-Seat Dining (Halls 11–15)')) ?>
    </h2>
    <p class="ch-text-muted"><?= e(__t(
        'Gourmet-Fingerfood und Cocktails direkt an den Sitzplatz — verfügbar in den Luxus-Lounges und im Member Club.',
        'Gourmet finger food and cocktails directly to your seat — available in the luxury lounges and the Member Club.'
    )) ?></p>
    <ul class="ch-stack">
        <?php foreach ($gastroMenue as $katItems) : ?>
            <?php foreach ($katItems as $item) : ?>
                <?php if (!$item['in_seat']) { continue; } ?>
                <li><?= e((string)$item['name']) ?> —
                    <strong><?= e(number_format((float)$item['price'], 2, ',', '.')) ?> €</strong></li>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>
</section>
<section id="gastro-reservierung" class="ch-card ch-glass ch-scope-lux" data-reveal
         aria-labelledby="gastro-res-title">
    <h2 class="ch-title" id="gastro-res-title"><?= e(__t('Tisch reservieren', 'Reserve a table')) ?></h2>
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
                        <option value="<?= (int)$sch['ID_Auffuehrung'] ?>"
                            <?= (int)$sch['ID_Auffuehrung'] === $gastroGewaehlt ? 'selected' : '' ?>>
                            <?= e((string)$sch['Datum']) ?> · <?= e(substr((string)$sch['Uhrzeit'], 0, 5)) ?> ·
                            <?= e((string)($sch['Titel'] ?? '')) ?> (<?= e((string)($sch['Saal'] ?? '')) ?>)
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