# blueprints/ — Reusable Architecture Modules

Copy-ready architecture guidance. Each file has a **metadata header**
(`tier`, `deps`, `load-when`, `acceptance`) so an agent knows when to load it and how
to verify the work. Load only what `tiers/scaling_matrix.md` marks active.

## Catalog

| File | What it gives you | Load when |
|---|---|---|
| `architecture/decoupling-core-integrations.md` | core runs alone; integrations behind flags | any app with optional external services |
| `architecture/contract-first-design.md` | define interfaces before implementing | any boundary/API/module change |
| `frontend/frontend-architecture.md` | presentation layer; consumes versioned APIs, no business logic/DB | any UI work |
| `backend/backend-architecture.md` | domain logic, persistence, authn/z, owns the contract | any backend / business-logic work |
| `api/api-contract.md` | versioned FE↔BE contract (REST/GraphQL/WS + JSON schema) | any FE↔BE boundary / API change |
| `architecture/database-migrations.md` | numbered forward migrations + rollback | any schema change |
| `architecture/rbac-auth.md` | sessions, roles, permissions, audit | auth/roles/permissions |
| `security/secrets-and-crypto.md` | env/encrypted-store secrets, AEAD, scans | always |
| `security/security-headers.md` | CSP, HSTS, frame/nosniff policies | web-facing apps |
| `testing/test-pyramid.md` | unit → contract → integration → e2e | writing tests |
| `testing/integration-environments.md` | containerized, isolated test envs | Tier 3+ |
| `testing/layout-regression.md` | UI/layout verification procedure | any UI |
| `cicd/pipeline-and-gates.md` | blocking gates + artifact flow | setting up CI/CD |
| `cicd/commit-conventions.md` | conventional commits + changelog | any repo with history |
| `language-stacks/stack-agnostic-core.md` | decisions independent of language | choosing/structuring a stack |
| `language-stacks/php-reference.md` | proven PHP portal reference | PHP / point-of-reference |

`reference/` holds carried-over assets from the source project:
`php-templates/` (copy-ready PHP/Compose/CI files) and `agent-md-full-template.md`.

## `_manifest.md`
Machine-readable index (tier, deps, load-when). Use it to programmatically check
that every active artifact for a tier exists.

## Rules
- A blueprint is a **default**, not a law: deviate only with an ADR.
- Each blueprint states its own acceptance check — run it, don't assume.
- Keep blueprints stack-agnostic; put language details in `language-stacks/`.
