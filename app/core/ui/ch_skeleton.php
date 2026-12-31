<?php

/** ch-skeleton kit (Phase II S1-008): shimmer placeholders, no layout shift. */

declare(strict_types=1);

/** Skeleton block(s): type text|title|card|row (fixed min-height per type). */
function ch_skeleton(string $typ = 'text', int $count = 1): string
{
    $typ = in_array($typ, ['text', 'title', 'card', 'row'], true) ? $typ : 'text';
    $out = '';
    for ($i = 0; $i < max(1, $count); $i++) {
        $out .= '<div class="ch-skeleton ch-skeleton--' . $typ . '" aria-hidden="true"></div>';
    }
    return $out;
}
