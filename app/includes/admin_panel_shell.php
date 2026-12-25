<?php

/**
 * Admin interface shell (Rev. 38).
 *
 * PHP include-based wrapper that embeds all admin subpages seamlessly in the
 * Admin-Interface einbettet. Linke Navigation bleibt persistent;
 * rechter Content-Bereich wechselt dynamisch.
 *
 * Usage: index.php includes this file for all admin_* routes
 * (except admin_panel, admin_containers, admin_timeline, admin_statistics
 * sowie JSON-Endpunkte).
 *
 * @param string $panelAktiv  Aktuelle Route im Panel-Kontext (z. B. 'admin_films').
 * @param array  $adminGruppen navigation from admin_nav.php.
 */

declare(strict_types=1);

// Rev. 84 (S5b): environment banner for dev/sim accounts above the panel.
require __DIR__ . '/env_banner.php';
// Rev. 90: env-portable service base URLs (back link → Cinema Website).
require_once __DIR__ . '/service_urls.php';

// Rev. 85 (S2): global DE/EN language switcher in the management shell.
require_once __DIR__ . '/../views/_lang_switcher.php';

/**
 * Rev. 47 (H-4): the shell is required from the front controller
 * (app/index.php), which provides $roh and $panelAktiv; $adminGruppen is
 * defined by the admin_nav.php include right below.
 *
 * Rev. 48.5: for routes owned by the Admin-Interface the sidebar switches
 * to management_nav.php ($managementGruppen), so the 12 operational tabs show
 * in one place only.
 *
 * @var string $roh
 * @var string $panelAktiv
 * @var array<string, array<string, array{0: string, 1: string}>> $adminGruppen
 * @var array<string, array<string, array{0: string, 1: string}>> $managementGruppen
 */
require_once __DIR__ . '/admin_nav.php';
require_once __DIR__ . '/management_nav.php';

// Rev. 48.5 / Rev. 57: route ownership is derived from management_nav.php
// (single source of truth). Routes listed there render inside this shared
// panel shell with the Management-Interface sidebar; all other panel routes
// render with the Admin-Interface sidebar (admin_nav.php).
$mgmtTabSeiten = [];
foreach ($managementGruppen as $eintraege) {
    $mgmtTabSeiten = array_merge($mgmtTabSeiten, array_keys($eintraege));
}
$istMgmtBereich = in_array($panelAktiv, $mgmtTabSeiten, true);
if ($istMgmtBereich) {
    // Rev. 67 (WP3): strict role-based sidebar — a page is only rendered when
    // the user may open it (Admin short-circuit OR the mapped right from
    // seiten_recht_map()); a category without any visible page is hidden too.
    // Direct URL access stays blocked server-side by route_guard() (403).
    $rechtMap = seiten_recht_map();
    $adminGruppen = [];
    foreach ($managementGruppen as $gruppe => $eintraege) {
        $sichtbar = [];
        foreach ($eintraege as $seiteKey => $meta) {
            $recht = $rechtMap[$seiteKey] ?? null;
            // Rev. 89: "Mein Konto" and the service launcher are staff self-service
            // pages — visible for every staff member regardless of role seeds.
            $staffFrei = in_array($seiteKey, ['my_account', 'admin_launcher'], true) && ist_personal();
            if (hat_rolle('mgmt') || $staffFrei || ($recht !== null && hat_recht($recht))) {
                $sichtbar[$seiteKey] = $meta;
            }
        }
        if ($sichtbar !== []) {
            $adminGruppen[$gruppe] = $sichtbar;
        }
    }
}
$panelName = $istMgmtBereich
    ? __t('Management Center', 'Management Center')
    : __t('Website-Admin', 'Website Admin');
