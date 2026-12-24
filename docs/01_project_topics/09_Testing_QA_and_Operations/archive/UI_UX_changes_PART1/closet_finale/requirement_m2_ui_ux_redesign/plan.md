# Plan — M2 UI/UX Redesign (modernized responsive interface)

> Source: [`../requirement_m2_ui_ux_redesign.md`](../requirement_m2_ui_ux_redesign.md)
> Status: PLAN · 17.12.2026 · Phase: PLAN MODE

## Analysis (current state)

- Public cinema interface built on the existing `ch-*` design system (`kino/assets/css/tokens.css`, `components.css`).
- Routes/contracts must stay intact (`docs/02_architecture_and_design/10_frontend_backend_contract.md`); no framework/bundler/CDN.
- Existing tokens already define colors/spacing/radii; dark/light behavior per tokens.

## Affected files / areas

| Area | Path | Change |
|---|---|---|
| Styles | `kino/assets/css/*.css` (`tokens.css`, `components.css`) | visual refresh, responsive rules (token-only) |
| Scripts | `kino/assets/js/*` | ES modules only, progressive enhancement |
| Templates | `kino/views/*` | markup refresh without breaking contracts |
| Untouched | `kino/controllers/*`, `kino/api/*` | no change |

## Architecture & design

- Mobile-first breakpoints (360 / 768 / 1280 / 1920 px); touch targets ≥ 44 px.
- `prefers-reduced-motion` respected; dark/light via existing tokens (no new literals).
- Layout regression gate via cheap **vision-mid** model + screenshot diff (not frontier).
- German default locale; all new public strings wrapped in `__t()`.

## Dependencies

- `requirement_m3_design_system_branding.md` (tokens/components foundation).
- `requirement_m1_photo_gallery.md` (gallery uses same responsive delivery).

## Risks & open questions

- Regression risk on smoke content markers → run smoke after each page batch.
- **Open:** page batch order (home → program → booking → film detail → archive)?
- **Open:** whether to add light-mode QA screenshots to the gate.
