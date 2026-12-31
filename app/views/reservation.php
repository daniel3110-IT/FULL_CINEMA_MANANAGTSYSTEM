<?php

/**
 * View: reservation (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/reservation.php).
 */

?>
<h1 class="ch-title">Für welchen Film möchten Sie reservieren?</h1>

<?php if ($ergebnisse === []) : ?>
    <div class="ch-empty">
        <span class="ch-empty__icon" aria-hidden="true"><?= icon('ticket') ?></span>
        <span class="ch-empty__titel"><?= e(__t(
            'Aktuell sind keine Filme im Programm.',
            'No films in the programme right now.'
        )) ?></span>
        <span class="ch-empty__text"><?= e(__t(
            'Sobald neue Vorstellungen geplant sind, erscheinen sie hier.',
            'As soon as new screenings are scheduled they will appear here.'
        )) ?></span>
    </div>
<?php else : ?>
    <ul class="ch-list ch-list--links">
        <?php foreach ($ergebnisse as $row) : ?>
        <li>
            <a href="<?= e(seite('screening', ['film' => (int)$row['film_id']])) ?>">
                <?= e($row['title']) ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
