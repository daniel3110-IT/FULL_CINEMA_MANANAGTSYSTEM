# Wave 5 — Runtime Platform, Caching, i18n & Quality Ramps

> Features: F-139 (M, P2), F-159 (M, P2, perm `system.manage`), F-148 (M, P2),
> F-151 (M, P2), F-150 (S, P2), F-154 (M, P3)
> Depends on: Wave 1 · F-139 builds on existing `app/modules/module_registry.php`

## Slice order

```
S5-A  F-139  module registry v2 (validate module.json + dependency checks)
S5-B  F-159  feature flags registry (configurations-backed)
S5-C  F-148  i18n runtime v2 + coverage gate
S5-D  F-151  public page cache (Redis-backed)
S5-E  F-150  performance budgets (CI probe)
S5-F  F-154  PHPStan ramp Level 5 -> Level 6 (per-module allowlist)
```

---

## F-139 — Module registry v2

**Current (verified):** `app/modules/module_registry.php` —
`module_registry_all()`, `module_enabled()`, `module_route_allowed()`,
`module_list_for_admin()`, `module_set_active()`; discovery via
`app/modules/*/module.json` with keys `key`, `display_name`, `version`,
`default_active`, optional `description`; `route_map.php` maps
module_key => routes; front-controller gate already wired in `dispatch.php`.

### Atomic steps

1. Contract validation — add
   `module_json_validate(array $json, string $dir): array{ok:bool,errors:list<string>}`
   in a new `app/modules/module_contract.php` required by `module_registry.php`:
   - required: `key` (lowercase a-z0-9_-, equals dir name), `display_name`,
     `version` (semver-ish `\d+\.\d+\.\d+`); optional: `description`,
     `default_active` (bool), `depends_on` (list of module keys).
   - `module_registry_all()` skips invalid entries; new
     `module_registry_errors(): array` records reasons.
2. Dependency checks:
   - `module_depends_ok(string $key): bool` — every `depends_on` key must be
     enabled; used by `module_route_allowed()` (disabled dependency → module
     treated as disabled) and by `module_set_active()` (refuse enabling when
     a dependency is off: return `['ok'=>false,'error'=>'Dependency off: ...']`).
   - cycle detection — `module_dep_cycle(string $key): ?string`.
3. Admin UI `admin_module_config` — show dependency state + validation
   errors from `module_registry_errors()` (read controller/view first).
4. Acceptance: CLI check
   (`php -r "require 'app/modules/module_registry.php'; var_dump(module_registry_all() !== []);"`),
   dependency-off blocks enabling, invalid module.json is skipped with error.

---

## F-159 — Feature flags registry (configurations-backed)

### Atomic steps

1. Create `app/core/platform/feature_flags.php`:
   - `feature_flags_all(): array` — static cache read from `configurations`
     rows whose `key_name` starts with `flag.` (verified pattern:
     `konfiguration()` reads `key_name`, `value`).
   - `feature_flag(string $name, bool $default = false): bool` — value →
     `'1'|'true'|'on'` true; missing → default (no throw).
   - `feature_flag_set(string $name, bool $on): bool` — upsert
     (`INSERT ... ON DUPLICATE KEY UPDATE`), writes `audit('feature_flag.set', ...)`.
2. Seed initial flags in `app/sql/cinehausdb.sql` (INSERT IGNORE):
   `flag.api_v2`, `flag.page_cache`, `flag.gdpr_toolkit` — value `0`.
3. Admin UI: `Seite::AdminFeatureFlags = 'admin_feature_flags'`
   enum + title + rbac `'admin_feature_flags' => 'system.manage'`
   + `adminShellRoutes` + page/view with toggle (CSRF, POST handler,
   audit via `feature_flag_set`).
4. Acceptance: toggle persists in `configurations`; helper reflects change;
   `audit_log` row written; RBAC blocks non-`system.manage`.

---

## F-148 — i18n runtime v2 + coverage gate

**Current:** `app/core/i18n/i18n.php` (`__t('DE','EN')`).

### Atomic steps

