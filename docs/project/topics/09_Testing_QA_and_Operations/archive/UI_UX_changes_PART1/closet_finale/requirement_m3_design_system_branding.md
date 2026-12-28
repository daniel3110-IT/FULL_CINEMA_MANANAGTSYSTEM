# Requirement M3 — Design System & Branding

> Status: NOT IMPLEMENTED · Roadmap Milestone 3 (16.12.2026, Phase 05) · Workstream 6
> Main project: [`Redesign_UI_UX`](../README.md) — migrated into this folder 17.12.2026.

## Goal

Standardized, documented design system: color tokens, typography scale, spacing, and
reusable `ch-*` components with brand guidance — the stable foundation M2 (redesign)
and M1/M4 build upon.

## Business rules (draft)

- Single source of truth: `kino/assets/css/tokens.css` (+ component layer `components.css`); no literal colors in views.
- Token categories: brand colors, semantic (success/warning/danger), surface/text, spacing scale, radii, shadows, typography.
- Every component documented in `docs/architecture/guidelines/DESIGN_SYSTEM.md` (states: default/hover/focus/disabled; a11y notes).
- Brand assets (logo, favicons) stay local; naming convention documented.
- State coverage: focus-visible for keyboard users on every interactive element.

## Acceptance criteria

- Token audit: zero hex/rgb literals outside tokens for touched stylesheets.
- Component catalogue in `DESIGN_SYSTEM.md` lists every `ch-*` class with usage example.
- `code_audit.py` exit 0; no visual regression of smoke routes (markers intact).

## Roles & FinOps

- Lead: `design-ux/lead-designer.md` · Support: `engineering/senior-software-engineer.md`
- Tier: Mid · High-End: **No** · Cost ceiling: ≈ $0.5–2 (FINOPS report §5)
