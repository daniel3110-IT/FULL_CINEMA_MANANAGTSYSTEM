# Rev. 108 — Cinema Marketing + Facility + Site Map + LDAP Expansion

> **Wave register.** Comprehensive cinema marketing system (RBAC `marketing.manage`),
> mascot reference assets (Tier-1 deterministic SVG), Link/Social/Email/WhatsApp
> management (no A/B testing), text-only template editor (NO AI), single unified
> marketing simulation container, plus facility management, realistic site/floor
> plans, and OpenLDAP directory expansion with Nextcloud group mapping.
> **Date:** 2026-12-28. **Status:** ACT implemented (slices S1–S32).

## Scope at a glance

| Area | Deliverable |
|---|---|
| Marketing core | campaigns, ads, promo codes, analytics, social/email/messenger |
| Event marketing | event ↔ campaign ↔ Nextcloud linkage (`event_marketing_links`) |
| Templates | editable raster/vector/office templates (`.png/.jpg/.svg/.eps/.docx/.pptx/.pdf`) |
| Text editor | `admin_template_editor` — text overlays ONLY, never invokes AI |
| Simulation | single unified container (`MarketingSimulation`) embedded across views |
| Web ads | discreet sponsor badges/side cards/inter-section strips |
| Facility | `admin_facility`, `admin_maintenance`, `admin_equipment`, `admin_parking` |
| Site maps | realistic multi-floor site plan + parking (multi-story) + floor plans |
| LDAP | expanded OUs/groups/roles + Nextcloud group folders |

## Activated roles & skills (from TEMPLATE_INDEX / _routing_matrix)

- Roles: `design-ux/brand-media-designer`, `design-ux/visual-architect`,
  `design-ux/senior-ui-ux-designer`, `engineering/senior-software-engineer`,
  `engineering/automation-workflow-architect`, `engineering/local-ai-runtime-engineer`
- Skills: `skills/commercial-layout-templates`, `skills/vectorcraft-svg-generation`,
  `skills/photocraft-prompt-engineering`, `skills/deterministic-poster-pipeline`
- Blueprints: `blueprints/frontend/admin-shell-panel`, `blueprints/architecture/rbac-auth`

## Tier-1 note (ComfyUI stopped)

ComfyUI is stopped (`main.py --cpu`). All current assets are **Tier-1 deterministic**
(PHP DOMDocument SVG, GD raster). Raster provenance is recorded in manifests for
regeneration when ComfyUI becomes available. No AI generation is invoked by the
text editor (hard rule, grep-verified).

## Slice list

| Phase | Slices | Content |
|---|---|---|
| A | S1–S4 | structure, docs, schema, routes |
| B | S5–S9 | Tier-1 assets (fake-brand logos, mascot, poster templates, docs, NC client) |
| C | S10–S19 | marketing backend & pages |
| D | S20–S23 | text editor & simulation engine + container |
| E | S24–S25 | discreet web ad integration |
| F | S26–S28 | facility management |
| G | S29–S30 | site plan & floor plans |
| H | S31–S32 | LDAP expansion & seeds |

## Sub-documents

- `01_mascot_concept.md` — CineOwl (Professor Reel) character profile + palette
- `02_fake_brand_concepts.md` — FizzPop, CineCrunch, TempusLux, RetroVision, KinoPerle
- `03_schema_spec.md` — DDL specification (marketing + facility + parking)
- `04_execution_checklist.md` — slice-by-slice checklist

## Decision log

| # | Decision | Rationale |
|---|---|---|
| D-108-01 | Mascot = CineOwl "Professor Reel" (refines existing owl concept) | Matches the runtime mascot art in `app/media/marketing/mascots/runtime/`; European appeal; amber palette fits brand |
| D-108-02 | No A/B testing anywhere | Explicit client constraint |
| D-108-03 | Text editor is strictly text-only | Hard rule — never invokes ComfyUI/AI |
| D-108-04 | ComfyUI stopped → Tier-1 deterministic SVG | Ambient constraint; manifests kept for regen |
| D-108-05 | Single simulation container reused everywhere | One module, many embed points |
| D-108-06 | Secrets only via env-var names | AGENT.md §10 (never in DB/code) |
