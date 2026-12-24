# requirement_client.md — Requirements document client extensions (CINEHAUS Rev. 12)

> Created: December 2026 (takeover phase "Extension"). Source: client order.
> Format per requirement: description · business rules · acceptance criteria · priority · effort (S/M/L/XL).
> Cross-references: `design_analysis.md` (A6), `future_saas_cinema_website.md` (A8), `current_state.md` (fix basis).

---

## A1 — Owner change: Max Mustermann (priority: high, effort: S) — **✓ implemented (Rev. 11.1)**

**Requirement:** As owner/content-responsible, **Max Mustermann** takes the place
of "Daniel Buschmann & Sherjeel Ahmed".

**Ubiquity (all places):**
1. `README.md` → section "Owner / content-responsible"
2. `pages/imprint.php` (provider/imprint details; note: imprint must be legally
   complete — collect address, contact, possibly register details from Max Mustermann)
3. `includes/footer.php` / copyright references, if the owner is listed there
4. `test_credentials.md`: owner-specific mgmt account `weise@kino.de` (user ID 1) rename
   to **Max Mustermann** (name + email; deactivate or hand over old account)

**Acceptance criteria:**
- [ ] No more hits of "Daniel Buschmann"/"Sherjeel Ahmed" in README, imprint, footer, seeds
- [ ] Imprint shows Max Mustermann with complete contact data
- [ ] Audit entry `owner_geaendert` in `AenderungsLog`

---

## A2 — Combo packages: extension with more snacks & drinks (priority: high, effort: M)

**Requirement:** Combo packages must no longer be limited to a fixed snack selection;
customers can **add further snacks and drinks** to the combo package.

**Business rules:**
- Combo builder = base package (tickets) + any number of snack/drink positions
  (items from `Snack` catalog, category flag `kombifaehig` new)
- Count per position selectable (1–10); total price server-side (existing principle
  "never trust the client" kept)
- Optional discount rule: "combo discount X % on positions from N items" (maintainable in
  `Konfiguration`, e.g. `kombi_rabatt_prozent`, `kombi_rabatt_ab`), default: off
- Stock protection: inventory (`Snack.Bestand`) is checked with the booking (as today)

**Acceptance criteria:**
- [ ] Admin can flag snack items as "kombifaehig"
- [ ] Customer can add multiple snacks/drinks with quantity to the combo; price live server-side
- [ ] Booking transaction fails completely on stock overrun (rollback)
- [ ] Test: `seed_test_data.php` receives a combo example with 3+ positions

---

## A3 — Cinema new-build Frankfurt: hall structure (priority: high, effort: L) — **✓ implemented (Rev. 20: 9-hall schema with `Saal.Formate` — Red + IMAX = 2D+3D; 3D/lounge validation in admin_kinoplan; hall plan page with color coding + correct type labels; all 9 SVG seat plans generated)**

**Requirement:** The venue is depicted as a **new-build in Frankfurt am Main**:

| Groups | Count | Capacity | Equipment |
|---|---|---|---|
| Large halls | 3 × **80 seats** each | 80 | Each **2× couple seats** in classes **Loge & Komfort**; **one of the three large halls is an IMAX cinema** (2D **and** 3D screening) |
| Small halls | 4 × same size each | same | Only **one couple seat per hall: last row, center** |
| Luxury lounge halls | 2 × **25 seats** each | 25 | High-quality **armchairs/recliners with cushion/footstool**, as usual in luxury lounge cinemas; **only bookable for special events** |

**Hall names:** halls are **named after colors** (e.g. `Rot`, `Blau`, `Grün`, `Gelb`,
`Violett`, `Orange`, `Türkis`, `Gold` — 9 halls → 9 colors; lounge halls e.g. `Gold`/`Platin` feel).
Consequence: `Saal.Name` leaves the old schema "Black/White"; `tools/generate_halls.php`
generates SVG plans with color scheme per hall.

