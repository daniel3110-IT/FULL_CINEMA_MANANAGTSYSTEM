# Plan — M3 Design System & Branding

> Source: [`../requirement_m3_design_system_branding.md`](../requirement_m3_design_system_branding.md)
> Status: PLAN · 17.12.2026 · Phase: PLAN MODE

## Analysis (current state)

- Single source of truth: `kino/assets/css/tokens.css` (+ `components.css` component layer).
- `ch-*` classes exist; `docs/architecture/guidelines/DESIGN_SYSTEM.md` documents components.
- Brand assets (logo, favicons) are local.

## Affected files / areas

| Area | Path | Change |
|---|---|---|
| Tokens | `kino/assets/css/tokens.css` | categories: brand, semantic, surface/text, spacing, radii, shadows, typography |
| Components | `kino/assets/css/components.css` | state coverage + `ch-*` catalogue |
| Docs | `docs/architecture/guidelines/DESIGN_SYSTEM.md` | component catalogue with usage examples |
| Brand | logo/favicons | naming convention documented |

## Architecture & design

- **Foundation rail:** M3 must land before M2/M1 build on it.
- Zero hex/rgb literals outside tokens for touched stylesheets.
- Every interactive element has `:focus-visible` state.
- Component docs list states: default/hover/focus/disabled + a11y notes.

## Dependencies

- None (base of `Redesign_UI_UX/`); it is a dependency of M1/M2 and admin redesign.

## Risks & open questions

- Token rename risk → keep existing token names, add new ones; grep consumers.
- **Open:** is a light/dark theme parity goal in scope or future?
