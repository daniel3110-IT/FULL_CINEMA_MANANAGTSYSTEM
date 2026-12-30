# ACT — M3 Design System & Branding

> Source: [`../requirement_m3_design_system_branding.md`](../requirement_m3_design_system_branding.md)
> Status: ACT · 17.12.2026

## Preconditions

- [ ] Baseline `DESIGN_SYSTEM.md` + `tokens.css` reviewed.

## Steps

1. **Token audit:** list every hex/rgb value in `kino/assets/css/*.css`; move any literal outside `tokens.css` into a token.
2. **Token categories:** organize `tokens.css` (brand, semantic success/warning/danger, surface/text, spacing scale, radii, shadows, typography).
3. **Components:** ensure each `ch-*` component in `components.css` defines default/hover/focus/disabled (and error where relevant) + `:focus-visible`.
4. **Document:** update `docs/architecture/guidelines/DESIGN_SYSTEM.md` — every `ch-*` class with a usage example, states and a11y notes.
5. **Brand assets:** confirm logo/favicons stay local; document naming convention.
6. **Verify:** grep for remaining literals outside tokens; run smoke (markers intact).

## Files to create / modify

- `kino/assets/css/tokens.css` — token categories
- `kino/assets/css/components.css` — state coverage
- `docs/architecture/guidelines/DESIGN_SYSTEM.md` — component catalogue
- Brand assets (local) + naming convention note

## Gates

| Gate | Expectation |
|---|---|
| token audit | zero hex/rgb literals outside tokens (touched styles) |
| `DESIGN_SYSTEM.md` | every `ch-*` class listed with example |
| smoke routes | no visual regression, markers intact |
| `python3 tools/code_audit.py` | exit 0 |

---

## Implementation status — Rev. 48.3 (18.12.2026, ACT pass — partial)

### Implemented

- **Tokens added** (`kino/assets/css/tokens.css`): `--ch-color-on-accent`, `--ch-nav-bg`, `--ch-footer-bg`, `--ch-overlay-bg`, `--ch-btn-bg-hover`, `--ch-btn-primary-bg-hover`, `--ch-table-row-alt`, `--ch-table-row-hover`, `--ch-hero-tint`, `--ch-logo-glow`.
- **Token audit:** `components.css` and `cinehaus.css` are now free of color literals; `base.css` literals moved to tokens (Rev. 48 audit).
- **Component catalogue:** `docs/architecture/guidelines/DESIGN_SYSTEM.md` component catalogue + token table extended for the new components/tokens.

### Remaining (not yet implemented)

- [ ] Full token categorization pass (brand / semantic / surface-text / spacing / radii / shadows / typography).
- [ ] Complete state coverage audit (default / hover / focus / disabled + error) for every `ch-*` component.
- [ ] Component catalogue: every `ch-*` class with usage example + a11y notes.
- [ ] Brand asset naming convention documented.
- [ ] Light/dark theme parity decision (open question).

### Gate status

| Gate | Result |
|---|---|
| `python3 tools/code_audit.py` | ✅ static gate green |
| token audit (`components.css`, `cinehaus.css`) | ✅ zero literals |
| token audit (`base.css`) | ✅ literals moved to tokens (Rev. 48) |
| `DESIGN_SYSTEM.md` complete catalogue | ⚠️ PARTIAL |
| smoke routes | ⚠️ UNVERIFIED (host gate: running stack) |
