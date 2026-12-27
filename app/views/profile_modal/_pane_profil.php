<?php

/**
 * Partial: "Mein Profil" modal — tab 1 "Profil & Sicherheit" (Rev. 102).
 * Sub-cards: Profil & Identität · Kontaktdaten · Passwort & Sicherheit.
 * Forms keep the exact POST actions of views/my_account/_tab_profile.php.
 */

declare(strict_types=1);

$pmKey = 'profil';
?>
<div class="ch-pmodal__pane<?= $pmActive === $pmKey ? ' is-active' : '' ?>"
     id="ch-pmodal-pane-<?= e($pmKey) ?>" data-pmodal-pane="<?= e($pmKey) ?>"
     role="tabpanel" aria-labelledby="ch-pmodal-tab-<?= e($pmKey) ?>">

    <?php mc_accordion_start('pm-identitaet', __t('Profil & Identität', 'Profile & identity'), '', 'user', true); ?>
    <dl class="ch-kv">
        <dt><?= e(__t('Benutzername', 'Username')) ?></dt>
        <dd><?= e((string)($profil['name'] ?? '')) ?></dd>
        <dt><?= e(__t('Rolle', 'Role')) ?></dt>
        <dd>
            <?= e((string)($profil['role'] ?? '')) ?>
            <?php if ($meineRollen !== []) : ?> · <?= e(implode(', ', $meineRollen)) ?><?php endif; ?>
        </dd>
        <dt><?= e(__t('Authentifizierung', 'Authentication')) ?></dt>
        <dd><?= $istLdapKonto ? 'OpenLDAP / Authentik SSO' : e(__t('Lokales Konto', 'Local account')) ?></dd>
    </dl>
    <?php mc_accordion_end(); ?>

    <?php mc_accordion_start('pm-kontakt', __t('Kontaktdaten', 'Contact details'), '', 'mail', true); ?>
    <form class="ch-form" method="post" action="<?= e(seite('employee_profile')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="profil_kontakt_speichern">
        <div class="ch-field">
            <label class="ch-label" for="pm-email"><?= e(__t('E-Mail', 'E-mail')) ?></label>
            <input class="ch-input" id="pm-email" type="email" name="email" maxlength="254"
                   value="<?= e((string)($profil['email'] ?? '')) ?>">
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
    </form>
    <?php mc_accordion_end(); ?>

    <?php mc_accordion_start('pm-passwort', __t('Passwort & Sicherheit', 'Password & security'), '', 'shield', true); ?>
    <form class="ch-form" method="post" action="<?= e(seite('employee_profile')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="passwort_aendern">
        <div class="ch-field">
            <label class="ch-label" for="pm-pw-alt"><?= e(__t('Aktuelles Passwort', 'Current password')) ?></label>
            <input class="ch-input" id="pm-pw-alt" type="password" name="passwort_aktuell"
                   autocomplete="current-password">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="pm-pw-neu"><?= e(__t('Neues Passwort (min. 8 Zeichen)', 'New password (min. 8 chars)')) ?></label>
            <input class="ch-input" id="pm-pw-neu" type="password" name="passwort_neu" minlength="8"
                   autocomplete="new-password">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="pm-pw-wdh"><?= e(__t('Neues Passwort wiederholen', 'Repeat new password')) ?></label>
            <input class="ch-input" id="pm-pw-wdh" type="password" name="passwort_wieder" minlength="8"
                   autocomplete="new-password">
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Passwort ändern', 'Change password')) ?></button>
    </form>
    <?php mc_accordion_end(); ?>
</div>
