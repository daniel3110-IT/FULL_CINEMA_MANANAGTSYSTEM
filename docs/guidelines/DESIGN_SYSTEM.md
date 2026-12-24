# DESIGN_SYSTEM.md – CINEHAUS UI architecture & design system (`ch-*`)

> **Status:** code analysis of Rev. 39, updated Rev. 48 (UI/UX redesign — admin shell,
> management page, read states) · **Source of truth:** `app/assets/css/*`,
> `app/assets/js/*`, `app/includes/header.php`, `app/includes/footer.php`, `app/pages/*`.
> This document describes the **as-built** state of the code. Recommendations are explicitly
> marked **"recommendation"**. Complements (does not replace) `docs/02_architecture_and_design/04_design_system.md`.
> **Translation:** English version completed Rev. 65 (21.12.2026).

---

## 1. Visual identity & UI architecture

### 1.1 Design language in one sentence

"**Cinema-grade dark craft**": a deep ink-navy (`#0b0e14`) stage, **exactly one** striking
accent (CINEHAUS red `#e50914`), soft radii (10/16/22 px), a 4-px spacing grid and
Open Sans as the only, **locally** served typeface. No CDNs, no framework, no icon fonts.

| Feature | Implementation in code | File |
|---|---|---|
| Dark cinema stage | `body` with radial red glow via `--ch-color-bg` | `assets/css/base.css` |
| One brand accent | `--ch-color-accent: #e50914` (+ `-soft`, `-gold`) | `assets/css/tokens.css` |
| Self-hosted typography | `@font-face 'Open Sans'` (variable font 300–800, `font-display: swap`) | `assets/css/fonts.css` |
| Code-generated icons | SVG sprite + `icon('name')` helper (32 icons) | `assets/img/icons/sprite.svg`, `app/db.php` |
| Code-generated graphics | hall plans `hall_1..9.svg`, content SVGs, poster placeholders | `app/tools/generate_*.php` |
| Inline SVG flags | `i18n_flagge('de'|'en')` without image files | `app/includes/i18n.php` |

### 1.2 Page skeleton (server-side rendering)

Every HTML page is assembled in the front controller `app/index.php` from three parts. There is
**no template system**: PHP files are composed via `include`.

```mermaid
flowchart TB
    A["index.php?seite=…<br/>(enum Seite → whitelist)"] --> B["includes/header.php<br/>&lt;head&gt;, skip link, logo,<br/>.ch-nav (admin nav only in admin_panel)"]
    B --> C["pages/&lt;route&gt;.php<br/>page content in &lt;main class=ch-container id=inhalt&gt;"]
    C --> D["includes/footer.php<br/>.ch-footer, legal, opening hours,<br/>JS modules (+ chat.js on LLM flag)"]
```

Excerpt from `app/index.php` (real code):

```php
$navigation = true;
include __DIR__ . '/includes/header.php';

if ($gueltig) {
    include __DIR__ . '/pages/' . $roh . '.php';
} else {
    echo '<main class="container py-5"><h1>404 – Seite nicht gefunden</h1>' ...
}

include __DIR__ . '/includes/footer.php';
```

> **Finding:** the 404 branch still uses the Bootstrap classes `container py-5` (legacy). Since
> `header.php` already opens a `<main class="ch-container">`, this creates a nested `<main>`.
> **Recommendation:** switch to `<section class="ch-stack">`.

### 1.3 Layout structures

| Layout primitive | Class | Behaviour (from `layout.css`) |
|---|---|---|
| Page container | `.ch-container` | `width: min(1100px, 100% - 2*space-3)`, centred |
| Auto grid | `.ch-grid` | 1 column; `.ch-grid--filme` → 2 columns from 640 px, 3 from 960 px |
| Two-column | `.ch-grid--2` | 2 columns from 960 px |
| Vertical stack | `.ch-stack` | flex column with `gap: space-3` |
| Inline group | `.ch-stack-inline` | flex wrap for button rows/legends |
| Form row | `.ch-form-row` | 1 column, from 720 px `5fr 5fr 2fr` |
| Admin panel | `.ch-panel-layout` | `260px 1fr`, single column at ≤ 860 px (`cinehaus.css`) |
| KPI tiles | `.ch-grid--kpi` | `repeat(auto-fit, minmax(150px, 1fr))` |
| Hero/film detail | `.ch-hero`, `.ch-filmdetail` | poster + text, single column at ≤ 720 px |

