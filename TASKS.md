# TASKS — Marketing Module Consolidation & F-103…F-114

> Execute top-to-bottom in ACT MODE · status legend `[ ]` open / `[x]` done
> Blueprint: `PLAN.md` (frozen 2026-12-31) · Roadmap: `docs/project_planning/future_roadmap/03_CONTENT_CMS_MEDIA_AND_MARKETING_ROADMAP.md`

## Handoff Block (ACT MODE entry)

- Milestone: Mgmt marketing consolidation (Part A) + F-103…F-114 · Date 2026-12-31
- Stack: PHP 8.5 · MariaDB 11.4 · Apache 2.4 mod_php · vanilla JS/CSS · no framework/Composer/npm/CDN
- Architecture: front-controller monolith (`index.php` → `Seite` enum → `dispatch.php`) · page→controller→view
- Load first: `AGENTS.md` · `AGENT.md` · `PLAN.md` · `app/core/router/{seite_enum,route_metadata,dispatch}.php` ·
  `app/core/auth/rbac_map.php` · `app/includes/marketing_lib.php` · `app/includes/marketing_ads_lib.php` ·
  `app/pages|controllers|views/admin_marketing.php` · `app/sql/cinehausdb.sql` (marketing block)
- Modify (5): `seite_enum.php` · `route_metadata.php` · `dispatch.php` · `rbac_map.php` · `cinehausdb.sql`
- Create: per-route trio (page+controller+view) for the 16 admin routes of PLAN §2.3 + `pages/api_public_banners.php` +
  5 tab views + `includes/marketing_helpers.php` (+ `includes/qr_lib.php` at F-107; + trigger cron at F-109)
- Verify: `php -l <file>` · `bash dev_and_test/tests/quality_gate.sh` · `python3 dev_and_test/tools_dev/code_audit.py` ·
  media-path grep (PLAN §6) · `wc -l` < 350 · `sudo mariadb -u root < app/sql/cinehausdb.sql`
- DoD: gates green · zero hardcoded media paths · `__t()` on every admin string · `marketing.manage` everywhere ·
  schema idempotent · smoke 47/49 baseline · existing marketing routes unchanged

## Slice 0 — Core Marketing Shell, RBAC, Schema, Helpers

- [ ] **T0.1** EDIT `app/core/router/seite_enum.php` — add 17 cases from PLAN §2.3 (16 `Admin*` + `ApiPublicBanners`)
  before the closing `}`. AC: `php -l` clean; `grep -c "case Admin"` grew by 16; `case ApiPublicBanners` present.
  V: `php -l app/core/router/seite_enum.php && grep -c ApiPublicBanners app/core/router/seite_enum.php`
- [ ] **T0.2** EDIT `app/core/router/route_metadata.php` — 17 `match` arms:
  `Seite::AdminAdSlots => 'Management Center: Werbeplätze – CINEHAUS'` … (labels: Ad Slots, Dayparting,
  Maskottchen-Assets, Fake-Brand-Anzeigen, Promo-Generator, Zielgruppen, Impressionen, Social-Kanäle,
  QR/UTM-Builder, A/B-Tests, Trigger-Regeln, Presse-Kits, Sponsoren, Copywriter, Banner, ROI-Dashboard);
  `Seite::ApiPublicBanners => 'CINEHAUS – Banner API'`. AC: `php -l` clean; 17 arms added.
  V: `php -l app/core/router/route_metadata.php`
- [ ] **T0.3** EDIT `app/core/auth/rbac_map.php` — 16 entries `'<route value>' => 'marketing.manage'` in
  `seiten_recht_map()` (NOT `api_public_banners` — public). AC: `php -l`; `'marketing.manage'` count +16.
  V: `php -l app/core/auth/rbac_map.php && grep -c "marketing.manage" app/core/auth/rbac_map.php`
