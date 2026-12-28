# UI/UX Redesign — Kinoplan, Kassensystem (POS) & Simulation Hub

> **Status:** PLAN deliverable (analysis + execution plan, no code edits yet).
> **Scope:** `?seite=admin_schedule` (Kinoplan), `?seite=admin_pos` (Kassensystem), `dev_and_test/simulations/` (all simulators + control surfaces).
> **Design system:** CINEHAUS Dark Luxury (`ch-*`, `app/assets/css/tokens.css`, `docs/architecture/guidelines/DESIGN_SYSTEM.md`).
> **Baseline:** Rev. 81 · **Language:** English (docs/code) · UI strings DE/EN via `__t()`.
> **Slice protocol:** `docs/reference/workflows/05-vertical-slice-protocol.md` (8 gates) · file cap 350 lines (`AGENTS.md` §2d).

## 0. Routing & Activated Roles (TEMPLATE LIBRARY)

| Task type (`roles/_routing_matrix.md` §1) | Activated persona(s) |
|---|---|
| Flows / layouts / components / a11y | `design-ux/senior-ui-ux-designer.md` |
| Design system / brand / visual audit | `design-ux/lead-designer.md` |
| Feature coding / refactor | `engineering/senior-software-engineer.md` |
| Pipeline / automation scripts (sim hub API, `simctl.sh`) | `engineering/senior-devops-engineer.md` |
| Documentation / ADR | `quality-docs/senior-documentation-specialist.md` |

Tier **T3** default set (`_routing_matrix.md` §2) applies. Blueprint: `blueprints/testing/layout-regression.md`. No additional skills required (i18n stays on the existing `__t()` helper).

---

## 1. Current State & Pain-Point Audit (As-Is)

### 1.A Kinoplan — `?seite=admin_schedule` (page → controller → view)

Files: `app/pages/admin_schedule.php` (13 L), `app/controllers/admin_schedule.php` (filters, conflict check, Gantt raster), `app/views/admin_schedule.php` (304 L), `app/views/_schedule_timeline.php` (100 L).

| # | Finding (verified in code) | Location | Severity |
|---|---|---|---|
| KP-1 | Create-form stacks 6 fields vertically inside `.ch-form{max-width:640px}` (`Film`, `Saal`, `Special/Deal`, `Datum`, `Uhrzeit`); no 2-column grid, vertical space wasted on wide admin monitors. | `views/admin_schedule.php` L120–157 | High |
| KP-2 | Submit `"Im Kinoplan anlegen"` sits below all fields at form width, visually disconnected from inputs. | L156 | Medium |
| KP-3 | Hall filter is a `<fieldset>` of inline-styled checkbox labels (`style="margin-right:.75rem"`), wrapping vertically — no pill bar. | L53–62 | Medium |
| KP-4 | `"Mehrsaal-Filme"` badge strip (`.ch-stack-inline` + `.ch-badge`) has no scroll/truncation; long hall lists wrap the toolbar. | L105–112 | Medium |
| KP-5 | **Timeline Gantt uses a page-local `<style>` block with light-theme literals**: `#d8d8d8` cell borders, `#eeeeee` grid lines, `#1f6feb` bars, `#c62828` conflict, `#fafafa` empty rows → bright white grid clashing with the dark UI; violates the token-only rule (`tokens.css` header). | `_schedule_timeline.php` L86–100 | **Critical** |
| KP-6 | Showtime bars carry only title + time in `title="titel · HH:MM"`; no occupancy %, no hall colour, no full-detail tooltip. | `_schedule_timeline.php` L71–76 | Medium |
| KP-7 | Two extra sort `<select>`s (`Sortieren nach`, `Reihenfolge`) crowd the top filter bar. | L74–94 | Low |

### 1.B Kassensystem — `?seite=admin_pos`

Files: `app/views/admin_pos.php` (458 L — over cap), partials `_pos_bar_modal.php` (42 L) / `_pos_receipts_modal.php` (93 L), `app/assets/css/pos.css` (189 L), `app/assets/css/pos_workspace.css` (> 400 L — over cap), `app/assets/js/pos_workspace.js`, shell wiring in `app/includes/header.php` L40–66 and `footer.php` L13–19, tokens in `tokens.css` L90–110 / L172–185.

