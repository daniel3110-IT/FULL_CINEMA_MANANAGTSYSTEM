"""German Dolibarr catalog data for the 4 web portal scopes.

Category trees/names match the web frontend scopes
(app/includes/gastro_catalog.php + gastro_shop_catalog.php):
CineHouse_Restaurant, CineHouse_Bar, CineHouse_Snacks, CineHouse_Shop.
Product tuple: (ref, label, gross_price, vat_rate, stock, description)
"""
from __future__ import annotations

CATALOG = {
    "restaurant": {
        "parent": "CineHouse_Restaurant",
        "categories": {
            "Vorspeisen": [
                ("RST-VS-001", "Knoblauchbrot mit Kräuterbutter", 4.90, 7, 120,
                 "Frisch gebackenes Knoblauchbrot mit hausgemachter Kräuterbutter. Tags: klassiker"),
                ("RST-VS-002", "Tomatencremesuppe mit Basilikum", 5.50, 7, 90,
                 "Milde Tomatencremesuppe mit frischem Basilikum. Tags: vegan"),
            ],
            "Hauptgänge": [
                ("RST-HG-001", "Chehaus Burger Menü", 13.90, 7, 200,
                 "Saftiger Rindfleisch-Burger mit Pommes und Cola. Tags: bestseller"),
                ("RST-HG-002", "Flammkuchen Elsässer Art", 11.50, 7, 150,
                 "Knuspriger Flammkuchen mit Speck und Zwiebeln. Tags: klassiker"),
                ("RST-HG-003", "Ofenkartoffel mit Kräuterquark", 8.90, 7, 140,
                 "Große Ofenkartoffel mit hausgemachtem Kräuterquark. Tags: vegetarisch"),
                ("RST-HG-004", "Currywurst Spezial mit Pommes", 9.90, 7, 180,
                 "Currywurst mit hausgemachter Sauce und Pommes. Tags: bestseller"),
                ("RST-HG-005", "Vegetarische Pasta mit Gemüse", 10.90, 7, 110,
                 "Pasta mit saisonalem Gemüse und Parmesan. Tags: vegetarisch"),
            ],
            "Desserts": [
                ("RST-DS-001", "Apfelstrudel mit Vanillesauce", 6.50, 7, 80,
                 "Warmer Apfelstrudel mit Vanillesauce. Tags: klassiker"),
                ("RST-DS-002", "Schokomousse", 5.90, 7, 70,
                 "Luftige Schokomousse mit Sahnehaube. Tags: suess"),
            ],
            "Vegan / Plant-Based": [
                ("RST-VG-001", "Vegane Bowl mit Kichererbsen", 11.90, 7, 90,
                 "Bunte Bowl mit Kichererbsen, Quinoa und Gemüse. Tags: vegan"),
                ("RST-VG-002", "Veganer Burger", 12.90, 7, 100,
                 "Pflanzlicher Burger mit Avocado und Rucola. Tags: vegan, bestseller"),
            ],
            "Kids": [
                ("RST-KD-001", "Mini-Burger Kids-Menü", 7.50, 7, 60,
                 "Kleiner Burger mit Pommes und Saft. Tags: kids"),
                ("RST-KD-002", "Kindermenü Pasta", 6.50, 7, 60,
                 "Kleine Portion Pasta mit Tomatensauce. Tags: kids"),
            ],
        },
    },
    "bar": {
        "parent": "CineHouse_Bar",
        "categories": {
            "Signature Cocktails": [
                ("BAR-SC-001", "Chehaus Signature Spritz", 9.50, 19, 150,
                 "Hausgemachter Spritz mit Orangenscheibe. Tags: signature"),
                ("BAR-SC-002", "Popcorn Sour", 10.50, 19, 90,
                 "Whisky-Sour-Variante mit Karamellnote. Tags: signature"),
            ],
            "Klassische Cocktails": [
                ("BAR-KC-001", "Aperol Spritz", 8.90, 19, 200,
                 "Der Klassiker mit Aperol, Prosecco und Soda. Tags: bestseller"),
                ("BAR-KC-002", "Espresso Martini", 9.90, 19, 80,
                 "Cocktail mit Espresso und Wodka. Tags: klassiker"),
                ("BAR-KC-003", "Mojito", 8.50, 19, 120,
                 "Mit frischer Minze und Limette. Tags: klassiker"),
            ],
            "Weine & Champagner": [
                ("BAR-WC-001", "Rotwein Cuvée 0,2 l", 6.90, 19, 96,
                 "Trockene Rotwein-Cuvée im Glas. Tags: getraenk"),
                ("BAR-WC-002", "Weißwein Riesling 0,2 l", 6.90, 19, 96,
                 "Fruchtiger Riesling im Glas. Tags: getraenk"),
                ("BAR-WC-003", "Sekt Flasche 0,75 l", 24.90, 19, 40,
                 "Trockener Sekt für besondere Anlässe. Tags: gala"),
            ],
            "Alkoholfreie Drinks": [
                ("BAR-AF-001", "Fresh Cola 0,5l", 3.90, 19, 300,
                 "Eiskalte Cola mit Zitrone. Tags: alkoholfrei, bestseller"),
                ("BAR-AF-002", "Hausgemachte Zitronenlimonade", 4.50, 19, 150,
                 "Frisch gepresste Zitronenlimonade. Tags: alkoholfrei"),
                ("BAR-AF-003", "Espresso / Cappuccino", 3.20, 19, 250,
                 "Frisch gebrüht aus der Siebträgermaschine. Tags: alkoholfrei"),
            ],
            "Bar-Snacks": [
                ("BAR-BS-001", "Käsewürfel mit Trauben", 5.90, 7, 70,
                 "Auswahl deutscher Käsesorten mit Trauben. Tags: salzig"),
                ("BAR-BS-002", "Oliven-Mix", 4.50, 7, 90,
                 "Marinierte Oliven mit Kräutern. Tags: vegan"),
            ],
        },
    },
    "snacks": {
        "parent": "CineHouse_Snacks",
        "categories": {
            "Popcorn & Nachos": [
                ("SNK-PN-001", "Popcorn Süß Groß", 5.90, 7, 400,
                 "Große Tüte süßes Popcorn, frisch gepoppt. Tags: bestseller"),
                ("SNK-PN-002", "Popcorn Salzig Mittel", 4.90, 7, 350,
                 "Mittlere Tüte salziges Popcorn. Tags: klassiker"),
                ("SNK-PN-003", "Nachos mit Käsesauce & Jalapeños", 6.50, 7, 280,
                 "Knusprige Nachos mit warmer Käsesauce und Jalapeños. Tags: bestseller"),
            ],
            "Süßwaren & Eis": [
                ("SNK-SE-001", "Eiskonfekt Klassik", 2.90, 7, 200,
                 "Feines Eiskonfekt mit Schokolade. Tags: suess"),
                ("SNK-SE-002", "Weingummi Mix-Becher", 3.20, 7, 220,
                 "Bunter Weingummi-Mix im Becher. Tags: suess"),
            ],
            "Softdrinks & Wasser": [
                ("SNK-SW-001", "Mineralwasser 0,5 l", 2.80, 19, 300,
                 "Stilles Mineralwasser. Tags: alkoholfrei"),
                ("SNK-SW-002", "Eistee Pfirsich 0,5 l", 3.40, 19, 240,
                 "Eistee mit Pfirsichgeschmack. Tags: alkoholfrei"),
            ],
            "Bier & Cider": [
                ("SNK-BC-001", "Craft Bier vom Fass 0,4l", 4.90, 19, 200,
                 "Frisch gezapftes Craft Bier aus Hamburg. Tags: bestseller"),
                ("SNK-BC-002", "Apfel-Cidre 0,33 l", 4.20, 19, 120,
                 "Spritziger Apfel-Cidre. Tags: klassiker"),
            ],
            "Kino-Sparmenüs": [
                ("SNK-SP-001", "Sparmenü 1: Popcorn + Cola", 7.90, 19, 180,
                 "Mittleres Popcorn und 0,5 l Cola im Kombi-Preis. Tags: bestseller"),
                ("SNK-SP-002", "Sparmenü 2: Nachos + Getränk", 8.50, 19, 160,
                 "Nachos mit Käsesauce und ein Softdrink nach Wahl. Tags: bestseller"),
            ],
        },
    },
    "shop": {
        "parent": "CineHouse_Shop",
        "categories": {
            "Drinkware & Popcorn Buckets": [
                ("SHP-DW-101", "Chehaus Emaille-Tasse", 12.50, 19, 60,
                 "Emaille-Tasse mit CINEHAUS-Logo, 350 ml. Tags: neu"),
            ],
            "Home Cinema & Tech Gadgets": [
                ("SHP-TC-107", "3D-Brille Mehrweg", 1.50, 19, 500,
                 "Mehrweg-3D-Brille für alle 3D-Vorstellungen. Tags: bestseller"),
            ],
            "Posters, Prints & Collectibles": [
                ("SHP-PR-103", "Limitierter Film-Poster-Druck", 19.90, 19, 45,
                 "Nummerierter Poster-Druck, limitiert auf 300 Stück. Tags: limitiert"),
            ],
            "Gift Cards & Fan Bundles": [
                ("SHP-GC-107", "Kinogutschein 2D/3D Premium", 12.00, 19, 300,
                 "Wertgutschein für jede Vorstellung inkl. 3D-Aufschlag. Tags: geschenk"),
                ("SHP-GC-108", "Chehaus Maskottchen Plüschfigur", 22.90, 19, 60,
                 "Weiches Maskottchen der CINEHAUS als Plüschfigur. Tags: neu, geschenk"),
            ],
        },
    },
}
