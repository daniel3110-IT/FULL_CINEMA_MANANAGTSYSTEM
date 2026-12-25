# Shared Beverage Catalog & Contextual Ordering Rules (Rev. 98)

## 1. Single source of truth

Beverages live in exactly one place: the **`bar` scope** of the unified gastronomy
catalog (`app/includes/gastro_catalog.php` + `app/includes/gastro_shop_catalog.php`):

- Dolibarr REST first (`CineHouse_Bar` category tree, 5-min JSON cache in `app/cache/dolibarr/`)
- stale cache fallback
- legacy DB fallback: `bar_drinks` table via `gastro_catalog_fallback_bar()`

Bar categories: `signature`, `klassische_cocktails`, `weine_champagner`,
`alkoholfreie_drinks`, `bar_snacks` (bar snacks are NOT beverages and are excluded
from the shared beverage merge).

## 2. Merge helper (single implementation)

`gastro_catalog_merge_beverages(array $katalog): array` (in `gastro_shop_catalog.php`):

```php
$bar = gastro_catalog_load('bar');
foreach ($bar['categories'] as $gruppe) {
    if ($gruppe['key'] === 'bar_snacks') { continue; }
    $gruppe['shared'] = true;                 // marks "Bar-Karte" badge in the view
    $extra[] = $gruppe;
}
$katalog['categories'] = array_merge($katalog['categories'], $extra);
```

No duplicate records are created — the restaurant page renders the exact same
beverage items (same ids, prices, tags) as the bar page.

## 3. Contextual ordering matrix

| Page | Scope loaded | Food items | Shared bar beverages | Lounge booking |
|---|---|---|---|---|
| `seite=gastronomie` (Restaurant) | `restaurant` + merged `bar` beverages | ✅ browsable + in-seat dishes | ✅ browsable, filterable (`signature`, `alkoholfrei` pills), "Bar-Karte" badge | table reservation form |
| In-Seat Dining (Halls 11–15, on `seite=gastronomie`) | `gastroInSeat` (menu_items with `in_seat=1`) + `gastroInSeatDrinks` (merged bar beverages) | ✅ accordion "In-Seat Speisen" | ✅ accordion "In-Seat Getränke (Bar-Karte)" | — |
| `seite=bar` (Bar & Lounge) | `bar` only | ❌ **not present** — no restaurant catalog is loaded; only the drinks menu + lounge reservation + drink pre-order render | ✅ drinks menu | two-step date → time slot selector |
| `seite=snacks` | `snacks` | snacks only | soft drinks in the snacks scope | — |
| `seite=shop` | `shop` | merchandise only | — | — |

**Bar page guarantee:** `controllers/bar.php` loads `gastro_catalog_load('bar')` only;
the bar view (`views/bar.php`) contains no restaurant menu section and no food
ordering controls — restaurant food cannot be ordered from the Bar & Lounge page.

## 4. Controller wiring

`app/controllers/gastronomie.php` (Rev. 98 additions):

```php
$gastroKatalog = gastro_catalog_load('restaurant');
$gastroKatalog = gastro_catalog_merge_beverages($gastroKatalog);   // shared beverages
// in-seat lists
$gastroInSeat       = [...menu_items with in_seat === true...];
$gastroInSeatDrinks = [...items of all catalog groups with ['shared'] === true...];
```

`gastro_scope_pills('restaurant')` gained the `alkoholfrei` and `signature` pills so
merged bar drinks stay filterable on the restaurant page.

## 5. View changes

- `views/gastronomie.php`: Dinner menus, Premiere/Seasonal menus and both In-Seat
  accordions are collapsible `ch-acc` blocks (`data-acc-solo`, JS in `gastronomie.js`).
- `views/gastro_catalog.php`: merged groups render a "Bar-Karte / Bar menu" badge and
  their accordion icon (cocktail/gem/drink) via `gastro_category_icon()`.

## 6. Verification

```bash
curl -s 'http://localhost:8081/?seite=gastronomie' | grep -c 'Bar-Karte'        # ≥1 (merged drinks)
curl -s 'http://localhost:8081/?seite=bar' | grep -c 'Bar-Karte'                 # 0 (not merged there)
curl -s 'http://localhost:8081/?seite=bar' | grep -c 'In-Seat Speisen'           # 0 (no food ordering on bar)
```
