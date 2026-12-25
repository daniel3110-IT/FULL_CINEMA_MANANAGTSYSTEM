# Navigation Changes & Custom SVG Icon Inventory (Rev. 98)

## 1. Top navigation — "Gastronomie" → "Gastronomie & Shop"

File: `app/includes/header.php` (public header, `$gastroNav` + dropdown block).

```php
$gastroNav = [
    'gastronomie' => [__t('Restaurant', 'Restaurant'), 'drink'],
    'bar'         => [__t('Bar & Lounge', 'Bar & Lounge'), 'cocktail'],
    'snacks'      => [__t('Snacks & Getränke', 'Snacks & Drinks'), 'popcorn'],
    'shop'        => [__t('Shop', 'Shop'), 'shop'],          // Rev. 98 (new)
];
```

- Dropdown summary label: `Gastronomie` → **`Gastronomie & Shop`** (bilingual via `__t`).
- Summary icon: `drink` → **`shop`** (new sprite icon).
- Active state: `$gastroAktiv` now also covers `seite=shop` (auto-opens/highlights the
  dropdown when the Shop page is active, because the key is in `$gastroNav`).

## 2. Route registration

| File | Change |
|---|---|
| `app/index.php` | `case Shop = 'shop';` (enum `Seite`) + title mapping `'Shop – CINEHAUS'` |
| `app/includes/app_mode.php` | `'shop'` added to the `$public` allowlist (`modus_routen`) so the split-stack Cinema Website (:8081, `CINEHAUS_APP_MODE=public`) serves the page |

No RBAC map entry needed — like `gastronomie`/`bar`/`snacks` the route is public
(`seiten_recht_map()` only lists restricted routes).

## 3. Management Center cleanup — redundant "Kassensystem" removed

File: `app/includes/management_nav.php`, group `start` ("Start" / "Start"):

```diff
- 'admin_pos'      => ['label' => ['Kassensystem', 'Box office system'], 'icon' => 'ticket', 'requires' => null],
```

Resulting Start group: *Management Center*, *Mein Konto*, *Services & Launcher*.
The POS remains fully reachable via **Services & Launcher** → launcher entry
`pos_kiosk` ("POS Kiosk (Kassensystem)", `service_url('pos_kiosk')`, permission
`pos.use`), and the `admin_pos` route/controller/views are untouched.

## 4. Custom SVG icons

Icons are a generated sprite: `app/tools/icon_generator.php` defines one path per
icon (24×24 viewBox, stroke 1.6, `currentColor`, round caps); `icon('name')`
(`app/db.php`) emits `<svg class="ch-icon"><use href="assets/img/icons/sprite.svg#icon-name">`.
Regenerate: `php tools/icon_generator.php` (writes `sprite.svg`, single SVGs and `icons.json`).

### Added in Rev. 98 (`app/tools/icon_generator.php`)

| Icon | Path (24×24, stroke) | Used for |
|---|---|---|
| `shop` | `M6 8h12l1.2 12H4.8z M9 8V6a3 3 0 0 1 6 0v2` (shopping bag) | "Gastronomie & Shop" dropdown, Shop hero badge |
| `shirt` | `M8 4l4 2 4-2 4 4-2 2-2-1v11H8V9l-2 1-2-2z` | shop category "Apparel & Accessories" |
| `chip` | `M7 7h10v10H7z M10 3v4 M14 3v4 M10 17v4 M14 17v4 M3 10h4 M3 14h4 M17 10h4 M17 14h4` | shop category "Home Cinema & Tech Gadgets" |

### Category icon map (`gastro_category_icon()` in `includes/gastro_shop_catalog.php`)

- restaurant: vorspeisen→sparkle · hauptgaenge→crown · desserts→gem · vegan→heart · kids→star
- bar: signature/klassische_cocktails→cocktail · weine_champagner→gem ·
  alkoholfreie_drinks→drink · bar_snacks→popcorn
- snacks: popcorn_nachos→popcorn · suesswaren_eis→gem · softdrinks_wasser/bier_cider→drink ·
  kino_sparmenues→ticket
- shop: drinkware→drink · apparel→shirt · tech→chip · prints→image · bundles→gift
- fallback: `info`

Accordion heads now render the icon tile (`ch-acc__icon`), the category title,
a count badge and the chevron (`.ch-acc__chevron`).

### Verification

```bash
grep -o 'id="icon-shop"' app/assets/img/icons/sprite.svg       # present
grep -o 'id="icon-shirt"' app/assets/img/icons/sprite.svg      # present
grep -o 'id="icon-chip"' app/assets/img/icons/sprite.svg       # present
curl -s 'http://localhost:8081/?seite=home' | grep -c 'Gastronomie & Shop'   # ≥1
```
