# 06_EXECUTION_PLAN_UI_UX_LAYOUT_RESTORATION.md — Layout restoration & a11y (Rev. 42)

> **Status:** execution plan · **Priority: P1** (Rev. 38 acceptance never passed) · **Date:** 14.12.2026
> **Executor:** Qwen4 35B A3B / DeepSeek V4.1 Flash 1017 / Qwen 3.6 Plus
> **Findings:** F-DES-06, F-COD-06, residual from F-DES-01/04
> **Prerequisite:** File 03 (backend routing) and File 05 (CSS tokens) must be applied first.

## 1. Re-verify Rev. 38 acceptance checklist

After files 03+05 are applied, run the complete checklist from `requirement_rev38_admin_panel_consolidation_and_docker_status.md` §3:

### 1.1 Routing & Einbettung (§3.1)

- [ ] Klick auf "Filme" in Panel-Navigation → rechte Spalte zeigt Filme-Verwaltung, linke Spalte bleibt sichtbar
- [ ] Direkter Aufruf `?seite=admin_films` → Panel-Hülle gerendert, kein standalone `<h1>`
- [ ] Alle Admin-Unter-Seiten laden im Panel (Filme, Kinoplan, Specials, Reservierungen, Gutscheine, Belege, Snacks, Mitarbeiter, Benutzer, Gästebuch, News, KI, Wissen, API, Nextcloud, API-Ansicht, System)
- [ ] `admin_panel` zeigt Dashboard, `admin_containers` bleibt standalone
- [ ] Kein JavaScript-Framework nötig — reines PHP-Include-Muster
- [ ] Header/Fußzeile nur einmal gerendert

### 1.2 Docker Status-Widget (§3.2)

- [ ] Widget erscheint bei `KINO_DEBUG=1`
- [ ] Badge (Aktiv/Gestoppt/Teillast), Anzahl Container, Status-Tabelle
- [ ] Bei nicht konfiguriertem Proxy → "Nicht konfiguriert" Hinweis
- [ ] "Vollständige Ansicht öffnen" Link funktioniert

### 1.3 Layout & Viewport (§3.3)

- [ ] Panel füllt 100% Viewport (kein toter Raum unten) — token `--ch-header-h` must reflect actual height
- [ ] Linke Navigation scrollt unabhängig vom rechten Content
- [ ] Keine horizontalen Scrollbars auf Desktop
- [ ] Mobile Layout funktioniert (Navigation klappt zusammen at ≤860px)
- [ ] `ch-container--full` für alle eingebetteten Admin-Routen aktiv

### 1.4 Regressionstests (§3.4)

- [ ] `admin_containers.php` funktioniert standalone
- [ ] Rev. 37 features (read-only Proxy) unverändert
- [ ] Chat-Endpunkte (JSON) ohne Panel-Wrapper
- [ ] Logout-Flow unverändert

## 2. Contrast pair verification (WCAG AA 4.5:1 minimum)

| Element | Background | Foreground | Ratio | Pass? |
|---|---|---|---|---|
| KPI value | #1d2434 (--ch-kpi-bg) | #eef1f8 (--ch-color-text) | ~13:1 | ✅ |
| KPI label | #1d2434 | #9aa3b5 (--ch-color-muted) | ~6.5:1 | ✅ |
| Panel nav text | #1d2434 | #eef1f8 | ~13:1 | ✅ |
| Panel nav hover | #2a3550 | #eef1f8 | ~10:1 | ✅ |
| Panel nav active | #e50914 (--ch-color-accent) | #eef1f8 | ~5.5:1 | ✅ |
| Panel group label | #1d2434 | #9aa3b5 | ~6.5:1 | ✅ |

## 3. Accessibility improvements

### 3.1 Focus states

Add to `components.css`:
```css
.ch-panel-nav__link:focus-visible {
    outline: 2px solid var(--ch-color-accent);
    outline-offset: 2px;
}
```

### 3.2 ARIA labels

- Panel navigation: `aria-label="Administrations-Navigation"` (already present in admin_panel_shell.php line 45)
- Docker widget: add `aria-label="Docker Simulations-Status"` to the details/summary
- Search field: `aria-label="Funktion suchen"` (already present via placeholder)

### 3.3 Mobile panel behavior

At ≤860px: grid collapses to single column, nav loses sticky positioning (already in cinehaus.css media query, verified after token fix).

## 4. 404 page restoration

**After File 03 fix (F-COD-06):** verify 404 page renders with dark theme.

Test: `curl -s http://localhost:8081/?seite=nonexistent | grep -o 'ch-container'` → must find at least one.

## 5. Inline style removal (F-DES-04) — per-page plan

For each page with `style=` attributes, extract to `components.css`:
1. Identify all unique `style="..."` patterns
2. Create descriptive class names (`.ch-stat-diagram`, `.ch-badge-inline`, etc.)
3. Replace inline `style=` with class references
4. Verify visual parity

## 6. Verification checklist

- [ ] All 17 Rev. 38 §3 checkboxes pass
- [ ] All 6 contrast pairs pass WCAG AA
- [ ] Focus states visible on tab navigation
- [ ] Mobile panel collapses correctly at ≤860px
- [ ] 404 page styled correctly
- [ ] `bash tests/smoke.sh http://localhost:8081` ≥ 47/49
- [ ] `bash tests/e2e_admin_shell.sh` passes

## 7. Rollback

All changes are CSS-only (plus HTML class changes). `git checkout -- kino/assets/css/ kino/pages/*.php kino/includes/admin_panel_shell.php` restores everything.
