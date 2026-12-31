# PLAN — Marketing Module Consolidation & F-103…F-114 (ACT MODE Blueprint)

> Status: plan frozen 2026-12-31 (PLAN MODE) · for a fresh ACT MODE session (`deepseek/deepseek-v4.1-flash-1214`)
> Milestone: Mgmt marketing consolidation (Part A) + 12 new marketing features (F-103…F-114)
> Precedence: `AGENTS.md` → `AGENT.md` → `workflows/` → `blueprints/` → this plan.
> Roadmap: `docs/project_planning/future_roadmap/03_CONTENT_CMS_MEDIA_AND_MARKETING_ROADMAP.md`
> Prior-milestone handoff archived: `docs/completed/rev120_gastro_handoff_archive.md`.

## 1. Activated Roles, Skills, Blueprints & Workflows

| Artefact | Path (template library) | Why loaded |
|---|---|---|
| Senior Principal Software Architect | roles/architecture/senior-principal-software-architect.md | Route map, 5-tab shell, FE/BE boundary |
| Discovery Domain Analyst | roles/architecture/discovery-domain-analyst.md | ERD + state machines |
| Senior Software Engineer | roles/engineering/senior-software-engineer.md | PHP controller/view/library details |
| Senior UI/UX Designer | roles/design-ux/senior-ui-ux-designer.md | Admin shell tabs, KPI cards, tables |
| Database Migration Specialist | roles/engineering/database-migration-specialist.md | Guarded idempotent SQL, indexes, FKs |
| Senior Documentation Specialist | roles/quality-docs/senior-documentation-specialist.md | Roadmap sync, handoff artefacts |
| rbac-auth | blueprints/architecture/rbac-auth.md | `marketing.manage` gates, fail-closed map |
| backend-architecture | blueprints/backend/backend-architecture.md | controller→library→view, `audit()`, never-throw |
| frontend-architecture + admin-shell-panel | blueprints/frontend/frontend-architecture.md · blueprints/frontend/admin-shell-panel.md | `ch-*` design system, `$inAdminShell` |
| api-contract | blueprints/api/api-contract.md | v1 endpoint schemas, status codes |
| i18n-bilingual-runtime | blueprints/backend/i18n-bilingual-runtime.md | `__t()` DE/EN in every admin string |
| media-studio + ai_toolbox | toolbox/pipelines/media-studio.md · docs/toolbox/ai_toolbox/README.md | 4 presets, pool helpers, $15 cap, 3 models |
| 05-vertical-slice-protocol | workflows/05-vertical-slice-protocol.md | 8 gates per slice, 350-line cap |
| HANDOFF_CHECKLIST.md | template-library root | PLAN→ACT exit gate |

## 2. Architecture & Navigation Spec

### 2.1 Verified baseline (discovery 2026-12-31)

- Routes (`marketing.manage`): `admin_marketing`, `admin_campaigns`, `admin_ads`, `admin_social_posts`,
  `admin_email_campaigns`, `admin_messenger`, `admin_promo_codes`, `admin_template_editor`,
  `admin_sim_marketing`, `admin_event_marketing` (`app/core/router/seite_enum.php`, `app/core/auth/rbac_map.php`).
- Router chain: `app/index.php` → `core/router/{seite_enum,route_metadata,dispatch}.php`;
  RBAC: `core/auth/rbac_map.php` (`seiten_recht_map()`, `hat_recht()`, `requireRecht()`, `darf_schreiben()`).
- Tables (in `app/sql/cinehausdb.sql`): `marketing_campaigns`, `marketing_ads`, `promo_codes`,
  `campaign_analytics`, `social_posts`, `email_campaigns`, `messenger_broadcasts`, `text_overlays`,
  `event_marketing_links`.
- Libs: `app/includes/marketing_lib.php` (`marketing_json_array`, campaign/ad helpers),
  `app/includes/marketing_ads_lib.php` (`marketing_track_impression`, `marketing_track_click`,
  `marketing_validate_promo_code`, `marketing_active_ads_for_context`, `marketing_count_stats`,
  `marketing_generate_promo_code`, `marketing_nextcloud_sync_enabled`).
