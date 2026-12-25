<div class="ch-grid ch-grid--2">
    <section class="ch-card" aria-labelledby="profil-titel">
        <h2 class="ch-card__title" id="profil-titel">Profil</h2>
        <p class="ch-text-muted">
            Angemeldet als <strong><?= e($b['email']) ?></strong>
            (Rolle: <?= e($b['role']) ?>)
            <?php if ($kundenNummerAnzeige !== null) : ?>
                · Kunden-Nr.: <strong><?= e($kundenNummerAnzeige) ?></strong>
            <?php endif; ?>
        </p>
        <form class="ch-form" method="post" action="<?= e(seite('account')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="profil">
            <div class="ch-field">
                <label class="ch-label" for="name">Name</label>
                <input class="ch-input" type="text" id="name" name="name" maxlength="150"
                       value="<?= e($b['name'] ?? '') ?>" required>
            </div>
            <?php // Rev. 25: optionale zusätzliche Informationen ?>
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="telefon"><?= e(__t(
                        'Telefon (optional)',
                        'Phone (optional)'
                    )) ?></label>
                    <input class="ch-input" type="tel" id="telefon" name="telefon" maxlength="40"
                           value="<?= e($b['phone'] ?? '') ?>">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="geburtsdatum"><?= e(__t(
                        'Geburtsdatum (optional)',
                        'Date of birth (optional)'
                    )) ?></label>
                    <input class="ch-input" type="date" id="geburtsdatum" name="geburtsdatum"
                           value="<?= e(is_string($b['date_of_birth'] ?? null) ? (string)$b['date_of_birth'] : '') ?>">
                </div>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="strasse"><?= e(__t('Straße (optional)', 'Street (optional)')) ?></label>
                <input class="ch-input" type="text" id="strasse" name="strasse" maxlength="120"
                       value="<?= e($b['street'] ?? '') ?>">
            </div>
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="plz"><?= e(__t('PLZ (optional)', 'Postcode (optional)')) ?></label>
                    <input class="ch-input" type="text" id="plz" name="plz" maxlength="10"
                           value="<?= e($b['postal_code'] ?? '') ?>">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="ort"><?= e(__t('Ort (optional)', 'City (optional)')) ?></label>
                    <input class="ch-input" type="text" id="ort" name="ort" maxlength="80"
                           value="<?= e($b['city'] ?? '') ?>">
                </div>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
                'Profil speichern',
                'Save profile'
            )) ?></button>
        </form>
    </section>

    <section class="ch-card" aria-labelledby="passwort-titel">
        <h2 class="ch-card__title" id="passwort-titel"><?= e(__t('Passwort ändern', 'Change password')) ?></h2>
        <form class="ch-form" method="post" action="<?= e(seite('account')) ?>" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="passwort">
            <div class="ch-field">
                <label class="ch-label" for="pw-alt"><?= e(__t('Aktuelles Passwort', 'Current password')) ?></label>
                <input class="ch-input" type="password" id="pw-alt" name="passwort_alt" required
                       autocomplete="current-password">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pw-neu"><?= e(__t(
                    'Neues Passwort (mind. 10 Zeichen)',
                    'New password (min. 10 characters)'
                )) ?></label>
                <input class="ch-input" type="password" id="pw-neu" name="passwort_neu"
                       minlength="10" required autocomplete="new-password">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pw-neu2"><?= e(__t(
                    'Neues Passwort wiederholen',
                    'Repeat new password'
                )) ?></label>
                <input class="ch-input" type="password" id="pw-neu2" name="passwort_neu2"
                       minlength="10" required autocomplete="new-password">
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('lock') ?><?= e(__t(
                'Passwort ändern',
                'Change password'
            )) ?></button>
        </form>
    </section>
</div>

