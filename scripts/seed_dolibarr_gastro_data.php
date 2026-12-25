<?php

/**
 * Rev. 88: deterministic data pools for scripts/seed_dolibarr_gastro.php.
 *
 * 3 category trees x 5 subcategories = 15 subcategories, 500 products total
 * (restaurant 165 + bar 165 + snacks 170). Product names are built from a
 * 12-name base pool x 3 variants; tags carry the filter tokens parsed later
 * by dolibarr_parse_product_text(). VAT: 7 % food / 19 % drinks & bar.
 */

declare(strict_types=1);

return [
    'allergens' => [
        'restaurant' => ['Gluten, Milch', 'Gluten', 'Milch, Eier', 'Gluten, Eier', ''],
        'bar'        => ['', 'Sulfite', 'Gluten', 'Nüsse', ''],
        'snacks'     => ['Gluten, Milch', 'Gluten', 'Milch', 'Nüsse', 'Soja', ''],
    ],
    'scopes' => [
        'restaurant' => [
            'parent' => 'CineHouse_Restaurant',
            'label'  => 'CineHouse Restaurant',
            'subs' => [
                'Vorspeisen' => [
                    'prefix' => 'RES-VOR', 'vat' => 7, 'count' => 33, 'min' => 6.5, 'max' => 16.5,
                    'names' => [
                        'Bruschetta Classica', 'Vitello Tonnato', 'Carpaccio di Manzo',
                        'Burrata con Pomodori', 'Zuppa di Pomodoro', 'Caesar Salad',
                        'French Onion Soup', 'Beef Tartare', 'Antipasti Misti',
                        'Goat Cheese Tartlet', 'Tuna Tataki', 'Truffle Arancini',
                    ],
                    'variants' => ['', 'Deluxe', 'Hausgemacht'],
                    'tags' => [['vegetarisch'], ['glutenfrei'], ['vegan'], ['vegetarisch', 'glutenfrei'], []],
                ],
                'Hauptgänge' => [
                    'prefix' => 'RES-HAU', 'vat' => 7, 'count' => 33, 'min' => 14.5, 'max' => 34.5,
                    'names' => [
                        'Rinderfilet Rossini', 'Entenbrust à l\'Orange', 'Lachsfilet vom Grill',
                        'Truffle Risotto', 'Wiener Schnitzel', 'Rack of Lamb',
                        'Chicken Supreme', 'Doradenfilet', 'Wildschweinragout',
                        'Pasta Carbonara', 'Gemüse-Lasagne', 'Surf & Turf Platter',
                    ],
                    'variants' => ['', 'Deluxe', 'Chef\'s Cut'],
                    'tags' => [[], ['glutenfrei'], [], ['vegetarisch'], []],
                ],
                'Desserts' => [
                    'prefix' => 'RES-DES', 'vat' => 7, 'count' => 33, 'min' => 5.5, 'max' => 12.5,
                    'names' => [
                        'Crème Brûlée', 'Tiramisu Classico', 'Schokoladenfondant',
                        'Panna Cotta', 'Apfelstrudel', 'Cheesecake',
                        'Profiteroles', 'Mille-Feuille', 'Zitronen-Sorbet',
                        'Erdbeer-Pavlova', 'Nougat-Parfait', 'Karamell-Eisbecher',
                    ],
                    'variants' => ['', 'Deluxe', 'Hausgemacht'],
                    'tags' => [['vegetarisch'], ['vegetarisch', 'glutenfrei'], ['vegetarisch'], ['vegan'], ['vegetarisch']],
                ],
                'Vegan / Plant-Based' => [
                    'prefix' => 'RES-VEG', 'vat' => 7, 'count' => 33, 'min' => 9.5, 'max' => 22.5,
                    'names' => [
                        'Buddha Bowl', 'Jackfruit-Burger', 'Linsen-Dal',
                        'Gebratener Tofu', 'Veganer Ramen', 'Kichererbsen-Curry',
                        'Gemüse-Tempura', 'Auberginen-Moussaka', 'Pilz-Stroganoff',
                        'Quinoa-Tabbouleh', 'Süßkartoffel-Tacos', 'Erbsen-Risotto',
                    ],
                    'variants' => ['', 'Deluxe', 'Bowl Style'],
                    'tags' => [['vegan'], ['vegan', 'glutenfrei'], ['vegan'], ['vegan'], ['vegan', 'glutenfrei']],
                ],
                'Kids' => [
                    'prefix' => 'RES-KID', 'vat' => 7, 'count' => 33, 'min' => 4.5, 'max' => 9.5,
                    'names' => [
                        'Mini-Pizza Margherita', 'Chicken Nuggets', 'Spaghetti Bolognese',
                        'Fish Fingers', 'Mini-Burger', 'Kartoffelpuffer',
                        'Käsespätzle', 'Mini-Hotdog', 'Fruchtspieße',
                        'Milchshake Vanille', 'Pommes Frites', 'Mini-Waffeln',
                    ],
                    'variants' => ['', 'Kids', 'Fun-Size'],
                    'tags' => [['vegetarisch'], [], ['vegetarisch'], [], []],
                ],
            ],
        ],
        'bar' => [
            'parent' => 'CineHouse_Bar',
            'label'  => 'CineHouse Bar',
            'subs' => [
                'Signature Cocktails' => [
                    'prefix' => 'BAR-SIG', 'vat' => 19, 'count' => 33, 'min' => 9.5, 'max' => 16.5,
                    'names' => [
                        'CineHouse Negroni', 'Midnight Premiere', 'Golden Reel',
                        'Velvet Curtain', 'Crimson Carpet', 'Silver Screen Fizz',
                        'Projector Punch', 'Starlight Sour', 'Box Office Bliss',
                        'Director\'s Cut', 'Red Carpet Spritz', 'Afterglow Martini',
                    ],
                    'variants' => ['', 'Gold Edition', 'Zero Proof'],
                    'tags' => [['signature'], ['signature'], ['signature', 'alkoholfrei'], ['signature'], []],
                ],
                'Klassische Cocktails' => [
                    'prefix' => 'BAR-KLA', 'vat' => 19, 'count' => 33, 'min' => 8.5, 'max' => 14.5,
                    'names' => [
                        'Mojito', 'Caipirinha', 'Margarita', 'Aperol Spritz', 'Gin Tonic', 'Cosmopolitan',
                        'Old Fashioned', 'Whiskey Sour', 'Daiquiri', 'Espresso Martini',
                        'Moscow Mule', 'Pina Colada',
                    ],
                    'variants' => ['', 'Classic', 'Zero'],
                    'tags' => [[], [], ['alkoholfrei'], [], []],
                ],
                'Weine & Champagner' => [
                    'prefix' => 'BAR-WEI', 'vat' => 19, 'count' => 33, 'min' => 5.5, 'max' => 49.5,
                    'names' => [
                        'Riesling Kabinett', 'Grauburgunder', 'Spätburgunder', 'Merlot Riserva',
                        'Chianti Classico', 'Rioja Crianza', 'Malbec Reserva', 'Sauvignon Blanc',
                        'Rosé Provence', 'Cava Brut', 'Prosecco DOC', 'Champagner Brut',
                    ],
                    'variants' => ['', 'Reserve', 'Grand Cru'],
                    'tags' => [[], [], [], [], []],
                ],
                'Alkoholfreie Drinks' => [
                    'prefix' => 'BAR-ALK', 'vat' => 19, 'count' => 33, 'min' => 4.5, 'max' => 9.5,
                    'names' => [
                        'Virgin Mojito', 'Apfelschorle', 'Ginger Ale', 'Holunder Spritz',
                        'Lemonade Hausgemacht', 'Eistee Pfirsich', 'Cranberry Tonic',
                        'Ingwer-Limonade', 'Kokoswasser Cooler', 'Rote Beete Shot',
                        'Bitter Lemon', 'Traubensaft Schorle',
                    ],
                    'variants' => ['', 'Fresh', 'Zero'],
                    'tags' => [['alkoholfrei'], ['alkoholfrei', 'suess'], ['alkoholfrei', 'vegan'], ['alkoholfrei'], ['alkoholfrei', 'glutenfrei']],
                ],
                'Bar-Snacks' => [
                    'prefix' => 'BAR-SNA', 'vat' => 7, 'count' => 33, 'min' => 3.5, 'max' => 8.5,
                    'names' => [
                        'Oliven Mariniert', 'Mandeln Geröstet', 'Parmesan-Chips', 'Trüffel-Pommes',
                        'Bruschetta Bites', 'Chicken Wings', 'Nachos mit Dip', 'Mini-Frühlingsrollen',
                        'Käsewürfel', 'Antipasti-Spieße', 'Süßkartoffel-Fritten', 'Chili-Nüsse',
                    ],
                    'variants' => ['', 'Deluxe', 'To Share'],
                    'tags' => [['salzig'], ['salzig', 'vegetarisch'], ['suess'], ['salzig', 'glutenfrei'], ['salzig', 'vegan']],
                ],
            ],
        ],
        'snacks' => [
            'parent' => 'CineHouse_Snacks',
            'label'  => 'CineHouse Snacks',
            'subs' => [
                'Popcorn & Nachos' => [
                    'prefix' => 'SNK-POP', 'vat' => 7, 'count' => 34, 'min' => 3.5, 'max' => 8.5,
                    'names' => [
                        'Popcorn Classic Salzig', 'Popcorn Süß', 'Popcorn Karamell', 'Popcorn Cheese',
                        'Nachos mit Käsesauce', 'Nachos mit Guacamole', 'Nachos Supreme', 'Tortilla-Chips',
                        'Popcorn Chili-Limette', 'Popcorn Trüffel', 'Nachos Jalapeño', 'Popcorn Mischung',
                    ],
                    'variants' => ['', 'XL-Eimer', 'Share Box'],
                    'tags' => [['salzig', 'vegan'], ['suess', 'vegetarisch'], ['salzig', 'vegetarisch'], ['salzig', 'glutenfrei'], ['salzig', 'vegan', 'glutenfrei']],
                ],
                'Süßwaren & Eis' => [
                    'prefix' => 'SNK-SUE', 'vat' => 7, 'count' => 34, 'min' => 2.5, 'max' => 6.5,
                    'names' => [
                        'Schokoladenriegel', 'Fruchtgummi-Mix', 'Lakritz-Auswahl', 'Erdnuss-Caramel',
                        'Eis am Stiel', 'Cookie-Eis', 'Keksbecher', 'Waffel-Eis',
                        'Bonbon-Mix', 'Nougat-Bar', 'Schokomandeln', 'Popcorn-Schokolade',
                    ],
                    'variants' => ['', 'King Size', 'Mini'],
                    'tags' => [['suess', 'vegetarisch'], ['suess', 'glutenfrei'], ['suess', 'vegetarisch'], ['suess', 'vegan'], ['suess']],
                ],
                'Softdrinks & Wasser' => [
                    'prefix' => 'SNK-SOF', 'vat' => 19, 'count' => 34, 'min' => 2.5, 'max' => 5.5,
                    'names' => [
                        'Cola Classic', 'Cola Zero', 'Fanta Orange', 'Sprite',
                        'Mineralwasser', 'Stilles Wasser', 'Eistee Zitrone', 'Apfelsaft',
                        'Orangenlimonade', 'Energydrink', 'Rhabarberschorle', 'Ingwerbier',
                    ],
                    'variants' => ['', '0,5 l', '1,0 l'],
                    'tags' => [['alkoholfrei', 'vegan'], ['alkoholfrei', 'glutenfrei'], ['alkoholfrei', 'suess'], ['alkoholfrei'], ['alkoholfrei', 'vegan', 'glutenfrei']],
                ],
                'Bier & Cider' => [
                    'prefix' => 'SNK-BIE', 'vat' => 19, 'count' => 34, 'min' => 3.5, 'max' => 6.5,
                    'names' => [
                        'Pilsner', 'Weizenbier', 'Kölsch', 'Lager',
                        'IPA', 'Dunkles Bier', 'Radler', 'Alkoholfreies Pils',
                        'Apfel-Cider', 'Birnen-Cider', 'Craft Pale Ale', 'Bockbier',
                    ],
                    'variants' => ['', '0,5 l', 'Craft'],
                    'tags' => [['vegan'], ['vegan', 'glutenfrei'], ['alkoholfrei'], ['vegan'], []],
                ],
                'Kino-Sparmenüs' => [
                    'prefix' => 'SNK-SPA', 'vat' => 7, 'count' => 34, 'min' => 7.5, 'max' => 14.5,
                    'names' => [
                        'Popcorn + Cola Menü', 'Nachos + Drink Menü', 'Sweet & Salty Duo', 'Familien-Eimer Menü',
                        'Double Feature Box', 'Nacho Supreme Combo', 'Popcorn-Duo Classic', 'Eis + Drink Menü',
                        'Snack Box Groß', 'Kino-Picknick Set', 'Chili-Nacho Combo', 'Caramel-Popcorn Set',
                    ],
                    'variants' => ['', 'Large', 'Family'],
                    'tags' => [['salzig'], ['suess'], ['salzig', 'vegetarisch'], ['salzig'], ['suess', 'glutenfrei']],
                ],
            ],
        ],
    ],
];
