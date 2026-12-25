<?php

/**
 * View: screening (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/screening.php).
 */

?>
<h1 class="ch-title">Vorstellungen: <?= e((string)$filmtitel) ?></h1>

<?php if ($ergebnisse === []) : ?>
    <p>Für diesen Film sind aktuell keine Vorstellungen hinterlegt.</p>
<?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead>
            <tr><th>Uhrzeit</th><th>Datum</th><th>Saal</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($ergebnisse as $row) : ?>
            <tr>
                <td><?= e(substr((string)$row['screening_time'], 0, 5)) ?></td>
                <td><?= e(date('d.m.Y', strtotime((string)$row['date']))) ?></td>
                <td><?= e($row['SaalName'] !== null ? (string)$row['SaalName'] : '-') ?></td>
                <td>
                    <a class="ch-btn ch-btn--small ch-btn--primary"
                       href="<?= e(seite('seats', ['screening' => (int)$row['screening_id']])) ?>">
                        Sitze wählen &amp; reservieren
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<p><a href="<?= e(seite('reservation')) ?>">&laquo; Zurück zur Filmübersicht</a></p>
