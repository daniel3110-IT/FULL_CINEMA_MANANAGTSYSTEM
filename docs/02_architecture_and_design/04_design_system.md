# 04 — Design system (in-house, `ch-*`)

> Rev. 11.3 · State December 2026. No external CDNs, no bundler —
> native CSS `@import` chain + ES modules. Rev. 9: chat widget (`chat.css`).
> **Rev. 11.1:** `consent.css` (consent banner, linked directly in `header.php`
> — not via the import chain). **Rev. 11.3:** corporate design
> refresh — modernized tokens (D6), account chip instead of login bar (D1),
> nav clusters "Offers"/"Info" (D2), grouped admin nav (D3/V1); styling
> of the new components in `components.css` (section below).

## 1. Import chain & files

```mermaid
flowchart LR
    cinehaus["cinehaus.css (entry)"] --> fonts["fonts.css\n(@font-face Open Sans local)"]
    cinehaus --> tokens["tokens.css\n(colors/spacing/radius/typo/z-indexes)"]
    cinehaus --> base["base.css (reset, elements)"]
    cinehaus --> layout["layout.css (containers/grids)"]
    cinehaus --> comp["components.css\n(navigation, card, table,\nform, buttons, alert, badge,\nmodal, toast, hero, gallery,\nfilm detail, dropdown, combo)"]
    cinehaus --> chatcss["chat.css (Kinobot widget:\nicon, panel, bubbles, form)"]
    cinehaus --> util["utilities.css (ch-mb, ch-text-muted, …)"]
    cinehaus --> sitz["seating_chart.css (seat plan special component)"]
```

## 2. Tokens (single place with fixed values)

Values = **Rev. 11.3 corporate design** (ink navy surfaces, softer radii;
variable names stable since Rev. U1 — all `ch-*` components remain valid):

| Token | Value (Rev. 11.3) | Purpose |
|---|---|---|
| `--ch-color-accent` | `#e50914` | brand red (CTAs, active nav) — unchanged (brand) |
| `--ch-color-accent-soft` | `#ff5a5f` | light accent tones (kicker, focus) |
| `--ch-color-bg` / `-surface` / `-surface-2` | `#0b0e14` / `#141926` / `#1d2434` | dark-mode surfaces (ink navy) |
| `--ch-color-text` / `-muted` | `#eef1f8` / `#9aa3b5` | typo |
| `--ch-color-line` | `rgba(148,163,204,.16)` | borders |
| `--ch-color-success/-error/-info` | `#34d399` / `#f87171` / `#60a5fa` | status colors |
| `--ch-color-accent-gold` | `#f5c518` | **new (Rev. 11.3):** gold accent (optional, e.g. lounge/highlights) |
| `--ch-gradient-akzent` / `-flaeche` | brand/surface gradient | **new (Rev. 11.3):** optional surfaces |
| `--ch-space-1..6` | 0.25–4 rem | 4-px grid (unchanged) |
| `--ch-radius-sm/md/lg/pill` | 10/16/22/999 px | corners (Rev. 11.3: softer) |
| `--ch-shadow-1/-2` + `-glow` | see tokens.css | shadows; glow for accent surfaces (**new**) |
| `--ch-font` | `'Open Sans', system-ui, …` | **local** (`assets/fonts/OpenSans.ttf`, OFL 1.1, via `fonts.css`) |
| `--ch-z-nav/-modal/-toast` | 50/100/110 | stacking order (consent banner: 1200 in `consent.css`, chat dock above) |

## 3. Components (BEM-like, state classes `is-*`)

- **Navigation (Rev. 11.3, D2):** `.ch-nav` (sticky), mobile toggle via `menu.js`;
  clusters as native `<details>` (without JS): flat **Home/Program**, dropdown
  **"Offers"** (specials, deals, vouchers, snacks & drinks) and **"Info"**
  (hall plan, reviews, imprint). Active cluster stays visible (`is-active`,
  subpage via `aria-current="page"`).
- **Account chip (Rev. 11.3, D1 — replaces the old `.ch-loginstatus` bar):**
  `.ch-konto-chip` in the nav area right — avatar initial + name + role pill,
  dropdown with "My account", "Administration" (mgmt only) + logout form;
  guests see login/register in the nav. Styles in `components.css`.
- **Admin navigation (Rev. 41):** the grouped `.ch-adminnav` bar below the main
  nav was removed. `includes/admin_nav.php` is the single navigation source,
  rendered as `.ch-panel-nav` inside the full-width `admin_panel` (sticky left
  column, all admin functions incl. the dev-only `admin_containers`).
- **Hall color chip (Rev. 11.1/A3):** `saal_farbchip()` (db.php) renders
  color dot + hall name self-contained (inline styles) — used in combo/seats;
  color mapping `saal_farbe()` (color names → hex, Rev. 11.3/token-compatible).
- **Consent banner (Rev. 11.1, chapter 8):** `consent.css` (`.ch-consent*`,
  bottom bar, 4 categories) + `consent.js` (localStorage `ch_consent`, 180 days).
- **Card:** `.ch-card` (+ `--film` with hover lift), `.ch-card__title`.
- **Buttons:** `.ch-btn` (+ `--primary`, `--danger`, `--small`).
- **Badges/alerts:** `.ch-badge` (+ `--ok/--reserviert/--abgeholt/--storniert`),
  `.ch-alert` (+ `--success/--error/--info`).
