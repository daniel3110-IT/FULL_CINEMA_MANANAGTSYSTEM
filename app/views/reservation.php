<?php

/**
 * View: reservation (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/reservation.php).
 */

?>
<h1 class="ch-title">Für welchen Film möchten Sie reservieren?</h1>

<?php if ($ergebnisse === []) : ?>
    <p>Aktuell sind keine Filme im Programm.</p>
<?php else : ?>
    <ul class="ch-list ch-list--links">
        <?php foreach ($ergebnisse as $row) : ?>
        <li>
            <a href="<?= e(seite('screening', ['film' => (int)$row['ID_Film']])) ?>">
                <?= e($row['Titel']) ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
