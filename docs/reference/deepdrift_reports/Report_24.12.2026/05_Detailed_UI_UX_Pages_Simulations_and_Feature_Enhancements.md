# 05 — Detailed UI/UX, Pages, Simulations & Feature Enhancements

> **Wave:** Deepdrift Audit · 2026-12-24 · Rev. 85 · English. Specifications only — no UI code
> changed in this audit. Design system: `docs/architecture/guidelines/DESIGN_SYSTEM.md` (binding),
> `app/assets/css/*` (15 files), `app/assets/js/*` (15 modules), i18n via `__t('DE','EN')`.

## 1. Design-system state

| Asset | State | Observation |
|---|---|---|
| `tokens.css` / `components.css` / `layout.css` / `base.css` / `utilities.css` | `ch-*` component system in use | consistent, keep |
| `cinehaus.css` + `cinehouse.css` + `luxury.css` | Rev. 83/84 brand layers coexist | **brand naming drift** (`CINEHAUS`/`CineHouse`/`CineHaus`) — unify visible brand copy + one brand CSS source |
| `pos.css` + `pos_workspace.css` | POS workspace | keep `pos_workspace.css` as the POS-only sheet |
| `cinema_control.css` | Sim Deck / control center | reuse for consolidated group cards |
| `seating_chart.css`, `chat.css`, `consent.css`, `fonts.css` | domain-scoped | good separation |
| JS modules | `cinehaus, menu, reveal, toast, modal, consent, copyright, validate` global; `seats, pos_workspace, combo, gastronomie, chat, mgmt_chat, cinema_control` route-scoped | recommend explicit per-route lazy loading |

## 2. Global UX & accessibility improvements

1. **Unified page header pattern** (title + subtitle + primary action) across admin routes —
   today mixed headings/banners (`<h1 class="ch-title">` rule: only when not in admin shell).
2. **Consistent empty states** ("no entries yet + next action") on all list pages (films,
   reservations, webhooks, queue views).
3. **Loading & busy states** for JSON-driven widgets (sim deck auto-refresh, chat, search):
   skeleton or aria-live text, disable double-submit.
4. **Bilingual parity check** in CI: grep unwrapped static UI strings (`__t` audit script) —
   Rev. 83 made admin bilingual; enforce it.
5. **Focus management**: modal focus trap + return focus; visible `:focus-visible` ring on all
   `ch-btn` variants; skip-link to main content in header.
6. **Table ergonomics**: sticky header, numeric right-align, mobile card fallback at ≤768 px,
   keyboard row navigation in POS lists.
7. **Form validation**: inline hints before submit, server error summary with `aria-live`,
   password policy hint (min 10) everywhere it applies.
8. **Contrast & motion**: run `contrast-stress` sim colour pairs; respect
   `prefers-reduced-motion` for `reveal.js` and hover effects.
9. **Error envelopes**: human-readable messages mapped from `{error:{code,message}}`; never
   expose raw SQL state strings in UI.
10. **Search & filter retention**: keep filters in URL query (archive, reservations,
    employees) for shareable/bookmarkable states.
11. **Breadcrumbs in admin** (Management → Area → Record) with mobile collapse.
12. **Print stylesheet** for receipts/Bon and daily lists.
13. **Toast deduplication** (`toast.js`) — max 3, stacking bottom-right, aria-live polite.
14. **Timezone/date formatting helper** (server-side) for all timestamps; avoid mixed formats.
15. **Brand copy unification** (CINEHAUS public brand label + DE/EN tone; no three spellings).

## 3. Public pages — per-route improvements (33 routes)

