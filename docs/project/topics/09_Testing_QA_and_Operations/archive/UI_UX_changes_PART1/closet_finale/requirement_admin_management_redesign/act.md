# ACT — Admin & Management Page Redesign

> Source: [`../requirement_admin_management_redesign.md`](../requirement_admin_management_redesign.md)
> Status: ACT · 17.12.2026

## Preconditions

- [ ] `requirement_m3_design_system_branding.md` tokens/components ready.
- [ ] `e2e_admin_shell.sh` + `e2e_rbac.sh` baselines captured.

## Steps

### Phase 1 — Admin Page
1. **Shell:** redesign `includes/header.php`/`footer.php` admin shell (full-width, grouped nav with icons + active state, persistent header, breadcrumb/context line).
2. **Landing:** `admin_panel.php` KPI cards + quick links (reuse dashboard data).
3. **Sub-pages group by group** (gate after each): Overview → Catalog → Commerce → People → System → Integrations.
   - Consistent chrome: title, action bar, feedback banners (success/error), empty states.
   - Tables responsive (scroll/priority columns), consistent pagination/filters.
   - Forms: field groups, inline validation, CSRF preserved.
4. **A11y/responsive:** keyboard nav + `:focus-visible`; ARIA labels for icon-only actions; verify 360/768/1280/1920 px.

### Phase 2 — Management Page
5. Apply the shared shell/visual language to `management.php`; role-aware ordered task surface + rights list + AI area (areas from `verwaltung_bereiche`).

### Close-out
6. Update `docs/architecture/guidelines/DESIGN_SYSTEM.md`; extend `e2e_admin_shell.sh`; run all gates.
7. Handover: move the requirement to `project/requirements/requirement_admin_management_redesign/` + `completion_report.md`.

## Files to create / modify

- `kino/includes/header.php`, `footer.php` — admin shell
- `kino/pages/admin_*.php`, `controllers/admin_*.php`, `views/admin_*.php` — sub-pages
- `kino/pages/management.php`, `controllers/management.php`, `views/management.php` — Phase 2
- `kino/assets/css/tokens.css`, `components.css`
- `docs/architecture/guidelines/DESIGN_SYSTEM.md`
- `dev_and_test/tests/e2e_admin_shell.sh`

## Gates

| Gate | Expectation |
|---|---|
| `python3 tools/code_audit.py` | exit 0; no new SQL file |
| `bash dev_and_test/tests/e2e_admin_shell.sh` | all admin-shell routes 200 |
| `bash dev_and_test/tests/e2e_rbac.sh` | permission matrix unchanged |
| viewports 360/768/1280/1920 | no horizontal scroll |
| keyboard walk-through | focus-visible everywhere |

---

## Implementation status — Rev. 48 / 48.3 (18.12.2026, ACT pass)

### Implemented (Phase 1 + Phase 2)

- **Admin shell** (`kino/includes/admin_panel_shell.php`): `.ch-panel-header` + `.ch-breadcrumb` (CSS-only, inline `<style>` removed), `aria-current="page"` on active nav links, command-palette styles moved to `components.css`, focus restored on close.
- **Admin landing** (`kino/controllers|views/admin_panel.php`): actionable KPI cards (each links to the matching sub-page) + quick links + consistent page header.
- **Sub-page chrome**: breadcrumb/back link on `admin_statistics` + `admin_timeline`; `.ch-empty` empty states (films, schedule, vouchers, receipts, guestbook, employees, users); `.ch-frame` for the API view iframe; inline color literal in `admin_timeline` replaced by `.ch-text-danger`.
- **Management page** (`kino/views/management.php`): shared admin visual language — topbar with website ↔ admin switch, role badge, header, rights chips, task KPI cards, ordered area grid with status badges, AI area; empty-state fallback; full-width shell (`header.php`).
- **Tokens (M3)**: `--ch-color-on-accent`, `--ch-nav-bg`, `--ch-footer-bg`, `--ch-overlay-bg`, `--ch-btn-bg-hover`, `--ch-btn-primary-bg-hover`, `--ch-table-row-alt/-hover`, `--ch-hero-tint`, `--ch-logo-glow`; `components.css` and `cinehaus.css` are now free of color literals.
- **Docs**: `docs/architecture/guidelines/DESIGN_SYSTEM.md` component catalogue + token table extended.

