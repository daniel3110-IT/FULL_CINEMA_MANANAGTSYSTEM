<?php

/**
 * Rev. 66 (Slice 5): centralized seating legend — single source of truth for
 * the seat legend across ALL halls (Saalplan + booking seat picker).
 *
 * Replaces the former per-hall legend blocks that were embedded in every
 * generated hall SVG (tools/generate_halls.php). Renders dynamically:
 *   - the seat categories (Sitzklasse) actually present,
 *   - optionally the booking status entries (belegt / gesperrt),
 *   - optionally the couple-seat entry incl. surcharge.
 */

declare(strict_types=1);

require_once __DIR__ . '/media_paths.php';

/**
 * Build the centralized legend markup.
 *
 * @param list<array{Name:string,Farbe:string,Preis?:float}> $klassen
 *        Seat classes in display order (Preis optional → shown when present).
 * @param float|null $paarZuschlag Couple-seat surcharge; null hides the entry.
 * @param bool       $mitStatus    Show "belegt"/"gesperrt" entries (booking only).
 */
function sitz_legende_rendern(array $klassen, ?float $paarZuschlag = null, bool $mitStatus = false): string
{
    $html = '<div class="ch-stack-inline ch-mb sitz-legende" role="list" aria-label="'
        . e(__t('Sitzplatz-Legende', 'Seat legend')) . '">';
    foreach ($klassen as $k) {
        $html .= '<span class="sitz-legende-eintrag" role="listitem">'
            . '<span class="sitz-legende-farbe" style="--sitz-farbe: ' . e((string)$k['color_hex']) . '"></span>'
            . e((string)$k['name']);
        if (array_key_exists('price', $k)) {
            $html .= ' — ' . number_format((float)$k['price'], 2, ',', '.') . '&nbsp;&euro;';
        }
        $html .= '</span>';
    }
    if ($mitStatus) {
        // Rev. 99: generated seat-state icons when present, CSS swatch otherwise.
        $occupiedIcon = cinema_asset_url('assets/img/cinema_assets/icons/seats/seat-occupied.svg');
        $heldIcon = cinema_asset_url('assets/img/cinema_assets/icons/seats/seat-held.svg');
        $html .= '<span class="sitz-legende-eintrag" role="listitem">'
            . ($occupiedIcon !== null
                ? '<img class="sitz-legende-icon" src="' . e($occupiedIcon) . '" alt="" aria-hidden="true">'
                : '<span class="sitz-legende-farbe sitz-legende-belegt"></span>')
            . ' ' . e(__t('belegt', 'occupied')) . '</span>';
        $html .= '<span class="sitz-legende-eintrag" role="listitem">'
            . ($heldIcon !== null
                ? '<img class="sitz-legende-icon" src="' . e($heldIcon) . '" alt="" aria-hidden="true">'
                : '<span class="sitz-legende-farbe" style="--sitz-farbe: rgba(245,158,11,0.9);'
                    . ' background: rgba(245,158,11,0.25);"></span>')
            . ' ' . e(__t('vorübergehend reserviert', 'temporarily held')) . '</span>';
    }
    if ($paarZuschlag !== null) {
        $html .= '<span class="sitz-legende-eintrag" role="listitem">'
            . '<span class="sitz-legende-farbe" style="--sitz-farbe: #e50914"></span> '
            . e(__t('Pärchensitz', 'Couple seat'))
            . ($paarZuschlag > 0
                ? ' +' . number_format($paarZuschlag, 2, ',', '.') . '&nbsp;&euro; '
                    . e(__t('Zuschlag', 'surcharge'))
                : '')
            . '</span>';
    }
    $html .= '</div>';
    return $html;
}
