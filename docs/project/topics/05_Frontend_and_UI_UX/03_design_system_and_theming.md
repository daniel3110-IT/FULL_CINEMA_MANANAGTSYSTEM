# Design System & Theming

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Lead Designer

## Executive Summary
CINEHAUS uses a pure-CSS token system (`app/assets/css/tokens.css` + `ch-*` component classes).
No hex values are allowed outside the token file. A muted `--ch-pos-*` palette covers the
standalone Kassensystem; the theme switches via `[data-theme]` and `tokens.css`.

## 1. Token Layers
| Layer | File | Examples |
|---|---|---|
| Base tokens | `tokens.css` | `--ch-color-bg #0b0e14`, `--ch-color-surface #141926`, `--ch-color-accent #e50914`, spacing `--ch-space-1..6`, radii, shadows |
| Panel/nav tokens | `tokens.css` | `--ch-panel-nav-bg`, `--ch-panel-nav-active`, `--ch-kpi-*`, `--ch-header-h` |
| POS tokens (Rev. 60A) | `tokens.css` | `--ch-pos-bg #12151b`, `--ch-pos-surface #181c26`, `--ch-pos-accent #8f2f33` (desaturated), `--ch-pos-print-bg/#text` |
| Tenant overrides | removed (Rev. 57 single-tenant) — theme switch via `[data-theme]` + `tokens.css` | Rev. 83 (S23) truth-sync |
| Components | `components.css`, `cinehaus.css`, `pos.css` | consume `var(--…)` only |

## 2. CSS Load Order
`fonts.css` → `tokens.css` → `base.css` → `layout.css` → `components.css` → `chat.css` →
`utilities.css` → `seating_chart.css`. POS additionally loads `pos.css` (conditionally in
`header.php` for `admin_pos`/`admin_pos_bon`).

## 3. Component Conventions
- **Cards:** `ch-card`, `ch-card__title`; collapsible via `<details class="ch-card">`.
- **Forms:** `ch-form`, `ch-form-row`, `ch-field`, `ch-label`, `ch-input`.
- **Buttons:** `ch-btn`, `ch-btn--primary`, `ch-btn--small`, `ch-btn--danger`.
- **Tables:** `ch-table`, `ch-table-scroll`, `ch-table__aktionen`.
- **Status:** `ch-alert--success|error|info`, `ch-badge`, `ch-empty`.
- **POS:** `ch-pos-main`, `ch-pos-topbar`, `ch-pos-card`, `ch-pos-saalplan`, `ch-pos-sitz`
  (`--frei/--belegt/--gesperrt`, `:has(input:checked)`), `ch-pos-bon`.

## 4. Theming Rules
1. Nobody writes raw hex in components — add a token first.
2. Dark theme is canonical; print uses `--ch-pos-print-bg/#text` via `@media print`.
3. Theme switching uses `[data-theme="light"]` on `<html>`; per-tenant token overrides were removed in Rev. 57 (S23 truth-sync).
4. Reduced motion: `prefers-reduced-motion: reduce` disables transitions.

## 5. Verification Gates
- Token audit: `grep -nE '#[0-9a-fA-F]{3,6}' app/assets/css/components.css` → no hits.
- Responsive contract: breakpoints 600 / 720 / 960 / 1024 px (documented in `tokens.css`).

## Cross-References
- [UI architecture](01_ui_architecture.md) · [User flows](02_user_flows_and_wireframes.md)
- [Tech stack & ADR](../02_Architecture_and_SystemDesign/03_tech_stack_and_adr.md)

## Rev. 84 — CineHouse brand layer (decision D1)

- Base canvas: deep obsidian `#090A0F` + rich anthracite `#12141D` (`--ch-color-bg/-surface`).
- Cinema brand accent: crimson `#FF2A5F` → amber `#FF8C00` gradient (`--ch-brand-crimson/-amber`,
  `--ch-gradient-brand`) for primary CTAs, active tabs and the `cinehouse` brand mark
  (house roof + film perforations + play; sprite entry via `app/tools/icon_generator.php`).
- Gastronomy/bar stay champagne: `#D4AF37` (gold), `#E09F3E` (amber), `#4A1525` (burgundy),
  scoped via `.ch-scope-lux`; frosted glass = blur(16px) + 1px gold-tinted border.
- New layer `app/assets/css/cinehouse.css` (loaded after luxury.css, before cinehaus.css),
  `app/assets/js/reveal.js` (IntersectionObserver scroll reveal, reduced-motion safe).
- Partially supersedes the Rev. 83 gold-primary ADR → ADR-Rev84-01.
