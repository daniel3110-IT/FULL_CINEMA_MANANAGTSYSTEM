<?php

/** ch-modal kit (Phase II S1-008): focus trap, ESC close, aria-modal, bottom-sheet <=640px. */

declare(strict_types=1);

/** Open a modal dialog shell. */
function ch_modal_open(string $id, string $titel): string
{
    return '<div class="ch-modal" id="' . e($id) . '" role="dialog" aria-modal="true"'
        . ' aria-labelledby="' . e($id) . '-title">'
        . '<div class="ch-modal__backdrop" data-modal-close></div>'
        . '<div class="ch-modal__panel" tabindex="-1">'
        . '<h2 class="ch-modal__title" id="' . e($id) . '-title">' . e($titel) . '</h2>'
        . '<button class="ch-modal__close" type="button" data-modal-close aria-label="'
        . e(__t('Schließen', 'Close')) . '">×</button>';
}

/** Open the modal body wrapper. */
function ch_modal_body_open(): string
{
    return '<div class="ch-modal__body">';
}

/** Close the modal body wrapper. */
function ch_modal_body_close(): string
{
    return '</div>';
}

/** Close the modal shell. */
function ch_modal_close(): string
{
    return '</div></div>';
}
