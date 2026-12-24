<!-- tier: opt,T2,T3,T4 | deps: - | load-when: web-facing app | acceptance: headers present once, CSP without unsafe-inline -->

# Blueprint — Security Headers

> **Problem it solves:** headers duplicated in the web server and app; CSP only
> possible with `'unsafe-inline'` because of inline styles/handlers. **Rule:** set
> headers in **one** place (the web server / edge), and design the frontend so a strict
> CSP is possible.

## 1. Header set (baseline)

| Header | Value | Purpose |
|---|---|---|
| `Content-Security-Policy` | strict (see §2) | XSS defense-in-depth |
| `X-Content-Type-Options` | `nosniff` | stop MIME sniffing |
| `X-Frame-Options` | `DENY` (or `SAMEORIGIN`) | clickjacking |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | limit leakage |
| `Permissions-Policy` | deny unneeded features | least privilege |
| `Strict-Transport-Security` | `max-age=…; includeSubDomains` | **only after TLS works** |

## 2. CSP — the real goal

Aim for a policy **without** `'unsafe-inline'` and without wildcard script sources:
```
default-src 'self';
script-src 'self';
style-src 'self';
img-src 'self' data:;
frame-ancestors 'none';
base-uri 'self';
form-action 'self';
```
This is only possible if you **avoid inline `style=` and inline event handlers and
inline `<script>`** from the start. Retrofitting past a large inline-style codebase
is the reason the source project could not enable a strict CSP.

## 3. One place only
- Configure headers in the **vhost / reverse proxy**, not duplicated in app code.
- Duplicate headers cause confusion and can weaken the effective policy.

## 4. Enable HSTS carefully
- Turn on HSTS **only after** TLS is fully working on all subdomains.
- Start with a short `max-age`, verify, then increase.

## 5. Frontend discipline to keep CSP strict
- No `style=` attributes — style via classes/tokens.
- No `onclick=` — attach listeners in module JS.
- No inline `<script>` — ship modules.

## 6. Acceptance
- [ ] All baseline headers present and set **once** (vhost edge).
- [ ] CSP has no `'unsafe-inline'`/wildcards (or a documented, dated exception plan).
- [ ] `frame-ancestors`/`X-Frame-Options` prevent embedding.
- [ ] HSTS enabled only after TLS verified.
- [ ] No inline styles/handlers/scripts (grep gate: `grep -rn 'style=\|onclick=' src/`).
