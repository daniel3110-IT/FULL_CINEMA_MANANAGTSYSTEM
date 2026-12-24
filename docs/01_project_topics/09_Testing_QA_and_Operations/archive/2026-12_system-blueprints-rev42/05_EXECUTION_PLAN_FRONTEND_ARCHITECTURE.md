# 05_EXECUTION_PLAN_FRONTEND_ARCHITECTURE.md — CSS layer consolidation (Rev. 42)

> **Status:** execution plan · **Priority: P2** · **Date:** 14.12.2026
> **Executor:** Qwen4 35B A3B / DeepSeek V4.1 Flash 1017 / Qwen 3.6 Plus
> **Findings:** F-DES-01 through F-DES-05

## 1. F-DES-01: Fix token violations (contrast collapse)

### 1.1 Add to `kino/assets/css/tokens.css` (end of :root block)

```css
--ch-panel-nav-bg: #1d2434;
--ch-panel-nav-hover: #2a3550;
--ch-panel-nav-active: var(--ch-color-accent);
--ch-panel-nav-active-text: var(--ch-color-text);
--ch-kpi-bg: #1d2434;
--ch-kpi-border: var(--ch-color-line);
--ch-kpi-value: var(--ch-color-text);
--ch-kpi-label: var(--ch-color-muted);
--ch-panel-group-label: var(--ch-color-muted);
--ch-header-h: 6rem;
```

### 1.2 Replace panel block in `kino/assets/css/cinehaus.css` (lines ~48-87)

Replace the entire `.ch-panel-topbar` through `.ch-kpi__marke` block with token-based CSS:

```css
.ch-panel-topbar { display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center; margin: 0 0 0.75rem; }
.ch-panel-layout { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 1.25rem; align-items: start; min-height: calc(100dvh - var(--ch-header-h)); flex: 1 1 auto; }
.ch-panel-nav { position: sticky; top: 1rem; align-self: start; max-height: calc(100dvh - 2rem); overflow-y: auto; background: var(--ch-panel-nav-bg); }
.ch-panel-content { min-width: 0; }
.ch-container--full { display: flex; flex-direction: column; min-height: calc(100dvh - var(--ch-header-h)); }
@media (max-width: 860px) { .ch-panel-layout { grid-template-columns: 1fr; min-height: 0; } .ch-panel-nav { position: static; max-height: none; } .ch-container--full { min-height: auto; } }
.ch-panel-nav__gruppe { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ch-panel-group-label); margin: 0.9rem 0 0.3rem; }
.ch-panel-nav ul { list-style: none; margin: 0; padding: 0; }
.ch-panel-nav__link { display: flex; align-items: center; gap: 0.45em; padding: 0.35rem 0.5rem; border-radius: var(--ch-radius-sm); text-decoration: none; color: var(--ch-color-text); }
.ch-panel-nav__link:hover { background: var(--ch-panel-nav-hover); }
.ch-panel-nav__link.is-active { background: var(--ch-panel-nav-active); color: var(--ch-panel-nav-active-text); }
.ch-grid--kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.9rem; }
.ch-kpi { background: var(--ch-kpi-bg); border: 1px solid var(--ch-kpi-border); border-radius: var(--ch-radius-sm); padding: 0.8rem 1rem; display: flex; flex-direction: column; }
.ch-kpi__wert { font-size: 1.5rem; font-weight: 700; color: var(--ch-kpi-value); }
.ch-kpi__marke { font-size: 0.82rem; color: var(--ch-kpi-label); }
```

**Key changes:** `#f4f7fb` → `var(--ch-kpi-bg)` (#1d2434, dark), `#eef2f7` → `var(--ch-panel-nav-hover)`, `#1f6feb` → `var(--ch-panel-nav-active)` (brand red), `#666` → `var(--ch-panel-group-label)`.

## 2. F-DES-02: Consolidate `.ch-container--full`

Move flex/min-height from `cinehaus.css` into `layout.css` after the existing `.ch-container--full` block. Delete the duplicate from `cinehaus.css`.

## 3. F-DES-03: Delete dead `style.css`

Delete `kino/assets/css/style.css` (302 lines, never referenced by any PHP file — verified by grep).

## 4. F-DES-04: Inline style burn-down

Extract `style="..."` from admin pages (admin_system: 14, admin_statistics: 11, etc.) into CSS classes in `components.css`.

## 5. Verification

- [ ] KPI tiles readable (dark bg, light text — AA compliant)
- [ ] Active nav link is brand red, not blue
- [ ] `.ch-container--full` in layout.css only
- [ ] `style.css` deleted, no 404s
- [ ] `python3 tools/code_audit.py` exits 0 with token-lint

## 6. Rollback

`git checkout -- kino/assets/css/cinehaus.css kino/assets/css/tokens.css kino/assets/css/layout.css`
