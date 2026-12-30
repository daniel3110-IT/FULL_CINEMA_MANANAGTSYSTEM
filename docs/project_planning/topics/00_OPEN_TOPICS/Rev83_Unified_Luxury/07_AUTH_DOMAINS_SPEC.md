# Rev. 83 — Auth Domains Spec (3 isolated identity domains)

> **Basis:** ADR-Rev83-02 (cinewebadmin) · ADR-Rev83-03 (admin migration) · ADR-Rev83-01 (Option B)
> **Status:** spec — implementation in S8 (handlers/guards) and S10 (container allowlists/cookies).
> **Rev. 92 revision (2026-12-25):** the Website-Admin area is no longer a separate identity
> domain — it follows RBAC (`mgmt` / `seiten_recht_map()`); `cinewebadmin` is optional. See §2.2.

## 1. Identity domains (zero overlap)

| Domain | Accounts | Login entry | Cookie | Access | Denied |
|---|---|---|---|---|---|
| **Customers** | local DB (`AuthQuelle='lokal'`, `Rolle='kunde'`) | public-web: `login`/`register` (customer-only handler) | `CINEHAUSSESS_PUBLIC` | 27 public/auth routes, account, member, own bookings (API v2) | every internal route (404 at container level) |
| **Staff / Admins** | LDAP via Authentik OIDC SSO (`mitarbeiter`/`mgmt`, JIT) | admin-suite SSO · pos-kiosk SSO · cinema-control SSO (SSO-only) | `CINEHAUSSESS_ADMIN` / `_POS` / `_CONTROL` | Internal Management, POS (`pos.use`), Cinema Control, ERP/Nextcloud portals; Website-Admin area via RBAC since Rev. 92 (`mgmt` / mapped permission) | customer endpoints |
| **`cinewebadmin`** (optional) | ONE dedicated local account (`AuthQuelle='lokal'`, argon2id) — no longer required (Rev. 92) | dedicated local "Website-Admin" form in admin-suite (no SSO auto-redirect) | `CINEHAUSSESS_ADMIN` | Website-Admin section (RBAC group: shared with `mgmt` / mapped permissions since Rev. 92) | Internal Management, POS, Cinema Control |

## 2. Guard mechanics (S8 — as implemented)

1. **Identity-based Website-Admin guard** (no schema change): `webadmin_kennung()` /
   `ist_webadmin()` in `auth.php` match the local account (`AuthQuelle='lokal'`) against
   `KINO_WEBADMIN_LOGIN` (default `cinewebadmin`). LDAP/SSO identities never match.
2. **`route_guard()`:** `webadmin_seiten()` (17 routes: admin_panel, users, employees, system,
   pos_config, external_links, ai, knowledge, api, nextcloud, sso, api_view, erp_sync, setup,
   webhooks, containers, accounting_config) is admitted for `ist_webadmin()` **or**
   `hat_rolle('mgmt')` **or** the mapped permission (`seiten_recht_map()`) — Rev. 92 revision.
   All other internal groups keep the existing RBAC unchanged.
   `app_mode.php` (`CINEHAUS_APP_MODE`) adds the per-container allowlist, login-domain
   separation (`login_domaene_ok()`), and the `$_SESSION['kiosk']` lockdown (checked first in
   `route_guard()`). Provisioning (optional): `php dev_and_test/tes_seed/ensure_webadmin.php`.
3. **LDAP JIT provisioning** (`auth_ldap.php`) can never grant `web.admin`/`webadmin`.
4. **Customer handler** (`login`): rejects `Rolle != 'kunde'` with the generic error (no enumeration);
   staff tabs are removed from the public view.
5. **Internal handler** (admin-suite): SSO primary; `?local=1` break-glass for local `mgmt`;
   rejects `Rolle == 'kunde'`. `cinewebadmin` uses its own local form path (not the SSO redirect).
6. **POS kiosk:** session `kiosk=1` set at POS login; `route_guard()` denies every route outside the
   POS allowlist even for `mgmt`; no "back to site" links; exit-to-admin requires mgmt re-auth.
7. **SSO hardening:** SSO token redemption POST-only (no token in URLs/logs); OIDC `id_token`
   verification (JWKS/nonce) reviewed and enforced; all logins audited.

## 3. `cinewebadmin` lifecycle

- **Provisioning:** `install_clean.php` + operator wizard (S21) create/rotate the account from
  `KINO_WEBADMIN_LOGIN` / `KINO_WEBADMIN_PASSWORD` (`.env`, gitignored; ≥ 10 chars, argon2id).
- **Rotation:** wizard action (CSRF + mgmt-free — only cinewebadmin itself or CLI operator); audit log.
- **Protection:** rate-limit (existing 5/15min lockout) + audit + session hardening; no LDAP link;
  never listed in public views.

## 4. Credentials documentation policy

- Real secrets: `.env` only (gitignored).
- **DEV/TEST fictional credential pair** for `cinewebadmin` is documented in:
  `test_credentials.md` (new §0.4 "Website-Admin (cinewebadmin)") ·
  `dev_and_test/credentials/02_app_accounts.md` · `credentials.json` · `env_test.example`.
  Every entry is marked `DEV/TEST ONLY — fictional` per the credentials `00_README.md` contract.

## 5. Test matrix (S8/S10 acceptance)

| Check | Expectation |
|---|---|
| kunde → admin_suite route (direct URL) | 403/404 |
| mitarbeiter (SSO) without mapped permission → Website-Admin route | 403 |
| mgmt (SSO) → Website-Admin route | 200 (Rev. 92) |
| cinewebadmin → Website-Admin route | 200 (optional) |
| cinewebadmin → management/POS/control routes | 403 |
| kunde POST login with staff credentials shape | generic error, no login |
| pos-kiosk `kiosk=1` session → any non-POS route | 403 |
| public-web container → any admin_* route | 404 (allowlist) |
