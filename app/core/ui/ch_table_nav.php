<?php

/**
 * Phase II S3-001 (F-055): server-side sort link + pagination helpers for the
 * ch-table list views. Sort and page state travel as GET parameters, so the
 * server stays authoritative (no client-trusted totals).
 */

declare(strict_types=1);

/** Sort link for one table column (toggles asc/desc; keeps other params). */
function ch_table_sort_link(
    string $route,
    string $label,
    string $column,
    string $aktivSpalte,
    string $richtung,
    array $extra = []
): string {
    $next = ($aktivSpalte === $column && $richtung === 'asc') ? 'desc' : 'asc';
    $pfeil = $aktivSpalte === $column ? ($richtung === 'asc' ? ' ▲' : ' ▼') : '';
    $aria = $aktivSpalte === $column
        ? ($richtung === 'asc' ? 'ascending' : 'descending')
        : 'none';
    $url = seite($route, ['sort' => $column, 'dir' => $next] + $extra);
    return '<a class="ch-table__sort" aria-sort="' . $aria . '" href="' . e($url) . '">'
        . e($label) . $pfeil . '</a>';
}

/** Server-side pagination navigation (1-based page links, ±2 window). */
function ch_table_pagination(string $route, int $seite, int $seiten, array $extra = []): string
{
    if ($seiten <= 1) {
        return '';
    }
    $seite = max(1, min($seite, $seiten));
    $html = '<nav class="ch-pagination ch-stack-inline" aria-label="'
        . e(__t('Seiten', 'Pages')) . '">';
    if ($seite > 1) {
        $html .= '<a class="ch-btn ch-btn--small" rel="prev" href="'
            . e(seite($route, ['seite_nr' => $seite - 1] + $extra)) . '">‹</a>';
    }
    for ($i = max(1, $seite - 2); $i <= min($seiten, $seite + 2); $i++) {
        $klasse = 'ch-btn ch-btn--small' . ($i === $seite ? ' ch-btn--primary' : '');
        $aria = $i === $seite ? ' aria-current="page"' : '';
        $html .= '<a class="' . $klasse . '"' . $aria . ' href="'
            . e(seite($route, ['seite_nr' => $i] + $extra)) . '">' . $i . '</a>';
    }
    if ($seite < $seiten) {
        $html .= '<a class="ch-btn ch-btn--small" rel="next" href="'
            . e(seite($route, ['seite_nr' => $seite + 1] + $extra)) . '">›</a>';
    }
    return $html . '</nav>';
}

/**
 * Whitelist the sort column + direction from GET (server-side ORDER BY).
 *
 * @param list<string> $erlaubt Allowed column keys.
 * @return array{0:string,1:string} [column, direction]
 */
function ch_table_sort_state(
    array $erlaubt,
    string $defaultSpalte = 'id',
    string $defaultRichtung = 'asc'
): array {
    $spalte = (string)($_GET['sort'] ?? $defaultSpalte);
    if (!in_array($spalte, $erlaubt, true)) {
        $spalte = $defaultSpalte;
    }
    $dir = strtolower((string)($_GET['dir'] ?? $defaultRichtung)) === 'desc' ? 'desc' : 'asc';
    return [$spalte, $dir];
}
