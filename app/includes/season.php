<?php

/**
 * Seasonal badges for Special screenings (Rev. 25, client request).
 *
 * Liefert kleine, IM CODE erzeugte Inline-SVG-Icons (Konvention: keine externen
 * files/CDNs) for the seasons weihnachten/ostern/herbst/halloween as well as
 * Zielgruppen-Badges (kinder/familie/erwachsene). Nutzung:
 *   <?= saison_badge((string)$special['season'], (string)$special['target_group']) ?>
 */

declare(strict_types=1);

const SAISON_LABELS = [
    'weihnachten' => 'Weihnachten',
    'ostern'      => 'Ostern',
    'herbst'      => 'Herbst',
    'halloween'   => 'Halloween',
    'other'       => 'Sonderanlass',
];

const ZIELGRUPPEN_LABELS = [
    'alle'        => 'Für alle',
    'kinder'      => 'Kinderprogramm',
    'familie'     => 'Familie',
    'erwachsene'  => 'Erwachsene',
];

/** Kleines SVG-Icon je Saison (12×12 ViewBox, currentcolor-artige Festfarben). */
function saison_svg(string $saison): string
{
    return match ($saison) {
        'weihnachten' => '<svg class="ch-saison-svg" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true">'
            . '<path d="M12 2 L7 9 H10 L5 16 H10 L6 21 H18 L14 16 H19 L14 9 H17 Z" fill="#1e7d32"/>'
            . '<rect x="11" y="20" width="2" height="3" fill="#7a4a1f"/></svg>',
        'ostern' => '<svg class="ch-saison-svg" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true">'
            . '<ellipse cx="12" cy="13" rx="7" ry="9" fill="#f6c6d0"/>'
            . '<path d="M6 12 q6 4 12 0 M6.5 16 q5.5 4 11 0" stroke="#e57387" stroke-width="1.4" fill="none"/></svg>',
        'herbst' => '<svg class="ch-saison-svg" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true">'
            . '<path d="M12 3 C7 8 5 13 6 19 C12 18 17 13 18 6 C16 5 14 4 12 3 Z" fill="#d2691e"/>'
            . '<path d="M6 19 L14 9" stroke="#8b4513" stroke-width="1.2"/></svg>',
        'halloween' => '<svg class="ch-saison-svg" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true">'
            . '<ellipse cx="12" cy="13" rx="9" ry="8" fill="#e8762c"/>'
            . '<path d="M9 11 l1.6 2 -1.6 2 M15 11 l-1.6 2 1.6 2 M8 17 q4 3 8 0" stroke="#3b1d0d" stroke-width="1.3" fill="none"/>'
            . '<rect x="11" y="3" width="2" height="3" fill="#4b7f2d"/></svg>',
        default => '<svg class="ch-saison-svg" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true">'
            . '<circle cx="12" cy="12" r="8" fill="#f2b705"/><circle cx="12" cy="12" r="3.4" fill="#fff8e1"/></svg>',
    };
}

/** Combo of season icon + target-group badge (empty string when nothing is set). */
function saison_badge(?string $saison, ?string $zielgruppe): string
{
    $saison   = (string)($saison ?? '');
    $ziel     = (string)($zielgruppe ?? 'alle');
    $out = '';
    if ($saison !== '' && isset(SAISON_LABELS[$saison])) {
        $label = SAISON_LABELS[$saison];
        $out .= '<span class="ch-badge ch-badge--ok" title="' . htmlspecialchars($label, ENT_QUOTES) . '">'
            . saison_svg($saison) . ' ' . htmlspecialchars($label) . '</span> ';
    }
    if ($ziel !== '' && $ziel !== 'alle' && isset(ZIELGRUPPEN_LABELS[$ziel])) {
        $out .= '<span class="ch-badge" title="' . htmlspecialchars(ZIELGRUPPEN_LABELS[$ziel], ENT_QUOTES) . '">'
            . htmlspecialchars(ZIELGRUPPEN_LABELS[$ziel]) . '</span>';
    }
    return $out;
}
