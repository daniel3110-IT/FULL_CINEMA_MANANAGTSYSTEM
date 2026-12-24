# Rev. 83 — Boutique Cinema Design System Spec (shared across ALL containers + Python UI)

> **Status:** S2 implemented (code in place; visual layout-verify UNVERIFIED — shell outage)
> **Rule:** `app/assets/css/tokens.css` is the ONLY file with hex colour values. Components consume
> `var(--ch-*)` only. Token NAMES stay unchanged → zero component breakage.

## 1. Palette — Dark Mode (default)

| Token | Old | Rev. 83 |
|---|---|---|
| `--ch-color-bg` | `#0b0e14` | **`#0B0D12`** obsidian |
| `--ch-color-surface` | `#141926` | **`#141821`** velvet |
| `--ch-color-surface-2` | `#1d2434` | `#1c2230` |
| `--ch-color-accent` | `#e50914` (red) | **`#D4AF37`** champagne gold |
| `--ch-color-accent-soft` | `#ff5a5f` | **`#E5C158`** |
| `--ch-color-on-accent` | `#ffffff` | **`#0b0d12`** ink on gold (AA) |
| `--ch-gradient-akzent` | red gradient | `#e5c158 0% → #d4af37 55% → #a8862c 100%` |
| `--ch-gradient-flaeche` | `#1d2434 → #141926` | `#1c2230 → #141821` |
| `--ch-shadow-glow` | red halo | gold halo `rgba(212,175,55,.35/.18)` |
| `--ch-panel-nav-bg / hover` | `#1d2434 / #2a3550` | `#171c27 / #262c3d` |
| `--ch-panel-nav-active-text` | `var(--ch-color-text)` | `var(--ch-color-on-accent)` |
| `--ch-nav-bg` | `rgba(16,16,20,.94)` | `rgba(11,13,18,.92)` |
| `--ch-btn-bg-hover / primary-hover` | `#2c2c36 / #c40810` | `#262b38 / #c2a136` |
| `--ch-overlay-bg` | `rgba(0,0,0,.60)` | `rgba(6,7,12,.66)` |
| `--ch-table-row-hover` | red tint | gold tint `rgba(212,175,55,.10)` |
| `--ch-hero-tint / logo-glow / body-glow` | red tints | gold tints (.10/.35/.18) |
| `--ch-pos-bg-subtle / surface-3 / focus-ring` | `#0e1220 / #232d42 / blue` | `#0e1017 / #222839 / gold .5` |
| `--ch-lux-gold-bright` | `#f2d675` | `#e5c158` |
| `--ch-lux-gradient-gold` | `#f2d675 → #a8862c` | `#e5c158 → #d4af37 → #a8862c` |
| `--ch-lux-gradient-surface` | `rgba(29,36,52) → rgba(20,25,38)` | `rgba(28,34,48,.92) → rgba(20,24,33,.96)` |

Semantic `success/error/info` unchanged (AA-checked in both themes).

## 2. Palette — Light Mode (`<html data-theme="light">`, alabaster / warm ivory)

| Token | Old | Rev. 83 |
|---|---|---|
| `--ch-color-bg` | `#f4f6fb` | **`#FAF7F0`** alabaster |
| `--ch-color-surface / 2` | `#ffffff / #eef1f8` | **`#FFFDF8`** ivory / `#F1ECE2` |
| `--ch-color-text / muted` | `#111827 / #4b5563` | `#1F1B16 / #6B6257` warm ink |
| `--ch-color-accent / soft` | (inherited red) | **`#8A6D1F / #A8862C`** gold (AA on light) |
| `--ch-color-on-accent` | `#ffffff` | `#fffdf8` |
| `--ch-panel-nav-bg / hover` | `#eef1f8 / #dbe2f0` | `#f1ece2 / #e6dfd2` |
| `--ch-nav-bg` | `rgba(255,255,255,.94)` | `rgba(255,253,248,.92)` |
| `--ch-table-row-hover / hero-tint` | red tints | gold tint `rgba(138,109,31,.08)` |
| `--ch-lux-gradient-surface` | `#ffffff → #eef1f8` | `#fffdf8 → #f1ece2` |
| POS light extras | `#e8ecf5 / #d5dae5 / blue` | `#efe9dd / #e2dbcc / gold .4` |

## 3. New tokens (both themes)

| Token | Dark | Light | Use |
|---|---|---|---|
| `--ch-glass-bg` | `rgba(20,24,33,.62)` | `rgba(255,253,248,.72)` | glassmorphism panels |
| `--ch-glass-hairline` | `rgba(212,175,55,.22)` | `rgba(138,109,31,.26)` | glass border |
| `--ch-glass-blur` | `blur(14px) saturate(1.2)` | same | `backdrop-filter` value |
| `--ch-font-display` | `Georgia, 'Times New Roman', 'Liberation Serif', 'Noto Serif', serif` | same | editorial headings |

## 4. Typography & hierarchy

- Display stack (`--ch-font-display`) for `h1`, `.ch-title`, `.ch-hero`; body stays Open Sans.
- Gold hairline under titles (existing `luxury.css` rule), generous whitespace via `--ch-space-*`.

## 5. Surfaces, motion, accessibility

- Cards/KPI: existing `luxury.css` gold hairline + gradient surface (now obsidian-based).
- Micro-interactions: existing transitions; `prefers-reduced-motion` honored globally.
- Focus rings: gold (`--ch-lux-gold`), AA-verified against surfaces.

## 6. POS (Kiosk) specifics — S6

- Dark by default: drop `data-theme="light"` from the POS shell in `header.php`.
- Print output keeps `--ch-pos-print-bg/#text` (white/black) via `@media print`.
- All `--ch-pos-*` aliases inherit the obsidian/champagne palette automatically.

## 7. Iconography & graphics (S3)

- Extend the existing SVG `icon()` set: weather (sun/cloud/rain), hardware LEDs (ok/warn/fail),
  Dolby Atmos / 3D badges, QR pass, partner/ticket, cinemaControl status dots.
- Seat maps: re-color via `app/tools/generate_halls.php` (Tier-1 code-first, no AI assets).

## 8. Verification gates

- `grep -rn '<<<<<<<' app/assets/css/` → 0 (also enforced by `test_rev83_static.py`).
- No raw hex outside `tokens.css` (documented grep gate for `components.css`).
- Browser layout check per shell (operator; Dev host).
