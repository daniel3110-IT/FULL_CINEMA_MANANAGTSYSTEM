# 05 — Frontend & UI Integration Audit

> **Wave:** Deepdrift Audit · **Date:** 2026-12-27 · **Baseline:** Rev. 107 (measured) · **Tier:** T3 · **Language:** English.
> **Scope:** component hierarchy, state management, routing, API client calls, payload mismatches, unused UI components. No code changes.

## 1. Rendering model (verified)

| Aspect | Implementation | Evidence |
|---|---|---|
| Paradigm | server-rendered PHP pages + vanilla ES-module JS; **no SPA, no bundler** | `app/index.php:588-597`; `docs/architecture/guidelines/CODING_GUIDELINES.md:33` |
| Page include | `pages/<route>.php` per enum case (112 pages) | `app/index.php:592` |
| Layout wrapper (public) | `includes/header.php` (491 lines) + `includes/footer.php` | `app/index.php:586-599` |
| Layout wrapper (admin) | `includes/header.php` + `includes/admin_panel_shell.php` for 53 shell routes | `app/index.php:535-587` |
| Active-panel contract | `$panelAktiv` assigned before any shell include (rev 42 fix) | `app/index.php:387`; `AGENT.md:131` |
| Admin view convention | sub-pages render `<h1 class="ch-title">` only outside the shell | `AGENT.md:131` |
| Standalone views | `admin_pos`, `admin_pos_bon`, `kiosk` disable navigation | `app/index.php:524-526` |
| Zero-auth kiosk shell | `display` renders its own HTML document | `app/index.php:501-504` |

## 2. Component inventory (measured counts)

| Layer | Count | Notes |
|---|---|---|
| `app/pages/` | 112 | 1:1 with enum routes; 97 delegate to controllers |
| `app/controllers/` | 96 | logic layer (Rev. 45 MVC split) |
| `app/views/` | 121 entries | partials use `_` prefix (e.g. `views/program/_liste.php`); nested dirs (`views/program/`) |
| `app/includes/` | 115 entries | shared partials + logic: `header.php`, `footer.php`, `admin_panel_shell.php`, `admin_nav.php`, `management_nav.php`, `mgmt_nav_categories.php`, `mgmt_meganav.php`, `panel_titles.php`, `ui_accordion.php`, `gastro_catalog.php` (352 lines), … |
| i18n | `includes/i18n.php` + `i18n_dictionary.php`; `__t('DE','EN')` | `AGENT.md:127`; `app/index.php:25-35` |

## 3. Static assets (measured)

| Type | Count | Notable files |
|---|---|---|
| CSS | **31** | `tokens.css`, `components.css` (**1,124 lines**), `layout.css`, `base.css`, `utilities.css`, `cinehaus.css`, `cinehouse.css`, `luxury.css`, `ch-theme.css`, `ch-home.css`, `ch-display.css`, `ch-galerie.css`, `ch-gallery.css`, `pos.css`, `pos_redesign.css`, `pos_stations.css`, `pos_workspace.css` (**400 lines**), `program.css`, `program_cards.css`, `seating_chart.css`, `management_center.css`, `mc_components.css`, `mgmt_nav.css`, `sim_containers.css`, `profile_modal.css`, `consent.css`, `gastro-shop-layout.css`, `chat.css`, `fonts.css`, `cinema_control.css`, `cinema_control_ui.css` |
| JS | **30** | `seats.js`, `program_filter.js`, `pos_workspace.js`, `pos_numpad.js`, `pos_stations.js`, `sim_containers.js`, `vector_map.js`, `display_engine.js`, `galerie_map.js`, `gallery_lightbox.js`, `gastronomie.js`, `shop_cart.js`, `combo.js`, `chat.js`, `mgmt_chat.js`, `mgmt_nav.js`, `mc_accordion.js`, `mc_nav_filter.js`, `profile_modal.js`, `modal.js`, `menu.js`, `consent.js`, `validate.js`, `toast.js`, `reveal.js`, `cinehaus.js`, `cinema_control.js`, `copyright.js` + 2 more |
| Media | `app/assets/img/` (posters, icons, seat plans), `app/media/gallery/` (3 SVGs deleted in working tree) | `git status --short` shows `D app/media/gallery/Cinehaus_*.svg` |
| Asset versioning | `?v=filemtime` pattern (Rev. 57) | `app/index.php:405-407` comment; `includes/assets.php` |

**Finding FE-01 (HIGH):** `app/assets/css/components.css` at 1,124 lines is 3.2× the 350-line cap; `pos_workspace.css` (400) also exceeds. Fix: split by component family (buttons/forms/cards/tables) into `components/*.css` imported in the asset order defined by `includes/assets.php`.

**Finding FE-07 (LOW):** brand/rename residue in CSS naming — `cinehaus.css` vs `cinehouse.css` coexist, plus 6 `ch-*` theme files and `luxury.css`. Fix: document the cascade order in `docs/architecture/guidelines/DESIGN_SYSTEM.md` and retire superseded files.

## 4. API client calls (frontend → backend map)

