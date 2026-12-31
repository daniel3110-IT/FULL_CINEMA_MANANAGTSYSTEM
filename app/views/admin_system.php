<?php

/**
 * View: admin_system (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_system.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Admin-Interface: System', 'Admin Interface: System')) ?><?php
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

<?php
$chErfolgListe = $erfolg;
if ($gespeichertFlag) {
    $chErfolgListe[] = __t('Einstellung gespeichert.', 'Setting saved.');
}
echo ch_page_feedback([], implode(' · ', $fehler), implode(' · ', $chErfolgListe));
?>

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

<?php // ===== RSS-News (Master + Quellen-Pflege) (partial: _admin_system_rss.php) ===== ?>
<?php require __DIR__ . '/_admin_system_rss.php'; ?>


<?php // ===== Bezahlung (Anbieter + Betriebsart) (partial: _admin_system_payment.php) ===== ?>
<?php require __DIR__ . '/_admin_system_payment.php'; ?>


<?php // ===== E-Mail-Versand (partial: _admin_system_email.php) ===== ?>
<?php require __DIR__ . '/_admin_system_email.php'; ?>


<?php // ===== Belege (Firmendaten, Nummernkreise) (partial: _admin_system_receipts.php) ===== ?>
<?php require __DIR__ . '/_admin_system_receipts.php'; ?>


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
