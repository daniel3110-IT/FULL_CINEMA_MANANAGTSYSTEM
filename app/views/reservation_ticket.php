<?php

/**
 * View: reservation_ticket (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/reservation_ticket.php).
 */

require_once __DIR__ . '/../includes/media_paths.php';

?>
<h1 class="ch-title">Ticket reservieren</h1>
<?php
// Rev. 99: optional generated VIP pass artwork (renders only when the asset exists).
$ticketArtwork = cinema_asset_url('media/gallery/vip-pass-artwork.webp');
if ($ticketArtwork !== null) : ?>
    <img class="ch-img" src="<?= e($ticketArtwork) ?>" alt="" loading="lazy">
<?php endif; ?>

<?php if ($erfolg && $zusammenfassung !== null) : ?>
    <div class="ch-alert ch-alert--success" role="status">
        Vielen Dank für Ihre Reservierung!<br>
        <strong><?= e($zusammenfassung['films']) ?></strong> –
        <?= (int)$zusammenfassung['Menge'] ?> Ticket(s) für
        <?= number_format($zusammenfassung['Preissumme'], 2, ',', '.') ?>&nbsp;&euro;
        <?php if ($zusammenfassung['Rabatt'] > 0) : ?>
            − Gutschein <?= number_format($zusammenfassung['Rabatt'], 2, ',', '.') ?>&nbsp;&euro;
        <?php endif; ?>
        = <strong><?= number_format($zusammenfassung['Gesamt'], 2, ',', '.') ?>&nbsp;&euro;</strong>.<br>
        Reservierungen müssen 30 Minuten vor Filmbeginn an der Kasse abgeholt und bezahlt werden.<br>
        Geben Sie zum Abholen bitte Ihren Namen an.
    </div>
<?php endif; ?>

<?php foreach ($fehler as $msg) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($msg) ?></div>
<?php endforeach; ?>

<form method="post" action="<?= e(seite('reservation_ticket', ['film' => $filmId ?: null])) ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="ch-field">
        <label class="ch-label" for="f-film">Film:</label>
        <select class="ch-input" id="f-film" name="film" required>
            <option value="">– Bitte wählen –</option>
            <?php foreach ($filmeOptionen as $filmOpt) : ?>
                <option value="<?= (int)$filmOpt['film_id'] ?>"
                    <?= ((int)($filmId ?? 0) === (int)$filmOpt['film_id']) ? 'selected' : '' ?>>
                    <?= e($filmOpt['title']) ?> (<?= number_format((float)$filmOpt['price'], 2, ',', '.') ?>&nbsp;&euro;)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="f-name">Name:</label>
        <input class="ch-input" type="text" id="f-name" name="name" maxlength="150" required>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="f-mail">E-Mail:</label>
        <input class="ch-input" type="email" id="f-mail" name="mail" maxlength="100" required>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="f-menge">Bestellmenge (1–20):</label>
        <input class="ch-input" type="number" id="f-menge" name="menge" min="1" max="20" required>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="f-gutschein"><?= icon('gift') ?> Gutscheincode (optional):</label>
        <input class="ch-input" type="text" id="f-gutschein" name="gutschein_code"
               maxlength="32" placeholder="CH-XXXXX-XXXXX" autocomplete="off">
    </div>
    <p class="ch-text-muted">
        Der Endpreis wird server-seitig berechnet (Menge × Ticketpreis, abzüglich Gutschein).
        Eigene Codes: <a href="<?= e(seite('vouchers')) ?>">Meine Gutscheine</a>.
    </p>
    <button class="ch-btn ch-btn--primary" type="submit">Reservieren</button>
    <a class="ch-btn" href="<?= e(seite('reservation')) ?>">Abbrechen</a>
</form>