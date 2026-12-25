<?php

/**
 * View: login (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/login.php).
 *
 * Rev. 89: two account-type buttons (Mitglied lokal / Mitarbeiter LDAP) —
 * each button takes its OWN path without any cross-check (fast):
 *   kunde  → local customer DB only (LDAP never queried)
 *   mitarbeiter → LDAP first (local staff fallback e.g. cinewebadmin)
 * ?webadmin=1 keeps the dedicated cinewebadmin entry (ADR-Rev83-02).
 */

declare(strict_types=1);

?>
<h1 class="ch-title">Anmelden</h1>

<?php if ($loginTab !== 'webadmin') : ?>
    <?php // Rev. 89: Kontotyp-Buttons – Mitglied (lokaler Account) vs.
          // Mitarbeiter (LDAP-Account). Aktiv = gefüllt (primary), inaktiv = Outline.
          // Kein automatischer Abgleich – jeder Button nimmt seinen eigenen Weg. ?>
    <nav class="ch-login-toggle" aria-label="Kontotyp">
        <a class="ch-btn<?= $loginTab === 'kunde' ? ' ch-btn--primary' : '' ?>"
           href="<?= e(seite('login', ['rolle' => 'kunde'])) ?>"
           <?= $loginTab === 'kunde' ? 'aria-current="page"' : '' ?>><?= icon('user') ?>Mitglied (lokal)</a>
        <a class="ch-btn<?= $loginTab === 'mitarbeiter' ? ' ch-btn--primary' : '' ?>"
           href="<?= e(seite('login', ['rolle' => 'mitarbeiter'])) ?>"
           <?= $loginTab === 'mitarbeiter' ? 'aria-current="page"' : '' ?>><?= icon('users') ?>Mitarbeiter (LDAP)</a>
    </nav>
<?php endif; ?>

<?php if ($fehler !== null) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($fehler) ?></div>
<?php endif; ?>

<form class="ch-form" method="post" action="<?= e(seite('login')) ?>"
      data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="rolle" value="<?= e($loginTab) ?>">
    <?php if ($redirectZiel !== '') : ?>
        <input type="hidden" name="redirect"
               value="<?= e(substr($redirectZiel, strlen('index.php?seite='))) ?>">
    <?php endif; ?>

    <div class="ch-field">
        <label class="ch-label" for="email">E-Mail oder Benutzername</label>
        <input class="ch-input" type="text" id="email" name="email" maxlength="254" required
               autocomplete="username" autofocus>
        <small class="ch-text-muted">
            <?php if ($loginTab === 'webadmin') : ?>
                Website-Administration (cinewebadmin) — lokales Konto, kein SSO.
                Zugang nur für dieses eine Konto (ADR-Rev83-02).
            <?php elseif ($loginTab === 'mitarbeiter') : ?>
                Mitarbeiter- &amp; Admin-Anmeldung über LDAP (OpenLDAP) — z. B.
                super_admin, qa01, emp001 …; lokale Verwaltungskonten
                (cinewebadmin) funktionieren hier ebenfalls.
            <?php else : ?>
                Mitglieder-Anmeldung mit lokalem Konto (E-Mail oder Benutzername).
            <?php endif; ?>
        </small>
    </div>

    <div class="ch-field">
        <label class="ch-label" for="passwort">Passwort</label>
        <input class="ch-input" type="password" id="passwort" name="passwort"
               required autocomplete="current-password">
    </div>

    <button class="ch-btn ch-btn--primary" type="submit"><?= icon('lock') ?>Anmelden</button>
    <?php if ($loginTab !== 'webadmin'
              && (app_modus() === 'all' || app_modus() === 'public')) : ?>
        <a class="ch-btn" href="<?= e(seite('register')) ?>">Neu hier? Registrieren</a>
    <?php endif; ?>
</form>
