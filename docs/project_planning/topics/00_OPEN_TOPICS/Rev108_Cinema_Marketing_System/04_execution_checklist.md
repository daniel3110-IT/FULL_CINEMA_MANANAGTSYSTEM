# 04 — Execution Checklist (Rev. 108+, S1–S32)

> Slice-by-slice ACT checklist. Every file ≤350 lines. No Git commands.
> **Date:** 2026-12-28.

## Phase A — Structure & schema

- [ ] S1 media dirs (`app/media/marketing/*`, `app/media/templates/*`, `app/media/facility/*`, `app/maps/*`) + READMEs
- [ ] S2 docs hub (`Rev108_Cinema_Marketing_System/` README + 01–04)
- [ ] S3 schema (marketing + facility + parking tables, guarded DDL, role/permission seed)
- [ ] S4 routes (Seite enum cases, titles, `$adminShellRoutes`, `seiten_recht_map()`)

## Phase B — Tier-1 deterministic assets (no ComfyUI)

- [ ] S5 fake-brand logos (`app/tools/generate_fakebrand_logos.php`)
- [ ] S6 mascot owl vectors (`app/tools/generate_mascot_owl_vectors.php`)
- [ ] S7 poster/banner templates (`app/tools/generate_cinema_poster_templates.php`)
- [ ] S8 office docs `.docx/.pptx/.pdf` (`app/tools/generate_marketing_docs.php`)
- [ ] S9 Nextcloud marketing client (`app/includes/integrations/nextcloud_marketing_client.php`)

## Phase C — Marketing backend & pages

- [ ] S10 `app/includes/marketing_lib.php`
- [ ] S11 `admin_marketing` MVC
- [ ] S12 `admin_campaigns` MVC
- [ ] S13 `admin_ads` MVC
- [ ] S14 `admin_social_posts` MVC
- [ ] S15 `admin_email_campaigns` MVC
- [ ] S16 `admin_messenger` MVC
- [ ] S17 `admin_promo_codes` MVC
- [ ] S18 `admin_event_marketing` MVC (+ Nextcloud folder sync)
- [ ] S19 navigation (marketing + facility nav entries, RBAC-gated)

## Phase D — Text editor & simulation

- [ ] S20 `app/includes/text_overlay_renderer.php` (NO AI — grep-verified)
- [ ] S21 `admin_template_editor` MVC
- [ ] S22 `app/includes/marketing_simulation.php`
- [ ] S23 simulation container component + embed points

## Phase E — Discreet web ads

- [ ] S24 `app/includes/marketing_web_ads.php`
- [ ] S25 view integration points (home, program, specials, gastronomie, bar, gallery)

## Phase F — Facility management

- [ ] S26 `admin_facility` MVC + room seed data
- [ ] S27 `admin_maintenance` MVC
- [ ] S28 `admin_equipment` MVC (+ parking `admin_parking`)

## Phase G — Site plan & floor plans

- [ ] S29 site plan SVG (`app/tools/generate_site_plan.php`)
- [ ] S30 floor plans SVG (`app/tools/generate_floor_plans.php`)

## Phase H — LDAP & seeds

- [ ] S31 LDAP expansion (OUs, groups, roles, NC group folders)
- [ ] S32 `dev_and_test/tes_seed/seed_marketing.php` + `seed_all.php` integration

## Final verification gates

- [ ] `php -l` clean on all touched files
- [ ] `python3 dev_and_test/tools_dev/code_audit.py` exits 0
- [ ] `bash dev_and_test/tests/smoke.sh` baseline preserved
- [ ] `bash dev_and_test/tests/e2e_rbac.sh` marketing/facility gated
- [ ] `sudo mariadb -u root < app/sql/cinehausdb.sql` idempotent
- [ ] `php dev_and_test/tes_seed/seed_marketing.php` clean run
- [ ] `wc -l` all touched files ≤350
- [ ] grep confirms NO AI calls in text editor

## Non-goals

No A/B testing · no real social/email/WhatsApp sending · no ComfyUI in text editor ·
no production deploy · no Git actions · no Composer/npm/CDN · no checkout changes.
