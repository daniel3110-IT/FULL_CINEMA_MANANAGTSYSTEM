<?php

/** ch-form kit (Phase II S1-008, F-056): labels top, required marker, inline errors. */

declare(strict_types=1);

/** Open a standardized form; POST forms include the CSRF hidden field. */
function ch_form_open(string $action, string $method = 'post', array $attrs = []): string
{
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . e((string)$k) . '="' . e((string)$v) . '"';
    }
    $html = '<form class="ch-form" method="' . e($method) . '" action="' . e($action) . '"'
        . $extra . '>';
    if (strtolower($method) === 'post') {
        $html .= '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
    return $html;
}

/** Label + control + inline error wrapper. */
function ch_form_field(string $label, string $controlHtml, string $error = '', bool $required = false): string
{
    $req = $required ? ' <span class="ch-form__req" aria-hidden="true">*</span>' : '';
    $err = $error !== '' ? '<p class="ch-form__error" role="alert">' . e($error) . '</p>' : '';
    return '<div class="ch-form__field"><label class="ch-form__label">' . e($label) . $req
        . '</label>' . $controlHtml . $err . '</div>';
}

/** Close the form. */
function ch_form_close(): string
{
    return '</form>';
}
