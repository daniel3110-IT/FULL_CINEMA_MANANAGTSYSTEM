# UI/UX & Layout Audit — Rev. 57 / Rev. 58 (Static / Structural)

> Method: source + CSS inspection and grep audits. Rendered pixel checks:
> `UNVERIFIED (host gate: browser)` — owner should spot-check 360/768/1280/1920 px.

## 1. Full-width layout system

- `header.php`: `$vollBreite = $panelShell || str_starts_with($aktivRoute, 'admin_') || $aktivRoute === 'management'`
  → every `admin_*` + `management` route gets `ch-container--full` (width 100%,
  `max-width: none`, clamp gutters).
- `.ch-container--panel` flex column with `calc(100dvh - var(--ch-header-h))`;
  `.ch-panel-layout` grid `280px minmax(0, 1fr)`; independent sidebar/content scroll.
- Rev. 57 fix: `.ch-container--panel .ch-form { max-width: none; }` (forms no longer
  capped at 640 px in the workspace).
- Narrow-box regression check: the 1100 px `ch-container` only applies to public pages.

## 2. API-Ansicht (Admin-Interface)

| Before | After (Rev. 58) |
|---|---|
| `.ch-frame` 72vh iframe, no endpoint overview | `.ch-api-frame` height `calc(100dvh - header - 150px)`, `min-height: 420px`; expandable `<details class="ch-api-item">` list of 16 endpoints parsed read-only from `api/docs/index.php`; monospace `.ch-api-url` curl examples; fallback "In neuem Tab öffnen" button |

## 3. Merged Kinoplan + Vorführungs-Zeitplan (`admin_schedule`)

- Two collapsible `<details class="ch-card ch-details-card">` panels:
  `#kinoplan` (open by default) and `#zeitplan`; summary shows counts/date range.
- Persistent top filter bar `.ch-filterbar`: Säle checkboxes (`saal[]`) + Film
  select (`film`) + Filter/Reset + Bearbeitungsmodus toggle — applies to BOTH panels.
- Multi-hall badges: `.ch-badge` per film with >1 hall (`Titel · N Säle (… )`).
- Edit mode: `modus=bearbeiten` → per-row inline form (Uhrzeit, Saal, Special,
  Speichern/Abbrechen); delete keeps confirm dialog (static text via `$loeschFrage`).
- Gantt: week nav (Vorwoche/Folgewoche/Diese Woche) inside `#zeitplan`;
  partial `_schedule_timeline.php`; bars clickable → edit mode.
- State persistence: `localStorage` `ch_sched_kinoplan` / `ch_sched_zeitplan`;
  `#zeitplan` hash auto-opens the panel (redirect from `admin_timeline` lands here).

## 4. Reservierungen

- Default view: "Alle Reservierungen (N)" flat table (50/page, pagination nav
  preserving filters) with top filter bar: q (name/email/#), status select,
  von/bis date inputs, Filtern + Zurücksetzen.
- Classic per-screening seat-map view and per-user overview wrapped in collapsed
  `<details class="ch-card ch-details-card">` — zero data loss, less initial noise.
- GET-based filters (no JS dependency; bookmarkable URLs via `seite()` helper).

## 5. Accessibility & responsive (static observations)

- Semantic `<details>/<summary>`, `<fieldset>/<legend>` for hall checkboxes,
  labels bound to inputs (`for`/`id`), `aria-label` on navs/pagination.
- Existing `@media (pointer: coarse)` ≥ 44 px touch targets still apply (ch-btn etc.).
- `.ch-filterbar` wraps on narrow viewports (`flex-wrap: wrap`).
- Gantt table keeps `min-width: 900px` inside `.ch-table-scroll` (horizontal scroll
  by design, unchanged from Rev. 25).

## 6. Known cosmetic notes

- Q-06: inline `<style>` in `_schedule_timeline.php` retains hex literals (token
  pass pending).
- Q-01: redirect permission edge is a UX/authorisation issue, not layout.
- Rendered verification pending on owner host (browser gate).
