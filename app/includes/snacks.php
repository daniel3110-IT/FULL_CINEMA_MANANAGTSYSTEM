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

/** All active snacks, grouped by category (display order). */
function snacks_aktive_gruppieren(): array
{
    $kategorien = snack_kategorien();
    $reihenfolge = "'" . implode("','", array_keys($kategorien)) . "'";
    $res = pdo()->query(
        'SELECT ID, Kategorie, Name, NameEn, Beschreibung, Groesse, VolumenMl, GewichtG, Preis,
                Allergene, Kombifaehig
         FROM Snack
         WHERE Aktiv = 1
         ORDER BY FIELD(Kategorie, ' . $reihenfolge . '), Name, VolumenMl, GewichtG'
    );
    $gruppiert = [];
    while ($zeile = $res->fetch(PDO::FETCH_ASSOC)) {
        $gruppiert[(string)$zeile['Kategorie']][] = $zeile;
    }
    return $gruppiert;
}

/** Rev. 84 (S23 remainder): EN snack display name (Snack.NameEn), DE fallback. */
function snack_anzeige_name(array $snack): string
{
    if (i18n_sprache() === 'en') {
        $en = trim((string)($snack['NameEn'] ?? ''));
        if ($en !== '') {
            return $en;
        }
    }
    return (string)($snack['Name'] ?? '');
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
    $sql = 'SELECT ID, Name, Preis, Kombifaehig FROM Snack WHERE Aktiv = 1';
    if ($kombiKontext) {
        $sql .= ' AND Kombifaehig = 1';
    }
    $stmt = pdo()->prepare($sql);
    $stmt->execute();
    $res = $stmt;
    $katalog = [];
    while ($zeile = $res->fetch(PDO::FETCH_ASSOC)) {
        $katalog[(int)$zeile['ID']] = ['Name' => (string)$zeile['Name'], 'Preis' => (float)$zeile['Preis']];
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
            $fehler[] = 'Maximal ' . SNACK_MAX_MENGE . ' Stück pro Artikel („' . $katalog[$id]['Name'] . '‘).';
            continue;
        }
        $zeilensumme = round($katalog[$id]['Preis'] * $menge, 2);
        $positionen[] = [
            'ID'          => $id,
            'Name'        => $katalog[$id]['Name'],
            'Einzelpreis' => $katalog[$id]['Preis'],
            'Anzahl'      => $menge,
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
    if ($snack['VolumenMl'] !== null && (string)$snack['VolumenMl'] !== '') {
        $ml = (int)$snack['VolumenMl'];
        $teile[] = $ml >= 1000 ? number_format($ml / 1000, 1, ',', '.') . ' l' : $ml . ' ml';
    }
    if ($snack['GewichtG'] !== null && (string)$snack['GewichtG'] !== '') {
        $teile[] = (int)$snack['GewichtG'] . ' g';
    }
    if ((string)($snack['Groesse'] ?? '') !== '') {
        $teile[] = (string)$snack['Groesse'];
    }
    return $teile === [] ? '–' : implode(' · ', $teile);
}