- [ ] **T0.4** EDIT `app/core/router/dispatch.php` — add 16 routes to `$adminShellRoutes`; add a pure-JSON
  dispatch block for `api_public_banners` BEFORE the layout (mirror the `api_public_display` block, include
  `pages/api_public_banners.php` + exit). AC: `php -l`; both anchors found.
  V: `php -l app/core/router/dispatch.php && grep -n "admin_ad_slots\|api_public_banners" app/core/router/dispatch.php`
- [ ] **T0.5** EDIT `app/sql/cinehausdb.sql` — append the Rev. Marketing-Unified block verbatim from PLAN §3.2
  (T-1…T-11, slot/config/permission seeds, status row). AC: root import clean; 11 tables exist.
  V: `sudo mariadb -u root < app/sql/cinehausdb.sql` then
  `mariadb -u root -e "USE cinemagsys; SHOW TABLES LIKE '%ad_slots%'; SHOW TABLES LIKE '%in_app_banners%';"`

- [ ] **T0.6** CREATE `app/includes/marketing_helpers.php` (≤300 lines; `declare(strict_types=1)`; never throw):
  `marketing_resolve_media_path(string $ref, string $preset): ?string` ·
  `marketing_get_slot(string $code): ?array` · `marketing_list_slots(bool $activeOnly = true): array` ·
  `marketing_promo_validate_input(array $in): array` (PLAN §4.1.2) ·
  `marketing_check_dayparting(int $adId): bool` (PLAN §3.3) · `marketing_active_banners(string $placement, string $locale = 'de'): array` ·
  `marketing_doi_issue_token(): string` (bin2hex(random_bytes(16))) ·
  `marketing_bulk_promo_codes(int $count, array $cfg): array` ·
  `marketing_ab_winner(array $t): string` (rule PLAN §3.3) ·
  `marketing_trigger_config_decode(?string $json): array` · `marketing_csv_stream(array $rows, array $cols): void`.
  AC: `php -l` clean; all DB via `pdo()->prepare()`. V: `php -l app/includes/marketing_helpers.php`
- [ ] **T0.7** EDIT `app/controllers/admin_marketing.php` — whitelist `$tab = match ($_GET['tab'] ?? 'overview')`
  over `overview|campaigns|ads|promos|brand` (default `overview`); keep `marketing_count_stats()`.
  AC: `php -l` clean; unknown tab falls back. V: `php -l app/controllers/admin_marketing.php`
- [ ] **T0.8** EDIT `app/views/admin_marketing.php` — replace button grid with 5-tab nav
  (`?seite=admin_marketing&tab=<key>`, `__t()` labels from PLAN §2.2: `mkt_tab_overview` …
  `mkt_tab_brand`); include `views/marketing_tab_{$tab}.php`; keep KPI cards.
  AC: `php -l` clean; `< 350` lines. V: `php -l app/views/admin_marketing.php && wc -l app/views/admin_marketing.php`
- [ ] **T0.9** CREATE 5 tab views `app/views/marketing_tab_{overview,campaigns,ads,promos,brand}.php` —
  section cards with deep-links to existing routes (`admin_campaigns`, `admin_ads`, `admin_social_posts`,
  `admin_email_campaigns`, `admin_promo_codes`, `admin_event_marketing`, `admin_template_editor`,
  `admin_sim_marketing`; F-095 → `admin_specials`; F-098 → `admin_signage`) + links to the new feature routes;
  all labels `__t()`. AC: `php -l` on all 5; each < 100 lines.
  V: `for f in app/views/marketing_tab_*.php; do php -l $f && wc -l $f; done`

**Slice 0 verification**
`php -l app/core/router/seite_enum.php app/core/router/route_metadata.php app/core/router/dispatch.php app/core/auth/rbac_map.php app/includes/marketing_helpers.php app/controllers/admin_marketing.php app/views/admin_marketing.php` ·
`python3 dev_and_test/tools_dev/code_audit.py` · open `?seite=admin_marketing&tab=overview` as mgmt → 5 tabs render.

