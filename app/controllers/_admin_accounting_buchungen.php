<?php

/**
 * Partial: admin_accounting – unified-bookings filter, summary and sort
 * (sets $alleBuchungenAnzeige + $buchungenSummen). Included in the same
 * scope by controllers/admin_accounting.php. Phase II S3-005 split.
 */

declare(strict_types=1);
// Rev. 72 (Slice 6): apply the multi-criteria booking filter + compute summary.
$alleBuchungenAnzeige = $alleBuchungen;
if ($buchungenFilterAktiv) {
    $alleBuchungenAnzeige = array_values(array_filter(
        $alleBuchungen,
        static function (array $b) use ($bq, $bQuelle, $bZahlart, $bVon, $bBis, $bMin, $bMax): bool {
            if ($bQuelle !== '' && (string)$b['quelle'] !== $bQuelle) {
                return false;
            }
            if ($bZahlart !== '' && (string)$b['zahlungsart'] !== $bZahlart) {
                return false;
            }
            if ($bVon !== '' && substr((string)$b['zeit'], 0, 10) < $bVon) {
                return false;
            }
            if ($bBis !== '' && substr((string)$b['zeit'], 0, 10) > $bBis) {
                return false;
            }
            if ($bMin !== null && (float)$b['betrag'] < $bMin) {
                return false;
            }
            if ($bMax !== null && (float)$b['betrag'] > $bMax) {
                return false;
            }
            if ($bq !== '') {
                $heu = mb_strtolower(
                    (string)$b['buchung'] . ' ' . (string)$b['kunde'] . ' '
                    . (string)$b['typ'] . ' ' . (string)$b['zahlungsart']
                );
                if (!str_contains($heu, mb_strtolower($bq))) {
                    return false;
                }
            }
            return true;
        }
    ));
}
$buchungenSummen = [
    'anzahl' => count($alleBuchungenAnzeige), 'summe' => 0.0, 'schnitt' => 0.0,
    'web_guest' => 0.0, 'web_member' => 0.0, 'pos' => 0.0,
];
foreach ($alleBuchungenAnzeige as $b) {
    $buchungenSummen['summe'] = round($buchungenSummen['summe'] + (float)$b['betrag'], 2);
    $quelleSchluessel = (string)$b['quelle'];
    if (isset($buchungenSummen[$quelleSchluessel])) {
        $buchungenSummen[$quelleSchluessel] = round(
            $buchungenSummen[$quelleSchluessel] + (float)$b['betrag'],
            2
        );
    }
}
$buchungenSummen['schnitt'] = $buchungenSummen['anzahl'] > 0
    ? round($buchungenSummen['summe'] / $buchungenSummen['anzahl'], 2)
    : 0.0;

// Rev. 80: apply the selected sort order to the unified bookings list.
usort($alleBuchungenAnzeige, static function (array $a, array $b) use ($sortBy, $sortDir): int {
    switch ($sortBy) {
        case 'betrag':
            $cmp = ((float)$a['betrag']) <=> ((float)$b['betrag']);
            break;
        case 'status':
            $cmp = strcmp((string)$a['status'], (string)$b['status']);
            break;
        case 'zahlungsart':
            $cmp = strcmp((string)$a['zahlungsart'], (string)$b['zahlungsart']);
            break;
        case 'quelle':
            $cmp = strcmp((string)$a['quelle'], (string)$b['quelle']);
            break;
        default: // datum
            $cmp = strcmp((string)$a['zeit'], (string)$b['zeit']);
    }
    return $sortDir === 'ASC' ? $cmp : -$cmp;
});
