<?php

/**
 * Partial: my_account — Profile & Identity tab (Rev. 89).
 * Variables: $profil, $meineRollen, $istLdapKonto (controllers/my_account.php).
 */

declare(strict_types=1);
?>
<section class="ch-card ch-mb" aria-labelledby="ess-profil-title">
    <h2 class="ch-card__title" id="ess-profil-title">
        <?= e(__t('Profil & Identität', 'Profile & identity')) ?>
    </h2>
    <dl class="ch-kv">
        <dt><?= e(__t('Benutzername', 'Username')) ?></dt>
        <dd><?= e((string)($profil['name'] ?? '')) ?></dd>
        <dt><?= e(__t('Rolle', 'Role')) ?></dt>
        <dd>
            <?= e((string)($profil['role'] ?? '')) ?>
            <?php if ($meineRollen !== []) : ?>
                · <?= e(implode(', ', $meineRollen)) ?>
            <?php endif; ?>
        </dd>
        <dt><?= e(__t('Authentifizierung', 'Authentication')) ?></dt>
        <dd><?= $istLdapKonto ? 'OpenLDAP / Authentik SSO' : e(__t('Lokales Konto', 'Local account')) ?></dd>
    </dl>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'Die Kontaktdaten werden mit OpenLDAP (ou=people,dc=cinehaus,dc=local) '
            . 'synchronisiert; die Personalakte liegt zusätzlich in Dolibarr (ERP/CRM).',
            'Contact details are synchronised with OpenLDAP (ou=people,dc=cinehaus,dc=local); '
            . 'the personnel file also lives in Dolibarr (ERP/CRM).'
        )) ?>
    </small></p>
</section>

<section class="ch-card ch-mb" aria-labelledby="ess-kontakt-title">
    <h2 class="ch-card__title" id="ess-kontakt-title">
        <?= e(__t('Kontaktdaten', 'Contact details')) ?>
    </h2>
    <form method="post" action="<?= e(seite('my_account') . '&tab=profile') ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="profil_kontakt_speichern">
        <label for="ess-email"><?= e(__t('E-Mail', 'E-mail')) ?></label>
        <input id="ess-email" type="email" name="email" maxlength="254"
               value="<?= e((string)($profil['email'] ?? '')) ?>">
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Speichern', 'Save')) ?>
        </button>
    </form>
</section>

<section class="ch-card ch-mb" aria-labelledby="ess-passwort-title">
    <h2 class="ch-card__title" id="ess-passwort-title">
        <?= e(__t('Passwort & Sicherheit', 'Password & security')) ?>
    </h2>
    <form method="post" action="<?= e(seite('my_account') . '&tab=profile') ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="passwort_aendern">
        <label for="ess-pw-alt"><?= e(__t('Aktuelles Passwort', 'Current password')) ?></label>
        <input id="ess-pw-alt" type="password" name="passwort_aktuell" autocomplete="current-password">
        <label for="ess-pw-neu"><?= e(__t('Neues Passwort (min. 8 Zeichen)', 'New password (min. 8 chars)')) ?></label>
        <input id="ess-pw-neu" type="password" name="passwort_neu" minlength="8" autocomplete="new-password">
        <label for="ess-pw-wdh"><?= e(__t('Neues Passwort wiederholen', 'Repeat new password')) ?></label>
        <input id="ess-pw-wdh" type="password" name="passwort_wieder" minlength="8" autocomplete="new-password">
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Passwort ändern', 'Change password')) ?>
        </button>
    </form>
</section>