- Page pattern: thin delegator `app/pages/<route>.php` → controller sets `$renderView = true`
  → view renders (`if (empty($inAdminShell)) echo ch_page_header(...)`).
- Writes: `csrf_token()` / `csrf_verify()`, permission via `requireRecht()`, `audit('aktion','objekt','detail')`.
- `integration_enabled('<name>')` resolves `integrations.json` → `CINEHAUS_INTEGRATION_*` → OFF.

### 2.2 Unified 5-tab shell (`admin_marketing`)

Convert `admin_marketing` into a tabbed shell: `?seite=admin_marketing&tab=<key>`.
Tab key whitelist via `match()`; unknown tab → `overview`. Existing individual routes stay intact.

| Tab key | `__t()` label DE / EN | Included view | Features |
|---|---|---|---|
| `overview` | Übersicht & Analyse / Overview & Analytics | `views/marketing_tab_overview.php` | F-076 · F-081 · F-114 |
| `campaigns` | Kampagnen & Kanäle / Campaigns & Channels | `views/marketing_tab_campaigns.php` | F-079 · F-080 · F-104 · F-106 · F-108 · F-109 · F-112 |
| `ads` | Werbeplätze & Bildschirme / Ad Slots & Screens | `views/marketing_tab_ads.php` | F-077 · F-098 · F-099 · F-105 · F-111 · F-113 |
| `promos` | Aktionen & Angebote / Promos & Offers | `views/marketing_tab_promos.php` | F-095 · F-103 · F-107 |
| `brand` | Marke & Medien / Brand & Media | `views/marketing_tab_brand.php` | F-082 · F-078 · F-110 |

Tab nav: `<a class="ch-btn ch-btn--primary" href="?seite=admin_marketing&tab=<key>">` + `__t(...)`.
F-095 (combo cards) and F-098 (signage playlist) surface as deep-links to existing
`admin_specials` / `admin_signage` — no new route; `admin_signage` keeps `signage.manage`.

### 2.3 Route map — 17 new enum cases (`seite_enum.php`)

| Enum case | Value | Perm | Feature |
|---|---|---|---|
| `AdminAdSlots` | `admin_ad_slots` | marketing.manage | F-077 |
| `AdminDayparting` | `admin_dayparting` | marketing.manage | F-099 |
| `AdminMascotAssets` | `admin_mascot_assets` | marketing.manage | F-082 |
| `AdminFakeBrands` | `admin_fake_brands` | marketing.manage | F-078 |
| `AdminPromoGenerator` | `admin_promo_generator` | marketing.manage | F-103 |
| `AdminAudiences` | `admin_audiences` | marketing.manage | F-104 |
| `AdminImpressions` | `admin_impressions` | marketing.manage | F-105 |
| `AdminSocialConnectors` | `admin_social_connectors` | marketing.manage | F-106 |
| `AdminQrBuilder` | `admin_qr_builder` | marketing.manage | F-107 |
| `AdminAbTesting` | `admin_ab_testing` | marketing.manage | F-108 |
| `AdminTriggerRules` | `admin_trigger_rules` | marketing.manage | F-109 |
| `AdminPressKit` | `admin_press_kit` | marketing.manage | F-110 |
| `AdminSponsors` | `admin_sponsors` | marketing.manage | F-111 |
| `AdminCopywriter` | `admin_copywriter` | marketing.manage | F-112 |
| `AdminBanners` | `admin_banners` | marketing.manage | F-113 |
| `AdminRoiDashboard` | `admin_roi_dashboard` | marketing.manage | F-114 |
| `ApiPublicBanners` | `api_public_banners` | public JSON, no auth | F-113 |

Per admin route: enum case + title in `route_metadata.php` (`'Management Center: <Label> – CINEHAUS'`)
+ `seiten_recht_map()` entry `'marketing.manage'` + `$adminShellRoutes[]` in `dispatch.php`
+ page delegator + controller + view. `api_public_banners` dispatches BEFORE the layout
(same block as `api_public_display`), rate-limited, no auth.

