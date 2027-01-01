# app/core — shared foundation (Phase II F-137)

Central infrastructure shared by every surface (public, admin, pos, control,
kiosk_display, api). Loaded by the front controller through
`app/core/bootstrap.php`.

| Folder / file | Responsibility |
|---|---|
| `bootstrap.php` | Central init: db shims, integrations, auth, app_mode, i18n, security headers, session, locale switch |
| `db.php` | `pdo()`, `e()`, `csrf_token()` / `csrf_verify()`, `seite()`, `konfiguration()`, `icon()` |
| `router/` | `seite_enum.php` (Seite backed enum), `route_metadata.php` (titles), `dispatch.php` (aliases, guards, page loading) |
| `auth/` | `session.php` (secure session start), `identity.php` (login state), `rbac_map.php` (permission map), `route_guard.php` (central guard, login rate limit, `audit()`) |
| `http/` | `json_envelope.php`, `error_boundary.php` (correlation id + error page), `request.php` (request helpers), `response.php` (JSON emitters), `health_check.php` (F-158 health snapshot) |
| `i18n/` | `i18n.php` — `__t('DE','EN')`, locale management (German default) |
| `ui/` | **Designated UI kit**: `ch_table`, `ch_form`, `ch_modal`, `ch_toast`, `ch_skeleton`, `page_anatomy`, `shell/` templates |
| `security/` | `security.php` — `sec_heads_anwenden()` security headers |

## Conventions (no Composer, no autoloader)

1. Plain `require_once` with `__DIR__`-relative paths.
2. New shared helpers go to `app/core/<area>/`; feature logic lives under
   `app/modules/<module>/` (contract: `module.json`, registry in
   `app/modules/module_registry.php`); page output stays in `app/views/`;
   route entry files in `app/pages/` stay thin; JSON endpoints are dispatched
   from `app/core/router/dispatch.php` before the layout.
3. `declare(strict_types=1);`, 4 spaces, ≤120 cols, English only.
4. `app/includes/` keeps legacy compatibility shims (delegate to `core/`) and
   shared services — do not add new generic helpers there.
5. The app is **single-tenant** (Rev. 57): no tenant/mandant identifiers —
   enforced by `dev_and_test/tools_dev/guard_single_tenant.py` (F-166).
