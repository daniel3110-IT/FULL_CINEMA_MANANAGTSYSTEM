<?php

/**
 * View: login (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/login.php).
 *
 * Rev. 89: two account-type buttons (Benutzer / Mitarbeiter) — each button
 * takes its OWN path without any cross-check (fast):
 *   kunde  → local customer DB only (LDAP never queried)
 *   mitarbeiter → LDAP first (local staff fallback e.g. cinewebadmin)
 * ?webadmin=1 keeps the dedicated cinewebadmin entry (ADR-Rev83-02; optional since Rev. 92).
 *
 * Rev. 91: centred login card (max-width 480px) inside the main viewport area.
 *
 * Rev. 92: Management Center (:8098, CINEHAUS_APP_MODE=admin) — dedicated
 * CineHouse employee login screen: brand header + "Mitarbeiter-Anmeldung"
 * heading, single credential form (OpenLDAP / Authentik SSO / local fallback)
 * and a secondary "Back to Cinema Website" action.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/service_urls.php';   // Rev. 90: env-portable URLs

$istMcLogin = function_exists('app_modus') && app_modus() === 'admin';
?>
<div class="ch-login<?= $istMcLogin ? ' ch-login--mc' : '' ?>">
    <?php if ($istMcLogin) : ?>
        <div class="ch-login__brand">
            <span class="ch-brand">
                <?= icon('cinehouse') ?>
                <span class="ch-wordmark">CineHouse</span>
            </span>
            <span class="ch-badge"><?= e(__t('Management Center', 'Management Center')) ?></span>
        </div>
        <h1 class="ch-title"><?= e(__t('Mitarbeiter-Anmeldung', 'Staff sign-in')) ?></h1>
        <p class="ch-login__subtitle ch-text-muted">
            <?= e(__t(
                'Anmeldung mit lokalem Konto oder OpenLDAP- / Authentik-SSO-Account.',
                'Sign in with a local account or an OpenLDAP / Authentik SSO account.'
            )) ?>
        </p>
    <?php else : ?>
        <h1 class="ch-title">Anmelden</h1>
    <?php endif; ?>

    <?php if ($loginTab !== 'webadmin' && !$istMcLogin) : ?>
        <?php // Rev. 89: Kontotyp-Buttons – Benutzer (lokaler Account) vs.
              // Mitarbeiter (LDAP-Account). Aktiv = gefüllt (primary), inaktiv = Outline.
              // Kein automatischer Abgleich – jeder Button nimmt seinen eigenen Weg. ?>
        <nav class="ch-login-toggle" aria-label="<?= e(__t('Kontotyp', 'Account type')) ?>">
            <a class="ch-btn<?= $loginTab === 'kunde' ? ' ch-btn--primary' : '' ?>"
               href="<?= e(seite('login', ['rolle' => 'kunde'])) ?>"
               <?= $loginTab === 'kunde' ? 'aria-current="page"' : '' ?>>
                <?= icon('user') ?><?= e(__t('Benutzer', 'User')) ?>
            </a>
            <a class="ch-btn<?= $loginTab === 'mitarbeiter' ? ' ch-btn--primary' : '' ?>"
               href="<?= e(seite('login', ['rolle' => 'mitarbeiter'])) ?>"
               <?= $loginTab === 'mitarbeiter' ? 'aria-current="page"' : '' ?>>
                <?= icon('users') ?><?= e(__t('Mitarbeiter', 'Staff')) ?>
            </a>
        </nav>
    <?php endif; ?>

    <?php if ($fehler !== null) : ?>
        <div class="ch-alert ch-alert--error" role="alert"><?= e($fehler) ?></div>
    <?php endif; ?>
    <?php if ($ssoFehler ?? false) : ?>
        <?php // Rev. 101: fail-fast notice — Authentik unreachable, local login stays open. ?>
        <div class="ch-alert ch-alert--error" role="alert">
            <?= e(__t(
                'Authentik SSO ist derzeit nicht erreichbar – bitte lokale Anmeldung verwenden.',
                'Authentik SSO is currently unreachable – please use the local sign-in.'
            )) ?>
        </div>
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
                    Website-Administration — lokales Konto, kein SSO.
                    Der Bereich folgt RBAC (Rev. 92) — cinewebadmin ist optional.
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
        <?php if (($ssoAktiv ?? false) && $loginTab !== 'webadmin') : ?>
            <?php // Rev. 101: Authentik OIDC entry — shown only while SSO is active. ?>
            <a class="ch-btn ch-login__sso" href="<?= e(seite('sso', ['aktion' => 'oidc_start'])) ?>">
                <?= icon('key') ?> <?= e(__t('Mit Authentik SSO anmelden', 'Sign in with Authentik SSO')) ?>
            </a>
        <?php endif; ?>
        <?php if ($istMcLogin) : ?>
            <a class="ch-btn ch-login__back" href="<?= e(service_url('cinema_website')) ?>/">
                ← <?= e(__t('Zurück zur Cinema Website', 'Back to Cinema Website')) ?>
            </a>
        <?php endif; ?>
        <?php if ($loginTab !== 'webadmin'
                  && (app_modus() === 'all' || app_modus() === 'public')) : ?>
            <a class="ch-btn" href="<?= e(seite('register')) ?>">Neu hier? Registrieren</a>
        <?php endif; ?>
    </form>
</div>
