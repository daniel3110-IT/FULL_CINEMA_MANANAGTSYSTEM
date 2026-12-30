# `_module_template` — Pluggable Extension Module Template

> Wave `refactor_media_data_separation` (Slice S7). Copy this folder to create a new
> extension module. Directories starting with `_` are skipped by the registry.

## 1. Folder contract

```
<module_key>/
├── module.json        metadata (required — see §2)
├── routes.php         route registration array (optional example below)
├── controllers/       module business logic
├── views/             module templates
├── includes/          shared helpers
├── assets/            module CSS/JS
├── sql/               module-specific schema migrations (guarded DDL)
├── seed_data/         module-specific demo seeds (Dev/Test only)
└── README.md          module documentation
```

## 2. `module.json` keys

| Key | Required | Meaning |
|---|---|---|
| `key` | yes | unique snake_case module key (matches `modules.module_key`) |
| `display_name` | yes | label shown in Modul-Konfiguration |
| `version` | yes | semver string |
| `default_active` | yes | fallback when the `modules` row is absent (dev/test); prod falls back to false |
| `routes` | yes | route names owned by the module (mirrored in `app/modules/route_map.php`) |
| `description` · `requires` · `permissions` · `menu` · `author` | no | metadata |

## 3. Registration steps (for the wiring slice P5)

1. Copy `_module_template/` to `app/modules/<your_key>/`, edit `module.json`.
2. Add your routes to `app/modules/route_map.php` under the same key.
3. Add the route names to the `Seite` enum + `titel()` + `$adminShellRoutes`
   (or the module page dispatcher once P2 split lands).
4. Add permissions to `seiten_recht_map()` in `app/includes/auth.php`.
5. Add the module row to `dev_and_test/demo_data/sql/91_modules_seed.sql`.
6. Toggle it at runtime: Management -> System -> Modul-Konfiguration
   (calls `module_set_active()` — only `is_active` flips, data stays).

## 4. Runtime rules

- Deactivation hides routes (`module_route_allowed()`), menus and advertised
  permissions — **no data is deleted, no schema is dropped**.
- `requires` lists other module keys that must stay active; check before
  deactivation in the toggle UI.
- Work in both `dev` and `prod`.
