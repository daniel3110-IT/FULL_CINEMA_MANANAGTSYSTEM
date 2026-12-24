<!-- tier: all | deps: - | load-when: choosing/structuring a stack | acceptance: decisions recorded as ADR -->

# Blueprint — Stack-Agnostic Core Decisions

> Language-independent architecture decisions that apply whether you build in PHP,
> Node, Python, Go, Java, .NET or anything else. Pick per stack; record trade-offs as ADRs.

## 1. Layering & web root

- **One public web root.** No source/CLI/config/backup directories are web-reachable.
- Layers: entry/controller → domain/services → data/adapters → infrastructure.
- Dependencies point **inward** (domain has no knowledge of frameworks).

## 2. Configuration (12-factor)

- Config from environment; `.env` for local dev, real env in deployed environments.
- No secrets in code/images/repo.
- Admin-tunable settings in a `settings` table with cache; env as fallback.

## 3. Data access

- Use the stack's native prepared statements / ORM; parameterize **all** inputs.
- One connection strategy (pooling); no ad-hoc connections per request.
- Domain repositories, not raw SQL scattered through controllers.

## 4. Auth & sessions

- Standard session or token strategy with hardening (HttpOnly, SameSite, Secure, rotation).
- argon2id (or bcrypt) for passwords.
- RBAC as data (roles→permissions), not code branches — see `architecture/rbac-auth.md`.

## 5. Errors & observability

- One error envelope for APIs (RFC 9457).
- Structured logs (JSON) with correlation IDs; no PII/secrets.
- Metrics for SLOs; traces for cross-service flows (T3+).

## 6. Testing

- A real test runner (not only shell smoke). Dev-only tooling is **allowed** even if
  runtime stays dependency-light.
- Unit + contract + integration per `testing/test-pyramid.md`.

## 7. Containers

- Explicit CPU/RAM limits + healthchecks per service.
- Pinned base-image tags; no `:latest` in prod or CI.
- Reproducible build from a clean checkout.

## 8. Common mistakes to avoid (proven)
| Mistake | Fix |
|---|---|
| DocumentRoot = whole app dir | `public/` only |
| Compatibility shim over the DB layer | use the native API directly |
| German identifiers frozen in schema | English snake_case from day one |
| Guarded `ALTER` mega-schema | numbered migrations (`database-migrations.md`) |
| No CI, manual gates | automate gates (`cicd/pipeline-and-gates.md`) |

## 9. Acceptance
- [ ] Web root isolated from source.
- [ ] Config from env; no secrets in repo.
- [ ] Parameterized data access; domain repositories.
- [ ] Hardened auth; RBAC as data.
- [ ] Structured logs/metrics; one API error envelope.
- [ ] Real test runner + CI gates.
- [ ] Decisions recorded as ADRs.
