# 01 — Architecture & Structure (as of Rev. 84)

- Single front controller `app/index.php`; backed enum `Seite` — **87 cases** (measured 2026-12-24) — plus legacy alias map (`restaurant`→`gastronomie`, `lounge-bar`→`bar`).
- MVC split: `app/pages/` (thin delegator) → `app/controllers/` (logic, CSRF, audit) → `app/views/` (ch‑* design system output); admin routes render inside `includes/admin_panel_shell.php` (`$adminShellRoutes`).
- Domain libs (Rev. 84): `gastronomy.php`, `bar.php`, `payroll_rules.php`, `talk_client.php`, `mgmt_ai.php`, `env_banner.php`.
- Decoupling: optional integrations (ldap, nextcloud, talk, llm, sso, erp_dolibarr, simulators) resolve via `integration_enabled()`/`integration_guard()` — core + DB always run alone.
- RBAC single source of truth: `seiten_recht_map()` in `includes/auth.php`; `hat_recht()` short-circuits for role `mgmt`.
