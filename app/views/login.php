<?php

/**
 * View: login (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/login.php).
 */

declare(strict_types=1);

?>
<h1 class="ch-title">Anmelden</h1>

<style>
.ch-login-tabs { display: flex; gap: .5rem; margin-bottom: 1rem; flex-wrap: wrap; }
.ch-login-tabs a { padding: .4rem .9rem; border-radius: 999px; border: 1px solid var(--ch-border, #3a3a44);
                   text-decoration: none; }
.ch-login-tabs a.is-active { background: var(--ch-primary, #e8b63a); color: #111; font-weight: 700; }
</style>

<nav class="ch-login-tabs" aria-label="Anmeldeart">
    <?php if (app_modus() === 'all' || app_modus() === 'public') : ?>
    <a class="ch-login-tabs__tab<?= $loginTab === 'kunde' ? ' is-active' : '' ?>"
       href="<?= e(seite('login')) ?>"><?= e(__t('Kunde', 'Customer')) ?></a>
    <?php endif; ?>
    <a class="ch-login-tabs__tab<?= $loginTab === 'mitarbeiter' ? ' is-active' : '' ?>"
       href="<?= e(seite('login', ['rolle' => 'mitarbeiter'])) ?>"><?=
        e(__t('Mitarbeiter / Admin (SSO)', 'Staff / Admin (SSO)')) ?></a>
    <a class="ch-login-tabs__tab<?= $loginTab === 'webadmin' ? ' is-active' : '' ?>"
       href="<?= e(seite('login', ['webadmin' => '1'])) ?>">Website-Admin</a>
</nav>

<?php // Rev. 82: Authentik SSO button (manual trigger; auto-redirect stays optional). ?>
<?php // Rev. 83: SSO is internal-only (never in public mode) and never for the Website-Admin tab. ?>
<?php if (function_exists('authentik_ist_aktiv') && authentik_ist_aktiv()
          && app_modus() !== 'public' && $loginTab !== 'webadmin') : ?>
    <div style="margin-bottom:1rem;">
        <a class="ch-btn ch-btn--primary" href="<?= e(seite('login', ['sso' => '1'])) ?>">
            <?= e(__t(
                'Mit CINEHAUS SSO (Authentik) anmelden',
                'Sign in with CINEHAUS SSO (Authentik)'
            )) ?>
        </a>
    </div>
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
        <label class="ch-label" for="email"><?= $loginTab === 'mitarbeiter'
            ? 'Benutzername oder E-Mail' : 'E-Mail oder Benutzername' ?></label>
        <input class="ch-input" type="text" id="email" name="email" maxlength="254" required
               autocomplete="username" autofocus>
        <small class="ch-text-muted">
            <?php if ($loginTab === 'webadmin') : ?>
                Website-Administration (cinewebadmin) — lokales Konto, kein SSO.
                Zugang nur für dieses eine Konto (ADR-Rev83-02).
            <?php elseif ($loginTab === 'mitarbeiter') : ?>
                Mitarbeiter: Benutzername (z. B. lbergmann), Admin: E-Mail. Anmeldung zuerst über
                LDAP/IAM; bei LDAP-Ausfall lokales Break-glass-Konto per E-Mail.
            <?php else : ?>
                Rev. 16: Anmeldung auch mit Benutzername möglich (z. B. Test-Konto „Test").
            <?php endif; ?>
        </small>
    </div>

    <div class="ch-field">
        <label class="ch-label" for="passwort">Passwort</label>
        <input class="ch-input" type="password" id="passwort" name="passwort"
               required autocomplete="current-password">
    </div>

    <button class="ch-btn ch-btn--primary" type="submit"><?= icon('lock') ?>Anmelden</button>
    <?php if ($loginTab === 'kunde') : ?>
        <a class="ch-btn" href="<?= e(seite('register')) ?>">Neu hier? Registrieren</a>
    <?php endif; ?>
</form>
