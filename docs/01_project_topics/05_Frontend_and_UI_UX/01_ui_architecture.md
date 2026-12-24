# UI Architecture

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Senior UI/UX Designer

## Executive Summary
The UI is server-rendered PHP with progressive enhancement: native `<details>/<summary>`
accordions, small ES-module scripts, no SPA, no bundler, no external CDN. Three shells exist:
public site, panel shell (Admin + Management), and the standalone **Kassensystem**.

## 1. Shells
| Shell | File | Features |
|---|---|---|
| Public site | `includes/header.php` + `footer.php` | nav with `<details>` dropdowns, language toggle DE/EN |
| Panel shell (Admin/Management) | `includes/admin_panel_shell.php` | `<aside class="ch-panel-aside">` with `<details class="ch-panel-group">` nav groups, `#ki-leiste` AI-slot placeholder, command palette Ctrl/⌘+K, localStorage `ch-nav-open` |
| POS standalone (Rev. 60A) | `header.php`/`footer.php` early-return branch for `admin_pos`/`admin_pos_bon` | minimal `<main class="ch-pos-main">`, `pos.css`, no site header/footer |

## 2. Component & State Model
- State is server-side (PHP session + DB); client scripts are progressive enhancements only
  (`seats.js`, `seating_chart.js`, `combo.js`, `cinehaus.js`, `chat.js`).
- Admin side uses `ch-*` design system classes: `ch-card`, `ch-form`, `ch-field`, `ch-label`,
  `ch-input`, `ch-btn`, `ch-table`, `ch-kpi`, `ch-alert`, `ch-badge`, `ch-empty`.
- Collapsible blocks: `<details class="ch-card" open><summary class="ch-card__title">…</summary>`.

## 3. Navigation Layout (Rev. 59)

```mermaid
flowchart LR
    ASIDE[aside.ch-panel-aside] --> NAV[nav.ch-panel-nav]
    NAV --> G1[details.ch-panel-group Start]
    NAV --> G2[details.ch-panel-group …]
    ASIDE --> KI["section#ki-leiste (placeholder)"]
    LAYOUT[ch-panel-layout grid 264px / 1fr] --> ASIDE
    LAYOUT --> CONTENT[.ch-panel-content]
```

- Grid: `264px minmax(0,1fr)`, sticky aside, 960 px breakpoint → single column.
- Active group gets `.is-active` and stays open; optional localStorage state.

## 4. Single-Page Components
| Component | Notes |
|---|---|
| Command palette | `admin_panel_shell.php`, Ctrl/⌘+K, arrow/Enter navigation |
| Statistics filter form | GET form with hidden `seite` field |
| Saalplan (POS + web seats) | `.ch-pos-saalplan` / `seating_chart.css` grid, states frei/belegt/gesperrt |
| Receipt preview | `.ch-preview-layout` (controls + live page + PDF iframe) |
| POS payment panel | Bar/Karte select, given-amount input, simulated terminal feedback |

## 5. Accessibility
- Skip link, `aria-label` on nav landmarks, `aria-current="page"`, focus-visible styles,
  `prefers-reduced-motion` respected, native `<details>` = keyboard-operable by default.
- Contrast: tags on tokens (≥ 4.5:1 for text) — verify per component.

## Cross-References
- [User flows & wireframes](./02_user_flows_and_wireframes.md) · [Design system](./03_design_system_and_theming.md)
- [Slice blueprint 01 (UI nav/stats/receipts)](../02_Architecture_and_SystemDesign/slice_blueprints/01_ui_navigation_stats_receipts.md)
