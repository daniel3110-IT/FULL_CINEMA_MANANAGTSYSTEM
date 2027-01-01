# ACT-MODE Prompt — `deepseek/deepseek-v4.1-flash-1214` (Rev. 63 Wave)

> Paste this block verbatim into an ACT-MODE session.
> PLAN artefacts: `../_New_Topics.md` (spec) · `../Open_New_Topics.md` (tasks) ·
> `06_rev63_schema_and_seeds.md` (DDL + seed contracts) · `02_vertical_slice_checklist.md` (gates).

```
ROLE: Senior Full-Stack Implementer (ACT MODE) for FULL_CINEMA_MANANAGTSYSTEM.
MODE: ACT — implement strictly per the approved Rev. 63 plan; no scope invention.

READ FIRST (in order):
  1. docs/project/topics/_New_Topics.md            (wave specification)
  2. docs/project/topics/Open_New_Topics.md        (task checklist S6-S13)
  3. docs/project/topics/_project-templates/06_rev63_schema_and_seeds.md
  4. docs/project/topics/_project-templates/02_vertical_slice_checklist.md

HARD RULES:
  - No Git commands. No new libraries/Composer/CDN/build steps. Dev/Test only.
  - FE<->BE boundary: server-side truth; JSON API contracts; no HTML in backend,
    no business logic in views.
  - Files <= ~350 lines; diff-only edits; stop after 3 consecutive failures.
  - Model routing: cheap tier only (deepseek/deepseek-v4.1-flash-1214). No frontier.
  - Language: new code/schema identifiers English; existing docs keep their language.

STATUS AT HANDOVER (already in place — verify, do not rewrite):
  - app/sql/cinehausdb.sql  -> Rev. 63 block (11 tables + 10 Benutzer columns
    + TreueStufe/TreuePraemie seeds + 4 Konfiguration keys).
  - app/includes/member_center.php  (tier/identity/watchlist/journal helpers).
  - dev_and_test/tes_seed/seed_members_expanded.php  (IDs 2001-2150, 150 members + satellites).
  - dev_and_test/tes_seed/seed_movies_2026.php       (22 films, IDs 401-422 + showtimes).
  - dev_and_test/tes_seed/seed_archive_collections.php (30 films + 8 collections).
  - dev_and_test/tes_seed/seed_all.php chain updated.

NEXT SLICES (pending — in slice order, gates first):
  1) Run gates: python3 dev_and_test/tools_dev/code_audit.py (exit 0);
     python3 dev_and_test/tools_dev/php_lint_fallback.py kino (0 findings);
     sudo mariadb -u root < app/sql/cinehausdb.sql (idempotent);
     php dev_and_test/tes_seed/seed_all.php (or the 3 Rev. 63 seeders individually).
  2) API v2 member endpoints (api/v2 style inside app/api/ or new app/api/v2.php):
     - GET  members/{id}/loyalty            (tier, points, next tier, vouchers)
     - POST members/{id}/loyalty/redeem     (points -> MitgliedPraemie, server calc)
     - GET/POST/DELETE members/{id}/watchlist[/{filmId}]
     - GET/POST members/{id}/seat-preferences
     - GET  members/{id}/journal   POST members/{id}/journal/{filmId}
     - GET  members/{id}/stats     GET members/{id}/recommendations
     - POST group-bookings  GET/POST group-bookings/{code}[/join|/reserve-seats|/pay-share]
     Reuse member_center.php; enforce ownership via session (benutzer_id()); CSRF on POST.
  3) Member-area UI (ch-* design system; no new JS libs):
     - CineClub wallet tab (tier badge, points meter, voucher grid)
     - CinePass digital pass (QR via existing qr_svg_erzeugen()/member QR hash)
     - Watchlist grid + seat-preference picker
     - Group booking wizard + share link (?gruppe=CODE)
     - Journal timeline + stats charts (inline SVG pattern from admin_statistics)
  4) Archive/classics/collections UI: ?seite=kollektionen, ?seite=kollektion&id=N,
     classic filter on ?seite=archive (year/decade/director/genre).
  5) Group-booking checkout MUST reuse Sitzsperre (5-min hold) in one transaction.

ACCEPTANCE (per slice):
  - All gates above green; slice report per 02_vertical_slice_checklist.md format.
  - Counter SQL in 06_rev63_schema_and_seeds.md §6 returns expected counts.
  - No regressions in existing suites; no secrets; fictional test data only.
```

## Notes for the human operator

- If the host lacks the `php` CLI, the lint + seed gates stay **UNVERIFIED** —
  record that honestly in the ACT progress log (project rule).
- Gate results go into `../IMPLEMENTATION_STATUS.md` §S6–S13 rows and
  `09_Testing_QA_and_Operations/04_implementation_status_tracker.md` §18.1.
