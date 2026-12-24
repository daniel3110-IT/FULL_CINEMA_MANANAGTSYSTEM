# UI MODERNIZATION — In-house design system instead of Bootstrap/jQuery (Rev. 5 planning)

- **State:** December 2026
- **Status:** Planning (phases U1–U6, see section 7)
- **Companion documents:** [PLAN.md](PLAN.md) (architecture), [LOADSHEET.md](LOADSHEET.md) (function extension Rev. 4), [GUIDE.md](GUIDE.md)
- **Starting situation:** Rev. 3/3b — Bootstrap 5 CSS via CDN, no jQuery anymore (removed since Rev. 2), own theme via `--kp-*` variables, logo/icons already generated per code

---

## 1. Goal and scope

Bootstrap 5 (CDN) and the historical jQuery dependency shall be **completely
replaced by a self-developed CSS/JavaScript component layout**.
Additionally, an **SVG icon system** is established that is completely generated per code
(generator script) and embedded into the UI as a sprite.

| On | Content |
|---|---|
| **In scope** | Own design system: tokens, base layers, layout, component and utility CSS; own JS modules (modal, toast, menu, validation); icon generator + sprite; removal of the Bootstrap CDN |
| **Out of scope** | Build toolchain (deliberate: no npm/webpack — plain CSS + ES modules without bundler), CSS preprocessor, UI framework comparison |

## 2. Why in-house (rationale)

1. **No CDN dependency:** school/offline operation works without internet; no supply-chain risks.
2. **Full design control:** tokens instead of framework defaults; the brand "CINEHAUS" carries the design, not Bootstrap defaults.
3. **Learning goal & sustainability:** the team understands every stylesheet and JS line of the UI.
4. **Payload:** current Bootstrap CSS alone ~160 KB (unzipped); in-house target < 40 KB gzipped for CSS+JS combined.
5. **Consistency:** seat plan components (`seats.js`, `style.css`) are already in-house — the system turns them into a component family.

## 3. CSS architecture (in-house)

File structure in `assets/css/`:

```
assets/css/
├── tokens.css      /* design tokens: colors, spacing, radius, shadow, typo, z-index */
├── base.css        /* reset, elements (body, h1…, a, button, input), focus, reduced-motion */
├── layout.css      /* page grid: .ch-container, .ch-grid, .ch-stack, breakpoints */
├── components.css  /* .ch-btn, .ch-card, .ch-table, .ch-form, .ch-alert, .ch-nav, .ch-seat … */
├── utilities.css   /* small helpers: .ch-visually-hidden, .ch-text-muted … */
└── cinehaus.css    /* import order (only @import chain, no bundler needed) */
```

**Token set (extension of the existing `--kp-*` variables):**

| Token | Example | Purpose |
|---|---|---|
| `--ch-color-*` | `--ch-color-accent: #e50914` | brand colors (accent/soft/bg/surface/text/muted/line) |
| `--ch-space-*` | `--ch-space-2: .5rem` | 4-px grid (0–6) |
| `--ch-radius-*` | `--ch-radius-md: 14px` | corner radii |
| `--ch-shadow-*` | hover lift as today | shadows |
| `--ch-font-*` | system stack + size scale (1.25 ratio) | typo |
| `--ch-z-*` | nav/sticky/modal/toast | stacking order |

**Naming convention:** BEM-like with prefix `ch-` (`.ch-card__title--active`),
state classes `is-*` (`.is-active`, `.is-selected`) — no framework naming anymore.

**Accessibility as mandatory layer:** visible focus rings (`:focus-visible`),
contrast ≥ 4.5:1 for text, `prefers-reduced-motion`, correct aria attributes
in every component (modal: `role="dialog"` + focus trap; menu: `aria-expanded`).

## 4. Component inventory (replacement of today's Bootstrap classes)

| Today (Bootstrap 5) | New (in-house) | JS behavior |
|---|---|---|
| `.container`, `.row`, `.col-*` | `.ch-container`, `.ch-grid` (CSS grid, auto-fit) | – |
| `.navbar`, `.nav-link` | `.ch-nav` (sticky, collapse/expand mobile) | `menu.js` (toggle, aria-expanded, Escape) |
| `.card` | `.ch-card` (hover lift as today) | – |
| `.table` | `.ch-table` (striped, hover, responsive scroll) | – |
| `.form-control`, `.form-label` | `.ch-field` (label+input+help+error, `is-invalid`) | `validate.js` (client-side mirror of server rules) |
| `.btn-*` | `.ch-btn` (primary/ghost/danger, sizes, loading spinner via `is-busy`) | – |
| `.alert-*` | `.ch-alert` (success/danger/info, dismissible) | `toast.js` (stacking, auto-dismiss) |
| `.list-group` | `.ch-list` | – |
| `.ratio` (YouTube/maps) | `.ch-aspect` (aspect-ratio wrapper) | – |
| (new) modal | `.ch-modal` | `modal.js` (focus trap, Escape, backdrop) |
| seat plan (own) | `.ch-seat*` (existing, converted to tokens) | `seats.js` (existing, switched to tokens) |

**Rules:** no inline styles except CSS variables (`style="--ch-seat-farbe: …"`
as with the seat plan is allowed because data-driven); no `!important` except
in token overrides; every component documents its variables in the header comment.

## 5. JavaScript modules (in-house, without jQuery/bundler)

ES modules (`<script type="module">`), progressive enhancement — pages
work even without JS (forms POST server-side checked):