**Verified fact:** the POS is already a **standalone shell** (`header.php` emits its own `<html>…<body class="ch-pos-body"><main class="ch-pos-main">` and returns; `footer.php` closes it). **The public website footer is NOT rendered on `admin_pos`.** The real defect is the forced **light theme** and its low-contrast styling.

| # | Finding (verified in code) | Location | Severity |
|---|---|---|---|
| POS-1 | **POS renders in LIGHT theme**: `header.php` L46 emits `<html lang="…" data-theme="light">` (Rev. 69 Slice 2) and `tokens.css` L149–198 swaps canvas to `#f4f6fb` / surfaces to `#ffffff`. Result: dated, flat light-gray webpage, not a CINEHAUS dark-luxury box-office terminal. | `includes/header.php` L45–46, `tokens.css` L149–198 | **Critical** |
| POS-2 | Top bar is a flex row of `.ch-pos-stat` boxes; **no single semantic status pill** (`Kasse geöffnet` / `geschlossen`). The open-register form is an unstyled inline input+button. | `views/admin_pos.php` L16–68, `pos_workspace.css` L10–31 | High |
| POS-3 | `.ch-pos-main{max-width:1280px}` — terminal does not use full viewport on 1440–1920 px. | `pos.css` L17–21 | Medium |
| POS-4 | **Seat states are low-contrast**: `--belegt{background:transparent;border-style:dashed}` and `--gesperrt{background:transparent;color:var(--ch-pos-muted)}` (+ faint `color-mix 14 %/18 %` tints in L387–388). Hard to distinguish at box-office glance; legend swatches equally faint. | `pos_workspace.css` L158–165, L383–400 | **Critical** |
| POS-5 | `LEINWAND` is only a `3px` red top border on a pill (`.ch-pos-leinwand`), no illuminated curve/glow. | `pos_workspace.css` L124–134 | Medium |
| POS-6 | Cart summary `.ch-pos-cart__zeile` has **no `font-variant-numeric: tabular-nums`** (only receipts table L380–381 has it); digits jitter as seats/snacks change; `Gesamt` has no high-contrast emphasis. | `pos_workspace.css` L248–253 | Medium |
| POS-7 | Pay buttons are flat solids (`--ch-pos-pay-bar-bg:#34d399`, `--ch-pos-pay-karte-bg:#60a5fa`); `Warenkorb leeren` has the same footprint as pay actions. | `pos_workspace.css` L256–260, `tokens.css` L103–106 | Medium |
| POS-8 | **Two overlapping POS stylesheets** (`pos.css` + `pos_workspace.css`, both loaded in `header.php` L54–56) re-define the same classes (e.g. `.ch-pos-sitz`, `.ch-pos-cart`), making overrides order-dependent. | `includes/header.php` L54–56 | Medium |

### 1.C Simulations — `dev_and_test/simulations/` (+ control surfaces)

Verified inventory: `simctl.sh` (104 L; `DIENSTE=(paypal stripe credit_card mail)`, host ports 8181–8184), `paypal/server.py`, `stripe/server.py`, `credit_card/server.py`, `mail/server.py` (HTTP + SMTP 2525), `_common/http_base.py`, `_common/fake_data.py`, `services/pos_payment_simulator/server.py` (presets `auto|approved|declined|timeout|insufficient_funds|random_realistic`), `pos_terminal_state.json` (`{"karte":"ok","bar":"ok"}`). Existing control surfaces: CLI `simctl.sh`, desktop `dev_and_test/tools_dev/cinehaus_control_gui.py` (customtkinter; sidebar + compose switches + docker log tail), web read-only `admin_containers` via `docker_proxy.py` (no start/stop — by design, `AGENT.md` §4).

