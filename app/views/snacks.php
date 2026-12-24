<?php

/**
 * View: snacks (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/snacks.php).
 */

?>
<h1 class="ch-title">Snacks &amp; Getränke</h1>
<p class="ch-text-muted ch-mb">
    Klassisches Kino-Sortiment – alle Preise inkl. MwSt. Allergen-Hinweise sind optional
    und ersetzen keine vollständige Zutatenliste.
</p>

<?php if (!hat_rolle('kunde')) : ?>
    <div class="ch-alert ch-alert--info" role="status">
        Im <a href="<?= e(seite('login', ['redirect' => 'combo'])) ?>">Kombi-Builder</a> kombinieren
        angemeldete Nutzer Tickets, Sitze, Snacks und Gutscheine in einem Buchungsfluss.
    </div>
<?php else : ?>
    <p class="ch-mb">
        <a class="ch-btn ch-btn--primary" href="<?= e(seite('combo')) ?>">
            <?= icon('popcorn') ?> Zum Kombi-Builder
        </a>
    </p>
<?php endif; ?>

<?php if (!$irgendwas) : ?>
    <p>Für diese Woche ist kein Sortiment hinterlegt.</p>
<?php endif; ?>

<?php foreach ($kategorien as $schluessel => $label) : ?>
    <?php if (empty($gruppiert[$schluessel])) {
        continue;
    } ?>
    <h2 class="ch-subtitle"><?= e($label) ?></h2>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead>
            <tr><th>Artikel</th><th>Größe / Menge</th><th>Preis</th><th>Allergene</th></tr>
            </thead>
            <tbody>
            <?php foreach ($gruppiert[$schluessel] as $snack) : ?>
            <tr>
                <td>
                    <?= e(snack_anzeige_name($snack)) ?>
                    <?php if (($snack['Beschreibung'] ?? '') !== '') : ?>
                        <br><small class="ch-text-muted"><?= e($snack['Beschreibung']) ?></small>
                    <?php endif; ?>
                </td>
                <td><?= e(snack_groessen_text($snack)) ?></td>
                <td><?= number_format((float)$snack['Preis'], 2, ',', '.') ?>&nbsp;&euro;</td>
                <td><?= ($snack['Allergene'] ?? '') !== '' ? e($snack['Allergene']) : '–' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endforeach; ?>

<p class="ch-text-muted">
    <?= icon('popcorn') ?> Alle Artikel sind auch im
    <a href="<?= e(seite('combo')) ?>">Kombi-Builder</a> direkt zur Buchung kombinierbar.
</p>