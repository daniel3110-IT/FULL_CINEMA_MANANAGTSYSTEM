<?php

/**
 * Rev. 69 (Slice 1): POS snack cart helpers — sanitising + server-side pricing.
 *
 * Server-side truth: quantities are clamped here, prices come exclusively from
 * the Snack catalogue via snack_bestellung_pruefen() (includes/snacks.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/snacks.php';

/**
 * Sanitise a posted/remembered snack cart map: Snack-ID => quantity (1..SNACK_MAX_MENGE).
 *
 * @param mixed $roh
 * @return array<int,int>
 */
function pos_snacks_bereinigen($roh): array
{
    if (!is_array($roh)) {
        return [];
    }
    $sauber = [];
    foreach ($roh as $id => $menge) {
        $id = (int)$id;
        $menge = (int)$menge;
        if ($id < 1 || $menge < 1) {
            continue;
        }
        $sauber[$id] = min($menge, SNACK_MAX_MENGE);
    }
    return $sauber;
}

/**
 * Server-side snack validation + totals for the POS cart.
 *
 * @param array<int,int> $mengen Snack-ID => quantity
 * @return array{positionen: list<array<string,mixed>>, summe: float, fehler: list<string>}
 */
function pos_snacks_positionen(array $mengen): array
{
    $res = snack_bestellung_pruefen($mengen, false);
    return [
        'positionen' => $res['positionen'],
        'summe' => (float)$res['summe'],
        'fehler' => $res['fehler'],
    ];
}