| # | Finding (verified in code) | Location | Severity |
|---|---|---|---|
| SIM-1 | **No unified web dashboard** — status only via terminal (`simctl.sh status` → `LÄUFT`/`stopped`) or the Tk desktop GUI; no grouped browser view of all simulators. | `simctl.sh` L90–93 | High |
| SIM-2 | **No logical grouping** — flat `DIENSTE` array; `pos_payment_simulator` is a separate compose service, not in `DIENSTE`, so it has no shared lifecycle entry. | `simctl.sh` L24 | Medium |
| SIM-3 | **No combined-scenario runner** — only `--alle` (start/stop everything); no subset presets, no sequential vs parallel choice. | `simctl.sh` L76–88 | High |
| SIM-4 | **No live progression/metrics UI** — no progress bars, no per-simulation KPI, no streamed dark log console in the browser. | — | High |
| SIM-5 | POS terminal outcome is a raw JSON file toggled via CLI flags (`--set-pos-karte`, `--set-pos-bar`) or the Tk GUI; no browser toggle with visual state. | `pos_terminal_state.json`, `README.md` L45–58 | Medium |
| SIM-6 | Simulator mocks expose only JSON API (`/api/health`, `/api/fake_data`, `/api/zahlung`) — no human-readable status page. | `paypal/server.py` etc. | Low |

---

## 2. Target UI/UX Architecture & Unified Design Alignment

**Unified rule:** Kinoplan, POS and the Simulation Hub consume `ch-*` tokens only; no colour literals. `luxury.css` is additive and already restyles `.ch-card`, `.ch-btn--primary` (gilded gradient), `.ch-kpi` — new components must reuse these primitives (`ch-card`, `ch-btn`, `ch-badge`, `ch-input`, `ch-table`, `ch-kpi`, `ch-qf__chip`, `ch-empty`, `ch-modal`).

### 2.A Kinoplan redesign
- **Compact 2-column form toolbar** `.ch-kinoplan-filterbar`: grid `minmax(0,1fr) minmax(0,1fr) auto` at ≥ 960 px (single column below); field pairs `Film`/`Saal`, `Special`/`Datum`, `Uhrzeit` + inline primary button in the same row.
- **Hall pill bar** `.ch-kinoplan-saal-pills`: horizontally scrollable pill chips (checked = `is-active` = accent fill + white text) replacing the checkbox fieldset.
- **Collapsible badge bar** `.ch-kinoplan-badges`: `<details>` + horizontal scroll strip; each badge keeps `title` with the full hall list.
- **Dark weekly timeline** `.ch-zeitplan` moved from the inline `<style>` into `kinoplan.css`: dark surfaces, `--ch-zeitplan-grid-line` hour grid; showtime cards `.ch-zeitplan__block` with `border-left:3px solid <hall colour>`, occupancy mini-bar, full tooltip (`Film · HH:MM · Saal · belegt/gesamt · %`); conflict = `--ch-color-error` outline + hatched bg; empty rows `--ch-color-surface`.
- Hover detail: CSS `title` first (no JS dependency); optional `data-tooltip` deferred.

### 2.B Kassensystem (POS) redesign — "Real Cinema Box-Office Terminal in High-Contrast Dark UI"
- **Drop `data-theme="light"`** in `includes/header.php` L46 → default dark tokens apply; the light overrides in `tokens.css` remain for a future opt-in.
- **Full-viewport terminal shell**: `.ch-pos-main{max-width:none;padding:var(--ch-space-2)}`, `.ch-pos-shell{min-height:100dvh}`; 3-column grid `minmax(260px,320px) minmax(0,1fr) minmax(300px,360px)`.
- **Terminal top bar** `.ch-pos-header`: brand left; **status pill** `.ch-pos-status-pill` (`--ch-pos-status-open` / `--ch-pos-status-closed`, dot + label, pill radius, `aria-live="polite"`); visible-bordered `Startbestand (€)` input (`inputmode="decimal"`); actions right (`Belege & Transaktionen`, `Tagesabschluss speichern & Kasse schließen`, `← Management-Interface`).
- **Left pane** (`Filme & Vorstellungen`): `Heute | Morgen | Alle` pills + date picker; each showtime card `.ch-pos-vorstellung` gets an **occupancy bar** `.ch-pos-occ` (`role="progressbar"`, aria-valuenow/min/max; colours `--ch-pos-occupancy-low/med/high`) and a bordered `FSK` badge.
- **Center pane** (`Saalplan` / `Snacks & Getränke`): illuminated `.ch-pos-leinwand` curved arc (gradient + `--ch-pos-leinwand-glow`), uppercase letterspaced label; seat buttons `.ch-pos-sitz` 2.6 rem (≥ 44 px touch) with **4 unmistakable states** — `Frei`, `Ausgewählt`, `Reserviert`, `Verkauft` (see §3.2); legend swatches mirror the states exactly; snack grid keeps grouped chips toolbar on dark surfaces with per-group accent top border.
- **Right pane** (`Warenkorb` receipt panel): itemised lines (name / tariff `<select>` or qty stepper / price right, all `tabular-nums`), dashed separators, sticky `.ch-pos-cart__summen` (`Netto`, `USt.`, bold high-contrast `Gesamt` in `--ch-font-size-xl`, `#ffffff`), large paybar (`Barzahlung` = success surface, `EC / Karte` = info surface, dark `--ch-pos-pay-ink` text), `Warenkorb leeren` as smaller ghost/danger-outline.

