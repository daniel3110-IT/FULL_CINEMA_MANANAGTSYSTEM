<?php

/**
 * Rev. 84 (S4a): payroll surcharge, tip-pool and cost-center rules.
 *
 * PURE helper functions (no DB writes, no session access except konfiguration()
 * for rate defaults) so the accounting logic is unit-testable and reusable by
 * the web export and the payroll CLI.
 */

declare(strict_types=1);

/** Surcharge percentages from config (integers, percent). */
function payroll_surcharge_rates(): array
{
    return [
        'night'   => max(0, (int)konfiguration('payroll_surcharge_night', '25')),
        'weekend' => max(0, (int)konfiguration('payroll_surcharge_weekend', '25')),
        'holiday' => max(0, (int)konfiguration('payroll_surcharge_holiday', '100')),
    ];
}

/**
 * Split a work interval into regular/night/weekend/holiday segments (seconds).
 * Priority: holiday > weekend (Sat/Sun) > night (23:00–06:00) > regular.
 *
 * @param list<string> $holidays Y-m-d dates
 * @return array{total:int,regular:int,night:int,weekend:int,holiday:int}
 */
function payroll_surcharge_split(int $startTs, int $endTs, array $holidays = []): array
{
    $result = ['total' => 0, 'regular' => 0, 'night' => 0, 'weekend' => 0, 'holiday' => 0];
    if ($endTs <= $startTs) {
        return $result;
    }
    $holSet = [];
    foreach ($holidays as $h) {
        $holSet[substr((string)$h, 0, 10)] = true;
    }
    $t = $startTs;
    while ($t < $endTs) {
        $tag = date('Y-m-d', $t);
        $std = (int)date('G', $t);
        $grenzen = [$endTs, strtotime($tag . ' +1 day')];
        foreach ([strtotime($tag . ' 06:00:00'), strtotime($tag . ' 23:00:00')] as $g) {
            if ($g !== false && $g > $t) {
                $grenzen[] = $g;
            }
        }
        $segEnd = min($grenzen);
        $seg = max(0, $segEnd - $t);
        $wochentag = (int)date('N', $t);   // 1 = Monday … 7 = Sunday
        if (isset($holSet[$tag])) {
            $result['holiday'] += $seg;
        } elseif ($wochentag >= 6) {
            $result['weekend'] += $seg;
        } elseif ($std >= 23 || $std < 6) {
            $result['night'] += $seg;
        } else {
            $result['regular'] += $seg;
        }
        $result['total'] += $seg;
        $t = $segEnd;
    }
    return $result;
}

/** Surcharge amount (EUR) for a split at the given hourly base rate. */
function payroll_surcharge_amount(array $split, float $hourlyRate, array $rates): float
{
    $zuschlag = 0.0;
    foreach (['night', 'weekend', 'holiday'] as $art) {
        $stunden = ((int)($split[$art] ?? 0)) / 3600;
        $zuschlag += $stunden * max(0.0, $hourlyRate) * ((int)($rates[$art] ?? 0)) / 100;
    }
    return round($zuschlag, 2);
}

/**
 * Distribute a tip pool proportionally by net seconds (largest-remainder cents).
 *
 * @param array<int|string,int> $netSecondsByUser userId => net seconds
 * @return array<int|string,float> userId => EUR amount
 */
function payroll_tip_split(float $pool, array $netSecondsByUser): array
{
    $gesamt = 0;
    foreach ($netSecondsByUser as $sek) {
        $gesamt += max(0, (int)$sek);
    }
    if ($pool <= 0 || $gesamt <= 0) {
        return [];
    }
    $verteilt = [];
    $reste = [];
    $vergeben = 0.0;
    foreach ($netSecondsByUser as $userId => $sek) {
        $anteil = $pool * (max(0, (int)$sek) / $gesamt);
        $cent = floor($anteil * 100) / 100;
        $verteilt[$userId] = $cent;
        $reste[$userId] = $anteil - $cent;
        $vergeben += $cent;
    }
    $uebrig = (int)round(($pool - $vergeben) * 100);
    arsort($reste);
    foreach (array_keys($reste) as $userId) {
        if ($uebrig <= 0) {
            break;
        }
        $verteilt[$userId] = round($verteilt[$userId] + 0.01, 2);
        $uebrig--;
    }
    return $verteilt;
}

/**
 * Sum net seconds per cost center (kino|gastronomie|bar; unknown/NULL → kino).
 *
 * @param list<array<string,mixed>> $entries rows with NettoSekunden + CostCenter
 * @return array{kino:int,gastronomie:int,bar:int}
 */
function payroll_cost_center_totals(array $entries): array
{
    $summen = ['kino' => 0, 'gastronomie' => 0, 'bar' => 0];
    foreach ($entries as $ze) {
        $cc = (string)($ze['cost_center'] ?? '');
        if (!isset($summen[$cc])) {
            $cc = 'kino';
        }
        $summen[$cc] += max(0, (int)($ze['NettoSekunden'] ?? 0));
    }
    return $summen;
}

/** Load the public holiday dates (Y-m-d list); [] when the table is missing. */
function payroll_holiday_dates(): array
{
    try {
        return pdo()->query('SELECT holiday_date FROM holidays ORDER BY holiday_date')
            ->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable) {
        return [];
    }
}
