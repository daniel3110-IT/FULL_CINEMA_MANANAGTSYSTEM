<?php

/**
 * Snack/drink catalogue helper (Rev. 8, Phase 2.4).
 *
 * - Prices ALWAYS come from the DB (table Snack) – never from client data.
 * - Sizes are separate price tiers (Groesse + VolumenMl/GewichtG), not
 *   Text-Suffixe im Namen.
 * - The combo order is validated server-side (existence, active,
 *   quantity limit) and summed up.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Categories in display order with German labels. */
function snack_kategorien(): array
{
    return [
        'getraenk' => 'Getränke',
        'snack'    => 'Snacks',
        'essen'    => 'Essen',
        'special'  => 'Specials',
        'suesse'   => 'Süßes',
        'eis'      => 'Eis',
        'menue'    => 'Kombi-Menüs',
        // Rev. 26 (Kundenwunsch): integrierte Bar + Finger Food (gleiche Basis wie bisher)
        'bar_cocktail'     => 'Bar: Cocktails',
        'bar_alkoholfrei'  => 'Bar: Alkoholfrei',
        'fingerfood'       => 'Finger Food aus der Bar',
    ];
}

/** Max quantity per item per order. */
const SNACK_MAX_MENGE = 10;

/** All active snacks, grouped by category (display order).
 *  Degrades to [] on legacy databases (e.g. missing Snack.NameEn from Rev. 83)
 *  instead of a fatal PDO error — same contract as gastronomy.php/bar.php. */
function snacks_aktive_gruppieren(): array
{
    $kategorien = snack_kategorien();
    $reihenfolge = "'" . implode("','", array_keys($kategorien)) . "'";
    try {
        $res = pdo()->query(
            'SELECT id, category, name, name_en, description, size_label, volume_ml, weight_grams, price,
                    allergens, combinable, dietary_json
             FROM snacks
             WHERE is_active = 1
             ORDER BY FIELD(category, ' . $reihenfolge . '), name, volume_ml, weight_grams'
        );
        $gruppiert = [];
        while ($zeile = $res->fetch(PDO::FETCH_ASSOC)) {
            $gruppiert[(string)$zeile['category']][] = $zeile;
        }
        return $gruppiert;
    } catch (Throwable $e) {
        error_log('[snacks] catalogue unavailable (schema drift?): ' . $e->getMessage());
        return [];
    }
}

/** Rev. 84 (S23 remainder): EN snack display name (Snack.NameEn), DE fallback. */
function snack_anzeige_name(array $snack): string
{
    if (i18n_sprache() === 'en') {
        $en = trim((string)($snack['name_en'] ?? ''));
        if ($en !== '') {
            return $en;
        }
    }
    return (string)($snack['name'] ?? '');
}

/**
 * Validate and sum up the order server-side.
 *
 * Rev. 11.1 (A2): In combo context ($kombiKontext = true) items with
 * Kombifaehig = 0 are rejected and the combo discount (config kombi_rabatt_prozent
 * from kombi_rabatt_ab items) is applied to the snack total.
 *
 * @param array<int|string,int> $mengen snack ID => desired quantity
 * @return array{positionen: list<array{ID:int,Name:string, Einzelpreis:float, Anzahl:int, Summe:float}>,
 *               summe: float, rabatt: float, rabatt_text: string,
 *               fehler: list<string>}
 */
function snack_bestellung_pruefen(array $mengen, bool $kombiKontext = false): array
{
    $positionen = [];
    $summe = 0.0;
    $fehler = [];

    // Fetch only active snacks from the DB – client IDs are never blindly trusted.
    // In combo context additionally only combo-capable items (client order A2).
    $sql = 'SELECT id, name, price, combinable FROM snacks WHERE is_active = 1';
    if ($kombiKontext) {
        $sql .= ' AND combinable = 1';
    }
    $stmt = pdo()->prepare($sql);
    $stmt->execute();
    $res = $stmt;
    $katalog = [];
    while ($zeile = $res->fetch(PDO::FETCH_ASSOC)) {
        $katalog[(int)$zeile['id']] = ['name' => (string)$zeile['name'], 'price' => (float)$zeile['price']];
    }

    $gesamtStueck = 0;
    foreach ($mengen as $id => $menge) {
        $id = (int)$id;
        $menge = (int)$menge;
        if ($menge <= 0) {
            continue;   // 0 = nicht bestellt
        }
        if (!isset($katalog[$id])) {
            if ($kombiKontext) {
                $fehler[] = 'Ein bestellter Artikel ist nicht (mehr) im Sortiment oder nicht kombifähig.';
            } else {
                $fehler[] = 'Ein bestellter Artikel ist nicht (mehr) im Sortiment.';
            }
            continue;
        }
        if ($menge > SNACK_MAX_MENGE) {
            $fehler[] = 'Maximal ' . SNACK_MAX_MENGE . ' Stück pro Artikel („' . $katalog[$id]['name'] . '‘).';
            continue;
        }
        $zeilensumme = round($katalog[$id]['price'] * $menge, 2);
        $positionen[] = [
            'id'          => $id,
            'name'        => $katalog[$id]['name'],
            'unit_price' => $katalog[$id]['price'],
            'quantity'      => $menge,
            'Summe'       => $zeilensumme,
        ];
        $summe += $zeilensumme;
        $gesamtStueck += $menge;
    }

    // Combo discount (A2): "X % on positions from N items" – rules from config.
    $rabatt = 0.0;
    $rabattText = '';
    if ($kombiKontext) {
        $prozent = (float)konfiguration('kombi_rabatt_prozent', '0');
        $abStueck = (int)konfiguration('kombi_rabatt_ab', '3');
        if ($prozent > 0 && $gesamtStueck >= max(1, $abStueck)) {
            $rabatt = round($summe * $prozent / 100, 2);
            $rabattText = 'Kombi-Rabatt ' . number_format($prozent, 0, ',', '.') . '% ab '
                        . $abStueck . ' Stück: −' . number_format($rabatt, 2, ',', '.') . ' €';
        }
    }

    return [
        'positionen'  => $positionen,
        'summe'       => round($summe, 2),
        'rabatt'      => $rabatt,
        'rabatt_text' => $rabattText,
        'fehler'      => $fehler,
    ];
}

/** Formatierung hilfe: „0,5 l“ / „150 g“ / Portionslabel zusammenbauen. */
function snack_groessen_text(array $snack): string
{
    $teile = [];
    if ($snack['volume_ml'] !== null && (string)$snack['volume_ml'] !== '') {
        $ml = (int)$snack['volume_ml'];
        $teile[] = $ml >= 1000 ? number_format($ml / 1000, 1, ',', '.') . ' l' : $ml . ' ml';
    }
    if ($snack['weight_grams'] !== null && (string)$snack['weight_grams'] !== '') {
        $teile[] = (int)$snack['weight_grams'] . ' g';
    }
    if ((string)($snack['size_label'] ?? '') !== '') {
        $teile[] = (string)$snack['size_label'];
    }
    return $teile === [] ? '–' : implode(' · ', $teile);
}
