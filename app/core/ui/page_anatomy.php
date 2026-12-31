<?php

/**
 * Phase II S2-005: standard page anatomy helpers (BLUEPRINT_MANAGEMENT_AND_ADMIN §4).
 * Every admin page: (1) header block · (2) optional KPI strip · (3) toolbar ·
 * (4) content panel (ch-table/ch-form) · (5) feedback layer (toasts/empty/skeleton).
 * Token-only `ch-*` classes — no raw hex.
 */

declare(strict_types=1);

require_once __DIR__ . '/ch_toast.php';

/** (1) Header block: breadcrumb + h1 + primary/secondary actions. */
function ch_page_header(string $title, array $actions = [], string $breadcrumb = ''): string
{
    $html = '<header class="ch-page-head">';
    if ($breadcrumb !== '') {
        $html .= '<nav class="ch-breadcrumb" aria-label="' . e(__t('Brotkrumen', 'Breadcrumb')) . '">'
            . e($breadcrumb) . '</nav>';
    }
    $html .= '<h1 class="ch-title">' . e($title) . '</h1>';
    if ($actions !== []) {
        $html .= '<div class="ch-page-head__actions">';
        foreach ($actions as $a) {
            $cls = !empty($a['primary']) ? 'ch-btn ch-btn--primary' : 'ch-btn ch-btn--ghost';
            $html .= '<a class="' . $cls . '" href="' . e((string)($a['href'] ?? '#')) . '">'
                . e((string)($a['label'] ?? '')) . '</a>';
        }
        $html .= '</div>';
    }
    return $html . '</header>';
}

/** (3) Toolbar: pre-rendered controls + optional CSV export (wraps <=640 px). */
function ch_page_toolbar(array $controls, string $csvUrl = ''): string
{
    $html = '<div class="ch-page-toolbar" role="toolbar">';
    foreach ($controls as $c) {
        $html .= (string)$c;
    }
    if ($csvUrl !== '') {
        $html .= '<a class="ch-btn ch-btn--ghost ch-page-toolbar__csv" href="' . e($csvUrl) . '">'
            . e(__t('CSV-Export', 'CSV export')) . '</a>';
    }
    return $html . '</div>';
}

/** (5) Feedback layer: toast stack from rows + error/success shorthands. */
function ch_page_feedback(array $toasts = [], string $error = '', string $success = ''): string
{
    $items = $toasts;
    if ($error !== '') {
        $items[] = ['type' => 'error', 'text' => $error];
    }
    if ($success !== '') {
        $items[] = ['type' => 'success', 'text' => $success];
    }
    return ch_toast_stack($items);
}
