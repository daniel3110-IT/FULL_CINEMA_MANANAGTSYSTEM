# CINEHAUS — UI/UX Specification (Rev. 48.3)

> **Status:** Active · 18.12.2026 · **Parent:** [`README.md`](README.md)
> **Master prompt:** [`CINEHAUS_Qwen3.6_Plus_Master_Prompt.md`](chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md)
> **Source of truth (code):** `kino/assets/css/*`, `kino/includes/header.php`, `kino/views/*`

## 1. Purpose & Scope

Contract for the CINEHAUS UI/UX across three surfaces:

1. **Public frontend** — `?seite=home|program|film|gallery|news|…`
2. **Admin Control Panel (Verwaltungspanel)** — `?seite=admin_*`
3. **Management Interface** — `?seite=management`

Hard rules: **no framework, no bundler, no external CDN** (CSS + ES modules only);
admin portal stays German, public pages follow the active `locale` (de/en via `__t()`).

## 2. Design Tokens (`kino/assets/css/tokens.css`)

### 2.1 Color (dark default · light via `data-theme="light"`)

| Token | Dark value |
|---|---|
| `--ch-color-accent` | `#e50914` |
| `--ch-color-accent-soft` | `#ff5a5f` |
| `--ch-color-accent-gold` | `#f5c518` |
| `--ch-color-bg` | `#0b0e14` |
| `--ch-color-surface` | `#141926` |
| `--ch-color-surface-2` | `#1d2434` |
| `--ch-color-text` | `#eef1f8` |
| `--ch-color-muted` | `#9aa3b5` |
| `--ch-color-line` | `rgba(148, 163, 204, 0.16)` |
| `--ch-color-success` / `-error` / `-info` | `#34d399` / `#f87171` / `#60a5fa` |
| `--ch-color-on-accent` | `#ffffff` (Rev. 48) |
| `--ch-nav-bg` / `--ch-footer-bg` / `--ch-overlay-bg` | Rev. 48 component tokens |
| `--ch-btn-bg-hover` / `--ch-btn-primary-bg-hover` | `#2c2c36` / `#c40810` |
| `--ch-table-row-alt` / `--ch-table-row-hover` | Rev. 48 component tokens |
| `--ch-hero-tint` / `--ch-logo-glow` / `--ch-body-glow` | Rev. 48 component tokens |

### 2.2 Scale · Radius · Shadow · Typography

- **Spacing (4-px raster):** `--ch-space-1..6` = `0.25 / 0.5 / 1 / 1.5 / 2.5 / 4 rem`
- **Radii:** `sm 10px` · `md 16px` · `lg 22px` · `pill 999px`
- **Shadows:** `--ch-shadow-1`, `--ch-shadow-2`, `--ch-shadow-glow`
- **Font:** local Open Sans (`fonts.css`, `font-display: swap`), sizes `sm 0.875` / `base 1` / `lg 1.25` / `xl 1.75 rem`
- **Stacking:** `--ch-z-nav 50` · `--ch-z-modal 100` · `--ch-z-toast 110` · `--ch-header-h 6rem`
- **Breakpoints (contract, Rev. 45/48):** `sm 640 · md 768 · lg 960 · xl 1200`; existing `@media` queries untouched.

### 2.3 Token Rules

- Colors only via tokens — **no hex/rgb literals** in `components.css` / `cinehaus.css` (Rev. 48 audit).
- Inline `style=` is discouraged; use `ch-*` utility classes.

## 3. Layout System

| Pattern | Class | Notes |
|---|---|---|
| Standard container | `.ch-container` | `width: min(1100px, 100% - 2*space-3)` |
| Full-width container | `.ch-container--full` | used for all `admin_*` + `management` routes (`header.php`) |
| Grid | `.ch-grid` | 1 col mobile-first |
| Film grid | `.ch-grid--filme` | 2 cols ≥ 640px, 3 cols ≥ 960px |
| 2-col grid | `.ch-grid--2` | 2 cols ≥ 960px |
| Stack | `.ch-stack` | flex column, `--ch-space-3` gap |

## 4. Admin Shell (Verwaltungspanel)

- **Shell wrapper:** `kino/includes/admin_panel_shell.php` — included by `kino/index.php` for all
  `admin_*` routes **except** `admin_panel`, `admin_containers`, `admin_timeline`, `admin_statistics`.
