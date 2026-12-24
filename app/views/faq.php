<?php

/**
 * View: faq (Rev. 83 S18) — public FAQ accordion (ch-* design system).
 * Variables are provided by the controller (app/controllers/faq.php).
 */

declare(strict_types=1);

?>

<h1 class="ch-title"><?= e(__t('FAQ & Wissensbasis', 'FAQ & knowledge base')) ?></h1>

<?php if ($faqFehler !== '') : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($faqFehler) ?></div>
<?php elseif ($faqKategorien === []) : ?>
    <div class="ch-empty"><?= e(__t('Noch keine FAQ-Einträge vorhanden.', 'No FAQ entries yet.')) ?></div>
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