- **Program elements (Rev. 8):** `.ch-slot-list`/`.ch-slot` (clickable
  screening tiles), `.ch-hero*` (hero stage), `.ch-gallery*` (poster
  gallery), `.ch-filmdetail*` (film detail page), `.ch-poster-ersatz`
  (fallback, if no poster SVG exists).
- **Combo builder (Rev. 8):** `.ch-kombi-zeile/-name/-preis/-menge`,
  `.ch-kombi-summe`; live sum via `assets/js/combo.js`.
- **Vouchers (Rev. 8):** `.ch-code` (monospace, dashed border).
- **Footer (Rev. 8):** `.ch-footer__nav` (safety net) + `.ch-footer__kontakt`.
- **Chat widget "Kinobot" (Rev. 9/10, modern UI):** `.ch-chat-knopf`
  (floating dock icon bottom right, 💬 + `.ch-chat-knopf-ai` badge "KI"),
  `.ch-chat-panel` as wide **slide-over** (+ state `is-geschlossen`, mobile
  nearly borderless), `.ch-chat-kopf` (disclosure "AI-supported · without warranty"),
  `.ch-chat-status` (visible working status "Searching knowledge base …"
  / "Generating answer …"), `.ch-chat-log` (`role="log"`,
  `aria-live="polite"`), `.ch-chat-nachricht` (`--bot`/`--benutzer`,
  `is-wartet`), `.ch-chat-quellen-chip` (knowledge base source chips under
  bot answers), `.ch-chat-chip` (prompt chips/quick actions),
  `.ch-chat-aktionen` (stop via AbortController, regenerate,
  "Talk to a human"), `.ch-chat-kontakt` (inline form for
  name/email/message → `chat_kontakt`), `.ch-chat-formular`.
  Visible only when `ki_aktiv=1` (chat.js queries `chat_status`); closing
  also via Escape key.
- **Seat plan:** `seating_chart.css` (`.sitz`, `--sitz-farbe` per CSS variable,
  `.sitz-belegt`, `.sitz-gewaehlt`, legend).

## 4. Icons & graphics (all code-generated)

- **Icon generator:** `tools/icon_generator.php` → `assets/img/icons/`
  (`sprite.svg` with `<symbol id="icon-*">`, single SVGs, `icons.json`).
  Embedding: `icon('<name>')` (db.php) → `<use href="…#icon-<name>">`,
  color inherits `currentColor`, size via `.ch-icon` (em).
  Available: incl. `popcorn` (snacks), `gift` (vouchers), `ticket` (deals),
  `star` (specials), `heart` (couples), `seat`, `film`, `calendar`, `warning`.
- **Hall plans:** `tools/generate_halls.php` → `assets/img/cinema_assets/halls/hall_1..9.svg`
  (Rev. 11.1/A3: 9 color-name halls incl. IMAX/lounge; generator reads hall/seat
  from the DB — new halls are considered automatically).
- **Posters:** `tools/generate_poster.php` → `media/movies/poster/film_<ID>.svg`
  (placeholder). **Rev. 11.2/A4:** real posters via `Film.PosterUrl` (e.g. from
  `tools/fetch_posters.php`/TMDB) have priority; fallback chain:
  PosterUrl → local SVG → `.ch-poster-ersatz`. TMDB attribution in footer.
- **Logo:** `assets/img/cinema_assets/logo/` (SVG/PNG/favicon).
- **AI chat icon (Rev. 10):** `assets/img/cinema_assets/chat/ai-chat.svg` — speech bubble with
  AI sparkles in brand red/white; loaded by the widget dock button as `<img>`
  (`.ch-chat-knopf-svg`), complemented by the "KI" badge. Deliberately a standalone
  file (no sprite entry), so the icon stays independent from the sprite.

## 5. JavaScript (ES modules, without bundler)

| File | Task |
|---|---|
| `cinehaus.js` | entry point, calls `menuInit()` etc. |
| `menu.js` | mobile navigation (toggle, Escape, click outside) |
| `seats.js` | seat selection + price sum (German formatting) |
| `combo.js` | combo intermediate sum (seats + snacks; voucher server-side) |
| `chat.js` | Kinobot widget (Rev. 10): `chat_status` query, dock icon + slide-over panel, prompt chips, status line, stop/regenerate, source chips, handover; `chat_send` with CSRF; embedded in `footer.php` → on **all pages** |
| `consent.js` | **(Rev. 11.1)** consent banner: 4 categories, localStorage `ch_consent` (180 days), equivalent buttons; `defer` in `footer.php`; without consent no external content |
| `film.php` (inline JS) | **(Rev. 11.2/A4)** trailer **click-to-load** (GDPR dual mode): YouTube iframe is only injected after click (DE/EN buttons) |
| `modal.js`, `toast.js`, `validate.js`, `copyright.js` | modal/toast/validation/year number |

**Accessibility:** skip link, `aria-current`/`aria-live`/`aria-pressed`,
`aria-hidden` on decorative icons, native `<details>` instead of JS dropdown —
see also page "Accessibility" (`pages/accessibility.php`).