### 2.C Simulations Hub & Grouped Multi-Simulation Runner (`dev_and_test/simulations/`)
- **New web hub** `dev_and_test/simulations/sim_hub.php` — standalone dark page with its own minimal `<head>`, consuming `app/assets/css/tokens.css` + new `sim_hub.css` (no framework, no CDN).
- **Logical groups** in `sim_groups.json`: *Payments & Checkout* (`paypal`, `stripe`, `credit_card`, `pos_payment_simulator`), *Ticket Booking & Seat Locking* (seat-hold scenario), *POS & Box Office* (`pos_terminal_state`, `pos_payment_simulator`), *System/Load & Full E2E* (`mail`, combined E2E).
- **Interface**: group tabs → simulation cards with status badges (`Idle` `#9ca3af`, `Running` `#60a5fa`, `Success` `#34d399`, `Failed` `#f87171`, `Queued` `#f5c518`); multi-select checkboxes; **Combined Scenario presets** (bundle + `Sequential`/`Parallel` toggle); `Run` / `Stop` via `sim_hub_api.php` → `simctl.sh --json`; **live monitor** with per-simulation progress bars (`role="progressbar"`), pass/fail counters, combined KPI tiles (`.ch-kpi`), and a dark log console (`--ch-sim-log-bg` `#0f1320`, `--ch-sim-log-text` `#c8d0dc`, monospace); all controls ≥ 44 px.
- `simctl.sh`: additive `--json` output flag + `scenario <name> [--parallel]` command (backward compatible; ≤ 150 L).
- `pos_terminal_state.json`: browser toggle (Karte/Bar: `ok|reject|timeout`) via the API with live badge feedback.

---

## 3. CSS Token Mapping & Contrast Contract

### 3.1 Surface elevation tiers (dark, all WCAG 2.1 relative-luminance checked)

| Tier | Token(s) → value | Text colour | Contrast |
|---|---|---|---|
| 0 canvas | `--ch-color-bg` `#0b0e14` · `--ch-kinoplan-bg` `#0d1117` · `--ch-pos-shell-bg` `#0a0d14` · `--ch-sim-bg` `#0d1117` | `#eef1f8` / `#f0f3f8` | **17.0:1** (`#eef1f8` on `#0b0e14` 17.08 documented) |
| 1 panel | `--ch-color-surface` `#141926` · `--ch-pos-panel-bg` `#12151f` · `--ch-sim-surface` `#161b22` | `#f0f3f8` | **16.4:1** / **15.5:1** |
| 2 card | `--ch-color-surface-2` `#1d2434` · `--ch-pos-card-bg` `#1a1e2e` · `--ch-sim-surface-2` `#21262d` | `#f0f3f8` | **14.9:1** / **13.7:1** |
| 3 input / log | `--ch-pos-input-bg` `#222738` · `--ch-sim-log-bg` `#0f1320` | `#f0f3f8` / `#c8d0dc` | **13.3:1** / **11.9:1** |
| border subtle | `--ch-kinoplan-border-subtle`, `--ch-pos-border-subtle`, `--ch-sim-border` = `rgba(148,163,184,0.20)` | — | visible 1 px on every tier |
| border strong | `--ch-kinoplan-border-strong`, `--ch-pos-border-strong` = `rgba(148,163,184,0.40)` | — | active / focused boxes |

