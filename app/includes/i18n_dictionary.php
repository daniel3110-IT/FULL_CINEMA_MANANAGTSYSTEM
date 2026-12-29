<?php

/**
 * Rev. 85 (S2): bilingual label dictionaries for dynamic codes (dietary, allergen,
 * showtime editions, statuses). Static UI keeps using __t('DE','EN'); dynamic DB
 * content is resolved with localized_field() (i18n.php).
 */

declare(strict_types=1);

/** @return array<string, array{de:string, en:string}> */
function i18n_dictionaries(): array
{
    return [
        'dietary' => [
            'vegan'       => ['de' => 'Vegan', 'en' => 'Vegan'],
            'vegetarian'  => ['de' => 'Vegetarisch', 'en' => 'Vegetarian'],
            'glutenfree'  => ['de' => 'Glutenfrei', 'en' => 'Gluten-free'],
            'lactosefree' => ['de' => 'Laktosefrei', 'en' => 'Lactose-free'],
            'halal'       => ['de' => 'Halal', 'en' => 'Halal'],
            'kosher'      => ['de' => 'Koscher', 'en' => 'Kosher'],
            'organic'     => ['de' => 'Bio', 'en' => 'Organic'],
        ],
        'allergen' => [
            'gluten'    => ['de' => 'Gluten', 'en' => 'Gluten'],
            'crustacean' => ['de' => 'Krebstiere', 'en' => 'Crustaceans'],
            'egg'       => ['de' => 'Eier', 'en' => 'Eggs'],
            'fish'      => ['de' => 'Fisch', 'en' => 'Fish'],
            'peanut'    => ['de' => 'Erdnüsse', 'en' => 'Peanuts'],
            'soy'       => ['de' => 'Soja', 'en' => 'Soy'],
            'milk'      => ['de' => 'Milch', 'en' => 'Milk'],
            'nuts'      => ['de' => 'Schalenfrüchte', 'en' => 'Tree nuts'],
            'celery'    => ['de' => 'Sellerie', 'en' => 'Celery'],
            'mustard'   => ['de' => 'Senf', 'en' => 'Mustard'],
            'sesame'    => ['de' => 'Sesam', 'en' => 'Sesame'],
            'sulphite'  => ['de' => 'Sulfite', 'en' => 'Sulphites'],
            'lupin'     => ['de' => 'Lupinen', 'en' => 'Lupin'],
            'mollusc'   => ['de' => 'Weichtiere', 'en' => 'Molluscs'],
        ],
        'edition' => [
            '2d_de'    => ['de' => '2D (Deutsch)', 'en' => '2D (German)'],
            'ov'       => ['de' => 'OV (Originalversion)', 'en' => 'OV (Original Version)'],
            'omu'      => ['de' => 'OmU (Original mit Untertiteln)', 'en' => 'OmU (Original with subtitles)'],
            'omeu'     => ['de' => 'OmeU (Original, engl. Untertitel)', 'en' => 'OmeU (Original, English subs)'],
            'hoerfilm' => ['de' => 'Hörfilm (Audiodeskription)', 'en' => 'Audio Description'],
            'cc'       => ['de' => 'Untertitel (Closed Captions)', 'en' => 'Closed Captions'],
            '3d'       => ['de' => '3D', 'en' => '3D'],
            '4d'       => ['de' => '4D Simulation', 'en' => '4D Simulation'],
            'imax'     => ['de' => 'IMAX', 'en' => 'IMAX'],
            'atmos'    => ['de' => 'Dolby Atmos', 'en' => 'Dolby Atmos'],
        ],
        'status' => [
            'open'      => ['de' => 'Offen', 'en' => 'Open'],
            'paid'      => ['de' => 'Bezahlt', 'en' => 'Paid'],
            'cancelled' => ['de' => 'Storniert', 'en' => 'Cancelled'],
            'fulfilled' => ['de' => 'Erledigt', 'en' => 'Fulfilled'],
            'ok'        => ['de' => 'OK', 'en' => 'OK'],
            'error'     => ['de' => 'error_message', 'en' => 'Error'],
            'skipped'   => ['de' => 'Übersprungen', 'en' => 'Skipped'],
        ],
        // Rev. 109: interactive map dynamic codes (inspector + toolbar toggles).
        'imap_category' => [
            'hall'     => ['de' => 'Kinosaal',    'en' => 'Auditorium'],
            'gastro'   => ['de' => 'Gastronomie', 'en' => 'Gastronomy'],
            'wc'       => ['de' => 'WC',          'en' => 'WC'],
            'service'  => ['de' => 'Service',     'en' => 'Service'],
            'outdoor'  => ['de' => 'Außenbereich', 'en' => 'Outdoor'],
            'mobility' => ['de' => 'Mobilität',   'en' => 'Mobility'],
            'tech'     => ['de' => 'Technik',     'en' => 'Technology'],
        ],
        'imap_access' => [
            'public'    => ['de' => 'Öffentlich', 'en' => 'Public'],
            'vip'       => ['de' => 'VIP',        'en' => 'VIP'],
            'staff'     => ['de' => 'Personal',   'en' => 'Staff'],
            'technical' => ['de' => 'Technik',    'en' => 'Technical'],
            'mgmt'      => ['de' => 'Verwaltung', 'en' => 'Management'],
            'redacted'  => ['de' => 'Gesperrt',   'en' => 'Restricted'],
        ],
        'imap_detail' => [
            'low'  => ['de' => 'Niedrig',  'en' => 'Low'],
            'std'  => ['de' => 'Standard', 'en' => 'Standard'],
            'high' => ['de' => 'Hoch',     'en' => 'High'],
        ],
        'imap_theme' => [
            'dark'  => ['de' => 'Dunkel',   'en' => 'Dark'],
            'light' => ['de' => 'OpenTopo', 'en' => 'OpenTopo'],
        ],
    ];
}

/** Translate a dictionary code into the active locale (DE fallback). */
function t_dict(string $group, string $key): string
{
    $all = i18n_dictionaries();
    $entry = $all[$group][$key] ?? null;
    if ($entry === null) {
        return $key;
    }
    return i18n_sprache() === 'en' ? ($entry['en'] ?? $entry['de']) : $entry['de'];
}
