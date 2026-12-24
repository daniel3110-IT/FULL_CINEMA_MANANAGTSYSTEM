# Authentication & RBAC

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Security & Hardening Auditor

## Executive Summary
Two layers protect the application: the classic session login (`app/includes/auth.php`) and a
database-backed RBAC layer (`PersonalRolle` → `RolleRecht` → `MitarbeiterRolle`). All admin
routes are guarded before output by `route_guard()` using `seiten_recht_map()` (fail-closed).

## 1. Login & Session
- Passwords: `password_hash()` argon2id (fallback `PASSWORD_DEFAULT`).
- Session: cookie `CINEHAUSSESS`, `httponly`, `SameSite=Lax`, Secure proxy-aware
  (`KINO_SECURE_COOKIES`), 30-min inactivity timeout, `session_regenerate_id(true)` on login/timeout.
- Rate limit: 5 failed attempts per e-mail / 15 min → lockout (per-IP window too).
- LDAP: `LdapClient` resolves `flastname`, `f.lastname`, e-mail; JIT provisioning with
  `AuthQuelle='ldap'`, `PassHash='!ldap'`; group `admins` → `mgmt` role.
- Break-glass: local `mgmt` accounts keep a local hash (`admin@cinehaus.local`).

## 2. Roles & Permissions
- Hierarchy: `kunde (0) < mitarbeiter (1) < mgmt (2)` — `hat_rolle()`.
- `mgmt` short-circuits `hat_recht()` (rule R-1).
- Employees hold 1..n roles; right set = union via `rechte_laden()`.
- `seiten_recht_map()` (single source of truth) maps routes → permission; `route_guard()`
  denies unregistered `admin_*` routes.

```mermaid
flowchart LR
    LG[Login POST] --> V{Wrong password?}
    V -->|5x/15min| LOCK[Lockout]
    V -->|ok| S[session + regenerate]
    S --> RG[route_guard per request]
    RG -->|mgmt| PASS[allow]
    RG -->|permission in map| CHK{hat_recht}
    CHK -->|yes| PASS
    CHK -->|no| D403[403]
```

## 3. Permission Seeds (Rev. 60A/60B)
| Permission | Assigned | Route(s) |
|---|---|---|
| `pos.use` | PersonalRolle 3 `box_office` | `admin_pos`, `admin_pos_bon` |
| `pos.manage` | mgmt only | `admin_pos_config` |
| `links.use` | all PersonalRolle rows | `admin_saas_links` |
| `links.manage` | mgmt only | `admin_external_links` |

## 4. Edge Cases
- LDAP off/unreachable → local password path; `AuthQuelle='ldap'` accounts cannot bypass.
- Disabled account in session → session invalidated on next request (`Aktiv=1` check).
- Group gating for external links uses `benutzer_rollen()` (RBAC keys match LDAP group names).

## Cross-References
- [Personas & roles](../01_Vision_and_Concept/03_user_personas_and_roles.md)
- [API design](./01_api_design_guidelines.md) · [Security & GDPR](../08_DevOps_Security_and_Deployment/03_security_and_gdpr_compliance.md)

## Rev. 84 routes & permission bindings

| Route | Permission | Seed (roles) |
|---|---|---|
| `gastronomie` (+alias `restaurant`), `bar` (+alias `lounge-bar`) | public (app-mode allowlist) | – |
| `admin_restaurant` | `restaurant.manage` | 1 Theaterleitung, 5 Bar & Snacks |
| `admin_bar` | `bar.manage` (+ `bar.preorders` seed role 5) | 1, 5 |
| `admin_floors` | `floors.view` (+ `floors.manage` role 1) | 1, 5, 6 |
| `admin_talk` | `talk.use` | 1, 3, 5, 6 |
| `admin_ai_chat` (+ JSON `chat_mgmt_send` / `chat_mgmt_status`) | `ai.manage` (mgmt-only) | – |

Account mode (D6): `Benutzer.AccountMode` is stamped into `$_SESSION['account_mode']` at login
(`benutzer_eingeloggt()`); `record_mode()` / `ist_sim_konto()` gate banners and guardrails.
RBAC matrix rows added in `dev_and_test/tests/rbac_matrix.csv`; enum cases measured: 87.
