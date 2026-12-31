<?php

/** ch-toast kit (Phase II S1-008): aria-live polite toasts, stacking <= 3, icon+text. */

declare(strict_types=1);

/** Render one toast (type: success|info|error). Errors announce assertively. */
function ch_toast(string $typ, string $text): string
{
    $typ = in_array($typ, ['success', 'info', 'error'], true) ? $typ : 'info';
    $icon = $typ === 'success' ? 'check' : ($typ === 'error' ? 'alert' : 'info');
    $live = $typ === 'error' ? 'assertive' : 'polite';
    return '<div class="ch-toast ch-toast--' . $typ . '" role="status" aria-live="' . $live . '">'
        . icon($icon) . ' <span class="ch-toast__text">' . e($text) . '</span></div>';
}

/** Toast stack container (max 3 visible). Input: list of ['type'=>…, 'text'=>…]. */
function ch_toast_stack(array $toasts): string
{
    if ($toasts === []) {
        return '';
    }
    $html = '<div class="ch-toast-stack" aria-live="polite">';
    foreach (array_slice($toasts, 0, 3) as $t) {
        $html .= ch_toast((string)($t['type'] ?? 'info'), (string)($t['text'] ?? ''));
    }
    return $html . '</div>';
}
