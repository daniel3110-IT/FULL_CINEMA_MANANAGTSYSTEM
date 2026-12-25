<?php

/**
 * SVG hall-plan generator (Rev. 6/20, section 2 of Erweiterung_neuerung.md).
 * Rev. 20: korrekte Typ-Labels (IMAX-Saal/Luxus-Lounge) + 2D+3D-Kennzeichnung.
 *
 * Replaces the previous PNG hall plans: generates for EACH HALL a clean
 * generated SVG file to assets/img/cinema_assets/halls/hall_<ID>.svg.
 *
 * Aufruf (CLI):  php tools/generate_halls.php
 *
 * The generator reads Saal/Platz/Sitzklasse/Konfiguration DIRECTLY from the DB –
 * the plan is thus always consistent with booking flow and capacity:
 *   - normale Sitze: abgerundete Quadrate in Sitzklassen-Farbe + Sitznummer
 *   - couple seats: highlighted as a double seat (connected squares + heart)
 *   - row labels, screen, legend, capacity note in the header
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php tools/generate_halls.php\n");
}

require __DIR__ . '/../db.php';

// ---------------------------------------------------------------------------
// Data from the DB
// ---------------------------------------------------------------------------
$saele = pdo()->query(
    'SELECT hall_id, name, type, formats FROM halls ORDER BY hall_id'
)->fetchAll(PDO::FETCH_ASSOC);

$klasseFarben = [];
$res = pdo()->query('SELECT seat_class_id, name, color_hex FROM seat_classes')->fetchAll(PDO::FETCH_ASSOC);
foreach ($res as $k) {
    $klasseFarben[(int)$k['seat_class_id']] = ['name' => (string)$k['name'], 'farbe' => (string)$k['color_hex']];
}

$paarZuschlag = 0.0;
$res = pdo()->query("SELECT value FROM configurations WHERE key_name = 'paar_zuschlag'")->fetch(PDO::FETCH_ASSOC);
$paarZuschlag = (float)($res['value'] ?? 0);

// ---------------------------------------------------------------------------
// Layout-Konstanten (alle SVGs gleiches Raster)
// ---------------------------------------------------------------------------
$SITZ = 34;          // Kantenlänge eines Sitz-Quadrats (px)
$LUECKE = 8;         # Abstand zwischen Sitzen
$RAND = 34;          # Außenrand
$REIHEN_ABSTAND = 12;
$KOPF = 74;          # Titelbereich
// Rev. 66 (Slice 5): the per-hall legend block was removed — the ONE
// centralized legend is rendered by the Saalplan page (includes/seating_legend.php).
$LEGENDE = 24;       # nur kleiner Fußabstand (keine eingebettete Legende mehr)

/** Hex → SVG text (for titles/colours) */
function esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Hall type → plain text (Rev. 20: imax/lounge previously fell back to "small hall"). */
function typ_text(string $typ): string
{
    return match ($typ) {
        'gross'  => 'großer Saal',
        'imax'   => 'IMAX-Saal',
        'lounge' => 'Luxus-Lounge',
        'club'   => 'Member Club',
        default  => 'kleiner Saal',
    };
}

