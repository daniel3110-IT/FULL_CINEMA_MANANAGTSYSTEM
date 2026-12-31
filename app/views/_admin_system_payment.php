<?php

/**
 * Partial: Admin-Interface → System → Bezahlung (Anbieter + Betriebsart)
 * (extracted from admin_system.php – Phase II S2-005 split, keeps the
 * host view under the 350-line cap). Controller variables live in scope.
 */

declare(strict_types=1);
?>
<!-- ===== Rev. 24: Bezahlung (Zahlungsanbieter + Betriebsart) ===== -->
<details class="ch-card ch-mb" id="sys-bezahlung">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('star') ?> <?= e(__t('Bezahlung – Zahlungsanbieter', 'Payment – payment provider')) ?>
        <span class="ch-badge ch-badge--<?= $zahlungAnbieter !== 'keine' ? 'ok' : 'storniert' ?>">
            <?= e($zahlungAnbieter) ?> · <?= e($zahlungModus) ?>
        </span>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Aktiver Anbieter für Online-Zahlungen nach der Buchung. Im Modus',
            'Active provider for online payments after booking. In'
        )) ?>
        <strong>simulation</strong> <?= e(__t(
            'laufen alle Zahlungen über die Docker-Simulatoren',
            'all payments run via the Docker simulators'
        )) ?>
        (<code>bash dev_and_test/simulations/simctl.sh …</code> <?= e(__t(
            'bzw. Control Center) — ideal zum',
            'or Control Center) — ideal for'
        )) ?>
        <?= e(__t('Testen ohne echte Konten.', 'testing without real accounts.')) ?>
        <?= e(__t(
            'Der',
            'The'
        )) ?> <strong>live</strong> <?= e(__t(
            'Modus erfordert echte API-Keys ausschließlich als',
            'mode requires real API keys exclusively as'
        )) ?>
        <?= e(__t(
            'Umgebungsvariablen',
            'environment variables'
        )) ?> (<code>PAYPAL_CLIENT_ID</code>/<code>PAYPAL_CLIENT_SECRET</code>,
        <code>STRIPE_SECRET_KEY</code>; <?= e(__t(
            'Werte niemals hier eintragen!). Kreditkarten werden',
            'never enter values here!). Credit cards are'
        )) ?>
        <?= e(__t(
            'bewusst über das gewählte Gateway abgerechnet (kein direkter Acquirer-Zugriff).',
            'deliberately billed via the selected gateway (no direct acquirer access).'
        )) ?>
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="zahlung_speichern">
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Zahlungsanbieter', 'Payment provider')) ?></label>
                <select class="ch-input" name="zahlung_anbieter">
                    <?php foreach (['keine', 'paypal', 'stripe', 'kreditkarte'] as $opt) : ?>
                        <?php $optSel = $zahlungAnbieter === $opt ? 'selected' : ''; ?>
                        <option value="<?= e($opt) ?>" <?= $optSel ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Betriebsart', 'Operating mode')) ?></label>
                <select class="ch-input" name="zahlung_modus">
                    <?php foreach (['simulation', 'live'] as $opt) : ?>
                        <?php $optSel = $zahlungModus === $opt ? 'selected' : ''; ?>
                        <option value="<?= e($opt) ?>" <?= $optSel ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'Simulator-URL PayPal',
                'Simulator URL PayPal'
            )) ?></label>
                <input class="ch-input" name="sim_paypal_url" type="url" maxlength="255"
                       value="<?= e(konfiguration('sim_paypal_url', 'http://localhost:8081')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'Simulator-URL Stripe',
                'Simulator URL Stripe'
            )) ?></label>
                <input class="ch-input" name="sim_stripe_url" type="url" maxlength="255"
                       value="<?= e(konfiguration('sim_stripe_url', 'http://localhost:8082')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'Simulator-URL Kreditkarte',
                'Simulator URL credit card'
            )) ?></label>
                <input class="ch-input" name="sim_kreditkarte_url" type="url" maxlength="255"
                       value="<?= e(konfiguration('sim_kreditkarte_url', 'http://localhost:8083')) ?>"></div>
        </div>
        <div class="ch-field"><label class="ch-label"><?= e(__t(
            'PayPal Live-Basis-URL (Sandbox/Live-Umschaltung)',
            'PayPal live base URL (sandbox/live switch)'
        )) ?></label>
            <input class="ch-input" name="paypal_live_base_url" type="url" maxlength="255"
                   value="<?= e(konfiguration('paypal_live_base_url', 'https://api-m.sandbox.paypal.com')) ?>"></div>
        <?php // Rev. 72 (Slice 2): self-service company bank account + live provider credentials.
              // Secrets NEVER go into the DB — only the NAME of the env variable (value lives in .env). ?>
        <h3 class="ch-subsubtitle"><?= e(__t('Firmenkonto (Bankverbindung)', 'Company bank account')) ?></h3>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Kontoinhaber', 'Account holder')) ?></label>
                <input class="ch-input" name="bank_kontoinhaber" maxlength="120"
                       value="<?= e(konfiguration('bank_kontoinhaber', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Bank', 'Bank')) ?></label>
                <input class="ch-input" name="bank_name" maxlength="120"
                       value="<?= e(konfiguration('bank_name', '')) ?>"></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label">IBAN</label>
                <input class="ch-input" name="bank_iban" maxlength="42"
                       value="<?= e(konfiguration('bank_iban', '')) ?>"
                       placeholder="DE00 0000 0000 0000 0000 00"></div>
            <div class="ch-field"><label class="ch-label">BIC</label>
                <input class="ch-input" name="bank_bic" maxlength="16"
                       value="<?= e(konfiguration('bank_bic', '')) ?>"></div>
        </div>
        <h3 class="ch-subsubtitle"><?= e(__t(
            'Live-Zugangsdaten (nur ENV-Variablennamen)',
            'Live credentials (ENV variable names only)'
        )) ?></h3>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label">PayPal Client-ID (Env-Name)</label>
                <input class="ch-input" name="paypal_client_id_env" maxlength="64"
                       value="<?= e(konfiguration('paypal_client_id_env', '')) ?>"
                       placeholder="PAYPAL_CLIENT_ID"></div>
            <div class="ch-field"><label class="ch-label">PayPal Client-Secret (Env-Name)</label>
                <input class="ch-input" name="paypal_client_secret_env" maxlength="64"
                       value="<?= e(konfiguration('paypal_client_secret_env', '')) ?>"
                       placeholder="PAYPAL_CLIENT_SECRET"></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label">Stripe Secret-Key (Env-Name)</label>
                <input class="ch-input" name="stripe_secret_key_env" maxlength="64"
                       value="<?= e(konfiguration('stripe_secret_key_env', '')) ?>"
                       placeholder="STRIPE_SECRET_KEY"></div>
            <div class="ch-field"><label class="ch-label">Stripe Publishable-Key (Env-Name)</label>
                <input class="ch-input" name="stripe_publishable_key_env" maxlength="64"
                       value="<?= e(konfiguration('stripe_publishable_key_env', '')) ?>"
                       placeholder="STRIPE_PUBLISHABLE_KEY"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'Kreditkarten-Gateway (Env-Name)',
                'Credit-card gateway (Env name)'
            )) ?></label>
                <input class="ch-input" name="kreditkarte_api_key_env" maxlength="64"
                       value="<?= e(konfiguration('kreditkarte_api_key_env', '')) ?>"
                       placeholder="KREDITKARTE_API_KEY"></div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
            'Zahlung speichern',
            'Save payment'
        )) ?></button>
    </form>
</details>
