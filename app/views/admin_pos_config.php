<?php

/**
 * View: admin_pos_config (Rev. 60A, T2.7) – Admin-Interface POS configuration.
 * Variables come from the controller (app/controllers/admin_pos_config.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit
?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Admin-Interface: POS-Konfiguration', 'Admin Interface: POS configuration')) ?><?php
endif; ?>
<?php if ($posConfigMeldung !== '') : ?>
    <?php // Rev. 80: error vs. success alert (explicit write-failure feedback). ?>
    <div class="ch-alert ch-alert--<?= !empty($posConfigFehler) ? 'error' : 'success' ?>"
         role="<?= !empty($posConfigFehler) ? 'alert' : 'status' ?>"><?= e($posConfigMeldung) ?></div>
<?php endif; ?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Kassensystem – Einstellungen', 'Box office system – settings')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_pos_config')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="speichern">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="pc-breite"><?= e(__t('Bon-Breite', 'Receipt width')) ?></label>
                <select class="ch-input" id="pc-breite" name="bon_breite">
                    <option value="58" <?= $posConfig['bon_breite'] === '58' ? 'selected' : '' ?>>58 mm</option>
                    <option value="80" <?= $posConfig['bon_breite'] === '80' ? 'selected' : '' ?>>80 mm</option>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pc-start"><?= e(__t('Standard-Startbestand (€)', 'Default opening float (€)')) ?></label>
                <input class="ch-input" id="pc-start" name="startbestand_default" type="number" step="0.01" min="0"
                       value="<?= e((string)$posConfig['startbestand_default']) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pc-max"><?= e(__t('Max. Sitze pro Verkauf', 'Max. seats per sale')) ?></label>
                <input class="ch-input" id="pc-max" name="max_sitze" type="number" min="1" max="10"
                       value="<?= (int)$posConfig['max_sitze'] ?>">
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="pc-kopf"><?= e(__t('Bon-Kopfzeile', 'Receipt header line')) ?></label>
            <input class="ch-input" id="pc-kopf" name="bon_kopf" maxlength="80"
                   value="<?= e((string)$posConfig['bon_kopf']) ?>">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="pc-fuss"><?= e(__t('Bon-Fußzeile', 'Receipt footer line')) ?></label>
            <input class="ch-input" id="pc-fuss" name="bon_fuss" maxlength="120"
                   value="<?= e((string)$posConfig['bon_fuss']) ?>">
        </div>
        <h3 class="ch-subsubtitle"><?= e(__t('Zahlungssimulator (Dev/Test)', 'Payment simulator (Dev/Test)')) ?></h3>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="pc-simmode"><?= e(__t('Simulator-Modus', 'Simulator mode')) ?></label>
                <select class="ch-input" id="pc-simmode" name="simulator_mode">
                    <?php // Rev. 80: normalized values deaktiviert | dev | aktiviert (bug fix: persistence). ?>
                    <?php foreach (['deaktiviert' => __t('Deaktiviert', 'Disabled'), 'dev' => __t('Dev-Simulator (Container)', 'Dev simulator (container)'), 'aktiviert' => __t('Aktiviert', 'Enabled')] as $smWert => $smLabel) : ?>
                        <option value="<?= e($smWert) ?>" <?= (string)$posConfig['simulator_mode'] === $smWert ? 'selected' : '' ?>><?= e($smLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pc-simurl"><?= e(__t('Simulator-URL', 'Simulator URL')) ?></label>
                <input class="ch-input" id="pc-simurl" name="simulator_url" maxlength="120" placeholder="http://127.0.0.1:9090"
                       value="<?= e((string)$posConfig['simulator_url']) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pc-register"><?= e(__t('Kassen-ID', 'Register ID')) ?></label>
                <input class="ch-input" id="pc-register" name="register_id" maxlength="32"
                       value="<?= e((string)$posConfig['register_id']) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pc-terminal"><?= e(__t('Terminal-ID', 'Terminal ID')) ?></label>
                <input class="ch-input" id="pc-terminal" name="terminal_id" maxlength="32"
                       value="<?= e((string)$posConfig['terminal_id']) ?>">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('POS-Konfiguration speichern', 'Save POS configuration')) ?></button>
    </form>
    <p class="ch-text-muted"><small>
        <?= e(__t('Die Karten-Terminal-Simulation (Dev/Test) steuert das Control-GUI (Datei dev_and_test/simulations/pos_terminal_state.json).', 'The card terminal simulation (Dev/Test) is controlled by the control GUI (file dev_and_test/simulations/pos_terminal_state.json).')) ?>
    </small></p>
</section>

<?php // Rev. 61: dedicated simulator container — health, test payment, preset switch. ?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Zahlungssimulator-Container — Test & Status', 'Payment simulator container — test & status')) ?></h2>
    <form method="post" action="<?= e(seite('admin_pos_config')) ?>" style="display:inline;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="sim_test_health">
        <button class="ch-btn" type="submit"><?= e(__t('Verbindung testen (Health)', 'Test connection (health)')) ?></button>
    </form>
    <form method="post" action="<?= e(seite('admin_pos_config')) ?>" style="display:inline;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="sim_test_payment">
        <button class="ch-btn" type="submit"><?= e(__t('Test-Zahlung (Karte, 1 Cent)', 'Test payment (card, 1 cent)')) ?></button>
    </form>
    <form method="post" action="<?= e(seite('admin_pos_config')) ?>" style="display:inline;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="sim_preset">
        <select class="ch-input" name="sim_preset" style="display:inline-block;width:auto;">
            <?php foreach (['auto', 'approved', 'declined', 'timeout', 'insufficient_funds', 'random_realistic'] as $presetWert) : ?>
                <option value="<?= e($presetWert) ?>"><?= e($presetWert) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="ch-btn" type="submit"><?= e(__t('Preset setzen', 'Apply preset')) ?></button>
    </form>
    <?php if ($simErgebnis !== null) : ?>
        <pre style="white-space:pre-wrap;word-break:break-word;margin-top:0.75rem;padding:0.75rem;border:1px solid var(--ch-color-line);border-radius:var(--ch-radius-sm);"><?= e((string)json_encode($simErgebnis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
    <?php endif; ?>
    <p class="ch-text-muted"><small>
        <?= e(__t('Start (Dev): docker compose --profile sim up -d pos-simulator — Endpoint http://127.0.0.1:9090 · aktiv nur bei Flag pos_sim + POS_SIM_BASE_URL.', 'Start (Dev): docker compose --profile sim up -d pos-simulator — endpoint http://127.0.0.1:9090 · active only with flag pos_sim + POS_SIM_BASE_URL.')) ?>
    </small></p>
</section>