| Frontend module | Backend target | Route dispatch |
|---|---|---|
| `pos_workspace.js`, `pos_numpad.js`, `pos_stations.js` | POS JSON API (`pages/admin_pos_api.php`) | `admin_pos` + `?api` (`app/index.php:453-456`) |
| `sim_containers.js` | sim container JSON API (`pages/admin_sim_containers_api.php`) | `admin_sim_containers` + `?api` (`:482-485`) |
| `vector_map.js`, `galerie_map.js`, `gallery_lightbox.js` | gallery views (no JSON) | routes `gallery_vector_map` / `galerie` |
| `display_engine.js` | public display API (`pages/api_public_display.php`) | `api_public_display` (`:494-497`) |
| `chat.js` | `chat_status`/`chat_send` (`pages/chat_endpoint.php`) | `:426-430` |
| `mgmt_chat.js` | `chat_mgmt_send`/`chat_mgmt_status` | `:434-437` |
| `gastronomie.js` | gastro catalog partial (`app/views/gastro_catalog.php`, `includes/gastro_catalog.php`) | documented `docs/README.md:177-179` |
| `program_filter.js` | program date window `?tage=7|14|30` (Rev. 104) | `docs/reference/status_history/current_state.md` Rev. 104 row |
| `profile_modal.js` | profile modal fragment (`?modal`) | `:474-477` |
| `shop_cart.js` / `combo.js` | shop/combo pages (POST forms + CSRF) | CSRF contract `app/db.php:65-74` |
| `seats.js` | seat map (`seats` route; seat holds via `seats_lock.php`) | `app/controllers/seats.php` (465 lines) |
| Signage/craft admin JS (inline in views) | `admin_signage_api.php`, `admin_craft_api.php` | `:507-516` |

## 5. State management

| Layer | Mechanism | Evidence |
|---|---|---|
| User identity / role | PHP session (`session_start_secure`, 4 h persistence) | `app/includes/auth.php:74-80` |
| CSRF | session token via `csrf_token()` (32-byte hex) | `app/db.php:53-62` |
| Locale | `?sprache=de|en` + PRG redirect; `__t()` per string | `app/index.php:27-35`; `AGENT.md:127` |
| Filters / date window | URL query params (server-rendered) | program `?tage=` (Rev. 104) |
| POS film-select collapse | `sessionStorage` (documented Rev. 80) | `AGENT.md:125` (UNVERIFIED in code) |
| Consent | `consent.css` + `consent.js` (local store — UNVERIFIED) | asset names only |
| Client routing | none (server routes only) | no SPA |

**Finding FE-09 (MEDIUM):** API v1 payloads mix German field aliases (`Plaetze`, `Paarsitze`, `VorstellungenZukunft`, `SaalTyp`, `Tag`, `Buchungen`, `Umsatz`, `Stornos`) inside an otherwise English contract — violates the English-identifier mandate (`AGENT.md:154`) for new clients. Evidence: `app/api/index.php:344-351,360-361,385,468-470`. Fix: add English aliases in a v1.x additive change, deprecate German aliases per the established H-5 pattern.

## 6. Payload contracts (frontend vs backend shapes)

| Contract | Success shape | Error shape | Evidence |
|---|---|---|---|
| API v1 | `{filme:[…]}`, `{film:{…}}`, … | `{error:{code,message}}` **plus legacy** `{fehler,code}` | `app/api/index.php:58-65` |
| API v2 | JSON object / action result | `{error:{code,message}}` | `app/api/v2.php:39-43` |
| Internal API | `{data: …}` | `{error:{code,message}}` | `app/api/internal.php:13,33-37` |
| HTML fragments | `?modal` returns pure HTML (no layout) | — | `app/index.php:474-477` |
| CSV exports | pure CSV download | — | `app/index.php:461-470` |
| RSS | raw XML | — | `app/index.php:488-491` |

**Verification note:** a full per-field JS-consumer ↔ PHP-producer diff was not statically asserted in this cycle — treat field-level payload mismatches as **UNVERIFIED** and pin them with contract tests (the repo already ships `dev_and_test/tests/test_booking_contract_static.py` and `test_rev63_member_expansion_static.py` as the pattern).

## 7. Unused / abandoned UI candidates

| Candidate | Evidence | Status |
|---|---|---|
| `includes/ui_accordion.php`, `includes/talk_client.php`-driven UI | include exists; usage not grepped this cycle | UNVERIFIED — run `grep -rn "ui_accordion" app/` |
| `admin_containers` page (route `app/index.php:99`) | deprecated Rev. 58, read-only, no nav entry | documented deprecated (`SYSTEM_OVERVIEW_AND_SITEMAP.md:108`) |
| `cinehaus.css` vs `cinehouse.css` | coexistence (brand wave) | review for dead one |
| 15 legacy one-file pages | no controller delegation (report 04 §1) | presentation + logic mixed |
| 3 deleted gallery SVGs | `git status` shows `D app/media/gallery/*.svg` | confirm intent with human |

## 8. Findings register

| ID | Sev | Finding | Evidence | Fix |
|---|---|---|---|---|
| FE-01 | HIGH | `components.css` 1,124 lines | `app/assets/css/components.css` (wc 1124) | split into `components/*.css` |
| FE-02 | MEDIUM | `pos_workspace.css` 400 lines | `app/assets/css/pos_workspace.css` | split POS modules |
| FE-03 | MEDIUM | Inline JS/CSS blocks CSP | `app/includes/security.php:63-68` | nonce CSP (report 06 SEC-01) |
| FE-04 | HIGH | `views/admin_system.php` 853 lines | `app/views/admin_system.php` | split into partials under `views/admin_system/` |
| FE-05 | MEDIUM | `views/admin_ai.php` 570 lines | `app/views/admin_ai.php` | split into partials |
| FE-06 | MEDIUM | `views/admin_nextcloud.php` 352 lines | `app/views/admin_nextcloud.php` | split into partials |
| FE-07 | LOW | Duplicate/fragmented brand CSS naming | 31 CSS files (see §3) | document cascade; retire superseded |
| FE-08 | LOW | 15 legacy pages mix logic+presentation | report 04 §1 | migrate (H-1) |
| FE-09 | MEDIUM | German field aliases in API v1 JSON | `app/api/index.php:344-351,360-361,385,468-470` | additive English aliases, deprecate |
| FE-10 | LOW | Field-level payload mismatch audit not run | §6 note | add static contract tests |
