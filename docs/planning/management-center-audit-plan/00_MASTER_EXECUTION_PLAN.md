# Management Center Audit — FINAL Master Execution Plan (ACT MODE)

> Project: FULL_CINEMA_MANANAGTSYSTEM · Plan date: 2026-12-30
> Executor (next session): deepseek/deepseek-v4.1-flash-1214 (ACT MODE)
> Output root: `output_test/pruefungmanagmnetseite/` · All created files < 350 lines (AGENTS.md §2d)
> All findings must be code- or measurement-grounded; never invent routes, permissions or tables.

## 0. Activated Roles & Skills (Template Library v1.13.0)

| Artefact | Purpose |
|---|---|
| roles/design-ux/ui-ux-specialist | visual hierarchy, a11y, redesign review |
| roles/engineering/fullstack-developer | route/API/perf audit |
| roles/testing/qa-engineer | verification gates, regression check |
| workflows/05-vertical-slice-protocol | analyze → implement → verify loop |
| blueprints/frontend/admin-shell-panel.md | nav shell redesign baseline |
| blueprints/frontend/collapsible-program-ui.md | accordion → tab migration |

## 1. Verified Discovery Facts (PLAN MODE, code-grounded)

### 1.1 Runtime & Auth Blueprint
- Stack: PHP 8.5 · MariaDB 11.4 · Apache 2.4 mod_php · no framework/CDN.
- App port 8081. Start: `bash dev_and_test/docker_containers/bin/stack.sh start`
  or `(cd dev_and_test/docker_containers && docker compose up -d --build)`.
- Running check: `curl -s -o /dev/null -w '%{http_code}' http://localhost:8081/`.
- Login route: `?seite=login` (app/pages/login.php → app/controllers/login.php).
- Credentials: real ones only in `.env`; fictional list `test_credentials.md` (if present);
  dev seed accounts via `php dev_and_test/tes_seed/seed_all.php`.
- Superuser: `members.role='mgmt'` short-circuits every right (`hat_recht()`,
  app/includes/auth.php:522-532). Local webadmin: `ist_webadmin()` (auth.php:232-249,
  env `KINO_WEBADMIN_LOGIN`, default `cinewebadmin`, auth_source must be `lokal`).
- Session cookie: `CINEHAUSSESS` (monolith; per-app cookies in split stacks), 4 h lifetime.

### 1.2 Route & Menu Sources of Truth
- Routes: backed enum `Seite` in app/index.php:38-241; admin shell route list index.php:616-676.
- Mega-menu categories: `mgmt_nav_categories()` app/includes/mgmt_nav_categories.php:20-186 (8 cats).
- Canonical labels/permissions registry: `$managementNavConfig` app/includes/management_nav.php:23-221.
- Visibility filter: `mgmt_meganav_build()` (mgmt_nav_categories.php:243-308) — item visible iff
  `hat_rolle('mgmt')` OR staff-free list OR `hat_recht(requires|rechtMap[key])`.
- Central guard: `route_guard()` auth.php:631-725; permission map `seiten_recht_map()` auth.php:361-483
  (unmapped `admin_*` routes are fail-closed 403).
- RBAC union: `rechte_laden()` auth.php:489-519 — role_permissions UNION department_permissions.

### 1.3 System & Infrastruktur Inventory (CRITICAL — mgmt_nav_categories.php:78-128)
5 groups, 29 route keys:
- Simulation & Test-Container: `admin_sim_containers`, `admin_sim_marketing`
- Infrastruktur & Status: `admin_system`, `admin_sso`, `admin_nextcloud`,
  `admin_external_links`, `admin_api_view`, `admin_setup`, `admin_module_config`,
  `admin_erp_sync`, `admin_accounting_config` + `mgmt_device_reg_items()`
  (device defs: POS menu_entry=false, DISPLAY `device_reg_display` visible)
- KI & Logs: `admin_ai`, `admin_ai_chat`, `admin_knowledge`, `admin_webhooks`, `admin_api`, `admin_talk`
- Inhalte & Katalog: `admin_pos_config`, `admin_templates`, `admin_floors`,
  `admin_restaurant`, `admin_bar`, `admin_guestbook`, `admin_news`
