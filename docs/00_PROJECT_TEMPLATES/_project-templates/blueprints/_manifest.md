# blueprints/_manifest.md — Machine-readable artifact index

> Format: `path | tier | deps | load-when | acceptance`
> `tier` uses T1..T4 / `opt` / `all`. `deps` are other blueprint paths. Keep in sync
> with `README.md` and `tiers/scaling_matrix.md`. A missing file for an active tier
> is a defect — validate with the check at the bottom.

```
architecture/decoupling-core-integrations.md | opt,T2,T3,T4 | -                          | app has optional external services | core-only gate passes with integrations OFF
architecture/contract-first-design.md        | -,-,T3,T4   | -                          | boundary / API / module change     | contract test green; caller builds against contract
frontend/frontend-architecture.md            | opt,T2,T3,T4 | api/api-contract.md        | any UI work                        | FE consumes versioned API only; no business logic/DB in FE; UI tests vs mock
backend/backend-architecture.md              | opt,T2,T3,T4 | api/api-contract.md        | any backend/business-logic work    | domain logic unit-tested without UI; server-side truth; contract owned
api/api-contract.md                          | opt,T2,T3,T4 | backend/backend-architecture.md | any FE<->BE boundary / API change  | versioned contract stored; contract test green; FE builds against mock
architecture/database-migrations.md          | opt,T2,T3,T4 | security/secrets-and-crypto.md | any schema change              | forward+revert applied on clean DB; schema_migrations updated
architecture/rbac-auth.md                    | opt,T2,T3,T4 | security/secrets-and-crypto.md | auth/roles/permissions         | RBAC matrix test green; unauthorized access denied
security/secrets-and-crypto.md               | all         | -                          | always                             | secret-scan exit 0; no secret outside store; AEAD only
security/security-headers.md                 | opt,T2,T3,T4 | -                          | web-facing app                     | headers present once, CSP without unsafe-inline
testing/test-pyramid.md                      | opt,T2,T3,T4 | -                          | writing tests                      | unit+contract green (integration at T3+)
testing/integration-environments.md          | -,-,T3,T4   | -                          | Tier 3+ / multi-service            | integration env reproducible; suite green in container
testing/layout-regression.md                 | opt,T2,T3,T4 | design tokens            | any UI                             | layout verified vs spec; evidence attached
cicd/pipeline-and-gates.md                   | opt,T2,T3,T4 | -                          | CI/CD setup                        | all blocking gates run on push
cicd/commit-conventions.md                   | opt,T2,T3,T4 | -                          | repo with history                  | commit-msg hook enforces format; changelog generated
language-stacks/stack-agnostic-core.md       | all         | -                          | choosing/structuring stack         | decisions recorded as ADR
language-stacks/php-reference.md             | opt         | -                          | PHP / reference                    | templates copied + validated
```

## Validate coverage (bash)

```bash
# For each non-"-" tier entry, assert the file exists.
T="_project-templates/blueprints"
while IFS='|' read -r path tiers deps load accept; do
  case "$path" in \#*|"") continue;; esac
  p="$T/$(echo "$path" | xargs)"
  [ -f "$p" ] || echo "MISSING: $p"
done < <(grep '^[a-z]' "$T/_manifest.md")
echo "manifest check done"
```

Expected output: `manifest check done` with no `MISSING:` lines.