### 1.4 Responsiveness — breakpoints actually used

The system is **mobile-first**, but the breakpoints are not centralised as tokens
(CSS custom properties do not work in media queries). Distributed across the code:

| Breakpoint | Effect | Location |
|---|---|---|
| `max-width: 576px` | smaller seats (`.sitz` 1.7 rem) | `seating_chart.css` |
| `min-width: 640px` | film grid 2 columns | `layout.css` |
| `max-width: 720px` / `min-width: 720px` | hero/film detail single column, form row multi-column, language hint off | `components.css`, `layout.css`, `cinehaus.css` |
| `max-width: 48rem` (768 px) | admin nav groups full width | `components.css` |
| `min-width: 860px` / `max-width: 860px` | burger menu off / panel layout single column | `components.css`, `cinehaus.css` |
| `min-width: 960px` | film grid 3 columns, `.ch-grid--2` | `layout.css` |
| `min-width: 1024px` | RSS column on the right (`.ch-rss-aside`) | `cinehaus.css` |

> **Recommendation:** consolidate to four named steps (`sm 640` · `md 768` · `lg 960` · `xl 1200`)
> and document them as a comment contract at the top of `tokens.css`.
> **Rev. 48 (M2):** contract documented in `tokens.css`; touch targets ≥ 44 px via
> `@media (pointer: coarse)` in `components.css` (`.ch-btn`, `.ch-nav__link`, `.ch-slot`,
> `.ch-badge--ok`, `.ch-input`, `.ch-nav__toggle`).

### 1.5 Accessibility (anchored in code)

- Skip link `.ch-skip` → `#inhalt` (first element in `<body>`).
- Global focus ring via `:focus-visible` (3 px, `--ch-color-accent-soft`).
- `prefers-reduced-motion: reduce` neutralises all animations/transitions (`base.css`).
- Navigation: `aria-current="page"`, `aria-expanded` on the burger button, `aria-label` on all `<nav>`.
- Dropdowns are native `<details>/<summary>` and work **without JavaScript**.
- Modal: `role="dialog"`, `aria-modal`, focus trap, escape key (`modal.js`).
- Toasts/chat: `aria-live="polite"`, `role="status"`/`role="log"`.
- Icons are decorative: `aria-hidden="true" focusable="false"` (helper `icon()`).
- Form errors: `role="alert"` + `aria-describedby` (`validate.js`).

---

## 2. Component hierarchy

### 2.1 UI layers

```mermaid
flowchart TB
    subgraph Tokens["1 · Tokens (tokens.css)"]
        T1["--ch-color-*"] --- T2["--ch-space-1..6"] --- T3["--ch-radius-*"] --- T4["--ch-shadow-*"] --- T5["--ch-font*"] --- T6["--ch-z-*"]
    end
    subgraph Base["2 · Base (base.css, fonts.css)"]
        B1["Reset, body, h1–h4, a, img, :focus-visible, reduced-motion"]
    end
    subgraph Layout["3 · Layout (layout.css)"]
        L1[".ch-container"] --- L2[".ch-grid(--filme|--2)"] --- L3[".ch-stack(-inline)"] --- L4[".ch-form-row"]
    end
    subgraph Comp["4 · Components (components.css, chat.css, consent.css, seating_chart.css)"]
        C1["Shell: .ch-nav, .ch-panel-nav, .ch-konto-chip, .ch-footer, .ch-skip"]
        C2["Content: .ch-card, .ch-hero, .ch-gallery, .ch-filmdetail, .ch-table"]
        C3["Form: .ch-form, .ch-field, .ch-input, .ch-btn"]
        C4["Feedback: .ch-alert, .ch-badge, .ch-toast, .ch-modal"]
        C5["Domain: .sitzplan/.sitz, .ch-slot, .ch-kombi-*, .ch-code, .ch-chat-*"]
    end
    subgraph Util["5 · Utilities (utilities.css)"]
        U1[".ch-text-muted/-danger/-center, .ch-visually-hidden, .ch-img"]
    end
    Tokens --> Base --> Layout --> Comp --> Util
```