- Galerie: `gallery_vector_map`, `gallery_vectorcraft`, `gallery_photocraft`, `admin_gallery`

### 1.4 The 8 Management Center Domains (category ids)
1 start · 2 programm · 3 verkauf · 4 finanzen · 5 benutzer · 6 system · 7 marketing · 8 facility

### 1.5 Clients, Displays & POS (Rev. 114, app/includes/device_registry.php)
- Tables: `device_counters`, `devices`, `master_configs`, `display_configs`.
- Types: POS (prefix `pos`, menu_entry=false) · DISPLAY (prefix `disp`).
- Heartbeat 15 s; offline when last_seen_at > 30 s (constants lines 23-24).
- APIs: `?seite=api_device_public` (register/status/heartbeat/config), shells `?seite=pos`, `?seite=display`.
- Admin: `?seite=admin_device_registration` (devices.manage), `?seite=admin_display_config`
  (displays.configure — sits in Marketing category, not System).

### 1.6 CSS / JS / Accordion System
- Accordions: `mc_accordion_start/end/toolbar` app/includes/ui_accordion.php (`<details class="mc-acc">`).
- JS (deferred): mc_accordion.js, mgmt_nav.js, profile_modal.js, sim_containers.js (admin_panel_shell.php:207-210).
- Layout: `.ch-panel-layout--horizontal` (admin_panel_shell.php:191); command palette Ctrl/⌘+K.
- CSS: app/assets/css/ (`ch-*` design system tokens).

### 1.7 Automation Tooling (ACT re-verifies)
- Headless: playwright/puppeteer via npm/npx; fallbacks wkhtmltoimage or curl timing.
- In-page metrics: performance.getEntriesByType('navigation'/'resource') + PerformanceObserver
  ('paint', 'largest-contentful-paint').

## 2. Phase 1 — Environment & Superuser Authentication

1. `curl -s -o /dev/null -w 'HTTP:%{http_code}\n' http://localhost:8081/?seite=management`
2. If down: `(cd dev_and_test/docker_containers && docker compose up -d --build)`; wait loop
   (24 × 5 s) until HTTP 2xx/3xx.
3. `docker ps --filter name=cinehaus` / `--filter name=ldap` / `--filter name=authentik` (LDAP state).
4. `grep -E 'CINEHAUS_INTEGRATION_LDAP|CINEHAUS_INTEGRATION_SSO' dev_and_test/docker_containers/.env`.
5. Read credentials: `test_credentials.md` if present + `grep -n 'password' dev_and_test/tes_seed/*.php`.
6. `mkdir -p output_test/pruefungmanagmnetseite/{screenshots,logs,scripts,reports,tmp}`.
7. Tool check: `which node npx wkhtmltoimage` + `npm ls playwright puppeteer`; install minimal if missing.

Verify: HTTP 200 `?seite=management`; dirs exist; credentials + tooling known.

## 3. Phase 2 — Multi-Resolution, State & Performance Capture Matrix

### 3.1 URL inventory (crawl all 8 domains + every System & Infrastruktur sub-menu)
- start: `management`, `facility_map`, `admin_launcher`, `admin_panel`
- programm: `admin_films`, `admin_films_archive`, `admin_schedule`, `admin_specials`
- verkauf: `admin_reservations`, `admin_vouchers`, `admin_snacks`, `admin_scan`,
  `admin_pricing_rules`, `admin_loyalty`, `admin_loyalty_tiers`, `admin_pos`
- finanzen: `admin_accounting`, `admin_receipts`, `admin_statistics`
- benutzer: `admin_users`, `admin_employees`, `admin_groups_roles`, `admin_iam`,
  `admin_shifts`, `admin_time_tracking`
- system: all 29 keys from §1.3 individually (+ `admin_device_registration`, `gallery_*`, `admin_gallery`)
- marketing: `admin_marketing`, `admin_campaigns`, `admin_ads`, `admin_promo_codes`,
  `admin_social_posts`, `admin_email_campaigns`, `admin_messenger`, `admin_event_marketing`,
  `admin_template_editor`, `admin_display_config`
- facility: `admin_facility`, `admin_maintenance`, `admin_equipment`, `admin_parking`, `admin_site_map`

