# Requirement M4 — Movie Ratings & Reviews (`Filmbewertungen`)

> Status: NOT IMPLEMENTED · Roadmap Milestone 4 (16.12.2026, Phase 05) · Workstream 6
> **Note:** a guestbook/reviews capability already exists (`?seite=reviews`, `write_review`,
> `admin_guestbook`; archive reviews table + seeds `06_archive_seed_reviews.sql`).
> M4 **extends** this — do not build a parallel system.

## Goal

Per-film star ratings (1–5) + text reviews with a moderation workflow, integrated with the
existing review/guestbook module and RBAC.

## Business rules (draft)

- One rating per user per film (logged-in users only; guests see aggregate only).
- Reviews: text length limits, HTML fully escaped via `e()`, CSRF on submit, rate-limit + audit().
- Moderation: default state "pending" → visible only after `mitarbeiter`/`mgmt` approval (reuse existing RBAC + guestbook moderation patterns).
- Aggregate (avg + count) computed server-side (truth rule); shown on program/film pages.
- Schema: extend the single `cinehausdb.sql` with guarded `IF NOT EXISTS`/`information_schema` pattern — **no second SQL file**.
- GDPR: reviews anonymizable via the existing `gdpr_delete.php` path.

## Acceptance criteria

- Rating persists, is idempotent per user/film; aggregate matches SQL count/avg (smoke DB check).
- Pending reviews never appear publicly; moderation actions audit-logged.
- API: read-only `film_ratings`-style endpoint (OpenAPI + interactive docs updated, v1-compatible).
- `code_audit.py` exit 0; e2e test extended.

## Roles & FinOps

- Lead: `engineering/senior-software-engineer.md` · Support: `architecture/senior-principal-software-architect.md` (schema), `quality-docs/lead-senior-audit-specialist.md` (moderation/abuse)
- Tier: Mid · High-End: **No** · Cost ceiling: ≈ $0.6–2.5 (FINOPS report §5)
