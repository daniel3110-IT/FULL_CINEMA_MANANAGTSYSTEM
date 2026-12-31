# Audit & Screenshot Playbook — Master Workflow

> Extracted from the 2026-12-30 Management Center forensic audit
> (`output_test/pruefungmanagmnetseite`). Reproducible, stdlib-first audit
> harness for any surface (Management Center :8098, CinemaControl :8100,
> POS :8099).

## 1. Prerequisites

- Dev stack running: `cd dev_and_test/docker_containers && docker compose --profile sso up -d`.
- Target surfaces: Management Center `:8098`, CinemaControl `:8100`, POS `:8099`.
- Credentials: LDAP `super_admin` via `LDAP_ADMIN_USER_PASS` in
  `dev_and_test/docker_containers/.env` (validate first — see Phase A).
- Headless Chrome at `/opt/google/chrome/chrome`; CDP port 9333+.
- Python 3 with `requests` only; the CDP client is stdlib-only.

## 2. Folder anatomy (per audit run)

```
output_test/<audit_name>/
├── 00_MASTER_AUDIT_SUMMARY.md       consolidated findings + verdicts
├── 01_..06_<topic>.md               numbered topic reports (< 350 lines each)
├── reports/                          RBAC mirror, API probes
├── screenshots/                      5 PNGs per route × N routes
├── logs/                             timings.csv, perf_metrics.json,
│                                     console_errors.log, overflow.csv
├── tmp/                              page_*.txt scrapes, cookies json
└── scripts/                          cdp.py, capture.py, analyze_capture.py,
                                      cred_test.py, mirror_audit.py, api_probe.py,
                                      overflow_probe.py
```

After both verification passes succeed, empty the directory:
`find output_test/<audit_name> -mindepth 1 -delete`.

## 3. Step-by-step workflow

### Phase A — Setup
1. Confirm containers: web `:8098`, control `:8100`, pos `:8099` respond.
2. Validate credentials (`cred_test.py` pattern): GET `?seite=login` → extract
   `csrf_token` from the form → POST login → GET `?seite=management` → assert
   the response contains NO `name="passwort"` field. Save cookies to
   `tmp/cookies_admin.json`.

### Phase B — Automated capture (`capture.py` pattern)
3. Define the route inventory as `(category, route_key)` tuples — cover 100 %
   of navigable pages (69 routes for the Management Center at audit time).
4. Per route, run the pipeline:
   a. Navigate → wait `document.readyState === 'complete'` → settle 0.7 s.
   b. Collect performance: TTFB, DCL, load, FCP, LCP, resource count/bytes,
      slow resources (responseEnd − startTime > 300 ms).
   c. Poll Runtime/Log/Network events → categorize: exceptions, log-errors,
      HTTP ≥ 400, failed requests.
   d. Count `<details>` elements (DOM weight indicator).
   e. Capture 5 screenshots per route:
      `{route}_1920x1080_collapsed_full.png`, `{route}_1920x1080_expanded_full.png`,
      `{route}_1920x1080_collapsed.png`, `{route}_1280x800_collapsed.png`,
      `{route}_1366x768_collapsed.png`.
   f. Append a row to `logs/timings.csv`, an entry to `logs/perf_metrics.json`,
      error entries to `logs/console_errors.log`.

### Phase C — Analysis (`analyze_capture.py` pattern)
5. Aggregate: min/avg/max for wall_ms, ttfb, dcl; top-10 slowest by
   wall/TTFB; `<details>` census; error pattern frequency; cold-load metrics;
   slow-resource URL aggregation.

### Phase D — Code-level RBAC mirror (`mirror_audit.py` pattern)
6. Parse `app/includes/auth.php` → `seiten_recht_map()` (route → permission).
7. Parse `app/includes/management_nav.php` → per-item `'requires'` gates.
8. Authenticated scrape of RBAC-relevant pages → `tmp/page_<route>.txt`.
9. Emit the L1–L4 matrix (LDAP→role, role→permissions, permission→routes→menu,
   category→item→gate→visibility) plus `logs/rbac_consistency.txt`.

### Phase E — Probes
10. Overflow probe: per route at 1280×800 and 1920×1080 compare
    `document.documentElement.scrollWidth` vs `window.innerWidth` → `overflow.csv`.
11. API probe: device registration/status endpoints on public `:8081` and
    admin `:8098`.

## 4. Execution rules

- One audit name per run → `output_test/<audit_name>/`.
- Standard library only except `requests` for authenticated HTTP (no
  Selenium/Puppeteer).
- CDP client is a hand-rolled RFC6455 websocket — zero external deps.
- Chrome flags: `--headless --no-sandbox --disable-dev-shm-usage`.
- Screenshot budget: 5 PNGs per route.
- Every `.md` report < 350 lines; split multi-topic audits into numbered files.
- After fixes: re-run capture → diff `logs/timings.csv` against baseline.
- Cleanup ONLY after the dual-pass verification gate is green.

