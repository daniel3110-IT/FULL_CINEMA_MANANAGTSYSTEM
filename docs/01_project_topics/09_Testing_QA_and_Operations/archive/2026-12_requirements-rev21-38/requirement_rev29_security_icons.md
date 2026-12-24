# Requirement Rev. 29 — Security hardening with admin settings, icon audit & generation, API extension

> **Status:** In implementation (Rev. 29, December 2026)
> **Languages:** English (main body) + English summary (convention 7).

---

## 1. Research: Security hardening for PHP apps without a framework

Proven standard (basis: OWASP cheat sheet collection, vendor docs from Apache/PHP):

| Measure | Status BEFORE Rev. 29 | Implementation in Rev. 29 |
|---|---|---|
| Session hardening (httponly/SameSite/timeout) | ✅ present (`session_start_secure()`) | unchanged |
| CSRF on all forms | ✅ present (`csrf_token()/csrf_verify()`) | unchanged |
| Login brute-force limit | ✅ present (table `LoginVersuch`) | unchanged |
| Audit log (`audit()`) | ✅ present | also used for the new actions |
| API token + rate limit | ✅ present (env-based, 300/min) | unchanged |
| **Security headers (XFO/nosniff/Referrer/Permissions)** | ❌ missing (entirely or partially) | ✅ **new**: `includes/security.php` sends the suite, admin-toggleable |
| **HSTS** | ❌ | ✅ new, default OFF (only meaningful over HTTPS; noted in the prod checklist) |
| **CSP** | ❌ | ✅ new, default OFF (the project intentionally uses inline JS/CSS → CSP with `unsafe-inline` would be mere security theater; the switch + docs provide the step for later refactoring) |
| Server signature/directory listing | vhost topic | Note in the prod guide (details already checklist-ready there) |

**Admin settings (mandatory item "functions in admin backend settings"):**
new **"Security"** section in Administration → System with
`security_headers_aktiv` (default on), `security_hsts_aktiv` (off), `security_csp_aktiv` (off)
— every change is audited, effective from the next request (no restart needed).

## 2. Icon audit ("check whether icons exist, otherwise generate")

- System: `tools/icon_generator.php` holds ALL icons in one `$icons` array and idempotently
  generates `sprite.svg`, single SVGs and `icons.json` from it (reproducibility).
- **Audit result:** all 19 names used in the code (check…warning) are defined —
  no gap, no broken `<use href>` references.
- **Proactively added (for the Rev. 29 UI):** `shield` (security), `gauge` (performance),
  `image` (images/media), `key` (credentials/tokens), each as 24×24 stroke geometry in the generator,
  followed by a re-run (sprite/JSON/single files updated).

## 3. API extension ("extend api")

- **`security`** (GET): hardening status as JSON (which headers are active, mode flags) —
  without secret values, operational transparency only for monitoring/CRM.
- **`icons`** (GET): list of the available icon names from `icons.json` (+ count) — helps
  widgets/integrations that need to learn the sprite.
- OpenAPI → **1.5.0**; the interactive API docs pick up both endpoints automatically
  (list-based).

## 4. Acceptance criteria
1. `php -l` clean; header suite effective with the default configuration
   (`curl -I` shows XFO/nosniff/Referrer/Permissions).
2. Admin section "Security" saves all three switches, changes audited.
3. `icon_generator.php` runs reproducibly; `icon('shield')` renders after the re-run.
4. API: `endpunkt=security` and `endpunkt=icons` deliver plausible JSON data (under token).
5. Docs adjusted everywhere (README/current_state/index/AGENT/guide item).

---
## English Summary

**Rev. 29 hardens security with admin-configurable settings, completes the icon system
and extends the API:**

- **Research & status table:** session hardening, CSRF protection, login brute-force
  throttling, audit logging and API token/rate limiting already existed; missing were
  consistent HTTP security headers. New `includes/security.php` sends X-Frame-Options,
  X-Content-Type-Options (nosniff), Referrer-Policy and Permissions-Policy on every
  request, with optional HSTS (default off — HTTPS-only concern) and an optional CSP
  switch (default off because the codebase intentionally uses inline JS/CSS; a policy
  without nonces would be security theater — documented).
- **Admin backend settings (client requirement):** new "Sicherheit" section in
  Verwaltung → System manages all three switches (`security_headers_aktiv`,
  `security_hsts_aktiv`, `security_csp_aktiv`); every change is audited and effective
  from the next request without restarts.
- **Icon audit & generation:** the project's reproducible `tools/icon_generator.php`
  (single `$icons` array → sprite.svg + single SVGs + icons.json) was audited: all 19
  icon names used anywhere are defined (no broken `<use>` references). Four new icons
  were added proactively for the Rev. 29 UI — `shield`, `gauge`, `image`, `key` — and
  the sprite/JSON/single files were regenerated idempotently.
- **API extended (client requirement):** read-only endpoints `security` (hardening
  status for monitoring, no secret values) and `icons` (available icon inventory);
  OpenAPI bumped to 1.5.0; the dependency-free interactive API docs pick both up.