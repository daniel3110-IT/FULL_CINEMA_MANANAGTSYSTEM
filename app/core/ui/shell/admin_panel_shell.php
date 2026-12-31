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
require __DIR__ . '/../../../includes/env_banner.php';
// Rev. 90: env-portable service base URLs (back link → Cinema Website).
require_once __DIR__ . '/../../../includes/service_urls.php';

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
require_once __DIR__ . '/../../../includes/admin_nav.php';
require_once __DIR__ . '/management_nav.php';
// Rev. 95: reusable accordion cards + workspace toolbar (UI/UX refactor).
require_once __DIR__ . '/../../../includes/ui_accordion.php';
require_once __DIR__ . '/../../../includes/panel_titles.php';
// Rev. 102 (Slice 1/3): two-tier mega-menu navigation + "Mein Profil" modal shell.
require_once __DIR__ . '/mgmt_nav_categories.php';
require_once __DIR__ . '/../../../includes/mgmt_meganav.php';
require_once __DIR__ . '/../../../includes/profile_modal.php';

// Rev. 48.5 / Rev. 57: route ownership is derived from management_nav.php
// (single source of truth). Rev. 102: the left sidebar is gone — the Tier-2
// mega-menu (6 categories) is built from the same declarative registry.
$mgmtTabSeiten = ['admin_collections', 'employee_profile'];   // revoked nav entries keep mgmt ownership
foreach ($managementGruppen as $eintraege) {
    $mgmtTabSeiten = array_merge($mgmtTabSeiten, array_keys($eintraege));
}
$istMgmtBereich = in_array($panelAktiv, $mgmtTabSeiten, true);
$megaKats = mgmt_meganav_build(mgmt_nav_categories(), (string)$panelAktiv);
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
// Rev. 102: command-palette data derived from the visible mega-menu categories
// (the old sidebar filter input was replaced by the global ⌘K command palette).
$paletteEintraege = [];
foreach ($megaKats as $cat) {
    foreach ($cat['groups'] as $group) {
        foreach ($group['items'] as $seiteKey => $item) {
            $paletteEintraege[] = [
                'label'  => (string)$item['label'],
                'gruppe' => (string)$cat['label'],
                // Rev. 114: palette honours the optional explicit href (tab deep-links).
                'url'    => (string)($item['url'] ?? '') !== ''
                    ? (string)$item['url']
                    : seite((string)$seiteKey),
            ];
        }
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

<?php // Rev. 102 (Slice 1): Tier-2 categorized module navigation replaces the
      // left sidebar — the workspace reclaims the full horizontal width. ?>
<?php mgmt_meganav_render($megaKats, (string)$panelAktiv); ?>

<div class="ch-panel-layout ch-panel-layout--horizontal">
    <div class="ch-panel-content" data-mc-page="<?= e((string)$panelAktiv) ?>">
        <?php mc_accordion_toolbar(); // Rev. 95: global Expand/Collapse All (top-right) ?>
        <?php
        /* Rev. 42 (F-COD-04): subpage is buffered-loaded; $inAdminShell contract
           ersetzt das fragile preg_replace-H1-Stripping. Sub-Pages unterdrücken ihr
           eigenes <h1 class="ch-title"> wenn $inAdminShell gesetzt ist. */
        ob_start();
        include __DIR__ . '/../../../pages/' . $roh . '.php';
        $panelContent = ob_get_clean();
        echo $panelContent;
        ?>
    </div>
</div>
<?php profile_modal_shell_render(); // Rev. 102 (Slice 3): self-service modal shell ?>

<script src="assets/js/mc_accordion.js?v=<?= (int)(@filemtime(__DIR__ . '/../../../assets/js/mc_accordion.js') ?: 1) ?>" defer></script>
<script src="assets/js/mgmt_nav.js?v=<?= (int)(@filemtime(__DIR__ . '/../../../assets/js/mgmt_nav.js') ?: 1) ?>" defer></script>
<script src="assets/js/profile_modal.js?v=<?= (int)(@filemtime(__DIR__ . '/../../../assets/js/profile_modal.js') ?: 1) ?>" defer></script>
<script src="assets/js/sim_containers.js?v=<?= (int)(@filemtime(__DIR__ . '/../../../assets/js/sim_containers.js') ?: 1) ?>" defer></script>
