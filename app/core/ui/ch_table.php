<?php

/**
 * ch-table component kit (Phase II S1-008, F-055) — token-only `ch-*` classes.
 * Contract: sticky header, zebra rows, column sort, filter chips, pagination
 * 25/50/100, row actions, bulk select, CSV export, empty state, keyboard nav.
 */

declare(strict_types=1);

/** Open the table wrapper + <table>. Options: id, class, label. */
function ch_table_open(array $optionen = []): string
{
    $id = !empty($optionen['id']) ? ' id="' . e((string)$optionen['id']) . '"' : '';
    $label = !empty($optionen['label']) ? ' aria-label="' . e((string)$optionen['label']) . '"' : '';
    $klasse = 'ch-table' . (!empty($optionen['class']) ? ' ' . (string)$optionen['class'] : '');
    return '<div class="ch-table__wrap"' . $id . '><table class="' . e($klasse) . '"' . $label . '>';
}

/** Sort URL toggling asc/desc on the current query string. */
function ch_table_sort_url(string $sortKey, ?string $sortState): string
{
    $query = $_GET;
    $query['sort'] = $sortKey;
    $query['dir'] = $sortState === 'asc' ? 'desc' : 'asc';
    return '?' . http_build_query($query);
}

/** Sortable (or plain) column header cell. $sortState: asc|desc|null. */
function ch_table_th(string $label, ?string $sortKey = null, ?string $sortState = null): string
{
    if ($sortKey === null) {
        return '<th scope="col">' . e($label) . '</th>';
    }
    $pfeil = $sortState === 'asc' ? ' ▲' : ($sortState === 'desc' ? ' ▼' : '');
    $aria = $sortState !== null
        ? ' aria-sort="' . ($sortState === 'asc' ? 'ascending' : 'descending') . '"' : '';
    return '<th scope="col"' . $aria . '><a class="ch-table__sort" href="'
        . e(ch_table_sort_url($sortKey, $sortState)) . '">' . e($label) . $pfeil . '</a></th>';
}

/** Empty-state row (icon + text, spans all columns). */
function ch_table_empty(string $text, int $colspan = 1): string
{
    return '<tr class="ch-table__empty"><td colspan="' . max(1, $colspan) . '">'
        . icon('info') . ' ' . e($text) . '</td></tr>';
}

/** Close wrapper + table. */
function ch_table_close(): string
{
    return '</table></div>';
}