## Slice P1 — F-077 (Ad Slots) · F-103 (Promo Generator) · F-113 (Banners)

### F-077 — Ad slot manager (`admin_ad_slots`, `ad_slots`)
- [ ] **T1.1** CREATE `app/controllers/admin_ad_slots.php` — `requireRecht('marketing.manage')`;
  POST `action=create|update|toggle` (+ `darf_schreiben()`, `csrf_verify()`); validation PLAN §4.1.3;
  table `ad_slots`; `audit('marketing_ad_slot_create'|'marketing_ad_slot_update'|'marketing_ad_slot_toggle','ad_slot',$code)`;
  vars `$slots,$editing,$errors,$ok`; `$renderView = true`. AC: `php -l`; create+toggle persist; bad slug → `$errors`.
  V: `php -l app/controllers/admin_ad_slots.php`
- [ ] **T1.2** CREATE `app/pages/admin_ad_slots.php` — thin delegator (mirror `pages/admin_marketing.php`).
  AC: `php -l`. V: `php -l app/pages/admin_ad_slots.php`
- [ ] **T1.3** CREATE `app/views/admin_ad_slots.php` — table (code/name/surface badge/aspect/active/actions) +
  create/edit form (`csrf_token()`); keys `mkt_slot_title`, `mkt_slot_surface_*`, `mkt_aspect_21:9|16:9|9:16|2:3`,
  `mkt_create`, `mkt_edit`, `mkt_activate`, `mkt_deactivate`. AC: `php -l`; `< 350` lines; 5 seeded slots render.
  V: `php -l app/views/admin_ad_slots.php && wc -l app/views/admin_ad_slots.php`

### F-103 — Promo code generator (`admin_promo_generator`, `promo_codes`)
- [ ] **T1.4** CREATE `app/controllers/admin_promo_generator.php` — actions `create|bulk|toggle`;
  `marketing_promo_validate_input()`; `marketing_generate_promo_code()` (existing) / `marketing_bulk_promo_codes()`;
  table `promo_codes`; `audit('marketing_promo_create'|'marketing_promo_bulk'|'marketing_promo_toggle','promo_code',$code)`;
  vars `$promoCodes,$generatedCode,$bulkCodes,$errors`. AC: `php -l`; pct > 100 rejected; codes inserted.
  V: `php -l app/controllers/admin_promo_generator.php`
- [ ] **T1.5** CREATE `app/pages/admin_promo_generator.php` — delegator. AC: `php -l`.
- [ ] **T1.6** CREATE `app/views/admin_promo_generator.php` — form (type incl. 2-for-1 → `combo_deal`, value,
  valid_from/until, usage_limit, campaign select) + codes table + bulk grid + copy button
  (`navigator.clipboard`, progressive); keys `mkt_promo_*`, `mkt_copy_clipboard`.
  AC: `php -l`; `< 350` lines. V: `php -l app/views/admin_promo_generator.php && wc -l app/views/admin_promo_generator.php`

### F-113 — Push & in-app banners (`admin_banners`, `api_public_banners`, `in_app_banners`)
- [ ] **T1.7** CREATE `app/controllers/admin_banners.php` — actions `create|update|toggle`; table `in_app_banners`;
  validation PLAN §4.1.9; `audit('marketing_banner_create'|'marketing_banner_update'|'marketing_banner_toggle','banner',$id)`;
  vars `$banners,$editing,$errors`. AC: `php -l`; start<end enforced. V: `php -l app/controllers/admin_banners.php`
