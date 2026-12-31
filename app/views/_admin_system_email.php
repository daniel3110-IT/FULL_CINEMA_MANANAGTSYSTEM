<?php

/**
 * Partial: Admin-Interface → System → E-Mail-Versand
 * (extracted from admin_system.php – Phase II S2-005 split, keeps the
 * host view under the 350-line cap). Controller variables live in scope.
 */

declare(strict_types=1);
?>
<!-- ===== Rev. 24: E-Mail-Versand ===== -->
<details class="ch-card ch-mb" id="sys-email">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('mail') ?> <?= e(__t(
            'E-Mail-Versand (Bestätigungen & Rechnungen)',
            'Email delivery (confirmations & invoices)'
        )) ?>
        <span class="ch-badge ch-badge--<?= $mailModus !== 'simulation' ? 'ok' : 'storniert' ?>">
            <?= e($mailModus) ?></span>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Modus',
            'Mode'
        )) ?> <strong>simulation</strong>: <?= e(__t(
            'Mails landen im Mail-Simulator (Web-Ansicht unter',
            'emails land in the mail simulator (web view at'
        )) ?>
        <?= e(__t(
            'der Simulator-URL, Port 8084).',
            'the simulator URL, port 8084).'
        )) ?> <strong>php</strong>: <?= e(__t(
            'serverinterner mail()-Versand.',
            'server-internal mail() delivery.'
        )) ?>
        <strong>smtp</strong>: <?= e(__t(
            'eigener SMTP-Client — funktioniert z. B. auch gegen einen',
            'own SMTP client — also works e.g. against an'
        )) ?>
        <?= e(__t(
            'bestehenden SMTP-Server. Das SMTP-Passwort gehört NIEMALS in die Datenbank,',
            'existing SMTP server. The SMTP password NEVER belongs in the database,'
        )) ?>
        <?= e(__t('sondern nur der Name einer Umgebungsvariable.', 'only the name of an environment variable.')) ?>
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="email_speichern">
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Versand-Modus', 'Delivery mode')) ?></label>
                <select class="ch-input" name="mail_modus">
                    <?php foreach (['simulation', 'php', 'smtp'] as $opt) : ?>
                        <?php $optSel = $mailModus === $opt ? 'selected' : ''; ?>
                        <option value="<?= e($opt) ?>" <?= $optSel ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'Mail-Simulator-URL',
                'Mail simulator URL'
            )) ?></label>
                <input class="ch-input" name="mail_sim_url" type="url" maxlength="255"
                       value="<?= e(konfiguration('mail_sim_url', 'http://localhost:8084')) ?>"></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'SMTP-Host (Modus smtp)',
                'SMTP host (smtp mode)'
            )) ?></label>
                <input class="ch-input" name="mail_smtp_host" maxlength="190"
                       value="<?= e(konfiguration('mail_smtp_host', '')) ?>" placeholder="<?= e(__t(
                           'z. B. mail.example.de',
                           'e.g. mail.example.de'
                       )) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('SMTP-Port', 'SMTP port')) ?></label>
                <input class="ch-input" name="mail_smtp_port" type="number" min="1" max="65535"
                       value="<?= e(konfiguration('mail_smtp_port', '587')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('SMTP-Benutzer', 'SMTP user')) ?></label>
                <input class="ch-input" name="mail_smtp_user" maxlength="190"
                       value="<?= e(konfiguration('mail_smtp_user', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'SMTP-Passwort (nur ENV-VARIABLENNAME!)',
                'SMTP password (ENV VARIABLE NAME only!)'
            )) ?></label>
                <input class="ch-input" name="mail_smtp_pass_env" maxlength="64"
                       value="<?= e(konfiguration('mail_smtp_pass_env', '')) ?>" placeholder="<?= e(__t(
                           'z. B. KINO_SMTP_PASS',
                           'e.g. KINO_SMTP_PASS'
                       )) ?>"></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Absender-Adresse', 'Sender address')) ?></label>
                <input class="ch-input" name="mail_absender" type="email" maxlength="254"
                       value="<?= e(konfiguration('mail_absender', 'noreply@cinehaus.example')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Absender-Name', 'Sender name')) ?></label>
                <input class="ch-input" name="mail_absender_name" maxlength="100"
                       value="<?= e(konfiguration('mail_absender_name', 'CINEHAUS Kinokasse')) ?>"></div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
            'E-Mail speichern',
            'Save email'
        )) ?></button>
    </form>
</details>
