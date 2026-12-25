<?php

/**
 * Rev. 81: small helpers for the Kinoplan page (controllers/admin_schedule.php).
 * Extracted to keep that controller under the 350-line guardrail.
 */

declare(strict_types=1);

/**
 * Whitelisted sort state for the Kinoplan list (GET sort/dir — same pattern as
 * Management → Buchungen/Rechnungswesen). Raw input never reaches the SQL string.
 *
 * @return array{by: string, dir: string, order: string}
 */
function schedule_sortierung(): array
{
    $spalten = [
        'datum'   => 'a.date',
        'uhrzeit' => 'a.screening_time',
        'saal'    => 's.name',
        'film'    => 'f.title',
        'special' => "COALESCE(sp.name, '')",
    ];
    $by = (string)($_GET['sort'] ?? 'datum');
    if (!isset($spalten[$by])) {
        $by = 'datum';
    }
    $dir = strtolower((string)($_GET['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
    $order = $spalten[$by] . ' ' . $dir;
    if ($by !== 'datum') {
        $order .= ', a.date, a.screening_time';   // stable secondary order
    }
    return ['by' => $by, 'dir' => $dir, 'order' => $order];
}

/**
 * Multi-hall badges — films running in more than one hall (alphabetical by title).
 *
 * @return list<array{titel: string, saele: list<string>}>
 */
function schedule_mehrsaal_badges(array $plan): array
{
    $map = [];
    foreach ($plan as $pZeile) {
        $t = (string)($pZeile['title'] ?? '');
        $s = (string)($pZeile['SaalName'] ?? '');
        if ($t !== '' && $s !== '') {
            $map[$t][$s] = true;
        }
    }
    $badges = [];
    foreach ($map as $t => $saeleSet) {
        if (count($saeleSet) > 1) {
            $badges[] = ['titel' => (string)$t, 'saele' => array_keys($saeleSet)];
        }
    }
    usort(
        $badges,
        static fn (array $a, array $b): int => strcmp((string)$a['titel'], (string)$b['titel'])
    );
    return $badges;
}
