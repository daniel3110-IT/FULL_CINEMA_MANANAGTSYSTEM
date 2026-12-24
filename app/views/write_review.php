<?php

/**
 * View: write_review (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/write_review.php).
 * Rev. 46 (M4): film-bound review form (1–5 stars + text, login required).
 */

declare(strict_types=1);

?>
<?php if ($filmKontext !== null) : ?>
<h1 class="ch-title">Film bewerten: <?= e((string)$filmKontext['Titel']) ?></h1>

<?php if ($erfolg) : ?>
    <div class="ch-alert ch-alert--success" role="status">
        Danke! Ihre Bewertung wurde gespeichert und erscheint nach der Freigabe.
    </div>
<?php endif; ?>

<?php foreach ($fehler as $msg) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($msg) ?></div>
<?php endforeach; ?>

<?php if ($eigeneBewertung !== null) : ?>
    <p class="ch-text-muted ch-mb">
        Ihre bisherige Bewertung: <strong><?= (int)($eigeneBewertung['Bewertung'] ?? 0) ?>/5</strong>
        (Status: <?= e((string)($eigeneBewertung['Status'] ?? 'pending')) ?>) –
        eine neue Eingabe ersetzt sie.
    </p>
<?php endif; ?>

<?php if (benutzer_id() === null) : ?>
    <div class="ch-alert ch-alert--error" role="alert">
        Bitte <a href="<?= e(seite('login')) ?>">melden Sie sich an</a>, um einen Film zu bewerten.
    </div>
<?php else : ?>
<form class="ch-form" method="post"
      action="<?= e(seite('write_review', ['film' => (int)$filmKontext['ID_Film']])) ?>" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="film" value="<?= (int)$filmKontext['ID_Film'] ?>">

    <div class="ch-field">
        <label class="ch-label" for="b-bewertung">Bewertung (1–5 Sterne):</label>
        <select class="ch-input" id="b-bewertung" name="bewertung" required>
            <?php for ($i = 1; $i <= 5; $i++) : ?>
                <option value="<?= $i ?>" <?= ((int)($eigeneBewertung['Bewertung'] ?? 0) === $i) ? 'selected' : '' ?>>
                    <?= str_repeat('★', $i) ?> (<?= $i ?>/5)
                </option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="b-text">Rezension (optional, max. 2000 Zeichen):</label>
        <textarea class="ch-input" id="b-text" name="text" rows="5"
                  maxlength="2000"><?= e((string)($eigeneBewertung['text'] ?? '')) ?></textarea>
    </div>
    <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?>Bewertung absenden</button>
    <a class="ch-btn" href="<?= e(seite('film', ['film' => (int)$filmKontext['ID_Film']])) ?>">Zurück zum Film</a>
</form>
<?php endif; ?>

<?php else : ?>
<h1 class="ch-title">Ihre Rezension</h1>

<?php if ($erfolg) : ?>
    <div class="ch-alert ch-alert--success" role="status">
        Ihr Eintrag wurde gespeichert und erscheint nach der Freigabe.
    </div>
<?php endif; ?>

<?php foreach ($fehler as $msg) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($msg) ?></div>
<?php endforeach; ?>

<form class="ch-form" method="post" action="<?= e(seite('write_review')) ?>" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="ch-field">
        <label class="ch-label" for="g-name">Name:</label>
        <input class="ch-input" type="text" id="g-name" name="name" maxlength="150" required>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="g-mail">E-Mail:</label>
        <input class="ch-input" type="email" id="g-mail" name="mail" maxlength="100" required>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="g-text">Text:</label>
        <textarea class="ch-input" id="g-text" name="text" rows="5" maxlength="2000" required></textarea>
    </div>
    <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?>Absenden</button>
    <a class="ch-btn"
       href="<?= e(seite('reviews')) ?>">Rezensionen lesen</a>
</form>
<?php endif; ?>