- **Layout:** `.ch-panel-layout` → left `.ch-panel-nav` (grouped, persistent) + right `.ch-panel-content`.
- **Header:** `.ch-panel-header` with `.ch-breadcrumb` and `.ch-panel-header__kontext`.
- **Command palette:** `.ch-cmd` (Ctrl/⌘ + K).
- **Contracts:** `$panelAktiv` set by the router; sub-pages suppress their own `<h1>` when `$inAdminShell` is set;
  nav groups come from `kino/includes/admin_nav.php`.
- **Rev. 48.3 cleanup (master prompt §3.1):**
  - panel topbar shows only `← Zur Website` — no `Dev / Simulation` badge, no `Container-Status` button;
  - the `Docker Simulations-Testumgebung` card (Docker widget) is removed from the dashboard/shell;
  - `Container-Status` (`admin_containers`) is a standard nav entry under **System & Integration** (no dev-only group).

## 5. Public Header & Navigation

- `.ch-nav` (sticky, `z-index: var(--ch-z-nav)` = 50): Home · Programm · **Angebote** (Specials/Deals/…)
  · Galerie · News · Info · account chip · single language toggle.
- **Rev. 48.2:** `.ch-lang-toggle` (DE ↔ EN) — one button, `min-height: 44px`; Archiv removed from public nav.
- **Rev. 48.3 (master prompt §3.4):** no internal admin/management link in the public nav bar;
  staff links (`Verwaltungspanel` for `mgmt`, `Management` for staff) live in the **account dropdown only**.
- **z-index:** `.ch-nav__sub` shares `--ch-z-nav`; hero (`.ch-hero`) has no stacking context — no collision.

## 6. Quick-Filter Bar — "Im Kino" (`program.php`, Rev. 48.3)

- Wrapper `#qf-programm`, bar `.ch-qf` (`role="group"`), static markup rendered server-side
  only when `$special === null`.
- **Groups:**
  - **Tag** — `Alle / Heute / Morgen / Wochenende` (`data-qf-tag`).
  - **Format** — `Alle / OV / 3D` (`data-qf-version`): `OV` matches `data-sprache="OV"`,
    `3D` matches `data-format="3D"`.
  - **Genre** — `<select id="qf-genre" class="ch-input ch-qf__select">` populated from `$genreOptionen`.
- **Per-card data (from controller `kino/controllers/program.php`):**
  `data-format`, `data-sprache`, `data-genres` (`|`-joined), `data-tage` (space-separated flags
  `heute`, `morgen`, `wochenende`).
- **Behaviour:** vanilla JS toggles `hidden` on `.ch-card--film` cards (no libraries).
  Active chip flips `.is-active` + `aria-pressed`.
- **Data constraint:** DB `Film.Sprache` enum is `DE|OV` (no `OmU`); `Film.Format` enum is `2D|3D`.
- **CSS:** `.ch-qf`, `.ch-qf__gruppe`, `.ch-qf__label`, `.ch-qf__chip`, `.ch-qf__select`
  (token-only, touch target ≥ 44 px under `@media (pointer: coarse)`).

## 7. Homepage Welcome Cards (Rev. 48.3)

- Replaced the three flat placeholder illustrations (`cinehaus_hero.svg`, `bar_counter.svg`,
  `fingerfood_plate.svg`) with three `.ch-card` UI cards (CINEHAUS Kino / CINEHAUS Bar / Finger Food),
  icons `film`, `drink`, `popcorn`; localized via `__t()`, no inline styles.
- Legacy SVG assets remain in `kino/assets/img/content/` (no longer referenced by `home.php`).

## 8. Accessibility & Responsiveness

- WCAG AA contrast; light-theme overrides exist for component tokens (`:root[data-theme="light"]`).
- `:focus-visible` on interactive controls; ARIA labels on icon-only actions; `aria-pressed` on filter chips.
- Touch targets ≥ 44 px via `@media (pointer: coarse)` block in `components.css`.
- `prefers-reduced-motion` neutralized globally (`tokens.css`, `base.css`).
- Responsive targets: 360 / 768 / 1280 / 1920 px without horizontal scroll.

## 9. Guardrails & Non-Negotiables

- RBAC unchanged (`requireRolle()`, `requireRecht()`, `seiten_recht_map()`).
- CSRF, `e()` escaping, `audit()` on state changes stay mandatory.
- Route stability: every `?seite=…` route keeps working; renames require a legacy alias entry in `kino/index.php`.
- No new SQL file; no new dependencies; `code_audit.py` must stay clean.
- Host-gate honesty: runtime checks that could not run are marked `UNVERIFIED (host gate: …)`.