```
assets/js/
├── modules/
│   ├── menu.js       /* mobile navigation, aria-expanded, Escape closes */
│   ├── modal.js      /* focus trap, rollback on Escape/backdrop */
│   ├── toast.js      /* message stack, role="status"/"alert" */
│   ├── validate.js   /* client-side field check (mirror of PHP rules) */
│   └── seats.js      /* existing seat logic, switched to tokens/events */
└── cinehaus.js       /* entrypoint: imports + initializes modules */
```

No framework, no dependencies; overall target < 15 KB gzipped.

## 6. SVG icon system (generated per code)

**Generator:** `tools/generate_icons.py` (Python, in repo; call: `python3 tools/generate_icons.py`)
generates from an icon specification (list of geometry descriptions on
24×24 grid, stroke-based, `currentColor`) the files:

```
assets/icons/
├── sprite.svg        /* <symbol id="ch-icon-film">…</symbol> stack, inline once per page? no: as file + <use> */
├── film.svg, ticket.svg, seat.svg, …   /* single files for fallback/downloads */
└── icons.json        /* metadata: name, keywords, source of geometry */
```

**Usage:** inline sprite once in the layout (`<svg class="ch-visually-hidden"><use href="assets/icons/sprite.svg#ch-icon-film">`);
color inherits via `currentColor`, size via `em` — icons scale with the font.

**Icon set (starting inventory, 16 pieces):** film, clapper, ticket, seat, clock,
calendar, user, users, lock, search, star, heart, mail, phone, map-pin, close,
menu, check, info, warning (≥ 20; more additively per generator specification).

**Duties:** no manually drawn icon alongside; every icon is
generator output (reproducibility); license/attribution not required
(own geometry); generator runs in CI/pre-commit (optional).

## 7. Phases and duration (person-days, PD)

| Phase | Content | Duration | Prerequisite |
|---|---|---|---|
| U1 | tokens + base.css + utilities; replace `style.css` (import chain) | 2 PD | – |
| U2 | layout.css + `.ch-nav`/`.ch-grid`/`.ch-container`; rebuild header/footer | 2 PD | U1 |
| U3 | components.css: card/table/form/alert/btn/list/aspect + JS menu/validate/toast/modal | 3 PD | U2 |
| U4 | icon generator + sprite + integration into nav/buttons/forms | 2 PD | U1 |
| U5 | remove Bootstrap CDN, regression across all pages (test matrix section 9) | 1 PD | U3, U4 |
| U6 | A11y audit (focus, contrast, reduced motion), measure performance budget, docs | 1.5 PD | U5 |
| **Total** | | **11.5 PD** | |

**Calendar assumptions:** 1 developer full-time ≈ 2.5 weeks; at school project pace
(2 h/day) ≈ 6 weeks. U3/U4 are parallelizable (two persons: ≈ 8 PD calendar).

## 8. Duties / quality gates (cross-cutting)

- [ ] **No external CDN/font CDN** anymore in the HTML (system font stack instead of Google Fonts fallbacks).
- [ ] **A11y:** focus rings visible, keyboard operability of all components (modal/menu: Escape + focus return), contrast 4.5:1 (text), 3:1 (boundaries/icons).
- [ ] **Performance budget:** CSS+JS gzipped < 40 KB; LCP image (logo SVG) without layout shift; no render-blocking external requests.
- [ ] **Reproducibility:** all icons and the logo are generator output (`tools/`), no binary original in repo.
- [ ] **Compatibility:** current 2 generations Chrome/Firefox/Safari/Edge; degradation without JS (forms, navigation as `<nav>` links).
- [ ] **Docs:** every component file starts with variable/class overview; CHANGELOG entry per phase.

## 9. Acceptance criteria (test matrix)

| Check | Criterion |
|---|---|
| Bootstrap-free | `grep -r "bootstrap\|jquery" kino/ --include="*.php" --include="*.html"` returns no hits; network tab in browser shows no external requests (apart from the site itself) |
| Components | Every page (home, programm, saalplan, reservierung, sitze, rezension, impressum, 404) renders without Bootstrap classes and with identical functionality |
| JS modules | Menu/mobile collapsible via keyboard; modal focus-based; toast disappears; validation reports before submitting |
| Icons | Sprite loads as one file; icons inherit text color; 16+ icons present, all from generator |
| A11y | Lighthouse audit ≥ 95 for a11y on all core pages; no focus lost on modal close |
| Budget | Transfer volume HTML+CSS+JS+SVG < 60 KB gzipped (without images/embeds) |

## 10. Risks and countermeasures

| Risk | Countermeasure |
|---|---|
| Re-implementation effort grows (components multi-layered) | Phases U1–U6 hard cut; per phase migrate page by page, never "big bang" |
| Browser differences (aspect-ratio, :focus-visible, ES modules) | Test matrix section 9; fallbacks (no-js class) |
| Double truths (old `style.css` next to new layers) | `style.css` is replaced by import chain in U1, delete old file at end of U5 |
| Scope drift (new components during U3) | Backlog section 11; per phase only listed components |

## 11. Improvement backlog (not in U1–U6)

1. **Light/Dark toggle** via `data-theme` + token swap (tokens already prepared).
2. **Print stylesheet** for cinema program/reservation confirmation.
3. **Components page** (`styleguide.php`) — living documentation of all `.ch-*` classes.
4. **Self-host web font** (variable, subsetted) instead of system stack, if the brand demands it.
5. **Automatic visual regression** (screenshot diff per page, e.g. via Playwright) from U6.
6. **Extend icon generator:** more icon families, PNG export for apple-touch (already present: logo.png).

---

*Planning document; implementation takes place in phases U1–U6. Architecture
decisions remain mirrored in [PLAN.md](PLAN.md) (section 10).*