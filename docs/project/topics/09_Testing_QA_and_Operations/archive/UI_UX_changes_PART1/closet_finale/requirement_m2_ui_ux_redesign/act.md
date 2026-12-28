# ACT — M2 UI/UX Redesign (modernized responsive interface)

> Source: [`../requirement_m2_ui_ux_redesign.md`](../requirement_m2_ui_ux_redesign.md)
> Status: ACT · 17.12.2026

## Preconditions

- [ ] `requirement_m3_design_system_branding.md` tokens/components aligned.
- [ ] Smoke baseline captured (47/49 DB; 33/33 curl-only).

## Steps

1. **Baseline:** capture screenshots at 360/768/1280/1920 px per public page (layout-regression baseline).
2. **Tokens first:** verify `tokens.css` covers all needed colors/spacing; add only token-level changes (no literals in views).
3. **Page batches (vertical slices):** home → program → booking/seat map → film detail → archive. For each: adjust `kino/views/*` markup + `assets/css/*` + `assets/js/*` (ES modules), keep route/content markers.
4. **A11y/responsive:** mobile-first breakpoints, touch targets ≥ 44 px, `prefers-reduced-motion`, `:focus-visible` rings.
5. **i18n:** wrap every new public string in `__t()`.
6. **Layout regression:** cheap vision-mid screenshot diff per batch (not frontier).
7. **Gate:** run smoke + `code_audit.py` after each batch.

## Files to create / modify

- `kino/assets/css/*.css` — responsive + visual refresh (tokens only)
- `kino/assets/js/*` — ES-module progressive enhancement
- `kino/views/*` — markup refresh (contract intact)
- **Untouched:** `kino/controllers/*`, `kino/api/*`

## Gates

| Gate | Expectation |
|---|---|
| smoke routes | status + content markers unchanged (no regression) |
| viewports 360/768/1280/1920 | no horizontal scroll; contrast ≥ WCAG AA |
| layout-regression (vision-mid) | no unintended diff |
| `python3 tools/code_audit.py` | exit 0; no new dependencies |

---

## Implementation status — Rev. 48 (18.12.2026, ACT pass)

### Implemented (scope: `kino/assets/css/*`, `kino/views/*`; controllers/API untouched)

- **Mobile-first / touch targets:** `@media (pointer: coarse)` blocks in `components.css` raise `.ch-btn`, `.ch-nav__link`, `.ch-slot`, `.ch-badge--ok`, `.ch-input` and `.ch-nav__toggle` to ≥ 44 px.
- **Breakpoint contract:** documented in `tokens.css` (`sm 640 · md 768 · lg 960 · xl 1200`); existing `@media` queries untouched.
- **Tokens:** remaining color literals in `components.css` / `cinehaus.css` / `base.css` moved to tokens — no new literals in public stylesheets.
- **Reduced motion:** neutralized globally (`base.css` + `tokens.css`).
- **Locale:** all new public strings wrapped in `__t()` (German default).
- **Public `Im Kino` quick-filter bar** (`program.php` — Tag · Format · Genre) and **home welcome cards** (`home.php`) delivered in the Rev. 48.3 pass.

### Gate status

| Gate | Result |
|---|---|
| `python3 tools/code_audit.py` | ✅ static gate green |
| smoke routes | ⚠️ UNVERIFIED — re-run after deploying to the live stack |
| viewports 360/768/1280/1920 px | ⚠️ UNVERIFIED (host gate: running stack) |
| layout-regression (vision-mid diff) | ⚠️ OPEN — per-page visual polish + screenshot diff pending |