Secondary metadata stays `--ch-color-muted` (`#9aa3b5`, documented **7.62:1** on bg, ≥ 4.5:1 on all surfaces). Primary `--ch-color-text` (`#eef1f8`, **15.52:1** on surface). Add utility `.ch-num{font-variant-numeric:tabular-nums}` and apply it to all prices, timers, counters, occupancy and KPI values.

### 3.2 New tokens (append to `tokens.css` `:root`; light-theme block gets matching overrides only where a light opt-in is kept)

| Token | Value | Use | Measured contrast |
|---|---|---|---|
| `--ch-kinoplan-bg` | `#0d1117` | Kinoplan canvas | 17.0:1 with `--ch-color-text` |
| `--ch-kinoplan-border-subtle` / `-strong` | `rgba(148,163,184,.20)` / `.40` | form, pills, badge strip borders | — |
| `--ch-zeitplan-grid-line` | `rgba(148,163,184,.12)` | Gantt hour grid | — |
| `--ch-zeitplan-block-bg` | `#2563eb` | showtime bar (replaces `#1f6feb` literal) | white text **5.2:1** |
| `--ch-pos-shell-bg` | `#0a0d14` | full-viewport POS canvas | — |
| `--ch-pos-panel-bg` | `#12151f` | column panels | 16.4:1 |
| `--ch-pos-card-bg` | `#1a1e2e` | cards, showtime tiles | 14.9:1 |
| `--ch-pos-input-bg` | `#222738` | inputs, selects | 13.3:1 |
| `--ch-pos-border-subtle` / `-strong` | `rgba(148,163,184,.20)` / `.40` | panel & active borders | — |
| `--ch-pos-status-open` / `-closed` | `#34d399` / `#f87171` | `Kasse geöffnet` / `geschlossen` pill | 10.1:1 / 7.0:1 |
| `--ch-pos-sitz-frei-bg` / `-border` | `#2a3040` / `#475267` | available seat | text **11.8:1** |
| `--ch-pos-sitz-gesperrt-bg` / `-text` | `#3a2f0a` / `#f5c518` (gold) | held (`Reserviert`) | **8.1:1** |
| `--ch-pos-sitz-belegt-bg` / `-text` | `#3a1416` / `#f87171` | sold (`Verkauft`) + hatch | **5.9:1** |
| `--ch-pos-occupancy-low` / `med` / `high` | `--ch-color-success` / `--ch-color-accent-gold` / `--ch-color-error` | occupancy bars | 10.1 / 11.9 / 7.0:1 |
| `--ch-pos-leinwand-glow` | `rgba(96,165,250,.30)` | screen arc glow | — |
| `--ch-sim-surface` / `-surface-2` | `#161b22` / `#21262d` | hub cards / inputs | 15.5:1 / 13.7:1 |
| `--ch-sim-status-idle/running/success/failed/queued` | `#9ca3af` / `#60a5fa` / `#34d399` / `#f87171` / `#f5c518` | status badges on `#161b22` | 6.8 / 7.6 / 10.1 / 7.0 / 11.9:1 |
| `--ch-sim-log-bg` / `--ch-sim-log-text` | `#0f1320` / `#c8d0dc` | dark log console | **11.9:1** |

`--ch-pos-pay-bar-bg` / `--ch-pos-pay-karte-bg` / `--ch-pos-pay-ink` already exist (`tokens.css` L103–106) — reuse unchanged; `color-scheme: dark` is already on `:root` (Rev. 81) so native date/time pickers render dark automatically.

### 3.3 Token rules
- No colour literals in `kinoplan.css`, `pos-enhanced.css`, `sim_hub.css` (acceptance grep = 0 hits).
- Dark/light parity: new `--ch-*` tokens live in `:root`; add light-block overrides only if a light opt-in must remain legible.
- Reuse primitives only: `.ch-card`, `.ch-btn(--primary|--small|--danger)`, `.ch-badge`, `.ch-input`, `.ch-table`, `.ch-kpi`, `.ch-qf__chip`, `.ch-empty`, `.ch-modal`.

---

## 4. Vertical-Slice Execution Plan (ordered, one slice per ACT turn)

Each slice follows `docs/reference/workflows/05-vertical-slice-protocol.md` (Analyze → Specify → Plan → Implement → Unit-test → Integration-test → Layout/UI-verify → Regression-check). No new slice starts while a gate is red. All edits diff-only; split files before extending them.

