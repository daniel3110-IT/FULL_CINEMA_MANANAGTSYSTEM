<?php

/**
 * Rev. 68 (Slice 1): POS tariff helpers — per-seat tariff switching.
 * Adult (100 %), Child (70 %), Reduced (80 %), Voucher (€0).
 * Server-side truth: the browser never decides prices.
 */

declare(strict_types=1);

/**
 * Allowed tariffs: key => [German label, factor].
 * @return array<string, array{label: string, faktor: float}>
 */
function pos_tarife(): array
{
    return [
        'erwachsen'  => ['label' => 'Erwachsen', 'faktor' => 1.00],
        'kind'       => ['label' => 'Kind',      'faktor' => 0.70],
        'ermaessigt' => ['label' => 'Ermäßigt',  'faktor' => 0.79],
        'gutschein'  => ['label' => 'Gutschein', 'faktor' => 0.00],
    ];
}

/** Apply a tariff factor to a dynamically computed seat price (server-side). */
function pos_tarif_preis(float $basisPreis, string $tarif): float
{
    $liste = pos_tarife();
    $faktor = isset($liste[$tarif]) ? $liste[$tarif]['faktor'] : 1.0;
    return round(max(0.0, $basisPreis * $faktor), 2);
}

/** Label of one tariff key (safe fallback = Erwachsen label). */
function pos_tarif_label(string $tarif): string
{
    $liste = pos_tarife();
    return isset($liste[$tarif]) ? $liste[$tarif]['label'] : $liste['erwachsen']['label'];
}

/**
 * Sanitise a posted/remembered "R-S" => tariff map.
 * @param mixed $roh
 * @return array<string,string>
 */
function pos_tarife_bereinigen($roh): array
{
    if (!is_array($roh)) {
        return [];
    }
    $erlaubt = array_keys(pos_tarife());
    $sauber = [];
    foreach ($roh as $sitzKey => $tarif) {
        if (
            preg_match('/^\d{1,3}-\d{1,3}$/', (string)$sitzKey)
            && in_array((string)$tarif, $erlaubt, true)
        ) {
            $sauber[(string)$sitzKey] = (string)$tarif;
        }
    }
    return $sauber;
}