- [ ] **T1.8** CREATE `app/pages/admin_banners.php` + `app/views/admin_banners.php` — list (placement badge,
  message preview, severity colour, dates, active toggle) + form; keys `mkt_banner_top_bar|modal|kiosk|schedule`,
  `mkt_severity_info|warning|urgent`. AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_banners.php && wc -l app/views/admin_banners.php`
- [ ] **T1.9** CREATE `app/pages/api_public_banners.php` — public JSON (no auth, dispatched pre-layout T0.4):
  `marketing_active_banners($_GET['placement'] ?? 'top_bar', $_GET['locale'] ?? 'de')` → `{data:[...]}`;
  `Content-Type: application/json; charset=utf-8`; empty → `{"data":[]}`; reuse rate-limit guard (100 req/min/IP).
  AC: `php -l`; seeded active banner returned; expired rows excluded. V: `php -l app/pages/api_public_banners.php`
- [ ] **T1.10** EDIT `app/includes/header.php` — render `top_bar` banner server-side via `marketing_active_banners()`
  (only if rows); dismiss button with `localStorage` key `banner_dismissed_{banner_id}`.
  AC: `php -l`; banner shows, dismissal persists, hides after `end_at`. V: `php -l app/includes/header.php`

**Slice P1 verification**
`php -l` on the 10 new PHP files + `header.php` · open each of the 3 routes as mgmt → list + form render ·
`?seite=api_public_banners` (logged out) → JSON · `grep -rn "app/media/" app/views app/controllers | wc -l` → 0.

## Slice P2 — F-104 · F-105 · F-107 · F-111 · F-112

### F-104 — Audience & list manager (`admin_audiences`, `newsletter_subscribers`)
- [ ] **T2.1** CREATE `app/controllers/admin_audiences.php` — actions `add|confirm|unsubscribe|import` +
  `?export=csv&status=`; table `newsletter_subscribers`; `marketing_doi_issue_token()`; confirm checks token +
  TTL (`marketing_doi_token_ttl_days`), sets `doi_confirmed_at`; unsubscribe sets `status='unsubscribed'` +
  `unsubscribed_at`; CSV via `marketing_csv_stream()` (headers `email,status,tags,doi_confirmed_at,source,created_at`);
  `audit('marketing_subscriber_add'|'marketing_subscriber_confirm'|'marketing_subscriber_unsubscribe','subscriber',$email)`;
  vars `$subscribers,$filters,$errors`. AC: `php -l`; DOI flow works; export streams CSV.
  V: `php -l app/controllers/admin_audiences.php`
- [ ] **T2.2** CREATE `app/pages/admin_audiences.php` + `app/views/admin_audiences.php` — table w/ status+tag
  filters, add form, confirm/unsubscribe buttons, export link; keys `mkt_subscriber_*`, `mkt_doi_*`.
  AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_audiences.php && wc -l app/views/admin_audiences.php`

### F-105 — Ad impression & click tracker (`admin_impressions`, `campaign_analytics`)
- [ ] **T2.3** CREATE `app/controllers/admin_impressions.php` — dashboard aggregating `campaign_analytics`
  (`SUM(impressions)`, `SUM(clicks)`, CTR = clicks/impressions*100, 0-guard) grouped by day; filters
  `ad_id`, `from`, `to`; vars `$rows,$summary,$filters`; recording hooks reuse existing
  `marketing_track_impression()` / `marketing_track_click()` (no new endpoints).
  AC: `php -l`; zero-division safe. V: `php -l app/controllers/admin_impressions.php`
