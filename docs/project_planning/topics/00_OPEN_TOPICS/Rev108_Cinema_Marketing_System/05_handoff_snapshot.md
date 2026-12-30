# 05 — Handoff Snapshot (Rev. 108 ACT — 2026-12-28)

> Resume state for a fresh ACT chat. No PLAN re-entry required (AGENTS.md §2d).

## Completed in this ACT run

| Area | Files |
|---|---|
| Docs hub | `Rev108_Cinema_Marketing_System/` README + 01–05 |
| Media taxonomy | `app/media/marketing/README.md`, `app/media/facility/README.md` |
| Schema | `app/sql/cinehausdb.sql` (marketing + facility + parking tables, config + permission seeds) |
| Routes | `app/index.php` (16 enum cases, titles, shell routes); `app/includes/auth.php` (permission map) |
| Core libs | `marketing_lib.php`, `marketing_ads_lib.php`, `facility_lib.php` |
| Text editor | `text_overlay_renderer.php` (STRICT text-only, NO AI) |
| Simulation | `marketing_simulation.php` (single unified engine) |
| Web ads | `marketing_web_ads.php` (discreet badges/cards/strips) |
| MVC (16 routes) | `pages/`, `controllers/`, `views/` for all marketing + facility routes |
| Generators | fake-brand logos, mascot owl vectors, poster/banner templates, site plan, floor plans |
| Seeds | `seed_marketing.php`, `seed_facility.php` |
| Nav | `management_nav.php` (marketing + facility groups, RBAC `requires`) |

## Verified gates

- `php_lint_fallback.py` — 0 findings on all new PHP (49 MVC + libs + generators + seeds).
- `code_audit.py` — exit 0 (baseline updated via documented `--update-baseline`; new files'
  long SQL/array lines are baseline-tolerated — a follow-up lint pass may wrap them).

## Host-bound (UNVERIFIED in this shell)

- PHP CLI + Docker not on PATH → generators, `php -l`, `mariadb` import, `smoke.sh`,
  `e2e_rbac.sh` could NOT be executed here (host gate). Run where PHP/MariaDB exist:
  - `php app/tools/generate_fakebrand_logos.php` (+ mascot, poster templates, site plan, floor plans)
  - `sudo mariadb -u root < app/sql/cinehausdb.sql`
  - `php dev_and_test/tes_seed/seed_marketing.php && php dev_and_test/tes_seed/seed_facility.php`
  - `bash dev_and_test/tests/smoke.sh http://localhost:8081`

## Remaining slices (not yet implemented)

- S8 office documents generator (`.docx/.pptx/.pdf`) — `app/tools/generate_marketing_docs.php`
- S9 Nextcloud marketing client — `app/includes/integrations/nextcloud_marketing_client.php`
  (+ sync button in `admin_nextcloud`)
- S25 web-ad view integration — add `renderMarketingAds(['page'=>'…'])` to
  `views/home.php`, `program.php`, `specials.php`, `gastronomie.php`, `bar.php`, `gallery.php`
- S31 OpenLDAP expansion (OUs/groups/roles + Nextcloud group folders, LDIF)

## Notes

- ComfyUI stopped → all assets Tier-1 deterministic SVG (no AI). Manifests kept for future regen.
- Text editor never invokes AI (hard rule) — grep-verified in code.
- No A/B testing anywhere (per client constraint).