**Lounge research (core characteristics, as of 12/2026; web research only partially available —
info from industry standard, validate with equipment provider before implementation):**
- Recliner leather armchairs with footstool (ottoman), recline angle up to ~40°, seat distance ≥ 1.2 m
- Elevated/terraced seating rows (understood in the client order as "higher-side seats with
  cushions" → **elevated, comfortable lounge seat rows with upholstery**)
- Service tables, food/drink service in the aisle, decorative equipment (wall color/carpet)
- Booking unit often as **pair lounge armchair** (25 seats → approx. 12–13 double seats)

**Ubiquity in the system:**
- `Saal`: extend column `Typ`: `gross | klein | imax | lounge` (enum migration in `cinehausdb.sql`)
- `Platz`: new seat types/rules: IMAX hall with format flag (`2D|3D` per screening via
  `Auffuehrung.Format`), lounge halls with seat class `Lounge` (price class `Sitzklasse` new)
- Bookable: lounge halls only via "Specials/Events" (`Special.Kategorie` extend:
  `event_lounge`) or admin approval; normal program booking for lounge locked
- Film format/language: `Film.Format` (2D/3D, exists) + IMAX flag; screenings in IMAX hall
  only with `Format IN ('2D','3D')` matching films (validation in admin_kinoplan)
  (**Rev. 20 implemented:** `Saal.Formate` ENUM `2D|2D+3D` per hall instead of screening flag —
  Rot (hall 1) and IMAX "Violett" (hall 7) are 3D-capable; `admin_schedule.php` rejects
  3D films in all other halls and lounges only with special/deal assignment)

**Acceptance criteria:**
- [ ] `cinehausdb.sql` migrates to 9 halls (3 large/80, 4 small, 2 lounge/25) with color names + correct seat geometries
- [ ] IMAX hall marks 2D and 3D screenings differently in program/hall plan
- [ ] Couple seat distribution matches spec (large: 2× Loge + 2× Komfort; small: 1× last row center)
- [ ] Lounge halls only bookable in event context; prices per seat class
- [ ] Hall plan page + `generate_halls.php` show color names + color coding consistently (V4)

---

## A4 — Real film posters + trailer links (DE/EN) (priority: medium, effort: M)

**Requirement:** Instead of the code-generated SVG placeholders, **real film posters**
are displayed, linked with **trailer videos (German and English)**.

**Business rules:**
- `Film` gets columns: `PosterUrl` (or file under `assets/img/poster/` with fallback to
  generator SVG), `TrailerDeUrl`, `TrailerEnUrl` (YouTube IDs or direct links)
- Film detail page + poster gallery (home/program): poster with lazy loading; trailer as
  modal/embedded player — **privacy:** YouTube only after consent (dual mode,
  see `improvement_architecture_security.md` chapter 8), no data transfer to Google
  before consent
- **Legal notice (binding):** film posters are copyright-protected.
  Permissible sources: (a) **TMDB API** (The Movie Database — posters/trailers with attribution
  "This product uses the TMDB API but is not endorsed or certified by TMDB"), (b) official
  distributor press images with license, (c) own motifs. No hotlinks of foreign
  poster servers without permission. `tools/fetch_posters.php` (CLI) fetches poster/trailer IDs via
  TMDB and stores them locally (caching, attribution in footer).
- Upload fallback for manual posters: MIME whitelist (jpeg/png/webp), max. 2 MB,
  resize to 400×600 (C6).

**Acceptance criteria:**
- [ ] Every active film shows a real poster (or clearly marked placeholder fallback)
- [ ] Trailer button on film detail with DE and EN variant (missing variant is hidden)
- [ ] TMDB attribution in footer; API key only via env (`TMDB_API_KEY`)
- [ ] Fallback behavior documented: no key/network → generator SVG as today

---

## A5 — Multilingualism German/English + English films (priority: medium, effort: XL)

**Requirement:** In addition to German there shall be an **English translation**; English-language
films are also shown in **small halls and/or the luxury lounge halls**.

**Business rules:**
- i18n layer: all UI texts via language files (`includes/lang/de.php`, `en.php`);
  session/user language choice (`Benutzer.Sprache` enum de/en, default de);
  switch in the header (language chip); server language deterministic (never from `$_GET` without check)
- Content: `Film.Beschreibung`, hall/category names, snack names multilingual
  (`Film.TitelEn`, `Snack.NameEn` or similar columns; bulk maintenance under admin)
- Program logic: films with `Film.Sprache = 'OV'` (original version/English) are preferentially planned in
  **small halls and lounge halls**; admin_kinoplan warns on IMAX assignment of an
  OV film without 3D/format approval
- `Konfiguration` switch `sprache_aktiv` (en only activatable when translations are maintained)

**Acceptance criteria:**
- [ ] UI fully switchable to EN (no hardcoded German left in templates)
- [ ] Language choice persisted (account + session), AI chat answers in user language
- [ ] OV films are marked as "OV/EN" in the cinema program and preferentially assigned to small/lounge
- [ ] Admin can maintain German + English content per film/snack

---

## A6 — Layout/design revision (priority: medium, effort: L) — *see `design_analysis.md`*

**Requirement:** Review the revised layout and implement it as a **tidied-up new design** as
its own phase. Result of the analysis: `docs/design_analysis.md` (as-is assessment +
target requirements D1–D10). Implementation as **phase "Rev. 12 — design refresh"** after
A1–A3 (hall structure changes the surfaces the most).

**Acceptance criteria (surface):**
- [ ] Navigation clusters as in `improvement_architecture_security.md` V1–V3
- [ ] Calmer surface: login status in header, fewer simultaneous bars, consistent spacing (token-based)
- [ ] Hall color names (A3) visually encoded (color dot/chip in hall plan, program, admin)

---

## A7 — Archive or delete films (priority: high, effort: S) — **✓ implemented (Rev. 11.1: admin_films.php)**

**Requirement:** Films can be **archived** or **permanently deleted** from the active program.

**Business rules:**
- Archive: existing `Film.Aktiv = 0` (soft delete) → no longer in program/search/chat context;
  administration gets tab "Active / Archive" with "Reactivate"
- Delete: only possible without referencing `Auffuehrung`/`Res_beinh_Platz`/reservations
  (FK rule: `RESTRICT`); otherwise admin message with alternative "archive first,
  wait for reservations"; audit entry `film_geloescht`/`film_archiviert`
- Bulk actions in admin (archive/delete multi-selection) with confirmation dialog

**Acceptance criteria:**
- [ ] Admin can archive film (disappears from public page) and reactivate
- [ ] Delete attempt with existing reservations is rejected with explanatory message
- [ ] All actions audited; seed/smoke tests adjusted

---

## A8 — SaaS capability review (priority: medium, effort: research → see doc)

**Requirement:** Check which functions still need to be implemented so that CINEHAUS becomes
a **SaaS cinema website system**. Result: detailed doc
**`docs/future_saas_cinema_website.md`** (research Veezi/ShowBox/Tekmat, gap analysis,
multi-tenant architecture, roadmap, price/license options).

**Acceptance criteria:**
- [ ] Doc exists and is accepted by the client
- [ ] Resulting technical stories in the backlog (tenant-capable, onboarding, billing, central config)

---

## Implementation guideline (applies to all requirements A1–A8)

- **Icons:** only existing sprite icons or **code-generated** new ones in the existing style
  (`tools/icon_generator.php`); no external icon CDNs (details:
  `improvement_architecture_security.md` chapter 9).
- **Test data:** fictional data for tests/dev possibly generated via **fakenamegenerator.com** /
  **impressum-generator.de** — never productive; productive imprint = A1
  (Max Mustermann, real details).
- **AI default:** the global AI switch is **on** by default (Rev. 11); the
  chat widget thus appears out-of-the-box on all pages (emergency off stays in
  Administration → AI).

## Implementation status & doc adjustments (Rev. 11.1)

**Status after the implementation pass (details + live-test commands: `current_state.md` chapter 3a):**

| Requirement | Status | Note |
|---|---|---|
| A1 Owner Max Mustermann | ✓ implemented | README, imprint, test_credentials.md; **open:** collect real owner data (address/contact) and complete the imprint |
| A2 Combo extension | ✓ implemented (Rev. 11.2) | `Kombifaehig` flag (admin + server validation), combo discount "% from N items" (configuration), builder disables non-combo-capable items; discount default off (0 %) — activation in administration/DB |
| A3 Halls new-build | ✓ implemented (Rev. 20) | Schema/seeds (9 color-name halls, IMAX/lounge type, seat class 4, geometries 80/30/25, couple-seat rules) ✓; lounge booking lock ✓, IMAX/lounge badges ✓, `saal_farbchip()` ✓. **Rev. 20:** `Saal.Formate` (Red + IMAX = 2D+3D), 3D/lounge validation in `admin_kinoplan`, hall plan page with color coding + type labels (IMAX hall/luxury lounge instead of erroneously "small hall"), all 9 SVG seat plans (80/80/80 · 30×4 · 25×2) generated in `assets/img/halls/`. **Remaining:** `cinehausdb.sql` import + `generate_halls.php` run on the target DB (live verification) |
| A4 Posters/trailers (TMDB) | ✓ code implemented (Rev. 11.2) | DB columns, `tools/fetch_posters.php` (TMDB CLI, env `TMDB_API_KEY`), poster priority, trailer **click-to-load DE/EN** (GDPR dual mode), TMDB attribution in footer. **Remaining:** get API key + first fetch run |
| A5 Multilingualism | ○ open | |
| A6 Design refresh | ◐ core implemented (Rev. 11.3) | D1 account chip, D2 nav clusters ("Offers"/"Info"), D3 admin groups (5), D6 token modernization (`tokens.css`) are code; D4–D5, D7–D10 open (see design_analysis.md) |
| A7 Archive/delete | ✓ implemented | admin_films.php (reference check + audit) |
| A8 SaaS review | ✓ doc exists | `future_saas_cinema_website.md` incl. reconciliation chapter 7 |

**Important notes/adjustments from the implementation:**
- **AI default is now on** (`ki_aktiv='1'`): the chat widget appears out-of-the-box
  on all pages. Before production go-live mandatory: AI runtime reachable + embedding model
  set (`current_state.md` chapter 2.4), else the bot shows error bubbles instead of answers.
- **A3 migration observes booking history:** `Res_beinh_Platz` has no FK on `Platz`;
  old seat assignments remain preserved as history. The seat plan is reset deterministically via
  `cinehausdb.sql` — after the migration run `generate_halls.php` + `smoke.sh`.
- **Hall color names break external assumptions:** systems/API consumers that previously
  expected "Großer Saal 1/2" must switch (for SaaS: API versioning,
  see `future_saas_cinema_website.md` chapter 7).
- **Test data policy** (chapter 9 of the improvement doc): fakenamegenerator.com /
  impressum-generator.de only for test/dev instances (seed ranges); productive imprint
  = real A1 data from Max Mustermann.
- **Icons:** exclusively sprite icons or code-generated new ones (`icon_generator.php`).

## Sequence / phase plan (proposal, with status)

| Wave | Content | Status (Rev. 11.1) |
|---|---|---|
| W1 (immediately) | A1 owner, A7 archive/delete, embedding fix follow-ups (current_state 2.4) | ✓ A1/A7 implemented; embedding follow-ups (load LM-Studio model + set `ki_embedding_modell`) pending |
| W2 | A3 hall structure + A2 combo extension | ✓ A2 + A3 implemented (Rev. 20; remaining only live test on target DB) |
| W3 | A6 design refresh (design_analysis.md) | ◐ D1–D3+D6 implemented (Rev. 11.3: corporate design core); rest: D4 hall plan color coding, D5 card raster, D7–D10 |
| W4 | A4 posters/trailers (TMDB) | ✓ implemented (Rev. 12–14): local posters + DE/EN trailers, TMDB optional + keyless fallback sources |
| W5 | A5 multilingualism | ◐ partially (Rev. 17): DE/EN switch + news section bilingual; page-wide translation follows (roadmap in `requirement_i18n_news.md` chapter 6) |
| W6 | A8 SaaS expansion (future_saas_cinema_website.md) | ○ open (doc exists, reconciliation chapter 7) |

> **Addendum Rev. 17–19 (further client orders):** language switch + news CMS
> (`requirement_i18n_news.md`), admin dashboard + demo data + separate
> account views (Rev. 16), REST API extension (Rev. 15), secrets via
> `.env` + GitHub readiness (Rev. 18/19) — details: `current_state.md`
> chapters 3c–3f.