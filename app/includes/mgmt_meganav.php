<?php

/**
 * Rev. 102 (Slice 1): Tier-2 categorized module navigation bar renderer
 * (replaces the left sidebar). Native <details> dropdowns — works without JS;
 * assets/js/mgmt_nav.js adds outside-click/Escape close + the mobile drawer.
 */

declare(strict_types=1);

/**
 * @param list<array{id:string,label:string,icon:string,active:bool,groups:list<array{label:string,items:array<string,array{label:string,icon:string}>}>}> $categories
 */
function mgmt_meganav_render(array $categories, string $active): void
{
    if ($categories === []) {
        return;
    }
    // Rev. 115: group renderer shared by flat categories and the tabbed
    // System & Infrastruktur category (4 tabs, audit report 02).
    $renderGroups = static function (array $groups) use ($active): void {
        foreach ($groups as $group) {
            ?>
            <div class="ch-meganav__group">
                <?php if ($group['label'] !== '') : ?>
                    <p class="ch-meganav__sublabel"><?= e((string)$group['label']) ?></p>
                <?php endif; ?>
                <ul class="ch-meganav__items">
                    <?php foreach ($group['items'] as $key => $item) :
                        // Rev. 114: optional explicit href (tab deep-links) + active check.
                        $itemUrl = trim((string)($item['url'] ?? ''));
                        $href = $itemUrl !== '' ? $itemUrl : seite((string)$key);
                        $curTab = strtoupper(trim((string)($_GET['tab'] ?? ''))) ?: 'POS';
                        $isActive = $key === $active;
                        if (!$isActive && $active !== '' && $itemUrl !== ''
                            && str_contains($itemUrl, 'seite=' . $active)) {
                            $q = [];
                            parse_str((string)parse_url($itemUrl, PHP_URL_QUERY), $q);
                            $isActive = strtoupper((string)($q['tab'] ?? 'POS')) === $curTab;
                        }
                        ?>
                        <li>
                            <a class="ch-meganav__link<?= $isActive ? ' is-active' : '' ?>"
                               href="<?= e($href) ?>"
                               <?= $isActive ? 'aria-current="page"' : '' ?>>
                                <?= icon((string)$item['icon']) ?>
                                <span><?= e((string)$item['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php
        }
    };
    ?>
<nav class="ch-meganav" aria-label="<?= e(__t('Management Center Module', 'Management Center modules')) ?>">
    <button type="button" class="ch-meganav__burger" data-meganav-toggle
            aria-expanded="false" aria-controls="ch-meganav-list">
        <span aria-hidden="true">☰</span> <?= e(__t('Module', 'Modules')) ?>
    </button>
    <ul class="ch-meganav__list" id="ch-meganav-list">
        <?php foreach ($categories as $cat) : ?>
            <li class="ch-meganav__cat<?= $cat['active'] ? ' is-active' : '' ?>">
                <details class="ch-meganav__details"<?= $cat['active'] ? ' open' : '' ?>>
                    <summary class="ch-meganav__trigger">
                        <?= icon((string)$cat['icon']) ?>
                        <span class="ch-meganav__catlabel"><?= e((string)$cat['label']) ?></span>
                        <span class="ch-meganav__caret" aria-hidden="true">▾</span>
                    </summary>
                    <div class="ch-meganav__panel">
                        <?php if (!empty($cat['tabs'])) :
                            $mmWish = trim((string)($_GET['mmtab'] ?? ''));
                            $mmIdx = 0;
                            foreach ($cat['tabs'] as $ti0 => $t0) {
                                if ($mmWish !== '' && (string)$t0['id'] === $mmWish) {
                                    $mmIdx = $ti0;
                                }
                            }
                            ?>
                            <div class="ch-meganav__tabs" role="tablist"
                                 aria-label="<?= e((string)$cat['label']) ?>">
                                <?php foreach ($cat['tabs'] as $ti => $tab) :
                                    $tid = $cat['id'] . '-' . $tab['id'];
                                    ?>
                                    <button type="button" role="tab"
                                            class="ch-meganav__tab<?= $ti === $mmIdx ? ' is-active' : '' ?>"
                                            id="mnav-tab-<?= e($tid) ?>"
                                            aria-selected="<?= $ti === $mmIdx ? 'true' : 'false' ?>"
                                            aria-controls="mnav-panel-<?= e($tid) ?>"
                                            data-meganav-tab="<?= e($tid) ?>">
                                        <?= e((string)$tab['label']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <?php foreach ($cat['tabs'] as $ti => $tab) :
                                $tid = $cat['id'] . '-' . $tab['id'];
                                ?>
                                <div class="ch-meganav__tabpanel" role="tabpanel"
                                     id="mnav-panel-<?= e($tid) ?>"
                                     aria-labelledby="mnav-tab-<?= e($tid) ?>"
                                     data-meganav-tabpanel="<?= e($tid) ?>"<?= $ti === $mmIdx ? '' : ' hidden' ?>>
                                    <?php $renderGroups((array)$tab['groups']); ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <?php $renderGroups((array)$cat['groups']); ?>
                        <?php endif; ?>
                    </div>
                </details>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
<script>
/* Rev. 115: mega-nav tab switching (System & Infrastruktur 4-tab layout). */
(function () {
    document.addEventListener('click', function (ev) {
        var tab = ev.target.closest ? ev.target.closest('[data-meganav-tab]') : null;
        if (!tab) { return; }
        var host = tab.closest('.ch-meganav__details') || document;
        var id = tab.getAttribute('data-meganav-tab');
        host.querySelectorAll('[data-meganav-tab]').forEach(function (t) {
            var on = t === tab;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        host.querySelectorAll('[data-meganav-tabpanel]').forEach(function (p) {
            if (p.getAttribute('data-meganav-tabpanel') === id) { p.removeAttribute('hidden'); }
            else { p.setAttribute('hidden', ''); }
        });
    });
})();
</script>
    <?php
}

// Rev. 115: mgmt_meganav_build() moved here from mgmt_nav_categories.php
// (350-line file cap); still the single source of truth for both nav tiers.
/**
 * Build the rendered mega-menu model: resolves labels/icons from the canonical
 * registry and applies the same RBAC visibility rules the sidebar used
 * (mgmt short-circuit OR staff self-service OR granted right).
 *
 * @param list<array<string,mixed>> $categories
 * @return list<array<string,mixed>>
 */
function mgmt_meganav_build(array $categories, string $active): array
{
    global $managementNavConfig;
    $meta = mgmt_meganav_meta();
    foreach (($managementNavConfig ?? []) as $gruppe) {
        foreach (($gruppe['items'] ?? []) as $key => $item) {
            $meta[(string)$key] = $item;
        }
    }
    $rechtMap = seiten_recht_map();
    $istMgmt = hat_rolle('mgmt');
    // Rev. 116: gallery_vector_map is NOT staff-free anymore — the Inhalte &
    // Marketing entry belongs to the content area (gallery.manage). Plain staff
    // use Start & Live → Lageplan & Grundrisse (facility_map).
    $staffFrei = ['my_account', 'admin_launcher', 'employee_profile', 'facility_map'];
    $personal = function_exists('ist_personal') && ist_personal();

    // Rev. 115: shared group builder (RBAC visibility + active detection) —
    // used by flat categories and by the new tabbed category shape.
    $baueGruppen = static function (array $rohGruppen) use (
        $meta, $rechtMap, $istMgmt, $staffFrei, $personal, $active
    ): array {
        $groups = [];
        $aktiv = false;
        foreach ($rohGruppen as $group) {
            $items = [];
            foreach ($group['items'] as $key) {
                $key = (string)$key;
                if (!isset($meta[$key])) {
                    continue;
                }
                $m = $meta[$key];
                $recht = $m['requires'] ?? ($rechtMap[$key] ?? null);
                $frei = in_array($key, $staffFrei, true) && $personal;
                if (!$istMgmt && !$frei && !($recht !== null && hat_recht((string)$recht))) {
                    continue;
                }
                $items[$key] = [
                    'label' => __t((string)$m['label'][0], (string)$m['label'][1]),
                    'icon'  => (string)$m['icon'],
                    // Rev. 114: optional explicit href override (e.g. tab deep-links).
                    'url'   => (string)($m['url'] ?? ''),
                ];
                if ($key === $active
                    || ($active !== '' && isset($m['url'])
                        && str_contains((string)$m['url'], 'seite=' . $active))) {
                    $aktiv = true;
                }
            }
            if ($items === []) {
                continue;
            }
            $groups[] = [
                'label' => isset($group['label'])
                    ? __t((string)$group['label'][0], (string)$group['label'][1])
                    : '',
                'items' => $items,
            ];
        }
        return ['groups' => $groups, 'active' => $aktiv];
    };

    $out = [];
    foreach ($categories as $cat) {
        $groups = [];
        $tabs = [];
        $aktiv = false;
        if (!empty($cat['tabs'])) {
            // Rev. 115: tabbed category (System & Infrastruktur) — each tab
            // carries its own group list; flattened groups feed the palette.
            foreach ($cat['tabs'] as $tab) {
                $res = $baueGruppen((array)$tab['groups']);
                if ($res['groups'] === []) {
                    continue;
                }
                $tabs[] = [
                    'id'     => (string)$tab['id'],
                    'label'  => __t((string)$tab['label'][0], (string)$tab['label'][1]),
                    'groups' => $res['groups'],
                ];
                $aktiv = $aktiv || $res['active'];
                foreach ($res['groups'] as $g) {
                    $groups[] = $g;
                }
            }
            if ($tabs === []) {
                continue;
            }
        } else {
            $res = $baueGruppen((array)$cat['groups']);
            $groups = $res['groups'];
            $aktiv = $res['active'];
            if ($groups === []) {
                continue;
            }
        }
        $eintrag = [
            'id'     => (string)$cat['id'],
            'label'  => __t((string)$cat['label'][0], (string)$cat['label'][1]),
            'icon'   => (string)$cat['icon'],
            'active' => $aktiv,
            'groups' => $groups,
        ];
        if ($tabs !== []) {
            $eintrag['tabs'] = $tabs;
        }
        $out[] = $eintrag;
    }
    return $out;
}
