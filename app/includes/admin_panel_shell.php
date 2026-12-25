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

// Rev. 94: the duplicate DE/EN language switcher above the sidebar was removed —
// the language toggle lives exclusively in the top-right header bar
// (includes/header.php, ch-header--mgmtcenter branch; public header otherwise).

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
// Rev. 95: reusable accordion cards + workspace toolbar (UI/UX refactor).
require_once __DIR__ . '/ui_accordion.php';
require_once __DIR__ . '/panel_titles.php';

// Rev. 48.5 / Rev. 57: route ownership is derived from management_nav.php
// (single source of truth). Routes listed there render inside this shared
// panel shell with the Management-Interface sidebar; all other panel routes
// render with the Admin-Interface sidebar (admin_nav.php).
$mgmtTabSeiten = [];
foreach ($managementGruppen as $eintraege) {
    $mgmtTabSeiten = array_merge($mgmtTabSeiten, array_keys($eintraege));
}
$istMgmtBereich = in_array($panelAktiv, $mgmtTabSeiten, true);

// Rev. 95: unified sidebar sections ([id, label, items]) built from the
// declarative management config or the legacy admin_nav groups. Visibility is
// role-filtered (Admin short-circuit OR seiten_recht_map()); empty groups are
// dropped.
$navSections = [];
if ($istMgmtBereich) {
    $rechtMap = seiten_recht_map();
    foreach ($managementNavConfig as $gruppe) {
        if (($gruppe['requires'] ?? null) === 'mgmt' && !hat_rolle('mgmt')) {
            continue;
        }
        $sichtbar = [];
        foreach ($gruppe['items'] as $seiteKey => $meta) {
            $recht = $meta['requires'] ?? ($rechtMap[$seiteKey] ?? null);
            // Rev. 89: "Mein Konto" and the service launcher are staff self-service
            // pages — visible for every staff member regardless of role seeds.
            $staffFrei = in_array($seiteKey, ['my_account', 'admin_launcher'], true) && ist_personal();
            if (hat_rolle('mgmt') || $staffFrei || ($recht !== null && hat_recht((string)$recht))) {
                $sichtbar[$seiteKey] = [
                    __t($meta['label'][0], $meta['label'][1]),
                    $meta['icon'],
                ];
            }
        }
        if ($sichtbar !== []) {
            $navSections[] = [
                'id'    => (string)$gruppe['group_id'],
                'label' => __t($gruppe['label'][0], $gruppe['label'][1]),
                'items' => $sichtbar,
            ];
        }
    }
} else {
    $nr = 0;
    foreach ($adminGruppen as $gruppe => $eintraege) {
        $navSections[] = [
            'id'    => 'adm-' . $nr++,
            'label' => (string)$gruppe,
            'items' => $eintraege,
        ];
    }
}
$panelName = $istMgmtBereich
    ? __t('Management Center', 'Management Center')
    : __t('Website-Admin', 'Website Admin');
?>
<div class="ch-panel-topbar">
    <?php // Rev. 94: the redundant "Zurück zur Cinema Website" button above the
          // sidebar was removed (Zero Duplicate Controls) — the back link lives in
          // the top-right header bar (includes/header.php) only. ?>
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
// Rev. 95: command-palette data derived from the visible sidebar sections.
// The breadcrumb bar and duplicated page H1 were removed — the active view is
// already highlighted in the sidebar.
$paletteEintraege = [];
foreach ($navSections as $section) {
    foreach ($section['items'] as $seiteKey => [$label, $ico]) {
        $paletteEintraege[] = [
            'label'  => (string)$label,
            'gruppe' => (string)$section['label'],
            'url'    => seite($seiteKey),
        ];
    }
}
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
    /* Rev. 92: top-bar command-palette trigger button (data-cmd-open). */
    document.querySelectorAll('[data-cmd-open]').forEach(function (btn) {
        btn.addEventListener('click', function (ev) { ev.preventDefault(); oeffnen(); });
    });
})();
</script>

