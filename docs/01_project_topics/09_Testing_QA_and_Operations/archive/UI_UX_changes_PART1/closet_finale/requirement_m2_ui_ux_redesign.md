# Requirement M2 — UI/UX Redesign (modernized responsive cinema interface)

> Status: **IN PROGRESS (Rev. 48)** · Roadmap Milestone 2 (16.12.2026, Phase 05) · Workstream 6
> Main project: [`Redesign_UI_UX`](../README.md) — migrated into this folder 17.12.2026.

## Goal

Modernized, fully responsive public cinema interface on top of the existing `ch-*`
design-system — visual refresh and usability improvements **without breaking routes,
markup contracts or the FE↔BE contract** (`docs/02_architecture_and_design/10_frontend_backend_contract.md`).

## Business rules (draft)

- No framework, no bundler, no external CDNs (project rule) — CSS + ES modules only.
- All changes stay within `kino/assets/css/*`, `kino/assets/js/*`, `kino/views/*`; controllers/API untouched.
- Mobile-first breakpoints; touch targets ≥ 44 px; prefers-reduced-motion respected.
- Dark/Light behavior per existing tokens (`tokens.css`) — no new color literals outside tokens.
- Layout regression gate: visual checks via a cheap **vision-mid** model + screenshot diff, not a frontier model.
- German default locale, `__t()` wrapping for all new public strings.

## Acceptance criteria

- All smoke routes keep status + content markers (no regression of the 33-check smoke baseline).
- Layout verified on 360/768/1280/1920 px viewports; no horizontal scroll; contrast ≥ WCAG AA.
- `code_audit.py` exit 0; no new dependencies.

## Roles & FinOps

- Lead: `design-ux/senior-ui-ux-designer.md` · Support: `engineering/senior-software-engineer.md` (vision model for layout audits)
- Tier: Mid (vision) · High-End: **No** · Cost ceiling: ≈ $0.5–2 per page batch (FINOPS report §5)

## Implementation status — Rev. 48 (18.12.2026)

Pass implemented within the allowed scope (`kino/assets/css/*`, `kino/views/*`; no controllers/API):

- **Mobile-first / touch targets:** `@media (pointer: coarse)` blocks in `components.css` raise
  `.ch-btn`, `.ch-nav__link`, `.ch-slot`, `.ch-badge--ok`, `.ch-input` and `.ch-nav__toggle`
  to ≥ 44 px.
- **Breakpoint contract:** documented in `tokens.css` (`sm 640 · md 768 · lg 960 · xl 1200`),
  existing `@media` queries untouched.
- **Tokens:** remaining color literals in `components.css`/`cinehaus.css`/`base.css` moved to
  tokens (Rev. 48 token audit) — no new literals in public stylesheets.
- **Reduced motion:** already neutralized globally (`base.css` + `tokens.css`).
- **Locale:** all new public strings use `__t()` (German default).
- **Open:** per-page visual polish + screenshot-diff gate (`vision-mid`) on the live stack;
  smoke baseline re-run after deploying.