| Route | Improvements |
|---|---|
| `home` | hero focus + "Coming 2027" badge retained; add live "today next showtime" card; CTA hierarchy: Program primary, Reservation secondary |
| `program` | date strip (today+6), genre/series filter chips, empty-day state with next available suggestion |
| `film` | poster + trailer + editions (Rev. 85 `ShowtimeEdition`) + badges (FSK, 4D/Atmos via `hall_tech`); showtimes as chips with time + hall |
| `screening` | availability hints (few seats left), seat-class price preview (server truth), group-CTA |
| `seating_chart` / `seats` | locked-seat countdown micro-label, wheelchair/legend always visible, keyboard seat nav, mobile zoom; integrate group blocks visually (already merged in POST) |
| `reservation` / `reservation_ticket` | step indicator, clear expiry timer, QR block with "save ticket" + print; error recovery keeps cart |
| `gruppenkino` | planner form with min-headcount validation + live price band; status lookup by code |
| `member` (tabs) | consolidate tabs order: Übersicht → CineClub → Pass → Merkliste → Sitzplätze → Journal → Gruppe → Profil; sticky sub-nav; empty states per tab |
| `account` | single profile card + security section (password, sessions), link to member area (RBAC-aware: staff never see membership CTAs) |
| `login` / `register` / `sso` | SSO button placement + `?local=1` keep-alive; password hints; rate-limit message via `aria-live` |
| `gastronomie` / `bar` | allergen/dietary pills (DE/EN), section anchors, opening-time block; preorder CTA → `bar` |
| `fanshop` (Rev. 85) | product grid + server-recomputed cart totals; size/variant picker; empty-cart state; order confirmation summary |
| `snacks` / `combo` | combo builder step hints, live price, snack availability badges |
| `vouchers` / `specials` / `deals` | card grid + validity badges + 1-click copy code; empty expiry handling |
| `news` / `faq` | DE/EN language badge, reading time, anchor TOC (faq); search filter |
| `gallery` / `accessibility` | lightbox keyboard nav; accessibility statement structured (headings, contact block) |
| `archive` | decade/chip filters + sorting (existing `archive_filters.php`), result count |
| `imprint` / `privacy` | consistent legal typography, last-updated stamp |
| `chat` widget | suggested prompts (`chat_vorschlaege`), typing state, transcript copy; a11y role log |

## 4. Admin / management pages — priority improvements

| Route | Improvements |
|---|---|
| `admin_pos` | barcode/keyboard focus order, split-pay summary legibility, offline indicator for payment sim, receipt reprint highlight, 0-state for empty cinema plan |
| `admin_schedule` | week grid density toggle, drag/keyboard move with confirm, conflict highlighting (hall tech mismatches), quick "duplicate week" |
| `admin_films` / `admin_films_archive` | server-side pagination + column sort, bulk badge edit, poster drop-zone with preview, ISBN/IMDb lookup box (`admin_imdb` link) |
| `admin_reservations` | status chips + filter presets (today, unpaid, group), inline detail drawer instead of full reload |
| `admin_accounting` (+config, receipts) | month switcher sticky, CSV export button placement, invoice state timeline, reconciliation hints (SEPA/DATEV sim status) |
| `admin_statistics` | interactive period selector, SVG charts consistent with member journal, "compare previous period" |
| `admin_iam` / `admin_employees` | role picker with permission-union preview (roles ∪ department), department badges, DE/EN labels everywhere |
| `admin_services` | instance cards (local/cloud badges, active toggle), sync log tail, "dry-run" buttons for orchestrator syncs |
| `admin_system` | split into tabs (status, logs, config, maintenance) — currently 853-line view; add server-time and queue counters |
| `admin_ai` / `admin_ai_chat` | model selector with health probe, banner for missing embedding model (exists), chat log RBAC notice |
| `admin_fanshop`, `admin_organizations`, `admin_halltech`, `admin_templates` | consistent list/detail layout, locale tabs DE/EN for bilingual fields, live template preview |
| `admin_containers` | **revive as read-only telemetry mirror**: show consolidated sim groups (when implemented) or deep-link to `cinema_control`; keep dev-only banner |
| `management` / `admin_panel` | single launcher grid grouped by domain (booking, people, money, tech, integration) with search box |
| `cinema_control` | see §5 — becomes the Unified Simulation Control Center |

## 5. Unified Simulation Control Center (spec for `cinema_control` + GUI parity)

1. **Group cards (6):** one card per `fcms-sim-*` container — group name, container state,
   uptime, worker count, events/min sparkline, per-worker status dots (idle/busy/fault).
2. **Worker telemetry table:** rows = sim functions (`cinema-control`, `paypal`, …),
   columns = state, events total, last event, last payload (expandable JSON), enable toggle.
3. **Batch controls:** Start/Stop/Restart group (via existing ContainerControl/CLI — web page
   stays read/trigger only for allowed dev actions), `/group/event` broadcast with payload
   template, `POST /reset` per worker / per group ("Chaos Reset").
4. **Scenario triggers:** presets (sold-out screening, payment outage, gate jam, projector
   overheat, webhook storm) = multi-sim event bundles dispatched in parallel; scenario log.
5. **Live logs:** embedded tail via Dozzle deep-link (dev) + `/metrics` poll (5 s, backoff 15 s
   on error); event ring-buffer viewer (last 100 per worker).
