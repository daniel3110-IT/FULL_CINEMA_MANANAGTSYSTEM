<?php

/**
 * Shared form fields for the admin snack form (create AND
 * edit). Expects: $kategorien (array) and $bearbeiten (array|null).
 * Included via include from views/admin_snacks.php – no own route.
 * G8-02 Phase 3: moved from app/pages/ to app/views/ (view partial).
 */

?>
<div class="ch-form-row">
    <div class="ch-field"><label class="ch-label"><?= e(__t('Kategorie', 'Category')) ?></label>
        <select class="ch-input" name="kategorie" required>
            <?php foreach ($kategorien as $key => $label) : ?>
                <option value="<?= e($key) ?>"
                    <?= (($bearbeiten['category'] ?? '') === $key) ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="ch-field"><label class="ch-label"><?= e(__t('Name', 'Name')) ?></label>
        <input class="ch-input" name="name" maxlength="100" required
               value="<?= e($bearbeiten['name'] ?? '') ?>"></div>
</div>
<div class="ch-field"><label class="ch-label"><?= e(__t('Beschreibung (optional)', 'Description (optional)')) ?></label>
    <input class="ch-input" name="beschreibung" maxlength="255"
           value="<?= e($bearbeiten['description'] ?? '') ?>"></div>
<div class="ch-form-row">
    <div class="ch-field"><label class="ch-label"><?= e(__t('Größe (Portions-Label)', 'Size (portion label)')) ?></label>
        <input class="ch-input" name="groesse" maxlength="30" placeholder="<?= e(__t('z. B. „0,5 l“ oder „groß“', 'e.g. “0.5 l” or “large”')) ?>"
               value="<?= e($bearbeiten['size_label'] ?? '') ?>"></div>
    <div class="ch-field"><label class="ch-label"><?= e(__t('Volumen (ml, Getränke)', 'Volume (ml, drinks)')) ?></label>
        <input class="ch-input" name="volumen_ml" type="number" min="0" max="10000"
               value="<?= e($bearbeiten['volume_ml'] ?? '') ?>"></div>
    <div class="ch-field"><label class="ch-label"><?= e(__t('Gewicht (g, Snacks)', 'Weight (g, snacks)')) ?></label>
        <input class="ch-input" name="gewicht_g" type="number" min="0" max="10000"
               value="<?= e($bearbeiten['weight_grams'] ?? '') ?>"></div>
</div>
<div class="ch-form-row">
    <div class="ch-field"><label class="ch-label"><?= e(__t('Preis (€)', 'Price (€)')) ?></label>
        <input class="ch-input" name="preis" type="number" step="0.10" min="0" max="9999.99" required
               value="<?= e($bearbeiten !== null ? number_format((float)$bearbeiten['price'], 2, '.', '') : '0.00') ?>"></div>
    <div class="ch-field"><label class="ch-label"><?= e(__t('Allergene (optional)', 'Allergens (optional)')) ?></label>
        <input class="ch-input" name="allergene" maxlength="255"
               value="<?= e($bearbeiten['allergens'] ?? '') ?>"></div>
</div>
<div class="ch-field">
    <label>
        <input type="checkbox" name="kombifaehig" value="1"
            <?= ((int)($bearbeiten['combinable'] ?? 1)) === 1 ? 'checked' : '' ?>>
        <?= e(__t('Kombifähig (im Kombi-Builder wählbar – Rev. 11.1, A2)', 'Combo eligible (selectable in combo builder – Rev. 11.1, A2)')) ?>
    </label>
</div>