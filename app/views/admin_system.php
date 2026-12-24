<?php

/**
 * View: admin_system (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_system.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: System', 'Admin Interface: System')) ?></h1><?php
endif; ?>
<p class="ch-text-muted">
    <strong><?= e(__t(
        'Allgemeine Einstellungen',
        'General settings'
    )) ?></strong> <?= e(__t(
        'mit globaler Wirkung. Diese Seite ist',
        'with global effect. This page is'
    )) ?>
    <?= e(__t(
        'ausschließlich für die Admin-Interface-Rolle sichtbar – Besucher sehen hier nie etwas.',
        'visible exclusively to the admin role – visitors never see anything here.'
    )) ?>
    <?= e(__t(
        'Jede Änderung wird auditiert und wirkt ab dem nächsten Seitenaufruf',
        'Every change is audited and takes effect on the next page load'
    )) ?>
    <?= e(__t('(kein Server-Neustart nötig).', '(no server restart required).')) ?>
</p>

<?php if ($gespeichertFlag) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e(__t(
        'Einstellung gespeichert.',
        'Setting saved.'
    )) ?></div>
<?php endif; ?>
<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success" role="status"><?= e($f) ?></div><?php
endforeach; ?>

<?php
// Rev. 24: display data for the new sections
$zahlungAnbieter = konfiguration('zahlung_anbieter', 'keine');
$zahlungModus    = konfiguration('zahlung_modus', 'simulation');
$mailModus       = konfiguration('mail_modus', 'simulation');
?>

<?php // Rev. 66 (Slice 6): configuration index — every system setting in ONE structured place. ?>
<nav class="ch-card ch-mb" aria-label="<?= e(__t('Konfigurationsbereiche', 'Configuration sections')) ?>">
    <h2 class="ch-card__title"><?= e(__t('Konfigurationsbereiche', 'Configuration sections')) ?></h2>
    <div class="ch-stack-inline">
        <a class="ch-chip" href="#sys-simulatoren"><?= e(__t('Simulationen & Container', 'Simulators & containers')) ?></a>
        <a class="ch-chip" href="#sys-ki">KI &amp; Chat-Icon</a>
        <a class="ch-chip" href="#sys-rss">RSS-News</a>
        <a class="ch-chip" href="#sys-bezahlung"><?= e(__t('Bezahlung', 'Payment')) ?></a>
        <a class="ch-chip" href="#sys-email">E-Mail/SMTP</a>
        <a class="ch-chip" href="#sys-belege"><?= e(__t('Belege', 'Receipts')) ?></a>
        <a class="ch-chip" href="#sys-sicherheit"><?= e(__t('Sicherheit', 'Security')) ?></a>
        <a class="ch-chip" href="#sys-oeffnung"><?= e(__t('Öffnungszeiten & Chat', 'Opening hours & chat')) ?></a>
    </div>
</nav>

<!-- ===== Rev. 66 (Slice 6): Simulation containers — live health/connection status ===== -->
<details class="ch-card ch-mb" id="sys-simulatoren" open>
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('info') ?> <?= e(__t('Simulationen & Container — Test & Status', 'Simulators & containers — test & status')) ?>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Live-Verbindungstest aller konfigurierten Simulationsdienste (Zahlung, E-Mail). Die Prüfung läuft bei jedem Seitenaufruf mit kurzem Timeout; Datenstand:',
            'Live connectivity check of all configured simulation services (payment, e-mail). The check runs on every page load with a short timeout; data as of:'
        )) ?> <strong><?= e($simulatorenStand) ?></strong>.
    </p>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Dienst', 'Service')) ?></th>
                <th>URL</th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th>HTTP</th>
                <th>ms</th>
            </tr></thead>
            <tbody>
            <?php foreach ($simulatoren as $sim) : ?>
                <tr>
                    <td>
                        <?= e($sim['name']) ?>
                        <br><small class="ch-text-muted"><?= e($sim['detail']) ?></small>
                    </td>
                    <td><code><?= e($sim['url']) ?></code></td>
                    <td>
                        <span class="ch-badge ch-badge--<?= $sim['status'] === 'online' ? 'ok' : 'storniert' ?>">
                            <?= e($sim['status']) ?>
                        </span>
                    </td>
                    <td><?= (int)$sim['http'] ?></td>
                    <td><?= e((string)$sim['ms']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="ch-stack-inline">
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_system')) ?>#sys-simulatoren">
            <?= e(__t('Status aktualisieren', 'Refresh status')) ?></a>
        <small class="ch-text-muted"><?= e(__t(
            'Simulatoren starten/stoppen über das CINEHAUS Control Center bzw. simctl.sh (Dev-Umgebung).',
            'Start/stop simulators via the CINEHAUS Control Center or simctl.sh (dev environment).'
        )) ?></small>
    </p>
</details>

<!-- ===== KI & Chat-Icon (Default: aktiv) – Rev. 23 Nachtrag: größer +
     globaler Schalter WOHIN ER seit admin_ai.php gewandert ist ===== -->
<details class="ch-card ch-mb" id="sys-ki" open>
    <summary class="ch-card__title" style="cursor:pointer; font-size:1.35rem;">
        <?= icon('star') ?> KI &amp; Chat-Icon
        <span class="ch-badge ch-badge--<?= $kiAktiv ? 'ok' : 'storniert' ?>" style="font-size:1.05rem;">
            <?= $kiAktiv ? 'aktiv' : __t('deaktiviert (Not-Aus)', 'disabled (emergency stop)') ?>
        </span>
    </summary>
    <p class="ch-text-muted" style="font-size:1.08rem;">
        <?= e(__t(
            'Globaler Schalter für den Kinobot.',
            'Global switch for the Kinobot.'
        )) ?> <strong><?= e(__t(
            'Deaktiviert',
            'Disabled'
        )) ?></strong> <?= e(__t(
            'wird das Chat-Icon',
            'the chat icon is'
        )) ?>
        <?= e(__t(
            'auf der gesamten öffentlichen Seite ausgeblendet und Chat-Anfragen serverseitig',
            'hidden across the entire public site and chat requests are rejected server-side'
        )) ?>
        <?= e(__t(
            'abgelehnt (Not-Aus). Standard:',
            'rejected (emergency stop). Default:'
        )) ?> <strong><?= e(__t(
            'aktiv',
            'active'
        )) ?></strong>. <?= e(__t(
            'Provider, Modell, Playground',
            'Provider, model, playground'
        )) ?>
        <?= e(__t(
            'und Verbrauch bleiben unter',
            'and consumption remain under'
        )) ?> <a href="<?= e(seite('admin_ai')) ?>"><?= e(__t(
            'Admin-Interface → KI',
            'Admin Interface → AI'
        )) ?></a>.
    </p>
    <form method="post" action="<?= e(seite('admin_system')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="ki_toggle">
        <?php if ($kiAktiv) : ?>
            <button class="ch-btn ch-btn--danger" type="submit"
                    style="font-size:1.25rem; padding:0.7rem 1.4rem;"
                    onclick="return confirm('<?= e(__t(
                        'KI wirklich deaktivieren (globaler Not-Aus)? Das Chat-Icon verschwindet überall.',
                        'Really disable AI (global emergency stop)? The chat icon disappears everywhere.'
                    )) ?>');">
                <?= icon('close') ?> <?= e(__t(
                    'KI deaktivieren (globaler Schalter / Not-Aus) – Chat-Icon ausblenden',
                    'Disable AI (global switch / emergency stop) – hide chat icon'
                )) ?>
            </button>
        <?php else : ?>
            <button class="ch-btn ch-btn--primary" type="submit"
                    style="font-size:1.25rem; padding:0.7rem 1.4rem;">
                <?= icon('star') ?> <?= e(__t(
                    'KI aktivieren (globaler Schalter / Not-Aus) – Chat-Icon einblenden',
                    'Enable AI (global switch / emergency stop) – show chat icon'
                )) ?>
            </button>
        <?php endif; ?>
    </form>
</details>

<!-- ===== RSS-News: Master + Quellen-Pflege ===== -->
<details class="ch-card ch-mb" id="sys-rss" open>
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('mail') ?> <?= e(__t('RSS-News-Feed (öffentliche News-Seite)', 'RSS news feed (public news page)')) ?>
        <span class="ch-badge ch-badge--<?= $rssMasterAktiv ? 'ok' : 'storniert' ?>">
            <?= $rssMasterAktiv ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?>
        </span>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Master-Schalter für den Abschnitt „Aktuelle Meldungen aus dem Netz“ sowie Pflege',
            'Master switch for the “Latest news from the web” section and maintenance'
        )) ?>
        <?= e(__t(
            'der Feed-Quellen (beliebig viele). Abruf erfolgt server-seitig mit 60-Minuten-',
            'of feed sources (any number). Fetching is server-side with a 60-minute'
        )) ?>
        <?= e(__t(
            'Cache; eine ausgefallene Quelle blendet sich automatisch aus. Der alte einzelne',
            'cache; a failed source hides itself automatically. The old single'
        )) ?>
        <?= e(__t(
            'Feed (Rev. 21,',
            'feed (Rev. 21,'
        )) ?> <code>news_rss_url</code>) <?= e(__t(
            'läuft automatisch als',
            'automatically runs as'
        )) ?>
        <?= e(__t(
            '„Standard-Feed“ weiter, solange hier noch keine eigene Quelle gepflegt ist.',
            '“standard feed” as long as no own source is maintained here yet.'
        )) ?>
    </p>
    <form method="post" action="<?= e(seite('admin_system')) ?>" class="ch-mb">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="rss_master_toggle">
        <?php if ($rssMasterAktiv) : ?>
            <button class="ch-btn ch-btn--danger" type="submit"
                    onclick="return confirm('<?= e(__t(
                        'RSS-News-Sektion wirklich deaktivieren?',
                        'Really disable the RSS news section?'
                    )) ?>');">
                <?= icon('close') ?> <?= e(__t('RSS-News deaktivieren', 'Disable RSS news')) ?>
            </button>
        <?php else : ?>
            <button class="ch-btn ch-btn--primary" type="submit">
                <?= icon('check') ?> RSS-News aktivieren
            </button>
        <?php endif; ?>
    </form>

    <?php if ($rssBearbeitung !== null) : ?>
        <!-- Bearbeitung einer bestehenden Quelle -->
        <section class="ch-card ch-mb">
            <h2 class="ch-card__title"><?= e(__t(
                'Feed-Quelle bearbeiten:',
                'Edit feed source:'
            )) ?> <?= e($rssBearbeitung['name']) ?></h2>
            <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="rss_quelle_speichern">
                <input type="hidden" name="quelle_id" value="<?= (int)$rssBearbeitung['id'] ?>">
                <div class="ch-form-row">
                    <div class="ch-field"><label class="ch-label"><?= e(__t(
                        'Name (max. 60 Zeichen)',
                        'Name (max. 60 characters)'
                    )) ?></label>
                        <input class="ch-input" name="name" maxlength="60"
                               value="<?= e($rssBearbeitung['name']) ?>"></div>
                    <div class="ch-field"><label class="ch-label"><?= e(__t('Feed-URL *', 'Feed URL *')) ?></label>
                        <input class="ch-input" name="url" type="url" maxlength="255" required
                               value="<?= e($rssBearbeitung['url']) ?>"
                               placeholder="https://www.tagesschau.de/xml/rss2/"></div>
                </div>
                <p><label><input type="checkbox" name="aktiv" <?= $rssBearbeitung['aktiv'] ? 'checked' : '' ?>>
                    Quelle aktiv (Meldungen werden eingebunden)</label></p>
                <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
                    'Quelle speichern',
                    'Save source'
                )) ?></button>
                <a class="ch-btn" href="<?= e(seite('admin_system')) ?>"><?= icon('close') ?><?= e(__t(
                    'Abbrechen',
                    'Cancel'
                )) ?></a>
            </form>
        </section>
    <?php else : ?>
        <!-- Vorhandene Quellen -->
        <?php if ($rssQuellen === []) : ?>
            <p class="ch-text-muted">Noch keine eigene Feed-Quelle gepflegt
                (der Legacy-Feed aus Rev. 21 läuft ggf. noch als „Standard-Feed").</p>
        <?php else : ?>
            <div class="ch-table-scroll">
                <table class="ch-table">
                    <thead><tr><th><?= e(__t(
                        'Name',
                        'Name'
                    )) ?></th><th><?= e(__t(
                        'Feed-URL',
                        'Feed URL'
                    )) ?></th><th><?= e(__t(
                        'Status',
                        'Status'
                    )) ?></th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rssQuellen as $q) : ?>
                        <tr>
                            <td><?= e($q['name']) ?><?php if (in_array(trim(konfiguration('rss_quellen', '')), ['', '[]'], true)) : ?>
                                <br><small class="ch-text-muted"><?= e(__t(
                                    '(Legacy-Quelle aus Rev. 21)',
                                    '(legacy source from Rev. 21)'
                                )) ?></small>
                                <?php endif; ?></td>
                            <td><code><?= e($q['url']) ?></code></td>
                            <td><span class="ch-badge ch-badge--<?= $q['aktiv'] ? 'ok' : 'storniert' ?>">
                                    <?= $q['aktiv'] ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?></span></td>
                            <td class="ch-table__aktionen">
                                <!-- Einzeln umschalten: ein Klick genügt -->
                                <form method="post" action="<?= e(seite('admin_system')) ?>" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="rss_quelle_toggle">
                                    <input type="hidden" name="quelle_id" value="<?= (int)$q['id'] ?>">
                                    <button class="ch-btn ch-btn--small <?= $q['aktiv'] ? 'ch-btn--danger' : 'ch-btn--primary' ?>" type="submit">
                                        <?= $q['aktiv'] ? __t(
                                            'Deaktivieren',
                                            'Deactivate'
                                        ) : __t(
                                            'Aktivieren',
                                            'Activate'
                                        ) ?>
                                    </button>
                                </form>
                                <a class="ch-btn ch-btn--small"
                                   href="<?= e(seite('admin_system', ['rss_edit' => (int)$q['id']])) ?>"><?= icon('edit') ?><?= e(__t(
                                       'Bearbeiten',
                                       'Edit'
                                   )) ?></a>
                                <form method="post" action="<?= e(seite('admin_system')) ?>" style="display:inline"
                                      onsubmit="return confirm('Feed-Quelle „<?= e($q['name']) ?>“ <?= e(__t(
                                          'wirklich löschen?',
                                          'really delete?'
                                      )) ?>');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="rss_quelle_loeschen">
                                    <input type="hidden" name="quelle_id" value="<?= (int)$q['id'] ?>">
                                    <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= icon('trash') ?><?= e(__t(
                                        'Löschen',
                                        'Delete'
                                    )) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Neue Quelle hinzufügen -->
        <section class="ch-card ch-mb" style="margin-top:1rem;">
            <h2 class="ch-card__title"><?= e(__t('Neue Feed-Quelle hinzufügen', 'Add new feed source')) ?></h2>
            <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="rss_quelle_speichern">
                <div class="ch-form-row">
                    <div class="ch-field"><label class="ch-label"><?= e(__t(
                        'Name (optional, leer = Domain)',
                        'Name (optional, empty = domain)'
                    )) ?></label>
                        <input class="ch-input" name="name" maxlength="60" placeholder="<?= e(__t(
                            'z. B. Tagesschau',
                            'e.g. Tagesschau'
                        )) ?>"></div>
                    <div class="ch-field"><label class="ch-label"><?= e(__t('Feed-URL *', 'Feed URL *')) ?></label>
                        <input class="ch-input" name="url" type="url" maxlength="255" required
                               placeholder="https://www.tagesschau.de/xml/rss2/"></div>
                </div>
                <p><label><input type="checkbox" name="aktiv" checked> <?= e(__t(
                    'sofort aktiv schalten',
                    'activate immediately'
                )) ?></label></p>
                <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t(
                    'Quelle hinzufügen',
                    'Add source'
                )) ?></button>
            </form>
        </section>
    <?php endif; ?>
</details>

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
                        <option value="<?= e($opt) ?>" <?= $zahlungAnbieter === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Betriebsart', 'Operating mode')) ?></label>
                <select class="ch-input" name="zahlung_modus">
                    <?php foreach (['simulation', 'live'] as $opt) : ?>
                        <option value="<?= e($opt) ?>" <?= $zahlungModus === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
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

<!-- ===== Rev. 24: E-Mail-Versand ===== -->
<details class="ch-card ch-mb" id="sys-email">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('mail') ?> <?= e(__t(
            'E-Mail-Versand (Bestätigungen & Rechnungen)',
            'Email delivery (confirmations & invoices)'
        )) ?>
        <span class="ch-badge ch-badge--<?= $mailModus !== 'simulation' ? 'ok' : 'storniert' ?>"><?= e($mailModus) ?></span>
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
                        <option value="<?= e($opt) ?>" <?= $mailModus === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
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

<!-- ===== Rev. 24: Belege (Firmendaten, Nummernkreise, Schalter) ===== -->
<details class="ch-card ch-mb" id="sys-belege">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('edit') ?> <?= e(__t(
            'Belege – Rechnung & Buchungsbestätigung',
            'Receipts – invoice & booking confirmation'
        )) ?>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Firmendaten und Präfixe für automatisch erzeugte PDF-Belege (§14-UStG-Pflichtangaben)',
            'Company data and prefixes for automatically generated PDF receipts (mandatory details per §14 UStG)'
        )) ?>
        <?= e(__t(
            'sowie Bestätigungsmails. Generierte PDFs liegen unter',
            'and confirmation emails. Generated PDFs are stored under'
        )) ?> <code>app/receipts/</code>
        (gitignored). <?= e(__t(
            'Nummernkreise: Kunden',
            'Number ranges: customers'
        )) ?> <code>K-######</code>, <?= e(__t(
            'Buchung',
            'booking'
        )) ?>
        <code>B-JJJR-#####</code>, <?= e(__t(
            'Rechnung',
            'invoice'
        )) ?> <code>RE-JJJR-#####</code> <?= e(__t(
            '(jahresbezogen).',
            '(year-based).'
        )) ?>
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="receipts_speichern">
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Firmenname', 'Company name')) ?></label>
                <input class="ch-input" name="firma_name" maxlength="100"
                       value="<?= e(konfiguration('firma_name', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Straße', 'Street')) ?></label>
                <input class="ch-input" name="firma_strasse" maxlength="100"
                       value="<?= e(konfiguration('firma_strasse', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('PLZ/Ort', 'Postcode/City')) ?></label>
                <input class="ch-input" name="firma_ort" maxlength="100"
                       value="<?= e(konfiguration('firma_ort', '')) ?>"></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'USt-IdNr. (oder leer)',
                'VAT ID (or empty)'
            )) ?></label>
                <input class="ch-input" name="firma_ust_id" maxlength="100"
                       value="<?= e(konfiguration('firma_ust_id', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'Steuernummer (optional)',
                'Tax number (optional)'
            )) ?></label>
                <input class="ch-input" name="firma_steuernr" maxlength="100"
                       value="<?= e(konfiguration('firma_steuernr', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'IBAN (optional, Hinweis auf Beleg)',
                'IBAN (optional, note on receipt)'
            )) ?></label>
                <input class="ch-input" name="firma_konto_iban" maxlength="100"
                       value="<?= e(konfiguration('firma_konto_iban', '')) ?>"></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Präfix Rechnung', 'Invoice prefix')) ?></label>
                <input class="ch-input" name="rechnung_prefix" maxlength="10"
                       value="<?= e(konfiguration('rechnung_prefix', 'RE')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Präfix Buchung', 'Booking prefix')) ?></label>
                <input class="ch-input" name="buchung_prefix" maxlength="10"
                       value="<?= e(konfiguration('buchung_prefix', 'B')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Präfix Kunde', 'Customer prefix')) ?></label>
                <input class="ch-input" name="kunden_prefix" maxlength="10"
                       value="<?= e(konfiguration('kunden_prefix', 'K')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('USt-Satz in %', 'VAT rate in %')) ?></label>
                <input class="ch-input" name="ust_satz_prozent" type="number" step="0.1" min="0" max="30"
                       value="<?= e(konfiguration('ust_satz_prozent', '19')) ?>"></div>
        </div>
        <p>
            <label><input type="checkbox" name="beleg_mail_aktiv" <?= konfiguration('beleg_mail_aktiv', '1') === '1' ? 'checked' : '' ?>>
                <?= e(__t(
                    'Bestätigungsmail nach Buchung senden',
                    'Send confirmation email after booking'
                )) ?></label><br>
            <label><input type="checkbox" name="beleg_pdf_aktiv" <?= konfiguration('beleg_pdf_aktiv', '1') === '1' ? 'checked' : '' ?>>
                <?= e(__t(
                    'PDF-Belege (Bestätigung + Rechnung) erzeugen',
                    'Generate PDF receipts (confirmation + invoice)'
                )) ?></label>
        </p>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
            'Belege speichern',
            'Save receipts'
        )) ?></button>
    </form>
</details>

<!-- ===== Rev. 29: Sicherheit (Header-Suite, HSTS, CSP) ===== -->
<?php // G8-02 Phase 3: security.php/sec_status() laufen im Controller. ?>
<details class="ch-card ch-mb" id="sys-sicherheit">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('shield') ?> <?= e(__t('Sicherheit – HTTP-Header-Härtung', 'Security – HTTP header hardening')) ?>
        <?php $headerSuiteLabel = $secStatus['headers_aktiv']
            ? __t('Header-Suite aktiv', 'Header suite active')
            : __t('Header-Suite AUS', 'Header suite OFF'); ?>
        <span class="ch-badge ch-badge--<?= $secStatus['headers_aktiv'] ? 'ok' : 'storniert' ?>">
            <?= e($headerSuiteLabel) ?>
        </span>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Sendet auf jeder Seite die Standard-Header',
            'Sends the standard headers on every page'
        )) ?> <code>X-Frame-Options</code>,
        <code>X-Content-Type-Options: nosniff</code>, <code>Referrer-Policy</code> <?= e(__t('und', 'and')) ?>
        <code>Permissions-Policy</code>. <?= e(__t(
            'Bereits fest integriert (nicht hier): Session-Härtung,',
            'Already firmly integrated (not here): session hardening,'
        )) ?>
        <?= e(__t(
            'CSRF-Token, Login-Brute-Force-Limit, Audit-Log, API-Token/Rate-Limit.',
            'CSRF token, login brute-force limit, audit log, API token/rate limit.'
        )) ?>
        <strong>HSTS</strong> <?= e(__t(
            'erst über HTTPS aktivieren;',
            'enable only via HTTPS;'
        )) ?> <strong>CSP</strong> <?= e(__t(
            'bleibt default AUS,',
            'remains OFF by default,'
        )) ?>
        <?= e(__t(
            'weil die Seite bewusst Inline-JS/CSS nutzt (eine Policy ohne Nonces wäre nur Scheinschutz —',
            'because the site deliberately uses inline JS/CSS (a policy without nonces would be fake protection —'
        )) ?>
        <?= e(__t(
            'Begründung: Doku Rev. 29). Änderungen wirken ab dem nächsten Request.',
            'reason: documentation Rev. 29). Changes take effect on the next request.'
        )) ?>
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="security_speichern">
        <p>
            <label><input type="checkbox" name="security_headers_aktiv" <?= $secStatus['headers_aktiv'] ? 'checked' : '' ?>>
                <?= e(__t(
                    'Header-Suite aktiv (XFO/nosniff/Referrer/Permissions)',
                    'Header suite active (XFO/nosniff/Referrer/Permissions)'
                )) ?></label><br>
            <label><input type="checkbox" name="security_hsts_aktiv" <?= $secStatus['hsts_aktiv'] ? 'checked' : '' ?>>
                <?= e(__t(
                    'HSTS senden (nur über HTTPS sinnvoll!)',
                    'Send HSTS (only useful via HTTPS!)'
                )) ?></label><br>
            <label><input type="checkbox" name="security_csp_aktiv" <?= $secStatus['csp_aktiv'] ? 'checked' : '' ?>>
                <?= e(__t(
                    'Content-Security-Policy senden (mit unsafe-inline-Freigaben — siehe Doku)',
                    'Send Content Security Policy (with unsafe-inline allowances — see docs)'
                )) ?></label>
        </p>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
            'Sicherheit speichern',
            'Save security'
        )) ?></button>
    </form>
</details>

<!-- ===== Rev. 25: Öffnungszeiten + Chat-Schnellfragen ===== -->
<details class="ch-card ch-mb" id="sys-oeffnung">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('star') ?> Website-Texte (Rev. 25)
    </summary>
    <p class="ch-text-muted">
        <strong><?= e(__t(
            'Öffnungszeiten',
            'Opening hours'
        )) ?></strong> <?= e(__t(
            'erscheinen im Footer jeder Seite (leer lassen = aus).',
            'appear in the footer of every page (leave empty = off).'
        )) ?>
        <strong><?= e(__t(
            'Chat-Schnellfragen',
            'Chat quick questions'
        )) ?></strong> <?= e(__t(
            'werden die Prompt-Chips im Kinobot-Widget',
            'become the prompt chips in the Kinobot widget'
        )) ?>
        <?= e(__t(
            '(eine Frage pro Zeile, max. 8; leer = eingebaute Standard-Chips bleiben aktiv).',
            '(one question per line, max. 8; empty = built-in standard chips remain active).'
        )) ?>
    </p>
    <form class="ch-form ch-mb" method="post" action="<?= e(seite('admin_system')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="oeffnung_speichern">
        <div class="ch-field"><label class="ch-label"><?= e(__t(
            'Öffnungszeiten-Text (Footer)',
            'Opening hours text (footer)'
        )) ?></label>
            <textarea class="ch-input" name="oeffnung_zeit_text" rows="2" maxlength="250"><?= e(konfiguration('oeffnung_zeit_text', '')) ?></textarea></div>
        <div class="ch-field"><label class="ch-label"><?= e(__t(
            'Standort-/Park-Hinweis (Footer + Beleg-PDF, Rev. 26)',
            'Location/parking note (footer + receipt PDF, Rev. 26)'
        )) ?></label>
            <textarea class="ch-input" name="standort_info_text" rows="2" maxlength="250"><?= e(konfiguration('standort_info_text', '')) ?></textarea></div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
            'Öffnungszeiten & Standort speichern',
            'Save opening hours & location'
        )) ?></button>
    </form>
    <?php
    $chatVorschlaegeAktuell = '';
    $cvRoh = json_decode(konfiguration('ki_chat_vorschlaege', '[]'), true);
    if (is_array($cvRoh)) {
        $chatVorschlaegeAktuell = implode("\n", array_map('strval', $cvRoh));
    }
    ?>
    <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="chat_vorschlaege_speichern">
        <div class="ch-field"><label class="ch-label"><?= e(__t(
            'Chat-Schnellfragen (eine pro Zeile)',
            'Chat quick questions (one per line)'
        )) ?></label>
            <textarea class="ch-input" name="ki_chat_vorschlaege" rows="4"
                      placeholder="<?= e(__t(
                          'Was läuft heute?',
                          'What is showing today?'
                      )) ?>"><?= e($chatVorschlaegeAktuell) ?></textarea></div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
            'Schnellfragen speichern',
            'Save quick questions'
        )) ?></button>
    </form>
</details>

<p class="ch-text-muted"><small><?= e(__t('Weitere System-Themen:', 'More system topics:')) ?>
    <a href="<?= e(seite('admin_ai')) ?>"><?= e(__t('KI-Details', 'AI details')) ?></a> ·
    <a href="<?= e(seite('admin_knowledge')) ?>"><?= e(__t('Wissensbasis', 'Knowledge base')) ?></a> ·
    <a href="<?= e(seite('admin_api')) ?>"><?= e(__t('API & Sync', 'API & Sync')) ?></a> ·
    <a href="<?= e(seite('admin_news')) ?>"><?= e(__t('News-CMS', 'News CMS')) ?></a></small></p>
