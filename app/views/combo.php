<?php

/**
 * View: combo (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/combo.php).
 */

?>
<h1 class="ch-title">Kombi-Builder</h1>
<p class="ch-text-muted ch-mb">
    Film wählen, Vorstellung direkt anklicken, Sitze frei auswählen, Snacks &amp; Getränke
    kombinieren und Gutscheincode anrechnen – alles in einem Buchungsfluss mit
    transparenter Gesamtsumme.
</p>

<?php if (!hat_rolle('kunde')) : ?>
    <div class="ch-alert ch-alert--info" role="status">
        Der Kombi-Builder ist für angemeldete Nutzer. Ansicht ist öffentlich,
        zum Buchen bitte <a href="<?= e(seite('login', ['redirect' => 'combo'])) ?>">anmelden</a>.
        Snacks und Gutscheine werden erst im Buchungsschritt berechnet.
    </div>
<?php endif; ?>

<?php if ($filmeRes === []) : ?>
    <div class="ch-empty">
        <span class="ch-empty__icon" aria-hidden="true"><?= icon('film') ?></span>
        <span class="ch-empty__titel"><?= e(__t(
            'Aktuell sind keine Filme im Programm.',
            'No films in the programme right now.'
        )) ?></span>
        <span class="ch-empty__text"><?= e(__t(
            'Schau bald wieder vorbei oder öffne das gesamte Programm.',
            'Check back soon or open the full programme.'
        )) ?></span>
    </div>
<?php else : ?>
    <div class="ch-grid ch-grid--filme">
        <?php foreach ($filmeRes as $film) : ?>
        <article class="ch-card ch-card--film">
            <h2 class="ch-card__title"><?= e($film['title']) ?></h2>
            <p class="ch-text-muted">
                <?= e($film['genre']) ?> · FSK ab <?= (int)$film['age_rating'] ?>
                · Ticket ab <?= number_format((float)$film['price'], 2, ',', '.') ?>&nbsp;&euro;
            </p>
            <p class="ch-mb">
                <span class="ch-badge"><?= e($film['format']) ?></span>
                <span class="ch-badge"><?= e($film['language']) ?></span>
                <?php if ($film['premiere_date'] !== null && strtotime((string)$film['premiere_date']) > time()) : ?>
                    <span class="ch-badge ch-badge--ok">Premiere <?= e(date('d.m.Y', strtotime((string)$film['premiere_date']))) ?></span>
                <?php endif; ?>
            </p>

            <?php $slots = $slotsByFilm[(int)$film['film_id']] ?? []; ?>
            <?php if ($slots === []) : ?>
                <p class="ch-text-muted">Keine Vorstellungen mehr im Programm.</p>
            <?php else : ?>
                <div class="ch-slot-list">
                    <?php foreach ($slots as $slot) : ?>
                        <a class="ch-slot"
                           href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id'], 'modus' => 'combo'])) ?>"
                           title="Direkt zur Sitzwahl im Kombi-Builder">
                            <?= e(date('d.m.', strtotime((string)$slot['date']))) ?>
                            · <?= e(substr((string)$slot['screening_time'], 0, 5)) ?>
                            · <?= isset($slot['SaalName']) ? saal_farbchip((string)$slot['SaalName']) : '?' ?>
                            <?php if (($slot['SaalTyp'] ?? '') === 'imax') : ?>
                                <span class="ch-badge">IMAX</span>
                            <?php elseif (($slot['SaalTyp'] ?? '') === 'lounge') : ?>
                                <span class="ch-badge">Lounge-Event</span>
                            <?php endif; ?>
                            <?php if (($slot['SpecialName'] ?? '') !== '') : ?>
                                <span class="ch-badge"><?= e($slot['SpecialName']) ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p class="ch-text-muted">
    <?= icon('popcorn') ?> Sortiment ansehen: <a href="<?= e(seite('snacks')) ?>">Snacks &amp; Getränke</a>
    · Eigene Gutscheine: <a href="<?= e(seite('vouchers')) ?>">Gutscheine</a>
</p>