### Rev. 48.2 updates

- Single language toggle button (DE↔EN) in header nav.
- Archiv removed from public navigation.
- Poster paths migrated to `media/poster` (backward compat maintained).
- `admin_films_archiv` direct nav entry added (Programmierung → Filmarchiv).
- `smoke.sh`, `e2e_admin_shell.sh`, `rbac_matrix.csv` updated.

### Rev. 48.3 — master prompt implementation pass

- `kino/includes/docker_client.php`: PHP 8.5 `curl_close()` deprecation guarded (`PHP_VERSION_ID < 80000`).
- Admin shell topbar (`admin_panel_shell.php`, `views/admin_panel.php`): Dev/Simulation badge + Container-Status button removed.
- Docker "Simulations-Testumgebung" widget removed from the `admin_panel` controller/view and the admin shell; `docker_status_widget.php` no longer referenced.
- `admin_nav.php`: `admin_containers` moved to **System & Integration** as a standard entry; dev-only "Dev & Simulation" group removed.
- Public nav (`header.php`): internal admin/management link removed from the main nav; staff links remain in the account dropdown.
- `program.php`: quick-filter bar above "Im Kino" (Tag · Format · Genre) — controller metadata + vanilla JS; controller adds `genres`/`tage` per film and `$genreOptionen`.
- `home.php`: three placeholder SVGs replaced by three `.ch-card` welcome cards.
- `components.css`: `.ch-qf*` styles (tokens only) + 44px coarse-pointer target.
- Docs: `UI_UX_SPECIFICATION.md`, `FINAL_AUDIT_REPORT.md`, `HANDOVER_RUNBOOK.md` in `Redesign_UI_UX/` (audit + runbook now under `../chats/`).

### Gate status

| Gate | Result |
|---|---|
| `python3 dev_and_test/tools_dev/code_audit.py` | ✅ static gate green |
| Python unit tests (115) | ✅ green |
| `bash dev_and_test/tests/e2e_admin_shell.sh` | ⚠️ UNVERIFIED (host gate: `php`, `docker` absent) |
| `bash dev_and_test/tests/e2e_rbac.sh` | ⚠️ UNVERIFIED (host gate: `php`, `docker` absent) |
| Responsive 360/768/1280/1920 px | ⚠️ UNVERIFIED (host gate: running stack) |
| Keyboard walk-through | ⚠️ UNVERIFIED (host gate: running stack) |

Runtime gates must be executed against a running stack — exact commands in [`../../chats/HANDOVER_RUNBOOK.md`](../../chats/HANDOVER_RUNBOOK.md).

---

## Rev. 48.4 — sidebar placeholder, full-viewport shell, unified management sidebar (18.12.2026)