### 3.2 Screenshot matrix (per URL, authenticated session)
- Viewports: 1280×800, 1366×768, 1920×1080. Naming: `<route>_<w>x<h>_collapsed.png` + `_expanded.png`.
- Collapsed: after load (accordions default closed). Expanded: click `[data-mc-acc-all]`
  (mc_accordion.js toolbar), wait ~500 ms; collapse again before next viewport.
- Record PNG size; fail if empty.

### 3.3 Timing / perf measurements
1. Cold load (`?seite=management`): TTFB, FCP, LCP, DOMContentLoaded, load complete,
   resource count + total transferSize (admin routes send Cache-Control no-store — index.php:473-479).
2. Per-menu switch latency: click mega-menu entry → interactive render (Δt, wall clock + nav timing).
3. Slow API detection: any resource > 300 ms, duplicates, waterfall chains, oversized JSON/HTML.
4. Console errors, pageerrors, 4xx/5xx (playwright `page.on('console'|'pageerror'|'response')`).
5. Persist: `logs/timings.csv`, `logs/perf_metrics.json`, `logs/console_errors.log`.

### 3.4 Implementation sketches
- Preferred: Node + playwright script `scripts/capture_audit.js`
  (login → storageState → loop URLs/viewports → screenshots → perf via page.evaluate).
- Fallback (no Node): bash loop `curl -b cookies.txt` + `wkhtmltoimage --width W --height H - out.png`,
  timing via `curl -w '%{http_code} %{time_starttransfer} %{time_total}'`.

Verify: ≥ 60 URLs × 3 viewports captured (or documented skips); timings.csv populated;
zero unexplained 5xx; console error log complete.

### 3.5 Fallback capture script (no Node) — save as scripts/capture_matrix.sh
```bash
OUT=output_test/pruefungmanagmnetseite; BASE=http://localhost:8081
ROUTES="management facility_map admin_launcher admin_panel admin_films admin_films_archive
admin_schedule admin_specials admin_reservations admin_vouchers admin_snacks admin_scan
admin_pricing_rules admin_loyalty admin_loyalty_tiers admin_pos admin_accounting admin_receipts
admin_statistics admin_users admin_employees admin_groups_roles admin_iam admin_shifts
admin_time_tracking admin_sim_containers admin_sim_marketing admin_system admin_sso
admin_nextcloud admin_external_links admin_api_view admin_setup admin_module_config
admin_erp_sync admin_accounting_config admin_device_registration admin_ai admin_ai_chat
admin_knowledge admin_webhooks admin_api admin_talk admin_pos_config admin_templates
admin_floors admin_restaurant admin_bar admin_guestbook admin_news gallery_vector_map
gallery_vectorcraft gallery_photocraft admin_gallery admin_marketing admin_campaigns admin_ads
admin_promo_codes admin_social_posts admin_email_campaigns admin_messenger
admin_event_marketing admin_template_editor admin_display_config admin_facility
admin_maintenance admin_equipment admin_parking admin_site_map"
echo 'route,viewport,http,ms' > "$OUT/logs/timings.csv"
for r in $ROUTES; do for vp in 1280x800 1366x768 1920x1080; do
  W=${vp%x*}; H=${vp#*x}
  T=$(curl -s -o /tmp/pg.html -w '%{http_code},%{time_total}' -b "$OUT/tmp/cookies.txt" "$BASE/?seite=$r")
  MS=$(awk -v t="${T#*,}" 'BEGIN{printf "%d", t*1000}')
  wkhtmltoimage --width "$W" --height "$H" --quiet /tmp/pg.html \
    "$OUT/screenshots/${r}_${vp}_collapsed.png" 2>/dev/null || true
  echo "$r,$vp,${T%%,*},$MS" >> "$OUT/logs/timings.csv"
done; sleep 0.3; done
```
Expanded state: playwright pass clicks `[data-mc-acc-all]` then re-captures as `_expanded.png`
(no-JS fallback: document expanded state per page manually).

