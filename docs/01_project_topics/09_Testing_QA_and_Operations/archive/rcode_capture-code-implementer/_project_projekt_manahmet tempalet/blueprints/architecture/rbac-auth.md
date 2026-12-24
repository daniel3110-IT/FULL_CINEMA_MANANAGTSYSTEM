<!-- tier: opt,T2,T3,T4 | deps: security/secrets-and-crypto.md | load-when: auth/roles/permissions | acceptance: RBAC matrix test green; unauthorized access denied -->

# Blueprint — RBAC, Auth & Audit

> **Problem it solves:** ad-hoc permission checks scattered in code; roles that drift;
> admin surfaces leaking to staff. **Rule:** sessions + a role/permission model with a
> single guard, a page→permission map, and an audit log.

## 1. Authentication

- Passwords hashed with **argon2id** (never MD5/SHA).
- Sessions: `httponly`, `SameSite=Lax`, `Secure` (behind TLS), regenerated on login,
  inactivity timeout.
- Login **throttling** (e.g. 5 attempts / 15 min per identity+IP).
- Generic error messages ("invalid credentials") — never reveal which part was wrong.
- Optional SSO (LDAP/OIDC) via `integration_guard` (see `decoupling-core-integrations.md`),
  with local fallback.

## 2. Authorization model

```
roles ──< role_permissions >── permissions
users ──< user_roles >── roles
```
- Roles are **sets of permissions**, not hardcoded `if role == "admin"`.
- One guard function: `require_permission(key)` (and `can(key)` for conditionals).
- A **page → permission map** declares each route's required permission in one place.
- Role hierarchy (if used) must be explicit and tested.

## 3. Guard every protected surface
- Every protected route calls `require_permission(...)` **before** any data access.
- Never trust the client to hide UI; the server denies.
- Admin/management surfaces are a separate permission set from staff/customer.

## 4. Audit log
- State-changing actions call `audit(action, object, detail)`.
- Log: who, what, when, before→after where relevant; never log secrets.
- Audit is append-only; used for incident review and compliance.

## 5. CSRF & input safety
- CSRF token on **every** state-changing form/POST; verify server-side.
- Escape all output (context-aware); validate all input at the boundary.

## 6. RBAC matrix test
Maintain a matrix (CSV or test table) of `role × route → expected status` and assert it
in CI. This is the gate that prevents privilege regressions (a real source-project
failure mode: staff accidentally seeing member-only content).

## 7. Acceptance
- [ ] argon2id + session hardening + throttling.
- [ ] Roles are permission sets; one `require_permission` guard.
- [ ] Page→permission map centralized; every protected route guarded server-side.
- [ ] Audit on all state changes; no secrets logged.
- [ ] RBAC matrix test green: unauthorized → denied (403/redirect).
- [ ] SSO optional with local fallback.