### Slice 1 — Kinoplan Form & Filter Toolbar
- **Files:** NEW `app/assets/css/kinoplan.css`; EDIT `app/views/admin_schedule.php` (L50–157); EDIT `app/assets/css/tokens.css` (add §3.2 Kinoplan tokens); check `app/includes/assets.php` `css_links()` and register `kinoplan.css` in the same link chain (no bundler).
- **Line budgets:** `kinoplan.css` ≤ 350; `admin_schedule.php` ≤ 350 (starts at 304 → move bulk to CSS).
- **Changes:** 2-col `.ch-kinoplan-filterbar`, hall pill bar `.ch-kinoplan-saal-pills`, inline primary button, collapsible `.ch-kinoplan-badges` strip.
- **i18n keys (DE/EN via `__t()`):** `ch_kinoplan_halls` ("Säle"/"Auditoriums"), `ch_kinoplan_multi_hall` ("Mehrsaal-Filme:"/"Multi-hall films:"), `ch_kinoplan_sort_by`, `ch_kinoplan_sort_order`, `ch_kinoplan_create` ("Im Kinoplan anlegen"/"Create in cinema schedule") — reuse existing strings where already present.
- **Acceptance:** `php -l app/views/admin_schedule.php` clean; `grep -cE '#[0-9a-fA-F]{3,8}' app/assets/css/kinoplan.css` = 0; `wc -l` caps hold; layout verified at 768/960/1440 px (gate 7).

### Slice 2 — Kinoplan Dark Weekly Timeline Grid
- **Files:** EDIT `app/views/_schedule_timeline.php` (delete inline `<style>` L86–100, add occupancy markup + richer `title`); APPEND `app/assets/css/kinoplan.css`; optional EDIT `views/admin_schedule.php` (pass occupancy/total if not already in `$b`).
- **Line budgets:** `_schedule_timeline.php` ≤ 150 (starts 100); `kinoplan.css` ≤ 350 total.
- **Changes:** dark Gantt surfaces, `--ch-zeitplan-grid-line` hour grid, hall-coloured left border on `.ch-zeitplan__block`, occupancy mini-bar, full tooltip (`Film · HH:MM · Saal · belegt/gesamt · %`), conflict hatched `--ch-color-error`, empty rows `--ch-color-surface-2`.
- **i18n keys:** `ch_zeitplan_conflict` ("Rot umrandet = Zeitkonflikt"/"Red outline = time conflict"), `ch_zeitplan_legend` ("Klassische Lineup-Ansicht…"), `ch_zeitplan_occupancy` ("Auslastung"/"Occupancy").
- **Acceptance:** `grep -nE '#[0-9a-fA-F]{3,6}' app/views/_schedule_timeline.php` = 0; block text on `--ch-zeitplan-block-bg` ≥ 4.5:1; `php -l` clean.

### Slice 3 — Dark POS Terminal Shell & Top Status Bar
- **Files:** EDIT `app/includes/header.php` L45–56 (remove `data-theme="light"`, keep the POS shell `return`, add `pos_enhanced.css` link); NEW `app/assets/css/pos-enhanced.css`; EDIT `app/assets/css/tokens.css` (§3.2 POS tokens); EDIT `app/views/admin_pos.php` L16–68 → extract to NEW `app/views/_pos_header.php`.
- **Line budgets:** `pos-enhanced.css` ≤ 350; `_pos_header.php` ≤ 120; `admin_pos.php` reduced (target ≤ 350 after Slice 4 split).
- **Changes:** dark theme; full-viewport `.ch-pos-main`; `.ch-pos-status-pill` (`aria-live="polite"`); grouped `Startbestand (€)` field; header actions.
- **i18n keys:** `ch_pos_status_open` ("Kasse geöffnet"/"Register open"), `ch_pos_status_closed`, `ch_pos_opening_float`, `ch_pos_receipts`, `ch_pos_management`.
- **Acceptance:** `php -l` clean on touched PHP; `bash dev_and_test/tests/e2e_admin_shell.sh` still 200; rendered POS HTML contains **no** `data-theme="light"`; `wc -l` caps hold.

