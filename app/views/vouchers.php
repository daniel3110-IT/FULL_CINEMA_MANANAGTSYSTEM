<?php

/**
 * View: vouchers (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/vouchers.php).
 */

?>
<h1 class="ch-title">Gutscheine</h1>
<p class="ch-text-muted ch-mb">
    Geschenk- oder Spar-Gutschein für Tickets und Snacks: Betrag oder Prozent wählen,
    Code sicher generieren und im Reservierungs- sowie Kombi-Checkout einlösen.
</p>

<?php if (!hat_rolle('kunde')) : ?>
    <div class="ch-alert ch-alert--info" role="status">
        Gutscheine kaufen und eigene Codes einsehen nur für angemeldete Nutzer.
        Bitte <a href="<?= e(seite('login', ['redirect' => 'vouchers'])) ?>">anmelden</a>
        oder <a href="<?= e(seite('register')) ?>">registrieren</a>.
    </div>
    <h2 class="ch-subtitle">Erhältliche Varianten</h2>
    <ul class="ch-list ch-list--links">
        <?php foreach (gutschein_varianten() as $v) : ?>
            <li><a href="<?= e(seite('login', ['redirect' => 'vouchers'])) ?>"><?= e($v['label']) ?></a></li>
        <?php endforeach; ?>
    </ul>
<?php else : ?>
    <?php foreach ($fehler as $msg) : ?>
        <div class="ch-alert ch-alert--error" role="alert"><?= e($msg) ?></div>
    <?php endforeach; ?>

    <?php if ($erfolg !== null) : ?>
        <div class="ch-alert ch-alert--success" role="status">
            Gutschein erstellt:
            <strong class="ch-code"><?= e($erfolg['code']) ?></strong><br>
            <?= $erfolg['type'] === 'prozent'
                ? number_format((float)$erfolg['value'], 0, ',', '.') . '&nbsp;% Rabatt'
                : number_format((float)$erfolg['value'], 2, ',', '.') . '&nbsp;€ Guthaben' ?>
            – im Checkout unter „Gutscheincode“ eingeben.
        </div>
    <?php endif; ?>

    <h2 class="ch-subtitle">Gutschein erwerben</h2>
    <form class="ch-form" method="post" action="<?= e(seite('vouchers')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="g-variante">Variante:</label>
                <select class="ch-input" id="g-variante" name="variante" required>
                    <?php foreach (gutschein_varianten() as $i => $v) : ?>
                        <option value="<?= (int)$i ?>"><?= e($v['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field ch-field--submit">
                <button class="ch-btn ch-btn--primary" type="submit"><?= icon('gift') ?>Gutschein erstellen</button>
            </div>
        </div>
        <p class="ch-text-muted">
            Demo-Betrieb: Der Erwerb wird ohne echte Zahlungsabwicklung simuliert.
        </p>
    </form>

    <h2 class="ch-subtitle">Meine Gutscheine</h2>
    <?php if ($meine === []) : ?>
        <p>Noch keine Gutscheine – einfach oben einen erstellen.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead>
                <tr><th>Code</th><th>Typ</th><th>Wert</th><th>Status</th><th>Eingelöst am</th></tr>
                </thead>
                <tbody>
                <?php foreach ($meine as $g) : ?>
                <tr>
                    <td><span class="ch-code"><?= e($g['code']) ?></span></td>
                    <td><?= $g['type'] === 'prozent' ? 'Rabatt' : 'Guthaben' ?></td>
                    <td><?= $g['type'] === 'prozent'
                            ? number_format((float)$g['value'], 0, ',', '.') . '&nbsp;%'
                            : number_format((float)$g['value'], 2, ',', '.') . '&nbsp;€' ?></td>
                    <td>
                        <?php
                        $gutscheinStatus = match ((string)$g['status']) {
                            'offen'      => ['ok', 'offen'],
                            'eingeloest' => ['reserviert', 'eingelöst'],
                            default      => ['storniert', 'gesperrt'],
                        };
    ?>
                        <span class="ch-badge ch-badge--<?= $gutscheinStatus[0] ?>"><?= $gutscheinStatus[1] ?></span>
                    </td>
                    <td><?= $g['redeemed_at'] !== null
                            ? e(date('d.m.Y H:i', strtotime((string)$g['redeemed_at'])))
                            : '–' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>