The order is fixed in the entry stylesheet `assets/css/cinehaus.css` as a native `@import` chain
(no bundler):

```css
@import url("fonts.css");
@import url("tokens.css");
@import url("base.css");
@import url("layout.css");
@import url("components.css");
@import url("chat.css");
@import url("utilities.css");
@import url("seating_chart.css");
```

`consent.css` is included separately in `header.php`. `style.css` (prefix `--kp-*`,
Bootstrap overrides from the school project "Filmpalast KinoX") is **no longer referenced by
any PHP file** — dead code, a deletion candidate.

### 2.2 Component catalogue

| Component | Classes / modifiers / states | Reuse (examples) |
|---|---|---|
| Main navigation | `.ch-nav`, `__toggle`, `__burger`, `__liste(.is-open)`, `__link(.is-active)`, `__dropdown`, `__details`, `__sub` | every page (`header.php`) |
| Account chip | `.ch-konto-chip`, `__avatar`, `__name`, `__rolle` | logged-in users (replaces the login status bar since Rev. 11.3) |
| Admin navigation | `.ch-panel-nav`, `__gruppe`, `__link(.is-active)` | `admin_panel` (full width); the former `.ch-adminnav` bar in the header was removed in Rev. 41 |
| Breadcrumb | `.ch-breadcrumb`, `a`, `[aria-current="page"]` | admin shell, `admin_panel`, `admin_statistics`, `admin_timeline`, `management` (Rev. 48) |
| Language toggle | `.ch-nav__sprache`, `.ch-lang-toggle` (min-height 44px) | Rev. 48.2: one button instead of the DE/EN flag pair (target language + flag, `?sprache=…`) |
| Panel header | `.ch-panel-header`, `__kontext`, `.ch-panel-topbar` | consistent sub-page header (title, context line, actions) (Rev. 48) |
| Action bar | `.ch-actionbar`, `__spacer` | quick access / toolbars (Rev. 48) |
| Empty state | `.ch-empty`, `__icon`, `__titel`, `__text` | empty datasets: films, screenings, vouchers, receipts, guest book, employees, rights/tasks (Rev. 48) |
| KPI tile | `.ch-kpi`, `__kopf`, `__wert`, `__marke`, `--link`, `__pfeil`, `__aktion` | `admin_panel` landing (clickable), task tiles on `management` (Rev. 48) |
| Chip list | `.ch-chip-list`, `.ch-chip` | rights list (read-only) on `management` (Rev. 48) |
| Quick filter | `.ch-qf`, `__gruppe`, `__label`, `__chip(.is-active)`, `__select` | "Im Kino" quick filter on `program.php` (Rev. 48.3) |
| Area list | `.ch-area-list`, `.ch-area__nummer`, `.ch-area__fuss` | ordered, role-dependent management areas (Rev. 48) |
| Command palette | `.ch-cmd`, `__box`, `__list`, `a.is-aktiv` | admin shell (Ctrl/⌘ + K); styles in `components.css` since Rev. 48 |
| Embedded frame | `.ch-frame` | API view (`admin_api_view`) iframe (Rev. 48) |
| Priority columns | `.ch-hide-sm` (utility) | hides table columns ≤ 600 px (Rev. 48) |
| Photo gallery | `.ch-photo-grid`, `.ch-photo`, `__link`, `__bild`, `__text`, `__titel`, `__beschreibung`, `--detail`, `__vorschau` | `gallery` (public, M1), `admin_gallery` (preview, Rev. 48) |
| Card | `.ch-card`, `--film` (hover lift), `__title`, `__poster` | `program.php`, `news.php`, `specials.php` |
| Hero | `.ch-hero`, `__poster`, `__kicker`, `__titel`, `__text` | `home.php` |
| Gallery | `.ch-gallery`, `__item`, `__titel`, `__meta` (scroll snap) | "Im Kino" strip on `home.php` |
| Table | `.ch-table-scroll` > `.ch-table`, `__aktionen` | all `admin_*` pages |
| Form | `.ch-form(--inline)`, `.ch-field(--submit)`, `.ch-label`, `.ch-input(.is-invalid)`, `.ch-form__fehler` | login, registration, admin CRUD |
| Button | `.ch-btn`, `--primary`, `--danger`, `--small` (pill shape) | global |
| Alert | `.ch-alert`, `--error`, `--success`, `--info` (left 4-px edge) | server feedback after POST |
| Badge | `.ch-badge`, `--reserviert`, `--abgeholt`, `--storniert`, `--ok` | reservation status, active toggles |
| Modal | `.ch-modal[hidden]`, `__dialog`, `__close` + `data-modal-open/close` | via `modal.js` |
| Toast | `.ch-toast-area`, `.ch-toast`, `--success`, `--error` | via `toast.js` |
| Seat map | `.sitzplan`, `-reihe`, `-reihe-label`, `.sitz(.sitz-gewaehlt / .sitz-belegt / :disabled)`, `.leinwand`, `.sitz-legende*` | `seats.php`, combo builder |
| Time slots | `.ch-slot-list` > `.ch-slot` | `program.php`, `film.php` |
| Combo builder | `.ch-kombi-zeile`, `-name`, `-preis`, `-menge`, `-summe` | `seats.php?modus=combo` |
| Voucher code | `.ch-code` (monospace, dashed) | `vouchers.php`, account |
| Chat widget | `.ch-chat-knopf`, `.ch-chat-panel(.is-geschlossen)`, `-log`, `-chips`, `-kontakt` | `chat.js` (only when LLM active) |
| Consent banner | `.ch-consent`, `__box`, `__kategorien`, `__aktionen` | `consent.js` |
| Icon | `.ch-icon` (1.2 em, `currentColor`) | `icon('film')` everywhere |