### Slice 4 — High-Contrast POS 3-Column Seat Map, Snacks & Checkout Cart
- **Files:** SPLIT `app/views/admin_pos.php` → `_pos_left_col.php`, `_pos_center_col.php`, `_pos_right_col.php` (each ≤ 350; keep file under cap); APPEND `app/assets/css/pos-enhanced.css`; consolidate duplicate rules out of `app/assets/css/pos_workspace.css` (> 400 L, over cap) — split by concern (seat / snacks / cart) or fold into `pos-enhanced.css` after a grep for every `.ch-pos-*` class; EDIT `app/assets/js/pos_workspace.js` (occupancy bar + aria attrs; split into `pos_seatmap.js` + `pos_cart.js` if `wc -l` > 350).
- **Line budgets:** every touched PHP/CSS/JS ≤ 350.
- **Changes:** illuminated `LEINWAND` arc; 4 seat states per §2.B/§3.2; legend swatches; occupancy bars; snack dark grid; receipt cart with `tabular-nums`, emphasised `Gesamt`; paybar hierarchy; `Warenkorb leeren` demoted.
- **i18n keys:** `ch_pos_seat_free`, `ch_pos_seat_selected`, `ch_pos_seat_held`, `ch_pos_seat_sold`, `ch_pos_screen` ("Leinwand"/"Screen"), `ch_pos_cash` ("Barzahlung"/"Cash payment"), `ch_pos_card` ("EC / Karte"/"Card payment"), `ch_pos_clear_cart`, `ch_pos_net`, `ch_pos_vat`, `ch_pos_total` — the view already wraps these labels in `__t()`; keep the same DE/EN pairs.
- **Acceptance:** `php -l` clean on all views; seat-state contrast pairs meet §3.2; `wc -l` ≤ 350 each; `grep` for leftover duplicate POS selectors shows one definition per class.

### Slice 5 — Unified High-Contrast Dark UI for Simulations + Grouped Multi-Simulation Runner
- **Files:** NEW `dev_and_test/simulations/sim_hub.php` (≤ 350), NEW `dev_and_test/simulations/sim_hub_api.php` (≤ 350), NEW `dev_and_test/simulations/sim_groups.json` (≤ 350), NEW `app/assets/css/sim_hub.css` (≤ 350; served from `app/assets/css/` or a `dev_and_test/simulations/assets/` copy — decide at Analyze), EDIT `dev_and_test/simulations/simctl.sh` (add `--json` + `scenario <name> [--parallel]`, ≤ 150 L), EDIT `dev_and_test/simulations/README.md`.
- **Changes:** group tabs, simulation cards with status badges, multi-select, scenario presets, sequential/parallel, progress bars, KPI tiles, live dark log console; POS terminal state toggle.
- **i18n keys:** `ch_sim_hub_title`, `ch_sim_group_payments` ("Zahlungen & Checkout"/"Payments & Checkout"), `ch_sim_group_pos`, `ch_sim_group_booking`, `ch_sim_group_system`, `ch_sim_run_scenario`, `ch_sim_sequential`, `ch_sim_parallel`, `ch_sim_status_idle/running/success/failed/queued`.
- **Acceptance:** `bash -n dev_and_test/simulations/simctl.sh`; `php -l` on new PHP; a scenario start/stop is exercised end-to-end; `wc -l` caps hold; status-badge contrast meets §3.2.

---

## 5. File-Size Compliance (350-line cap, `AGENTS.md` §2d)

| File | Now | Action | Budget |
|---|---|---|---|
| `app/assets/css/kinoplan.css` | — | NEW | ≤ 350 |
| `app/assets/css/pos-enhanced.css` | — | NEW | ≤ 350 |
| `app/assets/css/sim_hub.css` | — | NEW | ≤ 350 |
| `app/assets/css/tokens.css` | 208 | append tokens only | ≤ 260 |
| `app/views/admin_schedule.php` | 304 | move markup bulk to CSS | ≤ 350 |
| `app/views/_schedule_timeline.php` | 100 | drop `<style>`, add markup | ≤ 150 |
| `app/views/admin_pos.php` | 458 | **split** → 4 partials | ≤ 350 total |
| `app/views/_pos_header.php`, `_pos_left_col.php`, `_pos_center_col.php`, `_pos_right_col.php` | — | NEW partials | ≤ 350 each |
| `app/assets/css/pos_workspace.css` | > 400 | **over cap** — de-duplicate + split | ≤ 350 each |
| `app/assets/js/pos_workspace.js` | `wc -l` first | split if > 350 | ≤ 350 each |
| `dev_and_test/simulations/sim_hub.php`, `sim_hub_api.php`, `sim_groups.json` | — | NEW | ≤ 350 each |
| `dev_and_test/simulations/simctl.sh` | 104 | extend | ≤ 150 |

