<?php
/** Rev. 85: 350-400 bilingual F&B items (Snack 150 + MenuItem 120 + BarDrink 130 = 400). */
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
$dry = r85_flag('REV85_DRY');
if ($dry) { echo "[dry] would seed 400 F&B items (Snack 150 + MenuItem 120 + BarDrink 130)\\n"; return; }
r85_cleanup_band('snacks', 'id', 90000, 90149);
r85_cleanup_band('menu_items', 'id', 90000, 90119);
r85_cleanup_band('bar_drinks', 'id', 90000, 90129);
$snackCats = ['getraenk','snack','essen','suesse','eis','menue'];
$snackBase = [
    'getraenk' => ['Cola','Cola Light','Mineralwasser','Apfelschorle','Orangensaft','Eistee Pfirsich','Limonade Zitrone'],
    'snack' => ['Popcorn salzig','Popcorn süß','Nachos','Tortilla Chips','Erdnüsse','Brezn','Chili Crisps'],
    'essen' => ['Hotdog','Cheeseburger','Pizza-Slice','Sandwich','Frühlingsrollen','Chicken Nuggets','Loaded Fries'],
    'suesse' => ['Gummibärchen','Schokolade','Lakritz','Brownie','Muffin','Cookies','Waffel'],
    'eis' => ['Vanilleeis','Schokoeis','Erdbeereis','Sorbet Mango','Eiskaffee','Eiscreme Sandwich','Joghurteis'],
    'menue' => ['Popcorn-Menü klein','Popcorn-Menü groß','Snack-Menü','Familien-Menü','Date-Night-Menü','Kinder-Menü','Solo-Menü'],
];
$srows = [];
for ($n = 0; $n < 150; $n++) {
    $cat = $snackCats[$n % count($snackCats)];
    $pool = $snackBase[$cat];
    $base = $pool[$n % count($pool)];
    $num = sprintf('%03d', $n + 1);
    $name = mb_substr($base . ' ' . $num, 0, 100);
    $nameEn = mb_substr($base . ' ' . $num, 0, 120);
    $diet = ($n % 4 === 0) ? '["vegan"]' : (($n % 4 === 1) ? '["vegetarian"]' : '[]');
    $allerg = ($n % 3 === 0) ? '["gluten"]' : '[]';
    $srows[] = [90000 + $n, $cat, $name, $nameEn, 'Beschreibung ' . $num, 'Description ' . $num, 'Description EN ' . $num,
                number_format(2.50 + ($n % 10) * 0.5, 2, '.', ''), 'gluten,milk', $diet, $allerg, 1, 1];
}
r85_insert_chunked('INSERT INTO `snacks` (`id`,`category`,`name`,`name_en`,`description`,`description_de`,`description_en`,`price`,`allergens`,`dietary_json`,`allergen_json`,`is_active`,`combinable`)', $srows, 13, 25);
echo "[fnb_catalog] snack=150\\n";
$miCats = ['starters','mains','desserts','vegan','kids'];
$miBase = ['Nachos Supreme','Bruschetta','Caesar Salad','Tomatencremesuppe','Grillburger','Pasta Arrabbiata','Rindersteak','Currywurst','Tiramisu','Cheesecake','Mango Sorbet','Fruchtspieße','Kinderschnitzel','Mini-Burger'];
$mrows = [];
for ($n = 0; $n < 120; $n++) {
    $cat = $miCats[$n % count($miCats)];
    $base = $miBase[$n % count($miBase)]; $num = sprintf('%03d', $n + 1);
    $diet = ($n % 5 === 0) ? '["vegan"]' : (($n % 3 === 0) ? '["vegetarian"]' : '[]');
    $allerg = ($n % 2 === 0) ? '["gluten","milk"]' : '["egg"]';
    $mrows[] = [90000 + $n, $cat, mb_substr($base . ' ' . $num, 0, 120), mb_substr($base . ' ' . $num, 0, 160),
                'Gericht ' . $num, 'Dish ' . $num, $diet, $allerg, $diet, $allerg,
                number_format(7.50 + ($n % 12) * 0.75, 2, '.', ''), ($n % 4 === 0) ? 1 : 0, 1, $n];
}
r85_insert_chunked('INSERT INTO `menu_items` (`id`,`category`,`name`,`name_en`,`description`,`description_en`,`dietary`,`allergens`,`dietary_json`,`allergen_json`,`price`,`in_seat`,`is_active`,`sort_order`)', $mrows, 14, 25);
echo "[fnb_catalog] menuitem=120\\n";
$barCats = ['signature','champagne','wine','spirit','mocktail','snack'];
$barBase = ['CineHouse Spritz','Golden Hour','Midnight Espresso','Velvet Martini','Classic Mojito','Aperol Spritz','Champagner Brut','Crémant','Riesling trocken','Spätburgunder','Whisky Single Malt','Gin Tonic','Alcohol-Free Mule','Virgin Colada','Truffle Popcorn','Oliven & Nüsse'];
$brows = [];
for ($n = 0; $n < 130; $n++) {
    $cat = $barCats[$n % count($barCats)];
    $base = $barBase[$n % count($barBase)]; $num = sprintf('%03d', $n + 1);
    $abv = ($cat === 'mocktail' || $cat === 'snack') ? null : number_format(4.0 + ($n % 12), 1, '.', '');
    $brows[] = [90000 + $n, $cat, mb_substr($base . ' ' . $num, 0, 120), mb_substr($base . ' ' . $num, 0, 160),
                'Tasting notes ' . $num, 'Tasting notes EN ' . $num, 'drink', 'Film ' . (($n % 40) + 1),
                $abv, number_format(6.50 + ($n % 10) * 0.8, 2, '.', ''), 1, $n, '[]', '[]'];
}
r85_insert_chunked('INSERT INTO `bar_drinks` (`id`,`category`,`name`,`name_en`,`tasting_notes`,`tasting_notes_en`,`glass_icon`,`film_pairing`,`abv`,`price`,`is_active`,`sort_order`,`dietary_json`,`allergen_json`)', $brows, 14, 25);
echo "[fnb_catalog] bardrink=130 total=400\\n";