?>
<div class="ch-panel-topbar">
    <?php // Rev. 89: back link goes to the Cinema Website (:8081); ?seite=home is
          // not in the Management Center route allowlist (would 404 on :8098). ?>
    <a class="ch-btn ch-btn--small" href="<?= e(service_url('cinema_website')) ?>/">
        <?= __t('← Zurück zur Cinema Website', '← Back to Cinema Website') ?>
    </a>
    <?php // Rev. 83: the Admin-Interface (Website-Admin) link is cinewebadmin-only (ADR-02). ?>
    <?php if ($istMgmtBereich && ist_webadmin()) : ?>
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_panel')) ?>">
            <?= icon('menu') ?> <?= e(__t('Website-Admin', 'Website Admin')) ?>
        </a>
    <?php endif; ?>
    <?php // Rev. 58: reciprocal link — staff on Admin-Interface pages can jump to the Management-Interface. ?>
    <?php if (!$istMgmtBereich && ist_personal()) : ?>
        <a class="ch-btn ch-btn--small" href="<?= e(seite('management')) ?>">
            <?= icon('menu') ?> <?= e(__t('Management Center', 'Management Center')) ?>
        </a>
    <?php endif; ?>
</div>
<?php
// Rev. 45 (G5-04): breadcrumbs "Admin interface › Group › Page" + data for the command palette.
$gruppeAktuell = '';
$paletteEintraege = [];
foreach ($adminGruppen as $gruppe => $eintraege) {
    foreach ($eintraege as $seiteKey => [$label, $ico]) {
        $paletteEintraege[] = [
            'label'  => (string)$label,
            'gruppe' => (string)$gruppe,
            'url'    => seite($seiteKey),
        ];
        if ($seiteKey === $panelAktiv) {
            $gruppeAktuell = (string)$gruppe;
        }
    }
}
$crumbTitel = titel_für_panel($panelAktiv, $istMgmtBereich);
$panelStart = $istMgmtBereich ? 'management' : 'admin_panel';
$cmdPlatzhalter = $istMgmtBereich
    ? __t(
        'Funktion im Management-Interface suchen … (Strg/⌘ + K)',
        'Search Management Interface function … (Ctrl/⌘ + K)'
    )
    : __t(
        'Funktion im Admin-Interface suchen … (Strg/⌘ + K)',
        'Search Admin Interface function … (Ctrl/⌘ + K)'
    );
?>
<header class="ch-panel-header">
    <nav class="ch-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(seite($panelStart)) ?>"><?= e($panelName) ?></a>
        <?php if ($gruppeAktuell !== '') : ?>
            <span aria-hidden="true">›</span>
            <span><?= e($gruppeAktuell) ?></span>
        <?php endif; ?>
        <span aria-hidden="true">›</span>
        <span aria-current="page"><?= e($crumbTitel) ?></span>
    </nav>
    <h1 class="ch-title"><?= e($crumbTitel) ?></h1>
    <p class="ch-panel-header__kontext">
        <?= e($panelName . ' · ' . __t('Befehlspalette mit Strg/⌘ + K', 'command palette with Ctrl/⌘ + K')) ?>
    </p>
</header>
<div class="ch-cmd" id="ch-cmd" hidden>
    <div class="ch-cmd__box" role="dialog" aria-modal="true" aria-label="Befehlspalette <?= e($panelName) ?>">
        <input class="ch-input" id="ch-cmd-input" type="search"
               placeholder="<?= e($cmdPlatzhalter) ?>"
               aria-controls="ch-cmd-list"
               autocomplete="off">
        <ul class="ch-cmd__list" id="ch-cmd-list"></ul>
    </div>