### 2.3 Server-side "components" (PHP helpers)

Because there is no template framework, PHP functions take the role of reusable
components and return fully escaped HTML strings:

```php
// app/db.php – icon from the sprite (decorative, inherits the text colour)
function icon(string $name): string
{
    return '<svg class="ch-icon" aria-hidden="true" focusable="false">'
         . '<use href="assets/img/icons/sprite.svg#icon-' . htmlspecialchars($name, ENT_QUOTES) . '"></use>'
         . '</svg>';
}
```

| Helper | File | Output |
|---|---|---|
| `icon(string $name)` | `app/db.php` | `<svg class="ch-icon">` with sprite reference |
| `saal_farbchip(string $name)` | `app/db.php` | colour dot + hall name (colour from `saal_farbe()`) |
| `i18n_flagge(string $sprache)` | `includes/i18n.php` | inline SVG flag DE/EN |
| `poster_pfad(array $film)` | `includes/poster.php` | `<slug>_original.<ext>` or `<slug>_placeholder.svg` |
| `requireRolle()` / `requireRecht()` | `includes/auth.php` | 403 page in the design system |
| `e(?string)` | `app/db.php` | HTML escaping of every dynamic output |

### 2.4 JavaScript components (ES modules without a bundler)

```mermaid
flowchart LR
    F["footer.php"] -->|"type=module"| E["cinehaus.js (entry)"]
    E --> M1["menu.js → menuInit()"]
    E --> M2["validate.js → validateInit()"]
    E --> M3["modal.js → modalInit()"]
    T["toast.js → toast()"] -.->|"import on demand"| P["page scripts"]
    F -->|"classic, defer"| CS["consent.js (IIFE)"]
    F -->|"classic"| CP["copyright.js"]
    F -->|"only when LLM flag + ki_aktiv + health ok"| CH["chat.js (module)"]
    S["seats.php"] -->|"classic"| SE["seats.js (IIFE)"]
    S -->|"modus=combo"| CO["combo.js (IIFE)"]
```