1. Create `dev_and_test/tools_dev/translation_coverage.py`:
   - Scans `app/**/*.php` for `__t('...', '...')` pairs; flags identical
     DE/EN pairs where DE contains German characters but EN equals DE
     (missing translation heuristic) and `__t(` calls with empty EN argument.
   - Per-surface report via path prefix (views/public vs admin/management);
     `--check` exits 1 if EN coverage drops below the measured baseline
     thresholds recorded on the first run.
2. Extract catalogue: create `app/i18n/catalogue.php` — `return ['key' =>
   ['de'=>'...','en'=>'...']]` for the highest-frequency strings; add
   `__tc('key','DE','EN')` helper that prefers the catalogue when present
   (extend `app/core/i18n/i18n.php`).
3. Default locale stays German (AGENT.md §6 rule 5).
4. Wire `--check` into `quality_gate.sh`.
5. Acceptance: report generated; gate green with measured baseline; a new
   untranslated string below threshold fails.

---

## F-151 — Public page cache (Redis-backed)

### Atomic steps

1. Verify Redis availability in the dev stack (`docker-compose` has `redis`
   under the `nextcloud` profile) + PHP `redis` extension presence
   (`php -m | grep -i redis`) — if the extension is absent, implement a
   filesystem-cache fallback and document it (constraint: no new deps).
2. Create `app/core/platform/page_cache.php`:
   - `page_cache_enabled(): bool` — `feature_flag('flag.page_cache')` AND
     cache backend reachable.
   - `page_cache_get(string $key): ?string`, `page_cache_set(key, body,
     ttl)`, `page_cache_purge(string $prefix = 'page:')`.
   - Backend: Redis via `\Redis` if class exists, else filesystem
     `sys_get_temp_dir()/cinehaus_cache` with TTL mtime check.
3. Integrate in `dispatch.php` around `ob_start()`: for GET requests with no
   session user, route NOT in admin_/management/employee my_account lists and
   no `?sprache=` — try cache hit (serve + exit), else capture buffer on
   shutdown and store with TTL 300 s.
4. Purge hooks: call `page_cache_purge('page:')` from admin save handlers for
   films/news/specials (enumerate exact handlers during implementation).
5. Acceptance: second request served from cache (X-Page-Cache: hit header);
   edit a film → cache cleared; flag off → passthrough.

---

## F-150 — Performance budgets (CI probe)

### Atomic steps

1. Create `dev_and_test/tools_dev/performance_budget.py` (stdlib urllib):
   - Probes: `/?seite=home`, `/?seite=program`, `/?seite=film&id=1`,
     `/?seite=login` (`--base` default `http://localhost:8081`).
   - Measures TTFB and total time (5 runs, median), prints table.
   - Budgets: cold TTFB < 500 ms, warm TTFB < 100 ms; asset sample
     (`assets/css/tokens.css` + JS referenced in home HTML) report-only.
   - Exit 0 when within budget; `--report-only` always exits 0.
2. Create `dev_and_test/tests/performance_gate.sh` calling the probe;
   `quality_gate.sh` respects `SKIP_PERF=1` and keeps steps optional
   (non-blocking initially — per plan).
3. Acceptance: probe runs against local stack; report printed; optional gate
   does not break normal quality gate.

---

## F-154 — PHPStan ramp (Level 5 → Level 6)

### Atomic steps

1. Read `phpstan.neon` (current Level 5 config) + run current PHPStan to
   confirm baseline is green.
2. Generate Level 6 baseline: run PHPStan with `--level=6` and
   `--generate-baseline` into `phpstan-baseline.neon` (record count).
3. Update `phpstan.neon`: `level: 6`, `includes: [phpstan-baseline.neon]`.
4. Per-module allowlist: document in
   `docs/project/features/phase_ii_master_plan/F-154_phpstan_ramp.md` which
   modules are Level-6-clean vs baselined; ramp order `core/` → `api/` →
   `controllers/` → `views/`.
5. Verification: `phpstan analyse -c phpstan.neon` exits 0 with baseline;
   quality gate PHPStan step stays green.
6. Acceptance: Level 6 passes; baseline file referenced; ramp doc committed.

