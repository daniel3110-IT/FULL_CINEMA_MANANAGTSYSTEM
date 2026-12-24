<!-- tier: opt | deps: - | load-when: PHP / point-of-reference | acceptance: templates copied + validated -->

# Blueprint — PHP Reference Stack (carried from AI_CINEHAUS_Cinemasystem)

> The source project is a **no-framework PHP 8 + MariaDB** SSR portal. Its proven
> patterns are bundled as copy-ready templates under `reference/php-templates/`.
> Use this as a reference, not a mandate — the stack-agnostic core still applies.

## 1. Proven shape

| Concern | Pattern in the reference |
|---|---|
| Routing | front controller + backed `enum Route` whitelist (English cases) |
| Layers | `app/public/` (web root only) · `app/src/` (bootstrap, integrations) · `app/pages/` (one file per route) |
| DB | **native PDO** (`pdo()`), `ERRMODE_EXCEPTION`, native prepares — **no compatibility shim** |
| Auth | sessions (HttpOnly/SameSite/Secure), argon2id, CSRF, RBAC tables |
| Integrations | flag resolver `json → env → OFF` + `integration_guard()`; clients return `{ok,data,error}`, never throw |
| Design | one `tokens.css` (CSS custom properties, light+dark), `ch-*` components |
| Schema | numbered forward migrations + `schema_migrations` (blueprint replaces the source's single guarded file) |
| Tests | `smoke.sh` core-only gate + PHPUnit for domain |
| CI | lint → unit → secret-scan → build → (integration) |
| Tooling | `.editorconfig`, `phpcs.xml.dist` (PSR-12, 120 cols), `ruff.toml`, `Makefile` |

## 2. Templates available in `reference/php-templates/`

`bootstrap.sh` (scaffold) · `Dockerfile` · `docker-compose.yml` · `vhost.conf` ·
`php.ini` · `phpcs.xml.dist` · `ruff.toml` · `editorconfig` · `gitignore` ·
`env.template` · `ci.yml` · `Makefile` · `core/bootstrap.php` · `core/integrations.php` ·
`core/index.php` · `core/migrate.php` · `core/0001_init.sql` · `core/tokens.css` ·
`core/smoke.sh`.

## 3. Deliberate improvements over the source (apply these)
- `app/public/` is the **only** web root (source exposed includes/cli/sql).
- **Numbered migrations** instead of one guarded `ALTER` mega-file.
- **Native PDO only** — no mysqli shim (the shim dropped `send_long_data` and broke indexing).
- **English identifiers** from line one (source froze German column names).
- **Dev tooling allowed** (PHPUnit, PHPStan, phpcs) — the "no Composer ever" dogma
  blocked all PHP unit tests; runtime stays dependency-light, dev is not.
- **AEAD** secret encryption (AES-256-GCM), no keyless fallback.
- **Strict CSP**-ready frontend (no inline styles/handlers).

## 4. Mapping (reference → blueprint)
| Reference artefact | Blueprint that governs it |
|---|---|
| `bootstrap.php`, `integrations.php` | `architecture/decoupling-core-integrations.md` |
| `index.php` routing | stack-agnostic-core §1 |
| `migrate.php`, `0001_init.sql` | `architecture/database-migrations.md` |
| `tokens.css` | `testing/layout-regression.md` (token discipline) |
| `smoke.sh` | `testing/test-pyramid.md` (core-only gate) |
| `ci.yml` | `cicd/pipeline-and-gates.md` |

## 5. Acceptance
- [ ] Only `app/public/` is web-reachable.
- [ ] Native PDO; no shim; all inputs parameterized.
- [ ] Numbered migrations + `schema_migrations`.
- [ ] Dev tooling (tests/static analysis) present and run in CI.
- [ ] Secrets via env/AEAD; strict-CSP-ready frontend.