| Module | Type | Task | Hook in markup |
|---|---|---|---|
| `menu.js` | ES module | open/close burger menu, escape, click outside | `[data-menu-toggle]`, `[data-menu-liste]` |
| `validate.js` | ES module | client validation (mirror of server rules, password ≥ 10) | `form[data-validate]` |
| `modal.js` | ES module | dialog + focus trap | `[data-modal-open="#id"]`, `[data-modal-close]` |
| `toast.js` | ES module | transient messages | `toast(msg, 'success')` |
| `seats.js` | IIFE | seat selection (max. 10), live sum, hidden field | `#sitze-auswahl`, `#auswahl-info`, `.sitz[data-sitz][data-preis]` |
| `combo.js` | IIFE | seat + snack subtotal | `#kombi-summe`, `select[name^="snack["]` |
| `consent.js` | IIFE | 4-category banner, 180 days in `localStorage` | key `ch_consent` |
| `chat.js` | ES module (async IIFE) | AI chat dock + slide-over panel | `index.php?seite=chat_status` / `chat_send` / `chat_kontakt` |

**State management:** there is no global client state store. State lives

1. server-side in `$_SESSION` (login `benutzer_id`, `rolle`, `sprache`, `csrf_token`,
   `redirect_nach_login`, `letzter_aktivitaet`),
2. in cookies (`CINEHAUSSESS` – httponly/SameSite=Lax, `cinehaus_sprache` – 180 days),
3. in the DOM (`is-open`, `sitz-gewaehlt`, `aria-pressed`, hidden input `seats`),
4. in `localStorage` exclusively for the consent choice.

Prices, discounts and seat occupancy are **always recomputed server-side** — the client shows
only a preview (comment in `combo.js`: "the voucher is NOT deducted client-side").

---

## 3. Styling & tokens

### 3.1 Colour tokens (complete, from `tokens.css`)

| Token | Value | Role |
|---|---|---|
| `--ch-color-accent` | `#e50914` | brand red: primary button, active nav link, toast edge |
| `--ch-color-accent-soft` | `#ff5a5f` | links, focus ring, hero kicker |
| `--ch-color-accent-gold` | `#f5c518` | optional second accent (premium/specials) |
| `--ch-color-bg` | `#0b0e14` | page background (ink-navy) |
| `--ch-color-surface` | `#141926` | cards, dropdowns, alerts |
| `--ch-color-surface-2` | `#1d2434` | inputs, buttons, table header |
| `--ch-color-text` | `#eef1f8` | body text |
| `--ch-color-muted` | `#9aa3b5` | labels, metadata |
| `--ch-color-line` | `rgba(148,163,204,0.16)` | borders/dividers |
| `--ch-color-success` | `#34d399` | success, online dot |
| `--ch-color-error` | `#f87171` | error, danger button |
| `--ch-color-info` | `#60a5fa` | info alert, "reserviert" badge |
| `--ch-gradient-akzent` | `135deg #e50914 → #a50610` | avatar in the account chip |
| `--ch-gradient-flaeche` | `180deg #1d2434 → #141926` | optional surfaces |
| `--ch-color-on-accent` | `#ffffff` | text/icon on accent surfaces (Rev. 48) |
| `--ch-nav-bg` | `rgba(16,16,20,0.94)` | sticky main navigation (Rev. 48) |
| `--ch-footer-bg` | `rgba(0,0,0,0.55)` | footer surface (Rev. 48) |
| `--ch-overlay-bg` | `rgba(0,0,0,0.60)` | modal/palette overlay (Rev. 48) |
| `--ch-btn-bg-hover` | `#2c2c36` | button hover (Rev. 48) |
| `--ch-btn-primary-bg-hover` | `#c40810` | primary button hover (Rev. 48) |
| `--ch-table-row-alt` | `rgba(255,255,255,0.02)` | zebra row (Rev. 48) |
| `--ch-table-row-hover` | `rgba(229,9,20,0.08)` | table hover (Rev. 48) |
| `--ch-hero-tint` | `rgba(229,9,20,0.12)` | hero gradient (Rev. 48) |
| `--ch-logo-glow` | `rgba(229,9,20,0.35)` | logo drop shadow (Rev. 48) |
| `--ch-body-glow` | `rgba(229,9,20,0.18)` | body background glow (Rev. 48) |