## 5. Script reference (from the original audit harness)

| Script | Purpose | Size | Core methods |
|---|---|---|---|
| `cdp.py` | Hand-rolled WS + CDP wrapper | ~210 lines | `navigate()`, `screenshot()`, `evaluate()`, `poll()` |
| `capture.py` | Route capture: perf + errors + 5 screenshots | ~260 lines | login automation, CSV/JSON/log output |
| `analyze_capture.py` | Aggregates capture outputs | ~70 lines | CSV stats, error Counter, details census |
| `cred_test.py` | Validates credentials, saves session | ~80 lines | CSRF extraction, panel assertion, cookie jar |
| `mirror_audit.py` | RBAC/menu mirror matrix | ~167 lines | regex parse auth + nav, L1–L4 tables |
| `api_probe.py` | Device API register/status probe | ~52 lines | GET/POST `api_device_public` |
| `overflow_probe.py` | Responsive horizontal overflow | ~58 lines | scrollWidth vs innerWidth per viewport |

## 6. Performance JS payload

Injected after `navigate()` (async expression):

```js
(async () => {
  const nav = performance.getEntriesByType('navigation')[0] || {};
  const res = performance.getEntriesByType('resource');
  const paints = performance.getEntriesByType('paint');
  const fcp = (paints.find(p => p.name === 'first-contentful-paint') || {}).startTime || null;
  let lcp = null;
  try {
    lcp = await new Promise(resolve => {
      let seen = null;
      new PerformanceObserver(list => { seen = list.getEntries().slice(-1)[0]?.startTime })
        .observe({type: 'largest-contentful-paint', buffered: true});
      setTimeout(() => resolve(seen), 350);
    });
  } catch (e) {}
  return {
    ttfb: Math.round(nav.responseStart || 0),
    dcl: Math.round(nav.domContentLoadedEventEnd || 0),
    load: Math.round(nav.loadEventEnd || nav.loadEventStart || 0),
    fcp: fcp ? Math.round(fcp) : null,
    lcp: lcp ? Math.round(lcp) : null,
    resources: res.length,
    bytes: res.reduce((s, r) => s + (r.transferSize || 0), 0),
    slow: res.filter(r => (r.responseEnd - r.startTime) > 300)
             .map(r => ({u: r.name.replace(location.origin, ''), ms: Math.round(r.responseEnd - r.startTime)}))
  };
})()
```

## 7. Dual verification gate (after fixes)

1. **Pass 1 — static:** syntax checks on touched files, code audit gate,
   `wc -l` < 350 per file.
2. **Pass 2 — runtime:** re-check every Issue ID from the findings matrix
   (HTTP status, console errors, timing, DOM markers) + regression tests
   (smoke, e2e admin shell, rbac).
3. Only when both passes are green: empty `output_test/<audit_name>`.

## 8. Phase II addendum — public surface, core paths, asset pipeline

- **Public website surface:** `http://localhost:8081` (customer pages + the
  public Display API `?seite=api_public_display`). Admin surfaces stay
  `:8098` (`CINEHAUS_APP_MODE=admin`), POS `:8099`, CinemaControl `:8100`,
  Display `:8101`.
- **Repaired/added core paths (Phase II):** `app/core/router/dispatch.php`
  (404 page), `app/core/ui/page_anatomy.php` + `ch_toast.php` /
  `ch_skeleton.php` / `ch_table_nav.php` (shared UI components),
  `app/api/endpoints_a.php` / `endpoints_b.php` (split API dispatcher),
  `app/includes/{statistics_csv,integration_flags_editor,cms_pair_gate,
  media_pool}.php`, admin view partials (`admin_system/*`, `admin_films_*`,
  `_admin_accounting_*`, `_admin_nextcloud_accounting.php`, …).
- **Asset pipeline (Phase II S4):** AI toolbox (`docs/toolbox/ai_toolbox`,
  budget-capped) → `app/media/marketing/mascots/runtime/cino_*.png` (7
  CineOwl mascots) and `app/media/marketing/ads/runtime/*_{banner,poster}.png`
  (16 ads) → 16 `marketing_ads` rows → rendered by
  `app/includes/marketing_web_ads.php` (`renderMarketingAds()`) on home /
  program / specials / gastronomie / bar / galerie, plus the display payload
  (`ads` + `mascot_offline`, `display_engine.js`).
- **Route inventory / screenshot helpers:** `scripts/audit_e2e_routes.py`,
  `scripts/audit_e2e_screenshots.py` (Playwright venv
  `dev_and_test/.venv_audit`), Chrome at `/opt/google/chrome/chrome`.
- **Static gate:** `dev_and_test/tests/quality_gate.sh` (php -l sweep,
  bash -n, py_compile, `dev_and_test/tools_dev/code_audit.py` incl. the
  350-line cap and long-line rule).

