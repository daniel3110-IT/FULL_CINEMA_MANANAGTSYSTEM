<?php

/**
 * View: register (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/register.php).
 */

declare(strict_types=1);

?>
<h1 class="ch-title">Registrieren</h1>

<?php if ($fehler) : ?>
    <div class="ch-alert ch-alert--error" role="alert">
        <ul class="ch-list ch-list--plain">
            <?php foreach ($fehler as $f) :
                ?><li><?= e($f) ?></li><?php
            endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<p>
    Mit einem Konto können Sie Reservierungen vornehmen und stornieren.
    Ihre Daten werden ausschließlich für diesen Zweck gespeichert
    (siehe <a href="<?= e(seite('privacy')) ?>">Datenschutz</a>).
</p>

<form class="ch-form" method="post" action="<?= e(seite('register')) ?>" data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="ch-field">
        <label class="ch-label" for="name">Name</label>
        <input class="ch-input" type="text" id="name" name="name" maxlength="150"
               required value="<?= e($wertName) ?>">
    </div>

    <div class="ch-field">
        <label class="ch-label" for="email">E-Mail (Ihr Login)</label>
        <input class="ch-input" type="email" id="email" name="email" maxlength="254"
               required value="<?= e($wertEmail) ?>">
    </div>

    <div class="ch-field">
        <label class="ch-label" for="passwort">Passwort (mind. 10 Zeichen)</label>
        <input class="ch-input" type="password" id="passwort" name="passwort"
               minlength="10" required autocomplete="new-password">
    </div>

    <div class="ch-field">
        <label class="ch-label" for="passwort2">Passwort wiederholen</label>
        <input class="ch-input" type="password" id="passwort2" name="passwort2"
               minlength="10" required autocomplete="new-password">
    </div>

    <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?>Konto anlegen</button>
    <a class="ch-btn" href="<?= e(seite('login')) ?>">Schon registriert? Anmelden</a>
</form>
