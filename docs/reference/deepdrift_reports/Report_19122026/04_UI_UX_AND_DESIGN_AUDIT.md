# 04 — UI/UX & DESIGN AUDIT

> **Roles:** *Design & UI/UX Lead* (+ *UI/UX Craft Specialist* for hand-off)
> **Design system:** `kino/assets/css/` — `tokens.css`, `components.css`, `layout.css`, `base.css`, `cinehaus.css`, `seating_chart.css`, `chat.css`, `consent.css`, `utilities.css`, `fonts.css`
> **Date:** 2026-12-19 · **HEAD:** `65809c2` · **Method:** static read of all CSS/JS + views; runtime/visual items `UNVERIFIED (host gate)`.

---

## 1. Verified state

| Asset | State | Evidence |
|---|---|---|
| Token foundation | ✅ modernized — brand red `#e50914`, ink-navy surfaces, spacing/radius/shadow tokens, Rev-48 component tokens | `tokens.css:12-87` |
| Light theme | ✅ exists (`:root[data-theme="light"]`) — `design_analysis.md:44` still claims D8 open (stale, D-09) | `tokens.css:99-119` |
| Reduced motion | ✅ honoured globally | `tokens.css:122-129` |
| Rev-48 redesign | ✅ committed (admin shell, account dropdown, gallery, single DE/EN toggle) | commits `6befe6d`…`65809c2` |
| Photo gallery (M1) | ✅ implemented — `controllers/gallery.php`, `controllers/admin_gallery.php`, `views/gallery.php`, `views/admin_gallery.php`, `includes/gallery.php` (JSON metadata in `Konfiguration.galerie_eintraege`) | tree |
| Seat map | HTML `<button>` grid (NOT the SVG the doc describes) with `aria-pressed`, `data-sitz`, `data-preis`, `disabled` for occupied | `views/seats.php:103-112`, `seats.js:36-56` |

---

## 2. Findings

| # | Sev | Finding | Evidence | Fix |
|---|:--:|---|---|---|
| UI-1 | 🔴 | **Booking UX broken end-to-end (B-01)**: users select seats, see a live total, submit — and always get "Bitte mindestens einen Sitz …"; combo users lose snacks silently on POST | `views/seats.php:89,91` vs `controllers/seats.php:24,109` | `02` B-01 fix |
| UI-2 | 🟠 | **Breakpoint contract triple-contradiction**: comment `sm 640 · md 768 · lg 960 · xl 1200` (`tokens.css:92`), vars `--ch-bp-sm: 600px; --ch-bp-md: 1024px` (`:94-95`), real `@media` thresholds = 9 different values (inventory §3) | `tokens.css:89-96` | single-source table (§3), delete/rename decorative vars |
| UI-3 | 🟠 | **Admin chat quick questions dead** (B-06): `chat.js:172` fetches `?seite=chat_vorschlaege`, which 404s | `index.php:231`, `chat.js:172` | `02` B-06 fix |
| UI-4 | 🟠 | **Booking success alert hides payment status and receipt errors**: `$belegFehler` is computed (`controllers/seats.php:258`) and never rendered; `buchungsnummer` not shown | `views/seats.php:38-59` | render payment status + booking number + `$belegFehler` list in the success alert |
| UI-5 | 🟠 | **D5 poster raster open**: no 2:3 poster-card variant; 88 real posters render at intrinsic ratios → CLS | `design_analysis.md:69-71`, `components.css` | CSS spec §4.2 + `width`/`height`/`loading="lazy"` on poster `<img>` |
| UI-6 | 🟠 | **Seat-map a11y**: occupied buttons expose only `aria-label="belegt"` (row/seat lost); free buttons expose price/class only via `title`; no keyboard hint; legend relies on colour dots beside text | `views/seats.php:103-112` | ARIA spec §4.3 |
| UI-7 | 🟠 | **No double-submit guard** on booking/checkout forms; no PRG after a successful POST → refresh re-posts (books twice / triggers the B-04 1062 path) | `views/seats.php:85-135`, `seats.js` | disable submit on `submit`, add PRG redirect after `$erfolg` |
| UI-8 | 🟡 | **Chat panel lacks focus trap**; `Escape` closes without restoring focus to the dock button; mobile overlap unverified (no visual tooling) | `chat.js:87-109` | focus trap + `aria-modal` (spec §4.4); DOM/visual test in `08` |
| UI-9 | 🟡 | **Public identity inconsistency**: footer hardcodes "Kinokasse 1 · 60311 Frankfurt am Main" while location config says "new-build between Frankfurt and Bad Homburg" | `includes/footer.php` contact block | drive footer address from `Konfiguration` |
| UI-10 | 🟡 | **Polish:** logo `<img height="88">` without `width` (CLS); language cookie without `secure`; seat list sorted lexicographically (`"1-10"` before `"1-2"`) | `header.php:34`, `i18n.php:44-48`, `seats.js:30` | add `width`, cookie flags, numeric sort |
| ✅ | — | Design-system discipline holds: `ch-*` components from tokens only, no external CDN, local fonts, code-generated icons/seat plans, skip link, `aria-live` regions, native `<details>` nav works without JS, consent banner with equal-weight buttons | `tokens.css:1-5`, `header.php:30-171`, `consent.js` | keep |