- [ ] **T2.4** CREATE `app/pages/admin_impressions.php` + `app/views/admin_impressions.php` — KPI cards
  (impressions, clicks, avg CTR) + per-ad table + date range; keys `mkt_impression_*`, `mkt_ctr_*`.
  AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_impressions.php && wc -l app/views/admin_impressions.php`

### F-107 — QR code & UTM builder (`admin_qr_builder`, `utm_links`, `includes/qr_lib.php`)
- [ ] **T2.5** CREATE `app/includes/qr_lib.php` — pure-PHP SVG QR generator (stdlib only, ≤350 lines):
  `qr_svg(string $data): string` (quiet zone, ECC M) · `qr_save_svg(string $data, string $ref): ?string`.
  AC: `php -l`; output starts `<svg`; deterministic for fixed input. V: `php -l app/includes/qr_lib.php`
- [ ] **T2.6** CREATE `app/controllers/admin_qr_builder.php` — `action=create` (validation PLAN §4.1.6; URL via
  `http_build_query()`; insert `utm_links`; `qr_save_svg()` → `qr_svg_ref`/`qr_png_ref`); GET
  `?download=<utm_id>&format=svg|png` streams with correct content-type (404 unknown);
  `audit('marketing_utm_create','utm_link',$utm_id)`; vars `$links,$created,$errors`.
  AC: `php -l`; UTM URL correct; download works. V: `php -l app/controllers/admin_qr_builder.php`
- [ ] **T2.7** CREATE `app/pages/admin_qr_builder.php` + `app/views/admin_qr_builder.php` — form + live UTM
  preview text + QR preview + history table; keys `mkt_utm_*`, `mkt_qr_*`.
  AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_qr_builder.php && wc -l app/views/admin_qr_builder.php`

### F-111 — Partner & sponsor portal (`admin_sponsors`, `sponsor_contracts`)
- [ ] **T2.8** CREATE `app/controllers/admin_sponsors.php` — actions `create|update|cancel|bump_play`
  (validation PLAN §4.1.10); table `sponsor_contracts`; slot select via `marketing_list_slots()`;
  `audit('marketing_sponsor_create'|'marketing_sponsor_update'|'marketing_sponsor_cancel'|'marketing_sponsor_bump','sponsor_contract',$id)`;
  vars `$contracts,$editing,$errors`. AC: `php -l`; dates validated; bump increments `proof_of_play_count`.
  V: `php -l app/controllers/admin_sponsors.php`
- [ ] **T2.9** CREATE `app/pages/admin_sponsors.php` + `app/views/admin_sponsors.php` — contract table
  (sponsor, dates, budget vs spent, proof-of-play, status) + form; keys `mkt_sponsor_*`.
  AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_sponsors.php && wc -l app/views/admin_sponsors.php`

### F-112 — AI marketing copywriter (`admin_copywriter`; protected `docs/toolbox/ai_toolbox/` only)
- [ ] **T2.10** CREATE `app/controllers/admin_copywriter.php` — `action=generate` (JSON): prompt ≤ 1000 chars;
  budget check vs `marketing_ai_budget_cap_usd` (15); invoke toolbox CLI only if dir exists
  (`exec('python -m docs.toolbox.ai_toolbox … ' . escapeshellarg(...))` or toolbox text entry point);
  parse JSON → `{data:{text,model,fallback:false}}`; unavailable → fallback from `document_templates`
  (`email_generic`, de/en) with `fallback:true`; `audit('marketing_copy_generate','promo_copy',$lang)`.
  AC: `php -l`; offline path returns 200 + `fallback:true`; no external LLM endpoint direct calls.
  V: `php -l app/controllers/admin_copywriter.php`
- [ ] **T2.11** CREATE `app/pages/admin_copywriter.php` + `app/views/admin_copywriter.php` — prompt textarea,
  lang toggle de/en, tone select, generate button, result box + fallback template list; keys `mkt_copy_*`.
  AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_copywriter.php && wc -l app/views/admin_copywriter.php`

**Slice P2 verification**
`php -l` on all new files of the slice · open 5 routes as mgmt → render · DOI confirm → `status=confirmed` ·
`?export=csv` downloads · `?download=<utm_id>&format=svg` serves `image/svg+xml` ·
`grep -rn "app/media/" app/views app/controllers | wc -l` → 0.

## Slice P3 — F-106 · F-108 · F-109 · F-110 · F-114