$erzeugt = 0;
foreach ($saele as $saal) {
    $idSaal = (int)$saal['hall_id'];

    // Sitze dieses Saals holen
    $stmt = pdo()->prepare(
        'SELECT seat_row, seat_column, seat_class_id, seat_type, pair_group FROM seats
         WHERE hall_id = ? ORDER BY seat_row, seat_column'
    );
    $stmt->execute([$idSaal]);
    $sitze = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$sitze) {
        fwrite(STDERR, "Saal $idSaal hat keine Sitze – übersprungen.\n");
        continue;
    }

    $maxReihe = 0;
    $maxSpalte = 0;
    foreach ($sitze as $s) {
        $maxReihe = max($maxReihe, (int)$s['seat_row']);
        $maxSpalte = max($maxSpalte, (int)$s['seat_column']);
    }

    $spaltenBreite = $maxSpalte * $SITZ + ($maxSpalte - 1) * $LUECKE;
    $reihenBreite = $maxReihe * $SITZ + ($maxReihe - 1) * $REIHEN_ABSTAND;

    $breite = $RAND * 2 + $spaltenBreite + 40;   // +40 für Reihen-Labels links
    $hoehe = $KOPF + $reihenBreite + $RAND + $LEGENDE;

    $svg = [];
    $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $breite . ' ' . $hoehe . '" role="img" aria-label="Sitzplan ' . esc($saal['name']) . '">';
    $svg[] = '<title>' . esc($saal['name']) . ' – Sitzplan (' . count($sitze) . ' Plätze)</title>';

    // Background (transparent; fits the dark page)
    $svg[] = '<rect width="100%" height="100%" fill="none"/>';

    // Header: title + capacity
    $paarAnzahl = 0;
    foreach ($sitze as $s) {
        $paarAnzahl += ((string)$s['seat_type'] === 'paar') ? 1 : 0;
    }
    $svg[] = '<text x="' . ($breite / 2) . '" y="30" text-anchor="middle" fill="#f2f2f5" font-family="system-ui,sans-serif" font-size="20" font-weight="700">' . esc($saal['name']) . '</text>';
    $paarText = ((int)($paarAnzahl / 2) === 1) ? '1 Pärchensitz' : (int)($paarAnzahl / 2) . ' Pärchensitze';
    $formateText = ((string)($saal['formats'] ?? '2D') === '2D+3D') ? ' · 2D + 3D' : '';
    $svg[] = '<text x="' . ($breite / 2) . '" y="52" text-anchor="middle" fill="#a5a5b0" font-family="system-ui,sans-serif" font-size="13">'
        . count($sitze) . ' Plätze · ' . $paarText . ' · ' . typ_text((string)$saal['type']) . $formateText
        . ($paarZuschlag > 0 ? ' · Pärchenzuschlag ' . number_format($paarZuschlag, 2, ',', '.') . ' €' : '')
        . '</text>';

    // Leinwand
    $leinwandBreite = min($spaltenBreite + 60, $breite - 2 * $RAND);
    $lx = ($breite - $leinwandBreite) / 2;
    $svg[] = '<path d="M ' . $lx . ' ' . ($KOPF - 18) . ' q ' . ($leinwandBreite / 2) . ' -14 ' . $leinwandBreite . ' 0 l -14 14 q -' . (($leinwandBreite - 28) / 2) . ' -10 -' . ($leinwandBreite - 28) . ' 0 z" fill="rgba(255,255,255,0.18)"/>';
    $svg[] = '<text x="' . ($breite / 2) . '" y="' . ($KOPF - 22) . '" text-anchor="middle" fill="#a5a5b0" font-family="system-ui,sans-serif" font-size="11" letter-spacing="6">LEINWAND</text>';

    // Seat grid: row by row (y deterministic from the row number)
    $gemalt = [];
    foreach ($sitze as $s) {
        $reihe = (int)$s['seat_row'];
        $spalte = (int)$s['seat_column'];
        $klasse = (int)$s['seat_class_id'];
        $istPaar = (string)$s['seat_type'] === 'paar';

        $y = $KOPF + ($reihe - 1) * ($SITZ + $REIHEN_ABSTAND);

        $x = $RAND + 40 + ($spalte - 1) * ($SITZ + $LUECKE);
        $farbe = $klasseFarben[$klasse]['farbe'] ?? '#0d6efd';
        $klasseName = $klasseFarben[$klasse]['name'] ?? '?';

        if ($istPaar) {
            // Couple seat: double square (connected seats), highlighted red + heart
            $svg[] = '<g aria-label="Pärchensitz Reihe ' . $reihe . ' Platz ' . $spalte . '">';
            $svg[] = '<rect x="' . $x . '" y="' . $y . '" width="' . $SITZ . '" height="' . $SITZ . '" rx="8" ry="8" fill="rgba(229,9,20,0.16)" stroke="#e50914" stroke-width="2"/>';
            $svg[] = '<text x="' . ($x + $SITZ / 2) . '" y="' . ($y + $SITZ / 2 + 4) . '" text-anchor="middle" fill="#ff6b6b" font-family="system-ui,sans-serif" font-size="11" font-weight="700">' . $spalte . '</text>';
            $svg[] = '</g>';
        } else {
            $svg[] = '<rect x="' . $x . '" y="' . $y . '" width="' . $SITZ . '" height="' . $SITZ . '" rx="8" ry="8" fill="none" stroke="' . esc($farbe) . '" stroke-width="2"/>';
            $svg[] = '<text x="' . ($x + $SITZ / 2) . '" y="' . ($y + $SITZ / 2 + 4) . '" text-anchor="middle" fill="#f2f2f5" font-family="system-ui,sans-serif" font-size="11">' . $spalte . '</text>';
        }

        // Row label (only at row start)
        if (!isset($gemalt[$reihe])) {
            $gemalt[$reihe] = true;
            $svg[] = '<text x="' . ($RAND + 24) . '" y="' . ($y + $SITZ / 2 + 4) . '" text-anchor="end" fill="#a5a5b0" font-family="system-ui,sans-serif" font-size="11">' . $reihe . '</text>';
        }
    }

    // Rev. 66 (Slice 5): no embedded legend here — the centralized legend is
    // rendered once for all halls on the Saalplan page (includes/seating_legend.php).

    $svg[] = '</svg>';

    $zielDir = __DIR__ . '/../assets/img/cinema_assets/halls';
    if (!is_dir($zielDir) && !mkdir($zielDir, 0755, true) && !is_dir($zielDir)) {
        fwrite(STDERR, "Verzeichnis $zielDir nicht anlegbar.\n");
        exit(1);
    }
    file_put_contents($zielDir . '/hall_' . $idSaal . '.svg', implode("\n", $svg));
    $erzeugt++;
    printf("  hall_%d.svg  %-16s %3d Sitze, %d Pärchensitze\n", $idSaal, $saal['name'], count($sitze), $paarAnzahl / 2);
}

printf("Fertig: %d SVG-Saalpläne in assets/img/cinema_assets/halls/\n", $erzeugt);