</div>
<script>
/* Rev. 45 (G5-04): Befehlspalette (Ctrl/⌘+K) – pfeil-/Enter-Bedienung, ohne Libraries. */
(function () {
    var daten = <?= json_encode(
        $paletteEintraege,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    ) ?>;
    var box = document.getElementById('ch-cmd');
    var feld = document.getElementById('ch-cmd-input');
    var liste = document.getElementById('ch-cmd-list');
    if (!box || !feld || !liste) { return; }
    var aktiv = 0;
    var vorher = null;
    function zeigen() {
        var q = feld.value.trim().toLowerCase();
        liste.innerHTML = '';
        var treffer = daten.filter(function (e) {
            return q === '' || (e.label + ' ' + e.gruppe).toLowerCase().indexOf(q) !== -1;
        }).slice(0, 12);
        aktiv = 0;
        treffer.forEach(function (e, i) {
            var li = document.createElement('li');
            var a = document.createElement('a');
            a.href = e.url;
            a.textContent = e.label + ' — ' + e.gruppe;
            if (i === 0) { a.className = 'is-aktiv'; }
            li.appendChild(a);
            liste.appendChild(li);
        });
    }
    function oeffnen() {
        vorher = document.activeElement;
        box.hidden = false;
        feld.value = '';
        zeigen();
        feld.focus();
    }
    function schliessen() {
        box.hidden = true;
        if (vorher && typeof vorher.focus === 'function') { vorher.focus(); }
    }
    document.addEventListener('keydown', function (ev) {
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') {
            ev.preventDefault(); oeffnen(); return;
        }
        if (box.hidden) { return; }
        var links = liste.querySelectorAll('a');
        if (ev.key === 'Escape') { schliessen(); }
        else if ((ev.key === 'ArrowDown' || ev.key === 'ArrowUp') && links.length) {
            ev.preventDefault();
            links[aktiv].className = '';
            aktiv = (aktiv + (ev.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
            links[aktiv].className = 'is-aktiv';
            links[aktiv].scrollIntoView({ block: 'nearest' });
        } else if (ev.key === 'Enter' && links[aktiv]) {
            window.location.href = links[aktiv].href;
        }
    });
    feld.addEventListener('input', zeigen);
    box.addEventListener('click', function (ev) { if (ev.target === box) { schliessen(); } });
})();
</script>

<div class="ch-panel-layout">
    <!-- Linke Spalte: persistente Seitenleiste (Rev. 59: <aside> + KI-Leiste-Platzhalter) -->
    <aside class="ch-panel-aside" aria-label="<?= e($panelName . '-Seitenleiste') ?>">
        <nav class="ch-panel-nav ch-card" aria-label="<?= e($panelName . '-Navigation') ?>">
            <?php $navGruppeNr = 0; foreach ($adminGruppen as $gruppe => $einträge) : ?>
                <?php
                $gruppeAktiv = false;
                foreach (array_keys($einträge) as $seiteKeyPruef) {
                    if ($seiteKeyPruef === $panelAktiv) {
                        $gruppeAktiv = true;
                        break;
                    }
                }
                ?>
                <?php // Rev. 73: nav groups default COLLAPSED (eingeklappt); the active
                      // group is force-opened by the localStorage script below. ?>
                <details class="ch-panel-group<?= $gruppeAktiv ? ' is-active' : '' ?>"
                         data-nav-group="<?= $navGruppeNr ?>">
                    <summary class="ch-panel-nav__gruppe"><?= e($gruppe) ?></summary>
                    <ul>
                        <?php foreach ($einträge as $seiteKey => [$label, $ico]) : ?>
                            <?php
                            $navKlasse = 'ch-panel-nav__link' . ($seiteKey === $panelAktiv ? ' is-active' : '');
                            // Rev. 48.6: the standalone "Kasse & Verkauf" window opens in a new browser tab.
                            $neuTab = $seiteKey === 'admin_pos'
                                ? ' target="_blank" rel="noopener noreferrer" aria-label="'
                                  . e($label . ' – ' . __t('öffnet in einem neuen Tab', 'opens in a new tab')) . '"'
                                : '';
                            ?>
                            <li><a class="<?= $navKlasse ?>" href="<?= e(seite($seiteKey)) ?>"<?= $neuTab ?>
                                   <?= $seiteKey === $panelAktiv ? ' aria-current="page"' : '' ?>>
                                <?= icon($ico) ?> <?= e($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
                <?php $navGruppeNr++; ?>
            <?php endforeach; ?>
        </nav>
        <section class="ch-panel-ai-slot" id="ki-leiste" aria-label="<?= e(__t('KI-Leiste', 'AI bar')) ?>">
            <h2 class="ch-panel-nav__gruppe"><?= e(__t('KI-Leiste', 'AI bar')) ?></h2>
            <p class="ch-panel-ai-slot__hinweis"><?= e(__t('Platzhalter – folgt in einem späteren Schritt.', 'Placeholder – coming in a later step.')) ?></p>
        </section>
    </aside>

    <!-- Rechte Spalte: Sub-Page Content -->
    <div class="ch-panel-content">
        <?php
        /* Rev. 42 (F-COD-04): subpage is buffered-loaded; $inAdminShell contract
           ersetzt das fragile preg_replace-H1-Stripping. Sub-Pages unterdrücken ihr
           eigenes <h1 class="ch-title"> wenn $inAdminShell gesetzt ist. */
        ob_start();
        include __DIR__ . '/../pages/' . $roh . '.php';
        $panelContent = ob_get_clean();
        echo $panelContent;
        ?>
    </div>
</div>

<script>
/* Rev. 25/38: real-time filtering of the panel navigation (no libraries). */
(function () {
    var feld = document.getElementById('panel-suche');
    if (!feld) { return; }
    feld.addEventListener('input', function () {
        var begriff = feld.value.toLowerCase();
        document.querySelectorAll('.ch-panel-nav__link').forEach(function (link) {
            var treffer = link.textContent.toLowerCase().indexOf(begriff) !== -1;
            link.parentElement.hidden = !treffer;
        });
    });
})();
</script>

<script>
/* Rev. 59 (T1.2): progressive enhancement — persist open/closed state of the sidebar nav groups. */
(function () {
    var schluessel = 'ch-nav-open';
    var gruppen = document.querySelectorAll('.ch-panel-group');
    if (!gruppen.length) { return; }
    var zustand = {};
    try { zustand = JSON.parse(window.localStorage.getItem(schluessel) || '{}') || {}; } catch (err) { zustand = {}; }
    gruppen.forEach(function (g) {
        var id = g.getAttribute('data-nav-group');
        if (Object.prototype.hasOwnProperty.call(zustand, id)) { g.open = !!zustand[id]; }
        if (g.classList.contains('is-active')) { g.open = true; }
        g.addEventListener('toggle', function () {
            zustand[id] = g.open;
            try { window.localStorage.setItem(schluessel, JSON.stringify(zustand)); } catch (err) {}
        });
    });
})();
</script>

<?php
/**
 * Helper: title for the panel heading from the page key.
 */
function titel_für_panel(string $seiteKey, bool $istMgmt = false): string
{
    // Rev. 45 (G3-09): panel title via __t() (German/English).
    // Rev. 48.6: prefix in a variable keeps the title map within 120 columns.
    // Rev. 57: prefix follows the owning interface (management pages must not
    // show "Admin-Interface:" in breadcrumb/H1).
    $mi = $istMgmt ? 'Management-Interface: ' : 'Admin-Interface: ';
    $titelMap = [
        'admin_panel'        => __t('Admin-Interface', 'Admin Interface'),
        'admin_pos'          => __t('Kassensystem', 'Box office system'),
        'admin_pos_bon'      => __t('Kassensystem: Bon', 'Box office system: receipt'),
        'admin_pos_config'   => __t($mi . 'POS-Konfiguration', $mi . 'POS configuration'),
        // Rev. 67 (WP3): accounting subpage (Admin / Buchhaltung only).
        'admin_accounting'   => __t($mi . 'Buchungen / Rechnungswesen', $mi . 'Bookings / Accounting'),
        // Rev. 73: employee time tracking + external accounting config.
        'admin_time_tracking'     => __t($mi . 'Zeiterfassung', $mi . 'Time tracking'),
        'admin_accounting_config' => __t($mi . 'Externe Buchhaltung', $mi . 'External accounting'),
        'admin_external_links' => __t($mi . 'Externe Links', $mi . 'External links'),
        'admin_saas_links'     => __t($mi . 'Externe Systeme', $mi . 'External systems'),
        'admin_portale'        => __t($mi . 'Externe Portale', $mi . 'External portals'),
        'admin_films'        => __t($mi . 'Filme', $mi . 'Films'),
        'admin_films_archive' => __t($mi . 'Filmarchiv', $mi . 'Film archive'),
        'admin_schedule'     => __t($mi . 'Kinoplan', $mi . 'Cinema schedule'),
        'admin_specials'     => __t($mi . 'Specials, Deals & Events', $mi . 'Specials, Deals & Events'),
        'admin_reservations' => __t($mi . 'Reservierungen', $mi . 'Reservations'),
        'admin_vouchers'     => __t($mi . 'Gutscheine', $mi . 'Vouchers'),
        'admin_receipts'     => __t($mi . 'Belege / PDF-Vorschau', $mi . 'Receipts / PDF preview'),
        'admin_snacks'       => __t($mi . 'Snacks & Getränke', $mi . 'Snacks & Drinks'),
        'admin_employees'    => __t($mi . 'employees', $mi . 'Staff'),
        'admin_users'        => __t($mi . 'Benutzer & Kunden', $mi . 'Users & Customers'),
        'admin_guestbook'    => __t($mi . 'Gästebuch / Rezensionen', $mi . 'Guestbook / Reviews'),
        'admin_news'         => __t($mi . 'News-CMS', $mi . 'News CMS'),
        'admin_system'       => __t($mi . 'System & Einstellungen', $mi . 'System & settings'),
        'admin_ai'           => __t($mi . 'KI / Chatbot', $mi . 'AI / Chatbot'),
        'admin_knowledge'    => __t($mi . 'Wissensbasis', $mi . 'Knowledge base'),
        'admin_api'          => __t($mi . 'API & Sync', $mi . 'API & Sync'),
        'admin_nextcloud'    => __t($mi . 'Externe Services', $mi . 'External services'),
        'admin_api_view'     => __t($mi . 'API-Ansicht', $mi . 'API view'),
        'admin_gallery'      => __t($mi . 'Fotogalerie', $mi . 'Photo gallery'),
        'admin_statistics'   => __t($mi . 'Statistiken', $mi . 'Statistics'),
        'admin_timeline'     => __t($mi . 'Vorführungs-Zeitplan', $mi . 'Screening schedule'),
        // Rev. 58: Container-Status is deprecated (route kept for compatibility only).
        'admin_containers'   => __t($mi . 'Container-Status (veraltet)', $mi . 'Container status (deprecated)'),
        // Rev. 57: management landing + the SaaS admin pages.
        'management'          => __t('Management-Interface', 'Management Interface'),
        'admin_pricing_rules' => __t($mi . 'Preisregeln', $mi . 'Pricing rules'),
        'admin_loyalty'       => __t($mi . 'Treuepunkte', $mi . 'Loyalty'),
        'admin_loyalty_tiers' => __t($mi . 'Treue-Stufen & Prämien', $mi . 'Loyalty tiers & rewards'),
        'admin_collections'   => __t($mi . 'Film-Kollektionen', $mi . 'Film collections'),
        'admin_webhooks'      => __t($mi . 'Webhook-Queue', $mi . 'Webhook queue'),
        'admin_scan'          => __t($mi . 'Ticket-Scan', $mi . 'Ticket scan'),
    ];
    return $titelMap[$seiteKey] ?? __t('Admin-Interface', 'Admin Interface');
}
?>