### 2.4 RBAC gates

- All new admin routes → `'marketing.manage'` in `seiten_recht_map()` (fail-closed default-deny).
- Defense-in-depth: every controller starts with `requireRecht('marketing.manage')`.
- Write handlers additionally check `darf_schreiben()` (blocks `auditor.readonly` POSTs → 403).
- Every state change calls `audit('<action>', '<object>', '<detail>')` — action prefix `marketing_`.
- Granular sub-permissions deferred (Phase II) — no schema change needed later.

### 2.5 Decoupled fallback contracts (core never breaks)

| Service | Flag / check | Online | Fallback |
|---|---|---|---|
| Stalwart mail | `integration_enabled('mail_local') \|\| integration_enabled('mail_cloud')` | Queue to `mail_outbox` | Status "pending"; CSV export of recipients |
| Social APIs | `configurations` key `marketing_social_channels` (health flag) | Publish via connector | Manual copy-paste + JSON download |
| AI toolbox (F-112) | `is_dir(appRoot/../docs/toolbox/ai_toolbox)` + budget < $15 | Python CLI (`python -m docs.toolbox.ai_toolbox`) | Fallback to `document_templates`; visible badge |
| Nextcloud sync | `marketing_nextcloud_sync_enabled()` (existing helper) | Upload assets | Skip upload; local media refs only |

### 2.6 FE/BE boundary + file-size guardrail

- Views: HTML only (`e()`, `__t()`, `csrf_token()`), zero DB calls, zero business logic.
- Controllers: validation + `pdo()->prepare()` + `audit()`; set `$renderView = true`; no HTML.
- Libraries (`includes/marketing_*.php`): pure helpers, never throw, return arrays.
- Every created/modified file < 350 lines (`wc -l` gate); split views proactively (`admin_<x>_form.php`).
- No framework/Composer/npm/CDN; `declare(strict_types=1);`; 4 spaces; ≤120 cols; `// Rev. N:` markers.
- Media values stored in `*_ref` columns are media-pool references; UI resolves them via
  `marketing_resolve_media_path()` (wraps existing media pool helpers) — zero hardcoded paths.

## 3. Data & State Modeling

### 3.1 ERD (new tables T-1…T-11 + existing relations)

```
members ──< newsletter_subscribers (T-3, member_id FK SET NULL)
marketing_campaigns ──< dayparting_schedules (T-2, CASCADE)
marketing_ads ──< dayparting_schedules (T-2, CASCADE)
marketing_campaigns ──< utm_links (T-6, SET NULL)
ad_slots (T-1) ──< ab_tests (T-7, SET NULL) · sponsor_contracts (T-10, SET NULL)
marketing_ads ──< ab_tests (T-7 ad_id_a/ad_id_b, SET NULL) · sponsor_contracts (T-10, SET NULL)
email_campaigns ──< ab_tests (T-7 email_id, SET NULL)
standalone: mascot_assets (T-4) · fake_brand_ads (T-5) · trigger_rules (T-8)
            press_kits (T-9) · in_app_banners (T-11)
```
`*_ref` columns hold media-pool references (resolved via `marketing_resolve_media_path()`);
no absolute FS paths. F-106 connector state + health lives in `configurations` key
`marketing_social_channels` (JSON; `secret_env_var` name only — never a credential).
F-109 execution log reuses `audit_log` (`marketing_trigger_*`).

### 3.2 DDL — append to `app/sql/cinehausdb.sql` (root import, idempotent)