**Contrast (measured per WCAG 2.1, documented in
`open-design-extension/skills/design-token-architect/references/wcag-checklist.md` in the neighbouring workspace):**
text/bg 17.08 · text/surface 15.52 · muted/bg 7.62 · gold/bg 11.85 · success/bg 10.05 ·
error/bg 6.98 · info/bg 7.60 → all AA. **Exception:** accent/bg = 4.03 → red only for large
text and UI surfaces, never for body text.

**Domain colours outside the tokens:**

- Seat categories: colour from the DB (`Sitzklasse.Farbe`), set as an inline custom property
  `--sitz-farbe`; fallback `#0d6efd`.
- Hall colours: `saal_farbe()` in `app/db.php` maps German colour names (rot, blau, grün, gold,
  platin …) to hex values, unknown → `#757575`.

### 3.2 Typography

| Token | Value | Usage |
|---|---|---|
| `--ch-font` | `'Open Sans', system-ui, -apple-system, "Segoe UI", Roboto, …` | global |
| `--ch-font-size-sm` | `0.875rem` | labels, tables, badges |
| `--ch-font-size` | `1rem` | body text (`line-height: 1.55`) |
| `--ch-font-size-lg` | `1.25rem` | card/subtitles |
| `--ch-font-size-xl` | `1.75rem` | `h1`, `.ch-title`, hero title |
| Monospace | `ui-monospace, SFMono-Regular, Menlo, Consolas` | `.ch-code` only |

Hierarchy classes: `.ch-title` (xl) → `.ch-subtitle` (lg) → `.ch-subsubtitle` (base size).
The font ships as a variable TTF (`assets/fonts/OpenSans.ttf`, ~520 KB, licence `OFL.txt`).
**Recommendation:** generate a WOFF2 subset (Latin) — saves > 80 % transfer.

### 3.3 Spacing, radii, shadows, layers

| Group | Tokens |
|---|---|
| Spacing | `--ch-space-1` 0.25rem · `-2` 0.5rem · `-3` 1rem · `-4` 1.5rem · `-5` 2.5rem · `-6` 4rem |
| Radii | `--ch-radius-sm` 10px · `-md` 16px · `-lg` 22px · `-pill` 999px |
| Shadows | `--ch-shadow-1` (cards) · `--ch-shadow-2` (hover/modal) · `--ch-shadow-glow` (accent ring) |
| Z-index | `--ch-z-nav` 50 · `--ch-z-modal` 100 · `--ch-z-toast` 110 |

### 3.4 Dark/light mode

- **As-is:** the system is **dark only**. Neither `prefers-color-scheme` nor a theme switcher
  exists (not present in `app/assets/css`).
- **Inconsistency:** the Rev. 25 panel styles in `cinehaus.css` use light hard-codes
  (`.ch-kpi { background: #f4f7fb }`, `.ch-panel-nav__link:hover { background: #eef2f7 }`,
  `.is-active { background: #1f6feb }`, group label `color: #666`). On a dark background this
  creates light islands and blue instead of red active states.
- **Recommendation (make light-mode capable):** since components colour only via tokens,
  an overlay block suffices without component changes:

```css
/* recommendation – NOT present in the code */
@media (prefers-color-scheme: light) {
  :root:not([data-theme="dark"]) {
    --ch-color-bg: #f6f7fb;
    --ch-color-surface: #ffffff;
    --ch-color-surface-2: #eef1f8;
    --ch-color-text: #141926;
    --ch-color-muted: #4b5568;
    --ch-color-line: rgba(20, 25, 38, 0.12);
  }
}
```

### 3.5 CSS architecture & naming convention

- **Prefix `ch-`** for all design-system classes, **BEM-like**: block `ch-card`,
  element `ch-card__title`, modifier `ch-card--film`.
- **States** as `is-*` (`is-active`, `is-open`, `is-invalid`, `is-online`, `is-geschlossen`).
- **Deliberate exceptions:** `.sitzplan`, `.sitz`, `.sitz-belegt`, `.sitz-gewaehlt`, `.leinwand`
  stay unprefixed so `seats.js`/`seats.php` keep working unchanged.