---

## 3. Breakpoint inventory (the real contract, `grep -rn '@media' kino/assets/css/`)

| Threshold | Direction | Locations |
|---|---|---|
| 480 px (`30rem`) | max-width | `chat.css:40` |
| 576 px | max-width | `seating_chart.css:121` |
| 600 px | max-width | `components.css:865` |
| 640 px (`40rem`) | min-width / max-width | `layout.css:27` / `consent.css:62` |
| 720 px | min-width / max-width | `layout.css:55` / `components.css:449,560` |
| 860 px | min-width / max-width | `components.css:94` / `cinehaus.css:66,105,141` |
| 960 px | min-width | `layout.css:31` |
| 1024 px | min-width | `cinehaus.css:35` |
| `(pointer: coarse)` | capability | `components.css:918` |
| `(prefers-reduced-motion: reduce)` | preference | `tokens.css:122`, `base.css:44` |

**Fix (UI-2):** adopt **600 / 720 / 960 / 1024** as the documented set (majority of queries), collapse 480→600, 576→600, 640→600 or 720, 860→960 in a follow-up CSS pass; rewrite the `tokens.css:89-96` comment to match; delete `--ch-bp-sm`/`--ch-bp-md` or rename to `--ch-doc-bp-*` with a "documentation only — CSS vars cannot be used in @media" note; mirror the table into `docs/architecture/guidelines/DESIGN_SYSTEM.md`.

---

## 4. Component fix specifications

### 4.1 Booking form contract (UI-1 → B-01)
- [ ] `views/seats.php:87` `name="screening"`, `:89` `value="combo"`, `:91` `name="seats"` (keep `id="sitze-auswahl"`).
- [ ] Contract test (`08` §4.1) parses view field names and controller `$_POST` keys and fails on any mismatch.

### 4.2 Poster cards (UI-5 / D5)
```css
.ch-card--poster { aspect-ratio: 2 / 3; overflow: hidden; }
.ch-card--poster img { width: 100%; height: 100%; object-fit: cover; display: block; }
.ch-card--poster img[loading="lazy"] { background: var(--ch-color-surface-2); }
```
- [ ] every poster `<img>` carries `width`/`height` + `loading="lazy"` (CLS guard); verify against `includes/poster.php` output paths.

### 4.3 Seat-map ARIA (UI-6 / D9)
- [ ] free seat: `aria-label="Reihe 3, Platz 12, Komfort, 11,50 €, frei"` + `aria-pressed` toggle;
- [ ] occupied seat: `aria-label="Reihe 3, Platz 12, belegt"` + `disabled`;
- [ ] legend: `aria-hidden="true"` on the colour dot only, text label already present; contrast check `--ch-color-muted` on `--ch-color-surface` ≥ 4.5:1 (dark + light).

### 4.4 Chat panel a11y (UI-8)
- [ ] panel: `role="dialog" aria-modal="true" aria-labelledby=…`; focus trap between close button, inputs and chips; `Escape` returns focus to `.ch-chat-knopf`; dock collapsed 48 px, never overlaps footer (`bottom: max(var(--ch-space-3), env(safe-area-inset-bottom))`).

### 4.5 Booking success alert (UI-4)
- [ ] show `buchungs_nummer`, payment `status` (`beleg_nach_buchung()` return), and any `$belegFehler` as `ch-alert--error` items under the success alert.

### 4.6 Double-submit / PRG (UI-7)
- [ ] JS: disable the submit button on `submit` (`seats.js`, `combo.js`, checkout views);
- [ ] PHP: after `$erfolg`, `umleitung(seite('seats', ['screening' => …, 'ok' => 1]))` and render the success alert from the query flag (no re-POST on refresh).

---

## 5. Exit gates for every UI task

- DOM assertions green (`php dev_and_test/tests/test_dom_render.php` — new, `08` §4.4): `<title>`, `<h1 class="ch-title">`, nav landmarks, seat form fields (`seats`, `screening`, `modus`), poster `loading="lazy"`, no unclosed tags.
- Screenshot / DOM evidence attached to the task report. **"Looks fine" is not evidence.**
- Static breakpoint check: no new `@media` threshold outside the documented set without updating §3.