### 3.6 In-page metrics snippet (playwright page.evaluate)
```javascript
() => ({ ttfb: performance.getEntriesByType('navigation')[0]?.responseStart ?? 0,
  dcl: performance.getEntriesByType('navigation')[0]?.domContentLoadedEventEnd ?? 0,
  resources: performance.getEntriesByType('resource').length,
  bytes: performance.getEntriesByType('resource').reduce((s,r)=>s+(r.transferSize||0),0),
  slow: performance.getEntriesByType('resource').filter(r=>r.responseEnd-r.startTime>300)
        .map(r=>({url:r.name, ms:Math.round(r.responseEnd-r.startTime)})) })
```

## 4. Phase 2b — LDAP ↔ DB Role ↔ Permission ↔ Menu Mirror Audit

Full ultra-detailed procedure lives in the companion file `./01_LDAP_RBAC_MENU_MIRROR.md`
(same folder). Chain: LDAP groups → members(auth_source/ldap_uid) → member_roles → roles →
role_permissions ∪ department_permissions (rechte_laden(), auth.php:489-519) →
seiten_recht_map() (auth.php:361-483) → route_guard() → mgmt_meganav_build() → visible menu.
Deliverables: reports/ldap_rbac_menu_mirror.md · logs/rbac_consistency.txt · logs/mirror_test.csv ·
screenshots/menu_mirrors_{mgmt,staff,kunde}.png

## 5. Phase 3 — System & Infrastruktur Consolidation Blueprint

Problem: 29 route keys in 5 groups, mixed domains (AI, content, gallery, test tooling),
device registration buried in status group, POS registration invisible (menu_entry=false).

Target: 4 tabs × grouped cards (all routes stay reachable; only nav structure changes):

| New tab | Card groups (routes) |
|---|---|
| T1 Betrieb & Monitoring | System & Integration: admin_system, admin_sso, admin_nextcloud, admin_external_links, admin_erp_sync, admin_accounting_config · Setup & Module: admin_setup, admin_module_config, admin_api_view · Test & Simulation: admin_sim_containers, admin_sim_marketing |
| T2 Geräte & Hardware | Device registration (mgmt_device_reg_items(): DISPLAY + POS tab), admin_display_config (moved from Marketing), online/offline hardware status cards |
| T3 KI & Kommunikation | admin_ai, admin_ai_chat, admin_knowledge · API & Webhooks: admin_api, admin_webhooks · admin_talk |
| T4 Inhalte & Medien | admin_pos_config, admin_templates, admin_floors · admin_restaurant, admin_bar · admin_guestbook, admin_news · gallery_vector_map, gallery_vectorcraft, gallery_photocraft, admin_gallery |

Rules: preserve every route + RBAC gate (requires values unchanged); no new permissions without ADR;
backward-compatible URLs; tab state via URL param.

Verify: mapping covers 29/29 keys exactly once; no permission regressions in mirror test;
before/after screenshots of the System menu.

## 6. Phase 4 — Structural, Scaling, Performance & Functional Bug Matrix (all 8 domains)

Document in `01_BUGS_SCALING_AND_STRUCTURE.md` + `04_PERFORMANCE_AND_LOAD_TIMES.md`:
- CSS scaling: overflow/clipping at 1280×800 and 1366×768; fixed px widths; grid collapse;
  `.ch-panel-layout--horizontal` behaviour; long mega-menu wrapping.
- Structure: empty sections, duplicated controls, dead buttons, stubbed handlers, unimplemented forms.
- Performance: initial load > 2 s (target), menu switch > 500 ms (target), N+1 queries in
  admin pages, unpaginated tables, missing defer/lazy-load, payloads > 300 ms, waterfall requests.
- Functional: 4xx/5xx, console errors, broken links from mega-menu + command palette.

Each finding: severity (Blocker/Major/Minor), file:line or URL, reproduction step, fix proposal.

## 7. Phase 5 — Modern UI/UX Redesign & Tab/Group Architecture

- Replace nested accordion stacks with tabbed navigation + grouped feature cards per domain.
- Unified tables + drawers for details; skeleton loaders for slow data; consistent status chips
  (online/offline/pending) for devices.
- Fluid grid scaling across 1280–1920 px; typography/contrast pass (WCAG 2.1 AA);
  icons + feedback states (hover/focus/active/disabled); keyboard paths for tabs (ARIA tablist).
