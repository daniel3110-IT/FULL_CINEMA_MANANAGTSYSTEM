# CineHouse Corporate Design System (Rev. 94)

> Unified design foundation for **Cinema Website (:8081)**, **Management Center (:8098)**,
> **CinemaControlSystem Center (:8100)** and **POS Kiosk (:8099)**.
> Tokens live in `app/assets/css/tokens.css`; page-specific layers build on them.
> No internal app renders the public website footer.

## 1. Surface & color tokens

| Token | Value | Usage |
|---|---|---|
| `--ch-color-bg` | `#090a0f` | App canvas (obsidian) |
| `--ch-surface-0` *(new)* | `#0f1117` | Deep dark surfaces (sidebar, header) |
| `--ch-surface-1` | `#13161f` | Card surface |
| `--ch-surface-2` | `#191d28` | Elevated surface |
| `--ch-surface-3` | `#252a37` | Hover / tertiary |
| `--ch-color-text` | `#e2e8f0` | High-contrast body text |
| `--ch-color-muted` | `#94a3b8` | Secondary text (AA on `#13161f`) |
| `--ch-color-success` | `#34d399` | OK / PLAYING / paid |
| `--ch-color-warning` | `#fbbf24` | Warning / STANDBY / reserved |
| `--ch-color-error` | `#f87171` | Fault / error / emergency |
| `--ch-color-info` | `#60a5fa` | Info / READY |

### Signature CineHouse gradient

```css
--ch-gradient-primary: linear-gradient(90deg, #e11d48, #f97316);
```

- Applies to: primary buttons, active tab underline, brand badge accent, progress fills.
- `#e11d48` = pink, `#f97316` = orange. Contrast-checked with white text (AA+).

## 2. Shared component classes

| Class | Spec |
|---|---|
| `.ch-btn-primary` | Gradient background, white text, radius `--ch-radius-sm`, min height 40px touch target |
| `.ch-btn-ghost` | Transparent, 1px `--ch-color-line` border, text `--ch-color-text` |
| `.ch-badge-*` | Pill badges: `-ok` green, `-warn` amber, `-err` red, `-info` blue, `-accent` gradient |
| `.ch-card` | Surface `#13161f`, 1px hairline, radius `--ch-radius-md`, shadow `--ch-shadow-1` |
| `.ch-kpi` | KPI card: label muted 0.8rem, value 1.75rem bold `#e2e8f0`, icon accent |

## 3. Open Design standards (mandatory)

1. **WCAG AA+ contrast** — body text ≥ 4.5:1, large text ≥ 3:1 on all surfaces.
2. **Semantic HTML** — `<header>`, `<nav>`, `<main>`, `<section>`, `<aside>`, `<footer>` only
   where appropriate (internal apps: no public footer).
3. **Keyboard accessibility** — Command palette `Strg/⌘ + K`; every control reachable by
   Tab; visible `:focus-visible` ring (`--ch-pos-focus-ring`).
4. **Modular design tokens** — no raw color literals in components; only `var(--ch-*)`.
5. **Transparent system states** — loading, empty, error states are explicit (`.ch-empty`,
   `.ch-alert--error`, `.ch-alert--info`); system status always visible.

## 4. Split-stack app-shell rules

| App | Shell | Navigation type | Footer |
|---|---|---|---|
| Cinema Website (:8081) | Public header + footer | Marketing top-nav + clusters | Public footer (allowed) |
| Management Center (:8098) | `ch-header--mgmtcenter` + panel shell | Backoffice sidebar (RBAC-filtered, collapsible groups) | **none** |
| CinemaControlSystem Center (:8100) | `ch-cc-topbar` dark shell | Auditorium live-tabs + quick-switch | **none** |
| POS Kiosk (:8099) | `ch-pos-shell` dark shell | Touch station switcher + pinned cart | **none** |

### Zero Duplicate Controls (mandatory)

- DE/EN language switch lives **only** in the top-right header bar of each app.
- "Zurück zur Cinema Website" / "Back to Management Center" lives **only** top-right.
- Command palette trigger lives **only** in the top-right header.
- No repeated links across top, side and bottom bars inside one app.

### Group-Based Navigation (RBAC)

Every nav list, auditorium control, POS station tab and Services & Launcher card is
filtered server-side against the OpenLDAP / Authentik group & permission matrix
(`seiten_recht_map()`, `hat_recht()`, `hat_rolle()`). Hiding is never the guard —
`route_guard()` stays the server-side truth.