- **Sidebar placeholder** (`admin_nav.php`): `admin_pos` → label `Kasse & Verkauf (coming soon)` directly beneath `Verwaltungspanel` in the `Start` group (master prompt §3/§4.4); subtle indicator via `.ch-panel-nav__link--soon` (italic, muted).
- **Route + page**: `Seite::AdminPos = 'admin_pos'` (`kino/index.php`), title map entry, `$adminShellRoutes`; registered in `seiten_recht_map()` as `dashboard.view` (fail-closed); new `kino/pages|controllers|views/admin_pos.php` renders the clean "coming soon" placeholder (`ch-empty` + quick links) — zero broken links / console errors when clicked.
- **Full-viewport shell** (master prompt §2.1): `kino/includes/header.php` adds `ch-container--panel` to `main` for panel routes; `cinehaus.css` Rev. 48.4 block gives `main` a flex column at `calc(100dvh - var(--ch-header-h))` with independent scroll for `.ch-panel-nav` (sidebar) and `.ch-panel-content` (workspace), no page-level scroll; mobile (`≤ 860px`) falls back to natural flow.
- **Management-Interface unification** (master prompt §2.2/§3): `views/management.php` now uses the same two-column `ch-panel-layout` shell with a sidebar built from `admin_nav.php`, filtered role-aware in `controllers/management.php` (`hat_rolle('mgmt') || hat_recht(seiten_recht_map()[…])` — mirror of `route_guard()`).
- **Tests updated**: `dev_and_test/tests/e2e_admin_shell.sh` (route list + `admin_pos`), `dev_and_test/tests/rbac_matrix.csv` (admin 200 / kasse 403).

---

## Rev. 48.5 — Management-Interface tab ownership & navigation restructuring (18.12.2026)

Executed `qwen3_6_plus_master_prompt.md` (§1 layout parity already satisfied by Rev. 48.4).

- **New `kino/includes/management_nav.php`** — the 12 operational tabs exclusively, grouping/order per master prompt §2: `Programmierung` (Filme, Filmarchiv, Kinoplan, Specials, Deals & Events) → `Vertrieb & Kasse` (Reservierungen, Gutscheine, Snacks & Getränke) → `Inhalte & Community` (Gästebuch / Rezensionen, News-CMS, Fotogalerie); `Verwaltung` group first with `Verwaltungspanel` and `Kasse & Verkauf (Coming Soon)` directly beneath (§3).
- **`kino/includes/admin_nav.php`** — trimmed to the retained Verwaltungspanel scope: `Start` (Verwaltungspanel), `Auswertung` (Statistiken, Vorführ-Zeitplan), `Benutzer & Rollen` (Mitarbeiter, Benutzer & Kunden), `System & Integration` (Einstellungen, KI, Wissensbasis, API, Nextcloud, API-Ansicht, Container-Status). The 12 migrated operational tabs are removed from the Verwaltungspanel sidebar — routes stay valid (zero dead routes).
- **`kino/controllers/management.php`** — sidebar source switched to `management_nav.php`; role-aware filter retained (`hat_rolle('mgmt') || hat_recht(seiten_recht_map()[…])`). Data-driven "Bereiche": `$zielSeite['kasse'] = 'admin_pos'`, `$seitenRolle['admin_pos'] = 'mgmt'`.
- **`kino/includes/admin_panel_shell.php`** — `$mgmtTabSeiten` switch: route ownership is derived from `management_nav.php` (single source of truth), so migrated tab routes and the `admin_pos` placeholder render with the Management-Interface tab sidebar; retained routes keep the Verwaltungspanel nav. `titel_für_panel('admin_pos')` → `Kasse & Verkauf (Coming Soon)`.
- **Label capitalisation** — `Kasse & Verkauf (Coming Soon)` (master prompt §3) in `management_nav.php`, `titel_für_panel()`, `Seite::AdminPos::titel()` and `views/admin_pos.php`.
- **Static gates:** `python3 dev_and_test/tools_dev/code_audit.py` clean, 115 Python unit tests OK. Runtime gates remain UNVERIFIED (host gate: `php`, `docker` absent).

---

## Rev. 48.6 — "Verwaltung" → "Management-Interface" rebrand + standalone "Kasse & Verkauf" window (18.12.2026)

Executed `qwen3_6_plus_management_interface_master_prompt.md`.

