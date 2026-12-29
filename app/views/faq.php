<?php

/**
 * View: faq (Rev. 83 S18, Rev. 108 search) — public FAQ accordion (ch-* design).
 * Variables are provided by the controller (app/controllers/faq.php).
 */

declare(strict_types=1);

?>

<h1 class="ch-title"><?= e(__t('FAQ & Wissensbasis', 'FAQ & knowledge base')) ?></h1>

<?php // Rev. 108: keyword search + category filter. ?>
<form class="ch-card ch-mb" method="get" action="index.php" role="search">
    <input type="hidden" name="seite" value="faq">
    <div class="ch-form-grid">
        <label class="ch-field">
            <span><?= __t('Suche', 'Search') ?></span>
            <input class="ch-input" type="search" name="search" maxlength="120"
                   value="<?= e($faqSearchParam) ?>"
                   placeholder="<?= e(__t('Stichwort, z. B. Parken', 'Keyword, e.g. parking')) ?>">
        </label>
        <label class="ch-field">
            <span><?= __t('Kategorie', 'Category') ?></span>
            <select class="ch-input" name="category">
                <option value=""><?= __t('Alle Kategorien', 'All categories') ?></option>
                <?php foreach ($faqAlleKategorien as $faqCat) : ?>
                    <option value="<?= e((string)$faqCat) ?>"
                        <?= $faqCategoryParam === $faqCat ? 'selected' : '' ?>><?= e((string)$faqCat) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <p class="ch-mb">
        <button class="ch-btn ch-btn--primary" type="submit"><?= __t('Suchen', 'Search') ?></button>
        <?php if ($faqSearchParam !== '' || $faqCategoryParam !== '') : ?>
            <a class="ch-btn" href="<?= e(seite('faq')) ?>"><?= __t('Filter zurücksetzen', 'Reset filters') ?></a>
        <?php endif; ?>
    </p>
</form>
<?php foreach ($faqErrors as $faqError) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($faqError) ?></div>
<?php endforeach; ?>
<?php if ($faqSearchParam !== '' || $faqCategoryParam !== '') : ?>
    <p class="ch-text-muted ch-mb">
        <?= e(__t('Ergebnisse:', 'Results:')) ?> <strong><?= (int)$faqTotal ?></strong>
        <?php if ($faqSearchParam !== '') : ?>
            <?= e(__t('für', 'for')) ?> „<?= e($faqSearchParam) ?>“
        <?php endif; ?>
    </p>
<?php endif; ?>

<?php if ($faqFehler !== '') : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($faqFehler) ?></div>
<?php elseif ($faqKategorien === []) : ?>
    <div class="ch-empty">
        <?php if ($faqSearchParam !== '' || $faqCategoryParam !== '' || $faqErrors !== []) : ?>
            <?= e(__t('Keine FAQ-Einträge für die gewählten Filter gefunden.',
                'No FAQ entries found for the selected filters.')) ?>
        <?php else : ?>
            <?= e(__t('Noch keine FAQ-Einträge vorhanden.', 'No FAQ entries yet.')) ?>
        <?php endif; ?>
    </div>
<?php else : ?>
    <?php foreach ($faqKategorien as $kategorie => $eintraege) : ?>
        <section class="ch-stack" aria-label="<?= e((string)$kategorie) ?>">
            <h2 class="ch-title"><?= e((string)$kategorie) ?></h2>
            <?php foreach ($eintraege as $eintrag) : ?>
                <details class="ch-card">
                    <summary class="ch-card__title"><?= e($eintrag['titel']) ?></summary>
                    <div><?= nl2br(e($eintrag['inhalt'])) ?></div>
                </details>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
