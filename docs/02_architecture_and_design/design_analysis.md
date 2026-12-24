# design_analysis.md — Layout/surface analysis & requirements for the new design

> Phase "Extension" item 6, December 2026. Starting point: as-is analysis of the current
> CINEHAUS surface (Rev. 10/11) + comparison orientation (Luxor-Filmpalast Nidderau as
> usability role model, no brand rights). Goal: **a tidied-up, calmer design** as
> a dedicated design refresh (requirement A6, wave W3).

## 1. As-is analysis (inventory)

### 1.1 Structure today
- **Header:** logo (88 px SVG) left, main nav (6 entries with icons), "Info" dropdown
  (hall plan, reviews, imprint), right: login/register or account/administration/logout
- **Login status bar:** separate, full row below the nav — shows on **every** page
  again who is logged in (duplicate of the nav)
- **Admin nav:** 11 flat links (films, program, reservations, snacks, specials & deals,
  vouchers, users, guest book, AI, knowledge, API & sync) — second bar above the content
- **Content:** `ch-container`, cards (`ch-card`), tables, forms, alerts — design system
  `ch-*` with tokens (`tokens.css`), OK consistent
- **Footer:** safety-net navigation + note lines
- **Chat dock:** floating icon bottom right on all pages

### 1.2 Findings / weaknesses
| # | Area | Finding |
|---|---|---|
| D-01 | Nav density | 6 main items + dropdown + account buttons + 2 bars (login bar, admin nav) → visual load especially in admin |
| D-02 | Duplicate | Login status appears twice (nav + status bar) |
| D-03 | Admin nav | 11 equal entries without grouping; "AI/knowledge/API" (system) mixed with domain modules |
| D-04 | Offers spread | Specials, deals, vouchers, snacks are 4 separate main nav items, although one cluster ("offers") |
| D-05 | Hall presentation | Currently black/white hall plans; new-build (A3) delivers color names — UI must master color coding (chip/dot) |
| D-06 | Poster area | Generator SVG posters (flat) — with real posters (A4) cards need fixed aspect ratio (2:3) + loading placeholder |
| D-07 | Mobile | Burger menu exists; admin nav wraps as a row on narrow screens → unclear |
| D-08 | Typography/hierarchy | `ch-title` + sections OK, but spacing partially inconsistent between admin/public pages |
| D-09 | Colors | Dark cinema theme exists; no explicit "hall color" system, no semantic status colors beyond badges; check color effect with real poster raster |
| D-10 | Chat dock | Covers footer elements partially on small screens; check position/size |

## 2. Target concept: "CINEHAUS Air" (tidied up)

**Guiding principles:** one row less in the header · clusters instead of lists · card before
table · color sparingly and semantically.

> **Implementation status Rev. 11.3:** D1 (account chip), D2 (nav clusters), D3 (admin groups) and
> D6 (token modernization) are **implemented in code** (`includes/header.php`,
> `assets/css/tokens.css`, `assets/css/components.css`). D4 (hall color chips) partially
> (combo/seats), D5 (card raster) open, D7–D10 open. Details: chapter 3.

### D1 — Header consolidation ✓ (Rev. 11.3)
Logo left; center: main nav; right: **account chip** (avatar/initial + name; dropdown with
my account, administration, logout) replaces login status bar AND account buttons. Guest:
"Login" button. → one row instead of three.

### D2 — Nav clusters (public) ✓ (Rev. 11.3)
`Program` · `Offers▾` (specials, deals, vouchers, snacks & drinks) · `Location▾`
(hall plan, directions/map, reviews) · `Info▾` (imprint, privacy, accessibility).
Active subpage stays visible (cluster underline).

### D3 — Admin nav in 5 groups ✓ (Rev. 11.3: as grouped `<details>` in the admin nav; combined dashboard page stays open)
1. **Programming:** films, cinema program
2. **Sales:** reservations, specials & deals, vouchers
3. **Catalog:** snacks
4. **House:** users, guest book
5. **System:** AI, knowledge, API & sync
Dashboard tiles with short status (e.g. "Knowledge: articles + index OK/ERROR" — directly
coupled to the embedding status from Rev. 11).

### D4 — Hall color coding (A3)
Every hall name gets a color dot (from `Saal.Name`/column `Saal.Farbe`); consistent in
program, hall plan legend, reservation, admin tables.

### D5 — Card raster instead of tables (start page/program)
Poster cards 2:3 with title, genre, FSK chip, "Trailer ▸" button (A4), next screening;
list view only for admin.

### D6 — Calm & rhythm ✓ (Rev. 11.3: `tokens.css` modernized — ink navy surfaces, softer radii/shadows, glow token; spacing raster unchanged)
One spacing raster (8-px token scale from `tokens.css`), max. 2 accent colors per view,
badges only semantic (available/booked/cancelled).

### D7 — Mobile
Admin nav as side drawer menu (instead of wrapping row); bottom sheet for filters;
chat dock revised (collapsed = 48 px, no footer overlap).

### D8 — Dark/default
Existing dark scheme kept; bright alternative as token set (second `tokens` file),
switch only after W3.

### D9 — Accessibility
Skip link (exists), visible focus, contrast check AA, screen reader labels for seat map
(SVG with `role="img"` + text alternatives per seat).

### D10 — Implementation as a phase
"Rev. 12 — Design refresh" after W2 (hall structure), before W4 (posters); all `ch-*` components
stay (no framework switch), only templates/tokens/nav structurally.

## 3. Acceptance criteria design refresh
- [ ] Header = one row (account chip replaces status bar)
- [ ] Public nav = 4 clusters (D2), admin = dashboard + 5 groups (D3)
- [ ] Hall color chips consistent everywhere (D4)
- [ ] Program as card raster 2:3 with trailer button (D5, combined with A4)
- [ ] Lighthouse A11y ≥ 90 on core pages; contrast AA
- [ ] Smoke tests (`dev_and_test/tests/smoke.sh`) adjusted for new routes/assets