Rules: diff-only edits; split **before** adding features; `wc -l` belongs in every slice's acceptance command.

---

## 6. Verification (regression / lint / contrast — run per slice)

```bash
# 1) syntax on touched PHP / shell
php -l app/views/admin_schedule.php app/views/_schedule_timeline.php \
       app/includes/header.php app/views/admin_pos.php app/views/_pos_*.php \
       dev_and_test/simulations/sim_hub.php dev_and_test/simulations/sim_hub_api.php
bash -n dev_and_test/simulations/simctl.sh
# 2) repo gates
python3 dev_and_test/tools_dev/code_audit.py            # must exit 0
bash dev_and_test/tests/quality_gate.sh                  # php -l sweep + audits
bash dev_and_test/tests/smoke.sh http://localhost:8081   # baseline 47/49 (2 known seat-data)
bash dev_and_test/tests/e2e_admin_shell.sh               # admin-shell routes 200
# 3) 350-line caps
wc -l app/assets/css/kinoplan.css app/assets/css/pos-enhanced.css \
      app/assets/css/sim_hub.css app/views/admin_pos.php app/views/_pos_*.php \
      dev_and_test/simulations/simctl.sh
# 4) token-only contract (no colour literals in the new CSS)
grep -nE '#[0-9a-fA-F]{3,8}' app/assets/css/kinoplan.css \
      app/assets/css/pos-enhanced.css app/assets/css/sim_hub.css
grep -nE '#[0-9a-fA-F]{3,6}' app/views/_schedule_timeline.php
```

**UI-verify (gate 7):** render `?seite=admin_schedule`, `?seite=admin_pos` and `sim_hub.php` at 360 / 768 / 1280 / 1920 px. Confirm: no white Gantt grid; POS HTML has **no** `data-theme="light"`; the four seat states are distinguishable at a glance; prices use `tabular-nums`; the §3.1–3.2 contrast table is the acceptance oracle.

---

## 7. Risks & Mitigations

| Risk | Mitigation |
|---|---|
| `admin_pos.php` (458 L) and `pos_workspace.css` (> 400 L) already exceed the cap | First commit of Slice 3/4 is split-only with green gates before any redesign diff |
| Two POS stylesheets define the same classes | Consolidate into `pos-enhanced.css`; delete duplicates from `pos_workspace.css` after class grep; keep one definition per class |
| Removing `data-theme="light"` shifts many POS colours | All POS colours flow through `--ch-pos-*` tokens; single `:root` change flips the theme; light overrides kept in `tokens.css` for a future opt-in |
| New `kinoplan.css` / `pos-enhanced.css` not linked | Verify `app/includes/assets.php` `css_links()` (Rev. 81 per-file `<link>?v=filemtime`, no bundler) before editing; register in the same chain |
| `sim_hub` would need Docker access from the web app | Use the `simctl.sh` CLI bridge (host shell) — keep `admin_containers` read-only contract (`AGENT.md` §4); no Docker socket in the app |
| Layout regression in admin shell | `e2e_admin_shell.sh` + smoke after every slice; no slice starts while a gate is red |
| Simulation hub reads a JSON state file | `pos_terminal_state.json` stays Dev/Test-only (never production); path unchanged |

---

## 8. Handoff to ACT MODE

1. Implement **Slice 1 only**; finish all 8 gates; report with the slice report (`docs/reference/workflows/05-vertical-slice-protocol.md` §7).
2. Update `docs/project/topics/OPEN_TOPICS_STATUS.md` (task register) and the docs index when Slice 1 is green.
3. Only then request approval for Slice 2 (and so on, one slice per turn).
4. Never start a slice while the previous one is red; stop after 3 consecutive failures and escalate (`AGENTS.md` §2d).