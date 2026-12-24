# Requirement Rev. 25 — Client order "Neu_Kunde_Anfforderung.txt"

> **Status:** In implementation (Rev. 25, December 2026)
> **Source text:** `Neu_Kunde_Anfforderung.txt` (preamble: high typo proportion;
> each point is interpreted and documented below.)
> **Languages:** English (main body) + English summary at the end (convention 7).

---

## A. Opening hours on the website

- Configurable text via `Konfiguration.oeffnung_zeit_text` (e.g. "Mon–Fri 2–11 pm,
  Sat/Sun/holiday 12–11 pm; cinema box office 30 min. before the first screening until
  30 min. after the last screening"), maintained under Administration → System → "Opening hours".
- Display globally in the page footer (every page) + note on the contact/imprint line.

## B. News page: RSS right + further cinema feeds

- The RSS section "Latest news from the web" moves on wide screens to the
  **right column** (CSS grid: main news left, RSS aside right; mobile below).
- Extended source maintenance: in addition to the existing list (`rss_quellen`) a second
  seed block `rss_quellen_zusatz` (JSON) with cinema feeds DE+EN (editor can
  switch any source off or delete it at any time). `rss_news_holen()` mixes both lists.

## C. Extend user information + assign customer ID

- New profile fields (optional, GDPR-minimal): **phone, birth date, street, ZIP, city**.
  Maintenance in the account (profile form) + optional capture at registration omitted
  (registration stays minimal; extension deliberately in the account).
- **Customer number (`KundenNummer`, Rev. 24) becomes visibly assigned:** display in the own
  account, column in the administrator user list (mgmt) — thus every booking/invoice
  is unambiguously assignable to a customer ID.
- Admin user list additionally shows phone/city (mgmt only).

## D. Film offerings: current + upcoming films

- Start page gets a section **"Soon / Upcoming premieres"**: active films
  with future `Premiere` date, sorted ascending (max. 6), with premiere badge
  and link to the film detail page.

## E. Seasonal specials (Christmas, Easter, autumn/Halloween) + categories

- Research result: cinema programs structure seasonal themes typically via
  tags/categories (family/kids/adults) + seasonal event weeks
  (Christmas classics like "Die Hard" marathon, Easter cinema spring, Halloween horror
  nights, autumn/spring film series). Implemented with low modeling effort:
- Schema: `Special.Saison` enum(weihnachten|ostern|herbst|halloween|other) +
  `Special.Zielgruppe` enum(alle|kinder|familie|erwachsene).
- **Local SVG icons** (project convention: no external files/CDNs): small
  seasonal badge graphics are generated in code (`includes/season.php::saison_badge()`),
  displayed in specials/deals lists and in the admin.
- Audience badge (kids/family/adults) as text badge next to the season icon.
- Seed examples for the three seasons are created with the migration (admin maintains further).

## F. Knowledge base + chatbot extension

- **6 new Markdown knowledge files** (`kino/knowledge/*.md`: cinema technology/IMAX & sound,
  projector/screening daily life, popcorn & combo culture, film history compact,
  hall acoustics & light, cinema operations KPIs) + CLI importer
  `kino/cli/import_knowledge.php` writes them idempotently into `WikiArtikel` (upsert per title)
  — from there the existing RAG pipeline indexes them for the chatbot.
- **Chatbot:** The prompt chips become configurable: new endpoint branch in
  `chat_endpoint.php` (`?aktion=vorschlaege`, GET) delivers `Konfiguration.ki_chat_vorschlaege`
  (JSON list); `chat.js` loads them and falls back to the previous default chips.
  Maintenance under Administration → System → "Chat quick questions".

## G. More test data (approx. 40–50)

- `cli/seed_sim_test_data.php` gets the option `--benutzer=N` (default 0, recommendation 45):
  creates N test customers (ID range 300+, with customer numbers) including bookings with the complete
  receipt pipeline (payment/invoice/PDF/mail simulation). Existing `--anzahl` keeps working.

## H. Offers/user pages: central overview

- The new **admin panel** (section I) contains cards with live counters
  (users, open bookings, revenue 7 days, vouchers) — the central overview of
  existing customers/offers; the public account page additionally shows own bookings
  compactly (existing account structure remains, numbers added).

## I. Admin area: classic panel with link navigation + structure

- Research result: "classic" administration panels (phpMyAdmin, Webmin,
  classic cPanel) follow a proven pattern: **left, persistent link column**
  with grouped function links + right content area + header row with
  context information. Exactly this pattern is implemented without a new wedge/axis:
- **New page `admin_panel`** (`?seite=admin_panel`, mgmt): classic two-column
  layout — left the complete, grouped navigation of ALL previous
  administrator functions (takes over and extends the Rev. 11.3 groups), right
  a start area with KPI cards, quick access and function search field
  (pure CSS/JS, no external lib). All existing admin_* pages remain
  and are reachable via the panel ("migration" = central aggregation,
  no risky rewrite of the single pages).
- Detail planning as its own MD: `docs/02_architecture_and_design/admin_panel_planning.md`.
- **Back and forth between website and administration:** prominent duo in the navigation —
  in the public nav for mgmt "Admin panel", in every admin page
  "← Back to website" (same tab, PRG-safe).
- Statistics improvements: all chart titles get supporting captions
  (unit/period/total value), axis/bar values remain hover-available (Rev. 21).

## J. Film screening schedule as bar view (Gantt)

- Research result: cinemas classically plan "line-ups" per hall/screen over days —
  visualization as **time axis bar per hall** (week view), blocks = screenings,
  width = runtime (+ break buffer), position = start time; conflicts (overlaps in
  the same hall) immediately visible.
- Implementation: new page `admin_zeitplan` — week grid (7 days × hour 9 am–midnight),
  rows = halls, screening blocks absolutely positioned (percent layout, inline CSS),
  click on block → editing in the program planner; previous/next week navigation;
  conflict blocks outlined red. Pure read/planning view; changes deliberately run
  over the existing edit forms (data integrity).

## K. Swagger-like API docs with test access

- Project condition "no external CDNs" excludes Swagger-UI-via-CDN. Therefore:
  **dependency-free interactive API docs** under `kino/api/docs/index.php` —
  endpoint lists (derived from the router), parameter forms, token field,
  "Try it" button (fetch against `index.php?endpunkt=…`), formatted JSON response.
  OpenAPI YAML remains the referencing source (`kino/api/openapi.yaml`).

## L. Process & docs (as always)

1. This detailed requirement MD first (done), 2. implementation,
3. doc extension everywhere: README highlight Rev. 25, current_state chapter,
   docs index, AGENT.md commands, planning doc for the admin panel, migration note.

---

## Acceptance criteria (short list)

1. `php -l` clean across all changed files; migration idempotent.
2. Opening hours visible in the footer and changeable in the admin.
3. News RSS right (desktop) + additional feeds activatable.
4. Account shows customer number + new profile fields; admin list shows customer number.
5. Start page lists upcoming premieres; season badges in specials with SVG.
6. `import_knowledge.php` creates 6 articles (second run without duplicates); chat chips
   admin-controlled with fallback.
7. `--benutzer=45` creates 45 test customers with receipts; panel/planner/API docs reachable
   (mgmt or locally); statistics with captions.

---

## English Summary

**Rev. 25 implements the client's follow-up order (`Neu_Kunde_Anfforderung.txt`):**

- **Public site:** configurable opening hours in the global footer; news page RSS moved
  to a right-hand column with additional German/English cinema feeds (second managed
  source list); homepage section for upcoming premieres; seasonal specials (Christmas /
  Easter / Halloween-autumn) with code-generated local SVG badges and audience-group
  tags (kids / family / adults) after category research; six new knowledge-base Markdown
  files imported via a new CLI (idempotent upsert into `WikiArtikel`) plus
  admin-configurable chat quick-question chips with built-in fallback.
- **Accounts:** richer optional profile fields (phone, birth date, street, city), and the
  customer number from Rev. 24 is now visibly assigned — shown in the customer's account
  and in the admin user list (plus phone/city columns).
- **Administration:** new classic two-column management panel page (`admin_panel`) with a
  persistent grouped link navigation covering every existing admin function, KPI cards,
  quick access and a filter box (no external libraries); clear back-and-forth switching
  between public site and admin area; statistics charts gained explicit captions/labels.
- **Screening planner:** new week Gantt view (`admin_zeitplan`) — one row per hall, blocks
  positioned by start time and runtime, overlap conflicts highlighted red, click-through
  to the existing edit form (research-backed classic lineup planning model).
- **API:** dependency-free interactive "swagger-like" documentation with try-it forms at
  `kino/api/docs/` (Swagger-UI via CDN would violate the no-external-assets rule;
  `openapi.yaml` remains the reference spec).
- **Test data:** seeder option `--benutzer=N` (recommended 45) creates test customers
  including the full booking/receipt simulation pipeline.
- All conventions kept: requirement MD first, migrations idempotent (root SQL +
  `cinehausdb.sql`), no external dependencies; this document is fully in English.