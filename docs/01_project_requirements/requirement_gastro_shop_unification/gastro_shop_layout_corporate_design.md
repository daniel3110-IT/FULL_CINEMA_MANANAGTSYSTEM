# Gastronomie & Shop Layout — Corporate Design Token Reuse (Rev. 98)

## 1. Design-token source (existing, unchanged)

`app/assets/css/tokens.css` is the single token file. Key variables consumed:

| Token | Value | Role |
|---|---|---|
| `--ch-color-accent` | `#d4af37` | champagne gold (active states, focus) |
| `--ch-color-accent-gold` | `#e5c158` | gold text/price accent |
| `--ch-color-accent-soft` | `#e5c158` | soft gold |
| `--ch-color-bg` | `#090a0f` | page canvas |
| `--ch-color-surface` / `-2` | `#12141d` / `#1a1d28` | cards / elevated surfaces |
| `--ch-color-text` / `--ch-color-muted` | `#eef1f8` / `#9aa3b5` | text |
| `--ch-color-line` | `rgba(148,163,204,.16)` | hairlines |
| `--ch-color-success` / `-error` | `#34d399` / `#f87171` | stock / errors |
| `--ch-radius-sm/md/lg/pill` | `10/16/22/999px` | radii |
| `--ch-lux-hairline` | `rgba(212,175,55,.30)` | gold hairline |
| `--ch-lux-glow-gold` | shadow | gold hover glow |
| `--ch-lux-gradient-gold` | gradient | active/selected fills |
| `--ch-gradient-brand` (inside `.ch-scope-lux`) | `--ch-lux-gradient-gold` | primary CTA gradient in these scopes |
| `--ch-hero-tint` | `rgba(212,175,55,.10)` | hover gradient start |
| `--ch-font` / `--ch-font-display` | Open Sans / editorial serif | typography |

Loaded chain (unchanged): `assets.php` → `css_kette()` (fonts → tokens → base → layout →
components → chat → utilities → seating_chart → luxury → cinehouse → ch-theme →
management_center → mc_components → cinehaus.css).

## 2. New module stylesheet (scoped)

`app/assets/css/gastro-shop-layout.css` — **token-only**, no literal colours, no edits
to global sheets. Loaded **only** on the four routes (`header.php`, public branch):

```php
<?php if (in_array((string)($aktiv ?? ''), ['gastronomie', 'bar', 'snacks', 'shop'], true)) : ?>
<link rel="stylesheet" href="assets/css/gastro-shop-layout.css?v=filemtime">
<?php endif; ?>
```
plus `<body class="ch-body-gastro-shop">` on the same routes. Everything in the file is
prefixed `body.ch-body-gastro-shop` — no leakage into home/program/booking.

### What the layer changes

| Goal | CSS |
|---|---|
| Centered 1150–1200px container | `.ch-container { width: min(1200px, 100% - 2*var(--ch-space-3)) }` |
| Responsive multi-column grids | `.ch-gastro-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(300px,1fr)); gap:18px }` |
| Typography | body `16px` / `line-height: 1.5`; display serif `.ch-title` |
| Unified controls | search/sort inputs `height: 44px`; pills `.ch-chip { height: 42px; border-radius: var(--ch-radius-pill) }` |
| Softer borders, gold hover | cards `background: var(--ch-color-surface-2)`, hover `--ch-lux-hairline` + `--ch-lux-glow-gold` |
| Accordion head icon | `.ch-acc__icon` gold tile (`--ch-color-accent-gold` on `--ch-color-surface-2`) |
| Specs / stock / add-to-cart | `.ch-gastro-specs`, `.ch-gastro-stock(-−out)`, `.ch-gastro-add` |
| Shop cart | `.ch-shop-cart__lines/row/name/price/total` |
| Two-step lounge selector | `.ch-step-tabs`, `.ch-step-tab(.is-active)`, `.ch-slot-grid`, `.ch-slot-chip:has(input:checked)` |

## 3. Shared catalog partial (unchanged contract)

`app/views/gastro_catalog.php` renders for all four scopes:
toolbar (pills + search + sort), collapsible accordions per category and card grids.
Rev. 98 additions (backward compatible):

- accordion head icon via `gastro_category_icon($scope, $key)` (sprite key)
- optional `shared` badge ("Bar-Karte") for merged bar groups on the restaurant page
- optional `specs` list (`<dl>`) when item has `specs` (shop items)
- optional stock indicator when item has `stock` (shop items)
- shop-only add-to-cart button (`data-shop-add`, client cart in `assets/js/shop_cart.js`)

## 4. Route → catalog scope → controller

| Route | Scope | Controller |
|---|---|---|
| `seite=gastronomie` | `restaurant` **+ merged bar beverages** | `controllers/gastronomie.php` |
| `seite=bar` | `bar` (drinks only) | `controllers/bar.php` |
| `seite=snacks` | `snacks` | `controllers/snacks.php` |
| `seite=shop` | `shop` | `controllers/shop.php` |

## 5. Verification

```bash
curl -s 'http://localhost:8081/?seite=shop' | grep -c 'gastro-shop-layout.css'   # 1
curl -s 'http://localhost:8081/?seite=shop' | grep -c 'ch-body-gastro-shop'      # ≥1
curl -s 'http://localhost:8081/?seite=home' | grep -c 'gastro-shop-layout.css'   # 0 (untouched)
```
