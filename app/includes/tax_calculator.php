<?php

/**
 * Single source of truth for the gross→net/VAT split (Rev. 84 fix).
 *
 * Country-aware VAT slot: the active rate comes from the Konfiguration key
 * `ust_satz_prozent` (never hard-coded). The legacy helper
 * umsatzsteuer_aufteilen() in numbers.php is a thin delegating wrapper.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Gross→net/VAT split per configured VAT rate (default 19 %). */
function ust_aufschluesselung(float $brutto): array
{
    $satz = max(0.0, (float)konfiguration('ust_satz_prozent', '19')) / 100.0;
    if ($satz <= 0.0) {
        return ['netto' => round($brutto, 2), 'ust' => 0.0, 'brutto' => round($brutto, 2)];
    }
    $netto = round($brutto / (1.0 + $satz), 2);
    $ust   = round($brutto - $netto, 2);
    return ['netto' => $netto, 'ust' => $ust, 'brutto' => round($brutto, 2)];
}
