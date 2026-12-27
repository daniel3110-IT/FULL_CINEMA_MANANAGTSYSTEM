<?php

/**
 * Rev. 81: cache-safe stylesheet chain of the design system.
 *
 * Until Rev. 80 the chain lived as hard-coded `@import url("…css?v=72")` lines in
 * cinehaus.css. The <link> only versions cinehaus.css (?v=filemtime), while
 * app/.htaccess serves CSS with `Cache-Control: max-age=604800` (7 days) — a new
 * component stylesheet therefore stayed stale in the browser until someone
 * remembered to bump the pinned `?v=72` (that is why the Rev. 80 `.ch-tabs` rules
 * in components.css rendered unstyled).
 *
 * header.php now emits one <link> per stylesheet, each versioned by its own
 * filemtime: editing tokens.css / components.css / … changes the URL — no stale
 * cache, no manual version bump.
 *
 * Order = cascade: fonts → tokens → base → layout → components → chat → utilities
 * → seating chart → luxury (Rev. 72) → cinehouse (Rev. 84 brand layer) → cinehaus.css (own rules last).
 */

declare(strict_types=1);

/** Ordered stylesheet chain (without the cinehaus.css entry file). */
function css_kette(): array
{
    return [
        'fonts.css',
        'tokens.css',
        'base.css',
        'layout.css',
        'components.css',
        'chat.css',
        'utilities.css',
        'seating_chart.css',
        'luxury.css',
        'cinehouse.css',
        // Rev. 94: unified CineHouse corporate theme (tokens + shared helpers).
        'ch-theme.css',
        // Rev. 89: Management Center / CinemaControlSystem Center top bars + hub.
        'management_center.css',
        // Rev. 95: collapsible accordion cards, launcher tiles, sidebar toggle.
        'mc_components.css',
        // Rev. 101: collapsible programme schedule (day → film → hall accordions).
        'program.css',
    ];
}

/** <link rel="stylesheet"> tags for the whole chain incl. cinehaus.css (per-file filemtime). */
function css_links(): string
{
    $verzeichnis = __DIR__ . '/../assets/css/';
    $html = '';
    foreach (array_merge(
        css_kette(),
        // Rev. 102: UI/UX overhaul layers load LAST so their overrides win.
        ['cinehaus.css', 'mgmt_nav.css', 'profile_modal.css', 'sim_containers.css']
    ) as $datei) {
        $version = (int)(@filemtime($verzeichnis . $datei) ?: 1);
        $html .= '    <link rel="stylesheet" href="assets/css/' . e($datei) . '?v=' . $version . '">' . "\n";
    }
    return $html;
}
