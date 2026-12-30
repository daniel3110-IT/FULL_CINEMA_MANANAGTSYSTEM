# Part E (1/2) — Pluggable Extension Modules & Runtime Toggle

> Wave: `refactor_media_data_separation` · Slice S7 (template + registry, done) + P5 (UI wiring, pending)

## 1. Core vs Extension split

**Core (always active, never toggleable):**
film scheduling · hall/seat management · basic ticketing/POS · RBAC/auth ·
setup wizard · admin panel shell · module registry.

**Extension modules (toggleable via `Management -> System -> Modul-Konfiguration`):**

| `module_key` | Display | Route group (current enum values) |
|---|---|---|
| `cinema_club` | CineClub Loyalty | `member`, `admin_loyalty`, `admin_loyalty_tiers`, `admin_collections` |
| `restaurant` | Restaurant & Menu | `gastronomie`, `admin_restaurant`, `admin_floors` |
| `bar` | Bar & Lounge | `bar`, `admin_bar` |
| `kiosk_display` | Kiosk & Digital Signage | `display`, `api_public_display`, `admin_signage`, `admin_display_registry` |
| `shop` | Fan Shop & Vouchers | `shop`, `fanshop`, `admin_fanshop`, `admin_vouchers` |
| `interactive_map` | Interactive Cinema Map | `facility_map`, `gallery_vector_map`, `admin_floor_plans`, `admin_site_map` |
| `marketing` | Cinema Marketing | `admin_marketing`, `admin_campaigns`, `admin_ads`, `admin_social_posts`, `admin_email_campaigns`, `admin_messenger`, `admin_promo_codes`, `admin_template_editor`, `admin_sim_marketing`, `admin_event_marketing` |

## 2. Standardized plugin interface (`app/modules/`)

```
app/modules/
├── module_registry.php          discovery + activation gate (fail-closed for unknown keys)
├── _module_template/
│   ├── module.json              metadata contract (see §3)
│   ├── routes.php               route registration array (consumed by the registry)
│   ├── controllers/.gitkeep
│   ├── views/.gitkeep
│   ├── includes/.gitkeep
│   ├── assets/.gitkeep
│   ├── sql/.gitkeep
│   ├── seed_data/.gitkeep
│   └── README.md
```

### 2.1 `module_registry.php` contract (delivered, < 350 lines)

| Function | Behaviour |
|---|---|
| `module_registry_all(): array` | scan `app/modules/*/module.json` (skips `_`-prefixed dirs), validate required keys, return keyed registry |
| `module_enabled(string $key): bool` | true when: registry entry exists AND (DB `modules.is_active` = 1 when the table is reachable, else `module.json.default_active`; in `APP_ENV=prod` default is false unless DB row says active) |
| `module_route_allowed(string $route): bool` | route → owning module map (from `routes.php` of each module); core routes always allowed |
| `module_list_for_admin(): array` | rows for the toggle UI (key, display, active, version, requires) |
| `module_set_active(string $key, bool $active): array` | `{ok,data,error}` — UPDATE `modules`; never deletes rows (data preserved) |

Fail-closed default: an unknown module key answers `false`; a module whose
`module.json` is missing is not listed. DB access is wrapped in `try/catch` —
a missing `modules` table never breaks the core (returns the JSON default).

### 2.2 `module.json` contract

```json
{
  "key": "example_module",
  "display_name": "Example Module",
  "description": "One-line purpose",
  "version": "1.0.0",
  "default_active": true,
  "requires": [],
  "permissions": ["example.manage"],
  "routes": ["example_route"],
  "menu": { "group": "extension", "entry": "Example" },
  "author": "CINEHAUS"
}
```

Required keys: `key`, `display_name`, `version`, `default_active`, `routes`.
Unknown keys are ignored (forward compatible).

## 3. Runtime toggle semantics (pending wiring slice P5)

- `Management -> System -> Modul-Konfiguration` page (`admin_module_config`).
- Deactivating = `modules.is_active = 0` only. **No data deletion, no schema drop.**
- While inactive: routes answer 404 via `module_route_allowed()` in the front
  controller; menu entries hidden; RBAC permissions stay in the DB but are not
  advertised.
- `requires` dependencies are checked before deactivation (refuse with a message).
- Works in `dev` and `prod` (no APP_ENV gate — client order).

## 4. What was delivered NOW (S7) vs pending (P5)

Delivered:
- `app/modules/module_registry.php` (helper contract above, defensive, stdlib PHP).
- `app/modules/_module_template/` full skeleton with `module.json` + `README.md`.
- `modules` table DDL part in `database/schema/` + seed `91_modules_seed.sql`.
- Route→module map data file `app/modules/route_map.php` (pure array, consumed by
  the registry; contains the current `Seite` enum values from §1).

Delivered (P5 — Rev. 113 follow-up):
1. `app/index.php`: `admin_module_config` enum case + `titel()` entry +
   `$adminShellRoutes[]` entry + gate `module_route_allowed()` after
   `route_guard()` (active when the `modules` table exists).
2. `app/includes/auth.php::seiten_recht_map()`: `admin_module_config` →
   `system.manage` (mgmt short-circuit passes).
3. `app/pages/admin_module_config.php` + `app/controllers/admin_module_config.php`
   + `app/views/admin_module_config.php` (page/controller/view triple) +
   nav entry in `management_nav.php` (group `admin_system`,
   "Modul-Konfiguration / Module configuration").
4. `app/modules/<key>/module.json` for the 7 extension modules (registry full).
5. Route gate live: deactivated module routes answer 404 (fail-open while the
   `modules` table is missing — backwards compatible).
Pending: `dev_and_test/tests/e2e_module_toggle.sh` + RBAC matrix row.

## 5. Acceptance

- [x] Template dir `app/modules/_module_template/` exists with full skeleton.
- [x] `module_registry.php` compiles; functions documented; fail-closed defaults.
- [x] `modules` table DDL + demo seed rows exist.
- [x] route→module map covers the 7 extension modules.
- [ ] P5: UI page + guard wiring + tests (registered follow-up).