<div class="ch-panel-layout">
    <!-- Linke Spalte: persistente Seitenleiste (Rev. 59: <aside> + KI-Leiste-Platzhalter) -->
    <aside class="ch-panel-aside" aria-label="<?= e($panelName . '-Seitenleiste') ?>">
        <nav class="ch-panel-nav ch-card" aria-label="<?= e($panelName . '-Navigation') ?>">
            <?php // Rev. 95: heading + global expand/collapse toggle next to the navigation filter. ?>
            <div class="ch-panel-nav__head">
                <h2 class="ch-panel-nav__kopf"><?= e(__t('Module', 'Modules')) ?></h2>
                <button type="button" class="ch-panel-nav__allbtn" data-nav-all-toggle
                        data-label-open="<?= e(__t('Alle aufklappen', 'Expand all')) ?>"
                        data-label-close="<?= e(__t('Alle zuklappen', 'Collapse all')) ?>">
                    <?= e(__t('Alle aufklappen', 'Expand all')) ?>
                </button>
            </div>
            <input class="ch-input ch-input--search ch-panel-nav__suche" id="panel-suche" type="search"
                   placeholder="<?= e(__t('Navigation filtern …', 'Filter navigation …')) ?>"
                   aria-label="<?= e(__t('Navigation filtern', 'Filter navigation')) ?>"
                   autocomplete="off">
            <?php foreach ($navSections as $section) : ?>
                <?php
                $gruppeAktiv = false;
                foreach (array_keys($section['items']) as $seiteKeyPruef) {
                    if ($seiteKeyPruef === $panelAktiv) {
                        $gruppeAktiv = true;
                        break;
                    }
                }
                ?>
                <?php // Rev. 95: every nav group defaults COLLAPSED; open/closed state
                      // is persisted in localStorage by the script below. ?>
                <details class="ch-panel-group<?= $gruppeAktiv ? ' is-active' : '' ?>"
                         data-nav-group="<?= e($section['id']) ?>">
                    <summary class="ch-panel-nav__gruppe"><?= e($section['label']) ?></summary>
                    <ul>
                        <?php foreach ($section['items'] as $seiteKey => [$label, $ico]) : ?>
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
            <?php endforeach; ?>
        </nav>
        <section class="ch-panel-ai-slot" id="ki-leiste" aria-label="<?= e(__t('KI-Leiste', 'AI bar')) ?>">
            <h2 class="ch-panel-nav__gruppe"><?= e(__t('KI-Leiste', 'AI bar')) ?></h2>
            <p class="ch-panel-ai-slot__hinweis"><?= e(__t('Platzhalter – folgt in einem späteren Schritt.', 'Placeholder – coming in a later step.')) ?></p>
        </section>
    </aside>

    <!-- Rechte Spalte: Sub-Page Content -->
    <div class="ch-panel-content" data-mc-page="<?= e((string)$panelAktiv) ?>">
        <?php mc_accordion_toolbar(); // Rev. 95: global Expand/Collapse All (top-right) ?>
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
<script src="assets/js/mc_accordion.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/mc_accordion.js') ?: 1) ?>" defer></script>

<?php $mcNavFilterVer = (int)(@filemtime(__DIR__ . '/../assets/js/mc_nav_filter.js') ?: 1); ?>
<script src="assets/js/mc_nav_filter.js?v=<?= $mcNavFilterVer ?>" defer></script>

<script>
/* Rev. 59 + Rev. 95: persist open/closed state of the sidebar nav groups (all
   groups default collapsed) and provide the global expand/collapse toggle. */
(function () {
    var schluessel = 'ch-nav-open';
    var gruppen = document.querySelectorAll('.ch-panel-group');
    if (!gruppen.length) { return; }
    var zustand = {};
    try { zustand = JSON.parse(window.localStorage.getItem(schluessel) || '{}') || {}; } catch (err) { zustand = {}; }
    gruppen.forEach(function (g) {
        var id = g.getAttribute('data-nav-group');
        if (Object.prototype.hasOwnProperty.call(zustand, id)) { g.open = !!zustand[id]; }
        g.addEventListener('toggle', function () {
            zustand[id] = g.open;
            try { window.localStorage.setItem(schluessel, JSON.stringify(zustand)); } catch (err) {}
            aktualisieren();
        });
    });
    var btn = document.querySelector('[data-nav-all-toggle]');
    function alleOffen() {
        return Array.prototype.every.call(gruppen, function (g) { return g.open; });
    }
    function aktualisieren() {
        if (!btn) { return; }
        btn.textContent = alleOffen()
            ? btn.getAttribute('data-label-close')
            : btn.getAttribute('data-label-open');
    }
    if (btn) {
        btn.addEventListener('click', function () {
            var aufklappen = !alleOffen();
            gruppen.forEach(function (g) {
                g.open = aufklappen;
                zustand[g.getAttribute('data-nav-group')] = aufklappen;
            });
            try { window.localStorage.setItem(schluessel, JSON.stringify(zustand)); } catch (err) {}
            aktualisieren();
        });
        aktualisieren();
    }
})();
</script>