### F-106 — Social channel connector (`admin_social_connectors`; `configurations` key `marketing_social_channels`)
- [ ] **T3.1** CREATE `app/controllers/admin_social_connectors.php` — actions `save|test`; persists JSON
  `{platform:{enabled,secret_env_var,account_label,health,last_check_at}}` into `configurations` key
  `marketing_social_channels` (NEVER a secret value — env-var NAME only); `test` checks `getenv($var) !== false`
  → health `ok`/`disconnected` + `last_check_at`; `audit('marketing_social_save'|'marketing_social_test','social_channel',$platform)`;
  vars `$channels,$errors`. AC: `php -l`; no secret echoed/rendered. V: `php -l app/controllers/admin_social_connectors.php`
- [ ] **T3.2** CREATE `app/pages/admin_social_connectors.php` + `app/views/admin_social_connectors.php` —
  platform cards (Instagram/Facebook/TikTok/YouTube) with connected badge, env-var input, test button,
  manual-export fallback hint; keys `mkt_social_*`.
  AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_social_connectors.php && wc -l app/views/admin_social_connectors.php`

### F-108 — A/B campaign testing (`admin_ab_testing`, `ab_tests`)
- [ ] **T3.3** CREATE `app/controllers/admin_ab_testing.php` — actions `create|start|conclude`;
  validation PLAN §4.1.7; table `ab_tests`; `conclude` computes winner via `marketing_ab_winner()` and sets
  `ended_at`; `audit('marketing_ab_create'|'marketing_ab_start'|'marketing_ab_conclude','ab_test',$id)`;
  vars `$tests,$editing,$errors`. AC: `php -l`; rule (≥50 clicks, ≥1.0pp) applied.
  V: `php -l app/controllers/admin_ab_testing.php`
- [ ] **T3.4** CREATE `app/pages/admin_ab_testing.php` + `app/views/admin_ab_testing.php` — test list,
  create form (type creative/email_subject, slot/ad/email selects), results (CTR A vs B, winner badge);
  keys `mkt_ab_*`. AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_ab_testing.php && wc -l app/views/admin_ab_testing.php`

### F-109 — Automated trigger rules (`admin_trigger_rules`, `trigger_rules`, cron runner)
- [ ] **T3.5** CREATE `app/controllers/admin_trigger_rules.php` — actions `create|update|toggle`;
  validation PLAN §4.1.8; table `trigger_rules`; `action_config` decoded via
  `marketing_trigger_config_decode()`; `audit('marketing_trigger_create'|'marketing_trigger_update'|'marketing_trigger_toggle','trigger_rule',$id)`;
  vars `$rules,$editing,$errors`. AC: `php -l`; invalid JSON rejected.
  V: `php -l app/controllers/admin_trigger_rules.php`
- [ ] **T3.6** CREATE `app/pages/admin_trigger_rules.php` + `app/views/admin_trigger_rules.php` —
  rule list + form (trigger_event select, delay, action_type, config fields, opt-out checkbox) + execution
  counters; keys `mkt_trigger_*`. AC: `php -l` both; view `< 350`.
  V: `php -l app/views/admin_trigger_rules.php && wc -l app/views/admin_trigger_rules.php`
- [ ] **T3.7** CREATE `dev_and_test/tes_seed/marketing_trigger_cron.php` — CLI runner (Dev/Test asset,
  AGENT.md §6 exception): `--dry-run` flag; iterates active rules per `trigger_event`, skips
  `newsletter_subscribers.status='unsubscribed'` when `opt_out_respect=1`, increments `executions_count`,
  sets `last_executed_at`, writes `audit_log` (`marketing_trigger_run`), updates `marketing_trigger_last_run`.
  AC: `php -l`; dry-run performs zero writes. V: `php -l dev_and_test/tes_seed/marketing_trigger_cron.php`

### F-110 — Press & media kit manager (`admin_press_kit`, `press_kits`)
- [ ] **T3.8** CREATE `app/controllers/admin_press_kit.php` — actions `create|update|publish`;
  table `press_kits`; `publish` → `is_public=1` + random `access_token` (gated link);
  `audit('marketing_press_create'|'marketing_press_update'|'marketing_press_publish','press_kit',$id)`;
  vars `$kits,$editing,$errors`. AC: `php -l`; token generated on publish. V: `php -l app/controllers/admin_press_kit.php`