- **Rebrand** — user-facing `Verwaltung` → `Management-Interface` across `kino/` (titles, h1, breadcrumbs, sidebar labels, command palette, i18n DE/EN); internal identifiers (`verwaltung_bereiche`) untouched.
- **`kino/includes/management_nav.php`** — group label `Management-Interface`; `admin_pos` entry label `Kasse & Verkauf` (no "(Coming Soon)").
- **`kino/index.php`** — `admin_pos` removed from `$adminShellRoutes` (standalone, no sidebar shell); `$navigation = false` for `admin_pos`.
- **`kino/includes/admin_panel_shell.php`, `kino/views/management.php`** — `admin_pos` nav links open in a new tab (`target="_blank" rel="noopener noreferrer"` + `aria-label`), plus management "Bereiche" Kasse link; `.ch-panel-nav__link--soon` removed (also `cinehaus.css`).
- **`kino/controllers/admin_pos.php` / `kino/views/admin_pos.php`** — prepared standalone overview: live `Kennzahlen (Live)` KPIs + `Auswertung & Statistiken` links; POS register modules pending; auth via existing PHP session (no separate POS login).
- **Static gates:** `python3 dev_and_test/tools_dev/code_audit.py` clean, 115 Python unit tests OK. Runtime gates remain UNVERIFIED (host gate: `php`, `docker` absent).
- **Follow-up cleanup** — shell nav `aria-label` → `Management-Interface-Navigation`; stale "coming soon"/`Verwaltung` comments fixed in `auth.php`, `smoke.sh`, `docker-compose.yml`, `stack_model.py`; zero `Verwaltung` strings left in code (docs keep historical wording).

---

## Rev. 48.7 — Admin-Interface refactoring (18.12.2026)

Executed `cinehaus_admin_interface_masterprompt.md`.

- **Global rename** — `Management-Interface` → `Admin-Interface` (DE) / `Admin Interface` (EN) across `kino/` (79 files; i18n pairs context-aware).
- **Unified dashboard** — `controllers/admin_panel.php` loads `admin_statistics.php` (charts/`stat_svg_*` helpers) and builds the `Vorführ-Zeitplan` dataset (today/tomorrow/date, capacity from `Platz`, occupied seats from `Res_beinh_Platz` excl. cancelled); `views/admin_panel.php` renders integrated `Statistiken` + `Vorführ-Zeitplan` sections; sidebar anchors `#statistiken` / `#vorfuehrungs-zeitplan`.
- **Bug fixes** — breadcrumb `Admin-Interface › Übersicht`; `mgmt` badge removed from the account chip; `.ch-input--search` width; sidebar scrollbar; `scroll-behavior: smooth`; route aliases (`admin`, `admin_interface`, `admin-interface`, `management_interface`, `management-interface` → `admin_panel`).
- **Static gates:** `python3 dev_and_test/tools_dev/code_audit.py` clean, 115 Python unit tests OK. Runtime gates remain UNVERIFIED (host gate: `php`, `docker` absent).

---

## Rev. 48.8 — Two interfaces, two names (18.12.2026)

Rev. 48.7 renamed *every* `Management-Interface` label to `Admin-Interface` — which merged two distinct pages under one name. Fix: the `management` route (`kino/views/management.php`, "Meine Rechte / Was ist jetzt zu tun? / Bereiche") is the **Management-Interface** again; the `admin_panel` route (`kino/views/admin_panel.php`, KPIs + Statistiken + Vorführ-Zeitplan) keeps the **Admin-Interface** name.

- **`kino/views/management.php`** — breadcrumb `<span aria-current="page">` and `<h1>` → `Management-Interface` / `Management Interface`; topbar link to `admin_panel` keeps `Admin-Interface`.
- **`kino/index.php`** — `<title>` for the `management` route → `Management-Interface – CINEHAUS`.
- **`kino/includes/header.php`** — account dropdown entry for `seite('management')` → `Management-Interface` (next to the `Admin-Interface` entry for `admin_panel`).
- **`kino/views/admin_pos.php`** — back-link to `seite('management')` → `← Zurück zum Management-Interface`.
- **`kino/views/admin_api_view.php`** — button for `seite('management')` → `Management-Interface` (removes duplicate "Admin-Interface" buttons).
- **Static gates:** `python3 dev_and_test/tools_dev/code_audit.py` clean, 115 Python unit tests OK. Runtime gates remain UNVERIFIED (host gate: `php`, `docker` absent).