6. **Access & i18n:** permission-gated (existing `cinema_control` guard; dev/sim only),
   DE/EN labels via `__t`, `aria-live` for state changes, keyboard-navigable cards.
7. **GUI parity:** standalone `cinema_containercontrol` shows the same 6 groups (registry v2),
   same scenario presets (Tools → Scenarios), same metrics.

## 6. Workflow upgrades

- **Booking funnel:** persistent step header (Film → Vorstellung → Sitze → Daten → Zahlung),
  one-click "keep reservation" on session timeout notice, seat-hold countdown sync with `Sitzsperre`.
- **POS flow:** express mode (numpad-first), keyboard shortcuts list overlay, end-of-shift
  summary with Z-report link.
- **Group booking:** planner → share code → participant join view → split-pay status board.
- **Member onboarding:** welcome panel after first login (points, tier, next perk).
- **Staff onboarding:** admin-iam "role explainer" (what each role can see) from permission union.

## 7. New high-value features (prioritised)

| # | Feature | Value | Est. effort |
|---|---|---|---|
| F1 | Unified Simulation Control Center (§5) | high — sims become usable | 0w 1d 4h |
| F2 | Scenario presets + `/group/event` bundles | high | 0w 0d 6h |
| F3 | `admin_containers` telemetry revival (read-only) | med | 0w 0d 3h |
| F4 | Live search (movie/film) in header (Rev. 85 API exists) | med | 0w 0d 4h |
| F5 | Staff role explainer in `admin_iam` | med | 0w 0d 4h |
| F6 | POS express mode + shortcuts overlay | med | 0w 0d 6h |
| F7 | Ticket QR wallet/save + print stylesheet | low | 0w 0d 3h |
| F8 | `/metrics`-driven health widget in `management` | low | 0w 0d 3h |

## 8. Accessibility & responsiveness checklist (per touched route)

- [ ] Keyboard-only path (tab order, focus visible, no traps; modal returns focus).
- [ ] Colour contrast AA for text/controls; verify with `contrast-stress` sim palette.
- [ ] Labels/aria-live on dynamic regions (alerts, counters, chat log).
- [ ] 360 px / 768 px / 1280 px layouts; tables collapse to cards at ≤768 px.
- [ ] `prefers-reduced-motion` honoured; DE/EN toggle keeps state; dates formatted server-side.
- [ ] No membership CTAs for staff (RBAC visibility rule, AGENT.md §9.4).

## 9. Measurement

Layout checks stay manual per `workflows/03-testing-verification.md` + `blueprints/testing/layout-regression.md`
(three viewports + keyboard walk + DE/EN). Static checks extend `test_rev84_brand.py` /
`test_rev85_static.py` patterns (route↔nav↔view wiring; no duplicated CSS selectors).

## 10. Addendum — admin group controls, launcher, GUI stack ops, clone (2026-12-24)

### 10.1 Management UI: start/stop simulation groups (dev/sim only)

- New "Simulation Group Control" block inside `cinema_control` + launcher entry on
  `management`/`admin_panel`: one card per `fcms-sim-*` container with `Start`, `Stop`,
  `Restart`, `Reset state`, `Start all / Stop all`, live state badge, last action + audit link.
- UX rules: confirm dialog for stop-all, disabled states during action + 5 s poll, error toast
  on bridge failure, keyboard reachable, DE/EN via `__t()`, permission-gated (`cinema_control`)
  and hidden outside Dev/Test (env banner).
- `admin_containers` (deprecated, read-only) links to this block instead of duplicating it.

### 10.2 Launcher functions (Tools)

- Quick-launch tiles for operators: start/stop per group, open Dozzle log tail, trigger a
  scenario preset, open the standalone GUI. Same tiles appear in the ContainerControl Tools menu.

### 10.3 Docker stack manager in the GUI (all compose projects)

- Table of services across `cinehaus-dev`, `cinehaus-apps`, `cinehaus-quickdev`
  (`cinehaus-prod` view-only): project, service, container, state, ports, profile, actions.
- Actions per row: `start / stop / restart / delete` (confirm dialog + dry-run; delete disabled
  for prod projects) — supported by `actions.py` in `cinema_containercontrol`.
- **Clone**: duplicate a service definition (new name, port, `SIM_NAME`) into an operator
  overlay compose file; tracked compose files stay untouched.

### 10.4 Schema rename surfaced in the docs

See `DOCKER_AND_INFRASTRUCTURE.md` §8.3 + report 04 B-13 (rename slice, decision open).