- [ ] **T3.9** CREATE `app/pages/admin_press_kit.php` + `app/views/admin_press_kit.php` — kit list +
  form (title DE/EN, body DE/EN, release_date, public toggle, media refs); keys `mkt_press_*`.
  AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_press_kit.php && wc -l app/views/admin_press_kit.php`

### F-114 — Marketing ROI dashboard (`admin_roi_dashboard`)
- [ ] **T3.10** CREATE `app/controllers/admin_roi_dashboard.php` — aggregates within `from`/`to`:
  `promo_codes.usage_count`, `campaign_analytics` sums + CTR, `reservations.total_price` (ticket revenue),
  `reservation_items` combo revenue; ROI = attributed revenue / spend (0-guard); vars
  `$summary,$campaigns,$promos,$filters`. AC: `php -l`; empty data → zeros, no division errors.
  V: `php -l app/controllers/admin_roi_dashboard.php`
- [ ] **T3.11** CREATE `app/pages/admin_roi_dashboard.php` + `app/views/admin_roi_dashboard.php` —
  KPI cards + campaign/promo correlation tables + date range; keys `mkt_roi_*`.
  AC: `php -l` both; view `< 350`. V: `php -l app/views/admin_roi_dashboard.php && wc -l app/views/admin_roi_dashboard.php`

**Slice P3 verification**
`php -l` on all new files of the slice · cron runner `--dry-run` writes nothing · A/B conclude sets a winner decision ·
social secret never rendered (view source check) · ROI dashboard renders with zero data.

## Master Verification (run before closing the milestone)

```bash
# 1) syntax sweep on every touched/new PHP file
find app dev_and_test/tes_seed -name "*.php" -newer PLAN.md -exec php -l {} \; 2>&1 | grep -v "No syntax errors"

# 2) repo gates
bash dev_and_test/tests/quality_gate.sh
python3 dev_and_test/tools_dev/code_audit.py

# 3) zero hardcoded media paths in the marketing UI
grep -rn "app/media/" app/pages app/views app/controllers \
  | grep -v "media_pool\|_ref\|poster_url\|media_path\|thumbnail_path" | wc -l   # expect 0

# 4) file-size cap
wc -l app/pages/admin_ad_slots.php app/controllers/admin_ad_slots.php app/views/admin_ad_slots.php app/includes/marketing_helpers.php

# 5) schema idempotent import (root only, twice = idempotent)
sudo mariadb -u root < app/sql/cinehausdb.sql
sudo mariadb -u root < app/sql/cinehausdb.sql

# 6) regression baseline
bash dev_and_test/tests/smoke.sh http://localhost:8081   # 47/49 baseline (2 known seat deviations)
```

## Definition of Done (all must be true)

- [ ] `php -l` clean on every new/modified file
- [ ] `quality_gate.sh` exits 0 · `code_audit.py` exits 0
- [ ] zero hardcoded media paths (`grep` gate returns 0)
- [ ] all new/modified files < 350 lines (`wc -l`); PLAN.md noted exception only
- [ ] every visible admin string wrapped in `__t('DE','EN')`
- [ ] every new admin route gated `marketing.manage` (map + `requireRecht` + `darf_schreiben` on writes)
- [ ] every mutation writes an `audit()` row (`marketing_*` action prefix)
- [ ] schema import idempotent (2× root import clean); 11 new tables + seeds present
- [ ] `api_public_banners` works logged-out; admin routes 403 without permission
- [ ] smoke baseline holds (no new failures) · existing marketing routes unchanged
- [ ] AI copywriter only routes through `docs/toolbox/ai_toolbox/`; offline → `fallback:true` template text
- [ ] roadmap `03_CONTENT_CMS_MEDIA_AND_MARKETING_ROADMAP.md` already reflects F-103…F-114 (done in PLAN MODE)