- Keep ch-* token system (no CDN/framework per AGENT.md §10).

## 8. Phase 6 — Missing Cinema Features & Enhancement Proposals

| Domain | Missing feature | Priority |
|---|---|---|
| Programm & Kinoplan | interactive seat/auditorium designer | High |
| Verkauf & Kasse | dynamic screening/pricing matrix; concessions/POS stock sync | High/Medium |
| System & Infrastruktur | live hardware/display/POS health monitor | High |
| Benutzer & HR | granular staff shift/RBAC permission tooling | Medium |
| Marketing & Events | voucher/promo engine automation | Medium |
| Finanzen & Belege | automated finance/receipt exports | Medium |
| Haustechnik & Gelände | building/HVAC/projector automation controls | Low |

## 9. Phase 7 — Modular Audit Reports & Final Verification

Files in `output_test/pruefungmanagmnetseite/` (each < 350 lines, English):
00_MASTER_AUDIT_SUMMARY.md · 01_BUGS_SCALING_AND_STRUCTURE.md ·
02_SYSTEM_INFRA_MENU_CONSOLIDATION.md · 03_CLIENTS_DISPLAYS_POS_AUDIT.md ·
04_PERFORMANCE_AND_LOAD_TIMES.md · 05_UI_UX_REDESIGN_AND_GROUPS.md ·
06_FEATURE_ROADMAP.md · reports/ldap_rbac_menu_mirror.md · screenshots/*.png · logs/*.csv|json

Verification:
```bash
DIR=output_test/pruefungmanagmnetseite
for f in 00_MASTER_AUDIT_SUMMARY.md 01_BUGS_SCALING_AND_STRUCTURE.md \
  02_SYSTEM_INFRA_MENU_CONSOLIDATION.md 03_CLIENTS_DISPLAYS_POS_AUDIT.md \
  04_PERFORMANCE_AND_LOAD_TIMES.md 05_UI_UX_REDESIGN_AND_GROUPS.md \
  06_FEATURE_ROADMAP.md; do test -s "$DIR/$f" && echo "OK $f" || echo "MISSING $f"; done
find "$DIR/screenshots" -name '*.png' | wc -l      # expect >= 165
wc -l "$DIR"/*.md | awk '$1 > 350 {print "OVER", $2}'
```

Per-report minimum content:
- 00_MASTER_AUDIT_SUMMARY.md: scope, top 5 findings, deliverables index, next steps
- 01_BUGS_SCALING_AND_STRUCTURE.md: bug table (severity, file:line/URL, repro, fix)
- 02_SYSTEM_INFRA_MENU_CONSOLIDATION.md: before→after table (§5) + before/after screenshots
- 03_CLIENTS_DISPLAYS_POS_AUDIT.md: device table, online status, API results, config linkage
- 04_PERFORMANCE_AND_LOAD_TIMES.md: cold load, per-menu switch, slow API list, bottlenecks
- 05_UI_UX_REDESIGN_AND_GROUPS.md: tabs/cards/skeleton specs, a11y checklist, before/after
- 06_FEATURE_ROADMAP.md: missing features table (§8) with priorities and quick wins

## 10. Reference Baseline — Problem Statement & Target Navigation

Target 8 core domains:
1. Start & Übersicht · 2. Programm & Kinoplan · 3. Verkauf & Kasse · 4. Finanzen & Belege ·
5. Benutzer & HR · 6. System & Infrastruktur (CRITICAL) · 7. Marketing & Events · 8. Haustechnik & Gelände

| # | Pain point | Severity | Fix |
|---|---|---|---|
| 1 | System & Infrastruktur overload: 29 items / 5 groups / nested accordions | HIGH | 4-tab consolidation (§5) |
| 2 | Slow load / menu switch times | HIGH | measure + optimize (§3.3, §6) |
| 3 | Clients/Displays/POS mapping verification | MEDIUM | DB+API audit (§1.5, 03 report) |
| 4 | Dated UI + accordion overload | MEDIUM | tabs/cards redesign (§7) |
| 5 | Viewport scaling breakage 1280×800 / 1366×768 / 1920×1080 | MEDIUM | responsive fixes (§6) |