<?php // ===== Rev. 80: gespeicherte Zahlungsmethoden (PayPal · Kreditkarte · EC/SEPA) ===== ?>
<section class="ch-card ch-mb" aria-labelledby="zahlungsmethoden-titel">
    <h2 class="ch-card__title" id="zahlungsmethoden-titel"><?= e(__t(
        'Zahlungsmethoden',
        'Payment methods'
    )) ?></h2>
    <p class="ch-text-muted"><small><?= e(__t(
        'Gespeichert werden nur Referenzen (E-Mail, letzte 4 Ziffern, IBAN) – niemals vollständige '
        . 'Kartendaten oder Sicherheitscodes.',
        'Only references are stored (email, last 4 digits, IBAN) – never full card data or security codes.'
    )) ?></small></p>
    <?php if ($zahlungsmethoden === []) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Noch keine Zahlungsmethode gespeichert.',
            'No payment method saved yet.'
        )) ?></p>
    <?php else : ?>
        <?php foreach ($zahlungsmethoden as $idx => $zm) : ?>
            <?php
            if (($zm['typ'] ?? '') === 'paypal') {
                $zmLabel = 'PayPal: ' . (string)($zm['email'] ?? '');
            } elseif (($zm['typ'] ?? '') === 'kreditkarte') {
                $zmLabel = 'Kreditkarte: ****' . (string)($zm['last4'] ?? '')
                    . ' (' . (string)($zm['expiry'] ?? '') . ')';
            } else {
                $zmLabel = 'EC / SEPA: ' . (string)($zm['iban'] ?? '');
            }
            ?>
            <div class="ch-payment-card">
                <span><?= e($zmLabel) ?></span>
                <form method="post" action="<?= e(seite('account')) ?>" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="zahlungsmethode_loeschen">
                    <input type="hidden" name="zahlung_idx" value="<?= (int)$idx ?>">
                    <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= e(__t(
                        'Entfernen',
                        'Remove'
                    )) ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form class="ch-form ch-mb" method="post" action="<?= e(seite('account')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="zahlungsmethode_hinzufuegen">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="zm-typ"><?= e(__t('Zahlungsart', 'Payment type')) ?></label>
                <select class="ch-input" id="zm-typ" name="zahlung_typ">
                    <option value="paypal">PayPal</option>
                    <option value="kreditkarte"><?= e(__t('Kreditkarte', 'Credit card')) ?></option>
                    <option value="sepa"><?= e(__t('EC / SEPA-Lastschrift', 'EC / SEPA direct debit')) ?></option>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="zm-paypal"><?= e(__t('PayPal-E-Mail', 'PayPal email')) ?></label>
                <input class="ch-input" id="zm-paypal" type="email" name="paypal_email" maxlength="254"
                       placeholder="name@example.com">
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="zm-last4"><?= e(__t(
                    'Kreditkarte: letzte 4 Ziffern',
                    'Credit card: last 4 digits'
                )) ?></label>
                <input class="ch-input" id="zm-last4" type="text" name="kk_last4" maxlength="4"
                       inputmode="numeric" placeholder="1234">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="zm-expiry"><?= e(__t('Gültig bis (MM/JJ)', 'Expiry (MM/YY)')) ?></label>
                <input class="ch-input" id="zm-expiry" type="text" name="kk_expiry" maxlength="5"
                       placeholder="12/28">
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="zm-iban"><?= e(__t('SEPA: IBAN', 'SEPA: IBAN')) ?></label>
                <input class="ch-input" id="zm-iban" type="text" name="sepa_iban" maxlength="34"
                       placeholder="DE00 0000 0000 0000 0000 00">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="zm-bic"><?= e(__t(
                    'SEPA: BIC (optional)',
                    'SEPA: BIC (optional)'
                )) ?></label>
                <input class="ch-input" id="zm-bic" type="text" name="sepa_bic" maxlength="11"
                       placeholder="GENODEF1XXX">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t(
            'Zahlungsmethode hinzufügen',
            'Add payment method'
        )) ?></button>
    </form>
</section>
