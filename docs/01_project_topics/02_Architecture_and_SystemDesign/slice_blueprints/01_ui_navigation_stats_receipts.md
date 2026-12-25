# Slice 01 — Navigation Layout, UI Cleanup, Unified Statistics, Receipt Preview & Page Speed (Rev. 59)

> **Workstream W1** · PLAN: `qwen/qwen3.6-plus` → ACT: `deepseek/deepseek-v4.1-flash-1214`
> Spec: [`../../01_Vision_and_Concept/05_topic_intake_queue.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5.1 · Tasks: [`../../01_Vision_and_Concept/06_active_tasks_and_checklist.md`](../../01_Vision_and_Concept/06_active_tasks_and_checklist.md) **T1.1–T1.9**
> Active roles: Discovery & Domain Analyst (layout inventory), Senior UI/UX Designer (layout spec),
> Backend Developer (cache + stats), FinOps Controller (token discipline).

## 1. Scope & non-goals

**In scope**
- Persistent `<aside>` sidebar for Management-Interface **and** Admin-Interface with a reserved
  `KI-Leiste` placeholder slot.
- Collapsible navigation groups and collapsible panels (`<details>/<summary>` — native, no JS).
- Management landing cleanup: keep "Meine Rechte (nur lesend)" clean, remove the
  `(alle – Management)` placeholder label, move "Was ist jetzt zu tun?" to the very top.
- Unified statistics view ("Kennzahlen (Live)" + "Statistiken" merged) with search/filter inputs,
  collapsible detail sections and deeper metrics.
- Receipts (`Belege / PDF-Vorschau`): multi-page navigation (`weitere Seiten`), realistic live
  print/PDF preview, inline layout controls next to the preview.
- Mitarbeiter page: modernised create/edit forms; collapsible **Mitarbeiter-Verzeichnis**.
- KI / Chatbot (`admin_ai`): fix broken typography, make every sub-panel collapsible.
- Page-speed work: static-asset caching headers (`Cache-Control`, `ETag`), deferred scripts,
  server-side fragment caching for statistics.

**Out of scope:** POS (slice 02), external links (slice 03), test credentials (slice 04); no new
frontend libraries, no SASS build step, no external CDNs (project rule).

## 2. Current-state inventory (verified anchors)

| Area | File | Verified state |
|---|---|---|
| Panel shell | `app/includes/admin_panel_shell.php` | `ch-panel-layout` (≈L182) → `<nav class="ch-panel-nav ch-card">` (L184) + `<div class="ch-panel-content">` (L206); topbar L53–66; command palette JS L119–180; title map `titel_für_panel()` L238–279; `admin_pos` opens in new tab L191–196 |
| Management nav | `app/includes/management_nav.php` | Groups: Start (`management`, `admin_pos` "Kasse & Verkauf" L25), Auswertung (`admin_statistics`), Programmierung (4), Vertrieb & Kasse (7), Inhalte & Community (3) |
| Admin nav | `app/includes/admin_nav.php` | Groups: Start, Benutzerverwaltung, System & Einstellungen |
| Management controller | `app/controllers/management.php` | `$aufgaben` "Was ist jetzt zu tun?" L51–87; `$meineRechteListe = $meineRolle === 'mgmt' ? ['(alle – Management)'] : …` **L88–91**; KPI L101+ |
| Management view | `app/views/management.php` | Section order: KPI (L42) → Statistiken (L60) → "Meine Rechte (nur lesend)" (L98) → "Was ist jetzt zu tun?" (L111) → KI-Werkzeug (L140) |
| Statistics | `app/controllers/admin_statistics.php`, `app/views/admin_statistics.php`, `app/includes/statistics_lib.php` | 15 raw `stat_*` SQL counters (controller L26–42); 5 inline-SVG charts; no cache, no filter |
| Receipts | `app/views/admin_receipts.php` | Flat table; PDF link `../receipt_preview.php?id=<ID_Rechnung>` (L53); no pages, no layout controls |
| Employees | `app/views/admin_employees.php` | Create form L38–80 (plain `<p>` + `<label>`), directory below (not collapsible) |
| AI page | `app/views/admin_ai.php` | Long sentinel-style paragraphs built from many `e(__t(...))` fragments (L14–63); `<section class="ch-card">` blocks not collapsible |
| Footer assets | `app/includes/footer.php` | `copyright.js` **no defer** (L82); `consent.js` defer (L83); `cinehaus.js` module (L84); `chat.js` module (L87); all `?v=filemtime` (L76–81) |
| Header assets | `app/includes/header.php` | `cinehaus.css?v=filemtime` + `consent.css?v=filemtime` (L26–28) |
| Front controller | `app/index.php` | `Cache-Control: no-store` for panel routes L230–235; `$adminShellRoutes` list L272–288; `$navigation = false` for `admin_pos` L259–263 |
| Query cache | `app/includes/query_cache.php` | `query_cache_holen($key, $ttl, $callable)` with tag prefix; `query_cache_invalidieren($tag)`; dir `app/cache/query` |
| Tokens | `app/assets/css/tokens.css` | `--ch-space-1..6`, `--ch-radius-*`, `--ch-color-*`; breakpoint contract 600/720/960/1024 px |

## 3. Target design

### 3.1 Sidebar `<aside>` + KI-Leiste slot (T1.1)

In `app/includes/admin_panel_shell.php` replace the plain `<nav class="ch-panel-nav ch-card">`
wrapper with an `<aside>` landmark that contains the nav **and** the reserved AI slot:

```php
<aside class="ch-panel-aside" aria-label="<?= e($panelName . '-Seitenleiste') ?>">
    <nav class="ch-panel-nav ch-card" aria-label="<?= e($panelName . '-Navigation') ?>">
        <?php /* existing group loop – unchanged markup, details-wrapped (T1.2) */ ?>
    </nav>
    <section class="ch-panel-ai-slot" id="ki-leiste" aria-label="<?= e(__t('KI-Leiste', 'AI bar')) ?>">
        <h2 class="ch-panel-nav__gruppe"><?= e(__t('KI-Leiste', 'AI bar')) ?></h2>
        <p class="ch-panel-ai-slot__hinweis"><?= e(__t('Platzhalter – folgt in einem späteren Schritt.', 'Placeholder – coming in a later step.')) ?></p>
    </section>
</aside>
```

CSS (add next to the existing `.ch-panel-layout` rule — grep `ch-panel-layout` in
`app/assets/css/components.css`; add only tokens, no hex):

```css
.ch-panel-layout { display: grid; grid-template-columns: 264px minmax(0, 1fr); gap: var(--ch-space-4); align-items: start; }
.ch-panel-aside { position: sticky; top: var(--ch-space-3); display: flex; flex-direction: column; gap: var(--ch-space-3); max-height: calc(100vh - var(--ch-space-5)); overflow-y: auto; }
.ch-panel-ai-slot { border: 1px dashed var(--ch-color-line); border-radius: var(--ch-radius-md); padding: var(--ch-space-3); color: var(--ch-color-muted); font-size: var(--ch-font-size-sm); }
@media (max-width: 960px) { .ch-panel-layout { grid-template-columns: 1fr; } .ch-panel-aside { position: static; max-height: none; } }
```

A11y gate: landmark `aside` + labelled `nav`; focus visible on links; no horizontal scroll at 960 px.

### 3.2 Collapsible navigation groups + panels (T1.2)

Use the project's established **native `<details>/<summary>`** pattern (see `app/includes/header.php`
nav dropdowns, L80–116) — works without JS and is CSP-friendly:

- Each nav group in the shell becomes
  `<details class="ch-panel-group" open><summary class="ch-panel-nav__gruppe">…</summary><ul>…</ul></details>`.
- The group containing the active route is always `open`; other groups default `open` on desktop.
- Optional persistence via `localStorage` key `ch-nav-open` (Rev. 58 precedent: schedule accordion state).
- Apply the same pattern to every `<section class="ch-card">` sub-panel on `admin_ai` (T1.8) and to
  the statistics detail blocks (T1.5): `<details class="ch-card" open><summary class="ch-card__title">…</summary>…</details>`.

### 3.3 Management header & action area (T1.3, T1.4)

- **`(alle – Management)` label:** in `app/controllers/management.php` L88–91 replace the
  placeholder with a real, sorted rights list for `mgmt` (e.g. `array_keys(rechte_laden(...))` union
  `array_values(seiten_recht_map())` de-duplicated) **or** an empty list (the view already shows the
  fallback text "Keine Einzelrechte hinterlegt – es gilt die Rollenhierarchie."). The literal string
  `(alle – Management)` must not appear in any output.
- Keep the section title `Meine Rechte (nur lesend)` unchanged.
- **"Was ist jetzt zu tun?" first:** in `app/views/management.php` move the
  `<section … aria-labelledby="mgmt-aufgaben-titel">` block (currently L111–134) directly after the
  `<?php endif; ?>` of the standalone-chrome guard (before the KPI section at L42). No controller change.

### 3.4 Unified statistics (T1.5)

- Merge landing "Kennzahlen (Live)" (L42) and "Statistiken" (L60) into **one** section
  `Kennzahlen & Statistiken` on `management`, keeping the link "Vollständige Statistiken öffnen".
- `admin_statistics` becomes the single deep view. Structure:
  1. **Kennzahlen** — reuse `$stat` (controller L26–42) and add deeper metrics computed in SQL only:
     average basket (`umsatz_30_tage / res_30_tage`), occupancy rate for today
     (booked seats / seat count per `Auffuehrung`), new customers (30 d), open reservations (today+future).
  2. **Suchfunktionen** — GET filter bar (`q` title/genre, `von`/`bis` ISO dates, `status`);
     every filter is applied with prepared statements (`LIKE` / `BETWEEN`) to the booking/revenue queries.
  3. **Einklappbare Bereiche** — each chart block becomes `<details class="ch-card">` (first `open`).
- Cache (T1.9): wrap the counter block in `query_cache_holen('stats:counter', 60, static fn () => …)`
  and each chart dataset with tag `stats`; invalidate with `query_cache_invalidieren('stats')`
  in every booking/checkout write path (web `controllers/seats.php`, POS checkout from slice 02).

### 3.5 Receipts: multi-page live preview + inline layout controls (T1.6)

- Detail view on `?seite=admin_receipts&vorschau=<ID_Rechnung>` (same route, no new enum case).
- **Preview:** A4 page mock styled from tokens (`--ch-color-surface*`, `--ch-color-text`,
  `--ch-color-line`), rendered server-side from the receipt data; page switcher
  `‹ Zurück · Seite 1/2 · Weitere Seiten ›` (`weitere Seiten` label, only when > 1 page).
  Reuse the existing viewer `app/receipt_preview.php` via iframe for the real PDF
  (`id=<ID_Rechnung>`); if it has no page parameter, add `&page=N` handling there.
- **Inline layout controls** (`.ch-preview-controls`, directly beside the preview):
  logo on/off, header line, footer note, font size, margin, paper width (58/80/A4).
  Persist as one JSON setting via the existing settings store (find the setter next to
  `konfiguration()` — grep `function konfiguration`); POST with CSRF; `audit('beleg_layout_geaendert', …)`.
- Acceptance: changing a control regenerates the preview and the stored PDF uses the new layout.

### 3.6 Employees & AI/Chatbot pages (T1.7, T1.8)

- **`admin_employees`:** rebuild the create/edit form on `ch-form`, `ch-form-row`, `ch-field`,
  `ch-label`, `ch-input` (already used in `admin_ai`); wrap the employee directory in
  `<details class="ch-card" open><summary>Mitarbeiter-Verzeichnis</summary>…</details>`.
- **`admin_ai`:** consolidate each broken paragraph into **one** `__t('DE','EN')` string per sentence
  (no mid-sentence fragments — removes stray spacing/line-break artifacts); wrap every
  `<section class="ch-card">` in `<details class="ch-card" open>` with a `<summary>` title.

### 3.7 Page speed (T1.9)

| Fix | Where | Detail |
|---|---|---|
| Static cache headers | `app/.htaccess` (create if absent; verify `AllowOverride` in the Docker Apache config under `dev_and_test/docker_containers/`) | `Cache-Control: public, max-age=604800` for `css\|js\|svg\|png\|jpg\|webp\|ico\|woff2`; rely on Apache's default `ETag` (`FileETag MTime Size`); `?v=filemtime` busts on edits |
| Defer scripts | `app/includes/footer.php` L82 | add `defer` to `copyright.js`; `consent.js` already defers; ES modules defer implicitly |
| Fragment cache | `admin_statistics`, `management` KPI blocks | `query_cache_holen` TTL 60 s, tag `stats`; invalidate on booking/checkout writes |
| Session lock | keep the Rev. 57 pattern | `session_write_close()` before slow external probes (footer L13–15 already does) |

## 4. File change map

| Task | Files |
|---|---|
| T1.1 | `app/includes/admin_panel_shell.php`, `app/assets/css/components.css` |
| T1.2 | `app/includes/admin_panel_shell.php` (+ optional inline `localStorage` JS) |
| T1.3 | `app/controllers/management.php` |
| T1.4 | `app/views/management.php` |
| T1.5 | `app/controllers/admin_statistics.php`, `app/views/admin_statistics.php`, `app/views/management.php` |
| T1.6 | `app/controllers/admin_receipts.php`, `app/views/admin_receipts.php`, `app/receipt_preview.php` |
| T1.7 | `app/views/admin_employees.php` (+ controller only if needed) |
| T1.8 | `app/views/admin_ai.php` |
| T1.9 | `app/.htaccess`, `app/includes/footer.php`, `app/controllers/admin_statistics.php`, `app/controllers/management.php`, write paths (`app/controllers/seats.php`, POS checkout) |

## 5. Acceptance criteria (slice exit)

- [ ] Both interfaces render `<aside class="ch-panel-aside">` with `id="ki-leiste"` placeholder.
- [ ] Nav groups and statistics/AI panels are collapsible via `<details>` (keyboard operable).
- [ ] `grep -rn "(alle – Management)" app/` → no output; "Was ist jetzt zu tun?" is the first content section.
- [ ] `admin_statistics` shows merged KPIs, filter inputs (`q`, `von`, `bis`, `status`) and collapsible chart blocks.
- [ ] `admin_receipts?vorschau=` shows live preview, page switcher and working layout controls persisted + applied.
- [ ] `admin_employees` directory is a `<details>` block; `admin_ai` has consolidated text and collapsible panels.
- [ ] Static assets answer with `Cache-Control: public, max-age=604800`; statistics render from cache on the 2nd request < 60 s.
- [ ] `python3 dev_and_test/tools_dev/code_audit.py` exit 0; `php_lint_fallback.py kino` → 0 findings; `bash dev_and_test/tests/quality_gate.sh` green.

## 6. Verification commands

```bash
python3 dev_and_test/tools_dev/code_audit.py
python3 dev_and_test/tools_dev/php_lint_fallback.py kino
grep -rn "(alle – Management)" app/ || echo "clean"
grep -n "<aside" app/includes/admin_panel_shell.php
grep -n "defer" app/includes/footer.php
php -l app/includes/admin_panel_shell.php        # UNVERIFIED if php CLI missing
bash dev_and_test/tests/quality_gate.sh
curl -sI http://localhost:8081/assets/css/cinehaus.css | grep -i cache-control
```

## 7. Edge cases & risks

- **No-JS fallback:** `<details>` works without JS; localStorage persistence is progressive enhancement only.
- **Long nav lists:** aside scrolls independently; `max-height: calc(100vh - var(--ch-space-5))`.
- **Receipt preview route guard:** keep `receipts.preview` permission (`seiten_recht_map()` L209).
- **Cache staleness:** tag invalidation is mandatory on every write path; TTL 60 s caps worst case.
- **CSS collisions:** `ch-panel-layout` is used by all panel routes — verify Admin-Interface, Management-Interface, `admin_statistics`, `admin_timeline` after the change.