---

## Rev. 48.9 — Dashboard sections moved into the Management-Interface (18.12.2026)

`Kennzahlen (Live)`, `Statistiken` and `Vorführ-Zeitplan` migrated from the Admin-Interface (`admin_panel`) into the Management-Interface (`management`).

- **New `kino/includes/statistics_lib.php`** — shared SQL/SVG helpers extracted from `controllers/admin_statistics.php` with no role gate: `stat_zahl()`, `stat_euro()`, `stat_summe()`, `stat_umsatz_verlauf()`, `stat_top_filme()`, `stat_svg_balken()`, `stat_svg_verlauf()`. `controllers/admin_statistics.php` now only `require_once`s it (same queries, same SVG output).
- **`kino/controllers/management.php`** — builds the dashboard data: `$kpi` (6 live KPI cards), `$umsatzAchs` / `$topFilme`, and the `Vorführ-Zeitplan` dataset (`$zeitplanTag` / `$zeitplanDatum` / `$zeitplanZeilen` with capacity from `Platz`, occupied seats from `Res_beinh_Platz` excl. cancelled, status `laeuft|geplant|ausverkauft|beendet`, plus `$saalAuslastung`).
- **`kino/views/management.php`** — renders the three sections above "Meine Rechte": `Kennzahlen (Live)`, `Statistiken` (`id="statistiken"`), `Vorführ-Zeitplan` (`id="vorfuehrungs-zeitplan"`); day switcher posts `seite=management`; "Vollständige Statistiken öffnen" (`stats.view`), "Bearbeiten" (`screenings.manage`) and "Buchungen ansehen" (`bookings.view`) are permission-gated; sidebar anchors `#statistiken` / `#vorfuehrungs-zeitplan`.
- **`kino/includes/management_nav.php`** — new group `Auswertung` (`Statistiken`, `Vorführ-Zeitplan`) right after `Admin-Interface`.
- **`kino/controllers/admin_panel.php` / `kino/views/admin_panel.php`** — KPI block, `require_once admin_statistics.php`, Vorführ-Zeitplan dataset and the three sections removed; the Admin-Interface now shows grouped navigation + `Schnellsuche` + `Schnellzugriff` (sidebar links point to the dedicated pages again, no dashboard anchors). Intro text updated.
- **Static gates:** `python3 dev_and_test/tools_dev/code_audit.py` clean, 115 Python unit tests OK. Runtime gates remain UNVERIFIED (host gate: `php`, `docker` absent).

---

## Rev. 48.10 — Vorführ-Zeitplan under "Programmierung" (18.12.2026)

- **`kino/views/management.php`** — the integrated `Vorführ-Zeitplan` section was removed again (only `Kennzahlen (Live)` + `Statistiken` stay on the Management-Interface); sidebar anchor map now only maps `admin_statistics → #statistiken`; heading `Saal-Auslastung (heute, in %)`.
- **`kino/controllers/management.php`** — timetable dataset (`$zeitplanTag`, `$zeitplanDatum`, `$zeitplanZeilen`, status logic) dropped; `Saal-Auslastung` is computed with a single `GROUP BY a.ID_Saal` query for today (`$auslastungRez`).
- **`kino/includes/management_nav.php`** — `admin_timeline` (`Vorführ-Zeitplan`) moved from group `Auswertung` to `Programmierung` (right after `Kinoplan`); `Auswertung` keeps `Statistiken`.
- **`kino/views/admin_panel.php`** — intro text: "Kennzahlen und Statistiken stehen im Management-Interface, der Vorführ-Zeitplan unter Programmierung."
- **Static gates:** `python3 dev_and_test/tools_dev/code_audit.py` clean, 115 Python unit tests OK. Runtime gates remain UNVERIFIED (host gate: `php`, `docker` absent).
