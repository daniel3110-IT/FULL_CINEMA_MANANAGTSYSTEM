<?php

/**
 * View: admin_restaurant (Rev. 84 S2c) — gastronomy & restaurant management.
 * Variables are provided by the controller (app/controllers/admin_restaurant.php).
 */

declare(strict_types=1);

?>

<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Restaurant & Menüs', 'Restaurant & menus')) ?></h1>
<?php endif; ?>

<?php if ($restOk !== '') : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($restOk) ?></div>
<?php endif; ?>
<?php if ($restFehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $restFehler)) ?></div>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Küchenstatus', 'Kitchen status')) ?></h2>
    <p><?= e($restKueche['text']) ?></p>
    <form method="post" action="<?= e(seite('admin_restaurant')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="kueche_toggle">
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e($restKueche['open']
                ? __t('Küche schließen', 'Close kitchen')
                : __t('Küche öffnen', 'Open kitchen')) ?>
        </button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Neues Gericht anlegen', 'Create new dish')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_restaurant')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="menuitem_speichern">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ri-cat"><?= e(__t('Kategorie', 'Category')) ?></label>
                <select class="ch-input" id="ri-cat" name="category" required>
                    <?php foreach (gastro_kategorien() as $katKey => $katInfo) : ?>
                        <option value="<?= e((string)$katKey) ?>"><?= e((string)$katInfo[0]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ri-name"><?= e(__t('Name (DE)', 'Name (DE)')) ?></label>
                <input class="ch-input" id="ri-name" type="text" name="name" maxlength="120" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ri-name-en"><?= e(__t('Name (EN)', 'Name (EN)')) ?></label>
                <input class="ch-input" id="ri-name-en" type="text" name="name_en" maxlength="160">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ri-price"><?= e(__t('Preis (€)', 'Price (€)')) ?></label>
                <input class="ch-input" id="ri-price" type="text" name="price" inputmode="decimal" required>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ri-desc"><?= e(__t('Beschreibung (DE)', 'Description (DE)')) ?></label>
                <input class="ch-input" id="ri-desc" type="text" name="description" maxlength="255">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ri-desc-en"><?= e(__t('Beschreibung (EN)', 'Description (EN)')) ?></label>
                <input class="ch-input" id="ri-desc-en" type="text" name="description_en" maxlength="255">
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ri-diet">
                    <?= e(__t(
                        'Ernährung (Komma-Liste: vegetarian, vegan, gluten_free)',
                        'Dietary (comma list: vegetarian, vegan, gluten_free)'
                    )) ?>
                </label>
                <input class="ch-input" id="ri-diet" type="text" name="dietary" maxlength="120">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ri-allerg"><?= e(__t('Allergene', 'Allergens')) ?></label>
                <input class="ch-input" id="ri-allerg" type="text" name="allergens" maxlength="255">
            </div>
        </div>
        <label><input type="checkbox" name="in_seat" value="1">
            <?= e(__t('In-Seat-Service (Lounges/Club)', 'In-seat service (lounges/club)')) ?></label>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Gericht speichern', 'Save dish')) ?></button>
    </form>
</section>
<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Gerichte', 'Dishes')) ?></h2>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th>ID</th>
                <th><?= e(__t('Kategorie', 'Category')) ?></th>
                <th><?= e(__t('Name', 'Name')) ?></th>
                <th><?= e(__t('Preis', 'Price')) ?></th>
                <th>In-Seat</th>
                <th><?= e(__t('Aktiv', 'Active')) ?></th>
                <th><?= e(__t('Aktion', 'Action')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($restItems as $item) : ?>
                <tr>
                    <td><?= (int)$item['ID_MenuItem'] ?></td>
                    <td><?= e((string)$item['Category']) ?></td>
                    <td><?= e((string)$item['Name']) ?></td>
                    <td><?= e(number_format((float)$item['Price'], 2, ',', '.')) ?> €</td>
                    <td><?= (int)$item['InSeat'] === 1 ? '✓' : '—' ?></td>
                    <td><span class="ch-badge"><?= (int)$item['Active'] === 1 ? 'aktiv' : 'inaktiv' ?></span></td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_restaurant')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="menuitem_status">
                            <input type="hidden" name="ID_MenuItem" value="<?= (int)$item['ID_MenuItem'] ?>">
                            <button class="ch-btn" type="submit"><?= e(__t('Umschalten', 'Toggle')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Menüpläne', 'Menu plans')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_restaurant')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="menueplan_speichern">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="rp-kind"><?= e(__t('Art', 'Kind')) ?></label>
                <select class="ch-input" id="rp-kind" name="kind">
                    <option value="dinner"><?= e(__t('Cinema-Dinner', 'Cinema-Dinner')) ?></option>
                    <option value="premiere"><?= e(__t('Premiere', 'Premiere')) ?></option>
                    <option value="seasonal"><?= e(__t('Saisonal', 'Seasonal')) ?></option>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="rp-title"><?= e(__t('Titel', 'Title')) ?></label>
                <input class="ch-input" id="rp-title" type="text" name="title" maxlength="160" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="rp-courses"><?= e(__t('Gänge', 'Courses')) ?></label>
                <input class="ch-input" id="rp-courses" type="number" name="courses" min="1" max="9" value="2">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="rp-price"><?= e(__t('Preis (€)', 'Price (€)')) ?></label>
                <input class="ch-input" id="rp-price" type="text" name="price" inputmode="decimal" required>
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Menüplan speichern', 'Save menu plan')) ?>
        </button>
    </form>
    <ul>
        <?php foreach ($restPlaene as $plan) : ?>
            <li>#<?= (int)$plan['ID_MenuPlan'] ?> · [<?= e((string)$plan['Kind']) ?>]
                <?= e((string)$plan['Title']) ?> — <?= e(number_format((float)$plan['Price'], 2, ',', '.')) ?> €
                (<?= (int)$plan['Courses'] ?> <?= e(__t('Gänge', 'courses')) ?>)</li>
        <?php endforeach; ?>
    </ul>
</section>
<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Tischreservierungen', 'Table reservations')) ?></h2>
    <?php if ($restReservierungen === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Reservierungen.', 'No reservations yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th>#</th><th><?= e(__t('Gast', 'Guest')) ?></th><th><?= e(__t('Bereich', 'Area')) ?></th>
                    <th><?= e(__t('Zeitfenster', 'Slot')) ?></th><th><?= e(__t('Personen', 'Party')) ?></th>
                    <th><?= e(__t('Art', 'Kind')) ?></th><th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Aktionen', 'Actions')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($restReservierungen as $res) : ?>
                    <tr>
                        <td><?= (int)$res['ID_TableReservation'] ?></td>
                        <td><?= e((string)$res['GuestName']) ?>
                            <small class="ch-text-muted">(<?= e((string)$res['GuestEmail']) ?>)</small></td>
                        <td><?= e((string)$res['Area']) ?></td>
                        <td><?= e((string)$res['SlotStart']) ?></td>
                        <td><?= (int)$res['PartySize'] ?></td>
                        <td><?= e((string)$res['Kind']) ?>
                            <span class="ch-badge"><?= e((string)$res['RecordMode']) ?></span></td>
                        <td><span class="ch-badge"><?= e((string)$res['Status']) ?></span></td>
                        <td>
                            <?php if ((string)$res['Status'] === 'requested') : ?>
                                <form method="post" action="<?= e(seite('admin_restaurant')) ?>" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="reservierung_status">
                                    <input type="hidden" name="ID_TableReservation"
                                           value="<?= (int)$res['ID_TableReservation'] ?>">
                                    <button class="ch-btn" type="submit" name="status" value="confirmed">
                                        <?= e(__t('Bestätigen', 'Confirm')) ?>
                                    </button>
                                    <button class="ch-btn" type="submit" name="status" value="cancelled">
                                        <?= e(__t('Absagen', 'Cancel')) ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>