- **Mixed language:** element/modifier names are partly German (`__liste`, `__angemeldet`,
  `--reserviert`, `__einträge` with umlaut), partly English (`__toggle`, `__title`).
- **Rule from the top of `tokens.css`:** "components use only these variables — never
  hard-codes in components.css." **Rev. 48:** the last exceptions (button hover, primary button
  hover, nav background, table rows, footer/overlay, hero tint, logo glow) are now mapped via
  tokens (`--ch-btn-bg-hover`, `--ch-btn-primary-bg-hover`, `--ch-nav-bg`,
  `--ch-table-row-alt/-hover`, `--ch-footer-bg`, `--ch-overlay-bg`, `--ch-hero-tint`,
  `--ch-logo-glow`); `components.css` and `cinehaus.css` contain no colour literals anymore.
- **Inline styles:** `app/pages` and `app/includes` contain **69** `style="…"` attributes
  (e.g. `saal_farbchip()`, footer image, statistics SVGs) plus 15 different hex values directly in
  pages. This is the main reason the optional CSP in `includes/security.php` needs
  `'unsafe-inline'`.

---

## 4. UX flows & interaction patterns

### 4.1 Navigation model

```mermaid
flowchart LR
    subgraph Public["Public main nav (.ch-nav)"]
        H[Home] --- P[Program] --- N[News]
        A["Offers ▾<br/>Specials · Deals · Vouchers · Snacks"]
        I["Info ▾<br/>Seating chart · Reviews · Imprint"]
        L["Log in / Sign up<br/>or account chip ▾"]
        S["Language toggle (EN · English / DE · Deutsch)"]
    end
    subgraph Staff["Staff (ist_personal())"]
        MP["Button: Admin panel (mgmt) / Management (mitarbeiter)"]
    end
    subgraph Admin["Admin panel nav (.ch-panel-nav, mgmt only; Rev. 41)"]
        G1[Statistics] --- G2[Home] --- G3[Programming] --- G4[Sales] --- G5[Catalogue] --- G6[House] --- G7[System]
    end
    Public --> Staff --> Admin
```

Pattern: flat core pages, service content in native `<details>` clusters (work without JS),
footer navigation as a "safety net" (repeats all main destinations). Rev. 48.2: **single language
toggle** (`.ch-lang-toggle`) switches directly between DE and EN;
language switch via `?sprache=de|en` with PRG redirect to the same URL, current route + query
are preserved.

### 4.2 Core journey: book a ticket (incl. combo builder)

```mermaid
sequenceDiagram
    actor U as Visitor
    participant P as program.php / film.php
    participant S as seats.php
    participant JS as seats.js + combo.js
    participant L as login.php
    participant DB as MariaDB
    participant R as receipt.php (payment, PDF, mail)

    U->>P: choose film & time slot (.ch-slot)
    P->>S: GET ?seite=seats&screening=ID[&modus=combo]
    S->>DB: seat + seat class + Res_beinh_Platz (booked)
    S-->>U: seat grid (.sitz, booked = disabled)
    U->>JS: click seats (max. 10), choose snacks
    JS-->>U: live subtotal (preview only)
    U->>S: POST seats + csrf_token (+ snack[], gutschein_code)
    alt not logged in
        S->>L: redirect_nach_login_merken() → login
        L-->>S: back to the screening after login
    end
    S->>DB: re-check seats/prices, compute total server-side
    S->>DB: TRANSACTION: reservation, Res_beinh_Platz, Res_position, redeem voucher
    alt UNIQUE violation (1062)
        DB-->>S: rollback → "seat was just booked"
    end
    S->>R: beleg_nach_buchung() (never throws)
    R-->>U: confirmation, booking number B-YYYY-#####, PDF/mail (or outbox)
```

UX principles of this flow (from the code):

- **Never trust the client:** total, couple surcharge (`konfiguration('paar_zuschlag')`),
  voucher, combo and member discounts are recomputed in the POST.
- **Preserve state after login:** `redirect_nach_login_merken()` + whitelist-checked
  `?redirect=` (no open redirect).
