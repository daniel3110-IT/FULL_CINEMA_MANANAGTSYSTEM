<?php

/**
 * Shared statistics helpers (Rev. 48.9).
 *
 * Extracted from controllers/admin_statistics.php so that both the
 * Admin-Interface statistics page (mgmt only) and the Management-Interface
 * dashboard sections ("Kennzahlen (Live)", "Statistiken") use the same SQL
 * and inline-SVG code – no duplicate code paths.
 *
 * No role gate in here: the calling controller enforces access
 * (admin_statistics.php: requireRolle('mgmt'); management.php: requireRolle('mitarbeiter')).
 *
 * Project rule: charts are plain inline SVG (no external libraries/CDNs).
 */

declare(strict_types=1);

require_once __DIR__ . '/../core/ui/ch_skeleton.php';   // Phase II S2-006 skeleton kit

/** Single value from a COUNT query. */
function stat_zahl(string $sql, string $spalte = 'n'): int
{
    $zeile = pdo()->query($sql)->fetch(PDO::FETCH_ASSOC);
    return (int)($zeile[$spalte] ?? 0);
}

/** Formatierung Euro (deutsch). */
function stat_euro(float $wert): string
{
    return number_format($wert, 2, ',', '.') . ' €';
}

/** Sum value from a SUM query. */
function stat_summe(string $sql): float
{
    $zeile = pdo()->query($sql)->fetch(PDO::FETCH_ASSOC);
    return (float)($zeile['s'] ?? 0);
}

/**
 * Revenue + bookings of the last $tage days as full axis (including empty days).
 *
 * @return array<string,array{b:int,u:float}>
 */
function stat_umsatz_verlauf(int $tage = 14): array
{
    $tage = max(1, min(90, $tage));
    $umsatzRoh = [];
    $rez = pdo()->query(
        "SELECT DATE(updated_at) AS Tag, COUNT(*) AS Buchungen,
                COALESCE(SUM(CASE WHEN status <> 'storniert' THEN total_price ELSE 0 END), 0) AS Umsatz
         FROM reservations
         WHERE updated_at >= NOW() - INTERVAL $tage DAY
         GROUP BY DATE(updated_at)"
    );
    while ($zeile = $rez->fetch(PDO::FETCH_ASSOC)) {
        $umsatzRoh[(string)$zeile['Tag']] = ['b' => (int)$zeile['Buchungen'], 'u' => (float)$zeile['Umsatz']];
    }
    $umsatzAchs = [];
    for ($i = $tage - 1; $i >= 0; $i--) {
        $tag = date('Y-m-d', strtotime("-$i day"));
        $umsatzAchs[$tag] = $umsatzRoh[$tag] ?? ['b' => 0, 'u' => 0.0];
    }
    return $umsatzAchs;
}

/**
 * Top films by bookings (not cancelled).
 *
 * @return list<array{Titel:string,n:int}>
 */
function stat_top_filme(int $limit = 5): array
{
    $limit = max(1, min(20, $limit));
    return pdo()->query(
        "SELECT f.title, COUNT(*) AS n
         FROM reservations r
         JOIN screenings a ON a.screening_id = r.screening_id
         JOIN films f ON f.film_id = a.film_id
         WHERE r.status <> 'storniert'
         GROUP BY f.film_id, f.title
         ORDER BY n DESC, f.title
         LIMIT $limit"
    )->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Horizontalbalken-Diagramm als Inline-SVG (ohne externe Libraries).
 * @param list<array{label:string, wert:float}> $daten
 */
function stat_svg_balken(array $daten, string $farbe = '#e50914'): string
{
    if ($daten === []) {
        return '<p class="ch-text-muted">Keine Daten vorhanden.</p>';
    }
    $max = max(array_map(static fn (array $d): float => (float)$d['wert'], $daten));
    if ($max <= 0) {
        $max = 1.0;
    }
    // Rev. 21 (R3): bigger/more dynamic – taller rows, thicker bars, larger
    // fonts and hover <title> on EVERY bar (value + label as tooltip).
    $zeilenH = 46;
    $hoehe = count($daten) * $zeilenH + 10;
    $svg = '<svg viewBox="0 0 700 ' . $hoehe . '" role="img" style="width:100%;height:auto">';
    $y = 8;
    foreach ($daten as $d) {
        $wert = (float)$d['wert'];
        $breite = max(6, $wert / $max * 400);
        $wertText = number_format($wert, $wert == (int)$wert ? 0 : 2, ',', '.');
        $svg .= '<text x="0" y="' . ($y + 22) . '" font-size="16" fill="currentColor">'
              . htmlspecialchars(mb_substr((string)$d['label'], 0, 26), ENT_QUOTES) . '</text>';
        $svg .= '<rect x="250" y="' . $y . '" width="' . round($breite, 1) . '" height="30" rx="5" fill="' . $farbe . '"><title>'
              . htmlspecialchars((string)$d['label'] . ': ' . $wertText, ENT_QUOTES) . '</title></rect>';
        $svg .= '<text x="' . round(256 + $breite, 1) . '" y="' . ($y + 21) . '" font-size="14" fill="currentColor">'
              . htmlspecialchars($wertText, ENT_QUOTES) . '</text>';
        $y += $zeilenH;
    }
    return $svg . '</svg>';
}

/**
 * Vertikales Balken-Diagramm (Umsatzverlauf, 14 Tage).
 * @param array<string,array{b:int,u:float}> $aksenDaten
 */
function stat_svg_verlauf(array $aksenDaten): string
{
    // Rev. 21 (R3): bigger – taller area, thicker bars, readable label.
    $max = max(array_map(static fn (array $d): float => $d['u'], $aksenDaten)) ?: 1.0;
    $n = max(1, count($aksenDaten));
    $breite = 700;
    $slot = $breite / $n;
    $svg = '<svg viewBox="0 0 ' . $breite . ' 260" role="img" style="width:100%;height:auto">';
    $i = 0;
    foreach ($aksenDaten as $tag => $d) {
        $h = $d['u'] / $max * 190;
        $x = $i * $slot + $slot * 0.15;
        $y = 210 - $h;
        $titel = date('d.m.', strtotime($tag)) . ': ' . number_format($d['u'], 2, ',', '.')
               . ' € / ' . $d['b'] . ' Buchungen';
        $svg .= '<rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($slot * 0.72, 1)
              . '" height="' . round(max(3, $h), 1) . '" rx="4" fill="#e50914"><title>'
              . htmlspecialchars($titel, ENT_QUOTES) . '</title></rect>';
        if ($i % 2 === 0) {
            $svg .= '<text x="' . round($x, 1) . '" y="234" font-size="13" fill="currentColor">'
                  . htmlspecialchars(date('d.m.', strtotime($tag))) . '</text>';
        }
        $i++;
    }
    $svg .= '<line x1="0" y1="210" x2="' . $breite . '" y2="210" stroke="currentColor" stroke-opacity="0.3"/>';
    return $svg . '</svg>';
}

/**
 * Phase II S2-006: chart body with a per-chart skeleton placeholder while the
 * dataset is still empty; otherwise the renderer returns the inline SVG.
 *
 * @param array<int|string,mixed> $daten
 * @param callable(array<int|string,mixed>): string $render
 */
function stat_chart_body(array $daten, callable $render): string
{
    if ($daten === []) {
        return '<div class="ch-stat-chart__leer" aria-busy="true">'
            . ch_skeleton('card', 2) . '</div>'
            . '<p class="ch-text-muted"><small>'
            . e(__t('Keine Daten vorhanden.', 'No data available.'))
            . '</small></p>';
    }
    return $render($daten);
}
