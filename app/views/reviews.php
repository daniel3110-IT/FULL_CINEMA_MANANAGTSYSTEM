<?php

/**
 * View: reviews (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/reviews.php).
 */

?>
<h1 class="ch-title">Rezensionen</h1>

<?php if ($ergebnisse === []) : ?>
    <p>Noch keine Rezensionen vorhanden.</p>
<?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table ch-table--compact">
            <thead>
            <tr><th>#</th><th>Name</th><th>E-Mail</th><th>Rezension</th></tr>
            </thead>
            <tbody>
            <?php foreach ($ergebnisse as $row) : ?>
            <tr>
                <td><?= (int)$row['id'] ?></td>
                <td><?= e($row['name']) ?></td>
                <td><?= e($row['mail']) ?></td>
                <td><?= nl2br(e($row['text'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<p class="ch-stack-inline">
    <a class="ch-btn ch-btn--primary" href="<?= e(seite('write_review')) ?>">Selbst rezensionieren</a>
    <a class="ch-btn" href="<?= e(seite('home')) ?>">Zurück zur Startseite</a>
</p>