- **Graceful degradation:** payment/PDF/mail failures land in `$belegFehler`, the booking stays
  valid; without a payment simulator "pay at the box office" applies (`zahlung_offline_modus()`).
- **Make domain rules visible:** lounge halls without a special link → 403 with explanatory text.

### 4.3 AI chat journey ("Kinobot")

```mermaid
stateDiagram-v2
    [*] --> Hidden: LLM flag OFF or ki_aktiv=0 or health() fail
    [*] --> Dock: chat.js loaded + chat_status.aktiv
    Dock --> Panel: click .ch-chat-knopf
    Panel --> Send: prompt chip or free text (≤ 500 chars)
    Send --> Working: status "Searching the knowledge base…"
    Working --> Answer: 200 {antwort, quellen}
    Working --> Error: 422/429/503
    Answer --> Panel: source chips, "regenerate"
    Panel --> Handover: "talk to a human"
    Handover --> Panel: chat_kontakt → KontaktAnfrage (5 per 10 min)
    Panel --> Dock: close (×)
```

### 4.4 Admin and staff journeys

| Journey | Entry | Pattern |
|---|---|---|
| Create/archive a film | `admin_films` | CRUD table + form, "Archive" button below "Delete", archive view delete-only |
| Plan a screening | `admin_schedule`, `admin_timeline` | form + Gantt view per hall with conflict highlighting |
| System switches | `admin_system` | collapsible groups (AI kill switch, RSS source CRUD, security, e-mail, payment) |
| Configure AI | `admin_ai`, `admin_knowledge` | provider type local/external/cloud, key masked (`••••1234`), connection test |
| Employees & roles | `admin_employees` | multiple roles (8 roles), only admins create employees |
| Infrastructure (read-only) | `admin_containers` (system & integration, Rev. 48.3), `admin_nextcloud`, `admin_api_view` | container status without actions; deep links; embedded API docs; dev/simulation badge & Docker widget removed |

Every admin page starts with `requireRolle('mgmt')`; RBAC-mapped pages are additionally reachable
via `requireRecht()`/`seiten_recht_map()` for employees with the matching permission.

### 4.5 Recurring interaction patterns

| Pattern | Implementation |
|---|---|
| PRG (post/redirect/get) | `umleitung()` clears the output buffer and sends `Location` |
| Feedback after action | `.ch-alert--success/--error` at the top of the page |
| Destructive action | `.ch-btn--danger` (outline, fills on hover) |
| Status toggle | click on `.ch-badge--ok` (active/inactive) |
| Empty states | explanatory text instead of an empty table (e.g. `combo.js`: "nothing selected yet …") |
| Degradation without JS | `<details>` dropdowns, server forms, banner does not appear |
| Bilingual UI | `__t('Deutsch', 'English')`; admin UI deliberately German only |

---

## 5. Findings & recommendations (prioritised)

| # | Finding (as-is) | Recommendation | Effort |
|---|---|---|---|
| D-1 | Light hard-codes in `cinehaus.css` (panel/KPI) break the dark theme | switch to `--ch-color-surface(-2)` / `--ch-color-accent` | S |
| D-2 | `style.css` (Bootstrap era, `--kp-*`) unused | remove the file | XS |
| D-3 | 69 inline styles prevent a strict CSP | utility classes (`.ch-chip-dot`, `.ch-img--rounded`) + CSS custom-property attributes | M |
| D-4 | breakpoints inconsistent (576/640/720/768/860/960/1024) | define 4 named steps | S |
| D-5 | no light mode | token overlay (section 3.4) + `data-theme` toggle | S |
| D-7 | variable TTF 520 KB | WOFF2 subset | XS |
| D-6 | mixed DE/EN class names, umlaut in `__einträge` | new classes English only, ASCII | ongoing |
| D-8 | strings in `seats.js`/`chat.js`/`validate.js` German only | pass texts via `data-i18n-*` attribute from the server | M |
| D-9 | 404 branch uses `container py-5` + duplicate `<main>` | `.ch-stack` without a second `<main>` | XS |