```sql
-- ==== Rev. Marketing-Unified: Marketing Module Consolidation + F-103...F-114 ====
-- T-1 ad_slots (F-077)
CREATE TABLE IF NOT EXISTS `ad_slots` (
  `slot_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(32) NOT NULL, `name` varchar(80) NOT NULL, `name_en` varchar(80) DEFAULT NULL,
  `surface` enum('foyer','kiosk','web','ticket','print') NOT NULL,
  `aspect_ratio` enum('21:9','16:9','9:16','2:3') NOT NULL,
  `max_file_size_kb` int NOT NULL DEFAULT 2048,
  `is_active` tinyint(1) NOT NULL DEFAULT 1, `sort_order` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`slot_id`), UNIQUE KEY `uq_slot_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-2 dayparting_schedules (F-099)
CREATE TABLE IF NOT EXISTS `dayparting_schedules` (
  `schedule_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` bigint UNSIGNED NOT NULL, `campaign_id` bigint UNSIGNED DEFAULT NULL,
  `day_of_week` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=all,1=Mon..7=Sun',
  `time_from` time NOT NULL, `time_to` time NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`schedule_id`), KEY `idx_dp_ad` (`ad_id`), KEY `idx_dp_campaign` (`campaign_id`),
  CONSTRAINT `fk_dp_ad` FOREIGN KEY (`ad_id`) REFERENCES `marketing_ads` (`ad_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dp_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `marketing_campaigns` (`campaign_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-3 newsletter_subscribers (F-104)
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `subscriber_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` bigint UNSIGNED DEFAULT NULL, `email` varchar(254) NOT NULL,
  `status` enum('pending_doi','confirmed','unsubscribed','bounced') NOT NULL DEFAULT 'pending_doi',
  `doi_token` varchar(64) DEFAULT NULL, `doi_confirmed_at` datetime DEFAULT NULL,
  `unsubscribed_at` datetime DEFAULT NULL, `interest_tags` json DEFAULT NULL,
  `source` varchar(40) DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`subscriber_id`), UNIQUE KEY `uq_nl_email` (`email`),
  KEY `idx_nl_status` (`status`), KEY `idx_nl_member` (`member_id`),
  CONSTRAINT `fk_nl_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-4 mascot_assets (F-082)
CREATE TABLE IF NOT EXISTS `mascot_assets` (
  `asset_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `pose_key` varchar(40) NOT NULL, `name` varchar(80) NOT NULL,
  `alt_text` varchar(200) NOT NULL, `alt_text_en` varchar(200) DEFAULT NULL,
  `media_ref` varchar(255) NOT NULL COMMENT 'media pool ref',
  `surface_variants` json DEFAULT NULL,
  `aspect_preset` enum('movie_poster','display_landscape','display_portrait','marketing_banner') NOT NULL,
  `do_preview_ref` varchar(255) DEFAULT NULL, `dont_preview_ref` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`asset_id`), UNIQUE KEY `uq_mascot_pose_preset` (`pose_key`,`aspect_preset`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-5 fake_brand_ads (F-078)
CREATE TABLE IF NOT EXISTS `fake_brand_ads` (
  `fake_ad_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(80) NOT NULL, `tagline` varchar(200) DEFAULT NULL, `tagline_en` varchar(200) DEFAULT NULL,
  `category` varchar(40) NOT NULL, `media_ref` varchar(255) NOT NULL,
  `aspect_preset` enum('movie_poster','display_landscape','display_portrait','marketing_banner') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`fake_ad_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-6 utm_links (F-107)
CREATE TABLE IF NOT EXISTS `utm_links` (
  `utm_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint UNSIGNED DEFAULT NULL, `base_url` varchar(255) NOT NULL,
  `utm_source` varchar(60) NOT NULL, `utm_medium` varchar(60) NOT NULL, `utm_campaign` varchar(80) NOT NULL,
  `utm_content` varchar(80) DEFAULT NULL, `utm_term` varchar(80) DEFAULT NULL,
  `qr_svg_ref` varchar(255) DEFAULT NULL, `qr_png_ref` varchar(255) DEFAULT NULL,
  `label` varchar(120) DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`utm_id`), KEY `idx_utm_campaign` (`campaign_id`),
  CONSTRAINT `fk_utm_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `marketing_campaigns` (`campaign_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-7 ab_tests (F-108)
CREATE TABLE IF NOT EXISTS `ab_tests` (
  `ab_test_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL, `test_type` enum('creative','email_subject') NOT NULL,
  `variant_a` varchar(200) NOT NULL, `variant_b` varchar(200) NOT NULL,
  `slot_id` bigint UNSIGNED DEFAULT NULL, `ad_id_a` bigint UNSIGNED DEFAULT NULL,
  `ad_id_b` bigint UNSIGNED DEFAULT NULL, `email_id` bigint UNSIGNED DEFAULT NULL,
  `split_ratio` decimal(3,2) NOT NULL DEFAULT 0.50,
  `status` enum('draft','running','concluded') NOT NULL DEFAULT 'draft',
  `winner` enum('A','B','tie','inconclusive') DEFAULT NULL,
  `impressions_a` int NOT NULL DEFAULT 0, `impressions_b` int NOT NULL DEFAULT 0,
  `clicks_a` int NOT NULL DEFAULT 0, `clicks_b` int NOT NULL DEFAULT 0,
  `started_at` datetime DEFAULT NULL, `ended_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ab_test_id`), KEY `idx_ab_status` (`status`),
  CONSTRAINT `fk_ab_slot` FOREIGN KEY (`slot_id`) REFERENCES `ad_slots` (`slot_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ab_ad_a` FOREIGN KEY (`ad_id_a`) REFERENCES `marketing_ads` (`ad_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ab_ad_b` FOREIGN KEY (`ad_id_b`) REFERENCES `marketing_ads` (`ad_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ab_email` FOREIGN KEY (`email_id`) REFERENCES `email_campaigns` (`email_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-8 trigger_rules (F-109)
CREATE TABLE IF NOT EXISTS `trigger_rules` (
  `rule_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `trigger_event` enum('birthday','abandoned_cart','post_visit_feedback','signup_welcome') NOT NULL,
  `name` varchar(120) NOT NULL, `delay_minutes` int NOT NULL DEFAULT 0,
  `action_type` enum('email','promo_code','push') NOT NULL,
  `action_config` json NOT NULL, `opt_out_respect` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1, `executions_count` int NOT NULL DEFAULT 0,
  `last_executed_at` datetime DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rule_id`), KEY `idx_trigger_event` (`trigger_event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-9 press_kits (F-110)
CREATE TABLE IF NOT EXISTS `press_kits` (
  `kit_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL, `title_en` varchar(160) DEFAULT NULL,
  `body_html` mediumtext DEFAULT NULL, `body_html_en` mediumtext DEFAULT NULL,
  `release_date` date DEFAULT NULL, `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `access_token` varchar(64) DEFAULT NULL, `logo_svg_ref` varchar(255) DEFAULT NULL,
  `media_bundle` json DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`kit_id`), KEY `idx_press_public` (`is_public`,`release_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-10 sponsor_contracts (F-111)
CREATE TABLE IF NOT EXISTS `sponsor_contracts` (
  `contract_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `sponsor_name` varchar(120) NOT NULL, `contact_email` varchar(254) DEFAULT NULL,
  `start_date` date NOT NULL, `end_date` date NOT NULL,
  `ad_slot_id` bigint UNSIGNED DEFAULT NULL, `ad_id` bigint UNSIGNED DEFAULT NULL,
  `total_budget` decimal(10,2) DEFAULT NULL, `spent_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `proof_of_play_count` int NOT NULL DEFAULT 0,
  `status` enum('active','expired','cancelled') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`contract_id`), KEY `idx_sponsor_dates` (`start_date`,`end_date`),
  KEY `idx_sponsor_status` (`status`),
  CONSTRAINT `fk_sponsor_slot` FOREIGN KEY (`ad_slot_id`) REFERENCES `ad_slots` (`slot_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sponsor_ad` FOREIGN KEY (`ad_id`) REFERENCES `marketing_ads` (`ad_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-11 in_app_banners (F-113)
CREATE TABLE IF NOT EXISTS `in_app_banners` (
  `banner_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `placement` enum('top_bar','modal','kiosk_overlay','schedule_alert') NOT NULL,
  `message` varchar(500) NOT NULL, `message_en` varchar(500) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL, `priority` int NOT NULL DEFAULT 0,
  `severity` enum('info','warning','urgent') NOT NULL DEFAULT 'info',
  `start_at` datetime NOT NULL, `end_at` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1, `dismissable` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`banner_id`),
  KEY `idx_banner_active_dates` (`is_active`,`start_at`,`end_at`), KEY `idx_banner_placement` (`placement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seeds: 5 canonical slots (idempotent)
INSERT IGNORE INTO `ad_slots` (`slot_id`,`code`,`name`,`name_en`,`surface`,`aspect_ratio`,`sort_order`) VALUES
  (1,'foyer_ultrawide','Foyer LED-Wand','Foyer LED Wall','foyer','21:9',1),
  (2,'kiosk_interstitial','Kiosk Vollbild','Kiosk Interstitial','kiosk','9:16',2),
  (3,'web_hero','Website Hero Banner','Website Hero Banner','web','16:9',3),
  (4,'ticket_footer','Ticket-Fußzeile','Ticket Footer','ticket','16:9',4),
  (5,'print_a4','Druck A4 Poster','Print A4 Poster','print','2:3',5);
INSERT IGNORE INTO `configurations` (`key_name`,`value`,`description`) VALUES
  ('marketing_doi_token_ttl_days','7','Rev. Marketing-Unified: DOI token validity (days)'),
  ('marketing_social_channels','{}','Rev. Marketing-Unified: connector health JSON (secret_env_var names only)'),
  ('marketing_ai_budget_cap_usd','15','Rev. Marketing-Unified: AI toolbox budget cap per session'),
  ('marketing_trigger_last_run','','Rev. Marketing-Unified: last trigger cron run (datetime)');
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
  (1,'marketing.manage'),(5,'marketing.manage'),(6,'marketing.manage'),(14,'marketing.manage');
SELECT 'cinehausdb.sql OK (Rev. Marketing-Unified F-103..F-114)' AS status;

### 3.3 State machines

**Campaign status** (`marketing_campaigns.status`, server-enforced in controller):
`draft → active → paused → active`; any → `completed`. Rules: `start_date ≤ end_date`
(when both set); dates nullable (evergreen); only allowed transitions accepted, others → 400.

**Promo code validity** (`promo_codes`): `active=1` + within `valid_from/valid_until` +
`usage_count < usage_limit` (NULL limit = unlimited) → redeemable via existing
`marketing_validate_promo_code()`. Deactivate = `active=0` (no row delete). F-103 adds
type `2for1` mapped to `combo_deal` with `combo_items` JSON required.

**Newsletter DOI** (`newsletter_subscribers.status`):
`pending_doi → confirmed` (token match + within TTL `marketing_doi_token_ttl_days`);
`confirmed|pending_doi → unsubscribed` (anytime, `unsubscribed_at=NOW()`);
`pending_doi` older than TTL → stays pending, token invalid (re-subscribe re-issues token).
GDPR: `doi_confirmed_at` + `unsubscribed_at` preserved; soft state only, no hard delete.

**Dayparting** (`dayparting_schedules`): ad renders in slot when `is_active=1` AND
`day_of_week` matches (0 = all; SQL `DAYOFWEEK()` returns 1=Sun..7=Sat → convert in PHP:
`dow = ((DAYOFWEEK() + 5) % 7) + 1`) AND `CURTIME() BETWEEN time_from AND time_to` AND ad
enabled + within ad date window. Helper: `marketing_check_dayparting(int $adId): bool`.

**A/B test** (`ab_tests.status`): `draft → running` (sets `started_at`) → `concluded`
(sets `ended_at` + `winner`). Winner rule: both variants ≥ 50 clicks; `|ctr_a − ctr_b| ≥ 1.0`
percentage points → higher CTR wins; else `inconclusive`; equal before threshold → `tie`.

**Banner lifetime** (`in_app_banners`): visible ⇔ `is_active=1 AND NOW() BETWEEN start_at AND end_at`;
public API returns priority-sorted list. Dismissal = client-side `localStorage`
(`banner_dismissed_{banner_id}`) — no server state.

## 4. API Contract Specification

All admin writes are `POST ?seite=<route>` (form pattern, CSRF + `requireRecht('marketing.manage')`).
JSON payloads use `Content-Type: application/json`; response envelope `{data:…}` /
`{error:{code,message}}`. `api_public_banners` is unauthenticated GET JSON (rate-limited).

| Method | Route / action | Request | Response | Codes |
|---|---|---|---|---|
| POST | `admin_ad_slots` `action=create\|update\|toggle` | `{code,name,name_en?,surface,aspect_ratio,max_file_size_kb?,sort_order?,slot_id?}` | redirect + flash | 302 / 400 / 403 |
| POST | `admin_dayparting` `action=create\|update\|toggle` | `{ad_id,campaign_id?,day_of_week,time_from,time_to,schedule_id?}` | redirect | 302 / 400 / 403 |
| POST | `admin_promo_generator` `action=create\|bulk\|toggle` | `{type,value?,valid_from?,valid_until?,usage_limit?,combo_items?,count?}` | redirect; bulk → `$bulkCodes` | 302 / 400 / 403 |
| POST | `admin_audiences` `action=add\|confirm\|unsubscribe\|import` | `{email,tags[]?,source?}` / `{subscriber_id,token}` | redirect | 302 / 400 / 403 |
| GET | `admin_audiences` `?export=csv&status=` | — | `text/csv` stream | 200 / 403 |
| POST | `admin_impressions` (read-only dashboard) | — | view | 200 / 403 |
| POST | `admin_social_connectors` `action=save\|test` | `{platform,enabled,secret_env_var?,account_label?}` | redirect + health | 302 / 400 / 403 |
| POST | `admin_qr_builder` `action=create` | `{base_url,utm_source,utm_medium,utm_campaign,utm_content?,utm_term?,campaign_id?,label?}` | redirect + `$created` | 302 / 400 / 403 |
| GET | `admin_qr_builder` `?download=<utm_id>&format=svg\|png` | — | image stream | 200 / 404 |
| POST | `admin_ab_testing` `action=create\|start\|conclude` | `{name,test_type,variant_a,variant_b,slot_id?,ad_id_a?,ad_id_b?,email_id?,split_ratio?}` | redirect | 302 / 400 / 403 |
| POST | `admin_trigger_rules` `action=create\|update\|toggle` | `{trigger_event,name,delay_minutes,action_type,action_config,opt_out_respect?}` | redirect | 302 / 400 / 403 |
| POST | `admin_press_kit` `action=create\|update\|publish` | `{title,title_en?,body_html?,body_html_en?,release_date?,is_public?,access_token?}` | redirect | 302 / 400 / 403 |
| POST | `admin_sponsors` `action=create\|update\|cancel` | `{sponsor_name,contact_email?,start_date,end_date,ad_slot_id?,ad_id?,total_budget?,notes?}` | redirect | 302 / 400 / 403 |
| POST | `admin_copywriter` `action=generate` | `{prompt,lang:de\|en,tone?,length?}` | JSON `{data:{text,model,fallback:bool}}` | 200 / 400 / 402(budget) / 403 |
| POST | `admin_banners` `action=create\|update\|toggle` | `{placement,message,message_en?,link_url?,priority?,severity,start_at,end_at,dismissable?}` | redirect | 302 / 400 / 403 |
| GET | `api_public_banners?placement=top_bar&locale=de` | — (public) | `{data:[{banner_id,message,link_url,severity,dismissable,end_at}]}` | 200 / 429 |
| GET | `admin_roi_dashboard?from=&to=` | — | view (aggregates) | 200 / 403 |

### 4.1 Server-side validation rules (enforced in controllers)

1. `marketing.manage` via `requireRecht()`; writes also `darf_schreiben()` + `csrf_verify()`.
2. Promo: `type ∈ {discount_pct,discount_fixed,combo_deal,free_item,event_pass}`; `value>0`;
   `discount_pct ≤ 100`; `valid_from ≤ valid_until`; `combo_items` non-empty JSON for `combo_deal`;
   `code` unique (auto: `marketing_generate_promo_code()` → `CH-MKT-XXXXXXXX`).
3. Slot: `code` unique slug `[a-z0-9_]{3,32}`; `surface`/`aspect_ratio` enum-checked.
4. Dayparting: `time_from < time_to`; `day_of_week ∈ 0..7`; ad/campaign exist.
5. Subscribers: `filter_var($email, FILTER_VALIDATE_EMAIL)`; duplicate email → reuse row;
   tags limited to whitelist (`action,comedy,drama,horror,family,scifi,romance,documentary,animation,thriller`).
6. UTM: `base_url` http(s); `utm_*` slug `[A-Za-z0-9_.-]+`; UTM query built with `http_build_query()`.
7. A/B: `split_ratio` 0.1–0.9; creative test needs `slot_id` + `ad_id_a/b`; email test needs `email_id`.
8. Trigger: `action_config` valid JSON object; `delay_minutes ≥ 0`; opt-out respected at run time.
9. Banner: `start_at < end_at`; `severity` enum; `placement` enum.
10. Sponsor: `start_date ≤ end_date`; budget ≥ 0; `proof_of_play_count` read-only derived + manual bump action.
11. Copywriter: prompt ≤ 1000 chars; budget guard against `marketing_ai_budget_cap_usd` (15);
    only via `docs/toolbox/ai_toolbox` CLI; fallback returns `fallback:true` with template text.
12. All validation failures → `$errors[]` + 400 on JSON, flash + redirect on forms; every mutation `audit()`.

## 5. i18n Key Registry (`__t('DE','EN')`, extract per feature)

Prefixes: `mkt_tab_*` (5 tabs) · `mkt_promo_*` (F-103) · `mkt_subscriber_*`/`mkt_doi_*` (F-104) ·
`mkt_impression_*`/`mkt_ctr_*` (F-105) · `mkt_social_*` (F-106) · `mkt_utm_*`/`mkt_qr_*` (F-107) ·
`mkt_ab_*` (F-108) · `mkt_trigger_*` (F-109) · `mkt_press_*` (F-110) · `mkt_sponsor_*` (F-111) ·
`mkt_copy_*` (F-112) · `mkt_banner_*`/`mkt_severity_*` (F-113) · `mkt_roi_*` (F-114) ·
common: `mkt_create`, `mkt_edit`, `mkt_delete`, `mkt_activate`, `mkt_deactivate`, `mkt_save`,
`mkt_cancel`, `mkt_preview`, `mkt_export`, `mkt_duplicate`, `mkt_copy_clipboard`.
Rules: every visible admin string in `__t()`; DE primary, EN secondary (ADR-Rev83-04c);
customer-facing pairs stay DE/EN synchronized.

## 6. Media Aspect Presets & Pool Helpers (mandatory)

Presets: `movie_poster` 2:3 · `display_landscape` 16:9 · `display_portrait` 9:16 · `marketing_banner` 21:9.
All `*_ref` values resolve through `marketing_resolve_media_path(string $ref, string $preset): ?string`
(wrapper around existing media pool helpers); **never** concatenate `app/media/...` in views/controllers.
Gate: `grep -rn "app/media/" app/pages app/views app/controllers | grep -v "media_pool\|_ref\|poster_url"` → 0.

## 7. Risks, Deviations, Open Items

| Risk | Mitigation |
|---|---|
| QR generation without Composer | pure-PHP SVG QR in `app/includes/qr_lib.php` (stdlib only, ≤350 lines); PNG optional |
| AI toolbox offline | `fallback:true` template response (F-112); no core dependency |
| Tab view > 350 lines | split into `marketing_tab_<x>_<section>.php` partials included by the tab view |
| Tab include variable leaks | prefix tab locals `$tab_*`; whitelist via `match()` |
| Social secrets | env-var name only (`secret_env_var`) in `configurations` JSON — values stay in `.env` |
| Host shell lacks php/docker | gates recorded as UNVERIFIED (host gate) until dev container run — same as Rev. 120/121 |

Deviations: none at plan time. F-095/F-098 ship as deep-links (no new route) — recorded above §2.2.
F-106 stores no table (configurations JSON) — keeps the 11-table surface.
NOTE: this frozen handoff blueprint intentionally exceeds the ~350-line soft cap (411 lines) —
split only if it is reused beyond this milestone; ACT-session code files must still stay < 350 lines.